<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\CargoLabels;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EtaService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @return array{low_max_hours: int, medium_max_hours: int}
     */
    public function getThresholds(): array
    {
        $lowMax = (int) SystemSetting::getValue(
            'delay_low_max_hours',
            config('cargotrace.delay_thresholds.low_max_hours', 6)
        );
        $mediumMax = (int) SystemSetting::getValue(
            'delay_medium_max_hours',
            config('cargotrace.delay_thresholds.medium_max_hours', 24)
        );

        return [
            'low_max_hours' => max(1, $lowMax),
            'medium_max_hours' => max($lowMax + 1, $mediumMax),
        ];
    }

    /**
     * Deterministically compute delay status, duration, severity, and explanation.
     *
     * @return array{
     *     delay_status: string,
     *     is_delayed: bool,
     *     delay_minutes: int,
     *     variance_minutes: int,
     *     delay_duration_label: string,
     *     delay_severity: ?string,
     *     threshold_used: string,
     *     explanation: string
     * }
     */
    public function calculateDelay(CarbonInterface $expectedArrival, CarbonInterface $estimatedArrival): array
    {
        $diffMinutes = (int) $expectedArrival->diffInMinutes($estimatedArrival, false);
        $thresholds = $this->getThresholds();
        $thresholdLabel = "LOW: 0–{$thresholds['low_max_hours']}h, MEDIUM: >{$thresholds['low_max_hours']}–{$thresholds['medium_max_hours']}h, HIGH: >{$thresholds['medium_max_hours']}h";
        $thresholdLabelId = "Rendah: 0–{$thresholds['low_max_hours']} jam, Sedang: >{$thresholds['low_max_hours']}–{$thresholds['medium_max_hours']} jam, Tinggi: >{$thresholds['medium_max_hours']} jam";

        if ($diffMinutes < 0) {
            $earlyMinutes = abs($diffMinutes);
            $earlyFormatted = $this->formatMinutes($earlyMinutes);
            $earlyFormattedId = CargoLabels::formatDurationMinutes($earlyMinutes);

            return [
                'delay_status' => 'EARLY',
                'delay_status_label' => CargoLabels::delayStatus('EARLY'),
                'is_delayed' => false,
                'delay_minutes' => 0,
                'variance_minutes' => $diffMinutes,
                'delay_duration_label' => "{$earlyFormatted} early",
                'delay_duration_label_id' => "{$earlyFormattedId} lebih awal",
                'delay_severity' => null,
                'delay_severity_label' => null,
                'threshold_used' => $thresholdLabel,
                'threshold_used_id' => $thresholdLabelId,
                'explanation' => "Estimated arrival is {$earlyFormatted} earlier than expected arrival.",
                'explanation_id' => "Estimasi kedatangan {$earlyFormattedId} lebih awal dari jadwal yang diharapkan.",
            ];
        }

        if ($diffMinutes === 0) {
            return [
                'delay_status' => 'ON_TIME',
                'delay_status_label' => CargoLabels::delayStatus('ON_TIME'),
                'is_delayed' => false,
                'delay_minutes' => 0,
                'variance_minutes' => 0,
                'delay_duration_label' => '0 minutes',
                'delay_duration_label_id' => '0 menit',
                'delay_severity' => null,
                'delay_severity_label' => null,
                'threshold_used' => $thresholdLabel,
                'threshold_used_id' => $thresholdLabelId,
                'explanation' => 'Estimated arrival matches the scheduled expected arrival.',
                'explanation_id' => 'Estimasi kedatangan sesuai dengan jadwal kedatangan yang diharapkan.',
            ];
        }

        $delayHours = $diffMinutes / 60;
        $severity = match (true) {
            $delayHours <= $thresholds['low_max_hours'] => 'LOW',
            $delayHours <= $thresholds['medium_max_hours'] => 'MEDIUM',
            default => 'HIGH',
        };
        $severityLabel = CargoLabels::severity($severity);

        $durationFormatted = $this->formatMinutes($diffMinutes);
        $durationFormattedId = CargoLabels::formatDurationMinutes($diffMinutes);

        return [
            'delay_status' => 'DELAYED',
            'delay_status_label' => CargoLabels::delayStatus('DELAYED'),
            'is_delayed' => true,
            'delay_minutes' => $diffMinutes,
            'variance_minutes' => $diffMinutes,
            'delay_duration_label' => $durationFormatted,
            'delay_duration_label_id' => $durationFormattedId,
            'delay_severity' => $severity,
            'delay_severity_label' => $severityLabel,
            'threshold_used' => $thresholdLabel,
            'threshold_used_id' => $thresholdLabelId,
            'explanation' => "Estimated arrival exceeds expected arrival by {$durationFormatted} (Severity: {$severity}).",
            'explanation_id' => "Estimasi kedatangan melewati jadwal yang diharapkan sebesar {$durationFormattedId} (Tingkat keparahan: {$severityLabel}).",
        ];
    }

    /**
     * Build complete deterministic ETA & delay summary for a shipment.
     *
     * @return array<string, mixed>
     */
    public function analyze(Shipment $shipment): array
    {
        $expected = $shipment->expected_arrival;
        $estimated = $shipment->estimated_arrival ?? $shipment->expected_arrival;
        $metrics = $this->calculateDelay($expected, $estimated);

        return array_merge($metrics, [
            'expected_arrival' => $expected->translatedFormat('d M Y, H:i'),
            'estimated_arrival' => $estimated->translatedFormat('d M Y, H:i'),
            'badge_variant' => match ($metrics['delay_status']) {
                'EARLY' => 'early',
                'ON_TIME' => 'on_time',
                default => match ($metrics['delay_severity']) {
                    'HIGH' => 'danger',
                    'MEDIUM' => 'orange',
                    default => 'yellow',
                },
            },
        ]);
    }

    public function updateEta(
        Shipment $shipment,
        CarbonInterface|string $estimatedArrival,
        ?string $delayReason = null,
        ?User $actor = null
    ): Shipment {
        $eta = $estimatedArrival instanceof CarbonInterface
            ? $estimatedArrival
            : Carbon::parse($estimatedArrival);

        return DB::transaction(function () use ($shipment, $eta, $delayReason, $actor): Shipment {
            $lockedShipment = Shipment::query()
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $wasDelayed = (bool) $lockedShipment->is_delayed;
            $metrics = $this->calculateDelay($lockedShipment->expected_arrival, $eta);

            $lockedShipment->update([
                'estimated_arrival' => $eta,
                'eta_updated_at' => now(),
                'eta_updated_by' => $actor?->id,
                'is_delayed' => $metrics['is_delayed'],
                'delay_minutes' => $metrics['delay_minutes'],
                'delay_severity' => $metrics['delay_severity'],
                'delay_reason' => $metrics['is_delayed'] ? ($delayReason ?: $lockedShipment->delay_reason) : null,
            ]);

            if ($metrics['is_delayed'] && ! $wasDelayed) {
                $this->notificationService->notifyShipmentStakeholders(
                    $lockedShipment,
                    AppNotification::TYPE_SHIPMENT_DELAYED,
                    'Keterlambatan Pengiriman Terdeteksi',
                    "Pengiriman {$lockedShipment->shipment_number} mengalami keterlambatan {$metrics['delay_duration_label_id']}. Tingkat keparahan: {$metrics['delay_severity_label']} ({$metrics['delay_severity']}).",
                    null,
                    "shipment:{$lockedShipment->id}:delayed:{$eta->format('YmdHi')}",
                    $actor?->id
                );
            }

            if ($actor) {
                $this->auditLogService->record(
                    $actor,
                    'SHIPMENT_ETA_UPDATED',
                    'Shipment',
                    $lockedShipment->id,
                    "Updated ETA for {$lockedShipment->shipment_number} to {$eta->format('Y-m-d H:i')} ({$metrics['delay_status']}"
                    .($metrics['delay_severity'] ? " / {$metrics['delay_severity']}" : '').').'
                );
            }

            return $lockedShipment->fresh(['etaUpdatedBy']);
        });
    }

    protected function formatMinutes(int $totalMinutes): string
    {
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours >= 24) {
            $days = intdiv($hours, 24);
            $remHours = $hours % 24;

            return trim("{$days}d {$remHours}h".($minutes > 0 ? " {$minutes}m" : ''));
        }

        if ($hours > 0) {
            return $minutes > 0 ? "{$hours} hours {$minutes} minutes" : "{$hours} hours";
        }

        return "{$minutes} minutes";
    }
}

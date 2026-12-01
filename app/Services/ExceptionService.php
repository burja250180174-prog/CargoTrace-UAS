<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService,
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor): ShipmentException {
            $detectedAt = Carbon::parse($data['detected_at'] ?? now());

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'],
                'status' => ShipmentException::STATUS_OPEN,
                'description' => trim((string) $data['description']),
                'detected_at' => $detectedAt,
                'reported_by' => $actor->id,
            ]);

            $shouldLogTracking = ! array_key_exists('log_tracking_event', $data)
                || $data['log_tracking_event'] === null
                || filter_var($data['log_tracking_event'], FILTER_VALIDATE_BOOLEAN);

            if ($shouldLogTracking) {
                $this->trackingService->recordExceptionEvent(
                    $shipment,
                    "[{$exception->typeLabel()} · {$exception->severityLabel()}] {$exception->description}",
                    $detectedAt,
                    $actor,
                    'detected_at'
                );
            }

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                AppNotification::TYPE_EXCEPTION_CREATED,
                'Kendala Pengiriman Baru',
                "Kendala {$exception->typeLabel()} ({$exception->exception_type}, tingkat {$exception->severityLabel()}) dilaporkan pada pengiriman {$shipment->shipment_number}: {$exception->description}",
                $exception->id,
                "exception:{$exception->id}:created",
                $actor->id
            );

            $this->auditLogService->record(
                $actor,
                'EXCEPTION_CREATED',
                'ShipmentException',
                $exception->id,
                "Reported {$exception->exception_type} ({$exception->severity}) for shipment {$shipment->shipment_number}."
            );

            return $exception->load(['shipment', 'reporter']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStatus(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor): ShipmentException {
            $lockedException = ShipmentException::query()
                ->whereKey($exception->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $lockedException->status;
            $newStatus = $data['status'];

            if (! $lockedException->canTransitionTo($newStatus)) {
                $allowed = implode(', ', ShipmentException::ALLOWED_TRANSITIONS[$previousStatus] ?? []);
                throw ValidationException::withMessages([
                    'status' => "Transisi status kendala tidak valid dari {$previousStatus} ke {$newStatus}. Status yang diizinkan: {$allowed}.",
                ]);
            }

            $updates = [
                'status' => $newStatus,
                'resolution_notes' => $data['resolution_notes'] ?? $lockedException->resolution_notes,
            ];

            if ($newStatus === ShipmentException::STATUS_RESOLVED) {
                $updates['resolved_at'] = $lockedException->resolved_at ?? now();
                $updates['resolved_by'] = $actor->id;
            } else {
                $updates['resolved_at'] = null;
                $updates['resolved_by'] = null;
            }

            $lockedException->update($updates);
            $shipment = $lockedException->shipment;

            if ($newStatus === ShipmentException::STATUS_RESOLVED && $previousStatus !== ShipmentException::STATUS_RESOLVED) {
                $resolvedAt = $lockedException->resolved_at ?? now();
                $notes = ! empty($lockedException->resolution_notes) ? " — {$lockedException->resolution_notes}" : '';

                $this->trackingService->recordExceptionEvent(
                    $shipment,
                    "[SELESAI · {$lockedException->typeLabel()}] Kendala telah diselesaikan{$notes}",
                    $resolvedAt,
                    $actor,
                    'status'
                );

                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    AppNotification::TYPE_EXCEPTION_RESOLVED,
                    'Kendala Pengiriman Diselesaikan',
                    "Kendala {$lockedException->typeLabel()} ({$lockedException->exception_type}) pada pengiriman {$shipment->shipment_number} telah diselesaikan{$notes}.",
                    $lockedException->id,
                    "exception:{$lockedException->id}:resolved",
                    $actor->id
                );
            }

            $this->auditLogService->record(
                $actor,
                'EXCEPTION_UPDATED',
                'ShipmentException',
                $lockedException->id,
                "Updated exception #{$lockedException->id} ({$lockedException->exception_type}) from {$previousStatus} to {$newStatus}."
            );

            return $lockedException->fresh(['shipment', 'reporter', 'resolver']);
        });
    }
}

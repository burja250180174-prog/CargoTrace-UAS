<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\CargoLabels;
use App\Support\SecurityHelper;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardService
{
    public const PERIOD_ALL = 'all';

    public const PERIOD_TODAY = 'today';

    public const PERIOD_7_DAYS = '7_days';

    public const PERIOD_30_DAYS = '30_days';

    public const PERIOD_THIS_MONTH = 'this_month';

    public const PERIOD_LAST_MONTH = 'last_month';

    public const PERIOD_CUSTOM = 'custom';

    /**
     * @var array<string, string>
     */
    public const PERIOD_LABELS = [
        self::PERIOD_ALL => 'Semua Waktu',
        self::PERIOD_TODAY => 'Hari Ini',
        self::PERIOD_7_DAYS => '7 Hari Terakhir',
        self::PERIOD_30_DAYS => '30 Hari Terakhir',
        self::PERIOD_THIS_MONTH => 'Bulan Ini',
        self::PERIOD_LAST_MONTH => 'Bulan Lalu',
        self::PERIOD_CUSTOM => 'Rentang Kustom',
    ];

    private const TZ = 'Asia/Jakarta';

    /**
     * Validate dashboard date filter inputs from the request cleanly.
     *
     * @return array{period?: string, start_date?: ?string, end_date?: ?string}
     */
    public function validateDateFilterInput(Request $request): array
    {
        return $request->validate([
            'period' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::PERIOD_LABELS))],
            'start_date' => ['nullable', 'date'],
            'end_date' => [
                'nullable',
                'date',
                Rule::when($request->filled('start_date'), ['after_or_equal:start_date']),
            ],
        ]);
    }

    /**
     * Invalidate dashboard cache version cleanly when operational models change.
     */
    public static function invalidateCache(): void
    {
        $current = (int) Cache::get('cargotrace.dashboard.version', 1);
        Cache::forever('cargotrace.dashboard.version', $current + 1);
    }

    /**
     * Resolve validated reporting date bounds in Asia/Jakarta timezone.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     period: string,
     *     period_label: string,
     *     start: ?CarbonInterface,
     *     end: ?CarbonInterface,
     *     start_date: string,
     *     end_date: string,
     *     range_display: string
     * }
     */
    public function resolveDateFilter(array $input): array
    {
        $period = (string) ($input['period'] ?? self::PERIOD_ALL);
        if (! array_key_exists($period, self::PERIOD_LABELS)) {
            $period = self::PERIOD_ALL;
        }

        $now = now(self::TZ);
        $start = null;
        $end = null;

        switch ($period) {
            case self::PERIOD_TODAY:
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;

            case self::PERIOD_7_DAYS:
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;

            case self::PERIOD_30_DAYS:
                $start = $now->copy()->subDays(29)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;

            case self::PERIOD_THIS_MONTH:
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfDay();
                break;

            case self::PERIOD_LAST_MONTH:
                $lastMonth = $now->copy()->subMonthNoOverflow();
                $start = $lastMonth->copy()->startOfMonth();
                $end = $lastMonth->copy()->endOfMonth();
                break;

            case self::PERIOD_CUSTOM:
                $rawStart = trim((string) ($input['start_date'] ?? ''));
                $rawEnd = trim((string) ($input['end_date'] ?? ''));

                try {
                    $start = $rawStart !== '' ? Carbon::parse($rawStart, self::TZ)->startOfDay() : null;
                } catch (\Throwable) {
                    $start = null;
                }

                try {
                    $end = $rawEnd !== '' ? Carbon::parse($rawEnd, self::TZ)->endOfDay() : null;
                } catch (\Throwable) {
                    $end = null;
                }

                if ($start && $end && $end->lt($start)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }

                if (! $start && ! $end) {
                    $period = self::PERIOD_ALL;
                }
                break;
        }

        $rangeDisplay = match (true) {
            $start !== null && $end !== null => $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').' (WIB)',
            $start !== null => 'Sejak '.$start->translatedFormat('d M Y').' (WIB)',
            $end !== null => 'Hingga '.$end->translatedFormat('d M Y').' (WIB)',
            default => 'Seluruh Operasional Tercatat (Asia/Jakarta)',
        };

        return [
            'period' => $period,
            'period_label' => self::PERIOD_LABELS[$period],
            'start' => $start,
            'end' => $end,
            'start_date' => $start?->format('Y-m-d') ?? '',
            'end_date' => $end?->format('Y-m-d') ?? '',
            'range_display' => $rangeDisplay,
        ];
    }

    /**
     * Build complete role-scoped analytics payload (KPIs + Chart.js datasets).
     *
     * Documented KPI Rules:
     * - Total Shipments: Count of shipments visible to the role within date filter.
     * - In Transit: Count with current_status = IN_TRANSIT.
     * - Delivered: Count with current_status = DELIVERED.
     * - Delayed: Count classified delayed by EtaService business logic (is_delayed = true).
     * - Open Exceptions: Count of exceptions with status IN (OPEN, INVESTIGATING) linked to scoped shipments.
     * - Delay Rate (%): (Delayed / Total Shipments) * 100 (0.0 when denominator = 0).
     * - Exception Rate (%): (Distinct Shipments with OPEN/INVESTIGATING Exceptions / Total Shipments) * 100 (0.0 when denominator = 0).
     *
     * @param  array<string, mixed>  $dateFilterInput
     * @return array<string, mixed>
     */
    public function getAnalytics(User $user, array $dateFilterInput = []): array
    {
        $filter = $this->resolveDateFilter($dateFilterInput);
        $version = (int) Cache::get('cargotrace.dashboard.version', 1);
        $scopeKey = $user->isCustomer() ? "customer.{$user->id}" : $user->role;
        $cacheKey = sprintf(
            'cargotrace.dashboard.id.v%d.%s.%s.%s.%s',
            $version,
            $scopeKey,
            $filter['period'],
            $filter['start_date'] ?: 'none',
            $filter['end_date'] ?: 'none'
        );

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($user, $filter): array {
            $shipmentBase = $this->scopedShipmentQuery($user, $filter);

            $aggregates = (clone $shipmentBase)
                ->selectRaw('COUNT(*) as total_shipments')
                ->selectRaw('SUM(CASE WHEN current_status = ? THEN 1 ELSE 0 END) as in_transit', [Shipment::STATUS_IN_TRANSIT])
                ->selectRaw('SUM(CASE WHEN current_status = ? THEN 1 ELSE 0 END) as delivered', [Shipment::STATUS_DELIVERED])
                ->selectRaw('SUM(CASE WHEN is_delayed = 1 THEN 1 ELSE 0 END) as delayed_count')
                ->first();

            $totalShipments = (int) ($aggregates->total_shipments ?? 0);
            $inTransit = (int) ($aggregates->in_transit ?? 0);
            $delivered = (int) ($aggregates->delivered ?? 0);
            $delayed = (int) ($aggregates->delayed_count ?? 0);

            $openExceptionsQuery = $this->scopedExceptionQuery($user, $filter)
                ->whereIn('shipment_exceptions.status', [
                    ShipmentException::STATUS_OPEN,
                    ShipmentException::STATUS_INVESTIGATING,
                ]);

            $openExceptions = (clone $openExceptionsQuery)->count();
            $distinctShipmentsWithOpenExceptions = (clone $openExceptionsQuery)
                ->distinct('shipment_exceptions.shipment_id')
                ->count('shipment_exceptions.shipment_id');

            $delayRate = $totalShipments > 0 ? round(($delayed / $totalShipments) * 100, 1) : 0.0;
            $exceptionRate = $totalShipments > 0 ? round(($distinctShipmentsWithOpenExceptions / $totalShipments) * 100, 1) : 0.0;

            $kpis = [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $openExceptions,
                'shipments_with_open_exceptions' => $distinctShipmentsWithOpenExceptions,
                'delay_rate' => $delayRate,
                'exception_rate' => $exceptionRate,
            ];

            if (! $user->isCustomer()) {
                $kpis['total_customers'] = User::where('role', User::ROLE_CUSTOMER)->count();
                $kpis['active_customers'] = User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->count();
                $kpis['total_carriers'] = Carrier::count();
                $kpis['active_carriers'] = Carrier::active()->count();
                $kpis['total_locations'] = Location::count();
                $kpis['total_users'] = User::count();
            }

            return [
                'filter' => $filter,
                'kpis' => $kpis,
                'charts' => [
                    'status' => $this->buildStatusChart($user, $filter),
                    'carrier' => $user->isCustomer() ? ['labels' => [], 'values' => [], 'empty' => true] : $this->buildCarrierChart($filter),
                    'trends' => $this->buildMonthlyTrendChart($user, $filter),
                    'exceptions_by_type' => $this->buildExceptionTypeChart($user, $filter),
                    'exceptions_by_severity' => $this->buildExceptionSeverityChart($user, $filter),
                ],
            ];
        });
    }

    /**
     * Recent operations tables & activity feeds respecting role & date filters.
     *
     * @param  array<string, mixed>  $dateFilterInput
     * @return array<string, mixed>
     */
    public function getOperationalFeeds(User $user, string $search = '', array $dateFilterInput = []): array
    {
        $filter = $this->resolveDateFilter($dateFilterInput);

        $shipmentsQuery = $this->scopedShipmentQuery($user, $filter)
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation', 'latestTrackingEvent.location'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $shipmentsQuery->where(function (Builder $q) use ($like, $user): void {
                $q->where('shipment_number', 'like', $like)
                    ->orWhere('cargo_type', 'like', $like)
                    ->orWhereHas('carrier', fn (Builder $cq) => $cq->where('carrier_name', 'like', $like));

                if (! $user->isCustomer()) {
                    $q->orWhereHas('customer', fn (Builder $uq) => $uq->where('name', 'like', $like));
                }
            });
        }

        $activitiesQuery = TrackingEvent::query()
            ->with(['shipment', 'location', 'creator'])
            ->when($user->isCustomer(), function (Builder $q) use ($user): void {
                $q->whereHas('shipment', fn (Builder $sq) => $sq->where('customer_id', $user->id));
            })
            ->when($filter['start'] !== null, fn (Builder $q) => $q->where('occurred_at', '>=', $filter['start']))
            ->when($filter['end'] !== null, fn (Builder $q) => $q->where('occurred_at', '<=', $filter['end']))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(8);

        $exceptionsQuery = ShipmentException::query()
            ->with(['shipment', 'reporter'])
            ->when($user->isCustomer(), function (Builder $q) use ($user): void {
                $q->whereHas('shipment', fn (Builder $sq) => $sq->where('customer_id', $user->id));
            })
            ->when($filter['start'] !== null, fn (Builder $q) => $q->where('detected_at', '>=', $filter['start']))
            ->when($filter['end'] !== null, fn (Builder $q) => $q->where('detected_at', '<=', $filter['end']))
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->limit(6);

        return [
            'recentShipments' => $shipmentsQuery->limit(6)->get(),
            'recentActivities' => $activitiesQuery->get(),
            'recentExceptions' => $exceptionsQuery->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    protected function scopedShipmentQuery(User $user, array $filter): Builder
    {
        return Shipment::query()
            ->when($user->isCustomer(), fn (Builder $q) => $q->where('customer_id', $user->id))
            ->when($filter['start'] !== null, fn (Builder $q) => $q->where('shipments.created_at', '>=', $filter['start']))
            ->when($filter['end'] !== null, fn (Builder $q) => $q->where('shipments.created_at', '<=', $filter['end']));
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    protected function scopedExceptionQuery(User $user, array $filter): Builder
    {
        return ShipmentException::query()
            ->when($user->isCustomer(), function (Builder $q) use ($user): void {
                $q->whereHas('shipment', fn (Builder $sq) => $sq->where('customer_id', $user->id));
            })
            ->when($filter['start'] !== null, fn (Builder $q) => $q->where('shipment_exceptions.detected_at', '>=', $filter['start']))
            ->when($filter['end'] !== null, fn (Builder $q) => $q->where('shipment_exceptions.detected_at', '<=', $filter['end']));
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{labels: list<string>, values: list<int>, map: array<string, int>, empty: bool}
     */
    protected function buildStatusChart(User $user, array $filter): array
    {
        $counts = $this->scopedShipmentQuery($user, $filter)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $labels = [];
        $map = [];
        $values = [];
        foreach (Shipment::STATUSES as $status) {
            $count = (int) ($counts[$status] ?? 0);
            $labels[] = CargoLabels::shipmentStatus($status);
            $map[$status] = $count;
            $values[] = $count;
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'map' => $map,
            'empty' => array_sum($values) === 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{labels: list<string>, codes: list<string>, values: list<int>, empty: bool}
     */
    protected function buildCarrierChart(array $filter): array
    {
        $rows = Shipment::query()
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->when($filter['start'] !== null, fn (Builder $q) => $q->where('shipments.created_at', '>=', $filter['start']))
            ->when($filter['end'] !== null, fn (Builder $q) => $q->where('shipments.created_at', '<=', $filter['end']))
            ->select('carriers.id', 'carriers.carrier_name', 'carriers.carrier_code', DB::raw('COUNT(shipments.id) as total'))
            ->groupBy('carriers.id', 'carriers.carrier_name', 'carriers.carrier_code')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $labels = $rows->pluck('carrier_name')->values()->all();
        $codes = $rows->pluck('carrier_code')->values()->all();
        $values = $rows->pluck('total')->map(fn ($v): int => (int) $v)->values()->all();

        return [
            'labels' => $labels,
            'codes' => $codes,
            'values' => $values,
            'empty' => count($labels) === 0,
        ];
    }

    /**
     * Monthly shipment creation trends strictly derived from database rows.
     *
     * @param  array<string, mixed>  $filter
     * @return array{labels: list<string>, months: list<string>, values: list<int>, empty: bool}
     */
    protected function buildMonthlyTrendChart(User $user, array $filter): array
    {
        $rows = $this->scopedShipmentQuery($user, $filter)
            ->selectRaw("DATE_FORMAT(shipments.created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $labels = [];
        $months = [];
        $values = [];

        foreach ($rows as $row) {
            $ym = (string) $row->ym;
            $months[] = $ym;
            $labels[] = Carbon::createFromFormat('Y-m', $ym, self::TZ)->translatedFormat('M Y');
            $values[] = (int) $row->total;
        }

        return [
            'labels' => $labels,
            'months' => $months,
            'values' => $values,
            'empty' => count($values) === 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{labels: list<string>, values: list<int>, map: array<string, int>, empty: bool}
     */
    protected function buildExceptionTypeChart(User $user, array $filter): array
    {
        $counts = $this->scopedExceptionQuery($user, $filter)
            ->select('exception_type', DB::raw('COUNT(*) as total'))
            ->groupBy('exception_type')
            ->pluck('total', 'exception_type')
            ->toArray();

        $labels = [];
        $values = [];
        $map = [];

        foreach (ShipmentException::TYPES as $type) {
            $count = (int) ($counts[$type] ?? 0);
            $labels[] = CargoLabels::exceptionType($type);
            $values[] = $count;
            $map[$type] = $count;
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'map' => $map,
            'empty' => array_sum($values) === 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{labels: list<string>, values: list<int>, map: array<string, int>, empty: bool}
     */
    protected function buildExceptionSeverityChart(User $user, array $filter): array
    {
        $counts = $this->scopedExceptionQuery($user, $filter)
            ->select('severity', DB::raw('COUNT(*) as total'))
            ->groupBy('severity')
            ->pluck('total', 'severity')
            ->toArray();

        $labels = [];
        $values = [];
        $map = [];
        foreach (ShipmentException::SEVERITIES as $severity) {
            $count = (int) ($counts[$severity] ?? 0);
            $labels[] = CargoLabels::severity($severity);
            $values[] = $count;
            $map[$severity] = $count;
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'map' => $map,
            'empty' => array_sum($values) === 0,
        ];
    }
}

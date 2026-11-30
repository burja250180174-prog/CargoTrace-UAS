<?php

namespace App\Console\Commands;

use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentTrackingService;
use Illuminate\Console\Command;

class BackfillInitialTrackingEventsCommand extends Command
{
    protected $signature = 'cargotrace:backfill-initial-tracking {--dry-run : Preview shipments missing initial tracking events without writing to the database}';

    protected $description = 'Safely backfill initial CREATED tracking events for shipments that do not have any tracking history.';

    public function handle(ShipmentTrackingService $trackingService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $shipments = Shipment::query()
            ->doesntHave('trackingEvents')
            ->with(['creator', 'originLocation'])
            ->orderBy('id')
            ->get();

        if ($shipments->isEmpty()) {
            $this->info('All shipments already have tracking history. Nothing to backfill.');

            return self::SUCCESS;
        }

        $fallbackUser = User::where('role', User::ROLE_ADMIN)->first() ?? User::first();
        if (! $fallbackUser) {
            $this->error('No user account found to assign as created_by.');

            return self::FAILURE;
        }

        $createdCount = 0;

        foreach ($shipments as $shipment) {
            $actor = $shipment->creator ?? $fallbackUser;

            if ($dryRun) {
                $this->line("[DRY-RUN] Would create initial CREATED tracking event for {$shipment->shipment_number} (ID: {$shipment->id}).");
                $createdCount++;

                continue;
            }

            $event = $trackingService->recordInitialEvent($shipment, $actor);
            if ($event) {
                $this->info("Backfilled initial CREATED tracking event for {$shipment->shipment_number}.");
                $createdCount++;
            }
        }

        $prefix = $dryRun ? '[DRY-RUN] Previewed' : 'Backfilled';
        $this->info("{$prefix} {$createdCount} shipment(s).");

        return self::SUCCESS;
    }
}

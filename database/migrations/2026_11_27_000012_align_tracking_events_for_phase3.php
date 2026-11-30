<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            if (! Schema::hasColumn('tracking_events', 'status')) {
                $table->string('status', 32)->default('CREATED')->after('shipment_id');
                $table->index('status');
            }

            if (! Schema::hasColumn('tracking_events', 'event_category')) {
                $table->string('event_category', 16)->default('NORMAL')->after('status');
                $table->index('event_category');
            }

            if (! Schema::hasColumn('tracking_events', 'location_id')) {
                $table->foreignId('location_id')
                    ->nullable()
                    ->after('occurred_at')
                    ->constrained('locations')
                    ->nullOnDelete();
            }

            $table->string('location_name', 150)->nullable()->change();
            $table->decimal('latitude', 10, 7)->nullable()->change();
            $table->decimal('longitude', 10, 7)->nullable()->change();
        });

        // Backfill status and event_category from existing rows safely
        DB::table('tracking_events')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('tracking_events')
                    ->where('id', $row->id)
                    ->update([
                        'status' => $row->status_after_event ?: 'CREATED',
                        'event_category' => $row->is_exception ? 'EXCEPTION' : 'NORMAL',
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            if (Schema::hasColumn('tracking_events', 'location_id')) {
                $table->dropConstrainedForeignId('location_id');
            }
            if (Schema::hasColumn('tracking_events', 'event_category')) {
                $table->dropIndex(['event_category']);
                $table->dropColumn('event_category');
            }
            if (Schema::hasColumn('tracking_events', 'status')) {
                $table->dropIndex(['status']);
                $table->dropColumn('status');
            }
        });
    }
};

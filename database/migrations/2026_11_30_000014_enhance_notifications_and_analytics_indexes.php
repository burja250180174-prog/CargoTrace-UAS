<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (! Schema::hasColumn('notifications', 'exception_id')) {
                $table->foreignId('exception_id')
                    ->nullable()
                    ->after('shipment_id')
                    ->constrained('shipment_exceptions')
                    ->cascadeOnDelete();
            }

            if (! Schema::hasColumn('notifications', 'event_key')) {
                $table->string('event_key', 120)
                    ->nullable()
                    ->after('type');
            }

            $existingIndexes = collect(Schema::getIndexes('notifications'))->pluck('name')->all();

            if (! in_array('notifications_user_event_unique', $existingIndexes, true)) {
                $table->unique(['user_id', 'event_key'], 'notifications_user_event_unique');
            }

            if (! in_array('notifications_user_type_index', $existingIndexes, true)) {
                $table->index(['user_id', 'type'], 'notifications_user_type_index');
            }

            if (! in_array('notifications_user_created_index', $existingIndexes, true)) {
                $table->index(['user_id', 'created_at'], 'notifications_user_created_index');
            }
        });

        Schema::table('shipments', function (Blueprint $table) {
            $existingIndexes = collect(Schema::getIndexes('shipments'))->pluck('name')->all();

            if (! in_array('shipments_created_at_index', $existingIndexes, true)) {
                $table->index('created_at', 'shipments_created_at_index');
            }

            if (! in_array('shipments_estimated_arrival_index', $existingIndexes, true)) {
                $table->index('estimated_arrival', 'shipments_estimated_arrival_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $existingIndexes = collect(Schema::getIndexes('shipments'))->pluck('name')->all();

            if (in_array('shipments_estimated_arrival_index', $existingIndexes, true)) {
                $table->dropIndex('shipments_estimated_arrival_index');
            }

            if (in_array('shipments_created_at_index', $existingIndexes, true)) {
                $table->dropIndex('shipments_created_at_index');
            }
        });

        Schema::table('notifications', function (Blueprint $table) {
            $existingIndexes = collect(Schema::getIndexes('notifications'))->pluck('name')->all();

            if (in_array('notifications_user_created_index', $existingIndexes, true)) {
                $table->dropIndex('notifications_user_created_index');
            }

            if (in_array('notifications_user_type_index', $existingIndexes, true)) {
                $table->dropIndex('notifications_user_type_index');
            }

            if (in_array('notifications_user_event_unique', $existingIndexes, true)) {
                $table->dropUnique('notifications_user_event_unique');
            }

            if (Schema::hasColumn('notifications', 'event_key')) {
                $table->dropColumn('event_key');
            }

            if (Schema::hasColumn('notifications', 'exception_id')) {
                $table->dropConstrainedForeignId('exception_id');
            }
        });
    }
};

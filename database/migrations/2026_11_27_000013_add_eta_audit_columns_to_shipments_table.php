<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'eta_updated_at')) {
                $table->timestamp('eta_updated_at')->nullable()->after('actual_arrival');
            }
            if (! Schema::hasColumn('shipments', 'eta_updated_by')) {
                $table->foreignId('eta_updated_by')
                    ->nullable()
                    ->after('eta_updated_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'eta_updated_by')) {
                $table->dropConstrainedForeignId('eta_updated_by');
            }
            if (Schema::hasColumn('shipments', 'eta_updated_at')) {
                $table->dropColumn('eta_updated_at');
            }
        });
    }
};

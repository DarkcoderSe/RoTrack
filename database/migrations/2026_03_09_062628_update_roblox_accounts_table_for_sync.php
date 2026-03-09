<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('roblox_accounts', function (Blueprint $table) {
            // Check if last_synced_at exists (it should, but just in case)
            if (! Schema::hasColumn('roblox_accounts', 'last_synced_at')) {
                $table->timestamp('last_synced_at')->nullable()->after('verified_at');
            }

            // sync_status was added in a previous step, but let's ensure it's here
            // or modify it if it's missing or needs changing.
            if (! Schema::hasColumn('roblox_accounts', 'sync_status')) {
                $table->enum('sync_status', ['idle', 'syncing', 'success', 'failed', 'private'])
                    ->default('idle')
                    ->after('is_active');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roblox_accounts', function (Blueprint $table) {
            $table->dropColumn(['sync_status']);
        });
    }
};

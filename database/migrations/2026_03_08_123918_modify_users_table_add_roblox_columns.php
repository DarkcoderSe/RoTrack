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
        Schema::table('users', function (Blueprint $table) {
            $table->string('roblox_id')->nullable()->unique()->after('id');
            $table->string('roblox_username')->nullable()->after('roblox_id');
            $table->string('roblox_avatar_url')->nullable()->after('roblox_username');
            $table->timestamp('roblox_verified_at')->nullable()->after('roblox_avatar_url');
            $table->string('plan')->default('free')->after('roblox_verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'roblox_id',
                'roblox_username',
                'roblox_avatar_url',
                'roblox_verified_at',
                'plan',
            ]);
        });
    }
};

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
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('roblox_item_id');
            $table->string('name');
            $table->string('thumbnail_url')->nullable();
            $table->bigInteger('rap')->default(0);
            $table->bigInteger('value')->default(0);
            $table->integer('quantity')->default(1);
            $table->boolean('is_limited')->default(false);
            $table->boolean('is_limited_unique')->default(false);
            $table->string('serial_number')->nullable();
            $table->bigInteger('original_price')->nullable();
            $table->bigInteger('asset_stock')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'roblox_item_id', 'serial_number'], 'portfolio_items_unique_user_item_serial');
        });

        Schema::create('price_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('roblox_item_id')->nullable();
            $table->bigInteger('rap');
            $table->bigInteger('value')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['user_id', 'recorded_at']);
            $table->index(['user_id', 'roblox_item_id', 'recorded_at']);
        });

        Schema::table('roblox_accounts', function (Blueprint $table) {
            $table->enum('sync_status', ['idle', 'syncing', 'success', 'failed', 'private'])->default('idle')->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roblox_accounts', function (Blueprint $table) {
            $table->dropColumn('sync_status');
        });
        Schema::dropIfExists('price_snapshots');
        Schema::dropIfExists('portfolio_items');
    }
};

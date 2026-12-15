<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'store_id'], 'orders_user_store_idx');
            $table->index(['user_id', 'is_cancelled'], 'orders_user_cancelled_idx');
            $table->index(['user_id', 'status_marketplace'], 'orders_user_status_idx');
            $table->index(['user_id', 'fix_model'], 'orders_user_fix_model_idx');
            $table->index(['user_id', 'size'], 'orders_user_size_idx');
            $table->index(['user_id', 'missing_hpp'], 'orders_user_missing_hpp_idx');
            $table->index(['user_id', 'updated_at'], 'orders_user_updated_idx');
            $table->index(['user_id', 'created_at'], 'orders_user_created_idx');
        });

        Schema::table('ad_records', function (Blueprint $table) {
            $table->index(['user_id', 'store_id'], 'ads_user_store_idx');
            $table->index(['user_id', 'date'], 'ads_user_date_idx');
            $table->index(['user_id', 'updated_at'], 'ads_user_updated_idx');
            $table->index(['user_id', 'created_at'], 'ads_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_user_store_idx');
            $table->dropIndex('orders_user_cancelled_idx');
            $table->dropIndex('orders_user_status_idx');
            $table->dropIndex('orders_user_fix_model_idx');
            $table->dropIndex('orders_user_size_idx');
            $table->dropIndex('orders_user_missing_hpp_idx');
            $table->dropIndex('orders_user_updated_idx');
            $table->dropIndex('orders_user_created_idx');
        });

        Schema::table('ad_records', function (Blueprint $table) {
            $table->dropIndex('ads_user_store_idx');
            $table->dropIndex('ads_user_date_idx');
            $table->dropIndex('ads_user_updated_idx');
            $table->dropIndex('ads_user_created_idx');
        });
    }
};

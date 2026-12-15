<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_deletions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('table_name', 64)->index();
            $table->unsignedBigInteger('record_id');
            $table->timestamp('deleted_at')->useCurrent();
            $table->index(['user_id', 'table_name', 'deleted_at'], 'sync_del_user_table_deleted_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_deletions');
    }
};

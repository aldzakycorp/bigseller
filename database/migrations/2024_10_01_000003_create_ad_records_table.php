<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_records', function (Blueprint $table) {
            $table->id();
            $table->string('store')->default('Lainnya')->index();
            $table->string('source_file')->nullable();
            $table->string('date')->nullable();
            $table->text('campaign_name')->nullable();
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedBigInteger('sold')->default(0);
            $table->decimal('gmv', 15, 2)->default(0);
            $table->decimal('cost', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_records');
    }
};

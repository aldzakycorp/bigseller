<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hpp_entries', function (Blueprint $table) {
            $table->id();
            $table->string('model');
            $table->string('size', 30);
            $table->decimal('hpp', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['model', 'size']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hpp_entries');
    }
};

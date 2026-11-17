<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('bigseller_name')->nullable()->after('name');
            $table->string('ads_name')->nullable()->after('bigseller_name');
        });

        $defaultAdsNames = [
            'collection' => 'al_dzaky',
            'clothes' => 'al.dzaky',
            'hh' => '_dzaky',
        ];

        foreach (DB::table('stores')->orderBy('id')->get() as $store) {
            DB::table('stores')->where('id', $store->id)->update([
                'bigseller_name' => $store->name,
                'ads_name' => $defaultAdsNames[$store->slug] ?? $store->name,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['bigseller_name', 'ads_name']);
        });
    }
};

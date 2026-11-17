<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('keywords')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'slug']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->index();
            $table->foreignId('store_id')->nullable()->after('user_id')->index();
        });

        Schema::table('ad_records', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->index();
            $table->foreignId('store_id')->nullable()->after('user_id')->index();
        });

        Schema::table('hpp_entries', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->index();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['key']);
            $table->foreignId('user_id')->nullable()->after('id')->index();
            $table->unique(['user_id', 'key']);
        });

        Schema::table('hpp_entries', function (Blueprint $table) {
            $table->dropUnique(['model', 'size']);
            $table->unique(['user_id', 'model', 'size']);
        });

        $firstUser = DB::table('users')->orderBy('id')->first();

        if (! $firstUser) {
            return;
        }

        $defaults = [
            ['name' => 'Collection', 'slug' => 'collection', 'keywords' => 'coll,colection,collection', 'sort_order' => 1],
            ['name' => 'Clothes', 'slug' => 'clothes', 'keywords' => 'cloth,clothes', 'sort_order' => 2],
            ['name' => 'H&H', 'slug' => 'hh', 'keywords' => 'h&h,h & h,hnh', 'sort_order' => 3],
        ];

        foreach (DB::table('users')->orderBy('id')->pluck('id') as $userId) {
            foreach ($defaults as $store) {
                DB::table('stores')->insert($store + [
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $storeIds = DB::table('stores')
            ->where('user_id', $firstUser->id)
            ->pluck('id', 'name')
            ->all();

        $normalize = function (?string $name): string {
            $lower = strtolower((string) $name);

            if (str_contains($lower, 'coll') || str_contains($lower, 'colection') || str_contains($lower, 'collection')) {
                return 'Collection';
            }
            if (str_contains($lower, 'cloth') || str_contains($lower, 'clothes')) {
                return 'Clothes';
            }
            if (str_contains($lower, 'h&h') || str_contains($lower, 'h & h') || str_contains($lower, 'hnh')) {
                return 'H&H';
            }

            return trim((string) $name);
        };

        DB::table('orders')->whereNull('user_id')->update(['user_id' => $firstUser->id]);
        DB::table('ad_records')->whereNull('user_id')->update(['user_id' => $firstUser->id]);
        DB::table('hpp_entries')->whereNull('user_id')->update(['user_id' => $firstUser->id]);
        DB::table('settings')->whereNull('user_id')->update(['user_id' => $firstUser->id]);

        DB::table('orders')->select('id', 'nama_toko')->orderBy('id')->chunk(1000, function ($orders) use ($storeIds, $normalize) {
            foreach ($orders as $order) {
                $storeId = $storeIds[$normalize($order->nama_toko)] ?? null;

                if ($storeId) {
                    DB::table('orders')->where('id', $order->id)->update(['store_id' => $storeId]);
                }
            }
        });

        DB::table('ad_records')->select('id', 'store')->orderBy('id')->chunk(1000, function ($ads) use ($storeIds, $normalize) {
            foreach ($ads as $ad) {
                $name = $normalize($ad->store);
                $storeId = $storeIds[$name] ?? null;
                $updates = ['store_id' => $storeId];

                if ($storeId) {
                    $updates['store'] = $name;
                }

                DB::table('ad_records')->where('id', $ad->id)->update($updates);
            }
        });
    }

    public function down(): void
    {
        Schema::table('hpp_entries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'model', 'size']);
            $table->unique(['model', 'size']);
            $table->dropColumn('user_id');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'key']);
            $table->dropColumn('user_id');
            $table->unique(['key']);
        });

        Schema::table('ad_records', function (Blueprint $table) {
            $table->dropColumn(['user_id', 'store_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['user_id', 'store_id']);
        });

        Schema::dropIfExists('stores');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $defaults = [
        ['name' => 'Collection', 'slug' => 'collection', 'keywords' => 'coll,colection,collection', 'sort_order' => 1],
        ['name' => 'Clothes', 'slug' => 'clothes', 'keywords' => 'cloth,clothes', 'sort_order' => 2],
        ['name' => 'H&H', 'slug' => 'hh', 'keywords' => 'h&h,h & h,hnh', 'sort_order' => 3],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('stores')) {
            return;
        }

        $this->ensureDefaultStores();

        $firstUser = DB::table('users')->orderBy('id')->first();

        if (! $firstUser) {
            return;
        }

        $this->assignOrphanedRows((int) $firstUser->id);
        $this->backfillStoreIds();
    }

    public function down(): void
    {
        // Data backfill tidak dibalik.
    }

    private function ensureDefaultStores(): void
    {
        foreach (DB::table('users')->orderBy('id')->pluck('id') as $userId) {
            foreach ($this->defaults as $store) {
                $exists = DB::table('stores')
                    ->where('user_id', $userId)
                    ->where('slug', $store['slug'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('stores')->insert($store + [
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function assignOrphanedRows(int $userId): void
    {
        foreach (['orders', 'ad_records', 'hpp_entries'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                DB::table($table)->whereNull('user_id')->update(['user_id' => $userId]);
            }
        }

        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'user_id')) {
            $keys = DB::table('settings')->whereNull('user_id')->pluck('key')->all();

            foreach ($keys as $key) {
                $owned = DB::table('settings')->where('user_id', $userId)->where('key', $key)->exists();

                if ($owned) {
                    DB::table('settings')->whereNull('user_id')->where('key', $key)->delete();
                } else {
                    DB::table('settings')->whereNull('user_id')->where('key', $key)->update(['user_id' => $userId]);
                }
            }
        }
    }

    private function backfillStoreIds(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('ad_records')) {
            return;
        }

        $storesByUser = [];

        foreach (DB::table('stores')->orderBy('sort_order')->orderBy('id')->get() as $store) {
            $storesByUser[$store->user_id][] = $store;
        }

        foreach ($storesByUser as $userId => $stores) {
            DB::table('orders')
                ->where('user_id', $userId)
                ->whereNull('store_id')
                ->select('id', 'nama_toko')
                ->orderBy('id')
                ->chunkById(1000, function ($rows) use ($stores) {
                    foreach ($rows as $row) {
                        $storeId = $this->matchStore($stores, $row->nama_toko);

                        if ($storeId !== null) {
                            DB::table('orders')->where('id', $row->id)->update(['store_id' => $storeId]);
                        }
                    }
                });

            DB::table('ad_records')
                ->where('user_id', $userId)
                ->whereNull('store_id')
                ->select('id', 'store')
                ->orderBy('id')
                ->chunkById(1000, function ($rows) use ($stores) {
                    foreach ($rows as $row) {
                        $storeId = $this->matchStore($stores, $row->store);

                        if ($storeId !== null) {
                            DB::table('ad_records')->where('id', $row->id)->update(['store_id' => $storeId]);
                        }
                    }
                });
        }
    }

    private function matchStore(array $stores, ?string $name): ?int
    {
        $name = strtolower(trim((string) $name));

        if ($name === '') {
            return null;
        }

        foreach ($stores as $store) {
            $terms = array_filter(array_map(
                fn ($value) => strtolower(trim((string) $value)),
                explode(',', (string) $store->keywords)
            ));
            $terms[] = strtolower(trim((string) $store->name));

            foreach ($terms as $term) {
                if ($term !== '' && str_contains($name, $term)) {
                    return (int) $store->id;
                }
            }
        }

        return null;
    }
};

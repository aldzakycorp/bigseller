<?php

namespace App\Services;

use App\Models\AdRecord;
use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Support\DefaultData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DemoDataService
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function load(): void
    {
        $userId = Auth::id() ?? User::query()->orderBy('id')->value('id');

        if ($userId === null) {
            throw new \RuntimeException('Tidak ada pengguna aktif. Buat akun terlebih dahulu.');
        }

        $userId = (int) $userId;
        $stores = Store::mapFor($userId);

        DB::transaction(function () use ($userId, $stores) {
            if (HppEntry::query()->withoutGlobalScope('user')->where('user_id', $userId)->count() === 0) {
                HppEntry::query()->insert(array_map(
                    fn ($row) => $row + ['user_id' => $userId, 'created_at' => now(), 'updated_at' => now()],
                    DefaultData::hpp()
                ));
            }

            Order::query()->withoutGlobalScope('user')->where('user_id', $userId)->delete();
            AdRecord::query()->withoutGlobalScope('user')->where('user_id', $userId)->delete();

            Order::query()->insert(array_map(
                fn ($row) => $row + [
                    'user_id' => $userId,
                    'store_id' => Store::resolveIdFromMap($stores, $row['nama_toko'] ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                DefaultData::orders()
            ));

            AdRecord::query()->insert(array_map(
                fn ($row) => $row + [
                    'user_id' => $userId,
                    'store_id' => Store::resolveIdFromMap($stores, $row['store'] ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                DefaultData::ads()
            ));
        });

        $this->calculator->recalculate($userId);
    }
}

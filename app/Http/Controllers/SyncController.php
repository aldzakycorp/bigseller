<?php

namespace App\Http\Controllers;

use App\Models\AdRecord;
use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Store;
use App\Models\SyncDeletion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SyncController extends Controller
{
    public function version(Request $request)
    {
        return response()->json([
            'version' => $this->currentVersion(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function changes(Request $request)
    {
        $since = $this->parseSince($request->query('since'));
        $limit = min(max((int) $request->query('limit', 500), 1), 1000);

        $orders = Order::query()
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        $ads = AdRecord::query()
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        $hpp = HppEntry::query()
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        $stores = Store::query()
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        $deletions = SyncDeletion::query()
            ->where('user_id', $request->user()->id)
            ->when($since, fn ($q) => $q->where('deleted_at', '>', $since))
            ->orderBy('deleted_at')
            ->limit($limit)
            ->get(['id', 'table_name', 'record_id', 'deleted_at']);

        $hasChanges = $orders->isNotEmpty() || $ads->isNotEmpty() || $hpp->isNotEmpty() || $stores->isNotEmpty() || $deletions->isNotEmpty();

        return response()->json([
            'version' => $this->currentVersion(),
            'server_time' => now()->toIso8601String(),
            'since' => $since?->toIso8601String(),
            'has_changes' => $hasChanges,
            'changes' => [
                'orders' => ['upserted' => $orders, 'deleted' => $deletions->where('table_name', 'orders')->values()],
                'ad_records' => ['upserted' => $ads, 'deleted' => $deletions->where('table_name', 'ad_records')->values()],
                'hpp_entries' => ['upserted' => $hpp, 'deleted' => $deletions->where('table_name', 'hpp_entries')->values()],
                'stores' => ['upserted' => $stores, 'deleted' => $deletions->where('table_name', 'stores')->values()],
            ],
        ]);
    }

    private function currentVersion(): string
    {
        $max = function ($query) {
            $value = $query->max('updated_at');
            return $value ? Carbon::parse($value)->toIso8601String() : '';
        };

        $parts = [
            $max(Order::query()),
            $max(AdRecord::query()),
            $max(HppEntry::query()),
            $max(Store::query()),
            $max(Setting::query()),
            (string) (SyncDeletion::query()->where('user_id', auth()->id())->max('id') ?? ''),
            (string) Order::query()->count(),
            (string) AdRecord::query()->count(),
        ];

        return sha1(implode('|', $parts));
    }

    private function parseSince($value): ?Carbon
    {
        if (!$value) return null;
        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}

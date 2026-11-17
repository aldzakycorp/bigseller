<?php

namespace App\Services;

use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderCalculator
{
    public const SIZE_PRIORITY = ['6XL', '5XL', '4XL', '3XL', '2XL', 'XL', 'L', 'M', 'S'];

    public function recalculate(?int $userId = null): void
    {
        foreach ($this->targetUserIds($userId) as $id) {
            $this->recalculateForUser($id);
        }
    }

    private function targetUserIds(?int $userId): array
    {
        if ($userId !== null) {
            return [$userId];
        }

        if (Auth::check()) {
            return [(int) Auth::id()];
        }

        $ids = User::query()->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (count($ids) === 0) {
            $ids = Order::query()
                ->withoutGlobalScope('user')
                ->whereNotNull('user_id')
                ->distinct()
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return $ids;
    }

    private function recalculateForUser(int $userId): void
    {
        $includeTrxFee = Setting::boolFor($userId, 'include_trx_fee', false);
        $includeShopVoucher = Setting::boolFor($userId, 'include_shop_voucher', false);

        $hppEntries = HppEntry::query()
            ->withoutGlobalScope('user')
            ->where('user_id', $userId)
            ->get();
        $hppLookup = [];
        $customModels = [];
        $allSizes = self::SIZE_PRIORITY;

        foreach ($hppEntries as $entry) {
            $hppLookup[$this->lookupKey($entry->model, $entry->size)] = (float) $entry->hpp;
            $customModels[] = $entry->model;
            $allSizes[] = strtoupper($entry->size);
        }

        $customModels = array_values(array_unique($customModels));
        $allSizes = array_values(array_unique($allSizes));
        usort($allSizes, fn ($a, $b) => strlen($b) <=> strlen($a));

        $orderCounts = DB::table('orders')
            ->select('nomor_pesanan', DB::raw('COUNT(*) as total'))
            ->where('user_id', $userId)
            ->whereNotNull('nomor_pesanan')
            ->where('nomor_pesanan', '<>', '')
            ->groupBy('nomor_pesanan')
            ->pluck('total', 'nomor_pesanan')
            ->all();

        DB::transaction(function () use ($userId, $includeTrxFee, $includeShopVoucher, $hppLookup, $customModels, $allSizes, $orderCounts) {
            Order::query()
                ->withoutGlobalScope('user')
                ->where('user_id', $userId)
                ->select([
                    'id', 'user_id', 'status_marketplace', 'nomor_pesanan', 'nama_produk', 'sku', 'nama_variasi',
                    'jumlah', 'subtotal_produk', 'biaya_pengelolaan', 'biaya_transaksi', 'voucher_toko',
                    'override_model', 'override_size',
                ])
                ->chunkById(500, function ($orders) use ($userId, $includeTrxFee, $includeShopVoucher, $hppLookup, $customModels, $allSizes, $orderCounts) {
                    $payload = [];

                    foreach ($orders as $order) {
                        $payload[] = $this->calculateRow($order, $userId, $includeTrxFee, $includeShopVoucher, $hppLookup, $customModels, $allSizes, $orderCounts);
                    }

                    DB::table('orders')->upsert(
                        $payload,
                        ['id'],
                        [
                            'model1', 'model2', 'fix_model', 'size', 'warna', 'isi', 'dana_kotor',
                            'admin', 'pelepasan_dana', 'hpp_unit', 'hpp', 'omset',
                            'missing_hpp', 'is_cancelled', 'order_count',
                        ]
                    );
                });
        });
    }

    private function calculateRow($order, int $userId, bool $includeTrxFee, bool $includeShopVoucher, array $hppLookup, array $customModels, array $allSizes, array $orderCounts): array
    {
        $statusClean = strtolower(trim((string) $order->status_marketplace));
        $isCancelled = in_array($statusClean, ['cancellation', 'dibatalkan', 'cancelled', 'unpaid', 'belum bayar', 'belum dibayar'], true);

        $orderNo = trim((string) $order->nomor_pesanan);
        $orderCount = $orderNo !== '' ? (int) ($orderCounts[$orderNo] ?? 1) : 0;

        $base = [
            'id' => $order->id,
            'user_id' => $order->user_id ?: $userId,
            'order_count' => $orderCount,
            'is_cancelled' => $isCancelled ? 1 : 0,
        ];

        if ($isCancelled) {
            return $base + [
                'model1' => null,
                'model2' => null,
                'fix_model' => null,
                'size' => null,
                'warna' => null,
                'isi' => 0,
                'dana_kotor' => 0,
                'admin' => 0,
                'pelepasan_dana' => 0,
                'hpp_unit' => 0,
                'hpp' => 0,
                'omset' => 0,
                'missing_hpp' => 0,
            ];
        }

        $model1 = $this->detectModelKeyword((string) $order->nama_produk, $customModels);
        $model2 = $this->detectModelKeyword((string) $order->sku, $customModels);

        $fixModel = ($order->override_model !== null && $order->override_model !== '')
            ? $order->override_model
            : ($model2 !== '' ? $model2 : $model1);

        $detectedSize = $this->detectSize((string) $order->nama_variasi, $allSizes);
        $size = ($order->override_size !== null && $order->override_size !== '')
            ? $order->override_size
            : $detectedSize;

        $warna = $this->extractCleanColor((string) $order->nama_variasi, $detectedSize !== '' ? $detectedSize : $size);

        $isi = $this->parseNumeric($order->jumlah);
        $danaKotor = $this->parseNumeric($order->subtotal_produk);

        $admin = 0.0;
        if ($orderNo !== '' && $orderCount > 0) {
            $totalOrderFee = $this->parseNumeric($order->biaya_pengelolaan);
            if ($includeTrxFee) {
                $totalOrderFee += $this->parseNumeric($order->biaya_transaksi);
            }
            if ($includeShopVoucher) {
                $totalOrderFee += $this->parseNumeric($order->voucher_toko);
            }
            $admin = ($totalOrderFee / $orderCount) * $isi;
        }

        $pelepasanDana = $danaKotor - $admin;

        $hppUnit = ($fixModel !== '' && $size !== '')
            ? ($hppLookup[$this->lookupKey($fixModel, $size)] ?? null)
            : null;

        $hasGross = $danaKotor > 0;
        $hasValidHpp = $hasGross && $hppUnit !== null;
        $hpp = $hasValidHpp ? ($hppUnit * $isi) : null;
        $omset = $hasValidHpp ? ($pelepasanDana - $hpp) : null;

        return $base + [
            'model1' => $model1 !== '' ? $model1 : null,
            'model2' => $model2 !== '' ? $model2 : null,
            'fix_model' => $fixModel !== '' ? $fixModel : null,
            'size' => $size !== '' ? $size : null,
            'warna' => $warna !== '' ? $warna : null,
            'isi' => $isi,
            'dana_kotor' => $danaKotor,
            'admin' => $admin,
            'pelepasan_dana' => $pelepasanDana,
            'hpp_unit' => $hppUnit,
            'hpp' => $hpp,
            'omset' => $omset,
            'missing_hpp' => ($hasGross && $hppUnit === null) ? 1 : 0,
        ];
    }

    private function lookupKey(string $model, string $size): string
    {
        return strtolower(trim($model)).'|'.strtoupper(trim($size));
    }

    public function detectModelKeyword(string $text, array $customModels = []): string
    {
        if ($text === '') {
            return '';
        }

        $lower = strtolower($text);

        if (str_contains($lower, 'hoodie')) {
            return 'Hoodie';
        }
        if (str_contains($lower, 'sweater')) {
            return 'Sweater';
        }
        if (str_contains($lower, 'pendek')) {
            return 'Pendek';
        }
        if (str_contains($lower, 'panjang')) {
            return 'Panjang';
        }

        foreach (array_unique($customModels) as $model) {
            if ($model !== '' && str_contains($lower, strtolower($model))) {
                return $model;
            }
        }

        return '';
    }

    public function detectSize(string $variationText, array $allSizes = []): string
    {
        if ($variationText === '') {
            return '';
        }

        $upper = strtoupper($variationText);
        $sizes = array_values(array_unique(array_merge(self::SIZE_PRIORITY, array_map('strtoupper', $allSizes))));
        usort($sizes, fn ($a, $b) => strlen($b) <=> strlen($a));

        foreach ($sizes as $size) {
            if ($size !== '' && str_contains($upper, $size)) {
                return $size;
            }
        }

        return '';
    }

    public function extractCleanColor(string $variationText, string $detectedSize): string
    {
        if ($variationText === '') {
            return '';
        }

        $text = strtolower($variationText);
        if ($detectedSize !== '') {
            $text = preg_replace('/'.preg_quote(strtolower($detectedSize), '/').'/i', '', $text) ?? $text;
        }

        $text = str_replace([',', '-'], ['', ' '], $text);

        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }

    public function parseNumeric($value): float
    {
        if ($value === null || $value === '' || $value === false) {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return is_nan((float) $value) ? 0.0 : (float) $value;
        }

        $str = trim((string) $value);
        if ($str === '') {
            return 0.0;
        }

        $str = preg_replace('/[^0-9.,\-]/', '', $str) ?? '';

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $str)) {
            $str = str_replace('.', '', $str);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+$/', $str)) {
            $str = str_replace(',', '', $str);
        } else {
            $str = str_replace(',', '.', $str);
        }

        $parsed = (float) $str;

        return is_nan($parsed) ? 0.0 : $parsed;
    }
}

<?php

namespace App\Services;

use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Setting;
use App\Models\SkuModelRule;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderCalculator
{
    public const SIZE_PRIORITY = ['6XL', '5XL', '4XL', '3XL', '2XL', 'XL', 'L', 'M', 'S'];

    public const DEFAULT_MODELS = ['Hoodie', 'Sweater', 'Pendek', 'Panjang'];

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
            $entrySize = $this->normalizeSize((string) $entry->size) ?: strtoupper(trim((string) $entry->size));
            $hppLookup[$this->lookupKey($entry->model, $entrySize)] = (float) $entry->hpp;
            $customModels[] = $entry->model;
            $allSizes[] = $entrySize;
        }

        $customModels = array_values(array_unique($customModels));
        $allSizes = array_values(array_unique($allSizes));
        usort($allSizes, fn ($a, $b) => strlen($b) <=> strlen($a));

        $skuRules = $this->skuModelRulesFor($userId);

        $orderAggregates = DB::table('orders')
            ->select('nomor_pesanan', DB::raw('COUNT(*) as total'), DB::raw('SUM(jumlah) as total_qty'))
            ->where('user_id', $userId)
            ->whereNotNull('nomor_pesanan')
            ->where('nomor_pesanan', '<>', '')
            ->groupBy('nomor_pesanan')
            ->get();

        $orderCounts = [];
        $orderTotalQtys = [];
        foreach ($orderAggregates as $agg) {
            $orderCounts[$agg->nomor_pesanan] = (int) $agg->total;
            $orderTotalQtys[$agg->nomor_pesanan] = (float) $agg->total_qty;
        }

        DB::transaction(function () use ($userId, $includeTrxFee, $includeShopVoucher, $hppLookup, $customModels, $allSizes, $skuRules, $orderCounts, $orderTotalQtys) {
            Order::query()
                ->withoutGlobalScope('user')
                ->where('user_id', $userId)
                ->select([
                    'id', 'user_id', 'status_marketplace', 'nomor_pesanan', 'nama_produk', 'sku', 'nama_variasi',
                    'jumlah', 'subtotal_produk', 'biaya_pengelolaan', 'biaya_transaksi', 'voucher_toko',
                    'override_model', 'override_size',
                ])
                ->chunkById(500, function ($orders) use ($userId, $includeTrxFee, $includeShopVoucher, $hppLookup, $customModels, $allSizes, $skuRules, $orderCounts, $orderTotalQtys) {
                    $payload = [];

                    foreach ($orders as $order) {
                        $payload[] = $this->calculateRow($order, $userId, $includeTrxFee, $includeShopVoucher, $hppLookup, $customModels, $allSizes, $skuRules, $orderCounts, $orderTotalQtys);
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

    private function calculateRow($order, int $userId, bool $includeTrxFee, bool $includeShopVoucher, array $hppLookup, array $customModels, array $allSizes, array $skuRules, array $orderCounts, array $orderTotalQtys): array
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
        $model2 = $this->detectModelKeyword((string) $order->sku, $customModels, $skuRules);

        $fixModel = ($order->override_model !== null && $order->override_model !== '')
            ? $order->override_model
            : ($model2 !== '' ? $model2 : $model1);

        $detectedSize = $this->detectSizeFromVariation((string) $order->nama_variasi, $allSizes);
        $size = ($order->override_size !== null && $order->override_size !== '')
            ? ($this->normalizeSize((string) $order->override_size, $allSizes) ?: trim((string) $order->override_size))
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
            $totalOrderQty = (float) ($orderTotalQtys[$orderNo] ?? 0);
            $admin = $totalOrderQty > 0
                ? ($totalOrderFee / $totalOrderQty) * $isi
                : ($totalOrderFee / $orderCount);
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

    /**
     * Aturan pembacaan model dari SKU milik satu pengguna.
     * Diurutkan dari kata kunci terpanjang agar aturan paling spesifik menang.
     *
     * @return array<int, array{keyword: string, model: string}>
     */
    public function skuModelRulesFor(int $userId): array
    {
        return SkuModelRule::query()
            ->withoutGlobalScope('user')
            ->where('user_id', $userId)
            ->orderByRaw('LENGTH(keyword) DESC')
            ->orderBy('id')
            ->get(['keyword', 'model'])
            ->map(fn (SkuModelRule $rule) => [
                'keyword' => (string) $rule->keyword,
                'model' => (string) $rule->model,
            ])
            ->all();
    }

    public function detectModelKeyword(string $text, array $customModels = [], array $rules = []): string
    {
        if ($text === '') {
            return '';
        }

        $lower = strtolower($text);

        if (count($rules) > 0) {
            $sorted = $rules;
            usort($sorted, fn ($a, $b) => strlen((string) ($b['keyword'] ?? '')) <=> strlen((string) ($a['keyword'] ?? '')));

            foreach ($sorted as $rule) {
                $keyword = strtolower(trim((string) ($rule['keyword'] ?? '')));
                $model = trim((string) ($rule['model'] ?? ''));

                if ($keyword !== '' && $model !== '' && str_contains($lower, $keyword)) {
                    return $model;
                }
            }
        }

        foreach (self::DEFAULT_MODELS as $defaultModel) {
            if (str_contains($lower, strtolower($defaultModel))) {
                return $defaultModel;
            }
        }

        foreach (array_unique($customModels) as $model) {
            if ($model !== '' && str_contains($lower, strtolower($model))) {
                return $model;
            }
        }

        return '';
    }

    /**
     * Normalisasi satu token ukuran, termasuk alias beruntun seperti XXL/XXXL/XXXXL.
     * Mengembalikan string kosong jika token bukan ukuran yang dikenal.
     */
    public function normalizeSize(string $value, array $extraSizes = []): string
    {
        $token = strtoupper(trim($value));
        $token = trim($token, " \t\n\r\0\x0B.,;:-/");

        if ($token === '') {
            return '';
        }

        $token = $this->expandSizeAlias($token);

        // 2XL, 3XL, ... 7XL, dst. selalu dianggap ukuran yang valid.
        if (preg_match('/^\d+XL$/', $token)) {
            return $token;
        }

        $known = array_unique(array_merge(
            self::SIZE_PRIORITY,
            array_map(fn ($size) => $this->expandSizeAlias(strtoupper(trim((string) $size))), $extraSizes)
        ));

        return in_array($token, $known, true) ? $token : '';
    }

    /**
     * Ubah alias beruntun menjadi bentuk angka: XXL => 2XL, XXXL => 3XL,
     * XXXXL => 4XL, XXXXXL => 5XL, dan seterusnya.
     */
    public function expandSizeAlias(string $token): string
    {
        $token = strtoupper(trim($token));

        if (preg_match('/^(X{2,})L$/', $token, $matches)) {
            return strlen($matches[1]).'XL';
        }

        return $token;
    }

    /**
     * Size diambil dari Nama Variasi bagian paling belakang setelah tanda koma.
     * Contoh: "Hitam, XXL" => 2XL, "Hitam-L" => L.
     * Hanya token utuh yang dianggap ukuran agar warna seperti "Hitam" tidak salah terbaca.
     */
    public function detectSizeFromVariation(string $variationText, array $allSizes = []): string
    {
        $text = trim($variationText);

        if ($text === '') {
            return '';
        }

        $segments = explode(',', $text);
        $tail = trim((string) end($segments));

        $size = $this->normalizeSize($tail, $allSizes);
        if ($size !== '') {
            return $size;
        }

        // Variasi kadang digabung dengan tanda hubung/spasi, mis. "Hitam-L" atau "Hitam L".
        $tokens = preg_split('/[^A-Za-z0-9]+/u', $tail) ?: [];

        for ($i = count($tokens) - 1; $i >= 0; $i--) {
            $size = $this->normalizeSize($tokens[$i], $allSizes);
            if ($size !== '') {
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
            $canonical = $this->expandSizeAlias(strtoupper(trim($detectedSize)));
            $sizeTokens = [$canonical];

            // Hapus juga bentuk aliasnya, mis. size 5XL ditulis XXXXXL.
            if (preg_match('/^(\d+)XL$/', $canonical, $matches) && (int) $matches[1] >= 2) {
                $sizeTokens[] = str_repeat('X', (int) $matches[1]).'L';
            }

            foreach (array_unique($sizeTokens) as $sizeToken) {
                $text = preg_replace('/'.preg_quote(strtolower($sizeToken), '/').'/i', '', $text) ?? $text;
            }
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

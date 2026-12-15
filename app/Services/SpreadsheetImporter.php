<?php

namespace App\Services;

use App\Models\AdRecord;
use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Store;
use App\Support\Tanggal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SpreadsheetImporter
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function importOrders(UploadedFile $file): array
    {
        $userId = $this->requireUserId();
        $workbook = $this->loadWorkbook($file);

        $dbSheetName = collect($workbook->getSheetNames())
            ->first(fn ($name) => strtolower($name) === 'database');

        if ($dbSheetName) {
            $this->importHppSheet($workbook->getSheetByName($dbSheetName)->toArray(null, true, false, false), $userId);
        }

        $orderSheetName = collect($workbook->getSheetNames())
            ->first(fn ($name) => strtolower($name) !== 'database') ?? $workbook->getSheetNames()[0];

        $rows = $workbook->getSheetByName($orderSheetName)->toArray(null, true, false, false);

        if (count($rows) < 2) {
            throw new \RuntimeException('File Excel kosong atau tidak memiliki baris data pesanan.');
        }

        $headers = array_map(fn ($h) => $this->normalizeHeader($h), $rows[0] ?? []);

        $colMap = [
            'waktu_pesanan' => $this->findColIndex($headers, ['waktu pesanan dibuat', 'waktu pesanan', 'tanggal'], 0),
            'nama_toko' => $this->findColIndex($headers, ['nama panggilan toko bigseller', 'nama toko', 'toko'], 1),
            'nama_produk' => $this->findColIndex($headers, ['nama produk', 'judul produk', 'produk'], 2),
            'sku' => $this->findColIndex($headers, ['sku', 'nomor referensi sku', 'sku induk'], 3),
            'nama_variasi' => $this->findColIndex($headers, ['nama variasi', 'variasi'], 4),
            'harga_satuan' => $this->findColIndex($headers, ['harga satuan', 'harga awal'], 5),
            'jumlah' => $this->findColIndex($headers, ['jumlah', 'qty', 'kuantitas'], 6),
            'subtotal_produk' => $this->findColIndex($headers, ['subtotal produk', 'total harga produk', 'subtotal'], 7),
            'biaya_pengelolaan' => $this->findColIndex($headers, ['biaya pengelolaan', 'biaya admin', 'biaya layanan'], 8),
            'biaya_transaksi' => $this->findColIndex($headers, ['biaya transaksi'], 9),
            'voucher_toko' => $this->findColIndex($headers, ['voucher toko', 'voucher ditanggung penjual'], 10),
            'voucher' => $this->findColIndex($headers, ['voucher', 'voucher platform'], 11),
            'metode_pembayaran' => $this->findColIndex($headers, ['metode pembayaran'], 12),
            'nomor_pesanan' => $this->findColIndex($headers, ['nomor pesanan', 'no. pesanan', 'order id'], 13),
            'nomor_resi' => $this->findColIndex($headers, ['nomor resi', 'no. resi', 'resi'], 14),
            'waktu_dikirim' => $this->findColIndex($headers, ['waktu dikirim', 'tanggal dikirim'], 15),
            'status_marketplace' => $this->findColIndex($headers, ['status marketplace', 'status pesanan', 'status'], 16),
        ];

        $parsedByKey = [];
        $duplicateCount = 0;

        foreach (array_slice($rows, 1) as $r) {
            if (! is_array($r) || count($r) === 0) {
                continue;
            }

            $cell = fn (string $key) => $r[$colMap[$key]] ?? null;

            $hasData = collect([
                $cell('waktu_pesanan'), $cell('nama_toko'), $cell('nama_produk'),
                $cell('sku'), $cell('nama_variasi'), $cell('nomor_pesanan'),
            ])->contains(fn ($v) => $v !== null && trim((string) $v) !== '');

            if (! $hasData) {
                continue;
            }

            $row = [
                'waktu_pesanan' => $this->stringOrNull($cell('waktu_pesanan')),
                'nama_toko' => $this->stringOrNull($cell('nama_toko')),
                'nama_produk' => $this->stringOrNull($cell('nama_produk')),
                'sku' => $this->stringOrNull($cell('sku')),
                'nama_variasi' => $this->stringOrNull($cell('nama_variasi')),
                'harga_satuan' => $this->calculator->parseNumeric($cell('harga_satuan')),
                'jumlah' => $this->calculator->parseNumeric($cell('jumlah')),
                'subtotal_produk' => $this->calculator->parseNumeric($cell('subtotal_produk')),
                'biaya_pengelolaan' => $this->calculator->parseNumeric($cell('biaya_pengelolaan')),
                'biaya_transaksi' => $this->calculator->parseNumeric($cell('biaya_transaksi')),
                'voucher_toko' => $this->calculator->parseNumeric($cell('voucher_toko')),
                'voucher' => $this->calculator->parseNumeric($cell('voucher')),
                'metode_pembayaran' => $this->stringOrNull($cell('metode_pembayaran')),
                'nomor_pesanan' => trim((string) ($cell('nomor_pesanan') ?? '')),
                'nomor_resi' => trim((string) ($cell('nomor_resi') ?? '')),
                'waktu_dikirim' => $this->stringOrNull($cell('waktu_dikirim')),
                'status_marketplace' => trim((string) ($cell('status_marketplace') ?? '')),
            ];

            $key = $this->orderKey($row);

            if (isset($parsedByKey[$key])) {
                $duplicateCount++;
            }

            // Data yang lebih baru (baris berikutnya) menimpa data lama untuk key yang sama.
            $parsedByKey[$key] = $row;
        }

        $parsed = array_values($parsedByKey);

        if (count($parsed) === 0) {
            throw new \RuntimeException('File yang diunggah adalah template kosong (tidak ada data pesanan di kolom A-Q).');
        }

        $stats = DB::transaction(fn () => $this->syncOrders($parsed, $userId));

        return [
            'count' => count($parsed),
            'duplicates' => $duplicateCount,
            'inserted' => $stats['inserted'],
            'updated' => $stats['updated'],
            'unchanged' => $stats['unchanged'],
            'deduped_existing' => $stats['deduped_existing'],
            'skipped_unregistered' => $stats['skipped_unregistered'],
        ];
    }

    private function syncOrders(array $rows, int $userId): array
    {
        $rawFields = [
            'waktu_pesanan', 'nama_toko', 'nama_produk', 'sku', 'nama_variasi',
            'harga_satuan', 'jumlah', 'subtotal_produk', 'biaya_pengelolaan', 'biaya_transaksi',
            'voucher_toko', 'voucher', 'metode_pembayaran', 'nomor_pesanan', 'nomor_resi',
            'waktu_dikirim', 'status_marketplace',
        ];

        $stores = Store::mapFor($userId);

        $existing = [];
        $duplicateIds = [];

        foreach (Order::query()->withoutGlobalScope('user')->where('user_id', $userId)->orderByDesc('id')->cursor() as $order) {
            $resolvedStoreId = $order->store_id ?: Store::resolveIdFromMap($stores, $order->nama_toko);

            if ($resolvedStoreId === null) {
                // Hapus order lama yang tokonya tidak terdaftar di Pengaturan.
                $duplicateIds[] = $order->id;

                continue;
            }

            $key = $this->orderKey($order->only($rawFields));

            if (isset($existing[$key])) {
                // Simpan record terbaru (id terbesar), hapus duplikat lama.
                $duplicateIds[] = $order->id;

                continue;
            }

            $existing[$key] = $order;
        }

        if (count($duplicateIds) > 0) {
            foreach (array_chunk($duplicateIds, 500) as $chunk) {
                Order::query()->withoutGlobalScope('user')->whereIn('id', $chunk)->delete();
            }
        }

        $inserts = [];
        $inserted = 0;
        $updated = 0;
        $unchanged = 0;
        $skipped_unregistered = 0;

        foreach ($rows as $row) {
            $storeId = Store::resolveIdFromMap($stores, $row['nama_toko'] ?? null);

            if ($storeId === null) {
                $skipped_unregistered++;

                continue;
            }

            $key = $this->orderKey($row);
            $match = $existing[$key] ?? null;

            if ($match === null) {
                $inserts[] = $row + [
                    'user_id' => $userId,
                    'store_id' => $storeId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $inserted++;

                continue;
            }

            if ($this->rowMatches($match, $row, $rawFields)) {
                if ((int) $match->store_id !== (int) $storeId) {
                    $match->store_id = $storeId;
                    $match->save();
                }
                $unchanged++;

                continue;
            }

            $updates = [];
            foreach ($rawFields as $field) {
                $updates[$field] = $row[$field] ?? null;
            }
            $updates['store_id'] = $storeId;
            $updates['updated_at'] = now();
            $match->update($updates);
            $updated++;
        }

        foreach (array_chunk($inserts, 500) as $chunk) {
            Order::query()->insert($chunk);
        }

        $deduped_existing = count($duplicateIds);

        return compact('inserted', 'updated', 'unchanged', 'deduped_existing', 'skipped_unregistered');
    }

    private function importHppSheet(array $rows, int $userId): void
    {
        $entries = [];

        foreach (array_slice($rows, 1) as $r) {
            if (! is_array($r) || ! isset($r[0], $r[1]) || $r[2] === null || $r[2] === '') {
                continue;
            }

            $hpp = $this->calculator->parseNumeric($r[2]);
            if ($hpp <= 0) {
                continue;
            }

            $entries[] = [
                'user_id' => $userId,
                'model' => trim((string) $r[0]),
                'size' => strtoupper(trim((string) $r[1])),
                'hpp' => $hpp,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (count($entries) === 0) {
            return;
        }

        $unique = [];
        foreach ($entries as $entry) {
            $unique[strtolower($entry['model']).'|'.$entry['size']] = $entry;
        }

        DB::transaction(function () use ($unique, $userId) {
            $existing = HppEntry::query()
                ->withoutGlobalScope('user')
                ->where('user_id', $userId)
                ->get()
                ->keyBy(fn ($entry) => strtolower((string) $entry->model).'|'.strtoupper((string) $entry->size));

            foreach ($unique as $key => $entry) {
                $current = $existing->get($key);

                if ($current === null) {
                    HppEntry::query()->insert([$entry]);

                    continue;
                }

                if ((float) $current->hpp !== (float) $entry['hpp']) {
                    $current->update(['hpp' => $entry['hpp'], 'updated_at' => now()]);
                }
            }
        });
    }

    public function importAdsFile(UploadedFile $file, ?string $forcedStore = null): array
    {
        $userId = $this->requireUserId();
        $workbook = $this->loadWorkbook($file);
        $rows = $workbook->getSheetByName($workbook->getSheetNames()[0])->toArray(null, true, false, false);

        if (count($rows) === 0) {
            throw new \RuntimeException("File iklan {$file->getClientOriginalName()} kosong.");
        }

        $stores = Store::query()->orderBy('sort_order')->orderBy('id')->get();
        $store = null;

        if ($forcedStore) {
            $forcedStore = trim($forcedStore);
            $store = ctype_digit($forcedStore)
                ? $stores->firstWhere('id', (int) $forcedStore)
                : $stores->first(fn ($s) => $s->slug === $forcedStore || $s->name === $forcedStore || $s->ads_name === $forcedStore);

            if (! $store) {
                $storeId = Store::resolveId($userId, $forcedStore, 'ads');
                $store = $storeId ? $stores->firstWhere('id', $storeId) : null;
            }
        }

        if (! $store) {
            $store = $this->detectStoreFromContent($rows, $stores);
        }

        if (! $store) {
            $lowerName = strtolower($file->getClientOriginalName());
            $store = $stores->first(function ($s) use ($lowerName) {
                $terms = array_filter(array_merge(
                    [$s->slug, $s->name, $s->ads_name],
                    explode(',', (string) $s->keywords)
                ));

                foreach ($terms as $term) {
                    $term = strtolower(trim((string) $term));

                    if ($term !== '' && str_contains($lowerName, $term)) {
                        return true;
                    }
                }

                return false;
            });
        }

        if (! $store) {
            throw new \RuntimeException("Toko tidak dapat dideteksi dari file {$file->getClientOriginalName()}. Atur Nama Iklan toko di Pengaturan.");
        }

        $storeName = $store->name;
        $normalizedStore = $storeName;
        $transactionRows = $this->extractTransactionHistoryAds($rows, $file, $normalizedStore);

        if ($transactionRows !== null) {
            if (count($transactionRows) === 0) {
                throw new \RuntimeException("Tidak ditemukan transaksi biaya iklan (Iklan/Product Ad) pada file {$file->getClientOriginalName()}.");
            }

            $stats = $this->saveAds($userId, $store, $file->getClientOriginalName(), $transactionRows);

            return [
                'count' => count($transactionRows),
                'spend' => array_sum(array_column($transactionRows, 'cost')),
                'store' => $normalizedStore,
                'file' => $file->getClientOriginalName(),
            ] + $stats;
        }

        $keywords = ['biaya', 'pengeluaran', 'spend', 'cost', 'nama iklan', 'nama produk', 'omzet', 'gmv', 'dilihat', 'klik', 'konversi', 'impresi'];

        $headerRowIdx = 0;
        $bestScore = 0;
        foreach (array_slice($rows, 0, 25, true) as $rIdx => $candidate) {
            if (! is_array($candidate)) {
                continue;
            }
            $score = 0;
            foreach ($candidate as $cell) {
                $text = strtolower(trim((string) $cell));
                if ($text !== '') {
                    foreach ($keywords as $kw) {
                        if (str_contains($text, $kw)) {
                            $score++;
                            break;
                        }
                    }
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $headerRowIdx = $rIdx;
            }
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[$headerRowIdx] ?? []);

        $costColIdx = $this->findAdsCostColumn($headers);
        $nameColIdx = $this->findColIndex($headers, ['nama iklan', 'nama produk', 'produk', 'kampanye', 'campaign', 'kata kunci', 'judul'], 0);
        $dateColIdx = $this->findColIndex($headers, ['tanggal', 'waktu', 'periode', 'date', 'tanggal mulai'], -1);
        $gmvColIdx = $this->findColIndex($headers, ['omzet penjualan', 'omzet', 'penjualan (rp)', 'gmv', 'pendapatan', 'total penjualan'], -1);
        $soldColIdx = $this->findColIndex($headers, ['produk terjual', 'terjual', 'jumlah terjual', 'konversi', 'pesanan'], -1);
        $clicksColIdx = $this->findColIndex($headers, ['jumlah klik', 'klik', 'clicks'], -1);
        $viewsColIdx = $this->findColIndex($headers, ['dilihat', 'impresi', 'impression', 'views'], -1);

        $extracted = [];

        foreach (array_slice($rows, $headerRowIdx + 1, null, true) as $i => $r) {
            if (! is_array($r) || count($r) === 0) {
                continue;
            }

            $firstCell = strtolower(trim((string) ($r[0] ?? '')));
            $nameStr = trim((string) ($r[$nameColIdx] ?? $r[1] ?? $r[0] ?? ''));

            if (in_array($firstCell, ['total', 'rata-rata', 'summary'], true) || strtolower($nameStr) === 'total') {
                continue;
            }

            $costVal = $costColIdx !== -1
                ? $this->calculator->parseNumeric($r[$costColIdx] ?? 0)
                : 0.0;

            if ($costColIdx === -1) {
                foreach (array_reverse($r) as $v) {
                    $parsed = $this->calculator->parseNumeric($v);
                    if ($parsed > 0) {
                        $costVal = $parsed;
                        break;
                    }
                }
            }

            $gmvVal = $gmvColIdx !== -1 ? $this->calculator->parseNumeric($r[$gmvColIdx] ?? 0) : 0.0;
            $soldVal = $soldColIdx !== -1 ? $this->calculator->parseNumeric($r[$soldColIdx] ?? 0) : 0.0;
            $clicksVal = $clicksColIdx !== -1 ? $this->calculator->parseNumeric($r[$clicksColIdx] ?? 0) : 0.0;
            $viewsVal = $viewsColIdx !== -1 ? $this->calculator->parseNumeric($r[$viewsColIdx] ?? 0) : 0.0;
            $dateStr = $dateColIdx !== -1 ? trim((string) ($r[$dateColIdx] ?? '')) : 'Oktober';

            if ($costVal <= 0 && $gmvVal <= 0 && $clicksVal <= 0) {
                continue;
            }

            $extracted[] = [
                'store' => $storeName,
                'source_file' => $file->getClientOriginalName(),
                'date' => $dateStr !== '' ? $dateStr : 'Oktober',
                'campaign_name' => $nameStr !== '' ? $nameStr : 'Kampanye Iklan #'.($i + 1),
                'views' => (int) round($viewsVal),
                'clicks' => (int) round($clicksVal),
                'sold' => (int) round($soldVal),
                'gmv' => $gmvVal,
                'cost' => $costVal,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (count($extracted) === 0) {
            foreach ($rows as $i => $r) {
                if (! is_array($r)) {
                    continue;
                }
                $nums = array_values(array_filter(
                    array_map(fn ($c) => $this->calculator->parseNumeric($c), $r),
                    fn ($n) => $n > 500
                ));
                if (count($nums) > 0) {
                    $extracted[] = [
                        'store' => $storeName,
                        'source_file' => $file->getClientOriginalName(),
                        'date' => 'Oktober',
                        'campaign_name' => trim((string) ($r[0] ?? $r[1] ?? 'Baris Iklan #'.($i + 1))),
                        'views' => 0,
                        'clicks' => 0,
                        'sold' => 0,
                        'gmv' => count($nums) > 1 ? max($nums) : 0,
                        'cost' => end($nums),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        if (count($extracted) === 0) {
            throw new \RuntimeException("Tidak ditemukan nominal biaya iklan pada file {$file->getClientOriginalName()}.");
        }

        $sourceName = $file->getClientOriginalName();
        $deduped = $this->dedupeAdRows($extracted);

        $stats = $this->saveAds($userId, $store, $sourceName, $deduped);

        return [
            'count' => count($deduped),
            'spend' => array_sum(array_column($deduped, 'cost')),
            'store' => $storeName,
            'file' => $sourceName,
        ] + $stats;
    }

    private function saveAds(int $userId, Store $store, string $sourceName, array $rows): array
    {
        $rows = $this->dedupeAdRows($rows);
        $fields = ['date', 'campaign_name', 'views', 'clicks', 'sold', 'gmv', 'cost'];
        $storeName = $store->name;
        $storeId = $store->id;
        $terms = $store->adsTerms();

        return DB::transaction(function () use ($userId, $storeName, $storeId, $terms, $sourceName, $rows, $fields) {
            $existing = [];
            $duplicateIds = [];

            $existingQuery = AdRecord::query()
                ->withoutGlobalScope('user')
                ->where('user_id', $userId)
                ->where(function ($q) use ($storeId, $terms) {
                    $q->where('store_id', $storeId);

                    if ($terms !== []) {
                        $q->orWhere(function ($sub) use ($terms) {
                            $sub->whereNull('store_id')
                                ->where(function ($nameQuery) use ($terms) {
                                    foreach ($terms as $term) {
                                        $nameQuery->orWhere('store', 'like', '%'.$term.'%');
                                    }
                                });
                        });
                    }
                });

            foreach ($existingQuery->orderByDesc('id')->get() as $record) {
                $key = $this->adKey($record->date, $record->campaign_name);

                if (isset($existing[$key])) {
                    // Simpan record terbaru (id terbesar), hapus duplikat lama.
                    $duplicateIds[] = $record->id;

                    continue;
                }

                $existing[$key] = $record;
            }

            if (count($duplicateIds) > 0) {
                foreach (array_chunk($duplicateIds, 500) as $chunk) {
                    AdRecord::query()->withoutGlobalScope('user')->whereIn('id', $chunk)->delete();
                }
            }

            $inserts = [];
            $inserted = 0;
            $updated = 0;
            $unchanged = 0;

            foreach ($rows as $row) {
                $row['source_file'] = $sourceName;
                $row['store'] = $storeName;
                $row['date'] = Tanggal::key($row['date'] ?? '');
                $key = $this->adKey($row['date'], $row['campaign_name'] ?? null);
                $match = $existing[$key] ?? null;

                if ($match === null) {
                    $inserts[] = $row + [
                        'user_id' => $userId,
                        'store_id' => $storeId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $inserted++;

                    continue;
                }

                $dateNormalized = Tanggal::key((string) $match->date) === $row['date'];

                if ($dateNormalized && $this->rowMatches($match, $row, $fields)) {
                    $dirty = (int) $match->store_id !== (int) $storeId
                        || $match->store !== $storeName
                        || $match->date !== $row['date'];

                    if ($dirty) {
                        $match->store_id = $storeId;
                        $match->store = $storeName;
                        $match->date = $row['date'];
                        $match->save();
                    }
                    $unchanged++;

                    continue;
                }

                $updates = [];
                foreach ($fields as $field) {
                    $updates[$field] = $row[$field] ?? null;
                }
                $updates['source_file'] = $sourceName;
                $updates['store'] = $storeName;
                $updates['store_id'] = $storeId;
                $updates['updated_at'] = now();
                $match->update($updates);
                $updated++;
            }

            foreach (array_chunk($inserts, 500) as $chunk) {
                AdRecord::query()->insert($chunk);
            }

            $deduped_existing = count($duplicateIds);

            return compact('inserted', 'updated', 'unchanged', 'deduped_existing');
        });
    }

    private function requireUserId(): int
    {
        $userId = Auth::id();

        if ($userId === null) {
            $userId = \App\Models\User::query()->orderBy('id')->value('id');
        }

        if ($userId === null) {
            throw new \RuntimeException('Tidak ada pengguna aktif. Buat akun terlebih dahulu.');
        }

        return (int) $userId;
    }

    private function orderKey(array $row): string
    {
        $orderNumber = strtolower($this->canon($row['nomor_pesanan'] ?? ''));

        if ($orderNumber !== '') {
            $sku = strtolower($this->canon($row['sku'] ?? ''));
            $variation = strtolower($this->canon($row['nama_variasi'] ?? ''));

            if ($sku === '' && $variation === '') {
                $product = strtolower($this->canon($row['nama_produk'] ?? ''));

                return 'ORDER|'.$orderNumber.'||'.$product;
            }

            return 'ORDER|'.$orderNumber.'|'.$sku.'|'.$variation;
        }

        return 'ROW|'.md5(implode('|', array_map(
            fn ($value) => strtolower($this->canon($value)),
            [
                $row['waktu_pesanan'] ?? null,
                $row['nama_toko'] ?? null,
                $row['nama_produk'] ?? null,
                $row['sku'] ?? null,
                $row['nama_variasi'] ?? null,
                $row['subtotal_produk'] ?? null,
                $row['jumlah'] ?? null,
                $row['waktu_dikirim'] ?? null,
                $row['status_marketplace'] ?? null,
            ]
        )));
    }

    private function adKey($date, $campaign): string
    {
        return Tanggal::key((string) $date).'|'.strtolower($this->canon($campaign));
    }

    private function rowMatches($model, array $row, array $fields): bool
    {
        foreach ($fields as $field) {
            if ($this->canon($model->getAttribute($field)) !== $this->canon($row[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function canon($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_numeric($value)) {
            $formatted = rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');

            return $formatted === '' || $formatted === '-' ? '0' : $formatted;
        }

        return trim(preg_replace('/\s+/', ' ', (string) $value) ?? '');
    }

    private function dedupeAdRows(array $rows): array
    {
        $deduped = [];

        foreach ($rows as $row) {
            $date = Tanggal::key($row['date'] ?? '');
            $description = trim(preg_replace('/\s+/', ' ', (string) ($row['campaign_name'] ?? '')) ?? '');
            $key = strtolower($this->canon($row['store'] ?? '')).'|'.$date.'|'.strtolower($description);

            $row['date'] = $date;
            $row['campaign_name'] = $description;

            // Jika ada duplikat di file yang sama, pakai data yang lebih baru (menimpa data lama).
            $deduped[$key] = $row;
        }

        return array_values($deduped);
    }

    private function extractTransactionHistoryAds(array $rows, UploadedFile $file, string $storeName): ?array
    {
        $headerIdx = null;
        $isTransactionHistory = false;

        foreach (array_slice($rows, 0, 30, true) as $i => $row) {
            if (! is_array($row)) {
                continue;
            }

            $cells = array_map(fn ($c) => strtolower(trim((string) $c)), $row);
            $joined = implode(' ', $cells);

            if (str_contains($joined, 'riwayat transaksi')) {
                $isTransactionHistory = true;
            }

            if ($headerIdx === null && in_array('deskripsi', $cells, true) && in_array('jumlah', $cells, true)) {
                $headerIdx = $i;
            }
        }

        if (! $isTransactionHistory && $headerIdx === null) {
            return null;
        }

        if ($headerIdx === null) {
            return null;
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[$headerIdx] ?? []);
        $dateCol = $this->findColIndex($headers, ['waktu', 'tanggal', 'date'], -1);
        $descCol = $this->findColIndex($headers, ['deskripsi', 'keterangan', 'description'], -1);
        $amountCol = $this->findColIndex($headers, ['jumlah', 'nominal', 'amount'], -1);

        if ($descCol === -1 || $amountCol === -1) {
            return null;
        }

        $extracted = [];

        foreach (array_slice($rows, $headerIdx + 1, null, true) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $description = trim(preg_replace('/\s+/', ' ', (string) ($row[$descCol] ?? '')) ?? '');

            if ($description === '') {
                continue;
            }

            $amount = $this->calculator->parseNumeric($row[$amountCol] ?? 0);

            if ($amount >= 0) {
                continue;
            }

            $descriptionLower = strtolower($description);
            $isAllowedAd = str_contains($descriptionLower, 'iklan produk otomatis')
                || str_contains($descriptionLower, 'deduction for product ad');

            if (! $isAllowedAd) {
                continue;
            }

            $dateStr = $dateCol !== -1 ? trim((string) ($row[$dateCol] ?? '')) : '';
            $dateStr = $dateStr !== '' ? Tanggal::key($dateStr) : 'Tanpa Tanggal';
            $key = $dateStr.'|'.$descriptionLower;

            if (! isset($extracted[$key])) {
                $extracted[$key] = [
                    'store' => $storeName,
                    'source_file' => $file->getClientOriginalName(),
                    'date' => $dateStr,
                    'campaign_name' => $description,
                    'views' => 0,
                    'clicks' => 0,
                    'sold' => 0,
                    'gmv' => 0,
                    'cost' => 0.0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $extracted[$key]['cost'] += abs($amount);
        }

        return array_values($extracted);
    }

    private function loadWorkbook(UploadedFile $file)
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['csv', 'txt'], true)) {
            $contents = (string) file_get_contents($file->getRealPath());
            $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

            $delimiter = ',';
            $lines = array_slice(preg_split('/\r\n|\r|\n/', $contents) ?: [], 0, 20);

            $counts = [',' => 0, ';' => 0, "\t" => 0];
            foreach ($lines as $line) {
                foreach (array_keys($counts) as $candidate) {
                    $counts[$candidate] += substr_count($line, $candidate);
                }
            }
            arsort($counts);
            $delimiter = array_key_first($counts) ?: ',';

            $reader = IOFactory::createReader('Csv');
            $reader->setInputEncoding('UTF-8');
            $reader->setDelimiter($delimiter);

            return $reader->load($file->getRealPath());
        }

        return IOFactory::load($file->getRealPath());
    }

    private function detectStoreFromContent(array $rows, $stores = null): ?Store
    {
        $stores = $stores ?: Store::query()->orderBy('sort_order')->orderBy('id')->get();

        $candidates = [];
        foreach ($stores as $store) {
            foreach ($store->adsTerms() as $term) {
                $term = strtolower(trim((string) $term));

                if ($term !== '') {
                    $candidates[] = ['term' => $term, 'store' => $store];
                }
            }
        }

        usort($candidates, fn ($a, $b) => strlen($b['term']) <=> strlen($a['term']));

        foreach (array_slice($rows, 0, 20) as $row) {
            if (! is_array($row)) {
                continue;
            }

            foreach ($row as $cell) {
                $val = strtolower(trim((string) $cell));

                if ($val === '') {
                    continue;
                }

                foreach ($candidates as $candidate) {
                    if (str_contains($val, $candidate['term'])) {
                        return $candidate['store'];
                    }
                }
            }
        }

        return null;
    }

    private function normalizeHeader($value): string
    {
        $text = preg_replace('/[\x{00A0}\s]+/u', ' ', trim((string) $value)) ?? '';

        return strtolower(trim($text));
    }

    private function findColIndex(array $headers, array $candidates, int $fallbackIndex): int
    {
        foreach ($candidates as $candidate) {
            $needle = $this->normalizeHeader($candidate);

            foreach ($headers as $idx => $header) {
                if ($header === $needle) {
                    return (int) $idx;
                }
            }
        }

        foreach ($candidates as $candidate) {
            $needle = $this->normalizeHeader($candidate);

            foreach ($headers as $idx => $header) {
                if ($needle !== '' && str_contains($header, $needle)) {
                    return (int) $idx;
                }
            }
        }

        return $fallbackIndex;
    }

    private function findAdsCostColumn(array $headers): int
    {
        $priority = [
            'biaya iklan', 'biaya (rp)', 'pengeluaran (rp)', 'biaya', 'pengeluaran',
            'total biaya', 'ad spend', 'spend', 'cost',
        ];

        foreach ($priority as $candidate) {
            foreach ($headers as $idx => $header) {
                if ($header === $candidate || (
                    str_contains($header, $candidate)
                    && ! str_contains($header, 'persentase')
                    && ! str_contains($header, 'roas')
                    && ! str_contains($header, 'acos')
                )) {
                    return (int) $idx;
                }
            }
        }

        return -1;
    }

    private function stringOrNull($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AdRecord;
use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Store;
use App\Services\OrderCalculator;
use App\Services\SpreadsheetImporter;
use App\Support\Rekap;
use App\Support\Tanggal;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class OrderController extends Controller
{
    public function __construct(
        private readonly SpreadsheetImporter $importer,
        private readonly OrderCalculator $calculator
    ) {}

    public function index()
    {
        $orders = Order::query()->orderByDesc('waktu_pesanan')->orderByDesc('id')->get();

        $months = [];

        foreach ($orders as $order) {
            $monthKey = Rekap::monthKey(Tanggal::key($order->waktu_pesanan));
            $months[$monthKey]['orders'][] = $order;
        }

        foreach ($months as &$month) {
            $month['orders'] = collect($month['orders'] ?? []);
            $month['metrics'] = Rekap::metrics($month['orders'], collect());
            $month['days'] = $month['orders']
                ->map(fn ($order) => Tanggal::key($order->waktu_pesanan))
                ->unique()
                ->count();
        }
        unset($month);

        $months = Rekap::sortMonths($months);
        $totals = Rekap::metrics($orders, collect());

        $stores = Store::query()->orderBy('sort_order')->orderBy('id')->get();

        $byStore = [];
        foreach ($stores as $store) {
            $byStore[$store->name] = 0;
        }

        foreach ($orders as $order) {
            $store = $order->store_id ? $stores->firstWhere('id', (int) $order->store_id) : null;

            if (! $store) {
                $name = strtolower((string) $order->nama_toko);

                $store = $stores->first(function ($s) use ($name) {
                    foreach ($s->orderTerms() as $term) {
                        if ($term !== '' && str_contains($name, strtolower($term))) {
                            return true;
                        }
                    }

                    return false;
                });
            }

            $group = $store?->name ?? 'Lainnya';
            $byStore[$group] = ($byStore[$group] ?? 0) + 1;
        }

        return view('bigseller', [
            'months' => $months,
            'totals' => $totals,
            'byStore' => $byStore,
            'stores' => $stores,
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'order_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:20480'],
        ]);

        try {
            $result = $this->importer->importOrders($request->file('order_file'));
            $this->calculator->recalculate();

            $message = "Berhasil memproses {$result['count']} baris pesanan: {$result['inserted']} baru, {$result['updated']} diperbarui, {$result['unchanged']} tidak berubah. Kolom R-AB dihitung ulang.";

            if ($result['duplicates'] > 0) {
                $message .= " {$result['duplicates']} baris duplikat dilewati.";
            }

            return back()->with('success', $message);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file pesanan: '.$e->getMessage());
        }
    }

    public function clear()
    {
        Order::query()->delete();

        return back()->with('success', 'Tabel pesanan berhasil dikosongkan.');
    }

    public function clearByStore(Request $request)
    {
        $data = $request->validate([
            'store_id' => ['nullable', 'integer'],
            'store' => ['nullable', 'string', 'max:100'],
        ]);

        $store = null;

        if (! empty($data['store_id'])) {
            $store = Store::query()->find($data['store_id']);
        }

        if (! $store && ! empty($data['store'])) {
            $storeId = Store::resolveId((int) auth()->id(), $data['store']);
            $store = $storeId ? Store::query()->find($storeId) : null;
        }

        if (! $store) {
            return back()->with('error', 'Toko tidak ditemukan.');
        }

        $count = Order::query()->where('store_id', $store->id)->count();
        Order::query()->where('store_id', $store->id)->delete();

        $this->calculator->recalculate();

        return back()->with('success', "Berhasil menghapus {$count} baris pesanan toko {$store->name} dan menghitung ulang kalkulasi.");
    }

    public function override(Request $request, Order $order)
    {
        $data = $request->validate([
            'field' => ['required', 'in:model,size'],
            'value' => ['nullable', 'string', 'max:100'],
        ]);

        $value = trim((string) ($data['value'] ?? ''));

        if ($data['field'] === 'model') {
            $order->override_model = $value === '' ? null : $value;
        } else {
            $order->override_size = $value === '' ? null : strtoupper($value);
        }

        $order->save();
        $this->calculator->recalculate();

        return response()->json(['ok' => true]);
    }

    private function matchOrderStore($stores, Order $order): ?Store
    {
        if ($order->store_id) {
            $match = $stores->firstWhere('id', (int) $order->store_id);

            if ($match) {
                return $match;
            }
        }

        $name = strtolower((string) $order->nama_toko);

        foreach ($stores as $store) {
            foreach ($store->orderTerms() as $term) {
                if ($term !== '' && str_contains($name, strtolower($term))) {
                    return $store;
                }
            }
        }

        return null;
    }

    private function matchAdStore($stores, AdRecord $ad): ?Store
    {
        if ($ad->store_id) {
            $match = $stores->firstWhere('id', (int) $ad->store_id);

            if ($match) {
                return $match;
            }
        }

        $name = strtolower((string) $ad->store);

        foreach ($stores as $store) {
            foreach ($store->adsTerms() as $term) {
                if ($term !== '' && str_contains($name, strtolower($term))) {
                    return $store;
                }
            }
        }

        return null;
    }

    public function export()
    {
        $orders = Order::query()->orderBy('id')->get();

        if ($orders->isEmpty()) {
            return back()->with('error', 'Tidak ada data pesanan untuk diekspor.');
        }

        $stores = Store::query()->orderBy('sort_order')->orderBy('id')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('sheet1');

        $headers = [
            'Waktu Pesanan Dibuat', 'Nama Panggilan Toko BigSeller', 'Nama Produk', 'SKU', 'Nama Variasi',
            'Harga Satuan', 'Jumlah', 'Subtotal Produk', 'Biaya Pengelolaan', 'Biaya Transaksi',
            'Voucher Toko', 'Voucher', 'Metode Pembayaran', 'Nomor Pesanan', 'Nomor Resi',
            'Waktu Dikirim', 'Status Marketplace',
            'model1', 'model2', 'fix model', 'size', 'warna', 'isi',
            'dana kotor', 'admin', 'pelepasan dana', 'HPP', 'omset',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $rowIdx = 2;
        foreach ($orders as $r) {
            $sheet->fromArray([
                $r->waktu_pesanan,
                $r->nama_toko,
                $r->nama_produk,
                $r->sku,
                $r->nama_variasi,
                $r->harga_satuan,
                $r->jumlah,
                $r->subtotal_produk,
                $r->biaya_pengelolaan,
                $r->biaya_transaksi,
                $r->voucher_toko,
                $r->voucher,
                $r->metode_pembayaran,
                $r->nomor_pesanan,
                $r->nomor_resi,
                $r->waktu_dikirim,
                $r->status_marketplace,
                $r->is_cancelled ? '' : $r->model1,
                $r->is_cancelled ? '' : $r->model2,
                $r->is_cancelled ? '' : $r->fix_model,
                $r->is_cancelled ? '' : $r->size,
                $r->is_cancelled ? '' : $r->warna,
                $r->is_cancelled ? '' : $r->isi,
                $r->is_cancelled ? '' : $r->dana_kotor,
                $r->is_cancelled ? '' : round((float) $r->admin),
                $r->is_cancelled ? '' : round((float) $r->pelepasan_dana),
                ($r->is_cancelled || $r->missing_hpp) ? '' : $r->hpp,
                ($r->is_cancelled || $r->missing_hpp) ? '' : round((float) $r->omset),
            ], null, 'A'.$rowIdx);
            $rowIdx++;
        }

        $adsSheet = $spreadsheet->createSheet();
        $adsSheet->setTitle('Rekap_Iklan_Toko');
        $adsSheet->fromArray([
            ['REKAPITULASI IKLAN & LABA BERSIH PER TOKO'],
            ['Toko', 'Omset Sebelum Iklan (Rp)', 'Total Biaya Iklan (Rp)', 'Laba Bersih Final / Net Profit (Rp)'],
        ], null, 'A1');

        $summary = [];
        foreach ($stores as $store) {
            $summary[$store->name] = ['omset' => 0.0, 'ads' => 0.0];
        }

        foreach ($orders as $r) {
            if ($r->is_cancelled || $r->missing_hpp) {
                continue;
            }

            $group = $this->matchOrderStore($stores, $r)?->name ?? 'Lainnya';
            $summary[$group] ??= ['omset' => 0.0, 'ads' => 0.0];
            $summary[$group]['omset'] += (float) $r->omset;
        }

        foreach (AdRecord::query()->cursor() as $ad) {
            $group = $this->matchAdStore($stores, $ad)?->name ?? 'Lainnya';
            $summary[$group] ??= ['omset' => 0.0, 'ads' => 0.0];
            $summary[$group]['ads'] += (float) $ad->cost;
        }

        $adsRow = 3;
        foreach ($summary as $store => $values) {
            $omset = round($values['omset']);
            $ads = round($values['ads']);
            $adsSheet->fromArray([$store, $omset, $ads, $omset - $ads], null, 'A'.$adsRow);
            $adsRow++;
        }

        $adsRow++;
        $adsSheet->fromArray([
            ['DETAIL KAMPANYE IKLAN'],
            ['Toko', 'File Sumber', 'Periode / Tanggal', 'Nama Kampanye / Produk', 'Dilihat', 'Klik', 'Terjual via Iklan', 'Omzet Iklan (GMV)', 'Biaya Iklan (Rp)'],
        ], null, 'A'.$adsRow);
        $adsRow += 2;

        foreach (AdRecord::query()->orderBy('store')->cursor() as $ad) {
            $adsSheet->fromArray([
                $ad->store,
                $ad->source_file,
                $ad->date,
                $ad->campaign_name,
                $ad->views,
                $ad->clicks,
                $ad->sold,
                round((float) $ad->gmv),
                round((float) $ad->cost),
            ], null, 'A'.$adsRow);
            $adsRow++;
        }

        $dbSheet = $spreadsheet->createSheet();
        $dbSheet->setTitle('Database');
        $dbSheet->fromArray([['Model', 'Size', 'HPP']], null, 'A1');
        $dbRow = 2;
        foreach (HppEntry::query()->orderBy('model')->orderBy('id')->cursor() as $entry) {
            $dbSheet->fromArray([$entry->model, $entry->size, $entry->hpp], null, 'A'.$dbRow);
            $dbRow++;
        }

        $path = tempnam(sys_get_temp_dir(), 'bigseller_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, 'BigSeller_Hasil_Olahan_Iklan_'.now()->format('Y-m-d').'.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function template()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('sheet1');
        $sheet->fromArray([
            [
                'Waktu Pesanan Dibuat', 'Nama Panggilan Toko BigSeller', 'Nama Produk', 'SKU', 'Nama Variasi',
                'Harga Satuan', 'Jumlah', 'Subtotal Produk', 'Biaya Pengelolaan', 'Biaya Transaksi',
                'Voucher Toko', 'Voucher', 'Metode Pembayaran', 'Nomor Pesanan', 'Nomor Resi',
                'Waktu Dikirim', 'Status Marketplace',
            ],
            [
                '2024-10-10 09:00:00', 'Toko Contoh', 'Jaket Hoodie Pria Fleece', 'HOODIE-HITAM-XL',
                'Hitam, XL', 135000, 1, 135000, 10800, 2000, 0, 0, 'COD', '241010SAMPLE01',
                'SPX123456', '2024-10-10 15:00:00', 'Completed',
            ],
        ], null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'bigseller_tpl_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, 'Contoh_Format_Mentah_BigSeller.xlsx')->deleteFileAfterSend(true);
    }
}

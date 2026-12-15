<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\TracksDeletions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use BelongsToUser, HasFactory, TracksDeletions;

    protected $fillable = [
        'user_id',
        'store_id',
        'waktu_pesanan',
        'nama_toko',
        'nama_produk',
        'sku',
        'nama_variasi',
        'harga_satuan',
        'jumlah',
        'subtotal_produk',
        'biaya_pengelolaan',
        'biaya_transaksi',
        'voucher_toko',
        'voucher',
        'metode_pembayaran',
        'nomor_pesanan',
        'nomor_resi',
        'waktu_dikirim',
        'status_marketplace',
        'override_model',
        'override_size',
        'model1',
        'model2',
        'fix_model',
        'size',
        'warna',
        'isi',
        'dana_kotor',
        'admin',
        'pelepasan_dana',
        'hpp_unit',
        'hpp',
        'omset',
        'missing_hpp',
        'is_cancelled',
        'order_count',
    ];

    protected $casts = [
        'harga_satuan' => 'float',
        'jumlah' => 'float',
        'subtotal_produk' => 'float',
        'biaya_pengelolaan' => 'float',
        'biaya_transaksi' => 'float',
        'voucher_toko' => 'float',
        'voucher' => 'float',
        'isi' => 'float',
        'dana_kotor' => 'float',
        'admin' => 'float',
        'pelepasan_dana' => 'float',
        'hpp_unit' => 'float',
        'hpp' => 'float',
        'omset' => 'float',
        'missing_hpp' => 'boolean',
        'is_cancelled' => 'boolean',
        'order_count' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function storeGroup(): string
    {
        return static::normalizeStore($this->nama_toko);
    }

    public static function normalizeStore(?string $name): string
    {
        if (! $name) {
            return 'Lainnya';
        }

        $lower = strtolower($name);

        if (str_contains($lower, 'coll') || str_contains($lower, 'colection') || str_contains($lower, 'collection')) {
            return 'Collection';
        }

        if (str_contains($lower, 'cloth') || str_contains($lower, 'clothes')) {
            return 'Clothes';
        }

        if (str_contains($lower, 'h&h') || str_contains($lower, 'h & h') || str_contains($lower, 'hnh')) {
            return 'H&H';
        }

        return trim($name);
    }
}

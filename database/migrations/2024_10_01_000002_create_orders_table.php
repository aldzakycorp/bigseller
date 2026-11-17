<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Kolom A - Q (data mentah BigSeller)
            $table->string('waktu_pesanan')->nullable();
            $table->string('nama_toko')->nullable();
            $table->text('nama_produk')->nullable();
            $table->string('sku')->nullable();
            $table->string('nama_variasi')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('jumlah', 12, 2)->default(0);
            $table->decimal('subtotal_produk', 15, 2)->default(0);
            $table->decimal('biaya_pengelolaan', 15, 2)->default(0);
            $table->decimal('biaya_transaksi', 15, 2)->default(0);
            $table->decimal('voucher_toko', 15, 2)->default(0);
            $table->decimal('voucher', 15, 2)->default(0);
            $table->string('metode_pembayaran')->nullable();
            $table->string('nomor_pesanan')->nullable()->index();
            $table->string('nomor_resi')->nullable();
            $table->string('waktu_dikirim')->nullable();
            $table->string('status_marketplace')->nullable();

            // Override manual dari UI
            $table->string('override_model')->nullable();
            $table->string('override_size', 30)->nullable();

            // Kolom R - AB (hasil rumus)
            $table->string('model1')->nullable();
            $table->string('model2')->nullable();
            $table->string('fix_model')->nullable();
            $table->string('size', 30)->nullable();
            $table->string('warna')->nullable();
            $table->decimal('isi', 12, 2)->default(0);
            $table->decimal('dana_kotor', 15, 2)->default(0);
            $table->decimal('admin', 15, 2)->default(0);
            $table->decimal('pelepasan_dana', 15, 2)->default(0);
            $table->decimal('hpp_unit', 15, 2)->nullable();
            $table->decimal('hpp', 15, 2)->nullable();
            $table->decimal('omset', 15, 2)->nullable();
            $table->boolean('missing_hpp')->default(false);
            $table->boolean('is_cancelled')->default(false);
            $table->unsignedInteger('order_count')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

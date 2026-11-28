# BigSeller Financial & Order Processor

Aplikasi web berbasis Laravel untuk memproses dan menganalisis data penjualan dari ekspor BigSeller/Shopee. Mengotomatiskan kalkulasi kolom R–AB yang biasanya dilakukan manual di Excel.

---

## Fitur Utama

- **Import pesanan** dari file ekspor BigSeller (.xlsx / .xls / .csv)
- **Kalkulasi otomatis** kolom R–AB: model, size, warna, dana kotor, admin, pelepasan dana, HPP, omset
- **Import data iklan** (coll.csv / clothes.csv) dengan deteksi toko otomatis berdasarkan konfigurasi toko
- **Dashboard interaktif** dengan 7 stat cards, chart per model/size/toko, tabel kalkulasi dengan filter & pagination
- **Filter per bulan** di dashboard untuk analisis periode tertentu
- **Rekap per toko dinamis** dengan breakdown harian & alokasi biaya iklan
- **Kelola toko** — tambah/ubah/hapus toko, atur Nama Toko, Nama BigSeller, dan Nama Iklan
- **Pembacaan model dari SKU** — atur sendiri kata kunci SKU → model di Pengaturan (mis. `HD` → Hoodie), diprioritaskan sebelum kata kunci bawaan
- **Pembacaan size otomatis** — mengambil bagian paling belakang Nama Variasi setelah koma/hubung, dengan normalisasi `XXL` → `2XL` dan `XXXL` → `3XL`
- **Database HPP** per kombinasi model+size dengan CRUD lengkap
- **Override model/size** langsung dari tabel dashboard
- **Ekspor hasil** ke Excel (.xlsx) 3-sheet: pesanan, rekap iklan, database HPP
- **Login & registrasi** — halaman login menyediakan form daftar akun baru; semua halaman dilindungi autentikasi
- **Data terisolasi per akun** — pesanan, iklan, HPP, pengaturan, dan daftar toko hanya terlihat oleh pemiliknya
- **Ganti password** dari halaman Pengaturan

---

## Teknologi

- **Backend**: Laravel 10, PHP 8.1+
- **Database**: MySQL
- **Frontend**: Tailwind CSS (CDN), Chart.js, Font Awesome
- **Excel**: PhpSpreadsheet

---

## Instalasi

```bash
# 1. Clone dan install dependensi
git clone <repo-url> bigseller
cd bigseller
composer install

# 2. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 3. Setting database di .env
DB_DATABASE=bigseller
DB_USERNAME=root
DB_PASSWORD=

# 4. Jalankan migrasi & seed data awal
php artisan migrate --seed
# → Membuat akun: admin@bigseller.local / password
# → Seed HPP default + 3 daftar toko bawaan (dapat diubah di Pengaturan)

# 5. Jalankan server
php artisan serve
# Windows: klik dua kali jalankan.bat (http://localhost:8123, background)
```

Buka `http://localhost:8000` (atau `http://localhost:8123` jika memakai `jalankan.bat`) lalu login dengan akun bawaan, atau klik tab **Daftar Akun** untuk membuat akun baru:
- **Email**: `admin@bigseller.local`
- **Password**: `password`

> Di Windows, gunakan `jalankan.bat` untuk menjalankan server di latar belakang dan `hentikan.bat` untuk menghentikannya.

> ⚠ **Penting**: Ganti password segera setelah login pertama via halaman **Pengaturan → Ganti Password**.

---

## Artisan Commands

```bash
# Buat akun pengguna baru
php artisan app:create-user

# Muat data demo (pesanan + iklan + HPP sample)
php artisan demo:load

# Hitung ulang semua kalkulasi (R–AB)
php artisan orders:recalculate

# Seed data awal (HPP default + akun admin)
php artisan db:seed
```

---

## Format File yang Didukung

### File Pesanan BigSeller
Ekspor langsung dari BigSeller dengan kolom A–Q:
`Waktu Pesanan | Nama Toko | Nama Produk | SKU | Nama Variasi | Harga Satuan | Jumlah | Subtotal | Biaya Pengelolaan | Biaya Transaksi | Voucher Toko | Voucher | Metode Pembayaran | Nomor Pesanan | Nomor Resi | Waktu Dikirim | Status Marketplace`

File juga bisa mengandung sheet **Database** (HPP) dengan kolom: `Model | Size | HPP`

### File Iklan Shopee
- Format laporan kampanye standard Shopee (`coll.csv`, `clothes.csv`)
- Format riwayat transaksi Shopee (dengan kolom "deskripsi" + "jumlah")
- Nama/konten file digunakan untuk deteksi toko berdasarkan **Nama Iklan**, nama toko, atau keyword yang dikonfigurasi di Pengaturan

---

## Pengaturan Kalkulasi

Dua opsi yang bisa diaktifkan di Dashboard → Pengaturan Kalkulasi:

| Opsi | Default | Keterangan |
|------|---------|------------|
| Sertakan Biaya Transaksi (Kolom J) | ❌ | Tambahkan ke potongan Admin |
| Sertakan Voucher Toko (Kolom K) | ❌ | Tambahkan ke potongan Admin |

Rumus default Admin = `(Biaya Pengelolaan / SUMIF(No.Pesanan, Qty)) × Qty`

---

## Struktur Kalkulasi (Kolom R–AB)

| Kolom | Nama | Rumus |
|-------|------|-------|
| R | model1 | Deteksi dari Nama Produk (Hoodie/Sweater/dll) |
| S | model2 | Deteksi dari SKU |
| T | fix model | model2 ?: model1, bisa di-override manual |
| U | size | Deteksi dari Nama Variasi (S/M/L/XL/2XL/dst) |
| V | warna | Nama Variasi dikurangi size |
| W | isi | = Jumlah (Kolom G) |
| X | dana kotor | = Subtotal Produk (Kolom H) |
| Y | admin | = (Biaya Pengelolaan / total_isi_pesanan) × isi |
| Z | pelepasan dana | = dana kotor − admin |
| AA | HPP | = hpp_unit × isi (lookup dari Database HPP) |
| AB | omset | = pelepasan dana − HPP |

---

## Struktur Proyek

```
app/
├── Http/Controllers/
│   ├── AuthController.php      # Login, registrasi & logout
│   ├── DashboardController.php # Dashboard + filter
│   ├── OrderController.php     # Import, export, override
│   ├── AdController.php        # Manajemen iklan
│   ├── HppController.php       # Database HPP CRUD
│   ├── StoreController.php     # Rekap per toko
│   ├── SettingsController.php  # Pengaturan kalkulasi
│   └── DemoController.php      # Muat data demo
├── Models/
│   ├── User.php                # Akun pengguna
│   ├── Store.php               # Daftar toko milik pengguna
│   ├── Order.php               # Pesanan + kolom R–AB
│   ├── AdRecord.php            # Baris biaya iklan
│   ├── HppEntry.php            # Database HPP
│   ├── Setting.php             # Pengaturan per pengguna
│   └── Concerns/
│       └── BelongsToUser.php   # Global scope kepemilikan data
├── Services/
│   ├── OrderCalculator.php     # Kalkulasi kolom R–AB
│   ├── SpreadsheetImporter.php # Baca file Excel/CSV
│   ├── DashboardStats.php      # Agregasi statistik
│   └── DemoDataService.php     # Data demo
├── Support/
│   ├── AdsAllocator.php        # Alokasi iklan per pesanan
│   ├── DefaultData.php         # Data HPP & demo default
│   ├── Format.php              # Format Rupiah & angka
│   ├── Rekap.php               # Agregasi metrics
│   └── Tanggal.php             # Parse & format tanggal
└── Console/Commands/
    ├── CreateUser.php          # Buat akun user
    ├── DemoLoad.php            # Muat data demo
    └── OrdersRecalculate.php   # Hitung ulang kalkulasi
```

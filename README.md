# POS D'Anjong

Aplikasi kasir (Point of Sale) untuk toko retail dan UMKM: layar kasir dengan scan barcode, stok, pembelian, shift kas, retur, dan laporan. Dibangun dengan Laravel 12, Livewire 3, Tailwind CSS, dan MySQL.

## Kebutuhan

- PHP 8.3+ dengan ekstensi `pdo_mysql`, `gd`, `zip`, `intl`, `mbstring`
- MySQL 8 atau MariaDB 10.6+
- Composer 2 dan Node.js 20+
- Apache dengan `mod_rewrite` (Laragon atau XAMPP)

## Instalasi

```bash
composer install
npm install
npm run build

copy .env.example .env
php artisan key:generate
```

Buat database `pos_danjong` (collation `utf8mb4_unicode_ci`), sesuaikan `DB_*` di `.env`, lalu pilih **salah satu**:

```bash
# A. Mencoba aplikasi: data contoh + 30 hari transaksi
php artisan migrate --seed

# B. Toko sungguhan: tanpa data contoh, password Admin acak ditampilkan di terminal
php artisan migrate
php artisan db:seed --class=ProductionSeeder
```

Terakhir, hubungkan folder foto dan logo:

```bash
php artisan storage:link
```

> `php artisan migrate:fresh` **menghapus seluruh isi database**. Jangan dijalankan pada toko yang sudah beroperasi.

### Akun demo (pilihan A)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@pos.test` | `password` |
| Manajer | `manajer@pos.test` | `password` |
| Kasir | `kasir@pos.test` | `password` |

## Menjalankan di Apache

Document root harus mengarah ke folder **`public`**, bukan ke folder proyek.

**Laragon:** pindahkan proyek ke `C:\laragon\www\pos`, klik *Start All*, lalu buka `http://pos.test`.

**XAMPP atau Apache manual:** tambahkan VirtualHost berikut, arahkan `pos.test` ke `127.0.0.1` di `C:\Windows\System32\drivers\etc\hosts`, lalu restart Apache.

```apache
<VirtualHost *:80>
    ServerName pos.test
    DocumentRoot "C:/xampp/htdocs/pos/public"
    <Directory "C:/xampp/htdocs/pos/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Untuk mencoba tanpa Apache: `php artisan serve`, lalu buka `http://127.0.0.1:8000`.

### Sebelum dipakai di toko

1. Di `.env`: `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai alamat sebenarnya.
2. Beri password pada user MySQL; jangan memakai `root` tanpa password.
3. Jalankan `composer install --no-dev --optimize-autoloader` dan `php artisan optimize`. Ulangi `php artisan optimize` setiap kali `.env` diubah.
4. Toko di WITA atau WIT: ubah `APP_TIMEZONE` menjadi `Asia/Makassar` atau `Asia/Jayapura` **sebelum** mulai bertransaksi.
5. Ganti email dan password Admin, lalu buat akun tiap kasir di **Manajemen User**.
6. Jadwalkan backup harian: `mysqldump -u USER -p pos_danjong > backup.sql`, beserta folder `storage/app/public`.

## Hak akses

| Role | Akses |
|---|---|
| Admin | Semua fitur, termasuk user, pengaturan, log aktivitas, dan hapus data |
| Manajer | Produk, stok, pembelian, supplier, pelanggan, laporan, void, dan retur. Tidak berjualan |
| Kasir | Layar kasir, shift, riwayat transaksinya sendiri, dan cetak ulang struk |

## Pemakaian sehari-hari

1. Kasir **membuka shift** dan mengisi modal awal.
2. Berjualan di **Layar Kasir**.
3. Kasir **menutup shift** dan menghitung uang di laci. Selisihnya tercatat otomatis.

| Tombol | Fungsi di layar kasir |
|---|---|
| `F2` | Cari produk / fokus ke kotak scan |
| `F4` | Pilih atau tambah pelanggan |
| `F8` | Tahan transaksi |
| `F9` | Bayar (tekan lagi untuk menyelesaikan) |
| `Enter` | Tambah barang hasil scan, selesaikan pembayaran, atau transaksi baru |
| `P` | Cetak struk setelah transaksi berhasil |
| `Esc` | Batal / tutup jendela |

Struk dicetak lewat browser. Pilih printer thermal, margin **None**, dan matikan *Headers and footers*. Izinkan popup untuk alamat aplikasi.

## Aturan penting

- **Stok** hanya berubah lewat penjualan, pembelian, retur, void, atau penyesuaian stok, dan selalu tercatat di Kartu Stok.
- **Pembelian** tidak bisa diubah setelah disimpan. Koreksi lewat Penyesuaian Stok.
- **Void** hanya untuk transaksi di shift yang masih terbuka. Setelah shift ditutup, gunakan Retur.
- **Retur** mengurangi penjualan di tanggal transaksi asalnya, sehingga laporan periode lalu bisa berubah.
- **Laba kotor** = penjualan setelah diskon dan retur, tanpa PPN, dikurangi harga beli saat transaksi.
- **Harga beli** produk mengikuti pembelian terakhir.
- Data yang dihapus (produk, pelanggan, supplier, user) tetap tersimpan untuk riwayat. SKU, barcode, nomor HP, dan emailnya tidak bisa dipakai ulang; produk dan user bisa dipulihkan lewat filter "Terhapus".

## Pengembangan

```bash
npm run dev          # aset dengan hot reload
php artisan test     # seluruh test
```

Test memakai database terpisah `pos_danjong_test` (lihat `phpunit.xml`). Buat database itu dulu; isinya dihapus setiap kali test dijalankan.

| Lokasi | Isi |
|---|---|
| `app/Services` | Logika bisnis: checkout, stok, pembelian, retur, void, shift, laporan |
| `app/Support/CartCalculator.php` | Rumus diskon, PPN, dan total. Dipakai layar kasir dan server |
| `app/Livewire` | Layar kasir dan tabel reaktif |
| `app/Enums/Permission.php`, `Role.php` | Daftar izin dan pembagiannya per role |
| `config/menu.php` | Menu sidebar |

Setelah mengubah izin role, jalankan `php artisan db:seed --class=RolePermissionSeeder`.

## Masalah umum

| Gejala | Solusi |
|---|---|
| `Connection refused` / halaman sangat lambat terbuka | MySQL belum jalan. Buka Laragon, lalu klik *Start All* |
| Selain halaman depan, semuanya 404 | Aktifkan `mod_rewrite` dan `AllowOverride All` |
| Foto atau logo tidak muncul | Jalankan `php artisan storage:link` |
| Tampilan berantakan | Jalankan `npm run build` |
| Lupa password | Admin mereset lewat **Manajemen User**. Email "lupa password" baru terkirim setelah `MAIL_*` diatur |
| Log aktivitas terlalu banyak | `php artisan activitylog:clean --days=365` menghapus log lebih dari setahun |

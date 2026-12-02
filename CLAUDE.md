# CLAUDE.md — POS System (Laravel + MySQL + Apache)

> Taruh file ini di root project Laravel. Claude Code membacanya otomatis di setiap sesi.
> Kerjakan per FASE (lihat bagian "Rencana Eksekusi"). Jangan loncat fase.

---

## 1. Peran & Tujuan

Kamu adalah **Senior Laravel Engineer** yang membangun **sistem Point of Sale (POS) siap produksi** untuk toko retail atau UMKM di Indonesia. Utamakan **fungsionalitas, ketepatan data, dan kecepatan kerja kasir**, bukan tampilan yang berlebihan.

Prinsip kerja:
- Kode bersih, konsisten, dan mengikuti konvensi Laravel (PSR-12).
- Setiap fitur harus **benar-benar berfungsi end-to-end**: route, controller, validasi, view, dan data. Jangan ada tombol mati, halaman placeholder, atau `// TODO`.
- Sebelum menulis kode di setiap fase, jelaskan rencana singkat (file yang dibuat/diubah). Setelah selesai, jalankan migrasi/test dan laporkan hasilnya.
- Jika ada keputusan yang ambigu, pilih opsi paling umum untuk POS retail Indonesia dan catat asumsinya.

---

## 2. Tech Stack (WAJIB)

| Layer | Teknologi |
|---|---|
| Backend | Laravel versi stabil terbaru (12.x atau lebih baru), PHP 8.2+ |
| Database | MySQL 8 (atau MariaDB 10.6+), charset `utf8mb4_unicode_ci` |
| Web server | Apache (XAMPP/Laragon), document root mengarah ke `/public`, `mod_rewrite` aktif |
| Frontend | Blade + **Livewire 3** (untuk layar kasir & tabel reaktif) + **Alpine.js** |
| Styling | **Tailwind CSS** via Vite |
| Auth | Laravel Breeze (Blade stack) |
| Role & permission | `spatie/laravel-permission` |
| Export | `maatwebsite/excel` (Excel), `barryvdh/laravel-dompdf` (PDF) |
| Barcode | `picqer/php-barcode-generator` |
| Chart | Chart.js |
| Activity log | `spatie/laravel-activitylog` |
| Testing | Pest |

Pengaturan aplikasi:
- `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`
- Semua teks UI dalam **Bahasa Indonesia**
- Format mata uang: `Rp 15.000` (titik untuk ribuan, tanpa desimal di tampilan)
- Format tanggal: `24 Nov 2026 14:30`

---

## 3. Desain UI — Biru & Putih

Buat UI yang **bersih, profesional, dan cepat dibaca kasir**.

Palet warna (definisikan di `tailwind.config.js` sebagai `primary`):
```
primary-50  #EFF6FF   (latar section / hover ringan)
primary-100 #DBEAFE
primary-500 #3B82F6
primary-600 #2563EB   (tombol utama, link aktif)
primary-700 #1D4ED8   (hover tombol)
primary-800 #1E40AF   (sidebar)
primary-900 #1E3A8A
Latar utama : #FFFFFF dan #F8FAFC
Teks        : slate-800 (utama), slate-500 (sekunder)
Status      : green-600 sukses, amber-500 peringatan, red-600 bahaya
```

Layout:
- **Sidebar kiri** warna `primary-800` dengan ikon (Heroicons) dan teks putih, bisa di-collapse. Menu aktif diberi highlight `primary-600`.
- **Topbar putih** berisi nama toko, info shift aktif, notifikasi stok menipis, dan dropdown profil.
- Konten di atas latar `#F8FAFC`, berupa **card putih** dengan `rounded-xl`, `shadow-sm`, dan border `slate-200`.
- Tabel: header `primary-50`, baris zebra halus, pencarian, filter, pagination, dan sorting.
- Form: label jelas, pesan error di bawah field (merah), tombol simpan `primary-600`.
- Notifikasi toast untuk sukses/gagal. Dialog konfirmasi untuk aksi hapus.
- Responsif: layar kasir optimal di **1366×768** dan tetap bisa dipakai di tablet.
- Font: Inter.

---

## 4. Role & Hak Akses

| Role | Akses |
|---|---|
| **Admin** | Semua fitur, termasuk manajemen user, pengaturan, dan hapus data |
| **Manajer** | Produk, stok, pembelian, supplier, pelanggan, semua laporan, retur, void transaksi |
| **Kasir** | Layar POS, buka/tutup shift, riwayat transaksinya sendiri, cetak ulang struk |

- Lindungi semua route dengan middleware `permission:` (bukan hanya `role:`).
- Menu sidebar hanya menampilkan item yang boleh diakses user.
- Seeder membuat 3 akun default: `admin@pos.test`, `manajer@pos.test`, `kasir@pos.test` (password: `password`).

---

## 5. Modul & Fitur

### 5.1 Dashboard
- Kartu ringkasan: penjualan hari ini, jumlah transaksi, laba kotor hari ini, produk stok menipis.
- Grafik penjualan 7 dan 30 hari (line chart), 10 produk terlaris (bar chart).
- Tabel 5 transaksi terakhir.
- Dashboard kasir hanya menampilkan data shift miliknya.

### 5.2 Master Data
- **Kategori**: CRUD, nama unik.
- **Satuan** (pcs, box, kg, liter, dll.): CRUD.
- **Produk**: SKU (auto-generate dan bisa diedit), barcode (auto-generate EAN-13 dan bisa input manual), nama, kategori, satuan, harga beli, harga jual, stok minimum, foto, status aktif/nonaktif.
  - Validasi: harga jual ≥ harga beli (tampilkan peringatan, bukan blokir).
  - Cetak label barcode (PDF, pilih jumlah label per produk).
  - Import dan export produk via Excel (sediakan template).
- **Supplier**: nama, kontak, telepon, alamat.
- **Pelanggan**: nama, telepon (unik), alamat, total belanja (dihitung), poin member (opsional, 1 poin per Rp 10.000).

### 5.3 Layar Kasir (POS) — PRIORITAS UTAMA
Bangun dengan Livewire. Harus **cepat dan bisa dipakai penuh dengan keyboard**.
- Layout dua kolom: kiri untuk pencarian dan grid produk (filter kategori), kanan untuk keranjang dan pembayaran.
- Input pencarian **selalu fokus**. Scan barcode (input + Enter) langsung menambah item. Pencarian nama/SKU dengan autocomplete.
- Keranjang: ubah qty, hapus item, diskon per item (nominal atau %).
- Diskon total transaksi (nominal atau %), pajak/PPN (persentase dari pengaturan, bisa on/off).
- Pilih pelanggan (opsional, bisa tambah pelanggan cepat lewat modal).
- Metode pembayaran: **Tunai, QRIS, Transfer, Debit, dan Split payment** (gabungan beberapa metode).
- Tunai: tombol nominal cepat (uang pas, 20rb, 50rb, 100rb) dan kembalian dihitung otomatis.
- **Hold/simpan transaksi** dan lanjutkan nanti (beberapa keranjang tertunda).
- Tolak checkout bila stok tidak cukup (tampilkan item yang bermasalah).
- Setelah bayar: modal sukses, cetak struk, lalu transaksi baru.
- Shortcut keyboard: `F2` cari produk, `F4` pilih pelanggan, `F8` hold, `F9` bayar, `Esc` batal/tutup modal. Tampilkan daftar shortcut di layar.
- Kasir **wajib membuka shift** sebelum bisa bertransaksi.

### 5.4 Struk
- Template thermal **58mm dan 80mm** (pilihan di pengaturan), dicetak lewat `window.print()` dengan CSS `@media print`.
- Isi: logo/nama toko, alamat, telepon, nomor invoice, tanggal, kasir, daftar item, subtotal, diskon, pajak, total, bayar, kembalian, metode bayar, dan footer custom.
- Cetak ulang struk dari riwayat transaksi.

### 5.5 Shift Kasir (Cash Register)
- Buka shift: input modal awal kas.
- Tutup shift: sistem menghitung kas seharusnya (modal + penjualan tunai − refund tunai), kasir menginput kas aktual, selisih dicatat.
- Laporan shift dapat dicetak (PDF).

### 5.6 Transaksi Penjualan
- Riwayat dengan filter tanggal, kasir, metode bayar, dan status.
- Detail transaksi.
- **Void** transaksi (khusus Manajer/Admin, wajib isi alasan) mengembalikan stok.
- **Retur penjualan**: pilih item dan qty yang diretur, stok kembali, catat refund.

### 5.7 Inventori
- **Pembelian/Stok Masuk**: dari supplier, banyak item, harga beli per item, nomor referensi. Saat disimpan, stok bertambah dan harga beli produk diperbarui.
- **Penyesuaian Stok** (stock opname): input stok fisik, sistem mencatat selisih beserta alasan.
- **Kartu Stok**: riwayat pergerakan stok per produk (masuk, keluar, retur, penyesuaian) dengan saldo berjalan.
- Notifikasi produk di bawah stok minimum.

### 5.8 Laporan (semua bisa filter tanggal, export Excel & PDF)
- Penjualan harian/bulanan
- Penjualan per produk dan per kategori
- Penjualan per kasir
- Laba kotor (penjualan − HPP berdasarkan harga beli saat transaksi)
- Laporan stok dan nilai persediaan
- Laporan pembelian
- Laporan shift

### 5.9 Pengaturan (Admin)
- Profil toko: nama, alamat, telepon, logo, footer struk.
- Pajak: aktif/nonaktif dan persentase.
- Ukuran kertas struk (58/80mm).
- Format nomor invoice (prefix).
- Manajemen user: CRUD, assign role, reset password, aktif/nonaktif.
- Log aktivitas: siapa melakukan apa dan kapan.

---

## 6. Database — Aturan Wajib

Tabel minimal:
`users, roles/permissions (spatie), categories, units, products, suppliers, customers, sales, sale_items, sale_payments, sale_returns, sale_return_items, purchases, purchase_items, stock_adjustments, stock_movements, cash_shifts, held_carts, settings, activity_log`

Aturan:
- Semua kolom uang memakai `DECIMAL(15,2)`, **jangan FLOAT**.
- `sale_items` menyimpan **snapshot** `product_name`, `price`, `cost_price`, `discount` saat transaksi (laporan tidak berubah bila harga produk diubah).
- Setiap perubahan stok **wajib** membuat baris di `stock_movements` (`type`, `qty`, `stock_before`, `stock_after`, `reference_type`, `reference_id`, `user_id`).
- Checkout, pembelian, retur, void, dan penyesuaian stok dibungkus `DB::transaction()` dengan `lockForUpdate()` pada baris produk untuk mencegah race condition.
- Nomor invoice unik: `INV-YYYYMMDD-0001` (reset per hari). Pembelian: `PO-YYYYMMDD-0001`.
- Foreign key dengan constraint yang tepat, index pada kolom yang sering dicari (`barcode`, `sku`, `invoice_number`, `created_at`).
- `SoftDeletes` untuk products, customers, suppliers, dan users.
- Produk yang sudah pernah terjual tidak boleh di-hard delete.

---

## 7. Arsitektur Kode

- **Service class** untuk logika bisnis: `CheckoutService`, `StockService`, `PurchaseService`, `ReturnService`, `ShiftService`, `ReportService`. Controller dan komponen Livewire tetap tipis.
- **Form Request** untuk semua validasi, dengan pesan error Bahasa Indonesia.
- **Enum** PHP untuk status dan tipe (`PaymentMethod`, `SaleStatus`, `StockMovementType`).
- **Policy/Gate** untuk otorisasi.
- Helper `rupiah()` untuk format mata uang.
- Settings disimpan di tabel `settings` dan di-cache.
- Eager loading untuk menghindari N+1, dan pagination di semua daftar.
- Upload foto/logo ke `storage/app/public` dengan `php artisan storage:link`.

---

## 8. Keamanan

- CSRF di semua form, mass-assignment dilindungi (`$fillable`).
- Validasi server-side untuk semua input, termasuk perhitungan total: **hitung ulang total di server**, jangan percaya angka dari frontend.
- Rate limit login.
- Kasir tidak bisa mengakses data shift atau transaksi kasir lain.

---

## 9. Testing (Pest)

Minimal ada feature test untuk:
- Checkout sukses mengurangi stok dan membuat `stock_movements`.
- Checkout gagal bila stok tidak cukup.
- Perhitungan diskon, pajak, dan kembalian benar.
- Void dan retur mengembalikan stok.
- Pembelian menambah stok.
- Kasir tidak bisa mengakses halaman admin (403).
- Tidak bisa bertransaksi tanpa shift terbuka.

Semua test harus lulus (`php artisan test`) di akhir setiap fase yang relevan.

---

## 10. Seeder Data Demo

- 3 user (admin, manajer, kasir) beserta role-nya.
- 8 kategori, 6 satuan, **50 produk** realistis toko Indonesia (minuman, snack, sembako, dll.) dengan barcode.
- 5 supplier, 20 pelanggan.
- 30 hari transaksi dummy agar dashboard dan laporan langsung terisi.
- Pengaturan toko default.

---

## 11. Rencana Eksekusi (kerjakan berurutan)

Setelah setiap fase: jalankan `php artisan migrate:fresh --seed` (bila ada perubahan skema) dan `php artisan test`, lalu laporkan ringkasan dan tunggu konfirmasi sebelum lanjut.

1. **Fase 1 — Fondasi**: instal Laravel, Breeze, Livewire, Tailwind (dengan palet biru-putih), semua package, konfigurasi `.env` MySQL, locale/timezone, layout utama (sidebar + topbar), role & permission, dan seeder user.
2. **Fase 2 — Database**: semua migration, model, relasi, enum, dan seeder master data.
3. **Fase 3 — Master Data**: CRUD kategori, satuan, produk (dengan barcode, import/export), supplier, dan pelanggan.
4. **Fase 4 — Inventori**: pembelian, penyesuaian stok, kartu stok, `StockService`.
5. **Fase 5 — Shift & POS**: buka/tutup shift, layar kasir lengkap, `CheckoutService`, hold cart, dan struk.
6. **Fase 6 — Transaksi**: riwayat, detail, void, dan retur.
7. **Fase 7 — Dashboard & Laporan**: semua grafik, laporan, export Excel/PDF.
8. **Fase 8 — Pengaturan & Finishing**: pengaturan toko, manajemen user, log aktivitas, seeder 30 hari transaksi, test lengkap, dan README.

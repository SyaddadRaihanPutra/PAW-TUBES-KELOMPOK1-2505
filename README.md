# StockLedger – Sistem Inventaris dan Keuangan Batik Bimi

Tugas Besar Pengembangan Aplikasi Website – Kelompok 1, Program Studi Sistem Informasi, Universitas Telkom Jakarta.

Aplikasi web **monolith** Laravel 12 (MVC + Blade, tanpa API) dengan template **Tabler** untuk mengelola produk dan stok, transaksi penjualan berstatus, buku kas, analitik penjualan, serta laporan stok, penjualan, Laba Bersih, dan Neraca yang bisa diekspor ke PDF/Excel.

| Anggota | NIM |
|---|---|
| Syaddad Raihan Putra | 102042500079 |
| Faqihuzzaman Al Mutawarri | 102042500077 |
| Rhevanza Ramadiandra Djatmiko | 102042500193 |
| Putra Yuna Perkasa | 102042500213 |
| Talitha Kayana Aristo | 102042500201 |

## Teknologi

Laravel 12 · PHP 8.2+ · MySQL · Blade · Tabler (Bootstrap 5) · Chart.js · DomPDF (`barryvdh/laravel-dompdf`) · Laravel Excel (`maatwebsite/excel`).

Aset Tabler dan Chart.js sudah ada di `public/vendor`, jadi **tidak perlu `npm`** dan aplikasi berjalan tanpa internet.

## Menjalankan di laptop (Laragon / XAMPP)

1. Pastikan PHP 8.2 atau lebih baru dengan ekstensi `gd`, `zip`, `intl`, `mbstring`, `pdo_mysql`, `xml` aktif.
   Di XAMPP buka `php.ini` lalu hapus tanda `;` di depan `extension=gd`, `extension=zip`, dan `extension=intl`.
2. Buat database kosong bernama `stockledger` (lewat phpMyAdmin / HeidiSQL).
3. Buka terminal di folder proyek ini, lalu jalankan:

   ```bash
   composer install
   composer run setup
   php artisan serve
   ```

   `composer run setup` menyalin `.env.example` menjadi `.env`, membuat `APP_KEY`, lalu menjalankan migration + seeder.
   Atur `DB_USERNAME` / `DB_PASSWORD` di `.env` bila MySQL Anda memakai password, lalu jalankan `php artisan migrate:fresh --seed`.
4. Buka `http://localhost:8000`.

`php artisan migrate:fresh --seed` bisa dijalankan ulang kapan saja untuk mengembalikan data demo.

## Akun demo

Semua password: `password`

| Peran | Email | Fokus |
|---|---|---|
| Admin | admin@batikbimi.test | Akun, pengaturan pembukuan, memantau semua data & laporan |
| Keuangan | keuangan@batikbimi.test | Penjualan, buku kas, Laba Bersih & Neraca |
| Gudang | gudang@batikbimi.test | Produk, kategori, restock, penyesuaian stok |
| Marketing | marketing@batikbimi.test | Analitik penjualan (tanpa HPP/laba/kas) |

Seeder membuat 14 produk batik dan kategori kas, memulai pembukuan 3 bulan ke belakang, lalu mengisi transaksi harian (penjualan Lunas/Belum Lunas/Dibatalkan, restock, penyesuaian, beban operasional) sehingga dashboard, analitik, Laba Bersih, dan Neraca langsung terisi.

## Skenario demo

Admin (Pengaturan Toko, Akun) → Gudang (Produk, Restock, Penyesuaian) → Keuangan (Transaksi baru, Tandai Lunas, Batalkan, Buku Kas, Laporan Keuangan + ekspor PDF/Excel) → Marketing (Analitik) → buka `/cash` atau `/reports/financial` sebagai Marketing untuk menunjukkan halaman 403.

## Pemetaan PRD → kode

| Kebutuhan PRD | Lokasi |
|---|---|
| Login, sesi, ubah password, akun nonaktif | `AuthController`, `EnsureUserIsActive` |
| Hak akses 4 peran (server-side) | `app/Support/Access.php` (Gate) + middleware `can:` di `routes/web.php` |
| Dashboard per peran | `DashboardController`, `resources/views/dashboard` |
| Produk & kategori (CRUD, soft delete) | `ProductController`, `CategoryController`, `StockService` |
| Restock (HPP rata-rata bergerak + kas), penyesuaian, riwayat | `StockController`, `StockService` |
| Penjualan + status Belum Lunas / Lunas / Dibatalkan | `SaleController`, `SaleService` |
| Buku kas & kategori kas | `CashTransactionController`, `CashCategoryController` |
| Analitik Marketing (Chart.js) | `AnalyticsController`, `AnalyticsService` |
| Laporan stok, penjualan, Laba Bersih, Neraca | `ReportController`, `ReportService`, `LedgerService` |
| Ekspor PDF / Excel (2 sheet + formula) | `app/Exports`, `resources/views/pdf` |
| Pengaturan toko & Mulai Pembukuan | `SettingController`, `SettingService` |
| Validasi berbahasa Indonesia | `app/Http/Requests`, `lang/id/validation.php` |
| Pencarian, filter, pengurutan | parameter `search`, filter, dan `sort` di setiap halaman daftar |

## Aturan bisnis penting

- Harga jual diambil server dari data produk; harga dari form diabaikan.
- Stok tidak boleh negatif; baris produk dikunci (`lockForUpdate`) di dalam database transaction saat penjualan.
- Restock: `HPP baru = (stok lama × HPP lama + jumlah × harga beli) ÷ (stok lama + jumlah)` dan otomatis menjadi pengeluaran *Pembelian persediaan*.
- Penyesuaian stok bernilai HPP rata-rata dan masuk sebagai *Kerugian persediaan* di Laba Bersih.
- Pembatalan dibukukan pada tanggal transaksi asal (stok kembali, dan bila sudah Lunas dibuat koreksi kas pada tanggal pelunasan) sehingga Laba Bersih dan Neraca periode lalu tetap seimbang.
- Catatan kas otomatis (penjualan, restock, koreksi) tidak bisa diedit/dihapus langsung.
- Neraca menampilkan pemeriksaan keseimbangan: Total Aset = Kewajiban (Rp 0) + Modal awal + Laba ditahan.

## Pengujian

```bash
php artisan test
```

Feature test (`tests/Feature`) mencakup hak akses tiap peran, login/akun nonaktif, restock & HPP rata-rata, penyesuaian stok, alur status penjualan, penolakan stok kurang, dan keseimbangan Neraca. Pengujian memakai SQLite in-memory sehingga tidak menyentuh database MySQL.

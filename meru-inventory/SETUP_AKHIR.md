# Laporan Setup Akhir — Sistem Informasi Persediaan Bahan Baku Meru Coffee

## 1. Hasil Pengujian (`php artisan test`)

- **Status:** Hijau (seluruh tes lolos)
- **Jumlah tes lulus:** `25 passed (351 assertions)`
- **Cakupan pengujian:**
  1. Unit perhitungan SS & ROP (`SsRopCalculatorTest`): seluruh 11 bahan kritis versi A (`n=31`) dan versi B (`n=30`, tanpa 25 Oktober 2026) cocok dengan `database/seed-data/expected_ss_rop_october_2026.csv` dalam toleransi `0,001`.
  2. Seeder (`SeederTest`): 4 pengguna, 54 bahan (11 kritis, 43 non-kritis, tanpa Sosis Kecil/Taro/Hazelnut, ada Air Mineral, konversi Telur = 16), 341 entri harian Oktober 2026, hari khusus 25 Oktober 2026, serta hasil `calc_results` versi A dan B.
  3. Hak akses & throttle login (`AccessControlTest`, `AdditionalFlowsTest`): redirect tamu, pembatasan kategori Staf (`403`), larangan persetujuan oleh Staf/pengaju sendiri, dan pembatasan 5 percobaan/menit.
  4. Validasi entri harian (`DailyEntryValidationTest`): penolakan stok akhir negatif, terbuang > 0 tanpa alasan, duplikat bahan+tanggal, tanggal masa depan, mode input ganda, dan kunci edit > 1 hari.
  5. Alur opname & penyesuaian (`OpnameAndAdjustmentTest`): status `terlewat` otomatis, penandaan selisih tanpa mengubah stok sistem, persetujuan Owner menyamakan stok sistem dengan fisik, penolakan menjaga stok sistem tetap.
  6. Peringatan dashboard & parameter (`WarningStatusTest`): status Aman (`>` ROP), Waspada (`=` ROP), Perlu dipesan (`<` ROP), banner merah peringatan, tanpa tombol "Hitung Ulang" manual.
  7. Audit trail (`AuditTrailTest`): pencatatan aksi tulis dan sifat read-only (tanpa rute ubah/hapus).
  8. Bahan non-kritis (`WeeklyNonCriticalTest`): pemakaian mingguan negatif menandai selisih dan wajib pengajuan penyesuaian; non-kritis tidak tampil di dashboard peringatan.
  9. Hari stok kosong & terbuang (`StockEmptyAndWasteTest`): `stok_awal + penerimaan = 0` menyimpan pemakaian 0 dengan penanda `Stok kosong`; bahan terbuang tidak masuk pemakaian.
  10. Impor idempoten & aturan master (`ImportAndMasterTest`): impor ganda tetap 341 baris, penolakan bahan tidak cocok, penguncian `satuan_catat` setelah ada transaksi, perintah `inventory:recalculate`, dan ekspor CSV laporan.

## 2. Cara Menjalankan Lokal

```bash
cd C:\Users\ASUS\.gemini\antigravity\scratch\meru-inventory
composer install
npm install && npm run build
```

Pastikan berkas `.env` telah dikonfigurasi (termasuk koneksi basis data serta `SEED_OWNER_PASSWORD` dan `SEED_STAF_PASSWORD`), lalu jalankan:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Untuk menjalankan pengujian:

```bash
php artisan test
```

## 3. Akun Awal (Username)

Kata sandi awal diambil dari variabel `.env` (`SEED_OWNER_PASSWORD` dan `SEED_STAF_PASSWORD`):

- `owner` (Peran: Owner)
- `barista1` (Peran: Staf, PIC Kategori: Minuman)
- `chef1` (Peran: Staf, PIC Kategori: Makanan)
- `chef2` (Peran: Staf, PIC Kategori: Makanan)

## 4. Daftar Versi Terpasang

| Komponen | Perintah | Versi Terpasang |
|---|---|---|
| PHP | `php -v` | 8.4.0 |
| Laravel | `php artisan --version` | Laravel Framework 13.45.0 |
| Composer | `composer --version` | 2.8.1 |
| Node.js / npm | `node -v` / `npm -v` | v22.11.0 / 10.9.0 |
| Vite | `npm ls vite` | 7.3.8 |
| Bootstrap | `npm ls bootstrap` | 5.3.9 |
| Basis data | `mysql --version` | MySQL 9.1.0 (Win64; migrasi standar kompatibel MySQL 8.4 LTS / MariaDB 10.11+, lokal default SQLite) |
| PHPUnit | `vendor/bin/phpunit --version` | 12.5.47 |

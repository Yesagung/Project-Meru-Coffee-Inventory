# SYSTEM-MAP — Sistem Informasi Persediaan Bahan Baku Meru Coffee

Dokumen ini disusun berdasarkan audit baca-saja (*read-only*) terhadap source code proyek di `C:\Users\ASUS\OneDrive\Desktop\A\Kuliah Yesman\Semester 7\Karya Akhir\SKRIPSI\Skripsi Final\Sistem Meru\meru-inventory` dibandingkan terhadap target spesifikasi pada `PRD.md`.

---

## 1. Ringkasan Teknologi dan Versi yang Terpasang

Sumber verifikasi: `php artisan about`, `composer.json`, `package.json`, `npm ls vite --depth=0`, `npm ls bootstrap --depth=0`, `php vendor/phpunit/phpunit/phpunit --version`, dan `phpunit.xml`.

| Komponen | Spesifikasi di Kode / Hasil Perintah | Lokasi / Bukti |
|---|---|---|
| Bahasa Server | PHP `8.4.0` (`^8.3` di `composer.json`) | `composer.json:9`, `php artisan about` |
| Framework | Laravel `13.45.0` (`^13.0` di `composer.json`) | `composer.json:10`, `php artisan about` |
| Composer | `2.8.1` | `php artisan about` |
| Basis Data (`.env` aktif) | `mysql` *(di `.env` saat ini; pengujian PHPUnit memakai SQLite `:memory:`)* | `php artisan about`, `phpunit.xml:26-27` |
| UI / CSS / JS | Blade + Bootstrap `5.3.9` + Bootstrap Icons `1.13.2` + `@popperjs/core` `2.11.8` (via npm & Vite `7.3.8`) | `package.json:15-20`, `resources/css/app.css:1-2`, `resources/js/app.js:2` |
| Auth | Session auth manual (`EnsureRole` middleware, tanpa Breeze/Jetstream) | `app/Http/Controllers/AuthController.php`, `app/Http/Middleware/EnsureRole.php` |
| Timezone & Locale | `Asia/Jakarta`, locale `id`, format tanggal `d/m/Y` (`dd/mm/yyyy`), desimal koma pada tampilan | `config/app.php:68`, `php artisan about`, `app/Support/Format.php:10-46` |
| Pengujian | PHPUnit `12.5.47` (`25 passed, 351 assertions` pada SQLite `:memory:`) | `phpunit.xml`, `php artisan test` |

> **Catatan tentang pengujian (`php artisan test`):** Aman dijalankan karena `phpunit.xml:26-27` memaksa `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`, sehingga tidak menyentuh database MySQL pada `.env`.

---

## 2. Daftar Menu dan Halaman

Sumber verifikasi: `routes/web.php:17-88` dan `resources/views/layouts/app.blade.php:21-70`.

| Nama Menu | Rute (`URI`) | Nama Rute | Peran yang Boleh Akses | Fungsi Singkat |
|---|---|---|---|---|
| Masuk (Login) | `GET /login`, `POST /login` | `login`, `login.attempt` | Tamu (`guest`) | Autentikasi berbasis `username` & `password`, throttle 5 percobaan/menit |
| Keluar (Logout) | `POST /logout` | `logout` | Owner, Staf (`auth`) | Menulis audit logout dan mengakhiri sesi |
| Dashboard | `GET /` | `dashboard` | Owner, Staf | Ringkasan stok bahan kritis, status Aman/Waspada/Perlu dipesan, banner peringatan, jadwal opname terdekat, pengajuan menunggu |
| Entri Harian | `GET /entri-harian`, `POST /entri-harian`, `PUT /entri-harian/{dailyEntry}` | `daily.index`, `daily.store`, `daily.update` | Staf (khusus kategori PIC-nya) | Pencatatan harian 11 bahan kritis (mode input stok akhir atau pemakaian), bahan terbuang, stok kosong, edit maksimal umur 1 hari |
| Entri Mingguan | `GET /entri-mingguan`, `POST /entri-mingguan` | `weekly.index`, `weekly.store` | Staf (khusus kategori PIC-nya) | Pencatatan mingguan 43 bahan non-kritis; jika pemakaian negatif otomatis menandai selisih & membuat pengajuan penyesuaian |
| Master Bahan | `GET /master-bahan` | `materials.index` | Owner (semua), Staf (hanya kategorinya) | Daftar 54 bahan baku dengan filter kategori (Owner), kelompok, sifat kritis/non-kritis, dan pencarian nama |
| Kelola Master Bahan | `GET /master-bahan/tambah`, `POST /master-bahan`, `GET /master-bahan/{material}/ubah`, `PUT /master-bahan/{material}`, `DELETE /master-bahan/{material}` | `materials.create`, `materials.store`, `materials.edit`, `materials.update`, `materials.destroy` | Owner | Tambah, ubah, dan nonaktifkan (soft delete) bahan; mengunci `satuan_catat` bila sudah ada transaksi |
| Stock Opname | `GET /opname`, `GET /opname/{opname}` | `opname.index`, `opname.show` | Owner (semua), Staf (kategorinya) | Daftar jadwal opname (otomatis menandai `terlewat` bila lewat jadwal) & detail hasil opname |
| Jadwal Opname | `POST /opname`, `DELETE /opname/{opname}` | `opname.store`, `opname.destroy` | Owner | Membuat atau menghapus jadwal opname yang belum selesai |
| Pelaksanaan Opname | `POST /opname/{opname}/laksanakan` | `opname.execute` | Staf (khusus kategori PIC-nya) | Input stok fisik seluruh bahan kategori terkait, hitung `selisih = fisik - sistem` tanpa mengubah stok sistem |
| Penyesuaian | `GET /penyesuaian` | `adjustments.index` | Owner (semua), Staf (kategorinya) | Daftar pengajuan penyesuaian (`menunggu`/`disetujui`/`ditolak`) & daftar selisih opname belum diajukan (Staf) |
| Ajukan Penyesuaian | `POST /penyesuaian` | `adjustments.store` | Staf (khusus kategori PIC-nya) | Mengajukan penyesuaian stok dari selisih item opname atau entri mingguan |
| Putuskan Penyesuaian | `POST /penyesuaian/{adjustment}/putuskan` | `adjustments.decide` | Owner (bukan pengaju sendiri) | Menyetujui (menambah `stock_adjustments`) atau menolak pengajuan penyesuaian |
| Hari Khusus | `GET /hari-khusus`, `POST /hari-khusus`, `DELETE /hari-khusus/{specialDay}` | `special-days.index`, `special-days.store`, `special-days.destroy` | Owner | Tambah/hapus tanggal event yang dikecualikan pada perhitungan Versi B |
| Parameter SS & ROP | `GET /parameter-ss-rop`, `POST /parameter-ss-rop/versi` | `parameter.index`, `parameter.version` | Owner | Menampilkan tabel SS & ROP Versi A dan B per bulan dan mengganti versi acuan dashboard (tanpa tombol hitung ulang manual) |
| Impor Data | `GET /impor`, `POST /impor`, `POST /impor/seed-oktober` | `import.index`, `import.store`, `import.seed` | Owner | Unggah CSV pemakaian harian atau jalankan ulang impor acuan Oktober 2026 |
| Audit Trail | `GET /audit` | `audit.index` | Owner | Catatan audit read-only dengan filter pengguna, aksi, dan rentang tanggal |
| Laporan | `GET /laporan`, `GET /laporan/ekspor-csv` | `reports.index`, `reports.export` | Owner (semua), Staf (kategorinya) | Kepatuhan opname, selisih opname, rekap kebutuhan bulanan, riwayat harian/mingguan, dan ekspor CSV |

*(Catatan: Rute bawaan Laravel lainnya di `route:list` adalah `GET /up` untuk health check serta `GET|PUT /storage/{path}` dari `FilesystemServiceProvider`.)*

---

## 3. Tabel Pemetaan Arsitektur

| Route (`Method URI`) | Controller@method | Middleware / FormRequest / Policy | Model / Service | View | Tabel DB |
|---|---|---|---|---|---|
| `GET /login` | `AuthController@showLogin` (`app/Http/Controllers/AuthController.php:17`) | `guest` | — | `auth.login` | — |
| `POST /login` | `AuthController@login` (`AuthController.php:22`) | `guest`, `LoginRequest` (`app/Http/Requests/LoginRequest.php`) | `User`, `AuditService::log` | redirect `/` | `users`, `sessions`, `audit_logs` |
| `POST /logout` | `AuthController@logout` (`AuthController.php:65`) | `auth` | `AuditService::log` | redirect `/login` | `sessions`, `audit_logs` |
| `GET /` | `DashboardController@index` (`DashboardController.php:16`) | `auth`, `role:owner,staf` (`EnsureRole`) | `Material`, `Opname`, `AdjustmentRequest`, `Setting`, `OpnameService::refreshOverdueStatuses`, `StockService` | `dashboard.index` | `materials`, `daily_entries`, `weekly_entries`, `stock_adjustments`, `calc_results`, `opnames`, `adjustment_requests`, `settings` |
| `GET /entri-harian` | `DailyEntryController@index` (`DailyEntryController.php:21`) | `auth`, `role:staf`, cek `User::canAccessKategori` | `Material`, `DailyEntry`, `SpecialDay`, `StockService::stockBeforeDate` | `daily.index` | `materials`, `daily_entries`, `weekly_entries`, `stock_adjustments`, `special_days` |
| `POST /entri-harian` | `DailyEntryController@store` (`DailyEntryController.php:78`) | `auth`, `role:staf`, `StoreDailyEntryRequest`, cek `canAccessKategori` | `Material`, `DailyEntry`, `StockService`, `AuditService`, `CalcService::recalculate` | redirect `daily.index` | `daily_entries`, `audit_logs`, `calc_results` |
| `PUT /entri-harian/{dailyEntry}` | `DailyEntryController@update` (`DailyEntryController.php:183`) | `auth`, `role:staf`, `UpdateDailyEntryRequest`, cek kategori & umur <= 1 hari | `DailyEntry`, `StockService`, `AuditService`, `CalcService::recalculate` | redirect `daily.index` | `daily_entries`, `audit_logs`, `calc_results` |
| `GET /entri-mingguan` | `WeeklyEntryController@index` (`WeeklyEntryController.php:19`) | `auth`, `role:staf`, cek `canAccessKategori` | `Material`, `WeeklyEntry`, `StockService::stockBeforeDate` | `weekly.index` | `materials`, `weekly_entries`, `adjustment_requests`, `stock_adjustments` |
| `POST /entri-mingguan` | `WeeklyEntryController@store` (`WeeklyEntryController.php:71`) | `auth`, `role:staf`, `StoreWeeklyEntryRequest`, cek `canAccessKategori` | `Material`, `WeeklyEntry`, `StockService`, `AuditService`, `AdjustmentService::submitFromWeeklyEntry` | redirect `weekly.index` | `weekly_entries`, `adjustment_requests`, `audit_logs` |
| `GET /master-bahan` | `MaterialController@index` (`MaterialController.php:17`) | `auth`, `role:owner,staf`, cek kategori staf (line 21) | `Material` | `materials.index` | `materials`, `daily_entries`, `weekly_entries`, `opname_items`, `stock_adjustments` |
| `GET /master-bahan/tambah` | `MaterialController@create` (`MaterialController.php:64`) | `auth`, `role:owner` | — | `materials.form` | — |
| `POST /master-bahan` | `MaterialController@store` (`MaterialController.php:72`) | `auth`, `role:owner`, `StoreMaterialRequest` | `Material`, `AuditService::log` | redirect `materials.index` | `materials`, `audit_logs` |
| `GET /master-bahan/{material}/ubah` | `MaterialController@edit` (`MaterialController.php:114`) | `auth`, `role:owner` | `Material::hasTransactions` | `materials.form` | `materials`, tabel transaksi |
| `PUT /master-bahan/{material}` | `MaterialController@update` (`MaterialController.php:122`) | `auth`, `role:owner`, `UpdateMaterialRequest` | `Material`, `AuditService`, `CalcService` | redirect `materials.index` | `materials`, `audit_logs`, `calc_results` |
| `DELETE /master-bahan/{material}` | `MaterialController@destroy` (`MaterialController.php:181`) | `auth`, `role:owner` | `Material`, `AuditService::log` | redirect `materials.index` | `materials`, `audit_logs` |
| `GET /hari-khusus` | `SpecialDayController@index` (`SpecialDayController.php:15`) | `auth`, `role:owner` | `SpecialDay` | `special_days.index` | `special_days`, `users` |
| `POST /hari-khusus` | `SpecialDayController@store` (`SpecialDayController.php:27`) | `auth`, `role:owner`, `StoreSpecialDayRequest` | `SpecialDay`, `AuditService`, `CalcService::recalculate` | redirect `special-days.index` | `special_days`, `audit_logs`, `calc_results` |
| `DELETE /hari-khusus/{specialDay}` | `SpecialDayController@destroy` (`SpecialDayController.php:54`) | `auth`, `role:owner` | `SpecialDay`, `AuditService`, `CalcService::recalculate` | redirect `special-days.index` | `special_days`, `audit_logs`, `calc_results` |
| `GET /opname` | `OpnameController@index` (`OpnameController.php:18`) | `auth`, `role:owner,staf` | `Opname`, `OpnameService::refreshOverdueStatuses` | `opname.index` | `opnames`, `opname_items`, `users` |
| `POST /opname` | `OpnameController@store` (`OpnameController.php:39`) | `auth`, `role:owner`, `StoreOpnameRequest` | `Opname`, `AuditService` | redirect `opname.index` | `opnames`, `audit_logs` |
| `GET /opname/{opname}` | `OpnameController@show` (`OpnameController.php:65`) | `auth`, `role:owner,staf`, cek `canAccessKategori` | `Opname`, `Material`, `OpnameService`, `StockService::current` | `opname.show` | `opnames`, `materials`, `opname_items`, `adjustment_requests` |
| `POST /opname/{opname}/laksanakan` | `OpnameController@execute` (`OpnameController.php:103`) | `auth`, `role:staf`, `ExecuteOpnameRequest`, cek `canAccessKategori` | `OpnameService::execute`, `StockService::current`, `AuditService` | redirect `opname.show` | `opnames`, `opname_items`, `audit_logs` |
| `DELETE /opname/{opname}` | `OpnameController@destroy` (`OpnameController.php:121`) | `auth`, `role:owner` | `Opname`, `AuditService` | redirect `opname.index` | `opnames`, `audit_logs` |
| `GET /penyesuaian` | `AdjustmentController@index` (`AdjustmentController.php:17`) | `auth`, `role:owner,staf` | `AdjustmentRequest`, `OpnameItem` | `adjustments.index` | `adjustment_requests`, `opname_items`, `weekly_entries`, `materials`, `users` |
| `POST /penyesuaian` | `AdjustmentController@store` (`AdjustmentController.php:53`) | `auth`, `role:staf`, `StoreAdjustmentRequest`, cek `canAccessKategori` | `OpnameItem`, `WeeklyEntry`, `AdjustmentService`, `AuditService` | redirect `adjustments.index` | `adjustment_requests`, `audit_logs` |
| `POST /penyesuaian/{adjustment}/putuskan` | `AdjustmentController@decide` (`AdjustmentController.php:87`) | `auth`, `role:owner`, `DecideAdjustmentRequest`, cek `diajukan_oleh !== user->id` | `AdjustmentService::decide`, `StockAdjustment`, `AuditService` | redirect `adjustments.index` | `adjustment_requests`, `stock_adjustments`, `audit_logs` |
| `GET /parameter-ss-rop` | `ParameterController@index` (`ParameterController.php:15`) | `auth`, `role:owner` | `CalcResult`, `Material`, `Setting` | `parameter.index` | `calc_results`, `materials`, `settings` |
| `POST /parameter-ss-rop/versi` | `ParameterController@updateVersion` (`ParameterController.php:55`) | `auth`, `role:owner`, inline `$request->validate` | `Setting`, `AuditService` | redirect `parameter.index` | `settings`, `audit_logs` |
| `GET /laporan` | `ReportController@index` (`ReportController.php:22`) | `auth`, `role:owner,staf`, cek kategori staf | `Material`, `DailyEntry`, `WeeklyEntry`, `Opname`, `OpnameItem`, `CalcResult`, `Setting`, `StockService`, `OpnameService` | `reports.index` | `materials`, `daily_entries`, `weekly_entries`, `opnames`, `opname_items`, `calc_results`, `settings` |
| `GET /laporan/ekspor-csv` | `ReportController@exportCsv` (`ReportController.php:159`) | `auth`, `role:owner,staf`, cek kategori staf | `Material`, `DailyEntry`, `StockService` | Streamed CSV download | `materials`, `daily_entries`, `weekly_entries`, `stock_adjustments` |
| `GET /audit` | `AuditController@index` (`AuditController.php:12`) | `auth`, `role:owner` | `AuditLog`, `User` | `audit.index` | `audit_logs`, `users` |
| `GET /impor` | `ImportController@index` (`ImportController.php:13`) | `auth`, `role:owner` | — | `import.index` | — |
| `POST /impor` | `ImportController@store` (`ImportController.php:20`) | `auth`, `role:owner`, `ImportCsvRequest` | `ImportService::importDailyCsv`, `CalcService`, `AuditService` | redirect `import.index` | `daily_entries`, `special_days`, `calc_results`, `audit_logs` |
| `POST /impor/seed-oktober` | `ImportController@seedOctober` (`ImportController.php:38`) | `auth`, `role:owner` | `ImportService::importDailyCsv`, `CalcService`, `AuditService` | redirect `import.index` | `daily_entries`, `special_days`, `calc_results`, `audit_logs` |

---

## 4. Status Tiap Fungsi (Acuan PRD Bagian 3.1 dan Bagian 8)

| Fitur / Cakupan (PRD 3.1 & 8) | Status | Bukti Kode (`file + class/method + baris`) | Penjelasan / Catatan Kekurangan |
|---|---|---|---|
| 1. Login dan hak akses dua peran | **BERJALAN** | `AuthController@showLogin/login/logout` (`AuthController.php:17-86`), `EnsureRole@handle` (`EnsureRole.php:10-36`), `routes/web.php:17-88` | Throttle 5 percobaan/menit, cek `is_active`, middleware `role:owner` dan `role:staf`. |
| 2. Master 54 bahan baku (11 kritis harian, 43 non-kritis mingguan) | **BERJALAN** | `MaterialSeeder@run` (`MaterialSeeder.php:10-61`), `MaterialController@index/create/store/edit/update/destroy` (`MaterialController.php:17-202`), `resources/views/materials/index.blade.php`, `form.blade.php` | Mengunci `satuan_catat` bila bahan sudah bertransaksi (`MaterialController.php:127-131`), soft delete bahan (`MaterialController.php:186`). Catatan bug kecil filter kelompok lihat bagian 9. |
| 3. Penetapan PIC per kategori (Minuman, Makanan) | **PARSIAL** | `MaterialController@store` (`line 90`), `MaterialController@update` (`line 155`), `UserSeeder@run` (`UserSeeder.php:15-55`) | PIC pada bahan otomatis diturunkan dari `kategori` (`minuman`/`makanan`), tetapi tidak ada halaman/rute UI manajemen user untuk mengubah `users.pic_kategori` atau status aktif akun staf (PRD 8 memang tidak mencantumkan rute `/users`). |
| 4. Pencatatan harian bahan kritis dengan bahan terbuang/rusak | **BERJALAN** | `DailyEntryController@index/store/update` (`DailyEntryController.php:21-263`), `StoreDailyEntryRequest`, `UpdateDailyEntryRequest`, `resources/views/daily/index.blade.php` | Mendukung 2 mode input (`stok_akhir` dan `pemakaian`), konversi bantu Telur (`daily/index.blade.php:50-54`), terbuang dipisah dari pemakaian, kunci edit > 1 hari. |
| 5. Hari khusus (event) dan hari stok kosong | **BERJALAN** | `SpecialDayController@index/store/destroy` (`SpecialDayController.php:15-78`), `DailyEntryController@store` (`line 122,144-147,159`), `ReportController@index` (`line 134`) | Hari khusus dikecualikan pada Versi B (`CalcService.php:77-79`); hari stok kosong (`stok_awal + penerimaan = 0`) ditandai `is_stok_kosong = true` dan muncul di laporan. |
| 6. Pencatatan mingguan bahan non-kritis | **BERJALAN** | `WeeklyEntryController@index/store` (`WeeklyEntryController.php:19-164`), `StoreWeeklyEntryRequest`, `AdjustmentService::submitFromWeeklyEntry` (`AdjustmentService.php:53-92`) | Pemakaian negatif otomatis set `selisih_flag = true`, wajib `alasan_penyesuaian`, dan langsung membuat `AdjustmentRequest`. |
| 7. Stock opname mingguan terjadwal (seluruh bahan), selisih ditandai | **BERJALAN** | `OpnameController@index/store/show/execute/destroy` (`OpnameController.php:18-145`), `OpnameService@refreshOverdueStatuses/execute` (`OpnameService.php:13-85`) | Status otomatis `terlewat` saat halaman dibuka; selisih ditandai tanpa mengubah stok sistem. |
| 8. Pengajuan penyesuaian oleh Staf, persetujuan/penolakan Owner | **BERJALAN** | `AdjustmentController@index/store/decide` (`AdjustmentController.php:17-113`), `AdjustmentService@submitFromOpnameItem/submitFromWeeklyEntry/decide` (`AdjustmentService.php:14-149`) | Pengajuan disetujui membuat baris `stock_adjustments`; ditolak menjaga stok tetap; pengaju tidak dapat memutuskan pengajuannya sendiri. |
| 9. Perhitungan SS dan ROP otomatis (Versi A dan Versi B) | **BERJALAN** | `SsRopCalculator::compute` (`SsRopCalculator.php:13-26`), `CalcService::recalculate` (`CalcService.php:16-108`), `ParameterController@index/updateVersion` (`ParameterController.php:15-78`), `RecalculateInventoryCommand` | Dipicu otomatis pada simpan/ubah entri harian, tambah/hapus hari khusus, ubah bahan kritis, dan impor CSV; tidak ada tombol hitung ulang manual. |
| 10. Dashboard peringatan (hanya bahan kritis) | **BERJALAN** | `DashboardController@index` (`DashboardController.php:16-90`), `StockService::activeRopFor/warningStatus` (`StockService.php:98-143`), `resources/views/dashboard/index.blade.php` | Status Aman / Waspada / Perlu dipesan dengan teks + warna, banner merah saat stok <= ROP, hanya 11 bahan kritis, mendukung switch versi A/B. |
| 11. Audit trail, laporan, impor data Oktober 2026 | **BERJALAN** *(catatan pada ekspor CSV)* | `AuditController@index` (`AuditController.php:12-42`), `AuditService::log`, `ReportController@index/exportCsv` (`ReportController.php:22-244`), `ImportController@index/store/seedOctober`, `ImportService::importDailyCsv` | Audit trail read-only tanpa rute ubah/hapus; impor CSV idempoten dengan laporan baris gagal. Kekurangan kecil: `ReportController@exportCsv` tidak menyertakan baris `WeeklyEntry` maupun filter `material_id`. |
| 12. Responsif untuk layar HP (360 px ke atas) | **PARSIAL** | `resources/views/layouts/app.blade.php:4,12-73`, `resources/css/app.css:14-29`, Bootstrap grid & `.table-responsive` | Kode CSS/Blade sudah memakai meta viewport, navbar collapse, tabel responsif, dan aturan tombol `min-height: 44px` di `@media (max-width: 575.98px)`, namun **belum diverifikasi secara visual di browser pada layar 360 px**. |

---

## 5. Daftar Data Dummy dan Nilai Statis / Hardcode

| Jenis | Nilai / Isi | Lokasi Kode | Keterangan |
|---|---|---|---|
| Fallback password seeder | `'MeruOwner2026!'`, `'MeruStaf2026!'` | `config/meru.php:4-5` | Hanya fallback bila `.env` tidak mendefinisikan `SEED_OWNER_PASSWORD` / `SEED_STAF_PASSWORD`. |
| Bahan default mode input pemakaian | `['Es Batu', 'Minyak', 'Telur']` | `config/meru.php:6-10`, dipakai `Material::defaultInputMode()` (`app/Models/Material.php:79-84`) | Mengikuti aturan PRD bagian 7.1. |
| Akun awal | `owner`, `barista1`, `chef1`, `chef2` | `database/seeders/UserSeeder.php:15-48` | Nama generik (`Owner`, `Barista 1`, `Chef 1`, `Chef 2`) sesuai PRD bagian 4. |
| Konversi Telur | `16` (ketika `$nama === 'Telur'`) | `database/seeders/MaterialSeeder.php:51` | Mengikuti PRD bagian 5.1. |
| Hari khusus awal | `'2026-10-25'` (`'Hari event'`) | `database/seeders/SpecialDaySeeder.php:15-21` | Mengikuti PRD bagian 9. |
| Bulan & versi default | `'2026-10'` dan `'A'` | `database/seeders/CalcResultSeeder.php:14,17`, `ParameterController.php:23`, `ReportController.php:31,33,166,168` | Fallback jika parameter query/setting belum ada. |
| Default `status_data` bahan baru | `'Terkonfirmasi'` | `MaterialController.php:92`, `resources/views/materials/form.blade.php:69` | Nilai awal saat Owner menambah bahan baru. |
| Keterangan event otomatis saat impor | `'Hari event'` | `app/Services/ImportService.php:149` | Dipakai saat kolom CSV `hari_event = 1`. |
| Factory pengujian | `UserFactory` | `database/factories/UserFactory.php:18-36` | Factory Laravel (tidak dipakai di test saat ini). |
| Data dummy harga / keuangan / nama asli | **TIDAK DITEMUKAN** | — | Sesuai PRD bagian 3.2 dan 10. |

---

## 6. Validasi Tiap Form vs PRD Bagian 7

| Form / Request | Aturan Validasi di Kode | Lokasi | Kesesuaian dengan PRD Bagian 7 |
|---|---|---|---|
| Login (`LoginRequest`) | `username` required string max 50; `password` required string; throttle 5/menit di `AuthController@login` | `app/Http/Requests/LoginRequest.php:16-19`, `AuthController.php:24-47` | **Sesuai** PRD bagian 8. |
| Entri Harian Baru (`StoreDailyEntryRequest` + `DailyEntryController@store`) | `material_id` exists; `tanggal` `before_or_equal:today`; `input_mode` in `stok_akhir,pemakaian`; angka `min:0`; `alasan_terbuang` wajib jika `terbuang > 0`; `stok_akhir` atau `pemakaian` `required_if`; tolak duplikat `(material_id, tanggal)`; tolak `stok_akhir < 0` & `pemakaian < 0`; tolak akses beda kategori (`403`) | `app/Http/Requests/StoreDailyEntryRequest.php:15-51`, `DailyEntryController.php:83-147` | **Sesuai** PRD 7.1 (desimal koma dinormalisasi lewat `Format::normalizeDecimal`). |
| Ubah Entri Harian (`UpdateDailyEntryRequest` + `DailyEntryController@update`) | Sama seperti tambah + blokir `403` jika `is_import` atau `tanggal < now()->subDay()->startOfDay()` (> 1 hari) | `app/Http/Requests/UpdateDailyEntryRequest.php:15-49`, `DailyEntryController.php:188-194` | **Sesuai** PRD 7.1. |
| Entri Mingguan (`StoreWeeklyEntryRequest` + `WeeklyEntryController@store`) | `material_id` exists; `tanggal` `before_or_equal:today`; angka `min:0`; `alasan_terbuang` wajib jika `terbuang > 0`; tolak duplikat `(material_id, tanggal)`; `alasan_penyesuaian` wajib jika `pemakaian < 0` | `app/Http/Requests/StoreWeeklyEntryRequest.php:15-48`, `WeeklyEntryController.php:76-123` | **Sesuai** PRD 7.2. |
| Tambah/Ubah Bahan (`StoreMaterialRequest`, `UpdateMaterialRequest`, `MaterialController`) | `nama` unique; `kategori` in `minuman,makanan`; `is_kritis` boolean; `lead_time_hari` `required_if:is_kritis,1`, integer `1..255`; `satuan_catat` terkunci jika `hasTransactions()` | `StoreMaterialRequest.php:22-36`, `UpdateMaterialRequest.php:24-42`, `MaterialController.php:125-140` | **Sesuai** PRD 5.3 *(catatan kecil: di `UpdateMaterialRequest` `satuan_catat` `nullable` dan dicek manual di controller lines 136-140)*. |
| Hari Khusus (`StoreSpecialDayRequest`) | `tanggal` required date unique di `special_days`; `keterangan` required string max 255 | `app/Http/Requests/StoreSpecialDayRequest.php:14-20` | **Sesuai** PRD 7.1 & 8. |
| Jadwal Opname (`StoreOpnameRequest`) | `tanggal_jadwal` required date; `kategori` in `minuman,makanan` | `app/Http/Requests/StoreOpnameRequest.php:14-20` | **Kurang ketat sedikit**: belum mencegah tanggal lampau atau jadwal duplikat `(tanggal_jadwal, kategori)`. |
| Pelaksanaan Opname (`ExecuteOpnameRequest`) | `stok_fisik` array `min:1`; tiap nilai `stok_fisik.*` required numeric `min:0`; di `OpnameService::execute` wajib lengkap semua bahan aktif kategori tsb | `app/Http/Requests/ExecuteOpnameRequest.php:27-33`, `OpnameService.php:37-40` | **Sesuai** PRD 7.5. |
| Pengajuan Penyesuaian (`StoreAdjustmentRequest` + `AdjustmentService`) | Salah satu `opname_item_id` atau `weekly_entry_id` wajib ada; `alasan` required max 1000; tolak selisih 0 atau pengajuan ganda `menunggu`/`disetujui` | `app/Http/Requests/StoreAdjustmentRequest.php:14-21`, `AdjustmentService.php:16-66` | **Sesuai** PRD 7.5. |
| Keputusan Penyesuaian (`DecideAdjustmentRequest` + `AdjustmentController@decide`) | `keputusan` in `disetujui,ditolak`; `catatan_keputusan` nullable max 1000; blokir jika bukan Owner atau `diajukan_oleh === user->id` | `app/Http/Requests/DecideAdjustmentRequest.php:14-20`, `AdjustmentController.php:90-92` | **Sesuai** PRD 7.5. |
| Ganti Versi ROP (`ParameterController@updateVersion`) | `rop_versi` required in `A,B` | `ParameterController.php:57-59` | **Sesuai** PRD 7.6 (tidak pakai FormRequest terpisah, validasi inline). |
| Impor CSV (`ImportCsvRequest` + `ImportService::importDailyCsv`) | `file` required file `mimes:csv,txt` max 5120 KB; validasi header CSV, nama bahan persis, tanggal `Y-m-d`, pemakaian `>= 0`, satuan cocok | `app/Http/Requests/ImportCsvRequest.php:14-19`, `ImportService.php:29-106` | **Sesuai** PRD 9. |

---

## 7. Relasi Database (ERD) dan Perbandingan dengan PRD Bagian 6

```mermaid
erDiagram
    users ||--o{ daily_entries : "user_id (nullable)"
    users ||--o{ weekly_entries : "user_id"
    users ||--o{ special_days : "user_id (nullable)"
    users ||--o{ opnames : "user_id (nullable)"
    users ||--o{ adjustment_requests : "diajukan_oleh"
    users ||--o{ adjustment_requests : "diputuskan_oleh (nullable)"
    users ||--o{ audit_logs : "user_id (nullable)"

    materials ||--o{ daily_entries : "material_id"
    materials ||--o{ weekly_entries : "material_id"
    materials ||--o{ opname_items : "material_id"
    materials ||--o{ adjustment_requests : "material_id"
    materials ||--o{ stock_adjustments : "material_id"
    materials ||--o{ calc_results : "material_id"

    opnames ||--o{ opname_items : "opname_id (cascadeDelete)"
    opname_items ||--o| adjustment_requests : "opname_item_id (nullable)"
    weekly_entries ||--o| adjustment_requests : "weekly_entry_id (nullable)"
    adjustment_requests ||--o| stock_adjustments : "adjustment_request_id (unique)"
```

### Unique Constraints & Index Utama (dari `database/migrations/*.php`)
- `users`: `username` (`unique`), `role` (`index`), `pic_kategori` (`index`).
- `materials`: `nama` (`unique`), `kategori` (`index`), `is_kritis` (`index`), `mode_catat` (`index`), `pic_kategori` (`index`), `softDeletes()`.
- `daily_entries`: `unique(['material_id', 'tanggal'])`, `tanggal` (`index`).
- `weekly_entries`: `unique(['material_id', 'tanggal'])`, `tanggal` (`index`).
- `special_days`: `tanggal` (`unique`).
- `opnames`: `tanggal_jadwal` (`index`), `kategori` (`index`), `status` (`index`).
- `opname_items`: `unique(['opname_id', 'material_id'])`.
- `adjustment_requests`: `status` (`index`).
- `stock_adjustments`: `adjustment_request_id` (`unique`), `tanggal` (`index`).
- `calc_results`: `unique(['material_id', 'bulan', 'versi'])`, `bulan` (`index`).
- `audit_logs`: `aksi` (`index`), `tabel` (`index`), `created_at` (`index`); tanpa `updated_at` dan tanpa `softDeletes`.
- `settings`: `key` (`unique`).

### Penyimpangan / Penambahan Skema Dibanding PRD Bagian 6
1. **`daily_entries.is_stok_kosong`** (`2026_01_01_000002_create_daily_entries_table.php:21`): kolom tambahan boolean (default `false`) yang tidak tertulis di tabel ringkasan PRD bagian 6, ditambahkan untuk menyimpan penanda hari stok kosong sesuai aturan bisnis PRD bagian 7.1.
2. **`adjustment_requests`** (`2026_01_01_000007_create_adjustment_requests_table.php:13-15`): `opname_item_id` dibuat `nullable()`, serta ditambah `weekly_entry_id` (nullable FK) dan `material_id` (FK) agar pengajuan penyesuaian juga bisa berasal dari `weekly_entries` dengan pemakaian negatif (PRD bagian 7.2), tidak hanya dari `opname_items`.
3. **`calc_results`** (`2026_01_01_000009_create_calc_results_table.php:23,25`): ditambah `timestamps()` dan `unique(['material_id', 'bulan', 'versi'])` untuk mendukung idempotensi `updateOrCreate`.
4. **`sessions`** (`0001_01_01_000000_create_users_table.php:25`): `sessions.user_id` tidak memakai `->index()` (di migrasi bawaan Laravel ada `index()`, di sini tidak tertulis `index()` pada `sessions.user_id`, sedangkan `last_activity` tetap terindeks).

---

## 8. Alur Pengguna (Berdasarkan Fitur yang Benar-Benar Berjalan)

### A. Owner (`username: owner`)
1. Buka `/login` → masuk dengan `owner` + password (`SEED_OWNER_PASSWORD`) → diarahkan ke Dashboard `/` (melihat ringkasan seluruh 54 bahan aktif, 11 bahan kritis, banner merah bila ada stok ≤ ROP, jadwal opname terdekat, dan pengajuan menunggu).
2. Kelola Master Bahan (`/master-bahan`): filter berdasarkan kategori (`Minuman`/`Makanan`), kelompok, sifat kritis, atau cari nama; tambah/ubah/nonaktifkan bahan (`/master-bahan/tambah`, `/master-bahan/{id}/ubah`).
3. Kelola Hari Khusus (`/hari-khusus`): tambah/hapus tanggal event yang otomatis memicu hitung ulang `CalcResult` Versi B.
4. Pantau Parameter SS & ROP (`/parameter-ss-rop`): lihat hasil perhitungan Versi A & B per bulan dan ubah versi acuan ROP dashboard (`A` atau `B`).
5. Jadwalkan Stock Opname (`/opname`): buat jadwal opname mingguan per kategori (`minuman` atau `makanan`).
6. Putuskan Penyesuaian (`/penyesuaian`): tinjau pengajuan dari Staf → klik **Setujui** (otomatis membuat `stock_adjustments` sehingga stok sistem menyamai stok fisik) atau **Tolak** (stok sistem tetap).
7. Impor Data (`/impor`), Laporan (`/laporan` + `/laporan/ekspor-csv`), dan Audit Trail (`/audit`, read-only).

### B. Staf PIC Minuman (`username: barista1`, `pic_kategori: minuman`)
1. Buka `/login` → masuk → Dashboard `/` hanya menampilkan bahan kritis kategori **Minuman** (5 bahan: `Beans`, `Susu FM`, `Gula Aren`, `Gula Pasir`, `Es Batu`), jadwal opname Minuman, dan pengajuan Minuman.
2. Entri Harian (`/entri-harian`): pilih tanggal (default hari ini), isi entri untuk 5 bahan kritis Minuman (mode `stok_akhir` untuk Beans/Susu FM/Gula Aren/Gula Pasir; default `pemakaian` untuk Es Batu), isi terbuang + alasan bila > 0, dan dapat mengedit entri berumur ≤ 1 hari.
3. Entri Mingguan (`/entri-mingguan`): catat 26 bahan non-kritis Minuman; jika pemakaian hitung negatif, wajib isi `alasan_penyesuaian` yang otomatis membuat pengajuan ke Owner.
4. Lihat Master Bahan (`/master-bahan`, hanya Minuman, read-only).
5. Pelaksanaan Stock Opname (`/opname` → `/opname/{id}`): input stok fisik seluruh 31 bahan aktif Minuman → sistem hitung selisih tanpa mengubah stok → ajukan penyesuaian di `/opname/{id}` atau `/penyesuaian` untuk item berselisih.
6. Lihat Laporan kategori Minuman (`/laporan` & `/laporan/ekspor-csv`). Akses ke bahan/laporan/opname Makanan ditolak `403`.

### C. Staf PIC Makanan (`username: chef1`, `chef2`, `pic_kategori: makanan`)
1. Buka `/login` → masuk → Dashboard `/` hanya menampilkan bahan kritis kategori **Makanan** (6 bahan: `Kentang`, `Sosis Merah`, `Sosis Gede`, `Dimsum`, `Minyak`, `Telur`).
2. Entri Harian (`/entri-harian`): catat 6 bahan kritis Makanan (default `pemakaian` untuk Minyak & Telur; `Telur` menampilkan bantuan konversi `1 kg ≈ 16 butir`, input tetap dalam `butir`).
3. Entri Mingguan (`/entri-mingguan`): catat 17 bahan non-kritis Makanan.
4. Pelaksanaan Stock Opname (`/opname` → `/opname/{id}`): hitung fisik seluruh 23 bahan aktif Makanan dan ajukan penyesuaian bila ada selisih.
5. Lihat Laporan kategori Makanan (`/laporan` & `/laporan/ekspor-csv`). Akses ke bahan/laporan/opname Minuman ditolak `403`.

---

## 9. Temuan dan Risiko

### 9.1 Dugaan Awal Laporan "Filter Kategori Bahan Baku Tidak Berfungsi" (JANGAN Diperbaiki)
1. **Staf tidak melihat dropdown filter kategori:** Pada `resources/views/materials/index.blade.php:20-29`, dropdown `<select name="kategori">` hanya dirender untuk `@if($user->isOwner())`. Jika pengujian dilakukan menggunakan akun Staf (`barista1`/`chef1`), dropdown kategori memang tidak muncul (dan request manual `?kategori=...` kategori lain diblok `403` di `app/Http/Controllers/MaterialController.php:21-23`).
2. **Dropdown `Kelompok` tidak ikut terfilter saat Owner memilih `Kategori`:** Pada `app/Http/Controllers/MaterialController.php:50-55`, query `$kelompokList` hanya menerapkan `when($user->isStaf(), ...)` dan **tidak** memfilter berdasarkan `$request->input('kategori')`. Bila Owner memilih `Kategori = Minuman` lalu memilih `Kelompok` milik Makanan (misalnya `Frozen Food`), hasil query tabel menjadi kosong (0 baris).
3. **Tombol Ekspor CSV di Laporan tidak membawa filter `material_id`:** Pada `resources/views/reports/index.blade.php:8` hanya mengirim `['bulan' => $bulan, 'kategori' => $kategoriFilter]`, tidak mengirim `material_id`, dan `ReportController@exportCsv` (`app/Http/Controllers/ReportController.php:159-187`) tidak membaca `material_id`.
4. **Status View Cache & Database `.env` MySQL:** Output `php artisan about` menunjukkan `Views: CACHED` dan `Database: mysql` pada lingkungan aktif saat ini. Bila sebelumnya ada perubahan view/env setelah salin folder atau jika tabel `materials` di database MySQL lokal belum terisi/ter-seed persis seperti `materials.csv`, filter di browser pada server lokal (`php artisan serve`) dapat berperilaku berbeda dibanding hasil PHPUnit (yang berjalan di SQLite `:memory:`).

### 9.2 Query N+1
- `DashboardController@index` (`app/Http/Controllers/DashboardController.php:38-54`): memanggil `StockService::current($material)` dan `StockService::activeRopFor($material, $ropVersi)` di dalam loop 11 bahan kritis (±33–44 query per request).
- `ReportController@index` (`app/Http/Controllers/ReportController.php:56-69`) dan `ReportController@exportCsv` (`ReportController.php:230-238`): memanggil `StockService::current($material)` (dan `activeRopFor` pada `index`) di dalam loop seluruh 54 bahan aktif (±170+ query per request).
- `OpnameController@show` (`app/Http/Controllers/OpnameController.php:86-94`) dan `OpnameService::execute` (`app/Services/OpnameService.php:37-42`): memanggil `StockService::current($material)` per bahan kategori opname.
- `DailyEntryController@index` (`DailyEntryController.php:53-64`) dan `WeeklyEntryController@index` (`WeeklyEntryController.php:53-59`): memanggil `StockService::stockBeforeDate($material, $tanggal)` di dalam loop bahan.
- `CalcService::recalculate` (`app/Services/CalcService.php:41-104`): melakukan query `DailyEntry` dan `updateOrCreate` `CalcResult` di dalam loop setiap bahan kritis.

### 9.3 Policy Tidak Terpakai & Proteksi Rute
- File `app/Policies/MaterialPolicy.php`, `app/Policies/OpnamePolicy.php`, dan `app/Policies/AdjustmentRequestPolicy.php` sudah dibuat, tetapi **tidak ada controller yang memanggil `$this->authorize(...)` atau `Gate`**; seluruh otorisasi mengandalkan middleware `role:...` di `routes/web.php` dan pengecekan manual `$user->canAccessKategori(...)` / `$user->isOwner()` di controller.
- Di `routes/web.php:30-38`, rute `POST /opname/{opname}/laksanakan` dan `POST /penyesuaian` berada di grup `role:staf` (sehingga Owner juga tidak bisa melaksanakan opname/mengajukan penyesuaian; sesuai PRD 8, namun jika Policy dipakai konsisten sebaiknya tetap diotorisasi lewat `Gate`/`authorize`).

### 9.4 Bug / Celah Validasi & Logika Bisnis Lainnya
1. **Ekspor CSV Laporan (`ReportController@exportCsv`, `ReportController.php:181-243`) tidak mengekspor transaksi `WeeklyEntry`:** hanya mengekspor baris `DailyEntry` dan ringkasan stok akhir seluruh bahan.
2. **Perubahan `DailyEntry` kemarin tidak menyinkronkan `stok_awal` entri hari ini yang sudah tersimpan (`DailyEntryController@update`, `DailyEntryController.php:183-262`):** jika hari ini sudah diisi lalu entri kemarin dikoreksi (masih ≤ 1 hari), `stok_awal` entri hari ini di DB tidak diperbarui otomatis.
3. **Pengubahan sifat `is_kritis` di `MaterialController@update` (`MaterialController.php:172-174`):** hanya memanggil `CalcService::recalculate(now()->format('Y-m'))` (bulan berjalan) dan tidak membersihkan baris `CalcResult` lama bila bahan diubah dari kritis menjadi non-kritis.
4. **Validasi tanggal CSV pada `ImportService::importDailyCsv` (`ImportService.php:73-75`):** `Carbon::createFromFormat('Y-m-d', $tanggalRaw)` tidak mengecek `Carbon::getLastErrors()` / kecocokan ulang format, sehingga tanggal invalid seperti `2026-02-31` dapat otomatis bergeser menjadi `2026-03-03`.
5. **Validasi jadwal opname (`StoreOpnameRequest.php:14-20`):** belum membatasi `tanggal_jadwal` agar tidak di masa lalu atau mencegah duplikat jadwal di `(tanggal_jadwal, kategori)`.
6. **Perbandingan waktu adjustment di hari yang sama (`StockService.php:47-48`):** kondisi `created_at >= $entryCreatedAt` bisa ikut menghitung adjustment apabila sebuah adjustment dan sebuah entri harian baru dibuat pada tanggal dan detik yang persis sama.
7. **Konfigurasi produksi (`php artisan about`):** `APP_DEBUG` masih `ENABLED` (`true`) di `.env` saat ini; wajib diubah ke `false` sebelum deploy produksi.
8. **Dependensi sisa starter (`package.json:10,14`):** `@tailwindcss/vite` dan `tailwindcss` masih tercatat di `devDependencies` walau tidak diimpor di `vite.config.js` maupun `resources/css/app.css`.

---

## 10. Daftar Pertanyaan Terbuka

1. Saat melaporkan *"filter kategori bahan baku tidak berfungsi"*, akun peran apa yang sedang dipakai (**Owner** atau **Staf**), di halaman mana (`/master-bahan` atau `/laporan`), dan apakah data MySQL lokal sudah di-seed menggunakan `php artisan migrate --seed`?
2. Untuk Owner yang mengubah atau menambah akun staf (`barista1`, `chef1`, `chef2`, termasuk mengganti `pic_kategori` antar kategori), apakah cukup dikelola via seeder/database sesuai PRD bagian 8, atau perlu ditambahkan halaman CRUD User khusus Owner?
3. Pada fitur **Ekspor CSV Laporan** (`GET /laporan/ekspor-csv`), apakah rincian riwayat entri mingguan (`weekly_entries`) untuk 43 bahan non-kritis juga perlu disertakan ke dalam berkas CSV bersama `daily_entries`?
4. Jika Staf mengoreksi entri harian kemarin (`tanggal = H-1`) padahal entri hari ini (`tanggal = H`) sudah terlanjur disimpan, apakah sistem perlu mengunci entri kemarin atau otomatis menghitung ulang `stok_awal` & `pemakaian`/`stok_akhir` entri hari ini?
5. Pada `.env` saat ini yang sudah diarahkan ke `DB_CONNECTION=mysql`, apakah database MySQL di WAMP (`9.1.0`) sudah pernah dijalankan `php artisan migrate --seed` dan diuji manual di browser?

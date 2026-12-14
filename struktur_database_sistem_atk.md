## 1. Ringkasan Relasi 6 Tabel Inti

- `master_barang` (1) -> (0..1) `daftar_barang` melalui `master_barang_id` (`unique`, `restrictOnDelete`)
- `users` (1) -> (N) `permintaan` melalui `user_id` (pengaju, `restrictOnDelete`)
- `users` (1) -> (N) `permintaan` melalui `reviewed_by` (admin pemutus, `nullOnDelete`)
- `permintaan` (1) -> (N) `detail_permintaan` melalui `permintaan_id` (`cascadeOnDelete`)
- `daftar_barang` (1) -> (N) `detail_permintaan` melalui `daftar_barang_id` (`restrictOnDelete`)
- `daftar_barang` (1) -> (N) `log_barang` melalui `daftar_barang_id` (`restrictOnDelete`)
- `users` (1) -> (N) `log_barang` melalui `user_id` (`restrictOnDelete`)
- `permintaan` (0..1) -> (N) `log_barang` melalui `permintaan_id` (`nullOnDelete`, terisi untuk mutasi `keluar`)

Catatan tipe status/peran: `role`, `status`, dan `tipe` memakai `VARCHAR` di MySQL dan dikunci memakai PHP Backed Enum di layer aplikasi (`UserRole`, `StatusPermintaan`, `TipeLogBarang`) agar penambahan nilai baru tidak menuntut `ALTER TABLE`.

## 2. Detail Kolom per Tabel

### 2.1 `users`

| Kolom                      | Tipe Data (MySQL / Laravel)        | Null / Default   | Keterangan                                                    |
| :------------------------- | :--------------------------------- | :--------------- | :------------------------------------------------------------ |
| `id`                       | `BIGINT UNSIGNED` (`id()`)         | Tidak / Auto     | Primary key                                                   |
| `name`                     | `VARCHAR(100)` (`string`)          | Tidak / -        | Nama lengkap pegawai                                          |
| `username`                 | `VARCHAR(50)` (`string`, unique)   | Tidak / -        | Identitas login utama                                         |
| `email`                    | `VARCHAR(100)` (`string`, unique)  | Ya / `NULL`      | Cadangan pencocokan akun saat SSO aktif nanti                 |
| `password`                 | `VARCHAR(255)` (`string`)          | Ya / `NULL`      | Hash password lokal (wajib di validasi form selama belum SSO) |
| `role`                     | `VARCHAR(20)` (`string`)           | Tidak / `'user'` | Nilai: `admin` atau `user` (PHP Enum `UserRole`)              |
| `sso_id`                   | `VARCHAR(100)` (`string`, unique)  | Ya / `NULL`      | Disiapkan kosong untuk SSO nanti                              |
| `is_active`                | `BOOLEAN` (`boolean`)              | Tidak / `true`   | Nonaktifkan akun tanpa menghapus riwayat                      |
| `remember_token`           | `VARCHAR(100)` (`rememberToken()`) | Ya / `NULL`      | Token sesi bawaan Laravel                                     |
| `created_at`, `updated_at` | `TIMESTAMP` (`timestamps()`)       | Ya / Otomatis    | Waktu buat dan ubah                                           |

### 2.2 `master_barang`

| Kolom                      | Tipe Data (MySQL / Laravel)  | Null / Default | Keterangan                                              |
| :------------------------- | :--------------------------- | :------------- | :------------------------------------------------------ |
| `id`                       | `BIGINT UNSIGNED` (`id()`)   | Tidak / Auto   | Primary key                                             |
| `nama_barang`              | `VARCHAR(100)` (`string`)    | Tidak / -      | Nama induk barang (contoh: `Kertas`, `Pensil`, `Tinta`) |
| `jenis_barang`             | `VARCHAR(100)` (`string`)    | Tidak / -      | Varian/spesifikasi (contoh: `A4`, `A5`, `2B`, `Hitam`)  |
| `created_at`, `updated_at` | `TIMESTAMP` (`timestamps()`) | Ya / Otomatis  | Pasang `unique(['nama_barang', 'jenis_barang'])`        |

### 2.3 `daftar_barang`

| Kolom                      | Tipe Data (MySQL / Laravel)             | Null / Default | Keterangan                                              |
| :------------------------- | :-------------------------------------- | :------------- | :------------------------------------------------------ |
| `id`                       | `BIGINT UNSIGNED` (`id()`)              | Tidak / Auto   | Primary key                                             |
| `master_barang_id`         | `BIGINT UNSIGNED` (`foreignId`, unique) | Tidak / -      | FK ke `master_barang.id` (`restrictOnDelete`)           |
| `jumlah`                   | `INT UNSIGNED` (`unsignedInteger`)      | Tidak / `0`    | Saldo stok aktif (tipe `unsigned` mencegah nilai minus) |
| `created_at`, `updated_at` | `TIMESTAMP` (`timestamps()`)            | Ya / Otomatis  | Waktu registrasi stok dan pembaruan terakhir            |

### 2.4 `permintaan`

| Kolom                      | Tipe Data (MySQL / Laravel)      | Null / Default      | Keterangan                                             |
| :------------------------- | :------------------------------- | :------------------ | :----------------------------------------------------- |
| `id`                       | `BIGINT UNSIGNED` (`id()`)       | Tidak / Auto        | Primary key                                            |
| `kode_permintaan`          | `VARCHAR(30)` (`string`, unique) | Tidak / -           | Nomor pengajuan (contoh: `REQ-202612-001`)             |
| `user_id`                  | `BIGINT UNSIGNED` (`foreignId`)  | Tidak / -           | FK ke `users.id` (`restrictOnDelete`), pegawai pengaju |
| `keperluan`                | `TEXT` (`text`)                  | Ya / `NULL`         | Tujuan pemakaian ATK                                   |
| `status`                   | `VARCHAR(20)` (`string`)         | Tidak / `'pending'` | Nilai: `pending`, `approved`, `rejected`               |
| `reviewed_by`              | `BIGINT UNSIGNED` (`foreignId`)  | Ya / `NULL`         | FK ke `users.id` (`nullOnDelete`), admin pemutus       |
| `reviewed_at`              | `TIMESTAMP` (`timestamp`)        | Ya / `NULL`         | Waktu keputusan `Approve` / `Reject`                   |
| `catatan_admin`            | `TEXT` (`text`)                  | Ya / `NULL`         | Alasan penolakan atau catatan persetujuan sebagian     |
| `created_at`, `updated_at` | `TIMESTAMP` (`timestamps()`)     | Ya / Otomatis       | Waktu kirim dan pembaruan pengajuan                    |

### 2.5 `detail_permintaan`

| Kolom                      | Tipe Data (MySQL / Laravel)        | Null / Default | Keterangan                                             |
| :------------------------- | :--------------------------------- | :------------- | :----------------------------------------------------- |
| `id`                       | `BIGINT UNSIGNED` (`id()`)         | Tidak / Auto   | Primary key                                            |
| `permintaan_id`            | `BIGINT UNSIGNED` (`foreignId`)    | Tidak / -      | FK ke `permintaan.id` (`cascadeOnDelete`)              |
| `daftar_barang_id`         | `BIGINT UNSIGNED` (`foreignId`)    | Tidak / -      | FK ke `daftar_barang.id` (`restrictOnDelete`)          |
| `jumlah_diminta`           | `INT UNSIGNED` (`unsignedInteger`) | Tidak / -      | Jumlah yang diajukan user                              |
| `jumlah_disetujui`         | `INT UNSIGNED` (`unsignedInteger`) | Ya / `NULL`    | Terisi saat `Approve` (mendukung persetujuan sebagian) |
| `created_at`, `updated_at` | `TIMESTAMP` (`timestamps()`)       | Ya / Otomatis  | Waktu pencatatan rincian                               |

### 2.6 `log_barang`

| Kolom              | Tipe Data (MySQL / Laravel)        | Null / Default              | Keterangan                                                          |
| :----------------- | :--------------------------------- | :-------------------------- | :------------------------------------------------------------------ |
| `id`               | `BIGINT UNSIGNED` (`id()`)         | Tidak / Auto                | Primary key                                                         |
| `daftar_barang_id` | `BIGINT UNSIGNED` (`foreignId`)    | Tidak / -                   | FK ke `daftar_barang.id` (`restrictOnDelete`)                       |
| `user_id`          | `BIGINT UNSIGNED` (`foreignId`)    | Tidak / -                   | FK ke `users.id` (`restrictOnDelete`), aktor pemicu mutasi          |
| `permintaan_id`    | `BIGINT UNSIGNED` (`foreignId`)    | Ya / `NULL`                 | FK ke `permintaan.id` (`nullOnDelete`)                              |
| `tipe`             | `VARCHAR(10)` (`string`)           | Tidak / -                   | Nilai: `masuk` atau `keluar`                                        |
| `jumlah`           | `INT UNSIGNED` (`unsignedInteger`) | Tidak / -                   | Banyaknya barang yang masuk atau keluar                             |
| `stok_sebelum`     | `INT UNSIGNED` (`unsignedInteger`) | Tidak / -                   | Saldo `daftar_barang.jumlah` sebelum transaksi                      |
| `stok_sesudah`     | `INT UNSIGNED` (`unsignedInteger`) | Tidak / -                   | Saldo `daftar_barang.jumlah` sesudah transaksi                      |
| `pesan`            | `VARCHAR(255)` (`string`)          | Tidak / -                   | Snapshot kalimat log (contoh: `Barang Pensil 2B masuk sebanyak 10`) |
| `created_at`       | `TIMESTAMP` (`timestamp`)          | Tidak / `CURRENT_TIMESTAMP` | Append-only tanpa `updated_at`                                      |

## 3. Aturan Transaksi Inti

1. Tambah/koreksi stok di `daftar_barang` berjalan di dalam `DB::transaction()` dan langsung menulis baris baru ke `log_barang` (`masuk` untuk penambahan atau selisih positif, `keluar` untuk selisih negatif).
2. Pengiriman `permintaan` (`pending`) belum mengubah stok maupun `log_barang`.
3. Aksi `Approve` memakai `DB::transaction()` dengan `lockForUpdate()` pada baris `permintaan` (pastikan masih `pending`) dan setiap baris `daftar_barang` terkait, lalu mengurangi stok, mengisi `jumlah_disetujui`, mengubah status ke `approved`, dan mencatat mutasi `keluar` ke `log_barang`.
4. Aksi `Reject` hanya mengubah `status` ke `rejected` serta mengisi `reviewed_by`, `reviewed_at`, dan `catatan_admin`.

## 4. Langkah Clone & Cek Struktur Project Senior (Laravel + Filament)

Jalankan perintah berikut dari terminal Laragon (di dalam folder `C:\laragon\www`):

```bash
git clone <URL_REPO_SENIOR> sistem-atk-senior
cd sistem-atk-senior
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database di `.env` (buat database baru di MySQL Laragon terlebih dahulu, misalnya `sistem_atk`), lalu jalankan migrasi dan cek daftar file skemanya:

```bash
php artisan migrate
ls database/migrations
ls app/Models
ls app/Filament/Resources
```

Jika repository memakai frontend build (Vite), jalankan `npm install && npm run build` bila diperlukan. Setelah file-file di `database/migrations` dan `app/Models` terbuka, kirimkan isinya ke sini supaya kita bisa membandingkan mana tabel atau kolom yang sudah cocok dan mana yang perlu disesuaikan lewat migrasi baru (bukan mengubah migrasi lama yang sudah terpakai).

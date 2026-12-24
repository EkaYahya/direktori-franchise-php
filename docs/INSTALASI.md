# Instalasi lokal (XAMPP)

Panduan ini menyiapkan salinan situs direktori franchise di komputer Windows memakai XAMPP. Langkahnya sama untuk Laragon atau MAMP. Yang beda cuma path-nya.

[Kembali ke README](../README.md)

## 1. Prasyarat

| Kebutuhan | Versi | Cek |
|---|---|---|
| PHP | 8.1 atau lebih baru | `php -v` |
| MySQL / MariaDB | MySQL 5.7+ / MariaDB 10.4+ | `mysql -V` |
| Apache + `mod_rewrite` | bawaan XAMPP | `AllowOverride All` di `httpd.conf` |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo` | `php -m` |
| Ekstensi opsional | `gd` (resize gambar ke WebP 1600px + thumbnail 480px), `zip` (build deploy) | `php -m` |
| Git | apa saja | `git --version` |

Di XAMPP, `php` dan `mysql` ada di `C:\xampp\php\php.exe` dan `C:\xampp\mysql\bin\mysql.exe`. Tambahkan kedua folder itu ke PATH, atau panggil dengan path lengkap.

## 2. Ambil kode

```bash
cd C:/xampp/htdocs
git clone https://github.com/<user>/direktori-franchise-php.git direktori-franchise
cd direktori-franchise
```

Nama folder menentukan URL lokal. Dengan nama `direktori-franchise`, situs ada di `http://localhost/direktori-franchise/`.

## 3. Buat database

Lewat phpMyAdmin (`http://localhost/phpmyadmin`): **New**, isi nama `direktori_franchise`, collation `utf8mb4_unicode_ci`, lalu **Create**.

Atau lewat terminal:

```bash
mysql -uroot -e "CREATE DATABASE direktori_franchise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

## 4. Isi struktur dan data dasar

```bash
mysql -uroot direktori_franchise < database/schema.sql      # 20 tabel, tanpa data
mysql -uroot direktori_franchise < database/seed_base.sql   # kategori, langkah, statistik, pengaturan awal
```

Di phpMyAdmin: pilih database, buka tab **Import**, lalu impor kedua file secara berurutan.

`seed_base.sql` memakai nomor WhatsApp placeholder `+62 800-0000-0000` dan ID tracking kosong. Ganti nanti di **Admin > Pengaturan**.

## 5. Konfigurasi kredensial

```bash
cp config.local.example.php config.local.php
```

Isi `config.local.php`:

```php
<?php
return [
    'SF_DB_HOST'  => 'localhost',
    'SF_DB_USER'  => 'root',
    'SF_DB_PASS'  => '',
    'SF_DB_NAME'  => 'direktori_franchise',
    'SF_BASE_URL' => 'http://localhost/direktori-franchise',  // tanpa garis miring di akhir
];
```

Cara `config.php` membaca nilai, dari prioritas tertinggi:

1. **Environment variable** server (`SF_DB_HOST`, `SF_DB_USER`, `SF_DB_PASS`, `SF_DB_NAME`, `SF_BASE_URL`)
2. **`config.local.php`**
3. Nilai bawaan: `SF_DB_HOST=localhost`, dan `SF_BASE_URL` berisi domain produksi

`config.local.php` ada di `.gitignore` dan tidak boleh di-commit.

| Variabel | Fungsi |
|---|---|
| `SF_DB_HOST` | Host database, biasanya `localhost` |
| `SF_DB_USER` / `SF_DB_PASS` | Akun database |
| `SF_DB_NAME` | Nama database |
| `SF_BASE_URL` | URL dasar situs. Dipakai untuk link, canonical, sitemap, dan path cookie |
| `INSTALL_MODE` | Env var opsional, `true` untuk mode instalasi |

## 6. Jalankan migrasi

```bash
php migrations/migrate.php
```

Runner menjalankan semua `migrations/*.sql` yang belum pernah dijalankan, mencatatnya di tabel `schema_migrations`, dan aman dijalankan berulang kali. Kolom atau index yang sudah ada dilewati. Pada instalasi baru, migrasi 013 sampai 016 sekaligus mengisi konten contoh: 9 brand, 5 artikel, dan 48 FAQ.

Output yang diharapkan:

```
Applied: 001_expand_brands.sql
...
Applied: 017_blog_schedule.sql
Migration complete; existing rows preserved.
```

## 7. Buat akun admin

```bash
php tools/create_admin.php admin
# Password baru (minimal 12 karakter): ************
# Admin 'admin' dibuat.
```

Perintah yang sama dengan username yang sudah ada akan **mereset password**-nya. Cara ini juga dipakai kalau lupa password admin.

## 8. Buka situs

- Publik: `http://localhost/direktori-franchise/`
- Admin: `http://localhost/direktori-franchise/admin/`

## Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| Semua halaman selain beranda 404 | `mod_rewrite` mati atau `AllowOverride None` | Di `C:\xampp\apache\conf\httpd.conf`, aktifkan `LoadModule rewrite_module` dan set `AllowOverride All` untuk `htdocs`, lalu restart Apache |
| "Layanan sementara tidak tersedia" | Error PHP. Detailnya ditulis ke log, tidak ditampilkan | Buka `C:\xampp\apache\logs\error.log` atau `C:\xampp\php\logs\php_error_log` |
| `Access denied for user` | Kredensial salah atau `config.local.php` belum dibuat | Periksa langkah 5. Env var mengalahkan `config.local.php` |
| CSS hilang atau link mengarah ke domain produksi | `SF_BASE_URL` belum diisi | Isi `SF_BASE_URL` di `config.local.php` |
| Login selalu gagal walau password benar | Rate limit: 10 percobaan per 15 menit per IP | Tunggu 15 menit, atau kosongkan tabel `rate_limits` |
| Upload gambar gagal | Folder `assets/uploads/` tidak bisa ditulis, file > 5MB, atau format bukan JPG/PNG/WebP | Pastikan folder ada dan writable |
| Gambar tidak dikonversi ke WebP | Ekstensi `gd` tidak aktif | Aktifkan `extension=gd` di `php.ini`. Tanpa gd, gambar disimpan apa adanya |
| `Migration lock unavailable` | Migrasi lain sedang berjalan | Tunggu, lalu jalankan ulang |

# Deploy ke cPanel

Situs produksi berjalan di shared hosting cPanel. Kode dikirim sebagai satu file zip yang di-extract di `public_html`.

[Kembali ke README](../README.md)

## Ringkasan alur

```
lokal: edit kode -> tes di XAMPP -> php tools/build_deploy_zip.php
cPanel: File Manager -> upload zip -> Extract (timpa) -> buka /admin/ sekali
```

## 1. Persiapan sekali saja: `config.production.php`

Kredensial database server **tidak disimpan di repo**. Buat file `config.production.php` di root project lokal. File ini sudah ada di `.gitignore`.

```php
<?php
return [
    'SF_DB_HOST'  => 'localhost',
    'SF_DB_USER'  => 'cpaneluser_namadb',
    'SF_DB_PASS'  => 'password-database-server',
    'SF_DB_NAME'  => 'cpaneluser_namadb',
    'SF_BASE_URL' => 'https://domain-anda.com',
];
```

Nilainya bisa dilihat di cPanel, menu **MySQL Databases**. Saat build, file ini dimasukkan ke zip **sebagai `config.local.php`**, jadi server langsung punya kredensial yang benar.

Kalau hosting mendukung environment variable (misalnya lewat **Setup PHP App** atau `SetEnv` di `.htaccess`), variabel `SF_DB_*` di server mengalahkan isi `config.local.php`.

## 2. Build zip

```bash
php tools/build_deploy_zip.php
# 1253 file, 47.8 MB: ../seputarfranchise_deploy/seputarfranchise_deploy_2026-12-25.zip
```

Nama file lain bisa diberikan sebagai argumen: `php tools/build_deploy_zip.php D:/backup/sf.zip`.

**Yang ikut zip:** semua kode, `assets/` (termasuk `assets/uploads/` lokal), `migrations/`, `storage/.htaccess`, dan `config.production.php` yang disimpan sebagai `config.local.php`.

**Yang tidak ikut:** `config.local.php` lokal, semua folder berawalan titik di root (`.git`, `.vscode`, dan sejenisnya), `docs/`, `database/`, `sabar/`, `tests/`, isi `storage/`, `*.md`, `*.log`, `*.zip`, `error_log`.

> Catatan: `assets/uploads/` lokal ikut terkirim. Gambar yang di-upload langsung di server tidak terhapus (Extract hanya menimpa file bernama sama), tapi gambar lokal dengan nama sama akan menimpa versi server.

## 3. Upload dan extract

1. Login cPanel, buka **File Manager**, lalu masuk ke `public_html`.
2. **Disarankan:** sebelum menimpa, pilih semua file, klik **Compress**, dan simpan sebagai `backup-YYYY-MM-DD.zip`.
3. Klik **Upload**, lalu pilih zip hasil build.
4. Klik kanan zip, pilih **Extract**, tujuan `/public_html`, lalu konfirmasi timpa file.
5. Hapus zip deploy dari `public_html`. `.htaccess` memang memblokir akses ke `*.zip`, tapi file itu tetap tidak perlu ada di server.

## 4. Migrasi database

Ada dua cara:

**A. Tanpa Terminal (paling mudah).** Kolom jadwal artikel (`published_at`) dibuat otomatis begitu ada halaman yang membaca artikel. Cukup buka `/admin/blogs.php` sekali setelah upload.

**B. Dengan Terminal cPanel** (menu **Terminal** atau SSH). Cara ini menjalankan semua migrasi yang tertunda:

```bash
cd ~/public_html
php migrations/migrate.php
```

Gunakan cara B setiap kali ada file baru di `migrations/`.

## 5. Cek setelah deploy

- [ ] Beranda terbuka tanpa error
- [ ] `/artikel/` tampil, dan artikel terjadwal tidak muncul
- [ ] `/sitemap.xml` valid
- [ ] Login `/admin/` berhasil
- [ ] Tambah artikel dengan jadwal besok, lalu pastikan status **Terjadwal** muncul di daftar
- [ ] Form `/minta-info/` bisa dikirim, dan lead masuk ke **Leads CRM**

## 6. Cron opsional

Penjadwalan artikel **tidak butuh cron**. Satu-satunya cron yang berguna adalah pembersihan data atribusi kedaluwarsa dan rate limit. Di cPanel, buka **Cron Jobs** dan tambahkan (sekali sehari):

```
0 3 * * * /usr/local/bin/php /home/<user>/public_html/tools/maintenance.php >/dev/null 2>&1
```

Path PHP bisa berbeda per hosting. Cek dengan `which php` di Terminal.

## 7. Rollback

Kalau setelah deploy ada masalah:

1. Di File Manager, extract `backup-YYYY-MM-DD.zip` dari langkah 3.2 ke `public_html` dan timpa file.
2. Migrasi database bersifat menambah saja (kolom, index, dan baris baru), jadi kode lama tetap jalan dengan database yang sudah dimigrasi.

## 8. Error di server

`display_errors` dimatikan. Pesan error ditulis ke file `error_log` di folder yang sama, atau lewat menu **Errors** di cPanel. Pengunjung hanya melihat halaman "Layanan sementara tidak tersedia".

# Direktori Franchise PHP

Website direktori franchise Indonesia lengkap dengan CMS dan CRM lead, dibangun dengan PHP native dan MySQL/MariaDB. Pengunjung bisa membandingkan modal, biaya, dan model kemitraan brand franchise, membaca artikel panduan, lalu mengirim permintaan info atau chat WhatsApp. Pengelola mengatur semua konten dan lead dari panel admin, termasuk menjadwalkan artikel agar tayang otomatis.

![Beranda](docs/screenshots/01-beranda.jpeg)

## Daftar isi

- [Fitur](#fitur)
- [Tangkapan layar](#tangkapan-layar)
- [Teknologi](#teknologi)
- [Mulai cepat (lokal)](#mulai-cepat-lokal)
- [Deploy ke cPanel](#deploy-ke-cpanel)
- [Penjadwalan artikel](#penjadwalan-artikel)
- [Struktur folder](#struktur-folder)
- [Dokumentasi lengkap](#dokumentasi-lengkap)

## Fitur

### Halaman publik

| Fitur | URL | Keterangan |
|---|---|---|
| Beranda + pencarian | `/` | Cari nama brand, filter kategori dan kisaran modal, urutkan hasil |
| Detail brand | `/franchise/{slug}/` | Modal, franchise fee, royalti, estimasi BEP, galeri foto, FAQ, sumber data |
| Kategori | `/kategori/{slug}/` | Daftar brand per kategori, intro, dan FAQ kategori |
| Panduan modal | `/modal/{kisaran}/` | `dibawah-50-juta`, `50-100-juta`, `100-300-juta`, `diatas-300-juta` |
| Perbandingan | `/bandingkan/{a}-vs-{b}/` | Dua brand berdampingan, dengan analisis |
| Artikel | `/artikel/` dan `/artikel/{slug}/` | Blog panduan franchise, bisa **dijadwalkan tayang** |
| Form lead | `/minta-info/` | Form permintaan info, otomatis diberi skor lead |
| WhatsApp | `/whatsapp/?brand={id}` | Redirect ke wa.me dengan kode referensi yang dicatat |
| Halaman info | `/{slug}/` | Tentang kami, kebijakan privasi, syarat, disclaimer |
| SEO | `/sitemap.xml`, `robots.txt` | Sitemap dinamis, schema.org, canonical, Open Graph |

### Panel admin (`/admin/`)

- Dashboard ringkasan: lead, brand, kategori, artikel
- **Leads CRM**: status pipeline (New sampai Won/Lost), temperatur hot/warm/cold, skor, nilai deal, filter UTM, ekspor CSV
- CRUD brand (dengan galeri foto, bagian konten, FAQ), kategori, artikel, perbandingan, halaman info
- **Jadwal tayang artikel**: stok artikel sekarang, artikel tayang otomatis di tanggal yang dipilih
- Testimoni, langkah "cara bergabung", statistik, hero beranda
- Redirect 301/302/410 untuk URL lama, dengan impor dan ekspor CSV
- Pengaturan: identitas situs, nomor WhatsApp, Google Tag Manager, Google Ads, ambang skor lead, ganti password

### Keamanan bawaan

Token CSRF di semua form, rate limit login, form lead, dan klik WhatsApp, sanitasi HTML, prepared statement PDO, header keamanan, folder sensitif diblokir lewat `.htaccess`, dan kredensial disimpan di luar repo. Rinciannya ada di [docs/KEAMANAN.md](docs/KEAMANAN.md).

## Tangkapan layar

### Publik

| Detail brand | Kategori |
|---|---|
| ![Detail brand](docs/screenshots/02-detail-brand.jpeg) | ![Kategori](docs/screenshots/03-kategori.jpeg) |

| Panduan modal | Daftar artikel |
|---|---|
| ![Modal](docs/screenshots/04-modal.jpeg) | ![Daftar artikel](docs/screenshots/05-daftar-artikel.jpeg) |

| Detail artikel | Form minta info |
|---|---|
| ![Detail artikel](docs/screenshots/06-detail-artikel.jpeg) | ![Minta info](docs/screenshots/07-minta-info.jpeg) |

<img src="docs/screenshots/08-beranda-mobile.jpeg" width="280" alt="Beranda versi mobile">

### Admin

| Login | Dashboard |
|---|---|
| ![Login admin](docs/screenshots/10-admin-login.jpeg) | ![Dashboard](docs/screenshots/11-admin-dashboard.jpeg) |

| Daftar artikel, status Terjadwal | Form artikel, field Jadwal tayang |
|---|---|
| ![Daftar artikel admin](docs/screenshots/12-admin-daftar-artikel.jpeg) | ![Jadwal artikel](docs/screenshots/13-admin-jadwal-artikel.jpeg) |

| Kelola brand | Edit brand |
|---|---|
| ![Brand](docs/screenshots/14-admin-brand.jpeg) | ![Edit brand](docs/screenshots/15-admin-edit-brand.jpeg) |

![Pengaturan](docs/screenshots/16-admin-pengaturan.jpeg)

Halaman Leads CRM sengaja tidak difoto karena berisi data pribadi calon mitra.

## Teknologi

- PHP 8.1 ke atas (diuji di 8.2), ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, dan `zip` (hanya untuk build)
- MySQL 5.7+ / MariaDB 10.4+
- Apache dengan `mod_rewrite` (cPanel, XAMPP)
- Tanpa framework dan tanpa Composer. CSS dan JS ditulis langsung di `assets/`

## Mulai cepat (lokal)

```bash
# 1. Taruh project di htdocs XAMPP
git clone https://github.com/<user>/direktori-franchise-php.git C:/xampp/htdocs/direktori-franchise
cd C:/xampp/htdocs/direktori-franchise

# 2. Buat database kosong
mysql -uroot -e "CREATE DATABASE direktori_franchise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 3. Isi struktur dan data dasar
mysql -uroot direktori_franchise < database/schema.sql
mysql -uroot direktori_franchise < database/seed_base.sql

# 4. Isi kredensial DB dan SF_BASE_URL
cp config.local.example.php config.local.php

# 5. Jalankan migrasi (sekaligus mengisi konten contoh: brand, artikel, FAQ)
php migrations/migrate.php

# 6. Buat akun admin
php tools/create_admin.php admin
```

Buka `http://localhost/direktori-franchise/`. Admin ada di `/admin/`.

Langkah detail dan pemecahan masalah ada di [docs/INSTALASI.md](docs/INSTALASI.md).

## Deploy ke cPanel

```bash
php tools/build_deploy_zip.php
# hasilnya: ../seputarfranchise_deploy/seputarfranchise_deploy_YYYY-MM-DD.zip
```

Upload zip ke `public_html` lewat File Manager, lalu Extract. Zip sudah membawa `config.local.php` berisi kredensial server, yang diambil dari `config.production.php` (file itu tidak di-commit). Panduan lengkap ada di [docs/DEPLOY-CPANEL.md](docs/DEPLOY-CPANEL.md).

## Penjadwalan artikel

Isi field **Jadwal tayang (WIB)** saat menambah artikel. Artikel yang jadwalnya di masa depan:

- tidak muncul di beranda, `/artikel/`, artikel terkait, maupun `sitemap.xml`
- membalas 404 bila URL-nya dibuka langsung
- tampil di admin dengan status **Terjadwal**

Begitu waktunya lewat, artikel langsung tayang. **Tidak perlu cron job**, karena setiap halaman memfilter berdasarkan waktu saat itu. Cara kerja dan tips stok konten ada di [docs/PANDUAN-ADMIN.md](docs/PANDUAN-ADMIN.md#jadwal-tayang-artikel).

## Struktur folder

```
.
├── admin/                 Panel admin (satu file per menu)
│   └── includes/          auth.php (login, sesi), header.php (layout admin)
├── assets/
│   ├── css/ js/ img/      Gaya, skrip tracking dan UI, ikon
│   ├── *-website-kit/     Logo, OG image, favicon
│   └── uploads/           Gambar upload dari admin (tidak di-commit)
├── database/              schema.sql + seed_base.sql untuk instalasi baru (tidak ikut zip)
├── docs/                  Dokumentasi + screenshots (tidak ikut zip)
├── includes/
│   ├── db.php             Koneksi PDO
│   ├── functions.php      Query umum + logika jadwal artikel
│   ├── platform.php       Helper URL, atribusi, upload, budget, skor lead
│   ├── public_view.php    Template header, footer, kartu, SEO
│   ├── content_admin.php  CRUD generik: brand, kategori, artikel, halaman, perbandingan
│   ├── security.php       Sesi, CSRF, rate limit, sanitasi HTML
│   └── redirects.php      Validasi dan penyimpanan redirect
├── migrations/            001-017 *.sql + migrate.php (runner CLI)
├── storage/               Data runtime (dikunci .htaccess)
├── tools/                 build_deploy_zip.php, create_admin.php, maintenance.php
├── index.php              Beranda
├── router.php             Front controller untuk semua URL rapi
├── blog.php               Daftar + detail artikel
├── lead.php               Form minta info
├── whatsapp.php           Redirect WhatsApp yang dicatat
├── sitemap.php            sitemap.xml
├── config.php             Konfigurasi (tanpa rahasia)
└── config.local.example.php   Template kredensial
```

## Dokumentasi lengkap

| Dokumen | Isi |
|---|---|
| [docs/INSTALASI.md](docs/INSTALASI.md) | Setup lokal XAMPP langkah demi langkah, konfigurasi, troubleshooting |
| [docs/DEPLOY-CPANEL.md](docs/DEPLOY-CPANEL.md) | Build zip, upload, migrasi, cron opsional, rollback |
| [docs/PANDUAN-ADMIN.md](docs/PANDUAN-ADMIN.md) | Cara memakai setiap menu admin, termasuk jadwal tayang artikel |
| [docs/ARSITEKTUR.md](docs/ARSITEKTUR.md) | Alur request, routing, database, lead scoring, atribusi, SEO |
| [docs/KEAMANAN.md](docs/KEAMANAN.md) | Penanganan kredensial, proteksi bawaan, checklist produksi |

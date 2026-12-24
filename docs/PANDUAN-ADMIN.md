# Panduan admin

Panduan memakai panel admin, menu demi menu. Panel ada di `https://domain-anda.com/admin/`.

[Kembali ke README](../README.md)

## Daftar isi

- [Login](#login)
- [Dashboard](#dashboard)
- [Leads CRM](#leads-crm)
- [Brand franchise](#brand-franchise)
- [Kategori](#kategori)
- [Blog dan artikel](#blog-dan-artikel)
- [Jadwal tayang artikel](#jadwal-tayang-artikel)
- [Perbandingan](#perbandingan)
- [Halaman informasi](#halaman-informasi)
- [Testimoni, Cara bergabung, Statistik, Hero](#testimoni-cara-bergabung-statistik-hero)
- [Redirect lama](#redirect-lama)
- [Pengaturan](#pengaturan)
- [Format konten HTML](#format-konten-html)

## Login

![Login](screenshots/10-admin-login.jpeg)

Masuk dengan username dan password admin. Setelah 10 percobaan gagal dalam 15 menit, login dari IP yang sama dikunci sementara. Lupa password? Jalankan `php tools/create_admin.php <username>` di Terminal cPanel.

## Dashboard

![Dashboard](screenshots/11-admin-dashboard.jpeg)

Kartu ringkasan (jumlah lead, total brand, brand aktif, kategori aktif, total artikel), tombol aksi cepat, dan 8 brand terbaru.

## Leads CRM

Semua permintaan dari form `/minta-info/` masuk ke sini.

- **Skor otomatis (0-100)** saat lead masuk:

  | Kriteria | Poin |
  |---|---|
  | Kisaran modal sudah dipilih | 25 |
  | Waktu mulai: < 1 bulan / 1-3 bulan / 3-6 bulan / 6-12 bulan | 40 / 30 / 15 / 5 |
  | Memilih brand tertentu | 20 |
  | Mengisi kota | 10 |
  | Mengisi email | 5 |

- **Temperatur:** `hot` bila skor ≥ ambang hot (bawaan 70), `warm` bila skor ≥ ambang warm (bawaan 40), sisanya `cold`. Ambang bisa diubah di Pengaturan.
- **Status pipeline:** New, Contacted, Qualified, Not Qualified, Follow Up, Won, Lost. Status **Won** wajib diisi nilai deal.
- **Filter:** brand, campaign/source UTM, temperatur, status, dan rentang tanggal.
- **Ekspor CSV:** semua lead, hanya yang qualified, atau hanya yang won. Cocok untuk impor konversi offline ke Google Ads.
- Setiap lead menyimpan atribusi first-touch dan conversion-touch (UTM, gclid), landing page, dan referrer.

## Brand franchise

![Daftar brand](screenshots/14-admin-brand.jpeg)
![Edit brand](screenshots/15-admin-edit-brand.jpeg)

| Field | Keterangan |
|---|---|
| Nama, Slug | Slug dibuat dari nama dan **tidak berubah** walau nama diganti. Kalau slug diganti manual, redirect 301 dari URL lama dibuat otomatis |
| Kategori, Tagline, Deskripsi, Tentang brand | Konten utama halaman brand |
| Gambar | Logo/foto utama. JPG/PNG/WebP, maksimal 5MB, otomatis dikonversi ke WebP 1600px + thumbnail 480px |
| Modal min/maks, Franchise fee min/maks | Angka rupiah tanpa titik. Minimum tidak boleh melebihi maksimum |
| Royalty, Estimasi BEP min/maks (bulan) | Ditampilkan di kartu dan detail |
| Tahun berdiri, Jumlah outlet, Luas minimum | Data pendukung |
| Model bisnis, Status legalitas, URL sumber resmi, Terakhir diverifikasi | Sumber data yang ditampilkan ke pengunjung. Tanggal verifikasi tidak boleh di masa depan |
| Featured, Aktif, Urutan | Featured tampil lebih dulu. Nonaktif berarti tersembunyi dari publik |
| SEO Title, Meta Description, Izinkan indexing | `{tahun}` di SEO Title otomatis diganti tahun berjalan |
| Bagian konten | Paket, fasilitas, syarat, lokasi, kelebihan, risiko, target, cara daftar, sumber |
| Galeri foto | Maksimal 12 foto per brand. Centang **Hapus** untuk membuang foto |

Link **Kelola FAQ brand ini** di form edit membuka FAQ khusus brand tersebut.

## Kategori

Nama, slug, ikon, intro (HTML), FAQ/konteks tambahan, aktif, urutan, dan SEO. Kategori nonaktif disembunyikan dari filter beranda.

## Blog dan artikel

![Daftar artikel](screenshots/12-admin-daftar-artikel.jpeg)

| Field | Keterangan |
|---|---|
| Judul, Slug, Penulis | Penulis "Admin" ditampilkan sebagai tim redaksi situs |
| Ringkasan | Muncul di kartu artikel dan sebagai cadangan meta description |
| Konten (HTML dasar) | Lihat [format konten HTML](#format-konten-html) |
| Gambar | Cover artikel sekaligus OG image saat dibagikan |
| Brand terkait, Kategori terkait | Menampilkan kartu brand di bawah artikel. Artikel juga muncul di halaman brand atau kategori tersebut |
| **Jadwal tayang (WIB)** | Lihat bagian berikut |
| Aktif | Matikan untuk menyembunyikan artikel tanpa menghapusnya |
| SEO Title, Meta Description, Izinkan indexing | Sama seperti brand |

## Jadwal tayang artikel

![Field jadwal tayang](screenshots/13-admin-jadwal-artikel.jpeg)

Fitur ini dipakai untuk menulis banyak artikel sekaligus, lalu membiarkannya tayang satu per satu secara otomatis.

### Cara pakai

1. **Blog dan artikel**, lalu **Tambah**.
2. Isi judul, penulis, konten, dan field lain seperti biasa.
3. Di **Jadwal tayang (WIB)**, pilih tanggal dan jam tayang, misalnya `05/01/2027 08:00`.
4. Pastikan **Aktif** dicentang, lalu klik **Simpan**.
5. Di daftar artikel, statusnya tampil **Terjadwal** beserta tanggal dan jam tayangnya.

### Aturan

| Isi field Jadwal tayang | Hasil |
|---|---|
| Kosong | Tayang **sekarang**. Waktu simpan dipakai sebagai tanggal terbit |
| Tanggal di masa depan | **Terjadwal**: tersembunyi sampai waktu itu |
| Tanggal di masa lalu | Langsung tayang, dengan tanggal terbit sesuai yang diisi (berguna untuk artikel lama yang dipindahkan) |
| Aktif tidak dicentang | Tidak pernah tayang, apa pun jadwalnya |

Selama terjadwal, artikel **tidak muncul** di beranda, `/artikel/`, daftar artikel terkait, halaman brand/kategori, maupun `sitemap.xml`. URL-nya membalas 404. Tombol **Lihat** di admin juga menghasilkan 404 sampai jadwal lewat.

Begitu jam tayang lewat, artikel muncul di semua tempat tadi pada kunjungan berikutnya. Tanggal yang ditampilkan ke pengunjung dan ke Google (`datePublished`) adalah tanggal jadwal, bukan tanggal artikel ditulis. Label "Diperbarui" hanya muncul kalau artikel diedit **setelah** tayang.

### Mengubah atau membatalkan jadwal

- **Ganti jadwal:** Edit artikel, ubah tanggal, lalu Simpan.
- **Tayangkan sekarang:** kosongkan field jadwal, lalu Simpan.
- **Tunda tanpa batas:** hilangkan centang **Aktif**.

### Tips stok konten

- Tulis 10-30 artikel dalam satu sesi, lalu beri jadwal berurutan, misalnya setiap hari jam 08:00 WIB atau Senin-Rabu-Jumat.
- Jam di field memakai **WIB** (zona `Asia/Jakarta` di `config.php`), terlepas dari zona waktu server hosting.
- Isi **Brand terkait** dan **Kategori terkait** supaya artikel otomatis muncul di halaman brand dan kategori saat tayang.

### Cara kerjanya (teknis)

Tidak ada cron. Kolom `blogs.published_at` dibandingkan dengan jam PHP saat halaman dibuka (`blogLiveWhere()` di `includes/functions.php`). Penjelasan lengkap ada di [ARSITEKTUR.md](ARSITEKTUR.md#penjadwalan-artikel).

## Perbandingan

Pilih Brand A dan Brand B (harus berbeda). Slug dibentuk otomatis menjadi `brand-a-vs-brand-b`. Halaman perbandingan hanya boleh di-index bila **Intro** dan **Analisis** sudah diisi, dan hanya masuk sitemap bila kedua brand aktif.

## Halaman informasi

Halaman statis di `/{slug}/`, misalnya tentang kami, kebijakan privasi, syarat dan ketentuan, dan disclaimer. Slug yang dipakai sistem (`admin`, `artikel`, `franchise`, `kategori`, `modal`, `minta-info`, `whatsapp`, `bandingkan`, dan lain-lain) ditolak.

## Testimoni, Cara bergabung, Statistik, Hero

Bagian konten di beranda: testimoni mitra, langkah bergabung, angka statistik, dan teks hero (judul, subjudul, tombol).

## Redirect lama

Peta URL lama ke URL baru. Kode yang didukung: 301 (permanen), 302 (sementara), dan 410 (sudah dihapus). Sistem menolak redirect yang membentuk loop atau rantai, serta path sistem seperti `/admin`. Bisa impor dan ekspor CSV. URL yang sedang di-redirect otomatis dikeluarkan dari sitemap.

## Pengaturan

![Pengaturan](screenshots/16-admin-pengaturan.jpeg)

| Bagian | Isi |
|---|---|
| Tracking dan Lead Scoring | GTM Container ID (`GTM-XXXX`), Google Ads ID (`AW-XXXX`), label konversi lead, ambang hot/warm |
| Identitas Website | Nama, tagline, deskripsi, nomor WhatsApp utama, logo |
| Keamanan | Ganti password admin (minimal 12 karakter) |

Tag Google dimuat dengan consent default **denied**. Tag baru aktif setelah pengunjung menyetujui cookie.

## Format konten HTML

Field "HTML dasar" (konten artikel, tentang brand, intro kategori) disanitasi oleh `safeHtml()`. Gunakan tag sederhana:

```html
<h2>Subjudul</h2>
<p>Paragraf dengan <strong>tebal</strong>, <em>miring</em>, dan <a href="/franchise/kopi-kenangan/">link internal</a>.</p>
<ul><li>Poin satu</li><li>Poin dua</li></ul>
```

Link internal yang diawali `/` otomatis disesuaikan dengan `SF_BASE_URL`, jadi tetap benar di lokal maupun produksi. Script, iframe, dan atribut event (`onclick` dan sejenisnya) dibuang.

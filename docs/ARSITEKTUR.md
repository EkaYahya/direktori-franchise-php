# Arsitektur

Gambaran teknis untuk developer yang mau mengubah atau menambah fitur.

[Kembali ke README](../README.md)

## Prinsip

- **PHP native, tanpa framework dan tanpa dependency.** Bisa jalan di shared hosting termurah.
- **Satu front controller** (`router.php`) untuk semua URL rapi. File PHP lain di root hanya dipanggil dari router atau untuk tugas khusus.
- **Database sebagai sumber kebenaran.** Semua konten bisa diedit dari admin, tidak ada konten yang di-hardcode.
- **Migrasi bersifat menambah saja.** Kode lama tetap jalan di database yang sudah dimigrasi.

## Alur request

```
Browser
  │
  ▼
.htaccess ──► www/http dialihkan ke https://domain-produksi
  │           folder sensitif (includes, storage, migrations, tools) → 403
  │           file *.sql, *.md, *.log, *.zip, dotfile → 403
  │           /sitemap.xml → sitemap.php
  ▼
file fisik ada? ── ya ──► dilayani langsung (index.php, assets, admin/*.php)
  │ tidak
  ▼
router.php
  ├─ publicBootstrap(): captureAttribution() + cek tabel redirects (301/302/410)
  ├─ /minta-info/            → lead.php
  ├─ /whatsapp/              → whatsapp.php
  ├─ /artikel/               → blog.php (daftar)
  ├─ /franchise/{slug}/      → detail brand
  ├─ /kategori/{slug}/       → daftar brand per kategori
  ├─ /modal/{kisaran}/       → panduan modal (budgets())
  ├─ /artikel/{slug}/        → blog.php (detail)
  ├─ /bandingkan/{a-vs-b}/   → perbandingan
  ├─ /{slug}/                → tabel pages
  └─ lainnya                 → failPage(404)
```

## Lapisan include

```
config.php           konstanta, kredensial (env > config.local.php), zona waktu, handler error
  └─ includes/db.php        getDB(): PDO singleton, ERRMODE_EXCEPTION, prepared statement asli
  └─ includes/security.php  sfSession, csrfToken/verifyCsrf, input(), rateLimit(), safeHtml(), csvCell()
       └─ includes/functions.php   getSetting, getBrands/getBlogs/..., uploadImage, logika jadwal artikel
            └─ includes/platform.php     dbRows/dbRow, url(), atribusi, seoHead, trackingHead, budgets, scoreLead
                 └─ includes/public_view.php  pageHead/pageFoot, kartu brand/artikel, breadcrumbs, cta
includes/content_admin.php   CRUD generik dengan definisi field per tipe (contentFields)
includes/redirects.php       validRedirectPath, validateRedirectGraph, saveRedirect
admin/includes/auth.php      sesi admin, requireLogin, adminLogin (password_verify + rate limit)
```

### CRUD generik (`content_admin.php`)

Lima menu admin (brand, kategori, artikel, halaman, perbandingan) memakai satu fungsi `contentAdmin($type)`. Field didefinisikan sebagai array di `contentFields()`:

```php
'nama_kolom' => [label, jenis, panjangMaks, wajib]
```

Jenis yang didukung: `text`, `textarea`, `html`, `slug`, `url`, `number`, `decimal`, `checkbox`, `image`, `brand`, `category`, `datetime` (tidak boleh di masa depan), dan `schedule` (boleh di masa depan, kosong berarti sekarang).

Menambah kolom baru biasanya cukup dengan: (1) migrasi `ALTER TABLE ... ADD COLUMN`, (2) satu baris di `contentFields()`.

## Database

20 tabel (struktur lengkap di [`database/schema.sql`](../database/schema.sql)):

| Tabel | Isi |
|---|---|
| `brands` | Profil brand: modal, fee, BEP, legalitas, sumber, SEO, featured/aktif |
| `brand_sections` | Bagian konten brand (paket, syarat, risiko, dan lain-lain), unik per `(brand_id, section_key)` |
| `brand_images` | Galeri foto brand (maksimal 12) |
| `brand_faqs` | FAQ per brand |
| `categories` | Kategori + intro + konteks FAQ |
| `blogs` | Artikel, termasuk `published_at` untuk penjadwalan |
| `comparisons` | Pasangan brand A vs B + intro + analisis |
| `pages` | Halaman statis |
| `leads` | Lead dari form: kontak, rencana, skor, status, atribusi first/conversion, consent |
| `interactions` | Klik WhatsApp dengan kode referensi `SF-WA-...` |
| `visitor_attributions` | Atribusi UTM/gclid per pengunjung (cookie `sf_visitor`, 30 hari) |
| `redirects` | URL lama ke baru (301/302/410) |
| `rate_limits` | Penghitung rate limit per scope + IP |
| `settings` | Pasangan key-value pengaturan situs |
| `testimonials`, `steps`, `stats` | Konten beranda |
| `admins` | Akun admin (password bcrypt) |
| `schema_migrations` | Catatan migrasi yang sudah dijalankan |
| `news_articles` | Tabel lama, tidak dipakai kode saat ini |

### Migrasi

`migrations/migrate.php` (khusus CLI):

1. Mengambil lock MySQL `sf_migrations` supaya tidak ada dua migrasi berjalan bersamaan.
2. Menjalankan setiap `NNN_nama.sql` secara berurutan bila belum tercatat di `schema_migrations`.
3. Melewati `ADD COLUMN` / `ADD INDEX` yang sudah ada dan `MODIFY COLUMN` yang kapasitasnya sudah cukup, jadi aman diulang.
4. Mengisi slug brand yang kosong dan menambah halaman serta pengaturan default dengan `INSERT IGNORE`.

Aturan menulis migrasi baru: beri nomor berikutnya (`018_...sql`), satu statement per baris diakhiri `;`, jangan memakai `;` di dalam string, dan buat statement yang aman diulang.

## Penjadwalan artikel

Kode ada di `includes/functions.php`:

| Fungsi | Peran |
|---|---|
| `blogScheduleReady()` | Memastikan kolom `blogs.published_at` ada. Bila belum ada (server belum migrasi), kolom dibuat, diisi `created_at`, lalu diberi index. Hasilnya di-cache per request |
| `blogLiveWhere($alias)` | Kondisi SQL `is_active=1 AND (published_at IS NULL OR published_at <= 'sekarang')` |
| `blogOrderBy($alias)` | Urutan `COALESCE(published_at, created_at) DESC, id DESC` |
| `blogIsLive($row)` | Versi PHP untuk satu baris (dipakai halaman detail) |
| `blogPublishedAt($row)` | Tanggal terbit untuk tampilan dan `datePublished` |

Setiap query artikel publik (beranda, `/artikel/`, artikel terkait, halaman brand/kategori, sitemap) memakai `blogLiveWhere()`. Ada dua keputusan desain penting:

- **"Sekarang" diambil dari jam PHP** (`date()` dengan zona `Asia/Jakarta`), bukan `NOW()` MySQL. Zona waktu MySQL di shared hosting sering tidak bisa diatur dan berbeda dari WIB.
- **Tanpa cron:** artikel "terbit" karena filter waktunya terlewati, bukan karena ada proses yang mengubah status. Tidak ada yang bisa lupa dijalankan.

## Lead dan atribusi

1. **Kunjungan pertama** dengan UTM/gclid atau referrer eksternal: baris baru di `visitor_attributions` + cookie `sf_visitor` (httponly, 30 hari). Kunjungan langsung tanpa parameter tidak membuat cookie.
2. **Sesi baru** (ada parameter kampanye, atau jeda lebih dari 30 menit): `session_payload` diperbarui. `payload` tetap menyimpan first-touch.
3. **Kirim form** (`lead.php`): CSRF, token form sekali pakai (minimal 2 detik, maksimal 2 jam), honeypot `website`, dan rate limit 5 per 15 menit. Nomor HP dinormalisasi ke `62...`, lalu `scoreLead()` menghitung skor dan temperatur. Lead disimpan dengan `first_*` dan `conversion_*`.
4. **Sisi browser** (`assets/js/tracking.js`): mengirim event `generate_lead` dan `whatsapp_click` ke `dataLayer`, serta konversi Google Ads bila labelnya diisi.
5. **Klik WhatsApp** (`whatsapp.php`): mencatat `interactions` dengan kode `SF-WA-...`. Kode yang sama ikut di pesan WA, jadi chat bisa dicocokkan dengan sumber trafiknya.

## SEO

- `seoHead()`: title, description, canonical, robots (`noindex` untuk URL hasil filter/pencarian), Open Graph, dan Twitter Card.
- `seoText()`: token `{tahun}` di judul SEO diganti tahun berjalan saat render.
- schema.org: `Article` (dengan `datePublished`/`dateModified`), `BreadcrumbList`, dan `Organization` sebagai publisher.
- `sitemap.php`: brand, kategori, artikel yang sudah tayang, halaman, panduan modal (bila ada minimal 3 brand), dan perbandingan lengkap. URL yang sedang di-redirect dikecualikan.
- Slug permanen: mengganti slug otomatis membuat redirect 301 dari URL lama.

## Upload gambar

`uploadImage()`: maksimal 5MB, MIME dicek dengan `finfo` (JPG/PNG/WebP), maksimal 25 megapiksel, dan nama file acak 32 karakter hex. Bila `gd` tersedia, gambar dikonversi ke WebP (maksimal 1600px) + thumbnail `-thumb` 480px untuk `srcset`. File tersimpan di `assets/uploads/{blogs|brands|gallery}/`.

# Keamanan

[Kembali ke README](../README.md)

## Kredensial

Repo ini **public**, jadi tidak ada kredensial yang boleh masuk ke git.

| File | Di git? | Isi |
|---|---|---|
| `config.php` | Ya | Konfigurasi tanpa rahasia. Membaca `SF_DB_*` dari env atau `config.local.php` |
| `config.local.example.php` | Ya | Template kosong |
| `config.local.php` | **Tidak** | Kredensial lokal (atau server, setelah deploy) |
| `config.production.php` | **Tidak** | Kredensial server, dimasukkan ke zip deploy sebagai `config.local.php` |
| `sabar/` | **Tidak** | Salinan cadangan lama yang berisi kredensial |

Ketiganya dicantumkan di `.gitignore`. Sebelum commit, cek dengan:

```bash
git status --ignored | grep config     # config.local.php dan config.production.php harus berstatus ignored
git grep -n "SF_DB_PASS' => '[^']"     # tidak boleh ada hasil
```

**Kalau password database pernah ter-commit atau dibagikan,** ganti password-nya di cPanel (**MySQL Databases**, lalu **Change Password**), perbarui `config.production.php`, dan deploy ulang. Menghapus file dari git tidak menghapusnya dari riwayat commit.

## Proteksi bawaan

| Ancaman | Proteksi | Lokasi |
|---|---|---|
| CSRF | Token per sesi di semua form POST, dicek dengan `hash_equals` | `security.php` (`csrfField`, `verifyCsrf`) |
| SQL injection | PDO prepared statement asli (`EMULATE_PREPARES=false`). Nama tabel hanya dari whitelist | `db.php`, semua query |
| XSS | `e()` untuk output. HTML dari admin disanitasi oleh `safeHtml()` | `security.php` |
| Brute force login | 10 percobaan per 15 menit per IP | `auth.php` (`rateLimit('login')`) |
| Spam form lead | Token sekali pakai, waktu minimal 2 detik, honeypot, 5 kiriman per 15 menit | `lead.php` |
| Penyalahgunaan redirect WA | 30 klik per 15 menit | `whatsapp.php` |
| Session fixation | `session_regenerate_id` saat login, `use_strict_mode`, cookie httponly + SameSite=Lax + Secure (di HTTPS) | `security.php`, `auth.php` |
| Upload berbahaya | Cek MIME dengan `finfo`, whitelist ekstensi, batas ukuran dan piksel, nama file acak, re-encode lewat GD | `functions.php` (`uploadImage`) |
| CSV injection | Sel yang diawali `= + - @` di-escape saat ekspor | `security.php` (`csvCell`) |
| Akses file internal | `.htaccess`: 403 untuk `includes/`, `storage/`, `migrations/`, `tools/`, `config*.php`, `*.sql`, `*.md`, `*.log`, `*.zip`, dotfile | `.htaccess` |
| Clickjacking dan sniffing | `X-Frame-Options: SAMEORIGIN`, CSP `frame-ancestors 'self'`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` | `.htaccess` |
| Kebocoran error | `display_errors=0`, error hanya ditulis ke log, pengunjung melihat halaman 500 generik | `config.php` |
| Script CLI dipanggil lewat web | `migrate.php`, `tools/*.php` keluar bila bukan CLI. `install.php` selalu 403 | masing-masing file |
| Privasi | Tag iklan memakai consent default denied. Cookie atribusi hanya dibuat bila ada sumber kampanye | `platform.php` (`trackingHead`, `captureAttribution`) |

## Checklist produksi

- [ ] `config.production.php` terisi, dan tidak muncul di `git status`
- [ ] Password admin minimal 12 karakter dan unik
- [ ] Situs diakses lewat HTTPS (`.htaccess` mengalihkan http dan www)
- [ ] `public_html` tidak menyimpan zip deploy atau backup yang bisa diunduh
- [ ] Folder `sabar/` di server tidak berisi kredensial aktif, atau sudah dihapus
- [ ] Cron `tools/maintenance.php` aktif (opsional, untuk membersihkan data kedaluwarsa)
- [ ] Backup database rutin (cPanel, menu **Backup**, atau phpMyAdmin **Export**)

## Melaporkan celah

Jangan membuka issue publik untuk celah keamanan. Hubungi pengelola lewat kontak WhatsApp di situs.

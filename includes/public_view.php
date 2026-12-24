<?php
declare(strict_types=1);

function publicAsset(string $path): string
{
    return url($path) . '?v=' . filemtime(__DIR__ . '/../' . $path);
}

function homepageContent(array $settings): array
{
    $defaults = [
        'hero_title' => ['Mulai Bisnis Franchise Impian Anda', 'Bandingkan modal franchise sebelum menghubungi brand.'],
        'hero_subtitle' => [
            'Temukan 50+ brand franchise terbaik Indonesia. Konsultasi gratis, proses mudah, dan didampingi penuh hingga Grand Opening!',
            'Kisaran modal, model kemitraan, dan sumber angkanya dalam satu daftar. Mulai dari modal yang sudah Anda siapkan.',
        ],
        'hero_cta_text' => ['Konsultasi Gratis Sekarang', 'Minta info franchise'],
        'meta_description' => [
            'Seputar Franchise - Platform konsultasi franchise terpercaya Indonesia. Temukan 50+ brand franchise pilihan dengan modal terjangkau.',
            'Direktori franchise Indonesia. Bandingkan modal, biaya, dan syarat kemitraan tiap brand sebelum menghubungi pemiliknya.',
        ],
    ];
    foreach ($defaults as $key => [$old, $current]) {
        $value = trim($settings[$key] ?? '');
        $settings[$key] = $value === '' || $value === $old ? $current : $value;
    }
    $about = trim($settings['about_text'] ?? '');
    if ($about === 'Kami adalah platform konsultasi franchise terpercaya yang telah membantu ratusan mitra membuka usaha impian mereka. Dengan pengalaman dan jaringan luas, kami hadir untuk memudahkan perjalanan bisnis Anda.') {
        $about = 'Seputar Franchise mengumpulkan profil brand dan informasi kemitraan dalam satu direktori. Anda bisa meninjau kisaran modal, biaya, dan syarat sebelum menghubungi brand.';
    }
    $settings['about_text'] = $about;
    return $settings;
}

function publicHead(string $title, string $description, string $path, bool $index = true, string $image = '', string $type = 'website'): void
{
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <?php seoHead($title, $description, $path, $index, $image, $type); trackingHead(); ?>
        <?php $kit = 'assets/seputarfranchise-id-website-kit/04-favicon/'; ?>
        <link rel="icon" href="<?= e(url($kit . 'favicon.ico')) ?>" sizes="16x16 32x32 48x48 64x64">
        <link rel="icon" type="image/svg+xml" href="<?= e(url($kit . 'favicon.svg')) ?>">
        <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url($kit . 'apple-touch-icon.png')) ?>">
        <meta name="theme-color" content="#ffffff">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
        <link rel="stylesheet" href="<?= e(publicAsset('assets/css/style.css')) ?>">
        <link rel="stylesheet" href="<?= e(publicAsset('assets/css/platform.css')) ?>">
    <?php
}

function publicLinks(string $path): void
{
    ?>
    <a href="<?= e(url('/#brands')) ?>" <?= $path === '/' ? 'aria-current="page"' : '' ?>>Daftar Brand</a>
    <a href="<?= e(url('artikel/')) ?>" <?= $path === '/artikel/' ? 'aria-current="page"' : '' ?>>Artikel</a>
    <a href="<?= e(url('tentang-kami/')) ?>" <?= $path === '/tentang-kami/' ? 'aria-current="page"' : '' ?>>Tentang Kami</a>
    <?php
}

function publicBody(string $path): void
{
    ?>
    </head>
    <body>
        <a class="skip-link" href="#main-content">Langsung ke konten</a>
        <header class="site-header">
            <div class="container header-inner">
                <a class="site-logo" href="<?= e(url('/')) ?>">
                    <picture>
                        <source media="(max-width: 740px)" srcset="<?= e(url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-logo-header-mobile.webp')) ?>" width="640" height="90">
                        <img src="<?= e(url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-logo-header.webp')) ?>" alt="Beranda SeputarFranchise.id" width="900" height="124">
                    </picture>
                </a>
                <nav class="desktop-nav" aria-label="Navigasi utama"><?php publicLinks($path); ?></nav>
                <a class="btn-primary header-contact" id="navCtaBtn" href="<?= e(url('minta-info/')) ?>">Minta Info</a>
                <details class="mobile-nav">
                    <summary aria-label="Menu navigasi"><span class="menu-lines" aria-hidden="true"></span></summary>
                    <nav aria-label="Navigasi utama"><?php publicLinks($path); ?><a href="<?= e(url('minta-info/')) ?>">Minta Info Franchise</a></nav>
                </details>
            </div>
        </header>
    <?php
}

function pageHead(string $title, string $description, string $path, bool $index = true, string $image = '', string $type = 'website'): void
{
    publicHead($title, $description, $path, $index, $image, $type);
    publicBody($path);
    echo '<main id="main-content" class="container sf-main">';
}

function legalLinks(): void
{
    foreach (['kebijakan-privasi' => 'Kebijakan Privasi', 'syarat-ketentuan' => 'Syarat dan Ketentuan', 'disclaimer' => 'Disclaimer'] as $slug => $label) {
        echo '<a href="' . e(url($slug . '/')) . '">' . e($label) . '</a>';
    }
}

/** Pages with their own WhatsApp action (brand profile, request form) switch the floating button off. */
function floatingWhatsapp(?bool $show = null): bool
{
    static $enabled = true;
    if ($show !== null) {
        $enabled = $show;
    }
    return $enabled;
}

function publicFoot(): void
{
    $footerText = trim(html_entity_decode(getSetting('footer_text'), ENT_QUOTES, 'UTF-8'));
    // Old defaults that still name the .com domain fall back to the current one.
    if ($footerText === '' || stripos($footerText, 'SeputarFranchise.com') !== false) {
        $footerText = '© ' . date('Y') . ' SeputarFranchise.id';
    }
    ?>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-main">
                <div>
                    <a class="site-logo" href="<?= e(url('/')) ?>"><img src="<?= e(url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-logo-header.webp')) ?>" alt="Beranda SeputarFranchise.id" width="900" height="124" loading="lazy"></a>
                    <p>Direktori brand, modal, dan informasi kemitraan franchise.</p>
                </div>
                <nav aria-label="Navigasi footer"><?php publicLinks(''); ?></nav>
                <div class="footer-contact">
                    <a class="text-link" href="<?= e(url('minta-info/')) ?>">Minta Info Franchise</a>
                    <?php if (getSetting('whatsapp_number')): ?><a data-whatsapp href="<?= e(url('whatsapp/')) ?>" target="_blank" rel="nofollow noopener">Chat WhatsApp</a><?php endif; ?>
                </div>
            </div>
            <div class="footer-bottom">
                <p><?= e($footerText) ?></p>
                <nav aria-label="Informasi legal"><?php legalLinks(); ?><?php if (adsTrackingEnabled()): ?><button type="button" class="link-button" data-consent-reset>Pengaturan cookie</button><?php endif; ?></nav>
            </div>
        </div>
    </footer>
    <?php if (getSetting('whatsapp_number') && floatingWhatsapp()): ?>
        <a class="wa-float" data-whatsapp href="<?= e(url('whatsapp/')) ?>" target="_blank" rel="nofollow noopener" aria-label="Chat WhatsApp dengan Seputar Franchise">
            <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.17-1.5A9.92 9.92 0 1 0 12.04 2Zm0 18.13a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.07.89.9-2.98-.2-.31a8.22 8.22 0 1 1 6.86 3.73Zm4.51-6.15c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.56.12-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06a6.7 6.7 0 0 1-1.98-1.22 7.43 7.43 0 0 1-1.37-1.7c-.14-.25 0-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.44-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.42h-.48a.92.92 0 0 0-.66.31 2.78 2.78 0 0 0-.87 2.07 4.83 4.83 0 0 0 1.01 2.57 11.06 11.06 0 0 0 4.24 3.75c.59.25 1.05.4 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.46-.6 1.67-1.18.2-.58.2-1.07.14-1.18-.06-.1-.22-.16-.47-.29Z"/></svg>
            <span class="wa-float-label">Chat WhatsApp</span>
        </a>
    <?php endif; ?>
    <?php if (adsTrackingEnabled()): ?>
        <div class="consent-banner" id="consentBanner" role="region" aria-label="Persetujuan cookie" hidden>
            <p>Kami memakai cookie Google untuk mengukur iklan mana yang membawa Anda ke sini. Tanpa izin Anda, cookie itu tidak dipasang. Rinciannya ada di <a href="<?= e(url('kebijakan-privasi/')) ?>">Kebijakan Privasi</a>.</p>
            <div class="actions">
                <button type="button" class="btn-primary" data-consent="granted">Izinkan cookie</button>
                <button type="button" class="btn-outline" data-consent="denied">Tolak</button>
            </div>
        </div>
    <?php endif; ?>
    <script defer src="<?= e(publicAsset('assets/js/main.js')) ?>"></script>
    <script defer src="<?= e(publicAsset('assets/js/tracking.js')) ?>"></script>
    </body>
    </html>
    <?php
}

function pageFoot(): void
{
    echo '</main>';
    publicFoot();
}

function breadcrumbs(array $items): void
{
    $items = ['Beranda' => '/'] + $items;
    $schemaItems = [];
    ?>
    <nav class="sf-breadcrumb" aria-label="Jejak navigasi">
        <ol>
            <?php foreach ($items as $name => $path):
                $schemaItems[] = ['@type' => 'ListItem', 'position' => count($schemaItems) + 1, 'name' => $name, 'item' => url($path)];
                ?>
                <li>
                    <?php if ($name === array_key_last($items)): ?>
                        <span aria-current="page"><?= e($name) ?></span>
                    <?php else: ?>
                        <a href="<?= e(url($path)) ?>"><?= e($name) ?></a><span class="crumb-divider" aria-hidden="true">/</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
    <?php
    schema(['@type' => 'BreadcrumbList', 'itemListElement' => $schemaItems]);
}

function brandImage(array $brand, bool $hero = false): void
{
    if (!empty($brand['image'])) {
        // Cards print the brand name right beside the image, so the image is decorative there.
        echo imageTag($brand['image'], $hero ? $brand['name'] : '', $hero);
    } else {
        echo '<span class="brand-initial" aria-hidden="true">' . e(mb_strtoupper(mb_substr(trim($brand['name']), 0, 1))) . '</span>';
    }
}

/** Compact rupiah range for dense rows: "Rp250–400 jt", "Rp150 jt–1,5 M", "Mulai Rp220 jt". */
function moneyShort($min, $max): string
{
    $part = function ($n): array {
        $n = (float) $n;
        if ($n >= 1e9) {
            return [rtrim(rtrim(number_format($n / 1e9, 1, ',', '.'), '0'), ','), 'M'];
        }
        return [number_format($n / 1e6, 0, ',', '.'), 'jt'];
    };
    if ($min === null && $max === null) {
        return '';
    }
    if ($min === null || $max === null || (float) $min === (float) $max) {
        [$n, $u] = $part($min ?? $max);
        return ($min === null ? 'Hingga ' : ($max === null ? 'Mulai ' : '')) . 'Rp' . $n . ' ' . $u;
    }
    [$a, $ua] = $part($min);
    [$b, $ub] = $part($max);
    return $ua === $ub ? "Rp{$a}–{$b} {$ub}" : "Rp{$a} {$ua}–{$b} {$ub}";
}

/** Rupiah in words for titles and meta text: "Rp150 juta", "Rp1,5 miliar". */
function moneyWords($n): string
{
    $n = (float) $n;
    return $n >= 1e9
        ? 'Rp' . rtrim(rtrim(number_format($n / 1e9, 1, ',', '.'), '0'), ',') . ' miliar'
        : 'Rp' . number_format($n / 1e6, 0, ',', '.') . ' juta';
}

/** Cuts text at a word boundary so meta descriptions stay inside the length search results show. */
function clipText(string $text, int $max = 158): string
{
    $text = trim(preg_replace('~\s+~u', ' ', $text));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max - 1);
    return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,.;:') . '…';
}

/** ItemList structured data for a page that lists brand profiles. */
function brandListSchema(array $brands, string $name): void
{
    $items = [];
    foreach (array_values($brands) as $i => $brand) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => brandUrl($brand), 'name' => $brand['name']];
    }
    if ($items) {
        schema(['@type' => 'ItemList', 'name' => $name, 'numberOfItems' => count($items), 'itemListElement' => $items]);
    }
}

/** Partnership type read from the stored business model text, so the card badge repeats a recorded fact. */
function brandType(array $brand): string
{
    $model = mb_strtolower((string) ($brand['business_model'] ?? ''));
    if ($model === '') {
        return '';
    }
    if (preg_match('~tidak membuka|company-owned|dikendalikan perusahaan~', $model)) {
        return 'Bukan franchise';
    }
    if (strpos($model, 'master franchise') !== false) {
        return 'Master franchise';
    }
    if (preg_match('~waralaba|franchise~', $model)) {
        return 'Franchise';
    }
    if (strpos($model, 'lisensi') !== false) {
        return 'Lisensi';
    }
    return preg_match('~kemitraan|partner~', $model) ? 'Kemitraan' : '';
}

/** "10–18 bulan" from the stored payback months, or '' when the brand has none. */
function brandBep(array $brand): string
{
    $bep = array_values(array_filter([$brand['estimated_bep_min_months'] ?? null, $brand['estimated_bep_max_months'] ?? null], fn ($v) => $v !== null && $v !== ''));
    return $bep ? implode('–', array_unique(array_map('intval', $bep))) . ' bulan' : '';
}

/**
 * SEO title and meta description built only from recorded fields.
 * The title carries a {tahun} token so a stored value never goes stale; seoText() swaps it at render time.
 */
function brandSeoDefaults(array $brand): array
{
    $name = $brand['name'];
    $type = brandType($brand);
    $cat = trim((string) ($brand['category_name'] ?? ''));
    $min = $brand['investment_min'] ?? null;
    $max = $brand['investment_max'] ?? null;
    $hasMoney = $min !== null || $max !== null;

    if ($type === 'Bukan franchise' || ($type === '' && !$hasMoney)) {
        $title = 'Franchise ' . $name . ' {tahun}: Status Kemitraan dan Info Gerai';
        $description = $type === 'Bukan franchise'
            ? 'Apakah ' . $name . ' membuka franchise? Cek status kemitraan, jumlah gerai, dan brand serupa yang membuka kemitraan.'
            : 'Cek apakah ' . $name . ' membuka franchise atau kemitraan' . ($cat !== '' ? ', lalu bandingkan dengan brand ' . $cat . ' lain yang sudah mencantumkan modal dan syaratnya.' : ' dan brand serupa yang sudah mencantumkan modalnya.');
        return ['title' => $title, 'description' => $description];
    }

    $title = 'Franchise ' . $name . ' {tahun}: ' . ($min !== null ? 'Modal Mulai ' . moneyWords($min)
        : ($max !== null ? 'Modal Hingga ' . moneyWords($max) : 'Modal')) . ', Biaya & Syarat';
    $range = $min !== null && $max !== null && (float) $max > (float) $min
        ? 'modal ' . moneyWords($min) . ' sampai ' . moneyWords($max)
        : ($min !== null ? 'modal mulai ' . moneyWords($min) : ($max !== null ? 'modal hingga ' . moneyWords($max) : ''));
    $facts = array_filter([
        $range,
        !empty($brand['year_established']) ? 'berdiri sejak ' . (int) $brand['year_established'] : '',
        brandBep($brand) !== '' ? 'estimasi BEP ' . brandBep($brand) : '',
        !empty($brand['outlet_count']) ? number_format((float) $brand['outlet_count'], 0, ',', '.') . ' gerai' : '',
        !empty($brand['minimum_space_sqm']) ? 'luas tempat minimal ' . rtrim(rtrim(number_format((float) $brand['minimum_space_sqm'], 2, ',', '.'), '0'), ',') . ' m²' : '',
    ]);
    $label = $type === 'Master franchise' ? 'Master franchise' : ($type === 'Lisensi' ? 'Lisensi' : ($type === 'Kemitraan' ? 'Kemitraan' : 'Franchise'));
    $description = $label . ' ' . $name . ($facts ? ': ' . implode(', ', $facts) . '. ' : '. ')
        . 'Cek biaya franchise, royalti, syarat lokasi, dan cara daftarnya.';
    return ['title' => $title, 'description' => $description];
}

/** Replaces the {tahun} token in stored SEO text with the current year. */
function seoText(string $text): string
{
    return str_replace('{tahun}', date('Y'), $text);
}

/** First uploaded gallery photo per brand, in one query for a whole card grid. */
function brandFirstPhotos(array $rows): array
{
    $ids = array_values(array_unique(array_map(fn ($b) => (int) $b['id'], $rows)));
    if (!$ids) {
        return [];
    }
    $photos = [];
    try {
        $list = dbRows('SELECT brand_id,image FROM brand_images WHERE brand_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY sort_order,id', $ids);
    } catch (PDOException $ex) {
        // brand_images arrives with migration 012; before it runs, cards fall back to the logo cover.
        return [];
    }
    foreach ($list as $row) {
        $photos[(int) $row['brand_id']] ??= $row['image'];
    }
    return $photos;
}

/**
 * Cover used on cards and as the first gallery slot. A real photo fills the frame with the logo as a chip;
 * without one, the brand's own logo, blurred and enlarged, supplies the background colour behind the crisp logo.
 */
function brandCover(array $brand, string $photo = '', bool $hero = false): void
{
    if ($photo !== '') {
        echo '<span class="cover-photo">' . imageTag($photo, $hero ? 'Foto ' . $brand['name'] : '', $hero) . '</span>';
    } elseif (!empty($brand['image'])) {
        echo '<span class="cover-wash" aria-hidden="true">' . imageTag($brand['image'], '', $hero) . '</span>';
    }
    echo '<span class="cover-logo">';
    brandImage($brand, $hero && $photo === '');
    echo '</span>';
}

/** Small line icons for profile labels; each one names the fact beside it (calendar for year, pin for location). */
function icon(string $name): string
{
    $paths = [
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'store' => '<path d="M4 10v10h16V10M3 6l2-3h14l2 3v1a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M10 20v-5h4v5"/>',
        'ruler' => '<rect x="3" y="8" width="18" height="8" rx="1"/><path d="M7 8v3M11 8v4M15 8v3"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18M16 15h2"/>',
        'refresh' => '<path d="M20 11a8 8 0 0 0-14.6-4.5L4 8M4 4v4h4M4 13a8 8 0 0 0 14.6 4.5L20 16M20 20v-4h-4"/>',
        'file' => '<path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4M9 13h6M9 17h6"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'pin' => '<path d="M12 21s-7-6.1-7-11a7 7 0 0 1 14 0c0 4.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'alert' => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M21 20a6 6 0 0 0-4-5.6"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
        'package' => '<path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7L12 6M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7L12 18"/>',
        'compare' => '<path d="M12 4v16M6 20h12M5 8h14M7 8l-3 6a3 3 0 0 0 6 0zM17 8l-3 6a3 3 0 0 0 6 0z"/>',
        'share' => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.6M8.2 13.2l7.6 4.6"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

/** Plain-text brand section to HTML: multi-line blocks become lists, single lines paragraphs, URLs links. */
function sectionHtml(string $text): string
{
    $link = fn (string $s): string => preg_replace('~https?://[^\s<]+~', '<a href="$0" target="_blank" rel="nofollow noopener">$0</a>', e($s));
    $html = '';
    foreach (preg_split('~\R\s*\R~u', trim($text)) as $block) {
        $lines = array_values(array_filter(array_map('trim', preg_split('~\R~u', $block)), 'strlen'));
        if (count($lines) > 1 && str_ends_with($lines[0], ':')) {
            $html .= '<p>' . $link(array_shift($lines)) . '</p>';
        }
        if (count($lines) === 1) {
            $html .= '<p>' . $link($lines[0]) . '</p>';
        } elseif ($lines) {
            $tag = preg_match('~^\d+[.)]\s~', $lines[0]) ? 'ol' : 'ul';
            $html .= '<' . $tag . '>';
            foreach ($lines as $line) {
                $html .= '<li>' . $link(preg_replace('~^(\d+[.)]|[-•*])\s*~u', '', $line)) . '</li>';
            }
            $html .= '</' . $tag . '>';
        }
    }
    return $html;
}

/**
 * Catalog card: photo cover with logo and partnership badge, up to two facts the brand published, then the starting modal.
 * A fact with no data is left out instead of shown as "-". $interlude is a full-width row placed after the eighth card;
 * cards past $show carry data-extra so the "show more" control can fold them while every link stays in the HTML.
 */
function brandCards(array $rows, string $interlude = '', int $show = 0): void
{
    $photos = brandFirstPhotos($rows);
    $siteWhatsapp = getSetting('whatsapp_number');
    $interludeAt = min(8, count($rows));
    ?>
    <ul class="brands-grid">
        <?php foreach ($rows as $index => $brand):
            $min = $brand['investment_min'] !== null ? (float) $brand['investment_min'] : null;
            $max = $brand['investment_max'] !== null ? (float) $brand['investment_max'] : null;
            $photo = $photos[(int) $brand['id']] ?? '';
            $type = brandType($brand);
            $bep = brandBep($brand);
            $hasWhatsapp = $type !== 'Bukan franchise' && (($brand['whatsapp_number'] ?? '') !== '' || $siteWhatsapp);
            $facts = array_slice(array_filter([
                'Berdiri sejak' => (string) ($brand['year_established'] ?? ''),
                'Total gerai' => $brand['outlet_count'] !== null ? number_format((float) $brand['outlet_count'], 0, ',', '.') : '',
                'Estimasi BEP' => $bep,
                'Modal tertinggi' => $max !== null && $min !== null && $max > $min ? moneyWords($max) : '',
            ], fn ($value) => $value !== ''), 0, 2, true);
            ?>
            <li class="brand-card-item<?= $hasWhatsapp ? ' has-wa' : '' ?>"<?= $show > 0 && $index >= $show ? ' data-extra' : '' ?>>
                <a class="brand-card" href="<?= e(brandUrl($brand)) ?>">
                    <span class="brand-card-cover<?= $photo !== '' ? ' has-photo' : '' ?>">
                        <?php brandCover($brand, $photo); ?>
                        <?php if ($type !== ''): ?><span class="brand-type<?= $type === 'Bukan franchise' ? ' is-muted' : '' ?>"><?= e($type) ?></span><?php endif; ?>
                    </span>
                    <span class="brand-card-body">
                        <?php if (!empty($brand['category_name'])): ?><span class="brand-category"><?= e($brand['category_name']) ?></span><?php endif; ?>
                        <strong class="brand-card-name"><?= e($brand['name']) ?></strong>
                        <?php if ($facts): ?>
                            <span class="brand-card-stats">
                                <?php foreach ($facts as $label => $value): ?><span><small><?= e($label) ?></small><b><?= e($value) ?></b></span><?php endforeach; ?>
                            </span>
                        <?php endif; ?>
                        <span class="brand-card-money<?= $min === null && $max === null ? ' is-missing' : '' ?>">
                            <span class="money-label"><?= $min !== null ? 'Mulai dari' : ($max !== null ? 'Hingga' : 'Modal') ?></span>
                            <span class="money-value"><?= $min === null && $max === null ? ($type === 'Bukan franchise' ? 'Tidak membuka kemitraan' : 'Belum ada data') :'<span class="v-full">Rp' . e(number_format($min ?? $max, 0, ',', '.')) . '</span><span class="v-short">' . e(moneyWords($min ?? $max)) . '</span>' ?></span>
                        </span>
                    </span>
                </a>
                <?php // Sibling of the card link, not inside it: a link inside a link is invalid and would also open the profile. ?>
                <?php if ($hasWhatsapp): ?>
                    <a class="card-wa" data-whatsapp data-brand="<?= e($brand['name']) ?>" href="<?= e(url('whatsapp/?brand=' . (int) $brand['id'])) ?>" target="_blank" rel="nofollow noopener" aria-label="Chat WhatsApp soal franchise <?= e($brand['name']) ?>" title="Chat WhatsApp">
                        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.17-1.5A9.92 9.92 0 1 0 12.04 2Zm0 18.13a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.07.89.9-2.98-.2-.31a8.22 8.22 0 1 1 6.86 3.73Zm4.51-6.15c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.56.12-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06a6.7 6.7 0 0 1-1.98-1.22 7.43 7.43 0 0 1-1.37-1.7c-.14-.25 0-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.44-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.42h-.48a.92.92 0 0 0-.66.31 2.78 2.78 0 0 0-.87 2.07 4.83 4.83 0 0 0 1.01 2.57 11.06 11.06 0 0 0 4.24 3.75c.59.25 1.05.4 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.46-.6 1.67-1.18.2-.58.2-1.07.14-1.18-.06-.1-.22-.16-.47-.29Z"/></svg>
                    </a>
                <?php endif; ?>
            </li>
            <?php if ($interlude !== '' && $index + 1 === $interludeAt): ?>
                <li class="grid-interlude"><?= $interlude ?></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
    <?php
}

function articleMeta(array $article): void
{
    $published = strtotime(blogPublishedAt($article));
    $author = in_array(strtolower(trim((string) $article['author'])), ['', 'admin'], true) ? 'Tim Seputar Franchise' : $article['author'];
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    ?>
    <div class="article-meta">
        <span><?= e($author) ?></span>
        <time datetime="<?= date('Y-m-d', $published) ?>"><?= date('j', $published) . ' ' . $months[(int) date('n', $published) - 1] . ' ' . date('Y', $published) ?></time>
    </div>
    <?php
}

function articleCards(array $rows): void
{
    ?>
    <div class="article-grid">
        <?php foreach ($rows as $article):
            $description = trim(strip_tags($article['excerpt'] ?: $article['content']));
            ?>
            <article class="article-card">
                <a href="<?= e(articleUrl($article)) ?>">
                    <?php if ($article['image']): ?><div class="article-image"><?= imageTag($article['image'], '') ?></div><?php endif; ?>
                    <div class="article-card-body">
                        <?php articleMeta($article); ?>
                        <h3><?= e($article['title']) ?></h3>
                        <?php if ($description !== ''): ?><p class="article-excerpt"><?= e($description) ?></p><?php endif; ?>
                        <span class="text-link article-read">Baca artikel</span>
                    </div>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
}

function articleLinks(array $rows): void
{
    if (!$rows) {
        return;
    }
    echo '<section class="page-section"><h2>Artikel terkait</h2><ul class="related-links">';
    foreach ($rows as $article) {
        echo '<li><a href="' . e(articleUrl($article)) . '">' . e($article['title']) . '</a></li>';
    }
    echo '</ul></section>';
}

function cta(?array $brand = null): void
{
    $id = $brand['id'] ?? 0;
    $name = $brand['name'] ?? '';
    $number = ($brand['whatsapp_number'] ?? '') ?: getSetting('whatsapp_number');
    $form = url('minta-info/' . ($id ? '?brand=' . $id : ''));
    ?>
    <section class="contact-band">
        <div>
            <h2>Butuh rincian kemitraan?</h2>
            <p><?= $name !== '' ? 'Tanyakan biaya dan persyaratan ' . e($name) . '.' : 'Sampaikan brand atau jenis usaha yang Anda minati.' ?></p>
        </div>
        <div class="actions">
            <a class="btn-primary" href="<?= e($form) ?>">Minta Info Franchise</a>
            <?php if ($number): ?>
                <a class="btn-outline" data-whatsapp data-brand="<?= e($name) ?>" href="<?= e(url('whatsapp/?brand=' . $id)) ?>" target="_blank" rel="nofollow noopener">Chat WhatsApp</a>
            <?php endif; ?>
        </div>
    </section>
    <?php
}

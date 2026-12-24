<?php
require_once __DIR__ . '/includes/platform.php';
publicBootstrap();
if (pathOnly() === '/index.php') {
    redirectTo('/' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$settings = homepageContent(getAllSettings());
$categories = getCategories();
$budgetBands = budgets();
$brandQuery = input($_GET, 'q', 150);
$categoryFilter = input($_GET, 'category', 100);
$budgetFilter = input($_GET, 'budget', 100);
$sortFilter = input($_GET, 'sort', 30);
$sortOptions = ['investment' => 'Modal terendah', 'name' => 'Nama A–Z', 'updated' => 'Terakhir diperbarui'];
$conditions = ['b.is_active=1'];
$parameters = [];
if ($brandQuery !== '') {
    $conditions[] = '(b.name LIKE ? OR b.tagline LIKE ?)';
    $parameters[] = '%' . $brandQuery . '%';
    $parameters[] = '%' . $brandQuery . '%';
}
if ($categoryFilter !== '') {
    $conditions[] = 'c.slug=?';
    $parameters[] = $categoryFilter;
}
if (isset($budgetBands[$budgetFilter])) {
    $band = $budgetBands[$budgetFilter];
    $conditions[] = 'b.investment_min IS NOT NULL AND b.investment_min' . ($band[2] === null ? '>?' : '>=?');
    $parameters[] = $band[1];
    if ($band[2] !== null) {
        $conditions[] = 'b.investment_min' . ($budgetFilter === '100-300-juta' ? '<=?' : '<?');
        $parameters[] = $band[2];
    }
}
// Default order puts brands with modal figures first: comparing modal is the catalog's job.
$order = ['investment' => 'b.investment_min IS NULL,b.investment_min,b.name', 'name' => 'b.name', 'updated' => 'COALESCE(b.updated_at,b.created_at) DESC,b.name'][$sortFilter] ?? 'b.investment_min IS NULL,b.is_featured DESC,b.sort_order,b.name';
$brandSelect = 'SELECT b.*,c.name category_name FROM brands b LEFT JOIN categories c ON c.id=b.category_id ';
$brands = dbRows($brandSelect . 'WHERE ' . implode(' AND ', $conditions) . ' ORDER BY ' . $order, $parameters);
$stats = dbRow('SELECT COUNT(*) total, SUM(investment_min IS NOT NULL) priced FROM brands WHERE is_active=1');
$budgetCounts = [];
foreach ($budgetBands as $slug => $budget) {
    $budgetCounts[$slug] = count(budgetBrands($slug));
}
$categoryCounts = array_column(dbRows('SELECT category_id, COUNT(*) n FROM brands WHERE is_active=1 GROUP BY category_id'), 'n', 'category_id');
// Every active brand feeds the name suggestions under the search box; $brands above is already filtered.
$suggestBrands = array_map(fn ($b) => [
    'n' => $b['name'],
    'u' => brandUrl($b),
    'c' => $b['category_name'] ?? '',
    'm' => brandType($b) === 'Bukan franchise' ? 'Tidak membuka kemitraan' : moneyShort($b['investment_min'], $b['investment_max']),
], dbRows($brandSelect . 'WHERE b.is_active=1 ORDER BY b.name'));
$hasFilters =$brandQuery !== '' || $categoryFilter !== '' || isset($budgetBands[$budgetFilter]) || isset($sortOptions[$sortFilter]);
$steps = getSteps();
$testimonials = getTestimonials();
$articles = getBlogs(true, 3);

$siteName = $settings['site_name'] ?? 'Seputar Franchise';
$heroTitle = $settings['hero_title'];
$heroSub = $settings['hero_subtitle'];
$heroCta = $settings['hero_cta_text'];
$about = $settings['about_text'];
$faqs = [
    'Apakah saya harus punya lokasi sendiri?' => 'Kebutuhan lokasi berbeda untuk setiap brand. Cek bagian syarat dan kebutuhan tempat, lalu konfirmasikan dengan pemilik brand.',
    'Bagaimana sistem pembagian keuntungannya?' => 'Royalti dan biaya bulanan mengikuti perjanjian masing-masing brand. Minta rincian tertulis sebelum memilih paket.',
    'Apakah saya akan dibantu mencari karyawan?' => 'Dukungan rekrutmen dan pelatihan bergantung pada paket kemitraan. Tanyakan cakupannya langsung kepada brand.',
    'Berapa lama dari pendaftaran sampai gerai buka?' => 'Jadwal bergantung pada persetujuan brand, kesiapan lokasi, dan pengadaan. Minta jadwal yang sesuai dengan rencana Anda.',
];

publicHead('Daftar Franchise Indonesia ' . date('Y') . ': Modal, Biaya & Syarat | ' . $siteName, $settings['meta_description'] ?? 'Cari brand franchise berdasarkan kategori dan kisaran modal.', '/');
schema(['@type' => 'WebSite', 'name' => $siteName, 'url' => url('/')]);
schema(['@type' => 'Organization', 'name' => $siteName, 'url' => url('/'), 'logo' => url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-site-icon-512x512.png')]);
schema(['@type' => 'FAQPage', 'mainEntity' => array_map(function ($question, $answer) {
    return ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
}, array_keys($faqs), $faqs)]);
?>
<?php publicBody('/'); ?>
<main id="main-content">
    <?php
    // Chip links change one filter and keep the others, so every chip is a real server-side filter.
    $filterUrl = function (array $override) use ($brandQuery, $categoryFilter, $budgetFilter, $sortFilter): string {
        $query = array_filter(array_merge(['q' => $brandQuery, 'category' => $categoryFilter, 'budget' => $budgetFilter, 'sort' => $sortFilter], $override), fn ($v) => $v !== '');
        return url('/') . ($query ? '?' . http_build_query($query) : '') . '#brands';
    };
    ?>
    <section class="home-hero">
        <div class="container">
            <h1><?= e($heroTitle) ?></h1>
            <p class="hero-intro"><?= e($heroSub) ?></p>
            <form class="hero-search" action="<?= e(url('/')) ?>#brands" method="get" role="search" aria-label="Cari franchise">
                <div class="search-field search-name" data-suggest>
                    <label for="brandSearch">Nama brand</label>
                    <input type="search" id="brandSearch" name="q" maxlength="150" value="<?= e($brandQuery) ?>" placeholder="Contoh: kopi, laundry" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="brandSuggest">
                    <ul class="suggest-list" id="brandSuggest" role="listbox" aria-label="Saran brand" hidden></ul>
                    <p class="sr-only" id="brandSuggestStatus" aria-live="polite"></p>
                    <script type="application/json" id="brandSuggestData"><?= json_encode($suggestBrands, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
                </div>
                <label class="search-field"><span>Kategori</span>
                    <select name="category">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category['slug']) ?>" <?= $categoryFilter === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="search-field"><span>Modal awal</span>
                    <select name="budget">
                        <option value="">Semua kisaran</option>
                        <?php foreach ($budgetBands as $slug => $budget): ?>
                            <option value="<?= e($slug) ?>" <?= $budgetFilter === $slug ? 'selected' : '' ?>><?= e($budget[0]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if (isset($sortOptions[$sortFilter])): ?><input type="hidden" name="sort" value="<?= e($sortFilter) ?>"><?php endif; ?>
                <button class="btn-primary search-submit" type="submit">Cari franchise</button>
            </form>
        </div>
    </section>

    <section class="container home-section catalog" id="brands">
        <header class="section-heading">
            <h2 class="title-mark">Temukan franchise</h2>
        </header>
        <div class="chip-group">
            <p class="chip-label" id="chip-budget">Modal awal</p>
            <nav class="chips" aria-labelledby="chip-budget">
                <a class="chip" href="<?= e($filterUrl(['budget' => ''])) ?>" <?= !isset($budgetBands[$budgetFilter]) ? 'aria-current="true"' : '' ?>>Semua</a>
                <?php foreach ($budgetBands as $slug => $budget): if (!$budgetCounts[$slug] && $budgetFilter !== $slug) continue; ?>
                    <a class="chip" href="<?= e($filterUrl(['budget' => $slug])) ?>" <?= $budgetFilter === $slug ? 'aria-current="true"' : '' ?>><?= e($budget[0]) ?> <span class="chip-count"><?= $budgetCounts[$slug] ?></span></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php if ($categories): ?>
            <div class="chip-group">
                <p class="chip-label" id="chip-category">Kategori</p>
                <nav class="chips" aria-labelledby="chip-category">
                    <a class="chip" href="<?= e($filterUrl(['category' => ''])) ?>" <?= $categoryFilter === '' ? 'aria-current="true"' : '' ?>>Semua</a>
                    <?php foreach ($categories as $category): $inCategory = (int) ($categoryCounts[$category['id']] ?? 0); if (!$inCategory && $categoryFilter !== $category['slug']) continue; ?>
                        <a class="chip" href="<?= e($filterUrl(['category' => $category['slug']])) ?>" <?= $categoryFilter === $category['slug'] ? 'aria-current="true"' : '' ?>><?= e($category['name']) ?> <span class="chip-count"><?= $inCategory ?></span></a>
                    <?php endforeach; ?>
                </nav>
            </div>
        <?php endif; ?>
        <div class="catalog-status">
            <p><strong><?= count($brands) ?> brand</strong><?php if ($brandQuery !== ''): ?> untuk “<?= e($brandQuery) ?>”<?php endif; ?><?php if (!$hasFilters): ?>, <?= (int) $stats['priced'] ?> dengan kisaran modal tercatat<?php endif; ?></p>
            <div class="catalog-tools">
                <?php if ($hasFilters): ?><a class="text-link" href="<?= e(url('/')) ?>#brands">Reset filter</a><?php endif; ?>
                <form class="sort-form" action="<?= e(url('/')) ?>#brands" method="get">
                    <?php foreach (['q' => $brandQuery, 'category' => $categoryFilter, 'budget' => $budgetFilter] as $name => $value): if ($value === '') continue; ?>
                        <input type="hidden" name="<?= $name ?>" value="<?= e($value) ?>">
                    <?php endforeach; ?>
                    <label for="sortSelect">Urutkan</label>
                    <select id="sortSelect" name="sort" data-autosubmit>
                        <option value="">Brand pilihan</option>
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $sortFilter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn-outline" type="submit">Terapkan</button>
                </form>
            </div>
        </div>
        <?php if ($brands):
            // The help banner sits between card rows, so the catalog starts right under the search.
            $interlude = '<aside class="home-banner" aria-label="Bantuan memilih franchise">'
                . '<div class="home-banner-copy"><h2>Belum yakin brand mana yang cocok?</h2>'
                . '<p>Ceritakan modal, kota, dan jenis usaha yang Anda incar. Kami kirimkan informasi kemitraan brand yang sesuai.</p>'
                . '<a class="btn-primary" id="heroCtaBtn" href="' . e(url('minta-info/')) . '">' . e($heroCta) . '</a></div>'
                . '<img class="home-banner-art" src="' . e(url('assets/seputarfranchise-id-website-kit/05-sosial/seputarfranchise-id-hero-gerai.webp')) . '" alt="" width="1734" height="907" loading="lazy" decoding="async">'
                . '</aside>';
            $firstBatch = 12;
            brandCards($brands, $interlude, $firstBatch);
            $hiddenCount = max(0, count($brands) - $firstBatch);
            ?>
            <?php if ($hiddenCount > 0): ?>
                <div class="catalog-more">
                    <button type="button" class="btn-outline" data-show-more="<?= $firstBatch ?>" hidden>Tampilkan <?= min($firstBatch, $hiddenCount) ?> brand lagi (<?= $hiddenCount ?> tersisa)</button>
                </div>
            <?php endif; ?>
            <p class="catalog-note">Modal awal bisa berbeda menurut paket dan lokasi. Konfirmasikan rinciannya kepada brand.</p>
        <?php else: ?>
            <div class="empty-state">
                <h3><?= $hasFilters ? 'Brand belum ditemukan' : 'Daftar brand sedang disiapkan' ?></h3>
                <p><?= $hasFilters ? 'Coba kata kunci lain atau ubah filter pencarian.' : 'Hubungi kami untuk meminta informasi franchise.' ?></p>
                <?php if (!$hasFilters): ?><a class="text-link" href="<?= e(url('minta-info/')) ?>">Minta info franchise</a><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($categories): ?>
            <nav class="catalog-categories" aria-label="Panduan kategori">
                <strong>Panduan kategori</strong>
                <?php foreach ($categories as $category): ?>
                    <a href="<?= e(url('kategori/' . $category['slug'] . '/')) ?>"><?= e($category['name']) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php
        $budgetGuides = array_filter($budgetBands, fn ($slug) => $budgetCounts[$slug] > 0, ARRAY_FILTER_USE_KEY);
        if ($budgetGuides):
        ?>
            <nav class="catalog-categories" aria-label="Panduan modal">
                <strong>Panduan modal</strong>
                <?php foreach ($budgetGuides as $slug => $budget): ?>
                    <a href="<?= e(url('modal/' . $slug . '/')) ?>"><?= e($budget[0]) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </section>

    <?php if ($steps || $about !== ''): ?>
        <div class="support-section">
            <div class="container support-layout">
                <?php if ($about !== ''): ?>
                    <section id="tentang" class="about-copy">
                        <h2>Tentang Seputar Franchise</h2>
                        <p><?= nl2br(e($about)) ?></p>
                        <a class="text-link" href="<?= e(url('tentang-kami/')) ?>">Tentang kami</a>
                    </section>
                <?php endif; ?>
                <?php if (!$steps): ?>
                    <section class="reading-guide" aria-labelledby="cara-membaca">
                        <h2 id="cara-membaca">Cara membaca angka di sini</h2>
                        <dl>
                            <div><dt>Kisaran modal</dt><dd>Paket termurah sampai termahal yang dilaporkan brand atau media. Biasanya belum termasuk sewa tempat, kecuali disebut di profil.</dd></div>
                            <div><dt>Diverifikasi atau Diperbarui</dt><dd>"Diverifikasi" berarti angka sudah kami cocokkan dengan sumber resmi brand, seperti situs kemitraan atau brosur. "Diperbarui" berarti angka dikutip dari media dan belum dicocokkan.</dd></div>
                            <div><dt>Sumber data</dt><dd>Buka bagian Sumber Data di tiap profil untuk melihat dari mana angkanya berasal dan kapan dikutip.</dd></div>
                        </dl>
                    </section>
                <?php endif; ?>
                <?php if ($steps): ?>
                    <section id="cara-bergabung">
                        <h2>Cara bergabung</h2>
                        <ol class="steps-list">
                            <?php foreach ($steps as $index => $step): ?>
                                <li><span aria-hidden="true"><?= $index + 1 ?></span><div><h3><?= e($step['title']) ?></h3><p><?= e($step['description']) ?></p></div></li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($testimonials): ?>
        <section class="container home-section" id="testimoni">
            <header class="section-heading"><h2>Cerita mitra</h2></header>
            <div class="testimonial-grid">
                <?php foreach ($testimonials as $testi): ?>
                    <figure class="testimonial">
                        <blockquote><?= e($testi['content']) ?></blockquote>
                        <figcaption>
                            <?php if ($testi['photo']): ?><?= imageTag($testi['photo'], '') ?><?php endif; ?>
                            <div>
                                <strong><?= e($testi['name']) ?></strong>
                                <?php if ($testi['business'] || $testi['city']): ?><small><?= e(implode(' · ', array_filter([$testi['business'], $testi['city']]))) ?></small><?php endif; ?>
                                <?php $rating = max(0, min(5, (int) $testi['rating'])); ?>
                                <span class="testimonial-rating" aria-label="<?= $rating ?> dari 5 bintang"><?= str_repeat('★', $rating) ?><span aria-hidden="true"><?= str_repeat('☆', 5 - $rating) ?></span></span>
                            </div>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($articles): ?>
        <section class="container home-section" id="blog-home">
            <header class="section-heading">
                <h2>Artikel franchise</h2>
                <a class="text-link" href="<?= e(url('artikel/')) ?>">Semua artikel</a>
            </header>
            <?php articleCards($articles); ?>
        </section>
    <?php endif; ?>

    <section class="container home-section faq-layout" id="faq">
        <h2>Pertanyaan umum</h2>
        <div class="faq-list">
            <?php foreach ($faqs as $question => $answer): ?>
                <details><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="container closing-section">
        <section class="contact-band">
            <div><h2>Sudah menemukan brand yang menarik?</h2><p>Sampaikan rencana usaha Anda lewat formulir atau chat dengan kami.</p></div>
            <div class="actions">
                <a class="btn-primary" id="ctaBannerBtn" href="<?= e(url('minta-info/')) ?>">Minta info franchise</a>
                <a class="btn-outline" data-whatsapp href="<?= e(url('whatsapp/')) ?>" target="_blank" rel="nofollow noopener">Chat WhatsApp</a>
            </div>
        </section>
    </div>
</main>
<?php publicFoot(); ?>

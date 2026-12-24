<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/platform.php';
publicBootstrap();

$path = pathOnly();
$normal = rtrim(strtolower($path), '/') . '/';
if ($path !== $normal) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    redirectTo($normal . ($query ? '?' . $query : ''));
}
if ($path === '/minta-info/') {
    require __DIR__ . '/lead.php';
    exit;
}
if ($path === '/whatsapp/') {
    require __DIR__ . '/whatsapp.php';
    exit;
}
if ($path === '/artikel/') {
    require __DIR__ . '/blog.php';
    exit;
}
if (preg_match('~^/franchise/([a-z0-9-]+)/$~', $path, $match)) {
    $brand = dbRow('SELECT b.*,c.name category_name,c.slug category_slug,c.is_active category_active FROM brands b LEFT JOIN categories c ON c.id=b.category_id WHERE b.slug=? AND b.is_active=1', [$match[1]]);
    if (!$brand) {
        failPage();
    }

    $title = 'Franchise ' . $brand['name'];
    // Defaults built only from recorded fields, used when the admin left the SEO title or description empty.
    $seoDefault = brandSeoDefaults($brand);
    pageHead(seoText($brand['seo_title'] ?: $seoDefault['title']), clipText(seoText($brand['meta_description'] ?: $seoDefault['description'])), $path, (bool) $brand['is_indexable'], getImageUrl($brand['image']));
    $orgSchema = ['@type' => 'Organization', 'name' => $brand['name'], 'url' => preg_match('~^https?://~i', (string) $brand['official_source_url']) ? $brand['official_source_url'] : url($path)];
    if ($brand['image']) {
        $orgSchema['logo'] = getImageUrl($brand['image']);
    }
    if ($brand['year_established']) {
        $orgSchema['foundingDate'] = (string) $brand['year_established'];
    }
    if ($brand['tagline']) {
        $orgSchema['description'] = $brand['tagline'];
    }
    schema($orgSchema);
    $crumb = [];
    if ($brand['category_active']) {
        $crumb[$brand['category_name']] = '/kategori/' . $brand['category_slug'] . '/';
    }
    $crumb[$brand['name']] = $path;
    breadcrumbs($crumb);

    $sec = [];
    foreach (dbRows('SELECT section_key,content FROM brand_sections WHERE brand_id=?', [$brand['id']]) as $s) {
        if (trim((string) $s['content']) !== '') {
            $sec[$s['section_key']] = (string) $s['content'];
        }
    }
    $faqs = dbRows('SELECT * FROM brand_faqs WHERE brand_id=? AND is_active=1 ORDER BY sort_order,id', [$brand['id']]);
    $related = dbRows('SELECT b.*,c.name category_name FROM brands b LEFT JOIN categories c ON c.id=b.category_id WHERE b.is_active=1 AND b.category_id=? AND b.id<>? ORDER BY b.is_featured DESC,b.name LIMIT 8', [$brand['category_id'], $brand['id']]);
    $officialSource = $brand['official_source_url'] ?? '';
    try {
        $gallery = dbRows('SELECT image FROM brand_images WHERE brand_id=? ORDER BY sort_order,id LIMIT 12', [$brand['id']]);
    } catch (PDOException $ex) {
        $gallery = [];
    }
    $hasMoney = $brand['investment_min'] !== null || $brand['investment_max'] !== null;
    $hasWhatsapp = $brand['whatsapp_number'] || getSetting('whatsapp_number');
    $formUrl = url('minta-info/?brand=' . $brand['id']);
    floatingWhatsapp(false);
    $updatedAt = $brand['last_verified_at'] ?: $brand['updated_at'];
    $idDate = fn (string $when): string => strtr(date('d M Y', strtotime($when)), ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des']);
    $stamp = $updatedAt ? ($brand['last_verified_at'] ? 'Diverifikasi ' : 'Diperbarui ') . $idDate($updatedAt) : '';
    $feeOf = function (array $b): string {
        $max = is_numeric($b['franchise_fee_max'] ?? null) ? $b['franchise_fee_max'] : null;
        if ($b['franchise_fee_min'] !== null || $max !== null) {
            return moneyRange($b['franchise_fee_min'], $max);
        }
        return trim((string) ($b['franchise_fee_max'] ?? ''));
    };
    $sqmOf = fn (array $b): string => $b['minimum_space_sqm'] !== null ? rtrim(rtrim(number_format((float) $b['minimum_space_sqm'], 2, ',', '.'), '0'), ',') . ' m²' : '';
    $outletsOf = fn (array $b): string => $b['outlet_count'] !== null ? number_format((float) $b['outlet_count'], 0, ',', '.') : '';
    $moneyOf = fn (array $b): string => $b['investment_min'] !== null || $b['investment_max'] !== null ? moneyRange($b['investment_min'], $b['investment_max']) : '';

    $notFranchise = brandType($brand) === 'Bukan franchise';
    // Only published figures become tiles. The gaps are named once, in one block, with a way to ask for them.
    $tiles = function (array $items, string $class = '', bool $reportMissing = false) use ($formUrl, $notFranchise): string {
        $filled = array_filter($items, fn ($item) => $item[2] !== null && $item[2] !== '');
        $html = '';
        if ($filled) {
            $html .= '<dl class="info-tiles' . ($class !== '' ? ' ' . $class : '') . '">';
            foreach ($filled as [$icon, $label, $value]) {
                $html .= '<div><dt>' . icon($icon) . e($label) . '</dt><dd>' . e($value) . '</dd></div>';
            }
            $html .= '</dl>';
        }
        $missing = array_filter(array_diff_key($items, $filled), fn ($item) => $item[1] !== 'Data diperbarui');
        if ($reportMissing && $missing) {
            $names = implode(', ', array_map(fn ($item) => $item[1] === 'Estimasi BEP' ? 'estimasi BEP' : mb_strtolower($item[1]), $missing));
            $html .= '<div class="info-missing"><p><strong>Belum dipublikasikan brand:</strong> ' . e($names) . '.</p>'
                . ($notFranchise ? '' : '<a class="btn-outline" href="' . e($formUrl) . '">Tanyakan ke kami</a>') . '</div>';
        }
        return $html;
    };
    // Collapsible card: native <details>, so it opens and closes by keyboard without script.
    $card = fn (string $icon, string $heading, string $sub, string $body): string => '<details class="info-card" open><summary><span class="info-icon">' . icon($icon) . '</span><span class="info-card-title"><h2>' . e($heading) . '</h2><span>' . e($sub) . '</span></span><span class="info-chevron">' . icon('chevron') . '</span></summary><div class="info-card-body">' . $body . '</div></details>';
    $sectionCard = fn (string $key, string $icon, string $heading, string $sub): string => isset($sec[$key]) ? $card($icon, $heading, $sub, '<div class="prose">' . sectionHtml($sec[$key]) . '</div>') : '';

    $basics = [
        ['calendar', 'Berdiri sejak', $brand['year_established']],
        ['briefcase', 'Jenis kemitraan', brandType($brand)],
        ['tag', 'Kategori', $brand['category_name']],
        ['store', 'Total gerai', $outletsOf($brand)],
        ['ruler', 'Luas tempat minimum', $sqmOf($brand)],
        ['clock', 'Estimasi BEP', brandBep($brand)],
        ['wallet', 'Biaya franchise', $feeOf($brand)],
        ['refresh', 'Data diperbarui', $updatedAt ? $idDate($updatedAt) : ''],
    ];
    $money = [
        ['wallet', 'Kisaran modal', $moneyOf($brand)],
        ['tag', 'Biaya franchise', $feeOf($brand)],
        ['refresh', 'Royalti / biaya berulang', $brand['royalty_fee_text']],
        ['clock', 'Estimasi balik modal', brandBep($brand)],
    ];

    $compareSlug = (string) ($_GET['banding'] ?? '');
    $compare = preg_match('~^[a-z0-9-]{1,180}$~', $compareSlug) ? dbRow('SELECT b.*,c.name category_name FROM brands b LEFT JOIN categories c ON c.id=b.category_id WHERE b.slug=? AND b.is_active=1 AND b.id<>?', [$compareSlug, $brand['id']]) : null;
    $others = dbRows('SELECT slug,name,category_id FROM brands WHERE is_active=1 AND id<>? ORDER BY name', [$brand['id']]);
    $compareGroups = [
        'Kategori yang sama' => array_filter($others, fn ($o) => $o['category_id'] !== null && (int) $o['category_id'] === (int) $brand['category_id']),
        'Kategori lain' => array_filter($others, fn ($o) => $o['category_id'] === null || (int) $o['category_id'] !== (int) $brand['category_id']),
    ];
    $compareRows = fn (array $b): array => [
        'Kategori' => $b['category_name'] ?? '',
        'Jenis kemitraan' => brandType($b),
        'Kisaran modal' => $moneyOf($b),
        'Biaya franchise' => $feeOf($b),
        'Royalti / biaya berulang' => (string) $b['royalty_fee_text'],
        'Estimasi BEP' => brandBep($b),
        'Berdiri sejak' => (string) $b['year_established'],
        'Total gerai' => $outletsOf($b),
        'Luas tempat minimum' => $sqmOf($b),
    ];
    $total = count($gallery);
    ?>
    <header class="brand-head">
        <span class="brand-head-logo"><?php brandImage($brand); ?></span>
        <div class="brand-head-text">
            <h1><?= e($title) ?></h1>
            <p class="brand-head-meta">
                <?php if ($brand['outlet_count'] !== null): ?><span>Total gerai <b>(<?= e($outletsOf($brand)) ?>)</b></span><?php endif; ?>
                <?php if ($brand['category_active']): ?><a href="<?= e(url('kategori/' . $brand['category_slug'] . '/')) ?>"><?= e($brand['category_name']) ?></a><?php endif; ?>
            </p>
            <?php if ($brand['tagline']): ?><p class="brand-head-tagline"><?= e($brand['tagline']) ?></p><?php endif; ?>
            <?php if ($notFranchise): ?><p class="brand-notice" role="note"><strong><?= e($brand['name']) ?> tidak membuka franchise.</strong> Waspadai penawaran yang mengatasnamakan brand ini.</p><?php endif; ?>
        </div>
        <button type="button" class="btn-outline share-button" data-share hidden><?= icon('share') ?><span>Bagikan</span></button>
    </header>

    <?php // Only real photos get a slot; the grid shape follows how many exist instead of showing empty frames. ?>
    <div class="brand-gallery gallery-count-<?= max(1, min(5, $total)) ?>">
        <?php if ($total): ?>
            <a class="gallery-item" href="<?= e(getImageUrl($gallery[0]['image'])) ?>" target="_blank" rel="noopener"><?= imageTag($gallery[0]['image'], 'Foto ' . $brand['name'] . ' 1 dari ' . $total, true) ?></a>
        <?php else: ?>
            <div class="gallery-item gallery-cover"><?php brandCover($brand, '', true); ?></div>
        <?php endif; ?>
        <?php for ($i = 1; $i <= 4 && isset($gallery[$i]); $i++): ?>
            <a class="gallery-item" href="<?= e(getImageUrl($gallery[$i]['image'])) ?>" target="_blank" rel="noopener"><?= imageTag($gallery[$i]['image'], 'Foto ' . $brand['name'] . ' ' . ($i + 1) . ' dari ' . $total) ?></a>
        <?php endfor; ?>
    </div>
    <?php if ($total > 5): ?>
        <details class="gallery-more">
            <summary>Lihat semua <?= $total ?> foto</summary>
            <div class="gallery-rest">
                <?php foreach (array_slice($gallery, 5) as $i => $photo): ?>
                    <a class="gallery-item" href="<?= e(getImageUrl($photo['image'])) ?>" target="_blank" rel="noopener"><?= imageTag($photo['image'], 'Foto ' . $brand['name'] . ' ' . ($i + 6) . ' dari ' . $total) ?></a>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>

    <nav class="brand-tabs" data-tabs aria-label="Isi profil brand">
        <a href="#tentang" data-tab="tentang"><?= icon('info') ?><span>Tentang bisnis</span></a>
        <a href="#detail" data-tab="detail"><?= icon('file') ?><span>Detail bisnis</span></a>
        <a href="#finansial" data-tab="finansial"><?= icon('wallet') ?><span>Analisis finansial</span></a>
        <a href="#perbandingan" data-tab="perbandingan"><?= icon('compare') ?><span>Perbandingan bisnis</span></a>
    </nav>

    <div class="tab-panels">
        <section class="tab-panel" id="tentang">
            <?= $card('info', 'Informasi dasar', 'Data penting untuk memahami struktur dan skala bisnis.', $tiles($basics, '', true)) ?>
            <?php if ($brand['content'] || $brand['description']): ?>
                <?= $card('file', 'Deskripsi bisnis', 'Konsep, produk, dan cara kerja brand ini.', '<div class="prose">' . ($brand['content'] ? safeHtml($brand['content']) : nl2br(e($brand['description']))) . '</div>') ?>
            <?php endif; ?>
            <?= $sectionCard('advantages', 'check', 'Keunggulan utama', 'Alasan brand ini dipertimbangkan calon mitra.') ?>
            <?= $sectionCard('audience', 'users', 'Cocok untuk siapa', 'Profil calon mitra yang sesuai dengan skema ini.') ?>
            <div class="ask-card">
                <div>
                    <p class="ask-kicker">Kenali lebih lanjut</p>
                    <h2>Seputar <mark><?= e($brand['name']) ?></mark></h2>
                    <p><?= $notFranchise ? 'Brand ini tidak membuka kemitraan. Lihat brand di kategori yang sama yang membuka program franchise atau kemitraan.' : 'Isi formulir singkat untuk menanyakan paket, biaya terbaru, dan kebutuhan lokasi brand ini.' ?></p>
                </div>
                <?php if ($notFranchise): ?>
                    <a class="btn-primary" href="<?= e(url('kategori/' . $brand['category_slug'] . '/')) ?>">Lihat brand serupa yang buka kemitraan</a>
                <?php else: ?>
                    <a class="btn-primary" href="<?= e($formUrl) ?>">Minta info kemitraan</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="tab-panel" id="detail">
            <?php
            $modelBody = '';
            foreach (['Model bisnis' => $brand['business_model'], 'Legalitas dan pengelola' => $brand['legal_status']] as $label => $text) {
                if (trim((string) $text) !== '') {
                    $modelBody .= '<div><dt>' . e($label) . '</dt><dd>' . nl2br(e($text)) . '</dd></div>';
                }
            }
            $detail = ($modelBody !== '' ? $card('briefcase', 'Model bisnis dan legalitas', 'Bentuk kerja sama dan badan usaha yang mengelola brand.', '<dl class="text-pairs">' . $modelBody . '</dl>') : '')
                . $sectionCard('facilities', 'package', 'Fasilitas dari brand', 'Yang Anda terima saat bergabung.')
                . $sectionCard('requirements', 'file', 'Syarat menjadi mitra', 'Kriteria dan dokumen yang diminta brand.')
                . $sectionCard('location', 'pin', 'Lokasi dan kebutuhan tempat', 'Kriteria lokasi dan luas gerai.')
                . $sectionCard('registration', 'list', 'Cara daftar', 'Langkah dari pengajuan sampai gerai beroperasi.');
            echo $detail !== '' ? $detail : $card('file', 'Detail bisnis', 'Fasilitas, syarat, lokasi, dan cara daftar.', '<p class="empty-note">Rincian fasilitas, syarat, dan cara daftar brand ini belum kami terima. <a href="' . e($formUrl) . '">Minta info kemitraan</a> untuk menanyakannya langsung.</p>');
            ?>
        </section>

        <section class="tab-panel" id="finansial">
            <?= $card('wallet', 'Estimasi modal dan biaya', 'Angka yang dipublikasikan brand atau sumber resminya.', $tiles($money, 'money-tiles') . '<p class="finance-note">Angka bisa berbeda menurut paket dan lokasi. Konfirmasikan biaya dan cakupan paket kepada brand sebelum mengambil keputusan.</p>' . (preg_match('~^https?://~i', $officialSource) ? '<a class="text-link" href="' . e($officialSource) . '" target="_blank" rel="noopener">Lihat sumber resmi</a>' : '')) ?>
            <?= $sectionCard('packages', 'package', 'Paket kemitraan', 'Pilihan paket dan komponen yang termasuk.') ?>
            <?= $sectionCard('risks', 'alert', 'Pertimbangan dan risiko', 'Hal yang perlu dicek sebelum memutuskan.') ?>
            <?= $sectionCard('sources', 'link', 'Sumber data', 'Asal informasi di halaman ini.') ?>
        </section>

        <section class="tab-panel" id="perbandingan">
            <?php ob_start(); ?>
            <div class="compare-pick">
                <div class="compare-slot">
                    <span class="compare-logo"><?php brandImage($brand); ?></span>
                    <span><small>Brand ini</small><strong><?= e($brand['name']) ?></strong></span>
                </div>
                <span class="compare-vs" aria-hidden="true">VS</span>
                <form class="compare-slot compare-form" method="get" action="<?= e(brandUrl($brand)) ?>#perbandingan">
                    <label for="compareSelect">Pilih brand pembanding</label>
                    <span class="compare-controls">
                        <select id="compareSelect" name="banding" required>
                            <option value="">Pilih brand</option>
                            <?php foreach ($compareGroups as $groupLabel => $items): if (!$items) continue; ?>
                                <optgroup label="<?= e($groupLabel) ?>">
                                    <?php foreach ($items as $o): ?><option value="<?= e($o['slug']) ?>"<?= $compare && $compare['slug'] === $o['slug'] ? ' selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn-primary" type="submit">Bandingkan</button>
                    </span>
                </form>
            </div>
            <?php if ($compare):
                $left = $compareRows($brand);
                $right = $compareRows($compare);
                // Rows neither brand has published are dropped from the table and named in the note under it.
                $blankBoth = array_keys(array_filter($left, fn ($value, $label) => $value === '' && $right[$label] === '', ARRAY_FILTER_USE_BOTH));
                $left = array_diff_key($left, array_flip($blankBoth));
                ?>
                <div class="sf-table-wrap compare-table">
                    <table class="sf-table">
                        <caption class="sr-only">Perbandingan <?= e($brand['name']) ?> dan <?= e($compare['name']) ?></caption>
                        <thead><tr><th scope="col">Aspek</th><th scope="col"><?= e($brand['name']) ?></th><th scope="col"><a href="<?= e(brandUrl($compare)) ?>"><?= e($compare['name']) ?></a></th></tr></thead>
                        <tbody>
                            <?php foreach ($left as $label => $value): ?>
                                <tr><th scope="row"><?= e($label) ?></th><td><?= e($value !== '' ? $value : '-') ?></td><td><?= e($right[$label] !== '' ? $right[$label] : '-') ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="finance-note">Data dari profil masing-masing brand. Tanda "-" berarti brand tersebut belum mempublikasikan angkanya.<?php if ($blankBoth): ?> Belum dipublikasikan kedua brand: <?= e(mb_strtolower(implode(', ', $blankBoth))) ?>.<?php endif; ?></p>
            <?php elseif ($compareSlug !== ''): ?>
                <p class="empty-note" role="status">Brand pembanding tidak ditemukan. Pilih brand lain dari daftar.</p>
            <?php else: ?>
                <p class="empty-note">Pilih satu brand untuk melihat modal, biaya, BEP, dan jumlah gerai secara berdampingan.</p>
            <?php endif; ?>
            <?= $card('compare', 'Perbandingan bisnis', 'Bandingkan ' . $brand['name'] . ' dengan brand lain, dimulai dari kategori yang sama.', (string) ob_get_clean()) ?>
        </section>
    </div>

    <div class="price-bar" role="region" aria-label="Ringkasan modal <?= e($brand['name']) ?>">
        <span class="price-bar-logo"><?php brandImage($brand); ?></span>
        <span class="price-bar-name"><strong><?= e($brand['name']) ?></strong><?php if ($stamp !== ''): ?><small><?= e($stamp) ?></small><?php endif; ?></span>
        <span class="price-bar-value">
            <span class="price-label">Kisaran modal</span>
            <strong class="v-long"><?= e($hasMoney ? $moneyOf($brand) : ($notFranchise ? 'Tidak membuka kemitraan' : 'Belum ada data')) ?></strong>
            <strong class="v-short"><?= e($hasMoney ? moneyShort($brand['investment_min'], $brand['investment_max']) : ($notFranchise ? 'Tidak membuka kemitraan' : 'Belum ada data')) ?></strong>
        </span>
        <span class="price-bar-actions">
            <?php if ($notFranchise): ?>
                <a class="btn-primary" href="<?= e(url('kategori/' . $brand['category_slug'] . '/')) ?>">Lihat brand serupa</a>
            <?php else: ?>
                <?php if ($hasWhatsapp): ?>
                    <a class="btn-outline price-bar-wa" href="<?= e(url('whatsapp/?brand=' . $brand['id'] . '&ask=Info+Kemitraan')) ?>" data-whatsapp data-brand="<?= e($brand['name']) ?>" target="_blank" rel="nofollow noopener" aria-label="Chat WhatsApp soal <?= e($brand['name']) ?>">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.17-1.5A9.92 9.92 0 1 0 12.04 2Zm0 18.13a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.07.89.9-2.98-.2-.31a8.22 8.22 0 1 1 6.86 3.73Zm4.51-6.15c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.56.12-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06a6.7 6.7 0 0 1-1.98-1.22 7.43 7.43 0 0 1-1.37-1.7c-.14-.25 0-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.44-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.42h-.48a.92.92 0 0 0-.66.31 2.78 2.78 0 0 0-.87 2.07 4.83 4.83 0 0 0 1.01 2.57 11.06 11.06 0 0 0 4.24 3.75c.59.25 1.05.4 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.46-.6 1.67-1.18.2-.58.2-1.07.14-1.18-.06-.1-.22-.16-.47-.29Z"/></svg>
                        <span class="price-bar-wa-label">WhatsApp</span>
                    </a>
                <?php endif; ?>
                <a class="btn-primary" href="<?= e($formUrl) ?>">Minta info</a>
            <?php endif; ?>
        </span>
    </div>

    <?php if ($faqs): ?>
        <section class="page-section" id="tanya-jawab">
            <h2>Tanya jawab</h2>
            <?php schema(['@type' => 'FAQPage', 'mainEntity' => array_map(function ($faq) {
                return ['@type' => 'Question', 'name' => $faq['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']]];
            }, $faqs)]); ?>
            <div class="faq-list">
                <?php foreach ($faqs as $faq): ?>
                    <details><summary><?= e($faq['question']) ?></summary><p><?= nl2br(e($faq['answer'])) ?></p></details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($related): ?>
        <section class="page-section" id="brand-terkait">
            <h2 class="title-mark">Rekomendasi brand serupa</h2>
            <?php brandCards($related); ?>
        </section>
    <?php endif;
    articleLinks(dbRows('SELECT * FROM blogs WHERE ' . blogLiveWhere() . ' AND (brand_id=? OR category_id=?) ORDER BY ' . blogOrderBy() . ' LIMIT 5', [$brand['id'], $brand['category_id']]));
    cta($brand);
    ?>
    <script>dataLayer.push(<?= jsonValue(['event' => 'view_brand', 'brand' => $brand['name'], 'brand_id' => $brand['id'], 'page_path' => $path]) ?>);</script>
    <?php
    pageFoot();
    exit;
}
if (preg_match('~^/kategori/([a-z0-9-]+)/$~', $path, $match)) {
    $category = dbRow('SELECT * FROM categories WHERE slug=? AND is_active=1', [$match[1]]);
    if (!$category) {
        failPage();
    }
    $brands = getBrands($category['id']);
    $title = 'Franchise ' . $category['name'];
    $range = dbRow('SELECT MIN(investment_min) low,MAX(COALESCE(investment_max,investment_min)) high FROM brands WHERE is_active=1 AND category_id=?', [$category['id']]);
    $count = count($brands);
    $seoTitle = $title . ' ' . date('Y') . ($count ? ': ' . $count . ' Brand dan Kisaran Modal' : '');
    $seoDescription = $count
        ? $count . ' brand franchise ' . $category['name'] . ($range['low'] !== null ? ' dengan modal mulai ' . moneyWords($range['low']) : '') . '. Bandingkan biaya, BEP, jumlah gerai, dan syarat kemitraan tiap brand sebelum menghubungi pemiliknya.'
        : 'Daftar brand franchise ' . $category['name'] . ' beserta kisaran modal dan syarat kemitraannya.';
    pageHead(seoText($category['seo_title'] ?: $seoTitle), clipText(seoText($category['meta_description'] ?: $seoDescription)), $path, (bool) $category['is_indexable']);
    brandListSchema($brands, $title);
    breadcrumbs([$category['name'] => $path]);
    ?>
    <header class="page-intro">
        <h1><?= e($title) ?></h1>
        <?php if ($category['description']): ?><div class="prose"><?= safeHtml($category['description']) ?></div><?php endif; ?>
    </header>
    <?php
    if ($brands) {
        brandCards($brands);
    } else {
        echo '<div class="empty-state"><p>Informasi brand kategori ini sedang disiapkan.</p><a class="text-link" href="' . e(url('/#brands')) . '">Lihat kategori lain</a></div>';
    }
    if ($range['low'] !== null || $category['context']): ?>
        <section class="page-section detail-panel prose">
            <?php if ($range['low'] !== null): ?>
                <h2>Kisaran modal kategori</h2>
                <p><strong><?= e(moneyRange($range['low'], $range['high'])) ?></strong> berdasarkan data brand yang tersedia. Konfirmasikan harga paket langsung kepada brand.</p>
            <?php endif; ?>
            <?php if ($category['context']): ?><p><?= nl2br(e($category['context'])) ?></p><?php endif; ?>
        </section>
    <?php endif;
    articleLinks(dbRows('SELECT * FROM blogs WHERE category_id=? AND ' . blogLiveWhere() . ' ORDER BY ' . blogOrderBy() . ' LIMIT 5', [$category['id']]));
    cta();
    pageFoot();
    exit;
}
if (preg_match('~^/modal/([a-z0-9-]+)/$~', $path, $match) && isset(budgets()[$match[1]])) {
    $brands = budgetBrands($match[1]);
    if (!$brands) {
        failPage();
    }
    $title = 'Franchise Modal ' . budgets()[$match[1]][0];
    pageHead(
        $title . ' ' . date('Y') . ': ' . count($brands) . ' Pilihan Brand',
        clipText(count($brands) . ' brand franchise dengan modal awal ' . budgets()[$match[1]][0] . '. Lihat kisaran modal, jenis kemitraan, BEP, dan syarat tiap brand dalam satu daftar.'),
        $path,
        count($brands) >= 3
    );
    brandListSchema($brands, $title);
    breadcrumbs([$title => $path]);
    ?>
    <header class="page-intro">
        <h1><?= e($title) ?></h1>
        <p>Telusuri brand dengan modal awal dalam kisaran ini. Cek cakupan paket dan biaya operasional pada profil brand.</p>
    </header>
    <?php brandCards($brands); ?>
    <section class="page-section detail-panel prose">
        <h2>Memahami kisaran modal</h2>
        <p>Brand dikelompokkan berdasarkan angka investasi terendah yang tercatat. Kebutuhan total bisa lebih besar, tergantung paket, lokasi, sewa, dan modal kerja.</p>
    </section>
    <?php
    cta();
    pageFoot();
    exit;
}
if (preg_match('~^/artikel/([a-z0-9-]+)/$~', $path, $match)) {
    $_GET['slug'] = $match[1];
    require __DIR__ . '/blog.php';
    exit;
}
if (preg_match('~^/bandingkan/([a-z0-9-]+)/$~', $path, $match)) {
    $comparison = dbRow('SELECT * FROM comparisons WHERE slug=? AND is_active=1', [$match[1]]);
    if (!$comparison) {
        failPage();
    }
    $a = dbRow('SELECT * FROM brands WHERE id=? AND is_active=1', [$comparison['brand_a_id']]);
    $b = dbRow('SELECT * FROM brands WHERE id=? AND is_active=1', [$comparison['brand_b_id']]);
    if (!$a || !$b) {
        failPage();
    }
    $title = $a['name'] . ' vs ' . $b['name'];
    $index = (bool) $comparison['is_indexable'] && trim($comparison['intro'] ?? '') !== '' && trim($comparison['analysis'] ?? '') !== '';
    pageHead(seoText($comparison['seo_title'] ?: $title), seoText($comparison['meta_description'] ?: 'Perbandingan informasi ' . $title), $path, $index);
    breadcrumbs([$title => $path]);
    $categoryNames = array_column(getCategories(false), 'name', 'id');
    $fields = ['category_id' => 'Kategori', 'investment' => 'Modal', 'business_model' => 'Model bisnis', 'royalty_fee_text' => 'Royalti', 'bep' => 'Estimasi balik modal', 'minimum_space_sqm' => 'Luas minimum (m²)'];
    ?>
    <header class="page-intro">
        <h1><?= e($title) ?></h1>
        <?php if ($comparison['intro']): ?><p><?= nl2br(e($comparison['intro'])) ?></p><?php endif; ?>
    </header>
    <div class="sf-table-wrap">
        <table class="sf-table">
            <thead><tr><th scope="col">Informasi</th><th scope="col"><a href="<?= e(brandUrl($a)) ?>"><?= e($a['name']) ?></a></th><th scope="col"><a href="<?= e(brandUrl($b)) ?>"><?= e($b['name']) ?></a></th></tr></thead>
            <tbody>
                <?php foreach ($fields as $key => $label): ?>
                    <tr><th scope="row"><?= e($label) ?></th>
                    <?php foreach ([$a, $b] as $brand):
                        $values = [
                            'investment' => moneyRange($brand['investment_min'], $brand['investment_max']),
                            'bep' => moneyRange($brand['estimated_bep_min_months'], $brand['estimated_bep_max_months'], 'bulan'),
                            'category_id' => $categoryNames[$brand['category_id']] ?? '',
                        ];
                        $value = $values[$key] ?? $brand[$key] ?? '';
                        ?><td><?= e($value !== '' ? $value : 'Belum tersedia') ?></td>
                    <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($comparison['analysis']): ?>
        <section class="page-section detail-panel prose"><h2>Pertimbangan</h2><p><?= nl2br(e($comparison['analysis'])) ?></p></section>
    <?php endif;
    cta();
    pageFoot();
    exit;
}
$page = dbRow('SELECT * FROM pages WHERE slug=? AND is_active=1', [trim($path, '/')]);
if ($page && $page['slug'] === 'tentang-kami') {
    $siteName = getSetting('site_name', 'Seputar Franchise');
    // Live counts only, so the numbers on this page always match the directory.
    $stats = dbRow('SELECT COUNT(*) brands, SUM(investment_min IS NOT NULL OR investment_max IS NOT NULL) priced, SUM(last_verified_at IS NOT NULL) verified FROM brands WHERE is_active=1');
    $cats = dbRows('SELECT c.name,c.slug,COUNT(b.id) n FROM categories c LEFT JOIN brands b ON b.category_id=c.id AND b.is_active=1 WHERE c.is_active=1 GROUP BY c.id HAVING n>0 ORDER BY c.sort_order,c.name');
    $sample = dbRow("SELECT slug,name FROM brands WHERE is_active=1 AND last_verified_at IS NOT NULL AND official_source_url<>'' ORDER BY last_verified_at DESC LIMIT 1");
    $description = 'Seputar Franchise adalah direktori franchise Indonesia: ' . (int) $stats['brands'] . ' brand di ' . count($cats) . ' kategori, lengkap dengan kisaran modal, model kemitraan, dan sumber datanya.';
    pageHead(seoText($page['seo_title'] ?: 'Tentang Seputar Franchise: Cara Kami Menyusun Data Franchise'), clipText($page['meta_description'] ?: $description), $path, (bool) $page['is_indexable']);
    schema(['@type' => 'AboutPage', 'name' => $page['title'], 'url' => url($path), 'description' => clipText($description), 'inLanguage' => 'id-ID',
        'mainEntity' => ['@type' => 'Organization', 'name' => $siteName, 'url' => url('/'), 'logo' => url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-site-icon-512x512.png')]]);
    breadcrumbs([$page['title'] => $path]);
    ?>
    <header class="about-hero">
        <div>
            <h1>Tentang <?= e($siteName) ?></h1>
            <div class="about-lead"><?= nl2br(e($page['content'])) ?></div>
        </div>
        <dl class="about-stats">
            <div><dt>Brand dalam direktori</dt><dd><?= (int) $stats['brands'] ?></dd></div>
            <div><dt>Kategori usaha</dt><dd><?= count($cats) ?></dd></div>
            <div><dt>Brand dengan kisaran modal</dt><dd><?= (int) $stats['priced'] ?></dd></div>
        </dl>
    </header>

    <section class="about-block">
        <h2>Cara kami menyusun data</h2>
        <div class="about-cols">
            <div class="prose">
                <p>Angka modal, biaya franchise, dan royalti kami ambil dari halaman kemitraan resmi brand, brosur yang dibagikan pemilik brand, atau liputan media yang mengutip pemiliknya. Kalau sebuah angka tidak bisa kami temukan, kolomnya kami tulis <strong>Belum ada data</strong>. Kami tidak mengisinya dengan perkiraan.</p>
                <p>Setiap profil brand mencantumkan tanggal terakhir data diperiksa dan tautan sumbernya bila tersedia. Biaya kemitraan sering berubah, jadi tanggal itu menjadi patokan seberapa baru informasinya.</p>
            </div>
            <ol class="about-steps">
                <li><strong>Cari sumber resmi.</strong> Halaman kemitraan, brosur, atau pernyataan pemilik brand.</li>
                <li><strong>Catat apa adanya.</strong> Modal, fee, royalti, BEP, luas tempat, dan jumlah gerai sesuai sumber.</li>
                <li><strong>Tandai tanggalnya.</strong> Tanggal pemeriksaan tampil di profil<?= $sample ? ', misalnya di <a href="' . e(url('franchise/' . $sample['slug'] . '/')) . '">profil ' . e($sample['name']) . '</a>' : '' ?>.</li>
            </ol>
        </div>
    </section>

    <section class="about-block about-split">
        <div>
            <h2>Yang kami lakukan</h2>
            <ul class="about-list is-yes">
                <li>Merangkum modal, model kemitraan, dan syarat tiap brand dalam satu format.</li>
                <li>Membantu Anda membandingkan dua brand lewat tab Perbandingan di halaman brand.</li>
                <li>Meneruskan permintaan info Anda supaya bisa ditindaklanjuti.</li>
            </ul>
        </div>
        <div>
            <h2>Yang tidak kami lakukan</h2>
            <ul class="about-list is-no">
                <li>Kami bukan pemilik brand dan tidak menjual kemitraan atas nama mereka.</li>
                <li>Kami tidak menjamin keuntungan atau BEP. Angka BEP adalah estimasi dari sumbernya.</li>
                <li>Perjanjian dan pembayaran selalu dilakukan langsung dengan pemilik brand.</li>
            </ul>
        </div>
    </section>

    <section class="about-block">
        <h2>Jelajahi per kategori</h2>
        <ul class="about-cats">
            <?php foreach ($cats as $cat): ?>
                <li><a href="<?= e(url('kategori/' . $cat['slug'] . '/')) ?>"><span><?= e($cat['name']) ?></span><small><?= (int) $cat['n'] ?> brand</small></a></li>
            <?php endforeach; ?>
        </ul>
        <p class="about-more"><a class="text-link" href="<?= e(url('artikel/')) ?>">Baca panduan sebelum membeli franchise</a></p>
    </section>

    <section class="about-block about-fix">
        <h2>Menemukan data yang keliru?</h2>
        <p>Jika Anda pemilik brand atau menemukan angka yang sudah berubah, kirimkan sumber terbarunya. Kami perbarui profilnya dan mengganti tanggal pemeriksaannya.</p>
        <?php if (getSetting('whatsapp_number')): ?><a class="btn-outline" data-whatsapp href="<?= e(url('whatsapp/')) ?>" target="_blank" rel="nofollow noopener">Kirim koreksi lewat WhatsApp</a><?php endif; ?>
    </section>
    <?php
    cta();
    pageFoot();
    exit;
}
if ($page) {
    pageHead(seoText($page['seo_title'] ?: $page['title']), $page['meta_description'] ?: mb_substr(strip_tags($page['content'] ?? ''), 0, 155), $path, (bool) $page['is_indexable']);
    breadcrumbs([$page['title'] => $path]);
    echo '<header class="page-intro"><h1>' . e($page['title']) . '</h1></header><div class="sf-content prose">' . nl2br(e($page['content'])) . '</div>';
    pageFoot();
    exit;
}
failPage();

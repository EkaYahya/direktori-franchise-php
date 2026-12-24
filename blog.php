<?php
require_once __DIR__ . '/includes/platform.php';
if (pathOnly() === '/blog.php') {
    captureAttribution();
    $legacy = input($_GET, 'slug', 255);
    $query = $_GET;
    unset($query['slug']);
    redirectTo(($legacy ? '/artikel/' . slugify($legacy) . '/' : '/artikel/') . ($query ? '?' . http_build_query($query) : ''));
}

$slug = input($_GET, 'slug', 255);
if (pathOnly() === '/artikel/' && $slug !== '') {
    redirectTo('/artikel/' . slugify($slug) . '/');
}

$siteName = getSetting('site_name', 'Seputar Franchise');
$blog = $slug !== '' ? getBlogBySlug($slug) : null;
if ($slug !== '' && (!$blog || !blogIsLive($blog))) {
    failPage();
}

if ($blog):
    $path = '/artikel/' . $blog['slug'] . '/';
    $description = clipText($blog['meta_description'] ?: strip_tags($blog['excerpt'] ?: $blog['content']));
    $ogImage = $blog['image'] ? getImageUrl($blog['image']) : url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-og-1200x630.jpg');
    pageHead(seoText($blog['seo_title'] ?: $blog['title'] . ' | ' . $siteName), $description, $path, (bool) $blog['is_indexable'], $ogImage, 'article');
    $publisher = ['@type' => 'Organization', 'name' => $siteName, 'url' => url('/'), 'logo' => ['@type' => 'ImageObject', 'url' => url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-site-icon-512x512.png')]];
    // A generic "Admin" byline is credited to the site itself rather than shown as a person.
    $author = in_array(mb_strtolower(trim((string) $blog['author'])), ['', 'admin'], true) ? $publisher : ['@type' => 'Person', 'name' => $blog['author']];
    $schema = ['@type' => 'Article', 'headline' => $blog['title'], 'description' => $description, 'image' => $ogImage, 'datePublished' => date('c', strtotime(blogPublishedAt($blog))), 'author' => $author, 'publisher' => $publisher, 'mainEntityOfPage' => articleUrl($blog), 'inLanguage' => 'id-ID'];
    // A scheduled article is usually saved before it goes live; an edit date before publication is not shown.
    if ($blog['updated_at'] && strtotime($blog['updated_at']) <= strtotime(blogPublishedAt($blog))) {
        $blog['updated_at'] = null;
    }
    if ($blog['updated_at']) {
        $schema['dateModified'] = date('c', strtotime($blog['updated_at']));
    }
    schema($schema);
    breadcrumbs(['Artikel' => '/artikel/', $blog['title'] => $path]);
    ?>
    <article class="article-detail">
        <header class="page-intro">
            <h1><?= e($blog['title']) ?></h1>
            <?php articleMeta($blog); ?>
        </header>
        <?php if ($blog['image']): ?><figure class="article-cover"><?= imageTag($blog['image'], $blog['title'], true) ?></figure><?php endif; ?>
        <?php // Root-relative links in article HTML (/franchise/x/) resolve against BASE_URL, so they work in a subfolder install too. ?>
        <div class="sf-content prose"><?= strpos($blog['content'], '<') !== false ? safeHtml(preg_replace('~href="/(?!/)~', 'href="' . rtrim(url('/'), '/') . '/', $blog['content'])) : nl2br(e($blog['content'])) ?></div>
        <?php if ($blog['updated_at']): ?>
            <p class="updated-date">Diperbarui <time datetime="<?= date('Y-m-d', strtotime($blog['updated_at'])) ?>"><?= date('d M Y', strtotime($blog['updated_at'])) ?></time></p>
        <?php endif; ?>
    </article>
    <?php
    $relatedBrand = $blog['brand_id'] ? dbRow('SELECT b.*,c.name category_name FROM brands b LEFT JOIN categories c ON c.id=b.category_id WHERE b.id=? AND b.is_active=1', [$blog['brand_id']]) : null;
    if ($relatedBrand): ?>
        <section class="page-section">
            <h2>Brand dalam artikel ini</h2>
            <?php brandCards([$relatedBrand]); ?>
        </section>
    <?php endif;
    if ($blog['category_id']) {
        $category = getCategoryById($blog['category_id']);
        if ($category && $category['is_active']) {
            echo '<p class="page-section"><a class="text-link" href="' . e(url('kategori/' . $category['slug'] . '/')) . '">Jelajahi kategori ' . e($category['name']) . '</a></p>';
        }
    }
    articleLinks(dbRows('SELECT * FROM blogs WHERE ' . blogLiveWhere() . ' AND id<>? ORDER BY ' . blogOrderBy() . ' LIMIT 3', [$blog['id']]));
    cta($relatedBrand);
else:
    $blogs = getBlogs(true);
    pageHead('Artikel Franchise: Panduan Modal, BEP, dan Legalitas | ' . $siteName, 'Panduan sebelum membeli franchise: cara menghitung BEP, membedakan biaya franchise dan royalti, mengecek legalitas waralaba, dan daftar brand per kategori.', '/artikel/');
    breadcrumbs(['Artikel' => '/artikel/']);
    ?>
    <header class="page-intro"><h1>Artikel franchise</h1><p>Panduan memilih brand, menghitung modal, dan mempersiapkan kemitraan.</p></header>
    <?php if ($blogs): ?>
        <?php articleCards($blogs); ?>
    <?php else: ?>
        <div class="empty-state"><h2>Belum ada artikel</h2><p>Anda bisa melihat daftar brand sambil menunggu artikel baru.</p><a class="text-link" href="<?= e(url('/#brands')) ?>">Jelajahi brand</a></div>
    <?php endif; ?>
<?php
endif;
pageFoot();

<?php
/** Admin icons: one consistent stroke set, picked per menu item for what the page manages. */
function adminIcon(string $name): string {
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'store' => '<path d="M4 10v10h16V10"/><path d="M3 4h18l-1.5 6a2.5 2.5 0 0 1-5 0 2.5 2.5 0 0 1-5 0 2.5 2.5 0 0 1-5 0Z"/><path d="M10 20v-5h4v5"/>',
        'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
        'article' => '<path d="M6 3h9l4 4v14H6Z"/><path d="M15 3v4h4"/><path d="M9 12h7M9 16h7"/>',
        'quote' => '<path d="M4 5h16v11H9l-5 4Z"/>',
        'steps' => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1.5"/><circle cx="4.5" cy="12" r="1.5"/><circle cx="4.5" cy="18" r="1.5"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'leads' => '<path d="M4 4h16v12H4Z"/><path d="m4 5 8 6 8-6"/><path d="M8 20h8"/>',
        'redirect' => '<path d="M4 12h12"/><path d="m12 6 6 6-6 6"/><path d="M20 4v16"/>',
        'page' => '<path d="M5 3h14v18H5Z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'compare' => '<path d="M8 3v18M16 3v18"/><path d="m4 8 4-4 4 4M12 16l4 4 4-4"/>',
        'faq' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .8-1 1.5V14"/><path d="M12 17.5h.01"/>',
        'hero' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M7 14h6"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'external' => '<path d="M14 4h6v6"/><path d="M20 4 11 13"/><path d="M18 14v6H4V6h6"/>',
        'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
        'lock' => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
    ];
    return '<svg class="admin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

function adminHeader($pageTitle='Dashboard', $activeNav='dashboard') {
    $admin = currentAdmin();
    $base  = BASE_URL;
    $groups = [
        'Utama' => ['dashboard' => ['Dashboard', 'dashboard.php', 'dashboard'], 'leads' => ['Leads CRM', 'leads.php', 'leads']],
        'Konten' => [
            'brands' => ['Brand franchise', 'brands.php', 'store'],
            'categories' => ['Kategori', 'categories.php', 'folder'],
            'blogs' => ['Blog dan artikel', 'blogs.php', 'article'],
            'comparisons' => ['Perbandingan', 'comparisons.php', 'compare'],
            'pages' => ['Halaman informasi', 'pages.php', 'page'],
            'testimonials' => ['Testimoni', 'testimonials.php', 'quote'],
            'steps' => ['Cara bergabung', 'steps.php', 'steps'],
            'stats' => ['Statistik', 'stats.php', 'chart'],
        ],
        'Tampilan dan sistem' => [
            'hero' => ['Hero dan konten', 'hero.php', 'hero'],
            'redirects' => ['Redirect lama', 'redirects.php', 'redirect'],
            'settings' => ['Pengaturan', 'settings.php', 'settings'],
        ],
    ];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?> | CMS SeputarFranchise</title>
<meta name="robots" content="noindex,nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= $base ?>/assets/css/admin.css?v=<?= (int) @filemtime(__DIR__ . '/../../assets/css/admin.css') ?>">
<link rel="icon" href="<?= $base ?>/assets/seputarfranchise-id-website-kit/04-favicon/favicon.ico">
</head>
<body>
<div class="admin-layout">
<aside class="admin-sidebar" id="adminSidebar" aria-label="Menu admin">
  <div class="sidebar-brand">
    <a href="<?= $base ?>/admin/dashboard.php"><img src="<?= $base ?>/assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-logo-header.webp" alt="SeputarFranchise.id CMS, ke dashboard" width="900" height="124"></a>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($groups as $label => $items): ?>
      <div class="sidebar-nav-label"><?= htmlspecialchars($label) ?></div>
      <?php foreach ($items as $key => [$text, $file, $icon]): ?>
        <a href="<?= $base ?>/admin/<?= $file ?>"<?= $activeNav === $key ? ' class="active" aria-current="page"' : '' ?>><?= adminIcon($icon) ?><?= htmlspecialchars($text) ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <form method="post" action="<?= $base ?>/admin/logout.php"><?= csrfField() ?><button class="btn btn-outline" type="submit"><?= adminIcon('logout') ?>Keluar (<?= htmlspecialchars($admin) ?>)</button></form>
  </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<main class="admin-main" id="adminMain">
  <header class="admin-topbar">
    <div class="topbar-left">
      <button id="sidebarToggle" class="menu-toggle" type="button" aria-controls="adminSidebar" aria-expanded="false"><?= adminIcon('menu') ?>Menu</button>
      <span class="topbar-title"><?= htmlspecialchars($pageTitle) ?></span>
    </div>
    <div class="topbar-right">
      <a href="<?= $base ?>/" target="_blank" rel="noopener" class="topbar-site-link" aria-label="Lihat website (tab baru)"><?= adminIcon('external') ?><span>Lihat website</span></a>
      <div class="admin-avatar" title="<?= htmlspecialchars($admin) ?>" aria-hidden="true"><?= strtoupper(substr($admin,0,1)) ?></div>
    </div>
  </header>
  <div class="admin-content">
<?php
}
function adminFooter() {
    $base = BASE_URL;
?>
  </div>
</main>
</div>
<script src="<?= $base ?>/assets/js/admin.js?v=<?= (int) @filemtime(__DIR__ . '/../../assets/js/admin.js') ?>"></script>
</body>
</html>
<?php
}

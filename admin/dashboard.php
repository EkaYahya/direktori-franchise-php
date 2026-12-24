<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/header.php';
require_once __DIR__.'/../includes/functions.php';
requireLogin();

$totalBrands  = countBrands(false);
$activeBrands = countBrands(true);
$totalCats    = countCategories();
$totalBlogs   = countBlogs(false);
$db           = getDB();
try {
    $totalLeads = (int) $db->query('SELECT COUNT(*) FROM leads')->fetchColumn();
} catch (PDOException $ex) {
    $totalLeads = null;
}
$recentBrands = $db->query("SELECT b.*, c.name as category_name FROM brands b LEFT JOIN categories c ON b.category_id=c.id ORDER BY b.created_at DESC LIMIT 8")->fetchAll();

// Numbers come straight from the database; the lead card opens the CRM where follow-up happens.
$cards = [
    ['store', $totalBrands, 'Total brand'],
    ['check', $activeBrands, 'Brand aktif tampil di situs'],
    ['folder', $totalCats, 'Kategori aktif'],
    ['article', $totalBlogs, 'Total artikel'],
];
if ($totalLeads !== null) {
    array_unshift($cards, ['leads', $totalLeads, 'Lead masuk', BASE_URL . '/admin/leads.php']);
}

adminHeader('Dashboard','dashboard');
?>
<div class="dash-stats">
  <?php foreach ($cards as $card): $tag = isset($card[3]) ? 'a' : 'div'; ?>
    <<?= $tag ?> class="dash-stat-card"<?= isset($card[3]) ? ' href="' . e($card[3]) . '"' : '' ?>>
      <div class="dash-stat-icon"><?= adminIcon($card[0]) ?></div>
      <div><div class="dash-stat-value"><?= (int) $card[1] ?></div><div class="dash-stat-label"><?= e($card[2]) ?></div></div>
    </<?= $tag ?>>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title">Aksi cepat</h2></div>
  <div class="card-body quick-actions">
    <a href="<?= BASE_URL ?>/admin/brands.php?action=add" class="btn btn-yellow"><?= adminIcon('plus') ?>Tambah brand</a>
    <a href="<?= BASE_URL ?>/admin/blogs.php?action=add" class="btn btn-outline"><?= adminIcon('plus') ?>Tambah artikel</a>
    <a href="<?= BASE_URL ?>/admin/categories.php?action=add" class="btn btn-outline"><?= adminIcon('plus') ?>Tambah kategori</a>
    <a href="<?= BASE_URL ?>/admin/leads.php" class="btn btn-outline"><?= adminIcon('leads') ?>Buka leads</a>
    <a href="<?= BASE_URL ?>/admin/settings.php" class="btn btn-outline"><?= adminIcon('settings') ?>Pengaturan</a>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Brand terbaru</h2>
    <a href="<?= BASE_URL ?>/admin/brands.php" class="btn btn-sm btn-outline">Lihat semua brand</a>
  </div>
  <?php if (empty($recentBrands)): ?>
  <div class="empty-state">
    <div class="empty-icon"><?= adminIcon('store') ?></div>
    <h3>Belum ada brand</h3>
    <p>Tambahkan brand franchise pertama supaya katalog di beranda terisi.</p>
    <a href="<?= BASE_URL ?>/admin/brands.php?action=add" class="btn btn-yellow"><?= adminIcon('plus') ?>Tambah brand</a>
  </div>
  <?php else: ?>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th scope="col">Brand</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Unggulan</th><th scope="col">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($recentBrands as $b): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:12px;">
              <?php if ($b['image']): ?>
                <img src="<?= e(getImageUrl($b['image'])) ?>" class="table-thumb" alt="" width="52" height="36" loading="lazy">
              <?php else: ?>
                <div class="table-thumb-placeholder" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($b['name'], 0, 1))) ?></div>
              <?php endif; ?>
              <div>
                <div class="cell-title"><?= e($b['name']) ?></div>
                <div style="font-size:12.5px;color:var(--muted);"><?= e(mb_substr($b['tagline']??'',0,48)) ?></div>
              </div>
            </div>
          </td>
          <td><?= $b['category_name'] ? e($b['category_name']) : '<span style="color:var(--muted)">Belum dipilih</span>' ?></td>
          <td><span class="status-badge <?= $b['is_active']?'badge-active':'badge-inactive' ?>"><?= $b['is_active']?'Aktif':'Nonaktif' ?></span></td>
          <td><?= $b['is_featured']?'<span class="status-badge badge-featured">Unggulan</span>':'<span style="color:var(--muted)">Tidak</span>' ?></td>
          <td><a href="<?= BASE_URL ?>/admin/brands.php?action=edit&id=<?= (int) $b['id'] ?>" class="btn btn-sm btn-outline" aria-label="Edit <?= e($b['name']) ?>">Edit</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php adminFooter(); ?>

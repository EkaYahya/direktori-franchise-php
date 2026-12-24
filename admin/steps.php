<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/header.php';
require_once __DIR__.'/../includes/functions.php';
requireLogin();

$db=getDB(); $action=$_GET['action']??'list'; $id=(int)($_GET['id']??0); $msg=''; $msgType='success';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $pa=$_POST['action']??'';
    if ($pa==='delete') {
        $db->prepare("DELETE FROM steps WHERE id=?")->execute([(int)$_POST['id']]);
        $msg='Langkah dihapus.'; $action='list';
    } elseif ($pa==='toggle_active') {
        $db->prepare("UPDATE steps SET is_active=NOT is_active WHERE id=?")->execute([(int)$_POST['id']]);
        header('Location: '.BASE_URL.'/admin/steps.php'); exit;
    } elseif (in_array($pa,['add','edit'])) {
        $title=trim($_POST['title']??''); $desc=trim($_POST['description']??''); $icon=trim($_POST['icon']??'&#10003;'); $order=(int)($_POST['sort_order']??0); $active=isset($_POST['is_active'])?1:0;
        if (empty($title)) { $msg='Judul langkah harus diisi.'; $msgType='danger'; $action=$pa; }
        else {
            if ($pa==='add') { $db->prepare("INSERT INTO steps (title,description,icon,sort_order,is_active) VALUES (?,?,?,?,?)")->execute([$title,$desc,$icon,$order,$active]); $msg="Langkah '$title' ditambahkan!"; }
            else { $db->prepare("UPDATE steps SET title=?,description=?,icon=?,sort_order=?,is_active=? WHERE id=?")->execute([$title,$desc,$icon,$order,$active,(int)$_POST['id']]); $msg='Langkah diperbarui!'; }
            $action='list';
        }
    }
}

$steps=getSteps(false);
$editStep=null;
if ($action==='edit'&&$id) { $stmt=$db->prepare("SELECT * FROM steps WHERE id=?"); $stmt->execute([$id]); $editStep=$stmt->fetch(); }
adminHeader('Cara Bergabung','steps');
?>
<?php if($msg): ?><div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div><?php endif; ?>

<?php if($action==='list'): ?>
<div class="page-header">
  <div class="page-header-left"><h1>Cara Bergabung</h1><p>Kelola langkah-langkah cara bergabung di website.</p></div>
  <a href="?action=add" class="btn btn-yellow">+ Tambah Langkah</a>
</div>
<div class="card">
  <div class="card-header"><span class="card-title">Daftar Langkah (<?= count($steps) ?>)</span></div>
  <?php if(empty($steps)): ?>
  <div class="empty-state"><h3>Belum ada langkah</h3><a href="?action=add" class="btn btn-yellow">+ Tambah Langkah</a></div>
  <?php else: ?>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Urutan</th><th>Icon</th><th>Judul</th><th>Deskripsi</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach($steps as $s): ?>
        <tr>
          <td><?= $s['sort_order'] ?></td>
          <td style="font-size:24px;text-align:center;"><?= e($s['icon']) ?></td>
          <td><strong><?= e($s['title']) ?></strong></td>
          <td style="color:var(--text-mid);font-size:13px;max-width:280px;"><?= e(mb_substr($s['description'],0,80)) ?>...</td>
          <td><form method="POST" style="display:inline"><?= csrfField() ?><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button type="submit" class="status-badge <?= $s['is_active']?'badge-active':'badge-inactive' ?>" style="cursor:pointer;border:none;"><?= $s['is_active']?'Aktif':'Nonaktif' ?></button></form></td>
          <td><div style="display:flex;gap:6px;">
            <a href="?action=edit&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
            <form method="POST" id="del-s-<?= $s['id'] ?>"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"></form>
            <button class="btn btn-sm btn-danger" onclick="confirmDelete('del-s-<?= $s['id'] ?>',<?= e(json_encode($s['title'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT)) ?>)">Hapus</button>
          </div></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php elseif($action==='add'||$action==='edit'): ?>
<?php $s=$editStep??[]; $isEdit=!empty($s); ?>
<div class="page-header"><div class="page-header-left"><h1><?= $isEdit?'Edit Langkah':'+ Tambah Langkah' ?></h1></div><a href="?action=list" class="btn btn-outline">&larr; Kembali</a></div>
<div class="card" style="max-width:520px;">
  <div class="card-header"><span class="card-title">Form Langkah</span></div>
  <div class="card-body">
    <form method="POST" novalidate><?= csrfField() ?>
      <input type="hidden" name="action" value="<?= $isEdit?'edit':'add' ?>">
      <?php if($isEdit): ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><?php endif; ?>
      <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Judul <span class="req">*</span></label><input type="text" name="title" class="form-control" value="<?= e($s['title']??'') ?>" placeholder="contoh: Pilih Brand Impian" required></div>
      <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Icon (Emoji)</label><input type="text" name="icon" class="form-control" value="<?= e($s['icon']??'&#10003;') ?>" maxlength="10" style="font-size:24px;max-width:80px;"></div>
      <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Deskripsi</label><textarea name="description" class="form-control" rows="4"><?= e($s['description']??'') ?></textarea></div>
      <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Urutan</label><input type="number" name="sort_order" class="form-control" value="<?= $s['sort_order']??0 ?>" style="max-width:100px;"></div>
      <div class="form-group" style="margin-bottom:24px;"><label class="form-check"><input type="checkbox" name="is_active" value="1" <?= ($s['is_active']??1)?'checked':'' ?>><span class="form-check-label">Tampilkan langkah ini</span></label></div>
      <div style="display:flex;gap:10px;"><button type="submit" class="btn btn-yellow"><?= $isEdit?'Simpan':'+ Tambah' ?></button><a href="?action=list" class="btn btn-outline">Batal</a></div>
    </form>
  </div>
</div>
<?php endif; ?>
<?php adminFooter(); ?>

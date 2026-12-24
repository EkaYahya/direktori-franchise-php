<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/header.php';
require_once __DIR__.'/../includes/functions.php';
requireLogin();

$db=getDB(); $action=$_GET['action']??'list'; $id=(int)($_GET['id']??0); $msg=''; $msgType='success';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $pa=$_POST['action']??'';
    if ($pa==='delete') {
        $tid=(int)$_POST['id'];
        $stmt=$db->prepare("SELECT photo FROM testimonials WHERE id=?"); $stmt->execute([$tid]); $t=$stmt->fetch();
        if ($t&&$t['photo']) deleteImage($t['photo']);
        $db->prepare("DELETE FROM testimonials WHERE id=?")->execute([$tid]);
        $msg='Testimoni dihapus.'; $action='list';
    } elseif ($pa==='toggle_active') {
        $db->prepare("UPDATE testimonials SET is_active=NOT is_active WHERE id=?")->execute([(int)$_POST['id']]);
        header('Location: '.BASE_URL.'/admin/testimonials.php'); exit;
    } elseif (in_array($pa,['add','edit'])) {
        $name=trim($_POST['name']??''); $biz=trim($_POST['business']??''); $city=trim($_POST['city']??'');
        $rating=min(5,max(1,(int)($_POST['rating']??5))); $content=trim($_POST['content']??''); $active=isset($_POST['is_active'])?1:0; $photo='';
        if (empty($name)||empty($content)) { $msg='Nama dan isi testimoni harus diisi.'; $msgType='danger'; $action=$pa; }
        else {
            if (!empty($_FILES['photo']['name'])) {
                $up=uploadImage($_FILES['photo'],'testimonials');
                if (isset($up['error'])) { $msg=$up['error']; $msgType='danger'; $action=$pa; }
                else $photo=$up['path'];
            }
            if ($msg==='') {
                if ($pa==='add') {
                    $db->prepare("INSERT INTO testimonials (name,photo,business,city,rating,content,is_active) VALUES (?,?,?,?,?,?,?)")->execute([$name,$photo,$biz,$city,$rating,$content,$active]);
                    $msg="Testimoni dari '$name' ditambahkan!";
                } else {
                    $tid=(int)$_POST['id'];
                    if ($photo) { $stmt=$db->prepare("SELECT photo FROM testimonials WHERE id=?"); $stmt->execute([$tid]); $ob=$stmt->fetch(); if ($ob&&$ob['photo']) deleteImage($ob['photo']); $db->prepare("UPDATE testimonials SET name=?,photo=?,business=?,city=?,rating=?,content=?,is_active=? WHERE id=?")->execute([$name,$photo,$biz,$city,$rating,$content,$active,$tid]); }
                    else { $db->prepare("UPDATE testimonials SET name=?,business=?,city=?,rating=?,content=?,is_active=? WHERE id=?")->execute([$name,$biz,$city,$rating,$content,$active,$tid]); }
                    $msg='Testimoni diperbarui!';
                }
                $action='list';
            }
        }
    }
}

$testis=getTestimonials(false);
$editT=null;
if ($action==='edit'&&$id) { $stmt=$db->prepare("SELECT * FROM testimonials WHERE id=?"); $stmt->execute([$id]); $editT=$stmt->fetch(); }
adminHeader($action==='add'?'Tambah Testimoni':($action==='edit'?'Edit Testimoni':'Testimoni'),'testimonials');
?>
<?php if($msg): ?><div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div><?php endif; ?>

<?php if($action==='list'): ?>
<div class="page-header">
  <div class="page-header-left"><h1>Testimoni Mitra</h1><p>Kelola ulasan dari mitra franchise.</p></div>
  <a href="?action=add" class="btn btn-yellow">+ Tambah Testimoni</a>
</div>
<div class="card">
  <div class="card-header"><span class="card-title">Daftar Testimoni (<?= count($testis) ?>)</span><input type="search" id="tableSearch" class="form-control" style="max-width:220px;" placeholder="Cari..."></div>
  <?php if(empty($testis)): ?>
  <div class="empty-state"><h3>Belum ada testimoni</h3><a href="?action=add" class="btn btn-yellow">+ Tambah</a></div>
  <?php else: ?>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Mitra</th><th>Bisnis</th><th>Kota</th><th>Rating</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach($testis as $t): ?>
        <tr>
          <td><div style="display:flex;align-items:center;gap:10px;">
            <?php if($t['photo']): ?><img src="<?= getImageUrl($t['photo']) ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover;" alt=""><?php else: ?><div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#F5C518,#1A1A2E);display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:16px;"><?= mb_substr($t['name'],0,1) ?></div><?php endif; ?>
            <div><div style="font-weight:700;"><?= e($t['name']) ?></div><div style="font-size:12px;color:var(--text-light);"><?= e(mb_substr($t['content'],0,40)) ?>...</div></div>
          </div></td>
          <td><?= e($t['business']??'&mdash;') ?></td>
          <td><?= e($t['city']??'&mdash;') ?></td>
          <td style="color:var(--yellow);font-size:16px;"><?= str_repeat('&#9733;',(int)$t['rating']) ?></td>
          <td><form method="POST" style="display:inline"><?= csrfField() ?><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button type="submit" class="status-badge <?= $t['is_active']?'badge-active':'badge-inactive' ?>" style="cursor:pointer;border:none;"><?= $t['is_active']?'Aktif':'Nonaktif' ?></button></form></td>
          <td><div style="display:flex;gap:6px;">
            <a href="?action=edit&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
            <form method="POST" id="del-t-<?= $t['id'] ?>"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>"></form>
            <button class="btn btn-sm btn-danger" onclick="confirmDelete('del-t-<?= $t['id'] ?>',<?= e(json_encode($t['name'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT)) ?>)">Hapus</button>
          </div></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php elseif($action==='add'||$action==='edit'): ?>
<?php $t=$editT??[]; $isEdit=!empty($t); ?>
<div class="page-header"><div class="page-header-left"><h1><?= $isEdit?'Edit Testimoni':'+ Tambah Testimoni' ?></h1></div><a href="?action=list" class="btn btn-outline">&larr; Kembali</a></div>
<div class="card" style="max-width:600px;">
  <div class="card-header"><span class="card-title">Form Testimoni</span></div>
  <div class="card-body">
    <form method="POST" enctype="multipart/form-data" novalidate><?= csrfField() ?>
      <input type="hidden" name="action" value="<?= $isEdit?'edit':'add' ?>">
      <?php if($isEdit): ?><input type="hidden" name="id" value="<?= $t['id'] ?>"><?php endif; ?>
      <div class="form-grid">
        <div class="form-group"><label class="form-label">Nama Mitra <span class="req">*</span></label><input type="text" name="name" class="form-control" value="<?= e($t['name']??'') ?>" required></div>
        <div class="form-group"><label class="form-label">Nama Bisnis/Brand</label><input type="text" name="business" class="form-control" value="<?= e($t['business']??'') ?>"></div>
        <div class="form-group"><label class="form-label">Kota</label><input type="text" name="city" class="form-control" value="<?= e($t['city']??'') ?>"></div>
        <div class="form-group"><label class="form-label">Rating</label>
          <div class="star-rating-input">
            <?php for($i=5;$i>=1;$i--): ?><input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= ($t['rating']??5)==$i?'checked':'' ?>><label for="star<?= $i ?>">&#9733;</label><?php endfor; ?>
          </div>
        </div>
        <div class="form-group form-grid-full"><label class="form-label">Isi Testimoni <span class="req">*</span></label><textarea name="content" class="form-control" rows="4" required><?= e($t['content']??'') ?></textarea></div>
        <div class="form-group form-grid-full">
          <label class="form-label">Foto Mitra (Opsional)</label>
          <div class="img-upload-area"><input type="file" name="photo" id="testiPhoto" accept="image/jpeg,image/png,image/webp"><div class="img-upload-icon"><?= adminIcon('image') ?></div><div class="img-upload-text"><span>Upload foto mitra</span></div><div class="img-upload-hint">JPG/PNG, maks 2MB, rasio 1:1.</div></div>
          <?php if($isEdit&&!empty($t['photo'])): ?><div style="margin-top:10px;"><img src="<?= getImageUrl($t['photo']) ?>" style="width:60px;height:60px;border-radius:50%;object-fit:cover;" alt=""></div><?php endif; ?>
          <div id="testiPhotoWrap" style="display:none;margin-top:10px;"><img id="testiPhotoPreview" style="width:80px;height:80px;border-radius:50%;object-fit:cover;" src="" alt=""></div>
        </div>
        <div class="form-group form-grid-full"><label class="form-check"><input type="checkbox" name="is_active" value="1" <?= ($t['is_active']??1)?'checked':'' ?>><span class="form-check-label">Tampilkan testimoni ini</span></label></div>
      </div>
      <div style="display:flex;gap:10px;margin-top:8px;"><button type="submit" class="btn btn-yellow"><?= $isEdit?'Simpan':'+ Tambah' ?></button><a href="?action=list" class="btn btn-outline">Batal</a></div>
    </form>
  </div>
</div>
<script>document.addEventListener('DOMContentLoaded',function(){setupImagePreview('testiPhoto','testiPhotoPreview','testiPhotoWrap');});</script>
<?php endif; ?>
<?php adminFooter(); ?>

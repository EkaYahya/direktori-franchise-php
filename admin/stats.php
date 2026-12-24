<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/header.php';
require_once __DIR__.'/../includes/functions.php';
requireLogin();

$db=getDB(); $msg=''; $msgType='success';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $pa=$_POST['action']??'';
    if ($pa==='delete') { $db->prepare("DELETE FROM stats WHERE id=?")->execute([(int)$_POST['id']]); $msg='Statistik dihapus.'; }
    elseif ($pa==='add') {
        $label=trim($_POST['label']??''); $value=trim($_POST['value']??''); $icon=trim($_POST['icon']??'&#128202;'); $order=(int)($_POST['sort_order']??0);
        if ($label&&$value) { $db->prepare("INSERT INTO stats (label,value,icon,sort_order) VALUES (?,?,?,?)")->execute([$label,$value,$icon,$order]); $msg="Statistik '$label' ditambahkan!"; }
        else { $msg='Label dan nilai harus diisi.'; $msgType='danger'; }
    } elseif ($pa==='save_all') {
        $ids=$_POST['ids']??[]; $labels=$_POST['labels']??[]; $values=$_POST['values']??[]; $icons=$_POST['icons']??[]; $orders=$_POST['orders']??[];
        foreach($ids as $i=>$sid) $db->prepare("UPDATE stats SET label=?,value=?,icon=?,sort_order=? WHERE id=?")->execute([$labels[$i]??'',$values[$i]??'',$icons[$i]??'&#128202;',(int)($orders[$i]??0),(int)$sid]);
        $msg='Semua statistik berhasil disimpan!';
    }
}

$stats=getStats();
adminHeader('Statistik','stats');
?>
<?php if($msg): ?><div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div><?php endif; ?>
<div class="page-header"><div class="page-header-left"><h1>Statistik Website</h1><p>Kelola angka statistik di homepage.</p></div></div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:28px;">
  <?php foreach($stats as $st): ?>
  <div style="background:white;border:1px solid var(--border);border-radius:14px;padding:20px;text-align:center;box-shadow:var(--shadow-sm);">
    <div style="font-size:28px;margin-bottom:6px;"><?= e($st['icon']) ?></div>
    <div style="font-size:26px;font-weight:800;color:var(--navy);"><?= e($st['value']) ?></div>
    <div style="font-size:13px;color:var(--text-mid);"><?= e($st['label']) ?></div>
  </div>
  <?php endforeach; ?>
</div>

<?php foreach($stats as $st): ?><form method="post" id="del-st-<?= $st['id'] ?>"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $st['id'] ?>"></form><?php endforeach; ?>
<div class="card" style="margin-bottom:24px;">
  <div class="card-header"><span class="card-title">Edit Semua Statistik (Simpan Sekaligus)</span></div>
  <div class="card-body">
    <form method="POST"><?= csrfField() ?>
      <input type="hidden" name="action" value="save_all">
      <div style="display:flex;flex-direction:column;gap:12px;">
        <?php foreach($stats as $st): ?>
        <input type="hidden" name="ids[]" value="<?= $st['id'] ?>">
        <div style="display:grid;grid-template-columns:60px 1fr 1fr 80px auto;gap:10px;align-items:center;padding:14px;background:var(--bg);border-radius:10px;">
          <input type="text" name="icons[]" class="form-control" value="<?= e($st['icon']) ?>" style="font-size:22px;text-align:center;" maxlength="10">
          <input type="text" name="values[]" class="form-control" value="<?= e($st['value']) ?>" placeholder="contoh: 500+">
          <input type="text" name="labels[]" class="form-control" value="<?= e($st['label']) ?>" placeholder="Label">
          <input type="number" name="orders[]" class="form-control" value="<?= $st['sort_order'] ?>" min="0">
          <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('del-st-<?= $st['id'] ?>',<?= e(json_encode($st['label'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT)) ?>)">Hapus</button>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:16px;"><button type="submit" class="btn btn-yellow">Simpan Semua</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><span class="card-title">+ Tambah Statistik Baru</span></div>
  <div class="card-body">
    <form method="POST" novalidate><?= csrfField() ?>
      <input type="hidden" name="action" value="add">
      <div style="display:grid;grid-template-columns:60px 1fr 1fr 80px auto;gap:10px;align-items:end;">
        <div class="form-group"><label class="form-label">Icon</label><input type="text" name="icon" class="form-control" value="&#128202;" style="font-size:22px;text-align:center;" maxlength="10"></div>
        <div class="form-group"><label class="form-label">Nilai <span class="req">*</span></label><input type="text" name="value" class="form-control" placeholder="contoh: 500+"></div>
        <div class="form-group"><label class="form-label">Label <span class="req">*</span></label><input type="text" name="label" class="form-control" placeholder="Mitra Bergabung"></div>
        <div class="form-group"><label class="form-label">Urutan</label><input type="number" name="sort_order" class="form-control" value="0"></div>
        <button type="submit" class="btn btn-yellow">+ Tambah</button>
      </div>
    </form>
  </div>
</div>
<?php adminFooter(); ?>

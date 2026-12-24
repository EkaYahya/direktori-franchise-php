<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/header.php';
require_once __DIR__.'/../includes/platform.php';
requireLogin();

$msg=''; $msgType='success';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    foreach(['hero_title','hero_subtitle','hero_cta_text','about_text'] as $k) updateSetting($k, trim($_POST[$k]??''));
    $msg='Konten Hero & About berhasil disimpan!';
}
$s=homepageContent(getAllSettings());
adminHeader('Hero & Konten','hero');
?>
<?php if($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<div class="page-header"><div class="page-header-left"><h1>Hero &amp; Konten Website</h1><p>Edit teks utama yang tampil di homepage.</p></div></div>
<form method="POST" novalidate><?= csrfField() ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:24px;">
    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="card">
        <div class="card-header"><span class="card-title">Hero Section</span></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:16px;">
          <div class="form-group"><label class="form-label" for="heroTitle">Judul Utama (H1)</label><input type="text" id="heroTitle" name="hero_title" class="form-control" value="<?= e($s['hero_title']) ?>"></div>
          <div class="form-group"><label class="form-label">Sub-judul</label><textarea id="heroSub" name="hero_subtitle" class="form-control" rows="3"><?= e($s['hero_subtitle']??'') ?></textarea></div>
          <div class="form-group"><label class="form-label" for="heroCta">Teks Tautan Formulir</label><input type="text" id="heroCta" name="hero_cta_text" class="form-control" value="<?= e($s['hero_cta_text']) ?>"><span class="form-hint">Tampil di sebelah tombol Jelajahi brand.</span></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">&#8505; Tentang Kami</span></div>
        <div class="card-body"><div class="form-group"><label class="form-label">Teks Tentang Kami</label><textarea id="aboutText" name="about_text" class="form-control" rows="6"><?= e($s['about_text']??'') ?></textarea></div></div>
      </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="card"><div class="card-body">
        <button type="submit" class="btn btn-yellow btn-lg" style="width:100%;justify-content:center;">Simpan Semua</button>
        <a href="<?= BASE_URL ?>/" target="_blank" class="btn btn-outline" style="width:100%;justify-content:center;margin-top:10px;">Preview Website</a>
      </div></div>
      <div class="card">
        <div class="card-header"><span class="card-title">Preview Hero</span></div>
        <div class="card-body">
          <div style="background:#0e3027;border-radius:12px;padding:24px;color:white;overflow-wrap:anywhere;">
            <div style="color:#ddebaf;font-size:12px;margin-bottom:12px;">Direktori franchise Indonesia</div>
            <div id="previewTitle" style="font-size:18px;font-weight:800;line-height:1.3;margin-bottom:10px;"><?= e($s['hero_title']??'') ?></div>
            <div id="previewSub" style="font-size:13px;color:#d8e7df;margin-bottom:14px;"><?= e($s['hero_subtitle']) ?></div>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;font-weight:700;font-size:13px;"><span style="background:#ddebaf;color:#0e3027;padding:8px 10px;border-radius:8px;">Jelajahi brand</span><span id="previewCta" style="text-decoration:underline;"><?= e($s['hero_cta_text']) ?></span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>
<script>
['heroTitle','heroSub','heroCta'].forEach(function(id){
  var el=document.getElementById(id); if(!el) return;
  el.addEventListener('input',function(){
    if(id==='heroTitle') document.getElementById('previewTitle').textContent=el.value;
    if(id==='heroSub')   document.getElementById('previewSub').textContent=el.value;
    if(id==='heroCta')   document.getElementById('previewCta').textContent=el.value;
  });
});
</script>
<?php adminFooter(); ?>

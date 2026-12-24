<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/header.php';
require_once __DIR__.'/../includes/functions.php';
requireLogin();

$db=getDB(); $msg=''; $msgType='success'; $tab=$_GET['tab']??'general';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $pa=$_POST['action']??'';
    if ($pa==='save_general') {
        $gtm=input($_POST,'gtm_container_id',100);$hot=(int)input($_POST,'lead_hot_threshold',3);$warm=(int)input($_POST,'lead_warm_threshold',3);
        $ads=input($_POST,'google_ads_id',30);$adsLabel=input($_POST,'google_ads_lead_label',60);
        if(($gtm!==''&&!preg_match('/^GTM-[A-Z0-9]+$/',$gtm))||($ads!==''&&!preg_match('/^AW-[0-9]+$/',$ads))||($adsLabel!==''&&!preg_match('/^[A-Za-z0-9_-]+$/',$adsLabel))||$warm<1||$hot<=$warm||$hot>100){http_response_code(422);exit('GTM, Google Ads ID, label konversi atau threshold tidak valid. Gunakan 1 <= warm < hot <= 100.');}

        foreach(['site_name','site_tagline','site_description','whatsapp_number','meta_description','footer_text','gtm_container_id','google_ads_id','google_ads_lead_label','lead_hot_threshold','lead_warm_threshold'] as $k) updateSetting($k, trim($_POST[$k]??''));
        if (!empty($_FILES['logo']['name'])) {
            $up=uploadImage($_FILES['logo'],'logo');
            if (isset($up['error'])) { $msg=$up['error']; $msgType='danger'; }
            else { $old=getSetting('logo_path'); if($old) deleteImage($old); updateSetting('logo_path',$up['path']); $msg='Logo &amp; pengaturan disimpan!'; }
        } else $msg='Pengaturan umum berhasil disimpan!';
        $tab='general';
    } elseif ($pa==='change_password') {
        $cur=$_POST['current_password']??''; $new=$_POST['new_password']??''; $con=$_POST['confirm_password']??''; $aid=$_SESSION['admin_id']??0;
        $stmt=$db->prepare("SELECT password FROM admins WHERE id=?"); $stmt->execute([$aid]); $adm=$stmt->fetch();
        if (!$adm||!password_verify($cur,$adm['password'])) { $msg='Password lama tidak benar.'; $msgType='danger'; }
        elseif (strlen($new)<12) { $msg='Password baru minimal 12 karakter.'; $msgType='danger'; }
        elseif ($new!==$con) { $msg='Konfirmasi password tidak cocok.'; $msgType='danger'; }
        else { $db->prepare("UPDATE admins SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_BCRYPT),$aid]); $msg='Password berhasil diubah!'; }
        $tab='security';
    }
}

$s=getAllSettings();
adminHeader('Pengaturan Global','settings');
?>
<?php if($msg): ?><div class="alert alert-<?= $msgType ?>"><?= $msg ?></div><?php endif; ?>
<div class="page-header"><div class="page-header-left"><h1>Pengaturan Global</h1><p>Kelola konfigurasi utama website.</p></div></div>

<div style="display:flex;gap:4px;margin-bottom:24px;border-bottom:1px solid var(--border);">
  <?php foreach([['general','Umum'],['security','Keamanan']] as [$t,$l]): ?>
  <a href="?tab=<?= $t ?>" style="padding:10px 18px;font-size:14px;font-weight:600;border-radius:8px 8px 0 0;border:1px solid var(--border);border-bottom:none;<?= $tab===$t?'background:white;color:var(--navy);':'background:var(--bg);color:var(--text-mid);' ?>;text-decoration:none;margin-bottom:-1px;"><?= $l ?></a>
  <?php endforeach; ?>
</div>

<?php if($tab==='general'): ?>
<form method="POST" enctype="multipart/form-data" novalidate><?= csrfField() ?>
  <input type="hidden" name="action" value="save_general">
    <div class="card"><div class="card-body"><h2>Tracking dan Lead Scoring</h2>
    <label>GTM Container ID<input class="form-control" name="gtm_container_id" placeholder="GTM-XXXXXXX" value="<?= e($s['gtm_container_id']??'') ?>"></label>
    <label>Google Ads ID<input class="form-control" name="google_ads_id" placeholder="AW-123456789" value="<?= e($s['google_ads_id']??'AW-18450126867') ?>"></label>
    <label>Label konversi lead (dari Google Ads, bagian setelah garis miring)<input class="form-control" name="google_ads_lead_label" placeholder="AbC-D_efGhIjK" value="<?= e($s['google_ads_lead_label']??'') ?>"></label>
    <label>Hot threshold<input class="form-control" type="number" min="2" max="100" name="lead_hot_threshold" value="<?= e($s['lead_hot_threshold']??70) ?>"></label>
    <label>Warm threshold<input class="form-control" type="number" min="1" max="99" name="lead_warm_threshold" value="<?= e($s['lead_warm_threshold']??40) ?>"></label>
    <p>Persetujuan tag default denied. Hubungkan CMP/consent update di GTM sebelum mengaktifkan tag iklan.</p></div></div>
  <div style="display:grid;grid-template-columns:1fr 300px;gap:24px;">
    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="card">
        <div class="card-header"><span class="card-title">Identitas Website</span></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:16px;">
          <div class="form-group"><label class="form-label">Nama Website</label><input type="text" name="site_name" class="form-control" value="<?= e($s['site_name']??'Seputar Franchise') ?>"></div>
          <div class="form-group"><label class="form-label">Tagline</label><input type="text" name="site_tagline" class="form-control" value="<?= e($s['site_tagline']??'') ?>"></div>
          <div class="form-group"><label class="form-label">Deskripsi Singkat</label><textarea name="site_description" class="form-control" rows="3"><?= e($s['site_description']??'') ?></textarea></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">Kontak WhatsApp</span></div>
        <div class="card-body"><div class="form-group"><label class="form-label">Nomor WhatsApp <span class="req">*</span></label><input type="text" name="whatsapp_number" class="form-control" value="<?= e($s['whatsapp_number']??'+62 878-3021-7161') ?>"><span class="form-hint">Format: +62 878-XXXX-XXXX. Semua tombol WA di website menggunakan nomor ini.</span></div></div>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">SEO</span></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:16px;">
          <div class="form-group"><label class="form-label">Meta Description</label><textarea name="meta_description" class="form-control" rows="3"><?= e($s['meta_description']??'') ?></textarea><span class="form-hint">Optimal 120-160 karakter untuk Google.</span></div>
          <div class="form-group"><label class="form-label">Teks Footer</label><input type="text" name="footer_text" class="form-control" value="<?= e($s['footer_text']??'') ?>"></div>
        </div>
      </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="card"><div class="card-body">
        <button type="submit" class="btn btn-yellow btn-lg" style="width:100%;justify-content:center;">Simpan Pengaturan</button>
        <a href="<?= BASE_URL ?>/" target="_blank" class="btn btn-outline" style="width:100%;justify-content:center;margin-top:10px;">Preview Website</a>
      </div></div>
      <div class="card">
        <div class="card-header"><span class="card-title">Logo Website</span></div>
        <div class="card-body">
          <?php if(!empty($s['logo_path'])): ?><div style="margin-bottom:14px;text-align:center;"><img src="<?= getImageUrl($s['logo_path']) ?>" style="max-height:60px;max-width:180px;object-fit:contain;" alt="Logo"><div style="font-size:12px;color:var(--text-light);margin-top:6px;">Logo saat ini</div></div><?php endif; ?>
          <div class="img-upload-area" style="padding:20px;"><input type="file" name="logo" id="logoFile" accept="image/jpeg,image/png,image/webp"><div class="img-upload-icon"><?= adminIcon('image') ?></div><div class="img-upload-text" style="font-size:13px;"><span>Upload logo baru</span></div><div class="img-upload-hint">PNG/WebP transparan direkomendasikan.</div></div>
          <div id="logoWrap" style="display:none;margin-top:12px;text-align:center;"><img id="logoPreview" style="max-height:60px;" src="" alt=""></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">&#8505; Info</span></div>
        <div class="card-body" style="font-size:13px;color:var(--text-mid);line-height:1.8;">
          <strong>Username:</strong> <?= e($_SESSION['admin_username']??'admin') ?><br>
          <strong>URL Admin:</strong> /admin/<br>
          <span style="color:var(--danger);">Pastikan install.php sudah dihapus!</span>
        </div>
      </div>
    </div>
  </div>
</form>
<script>document.addEventListener('DOMContentLoaded',function(){setupImagePreview('logoFile','logoPreview','logoWrap');});</script>

<?php elseif($tab==='security'): ?>
<div class="card" style="max-width:460px;">
  <div class="card-header"><span class="card-title">Ubah Password Admin</span></div>
  <div class="card-body">
    <form method="POST" novalidate><?= csrfField() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Password Lama <span class="req">*</span></label><input type="password" name="current_password" class="form-control" required></div>
      <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Password Baru <span class="req">*</span></label><input type="password" name="new_password" class="form-control" required minlength="12"><span class="form-hint">Minimal 12 karakter.</span></div>
      <div class="form-group" style="margin-bottom:24px;"><label class="form-label">Konfirmasi Password Baru <span class="req">*</span></label><input type="password" name="confirm_password" class="form-control" required></div>
      <button type="submit" class="btn btn-yellow">Ubah Password</button>
    </form>
  </div>
</div>
<?php endif; ?>
<?php adminFooter(); ?>

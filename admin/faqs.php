<?php
require_once __DIR__.'/includes/auth.php'; requireLogin();
require_once __DIR__.'/../includes/platform.php';require_once __DIR__.'/includes/header.php';
$brandId=(int)input($_GET,'brand_id',10);$brand=getBrandById($brandId);if(!$brand){http_response_code(404);exit('Brand tidak ditemukan.');}
$id=(int)input($_GET,'id',10);$error='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    verifyCsrf();$id=(int)input($_POST,'id',10);
    if(input($_POST,'action')==='delete'){getDB()->prepare('DELETE FROM brand_faqs WHERE id=? AND brand_id=?')->execute([$id,$brandId]);redirectTo('/admin/faqs.php?brand_id='.$brandId,303);}
    $q=input($_POST,'question',500);$a=input($_POST,'answer',10000);$order=max(0,(int)input($_POST,'sort_order',6));$active=isset($_POST['is_active'])?1:0;
    if(!$q||!$a)$error='Pertanyaan dan jawaban wajib diisi.';
    else{if($id)getDB()->prepare('UPDATE brand_faqs SET question=?,answer=?,sort_order=?,is_active=?,updated_at=NOW() WHERE id=? AND brand_id=?')->execute([$q,$a,$order,$active,$id,$brandId]);else getDB()->prepare('INSERT INTO brand_faqs(brand_id,question,answer,sort_order,is_active) VALUES (?,?,?,?,?)')->execute([$brandId,$q,$a,$order,$active]);getDB()->prepare('UPDATE brands SET updated_at=NOW() WHERE id=?')->execute([$brandId]);redirectTo('/admin/faqs.php?brand_id='.$brandId,303);}
}
$f=$id?dbRow('SELECT * FROM brand_faqs WHERE id=? AND brand_id=?',[$id,$brandId]):[];
adminHeader('FAQ '.$brand['name'],'brands');echo '<h1>FAQ '.e($brand['name']).'</h1><p><a href="brands.php?action=edit&id='.$brandId.'">Kembali ke brand</a></p><p>'.e($error).'</p><form method="post" class="card"><div class="card-body">'.csrfField().'<input type="hidden" name="id" value="'.$id.'"><label>Pertanyaan<input class="form-control" name="question" required maxlength="500" value="'.e($f['question']??'').'"></label><label>Jawaban<textarea class="form-control" name="answer" required rows="5">'.e($f['answer']??'').'</textarea></label><label>Urutan<input type="number" name="sort_order" value="'.e($f['sort_order']??0).'"></label><label><input type="checkbox" name="is_active" '.(($f['is_active']??1)?'checked':'').'> Aktif</label><button class="btn btn-yellow">Simpan FAQ</button></div></form>';
foreach(dbRows('SELECT * FROM brand_faqs WHERE brand_id=? ORDER BY sort_order,id',[$brandId]) as $f)echo '<div class="card"><div class="card-body"><strong>'.e($f['question']).'</strong><p>'.nl2br(e($f['answer'])).'</p><a href="?brand_id='.$brandId.'&id='.$f['id'].'">Edit</a><form method="post">'.csrfField().'<input type="hidden" name="id" value="'.$f['id'].'"><button name="action" value="delete" class="btn btn-outline">Hapus FAQ</button></form></div></div>';adminFooter();

<?php
declare(strict_types=1);
require_once __DIR__.'/platform.php';
function validRedirectPath(string $path): bool {
    return strlen($path)<=500&&preg_match('~^/(?!/)[a-z0-9/._-]*$~D',$path)&&strpos($path,'..')===false&&strpos($path,'//')===false&&!preg_match('~^/(admin|includes|storage|migrations|assets|tests|tools)(/|$)~',$path)&&!in_array($path,['/','/router.php','/config.php','/install.php','/lead.php','/whatsapp.php','/sitemap.php','/sitemap.xml','/minta-info/','/whatsapp/'],true);
}
function validateRedirectGraph(array $rows): void {
    $map=[];foreach($rows as $r)if($r['is_active'])$map[$r['old_path']]=$r;
    foreach($map as $path=>$r){
        if((int)$r['http_code']===410)continue;
        if($r['new_path']===$path)throw new InvalidArgumentException('Redirect tidak boleh menuju dirinya sendiri.');
        if(isset($map[$r['new_path']]))throw new InvalidArgumentException('Redirect chain atau loop terdeteksi. Gunakan tujuan akhir langsung.');
    }
}
function saveRedirect(string $old,string $new,int $code=301,bool $active=true,int $id=0): void {
    if(!validRedirectPath($old)||!in_array($code,[301,302,410],true)||($code!==410&&!validRedirectPath($new)))throw new InvalidArgumentException('Path harus internal, lowercase, tanpa query; status 301, 302 atau 410.');
    if($code!==410&&substr($new,-1)!=='/')throw new InvalidArgumentException('Tujuan harus clean URL dengan trailing slash.');
    // Shared by CMS slug changes and redirect imports; released when the request closes.
    if(!getDB()->query("SELECT GET_LOCK('sf_redirects',10)")->fetchColumn())throw new InvalidArgumentException('Redirect sedang diperbarui. Coba lagi.');
    $rows=dbRows('SELECT * FROM redirects WHERE id<>? FOR UPDATE',[$id]);
    foreach($rows as $row)if($row['old_path']===$old)throw new InvalidArgumentException('Path lama sudah ada. Edit redirect tersebut.');
    $rows[]=['old_path'=>$old,'new_path'=>$new,'http_code'=>$code,'is_active'=>$active];validateRedirectGraph($rows);
    if($id)getDB()->prepare('UPDATE redirects SET old_path=?,new_path=?,http_code=?,is_active=?,updated_at=NOW() WHERE id=?')->execute([$old,$code===410?null:$new,$code,(int)$active,$id]);
    else getDB()->prepare('INSERT INTO redirects(old_path,new_path,http_code,is_active) VALUES (?,?,?,?)')->execute([$old,$code===410?null:$new,$code,(int)$active]);
}

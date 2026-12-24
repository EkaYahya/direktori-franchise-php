<?php
require_once __DIR__.'/includes/auth.php';requireLogin();require_once __DIR__.'/../includes/redirects.php';require_once __DIR__.'/includes/header.php';
$error='';$id=(int)input($_GET,'id',10);$db=getDB();
if(input($_GET,'export')==='csv'){
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="redirects.csv"');$out=fopen('php://output','w');fputcsv($out,['old_path','new_path','http_code','is_active']);foreach(dbRows('SELECT old_path,new_path,http_code,is_active FROM redirects ORDER BY id') as $row)fputcsv($out,array_map('csvCell',array_values($row)));exit;
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    verifyCsrf();
    try{
        $db->beginTransaction();
        // Serialize graph edits, including CSV imports, with a named connection lock.
        if(!$db->query("SELECT GET_LOCK('sf_redirects',10)")->fetchColumn())throw new InvalidArgumentException('Redirect sedang diperbarui. Coba lagi.');
        if(input($_POST,'action')==='delete')$db->prepare('DELETE FROM redirects WHERE id=?')->execute([(int)input($_POST,'id',10)]);
        elseif(input($_POST,'action')==='import'){
            $f=$_FILES['csv']??[];if(($f['error']??1)!==UPLOAD_ERR_OK||($f['size']??0)>1048576||!is_uploaded_file($f['tmp_name']))throw new InvalidArgumentException('Upload CSV maksimal 1MB.');
            $fp=fopen($f['tmp_name'],'r');$head=fgetcsv($fp);if($head)$head[0]=preg_replace('/^\xEF\xBB\xBF/','',$head[0]);
            if($head!==['old_path','new_path','http_code','is_active'])throw new InvalidArgumentException('Header CSV: old_path,new_path,http_code,is_active');
            $line=1;while(($row=fgetcsv($fp))!==false){$line++;if(count($row)!==4)throw new InvalidArgumentException('Kolom CSV tidak valid pada baris '.$line);saveRedirect(trim($row[0]),trim($row[1]),(int)$row[2],$row[3]==='1');}fclose($fp);
        }else saveRedirect(input($_POST,'old_path',501),input($_POST,'new_path',501),(int)input($_POST,'http_code',3),isset($_POST['is_active']),(int)input($_POST,'id',10));
        $db->commit();$db->query("SELECT RELEASE_LOCK('sf_redirects')");redirectTo('/admin/redirects.php?saved=1',303);
    }catch(InvalidArgumentException $ex){if($db->inTransaction())$db->rollBack();$error=$ex->getMessage();$db->query("SELECT RELEASE_LOCK('sf_redirects')");}
    catch(PDOException $ex){if($db->inTransaction())$db->rollBack();error_log((string)$ex);$error='Redirect gagal disimpan. Pastikan path lama unik.';}
}
$row=$id?dbRow('SELECT * FROM redirects WHERE id=?',[$id]):[];adminHeader('Legacy Redirects','redirects');echo '<h1>Legacy Redirects</h1><p>Gunakan tujuan pengganti yang relevan. Status 410 boleh tanpa tujuan.</p><p>'.e($error).'</p><form method="post" class="card"><div class="card-body">'.csrfField().'<input type="hidden" name="id" value="'.$id.'">';
foreach(['old_path'=>'Path lama','new_path'=>'Path tujuan'] as $key=>$label)echo '<label>'.$label.'<input class="form-control" name="'.$key.'" maxlength="500" value="'.e($row[$key]??'').'"></label>';
echo '<label>Status<select name="http_code">';foreach([301,302,410] as $code)echo '<option '.((int)($row['http_code']??301)===$code?'selected':'').'>'.$code.'</option>';echo '</select></label><label><input type="checkbox" name="is_active" '.(($row['is_active']??1)?'checked':'').'> Aktif</label><button class="btn btn-yellow">Simpan</button></div></form><form method="post" enctype="multipart/form-data">'.csrfField().'<input type="hidden" name="action" value="import"><input type="file" name="csv" accept=".csv" required><button class="btn btn-outline">Import CSV</button> <a href="?export=csv">Export CSV</a></form><div class="admin-table-wrap"><table class="admin-table"><tr><th>Lama</th><th>Tujuan</th><th>Status</th><th>Aksi</th></tr>';
foreach(dbRows('SELECT * FROM redirects ORDER BY id DESC') as $row)echo '<tr><td>'.e($row['old_path']).'</td><td>'.e($row['new_path']).'</td><td>'.e($row['http_code']).($row['is_active']?' aktif':' nonaktif').'</td><td><a href="?id='.$row['id'].'">Edit</a><form method="post">'.csrfField().'<input type="hidden" name="id" value="'.$row['id'].'"><button name="action" value="delete">Hapus</button></form></td></tr>';echo '</table></div>';adminFooter();

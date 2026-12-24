<?php
require_once __DIR__.'/includes/auth.php';requireLogin();require_once __DIR__.'/../includes/platform.php';require_once __DIR__.'/includes/header.php';
$db=getDB();$error='';$id=(int)input($_GET,'id',20);
$lead=$id?dbRow('SELECT l.*,b.name brand FROM leads l LEFT JOIN brands b ON b.id=l.brand_id WHERE l.id=?',[$id]):null;
if($id&&!$lead){http_response_code(404);adminHeader('Lead tidak ditemukan','leads');echo '<p>Lead tidak ditemukan.</p>';adminFooter();exit;}
$statuses=['new'=>'New','contacted'=>'Contacted','qualified'=>'Qualified','not_qualified'=>'Not Qualified','follow_up'=>'Follow Up','won'=>'Won','lost'=>'Lost'];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    verifyCsrf();$status=input($_POST,'lead_status',50);$temperature=input($_POST,'lead_temperature',10);$score=input($_POST,'lead_score',6);$value=input($_POST,'deal_value',20);
    if(!isset($statuses[$status])||!in_array($temperature,['cold','warm','hot'],true)||!preg_match('/^\d{1,3}$/',$score)||(int)$score>100||($value!==''&&(!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/',$value)))||($status==='won'&&$value===''))$error='Status, temperature, score (0?100) atau deal value tidak valid. Won memerlukan deal value.';
    else{
        $db->prepare("UPDATE leads SET lead_status=?,lead_temperature=?,lead_score=?,deal_value=?,qualified_at=CASE WHEN ?='qualified' THEN COALESCE(qualified_at,NOW()) ELSE qualified_at END,closed_at=CASE WHEN ? IN ('won','lost') THEN COALESCE(closed_at,NOW()) ELSE closed_at END,updated_at=NOW() WHERE id=?")->execute([$status,$temperature,(int)$score,$value===''?null:$value,$status,$status,$id]);redirectTo('/admin/leads.php?id='.$id.'&saved=1',303);
    }
}
$where=[];$params=[];
foreach(['brand'=>'brand_id','campaign'=>'utm_campaign','source'=>'utm_source','temperature'=>'lead_temperature','status'=>'lead_status'] as $key=>$column){$v=input($_GET,$key,255);if($v!==''){$where[]='l.'.$column.'=?';$params[]=$v;}}
$q=input($_GET,'q',150);if($q!==''){$where[]='(l.name LIKE ? OR l.phone LIKE ? OR l.email LIKE ? OR l.lead_uuid LIKE ?)';for($i=0;$i<4;$i++)$params[]='%'.$q.'%';}
foreach(['from'=>'>=','to'=>'<='] as $key=>$op){$v=input($_GET,$key,10);if($v!==''&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)){$where[]='l.created_at'.$op.'?';$params[]=$v.($key==='from'?' 00:00:00':' 23:59:59');}}
$export=input($_GET,'export',20);
if($export==='qualified'){$where[]='l.qualified_at IS NOT NULL';}
if($export==='won'){$where[]="l.lead_status='won' AND l.closed_at IS NOT NULL";}
$sql=' FROM leads l LEFT JOIN brands b ON b.id=l.brand_id'.($where?' WHERE '.implode(' AND ',$where):'');
if(in_array($export,['all','qualified','won'],true)){
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="leads-'.$export.'-'.date('Ymd').'.csv"');header('Cache-Control: no-store');
    $fields=$export==='qualified'?['lead_uuid','first_gclid','conversion_gclid','first_gbraid','conversion_gbraid','first_wbraid','conversion_wbraid','email','phone','qualified_at','brand']:($export==='won'?['lead_uuid','first_gclid','conversion_gclid','first_gbraid','conversion_gbraid','first_wbraid','conversion_wbraid','email','phone','closed_at','deal_value','currency','brand']:['lead_uuid','name','phone','email','city','brand','budget_range','timeline','message','lead_score','lead_temperature','lead_status','first_utm_source','first_utm_medium','first_utm_campaign','first_utm_content','first_utm_term','first_gclid','first_gbraid','first_wbraid','conversion_utm_source','conversion_utm_medium','conversion_utm_campaign','conversion_utm_content','conversion_utm_term','conversion_gclid','conversion_gbraid','conversion_wbraid','landing_page','referrer','created_at','qualified_at','closed_at','deal_value']);
    $out=fopen('php://output','w');fputcsv($out,$fields);
    $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
    $stmt=$db->prepare('SELECT l.*,b.name brand'.$sql.' ORDER BY l.id');$stmt->execute($params);
    while($row=$stmt->fetch()){$row['currency']='IDR';foreach(['created_at','qualified_at','closed_at'] as $key)if($row[$key])$row[$key]=date('Y-m-d H:i:sP',strtotime($row[$key]));$line=[];foreach($fields as $key)$line[]=csvCell($row[$key]??'');fputcsv($out,$line);}exit;
}
adminHeader('Leads CRM','leads');echo '<h1>Leads CRM</h1><p>'.e($error).'</p>';
if($id){
    echo '<p><a href="leads.php">Kembali ke daftar</a></p><div class="card admin-table-wrap"><table class="admin-table">';
    $baseKeys = ['lead_uuid','created_at','qualified_at','closed_at','brand','name','phone','email','city','budget_range','timeline','message','source_domain','landing_page','referrer','consent_at'];
    $firstKeys = ['first_utm_source','first_utm_medium','first_utm_campaign','first_utm_content','first_utm_term','first_gclid','first_gbraid','first_wbraid'];
    $convKeys = ['conversion_utm_source','conversion_utm_medium','conversion_utm_campaign','conversion_utm_content','conversion_utm_term','conversion_gclid','conversion_gbraid','conversion_wbraid'];
    foreach($baseKeys as $key) echo '<tr><th>'.e($key).'</th><td style="overflow-wrap:anywhere">'.nl2br(e($lead[$key]??'Belum tersedia')).'</td></tr>';
    echo '<tr><th colspan="2" style="background:#f1f5f9;text-align:center">First Touch</th></tr>';
    foreach($firstKeys as $key) echo '<tr><th>'.e($key).'</th><td style="overflow-wrap:anywhere">'.nl2br(e($lead[$key]??'Belum tersedia')).'</td></tr>';
    echo '<tr><th colspan="2" style="background:#f1f5f9;text-align:center">Conversion Touch</th></tr>';
    foreach($convKeys as $key) echo '<tr><th>'.e($key).'</th><td style="overflow-wrap:anywhere">'.nl2br(e($lead[$key]??'Belum tersedia')).'</td></tr>';
    echo '</table></div><form method="post" class="card"><div class="card-body">'.csrfField();
    foreach(['lead_status'=>$statuses,'lead_temperature'=>['cold'=>'Cold','warm'=>'Warm','hot'=>'Hot']] as $key=>$opts){echo '<label>'.e($key).'<select class="form-control" name="'.$key.'">';foreach($opts as $value=>$label)echo '<option value="'.$value.'" '.($lead[$key]===$value?'selected':'').'>'.e($label).'</option>';echo '</select></label>';}
    echo '<label>Score<input class="form-control" type="number" min="0" max="100" name="lead_score" value="'.e($lead['lead_score']).'"></label><label>Deal Value (IDR)<input class="form-control" type="number" min="0" step="0.01" name="deal_value" value="'.e($lead['deal_value']).'"></label><button class="btn btn-yellow">Simpan</button></div></form>';adminFooter();exit;
}
echo '<form method="get" class="card"><div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap">';
foreach(['q'=>'Cari nama / kontak / lead ID','from'=>'Tanggal awal','to'=>'Tanggal akhir','campaign'=>'Campaign','source'=>'Source'] as $key=>$label)echo '<label>'.e($label).'<input class="form-control" type="'.(in_array($key,['from','to'],true)?'date':'text').'" name="'.$key.'" value="'.e(input($_GET,$key)).'"></label>';
$opts=['brand'=>array_column(getBrands(null,false),'name','id'),'temperature'=>['cold'=>'Cold','warm'=>'Warm','hot'=>'Hot'],'status'=>$statuses];foreach($opts as $key=>$list){echo '<label>'.e(ucfirst($key)).'<select name="'.$key.'" class="form-control"><option value="">Semua</option>';foreach($list as $v=>$label)echo '<option value="'.e($v).'" '.(input($_GET,$key)===(string)$v?'selected':'').'>'.e($label).'</option>';echo '</select></label>';}
echo '<button class="btn btn-yellow">Filter</button></div></form><p>';
foreach(['all'=>'Export Semua','qualified'=>'Qualified Leads CSV','won'=>'Won Leads CSV'] as $v=>$label){$args=[];foreach(['q','from','to','campaign','source','brand','temperature','status'] as $k)$args[$k]=input($_GET,$k);$args['export']=$v;echo '<a class="btn btn-outline" href="?'.e(http_build_query($args)).'">'.$label.'</a> ';}echo '</p>';
$page=max(1,(int)input($_GET,'page',6));$count=dbRow('SELECT COUNT(*) total'.$sql,$params)['total'];$rows=dbRows('SELECT l.*,b.name brand'.$sql.' ORDER BY l.id DESC LIMIT 50 OFFSET '.(($page-1)*50),$params);
echo '<p>'.e($count).' lead. Klik WhatsApp dicatat sebagai interaksi terpisah, bukan qualified lead.</p><div class="admin-table-wrap"><table class="admin-table"><tr><th>Lead</th><th>Brand</th><th>Campaign</th><th>Temperature</th><th>Status</th><th>Tanggal</th></tr>';
foreach($rows as $row)echo '<tr><td><a href="?id='.$row['id'].'">'.e($row['name']).'</a><br>'.e($row['lead_uuid']).'</td><td>'.e($row['brand']).'</td><td>'.e($row['utm_campaign']).'</td><td>'.e($row['lead_temperature']).' ('.e($row['lead_score']).')</td><td>'.e($row['lead_status']).'</td><td>'.e($row['created_at']).'</td></tr>';echo '</table></div><p>';
$args=[];foreach(['q','from','to','campaign','source','brand','temperature','status'] as $k)$args[$k]=input($_GET,$k);foreach([$page-1=>'Sebelumnya',$page+1=>'Berikutnya'] as $p=>$label)if($p>0&&($p-1)*50<$count){$args['page']=$p;echo '<a href="?'.e(http_build_query($args)).'">'.$label.'</a> ';}echo '</p>';adminFooter();

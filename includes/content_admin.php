<?php
declare(strict_types=1);
require_once __DIR__.'/platform.php';
function contentFields(string $type): array {
    $seo=['seo_title'=>['SEO Title ({tahun} otomatis jadi tahun berjalan)','text',255],'meta_description'=>['Meta Description','textarea',320],'is_indexable'=>['Izinkan indexing','checkbox']];
    if($type==='brands')return [
      'name'=>['Nama','text',150,true],'slug'=>['Slug (tetap setelah nama diubah)','slug',180],
      'category_id'=>['Kategori','category'],'tagline'=>['Tagline','text',255],'description'=>['Deskripsi singkat','textarea',10000],
      'content'=>['Tentang brand (HTML dasar)','html',100000],'image'=>['Gambar','image'],'whatsapp_number'=>['WhatsApp','text',30],
      'investment_min'=>['Modal minimum','number',999999999999999], 'investment_max'=>['Modal maksimum','number',999999999999999],
      'franchise_fee_min'=>['Franchise fee minimum','number',999999999999999],'franchise_fee_max'=>['Franchise fee maksimum','number',999999999999999],
      'royalty_fee_text'=>['Royalty / biaya berulang','text',255],'estimated_bep_min_months'=>['Estimasi BEP minimum (bulan)','number',65535],'estimated_bep_max_months'=>['Estimasi BEP maksimum (bulan)','number',65535],
      'year_established'=>['Tahun berdiri','number',(int)date('Y')],'outlet_count'=>['Jumlah outlet','number',4294967295],'minimum_space_sqm'=>['Minimum luas (m²)','decimal',99999999],
      'business_model'=>['Model bisnis','text',100],'legal_status'=>['Status informasi / legalitas','text',255],
      'official_source_url'=>['URL sumber resmi','url',500],'last_verified_at'=>['Terakhir diverifikasi','datetime'],
      'is_featured'=>['Featured','checkbox'],'is_active'=>['Aktif','checkbox'],'sort_order'=>['Urutan','number',2147483647]
    ]+$seo;
    if($type==='categories')return ['name'=>['Nama','text',100,true],'slug'=>['Slug','slug',100],'icon'=>['Icon','text',20],'description'=>['Intro kategori (HTML dasar)','html',50000],'context'=>['FAQ / konteks tambahan','textarea',50000],'is_active'=>['Aktif','checkbox'],'sort_order'=>['Urutan','number',2147483647]]+$seo;
    if($type==='blogs')return ['title'=>['Judul','text',255,true],'slug'=>['Slug','slug',255],'author'=>['Penulis','text',100,true],'excerpt'=>['Ringkasan','textarea',10000],'content'=>['Konten (HTML dasar)','html',100000,true],'image'=>['Gambar','image'],'brand_id'=>['Brand terkait','brand'],'category_id'=>['Kategori terkait','category'],'published_at'=>['Jadwal tayang (WIB). Isi tanggal ke depan untuk menjadwalkan; kosongkan untuk tayang sekarang','schedule'],'is_active'=>['Aktif','checkbox']]+$seo;
    if($type==='pages')return ['title'=>['Judul','text',255,true],'slug'=>['Slug','slug',180,true],'content'=>['Isi halaman','textarea',100000,true],'is_active'=>['Aktif','checkbox']]+$seo;
    if($type==='comparisons')return ['brand_a_id'=>['Brand A','brand',0,true],'brand_b_id'=>['Brand B','brand',0,true],'slug'=>['Slug brand-a-vs-brand-b','slug',380],'intro'=>['Intro','textarea',20000],'analysis'=>['Analisis / pertimbangan','textarea',100000],'is_active'=>['Aktif','checkbox']]+$seo;
    throw new InvalidArgumentException('Unknown content type');
}
function contentPath(string $type,array $row): string { return '/'.(['brands'=>'franchise/','categories'=>'kategori/','blogs'=>'artikel/','pages'=>'','comparisons'=>'bandingkan/'][$type]).$row['slug'].'/'; }
function contentAdmin(string $type): void {
    require_once __DIR__.'/../admin/includes/auth.php'; requireLogin(); require_once __DIR__.'/../admin/includes/header.php';require_once __DIR__.'/redirects.php';
    if($type==='blogs')blogScheduleReady();
    $fields=contentFields($type);$id=(int)input($_GET,'id',10);$action=input($_GET,'action');$db=getDB();$error='';
    $old=$id?dbRow('SELECT * FROM `'.$type.'` WHERE id=?',[$id]):null;
    if($id&&!$old){http_response_code(404);adminHeader('Tidak ditemukan');echo '<p>Data tidak ditemukan.</p>';adminFooter();return;}
    $values=$old??[];
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
        verifyCsrf();$pa=input($_POST,'action');$galleryNew=[];
        try {
            if($pa==='deactivate') {
                $db->prepare('UPDATE `'.$type.'` SET is_active=0,updated_at=NOW() WHERE id=?')->execute([(int)input($_POST,'id',10)]);
                redirectTo('/admin/'.$type.'.php',303);
            }
            $values=[];
            foreach($fields as $key=>$field){
                $kind=$field[1];$raw=input($_POST,$key,in_array($kind,['text','textarea','html','slug','url'],true)&&isset($field[2])?(int)$field[2]:100000);
                if($kind==='image'){ $values[$key]=$old[$key]??'';continue; }
                if($kind==='checkbox'){ $values[$key]=isset($_POST[$key])?1:0;continue; }
                if(!empty($field[3])&&$raw==='')throw new InvalidArgumentException($field[0].' wajib diisi.');
                if(in_array($kind,['number','decimal'],true)){
                    if($raw!==''&&(!preg_match($kind==='number'?'/^\d+$/':'/^\d+(?:\.\d{1,2})?$/',$raw)||(float)$raw>(float)$field[2]))throw new InvalidArgumentException($field[0].' tidak valid.');
                    $values[$key]=$raw===''?($key==='sort_order'?0:null):$raw;continue;
                }
                if($kind==='datetime'){
                    $date=$raw!==''?DateTime::createFromFormat('Y-m-d\TH:i',$raw):false;
                    if($raw!==''&&(!$date||$date->format('Y-m-d\TH:i')!==$raw||$date->getTimestamp()>time()))throw new InvalidArgumentException('Tanggal verifikasi tidak valid atau di masa depan.');
                    $values[$key]=$date?$date->format('Y-m-d H:i:s'):null;continue;
                }
                if($kind==='schedule'){
                    // Empty means "publish now". Any past or future time is allowed; future rows stay hidden until then.
                    $date=$raw!==''?DateTime::createFromFormat('Y-m-d\TH:i',$raw):false;
                    if($raw!==''&&(!$date||$date->format('Y-m-d\TH:i')!==$raw))throw new InvalidArgumentException('Jadwal tayang tidak valid.');
                    $values[$key]=$date?$date->format('Y-m-d H:i:00'):date('Y-m-d H:i:s');continue;
                }
                if(in_array($kind,['brand','category'],true)){
                    $v=(int)$raw;$target=$kind==='brand'?'brands':'categories';
                    if($v&&!dbRow('SELECT id FROM '.$target.' WHERE id=?',[$v]))throw new InvalidArgumentException($field[0].' tidak valid.');
                    if(!empty($field[3])&&!$v)throw new InvalidArgumentException($field[0].' wajib diisi.');$values[$key]=$v?:null;continue;
                }
                if($kind==='url'&&$raw!==''&&(!filter_var($raw,FILTER_VALIDATE_URL)||!preg_match('~^https?://~i',$raw)))throw new InvalidArgumentException('URL sumber harus http atau https.');
                $clean=$kind==='html'?safeHtml($raw):$raw;
                if(!empty($field[3])&&trim(strip_tags($clean))==='')throw new InvalidArgumentException($field[0].' wajib berisi konten.');
                $values[$key]=$clean!==''?$clean:null;
            }
            if($type==='brands')foreach([['investment_min','investment_max'],['franchise_fee_min','franchise_fee_max'],['estimated_bep_min_months','estimated_bep_max_months']] as $pair)if($values[$pair[0]]!==null&&$values[$pair[1]]!==null&&(float)$values[$pair[0]]>(float)$values[$pair[1]])throw new InvalidArgumentException('Nilai minimum tidak boleh lebih besar dari maksimum.');
            if($type==='comparisons'){
                if($values['brand_a_id']===$values['brand_b_id'])throw new InvalidArgumentException('Pilih dua brand berbeda.');
                $a=dbRow('SELECT slug FROM brands WHERE id=?',[$values['brand_a_id']]);$b=dbRow('SELECT slug FROM brands WHERE id=?',[$values['brand_b_id']]);
                $generated=$a['slug'].'-vs-'.$b['slug'];
                if($values['is_indexable']&&(!$values['intro']||!$values['analysis']))throw new InvalidArgumentException('Intro dan analisis wajib tersedia sebelum indexing.');
            }else $generated=$values['name']??$values['title']??'';
            $raw=$values['slug']?:($old['slug']??$generated);$slug=substr(slugify($raw),0,$fields['slug'][2]);
            if(!$slug)throw new InvalidArgumentException('Slug wajib berupa huruf atau angka.');
            if($type==='pages'&&in_array($slug,['admin','artikel','franchise','kategori','modal','minta-info','whatsapp','bandingkan','assets','includes','storage','migrations','tests','tools'],true))throw new InvalidArgumentException('Slug dipakai oleh route sistem.');
            if(dbRow('SELECT id FROM `'.$type.'` WHERE slug=? AND id<>?',[$slug,$id]))throw new InvalidArgumentException('Slug sudah dipakai. Pilih slug lain.');
            $values['slug']=$slug;
            if(!empty($_FILES['image']['name'])){$upload=uploadImage($_FILES['image'],$type);if(isset($upload['error']))throw new InvalidArgumentException($upload['error']);$values['image']=$upload['path'];}
            // Brand gallery: real photos uploaded by the admin. The public page shows a gallery only when these exist.
            $galleryDelete=$type==='brands'?array_values(array_filter(array_map('intval',(array)($_POST['gallery_delete']??[])))):[];
            if($type==='brands'&&!empty($_FILES['gallery']['name'][0])){
                $g=$_FILES['gallery'];$existing=$id?(int)dbRow('SELECT COUNT(*) n FROM brand_images WHERE brand_id=?',[$id])['n']:0;
                if($existing-count($galleryDelete)+count(array_filter($g['name']))>12)throw new InvalidArgumentException('Galeri maksimal 12 foto per brand.');
                foreach($g['name'] as $i=>$name){
                    if($name==='')continue;
                    $up=uploadImage(['name'=>$name,'tmp_name'=>$g['tmp_name'][$i],'error'=>$g['error'][$i],'size'=>$g['size'][$i]],'gallery');
                    if(isset($up['error']))throw new InvalidArgumentException('Foto galeri '.($i+1).': '.$up['error']);
                    $galleryNew[]=$up['path'];
                }
            }
            $db->beginTransaction();
            if($old&&$old['slug']!==$slug)saveRedirect(contentPath($type,$old),contentPath($type,$values),301,true);
            $values['updated_at']=date('Y-m-d H:i:s');$keys=array_keys($values);
            if($id){$db->prepare('UPDATE `'.$type.'` SET '.implode(',',array_map(function($k){return '`'.$k.'`=?';},$keys)).' WHERE id=?')->execute(array_merge(array_values($values),[$id]));}
            else {$db->prepare('INSERT INTO `'.$type.'` (`'.implode('`,`',$keys).'`) VALUES ('.implode(',',array_fill(0,count($keys),'?')).')')->execute(array_values($values));$id=(int)$db->lastInsertId();}
            if($type==='brands')foreach(sectionLabels() as $key=>$label)$db->prepare('INSERT INTO brand_sections(brand_id,section_key,content,updated_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE content=VALUES(content),updated_at=NOW()')->execute([$id,$key,input($_POST,'section_'.$key,50000)?:null]);
            $galleryRemoved=[];
            if($type==='brands'){
                foreach($galleryDelete as $gid){$row=dbRow('SELECT image FROM brand_images WHERE id=? AND brand_id=?',[$gid,$id]);if($row){$db->prepare('DELETE FROM brand_images WHERE id=?')->execute([$gid]);$galleryRemoved[]=$row['image'];}}
                $next=(int)dbRow('SELECT COALESCE(MAX(sort_order),0) m FROM brand_images WHERE brand_id=?',[$id])['m'];
                foreach($galleryNew as $p)$db->prepare('INSERT INTO brand_images(brand_id,image,sort_order) VALUES (?,?,?)')->execute([$id,$p,++$next]);
            }
            $db->commit();foreach($galleryRemoved as $p)deleteImage($p);redirectTo('/admin/'.$type.'.php?action=edit&id='.$id.'&saved=1',303);
        }catch(InvalidArgumentException $ex){if($db->inTransaction())$db->rollBack();foreach($galleryNew as $p)deleteImage($p);$error=$ex->getMessage();}
        catch(PDOException $ex){if($db->inTransaction())$db->rollBack();foreach($galleryNew as $p)deleteImage($p);error_log((string)$ex);$error='Data gagal disimpan. Periksa nilai dan slug yang unik.';}
    }
    $labels=['brands'=>'Brand Franchise','categories'=>'Kategori','blogs'=>'Blog & Artikel','pages'=>'Halaman Informasi','comparisons'=>'Perbandingan'];
    adminHeader($labels[$type],$type);
    echo '<div class="page-header"><h1>'.e($labels[$type]).'</h1><a class="btn btn-yellow" href="?action=add">'.adminIcon('plus').'Tambah</a></div>';
    if($error)echo '<div role="alert" class="alert alert-danger">'.e($error).'</div>';
    if(isset($_GET['saved']))echo '<div class="alert alert-success">Perubahan disimpan.</div>';
    if($action==='add'||$action==='edit'||$error){
        echo '<form method="post" enctype="multipart/form-data" class="card"><div class="card-body">'.csrfField().'<input type="hidden" name="action" value="save">';
        $cats=getCategories(false);$brands=getBrands(null,false);
        foreach($fields as $key=>$field){$kind=$field[1];$v=$values[$key]??($kind==='checkbox'?(in_array($key,['is_active','is_indexable'],true)&&$type!=='comparisons'?1:0):'');
            echo '<div class="form-group" style="margin-bottom:18px"><label class="form-label" for="f-'.$key.'">'.e($field[0]).'</label>';
            $attr=' id="f-'.$key.'" name="'.$key.'" class="form-control"'.(!empty($field[3])?' required':'');
            if(in_array($kind,['textarea','html'],true))echo '<textarea'.$attr.' rows="5" maxlength="'.$field[2].'">'.e($v).'</textarea>';
            elseif($kind==='checkbox')echo '<input type="checkbox" id="f-'.$key.'" name="'.$key.'" value="1" '.($v?'checked':'').'>';
            elseif(in_array($kind,['brand','category'],true)){echo '<select'.$attr.'><option value="">Belum dipilih</option>';foreach($kind==='brand'?$brands:$cats as $opt)echo '<option value="'.$opt['id'].'" '.((string)$v===(string)$opt['id']?'selected':'').'>'.e($opt['name']).'</option>';echo '</select>';}
            elseif($kind==='image'){if($v)echo '<img width="120" src="'.e(getImageUrl($v)).'" alt="Gambar saat ini">';echo '<input type="file"'.$attr.' accept="image/jpeg,image/png,image/webp">';}
            else {if(in_array($kind,['datetime','schedule'],true)&&$v)$v=date('Y-m-d\TH:i',strtotime($v));echo '<input'.$attr.' type="'.(in_array($kind,['datetime','schedule'],true)?'datetime-local':($kind==='decimal'?'number':($kind==='slug'?'text':$kind))).'" value="'.e($v).'"'.(in_array($kind,['number','decimal'],true)?' min="0" max="'.$field[2].'" step="'.($kind==='decimal'?'0.01':'1').'"':'').'>';}
            echo '</div>';
        }
        if($type==='brands'){
            $sections=[];if($id)foreach(dbRows('SELECT * FROM brand_sections WHERE brand_id=?',[$id]) as $sec)$sections[$sec['section_key']]=$sec['content'];
            foreach(sectionLabels() as $key=>$label)echo '<div class="form-group"><label class="form-label">'.e($label).'</label><textarea name="section_'.$key.'" class="form-control" rows="4">'.e($_POST['section_'.$key]??$sections[$key]??'').'</textarea></div>';
            echo '<fieldset class="form-group" style="margin:0 0 18px;border:1px solid #ddd;padding:12px"><legend class="form-label">Galeri foto: gerai, produk, menu (maksimal 12, JPG/PNG/WebP, 5MB per foto)</legend>';
            if($id)foreach(dbRows('SELECT * FROM brand_images WHERE brand_id=? ORDER BY sort_order,id',[$id]) as $img)echo '<label style="display:inline-block;margin:0 12px 12px 0;text-align:center"><img width="120" height="90" style="object-fit:cover;display:block" src="'.e(getImageUrl($img['image'])).'" alt="Foto galeri"><input type="checkbox" name="gallery_delete[]" value="'.(int)$img['id'].'"> Hapus</label>';
            echo '<input type="file" name="gallery[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple></fieldset>';
            if($id)echo '<p><a href="faqs.php?brand_id='.$id.'">Kelola FAQ brand ini</a></p>';
        }
        echo '<button class="btn btn-yellow" type="submit">Simpan</button> <a href="'.$type.'.php">Kembali ke daftar</a></div></form>';
    }else{
        $page=max(1,(int)input($_GET,'page',6));$limit=50;$offset=($page-1)*$limit;
        $rows=dbRows('SELECT * FROM `'.$type.'` ORDER BY id DESC LIMIT '.$limit.' OFFSET '.$offset);
        echo '<div class="admin-table-wrap"><table class="admin-table admin-table--stack"><thead><tr><th scope="col">Nama atau judul</th><th scope="col">Slug</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>';
        if(!$rows)echo '<tr><td colspan="4"><div class="empty-state"><h3>Belum ada data</h3><p>Klik Tambah untuk membuat yang pertama.</p></div></td></tr>';
        foreach($rows as $row){
            $status = $row['is_active'] ? '<span class="status-badge badge-active">Aktif</span>' : '<span class="status-badge badge-inactive">Nonaktif</span>';
            if($type==='blogs'&&$row['is_active']&&!empty($row['published_at'])&&strtotime($row['published_at'])>time())$status='<span class="status-badge badge-inactive">Terjadwal</span><br><small>'.e(date('d M Y H:i',strtotime($row['published_at']))).' WIB</small>';
            $rowName = $row['name']??$row['title']??$row['slug'];
            echo '<tr>
                <td class="cell-title">'.e($rowName).'</td>
                <td class="cell-slug-col"><span class="cell-slug">'.e($row['slug']).'</span></td>
                <td class="cell-status">'.$status.'</td>
                <td class="cell-actions">
                    <div class="action-buttons">
                        <a href="?action=edit&id='.$row['id'].'" class="btn btn-sm btn-outline" aria-label="Edit '.e($rowName).'">Edit</a>
                        <a href="'.e(url(contentPath($type,$row))).'" target="_blank" rel="noopener" class="btn btn-sm btn-outline" aria-label="Lihat '.e($rowName).' di situs (tab baru)">Lihat</a>
                        <form method="post">'.csrfField().'<input type="hidden" name="action" value="deactivate"><input type="hidden" name="id" value="'.$row['id'].'"><button class="btn btn-sm btn-danger" type="submit" aria-label="Nonaktifkan '.e($rowName).'">Nonaktifkan</button></form>
                    </div>
                </td>
            </tr>';
        }
        echo '</tbody></table></div><div class="pagination">';if($page>1)echo '<a href="?page='.($page-1).'" class="btn btn-outline">&larr; Sebelumnya</a> ';if(count($rows)===$limit)echo '<a href="?page='.($page+1).'" class="btn btn-outline">Berikutnya &rarr;</a>';echo '</div>';
    }adminFooter();
}

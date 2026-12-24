<?php
declare(strict_types=1);
require_once __DIR__.'/functions.php';
require_once __DIR__.'/public_view.php';
function dbRows(string $sql,array $params=[]): array { $q=getDB()->prepare($sql); $q->execute($params); return $q->fetchAll(); }
function dbRow(string $sql,array $params=[]): ?array { return dbRows($sql,$params)[0]??null; }
function url(string $path='/'): string { return BASE_URL.'/'.ltrim($path,'/'); }
function brandUrl(array $b): string { return url('franchise/'.$b['slug'].'/'); }
function articleUrl(array $b): string { return url('artikel/'.$b['slug'].'/'); }
function jsonValue($v): string { return json_encode($v,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); }
function pathOnly(): string {
    $p=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH) ?: '/'; $base=parse_url(BASE_URL,PHP_URL_PATH) ?: '';
    if($base && strpos($p,$base.'/')===0) $p=substr($p,strlen($base));
    return $p;
}
function redirectTo(string $path,int $code=301): void { header('Location: '.url($path),true,$code); exit; }
function failPage(int $code=404): void {
    http_response_code($code); header('X-Robots-Tag: noindex');
    pageHead($code===410?'Halaman tidak lagi tersedia':'Halaman tidak ditemukan','',pathOnly(),false);
    echo '<h1>'.($code===410?'Halaman tidak lagi tersedia':'Halaman tidak ditemukan').'</h1><p><a href="'.e(url()).'">Kembali ke beranda</a></p>'; pageFoot(); exit;
}
function attributionKeys(): array { return ['utm_source','utm_medium','utm_campaign','utm_content','utm_term','gclid','gbraid','wbraid']; }
function captureAttribution(): array {
    static $a=null; if($a!==null) return $a;
    // Cookie only: public pages must not start a PHP session (it disables page caching).
    $id=$_COOKIE['sf_visitor']??'';
    $current=[]; foreach(attributionKeys() as $key) $current[$key]=input($_GET,$key,255) ?: null;
    $current['landing_page']=url(pathOnly());
    $ref=input($_SERVER,'HTTP_REFERER',2048); $parts=parse_url($ref);
    $current['referrer']=is_array($parts)&&isset($parts['host']) ? (($parts['scheme']??'https').'://'.$parts['host'].($parts['path']??'/')) : null;
    $hasParams=false; foreach(attributionKeys() as $key) if($current[$key]!==null) $hasParams=true;
    $db=getDB(); $row=null;
    if(is_string($id)&&preg_match('/^[a-f0-9]{64}$/',$id)) {
        $row=dbRow('SELECT payload,session_payload,session_updated_at FROM visitor_attributions WHERE visitor_id=? AND expires_at>NOW()',[$id]);
    }
    if($row) {
        $first=json_decode($row['payload'],true) ?: [];
        $session=json_decode($row['session_payload']??'',true) ?: [];
        $sessionTime=$row['session_updated_at'] ? strtotime($row['session_updated_at']) : 0;
        $isNewSession=$hasParams || (time() - $sessionTime > 1800);
        if($isNewSession) $session=$current;
        $db->prepare('UPDATE visitor_attributions SET session_payload=?,session_updated_at=NOW() WHERE visitor_id=?')->execute([jsonValue($session),$id]);
    } elseif(!$hasParams && (!is_array($parts) || ($parts['host']??'')==='' || $parts['host']===parse_url(BASE_URL,PHP_URL_HOST))) {
        // Direct or internal visit with no campaign data: nothing worth storing, so no row and no cookie.
        $first=$current; $session=$current;
    } else {
        $id=bin2hex(random_bytes(32)); $first=$current; $session=$current;
        $db->prepare('INSERT INTO visitor_attributions(visitor_id,payload,session_payload,session_updated_at,created_at,expires_at) VALUES (?,?,?,NOW(),NOW(),DATE_ADD(NOW(),INTERVAL 30 DAY))')->execute([$id,jsonValue($first),jsonValue($session)]);
        setcookie('sf_visitor',$id,['expires'=>time()+30*86400,'path'=>(parse_url(BASE_URL,PHP_URL_PATH) ?: '').'/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    }
    $a=[];
    foreach(attributionKeys() as $k) {
        $a[$k]=$first[$k]??null; // Legacy backward compatibility (matches first-touch)
        $a['first_'.$k]=$first[$k]??null;
        $a['conversion_'.$k]=$session[$k]??null;
    }
    $a['landing_page']=$session['landing_page']??$first['landing_page']??null;
    $a['referrer']=$session['referrer']??$first['referrer']??null;
    return $a;
}
function publicBootstrap(): void {
    captureAttribution();
    $p=pathOnly();
    $redirect=dbRow('SELECT * FROM redirects WHERE old_path=? AND is_active=1',[$p]);
    if($redirect) { if((int)$redirect['http_code']===410) failPage(410); redirectTo($redirect['new_path'],(int)$redirect['http_code']); }
}
function filteredRequest(): bool { foreach(['category','budget','sort','q','page','banding'] as $k) if(isset($_GET[$k])) return true; return false; }
function schema(array $data): void { echo '<script type="application/ld+json">'.jsonValue(['@context'=>'https://schema.org']+$data).'</script>'; }
function seoHead(string $title,string $description,string $path,bool $index=true,string $image='',string $type='website'): void {
    $index=$index&&!filteredRequest(); $canonical=url($path); $image=$image?:url('assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-og-1200x630.jpg');
    echo '<title>'.e($title).'</title><meta name="description" content="'.e($description).'"><meta name="robots" content="'.($index?'index,follow':'noindex,follow').'"><link rel="canonical" href="'.e($canonical).'">';
    foreach(['title'=>$title,'description'=>$description,'url'=>$canonical,'type'=>$type,'image'=>$image] as $key=>$value) echo '<meta property="og:'.$key.'" content="'.e($value).'">';
    echo '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="'.e($title).'"><meta name="twitter:description" content="'.e($description).'"><meta name="twitter:image" content="'.e($image).'">';
}
function adsTrackingEnabled(): bool {
    return (bool) preg_match('/^AW-[0-9]+$/',getSetting('google_ads_id','AW-18450126867')) || (bool) preg_match('/^GTM-[A-Z0-9]+$/',getSetting('gtm_container_id'));
}
function trackingHead(): void {
    echo '<script>window.sfAttributionSource='.jsonValue(captureAttribution()['utm_source']??'direct').';window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("consent","default",{ad_storage:"denied",analytics_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",wait_for_update:500});try{if(localStorage.getItem("sf_consent")==="granted")gtag("consent","update",{ad_storage:"granted",analytics_storage:"granted",ad_user_data:"granted",ad_personalization:"granted"});}catch(e){}</script>';
    // Google Ads tag on every page, so a lead conversion can be attributed wherever it happens.
    $ads=getSetting('google_ads_id','AW-18450126867');
    if(preg_match('/^AW-[0-9]+$/',$ads)) {
        $label=getSetting('google_ads_lead_label');
        echo '<script async src="https://www.googletagmanager.com/gtag/js?id='.e($ads).'"></script><script>gtag("js",new Date());gtag("config",'.jsonValue($ads).');'.(preg_match('/^[A-Za-z0-9_-]+$/',$label)?'window.sfAdsLeadConversion='.jsonValue($ads.'/'.$label).';':'').'</script>';
    }
    $id=getSetting('gtm_container_id');
    if(preg_match('/^GTM-[A-Z0-9]+$/',$id)) echo '<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({"gtm.start":new Date().getTime(),event:"gtm.js"});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!="dataLayer"?"&l="+l:"";j.async=true;j.src="https://www.googletagmanager.com/gtm.js?id="+i+dl;f.parentNode.insertBefore(j,f);})(window,document,"script","dataLayer",'.jsonValue($id).');</script>';
}
function moneyRange($min,$max,string $unit='Rp'): string {
    if($min===null&&$max===null) return 'Belum tersedia';
    $fmt=function($n) use($unit){return ($unit==='Rp'?'Rp':'').number_format((float)$n,0,',','.').($unit==='Rp'?'':' '.$unit);};
    if($min!==null&&$max!==null) return $min==$max?$fmt($min):$fmt($min).' - '.$fmt($max);
    return $min!==null?'Mulai '.$fmt($min):'Hingga '.$fmt($max);
}
function imageTag(?string $path,string $alt,bool $hero=false): string {
    $path=$path??'';
    $src=getImageUrl($path);$size=null;
    if($path&&strpos($path,'..')===false&&!preg_match('~^https?://~',$path)) $size=@getimagesize(UPLOAD_DIR.$path);
    $w=$size[0]??480;$h=$size[1]??320; $thumb=preg_replace('/(\.[^.]+)$/','-thumb$1',$path);
    $thumbSize=($thumb!==$path&&is_file(UPLOAD_DIR.$thumb))?@getimagesize(UPLOAD_DIR.$thumb):false;
    $set=$thumbSize&&$thumbSize[0]<$w?' srcset="'.e(getImageUrl($thumb)).' '.$thumbSize[0].'w, '.e($src).' '.$w.'w" sizes="(max-width:600px) 90vw, 480px"':'';
    return '<img src="'.e($src).'" alt="'.e($alt).'" width="'.$w.'" height="'.$h.'"'.$set.($hero?' fetchpriority="high"':' loading="lazy"').' decoding="async">';
}
function budgets(): array { return ['dibawah-50-juta'=>['Di bawah Rp50 juta',0,50000000],'50-100-juta'=>['Rp50-100 juta',50000000,100000000],'100-300-juta'=>['Rp100-300 juta',100000000,300000000],'diatas-300-juta'=>['Di atas Rp300 juta',300000000,null]]; }
function budgetBrands(string $slug): array {
    $b=budgets()[$slug];
    // A lower investment figure must be explicitly supplied; missing figures are never treated as zero.
    return dbRows('SELECT * FROM brands WHERE is_active=1 AND investment_min IS NOT NULL AND investment_min'.($b[2]===null?'>':'>=').'?'.($b[2]===null?'':' AND investment_min'.($slug==='100-300-juta'?'<=?':'<?')).' ORDER BY investment_min,name',$b[2]===null?[$b[1]]:[$b[1],$b[2]]);
}
function sectionLabels(): array { return ['packages'=>'Paket / Estimasi Modal','facilities'=>'Apa yang Didapat','requirements'=>'Syarat Menjadi Mitra','location'=>'Lokasi / Kebutuhan Tempat','advantages'=>'Kelebihan','risks'=>'Pertimbangan / Risiko','audience'=>'Cocok Untuk Siapa','registration'=>'Cara Daftar','sources'=>'Sumber Data / Referensi']; }
function budgetOptions(): array { return ['under25'=>'< Rp25 juta','25-50'=>'Rp25-50 juta','50-100'=>'Rp50-100 juta','100-300'=>'Rp100-300 juta','300-500'=>'Rp300-500 juta','over500'=>'> Rp500 juta','undecided'=>'Belum menentukan']; }
function timelineOptions(): array { return ['under1'=>'< 1 bulan','1-3'=>'1-3 bulan','3-6'=>'3-6 bulan','6-12'=>'6-12 bulan','undecided'=>'Belum menentukan']; }
function scoreLead(array $lead,int $warm=40,int $hot=70): array {
    $score=($lead['budget_range']!=='undecided'?25:0)+(['under1'=>40,'1-3'=>30,'3-6'=>15,'6-12'=>5][$lead['timeline']]??0)+(!empty($lead['brand_id'])?20:0)+(!empty($lead['city'])?10:0)+(!empty($lead['email'])?5:0);
    return [$score,$score>=$hot?'hot':($score>=$warm?'warm':'cold')];
}

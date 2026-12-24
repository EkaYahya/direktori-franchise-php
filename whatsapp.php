<?php
require_once __DIR__.'/includes/platform.php';
sfSession();header('Cache-Control: no-store');header('X-Robots-Tag: noindex');
$id=(int)input($_GET,'brand',10);$b=$id?dbRow('SELECT * FROM brands WHERE id=? AND is_active=1',[$id]):null;if($id&&!$b)failPage();
$number=($b['whatsapp_number']??'')?:getSetting('whatsapp_number');if(!$number)failPage();
if(!rateLimit('whatsapp',30,900)){http_response_code(429);exit('Silakan coba lagi nanti.');}
$originPath=$b?'/franchise/'.$b['slug'].'/':'/';
$referer=parse_url(input($_SERVER,'HTTP_REFERER',2048));
if(is_array($referer)&&($referer['host']??'')===parse_url(BASE_URL,PHP_URL_HOST))$originPath=$referer['path']??'/';
$ref='SF-WA-'.strtoupper(bin2hex(random_bytes(10)));
getDB()->prepare('INSERT INTO interactions(interaction_uuid,brand_id,event_type,page_path,attribution) VALUES (?,?,?,?,?)')->execute([$ref,$id?:null,'whatsapp_click',$originPath,jsonValue(captureAttribution())]);
$ask=trim((string)input($_GET,'ask',100));
$waMsg = 'Halo, saya ingin informasi' . ($ask ? ' mengenai ' . $ask . ($b ? ' dari Franchise '.$b['name'] : '') : ($b ? ' mengenai Franchise '.$b['name'] : ' franchise'));
header('Location: '.formatWhatsApp($number, $waMsg.'. Kode Referensi: '.$ref),true,302);exit;

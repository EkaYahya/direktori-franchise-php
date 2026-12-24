<?php
declare(strict_types=1);
require_once __DIR__.'/includes/platform.php';
if(pathOnly()==='/sitemap.php')redirectTo('/sitemap.xml');
$urls=[['/',null],['/artikel/',null]];
foreach(['brands'=>'franchise/','categories'=>'kategori/','blogs'=>'artikel/','pages'=>''] as $table=>$prefix)foreach(dbRows('SELECT slug,updated_at,created_at FROM '.$table.' WHERE '.($table==='blogs'?blogLiveWhere():'is_active=1').' AND is_indexable=1') as $row)$urls[]=['/'.$prefix.$row['slug'].'/',$row['updated_at']?:$row['created_at']];
foreach(budgets() as $slug=>$budget){$rows=budgetBrands($slug);if(count($rows)>=3){$dates=array_filter(array_map(function($b){return $b['updated_at']?:$b['created_at'];},$rows));$urls[]=['/modal/'.$slug.'/',$dates?max($dates):null];}}
foreach(dbRows("SELECT c.* FROM comparisons c JOIN brands a ON a.id=c.brand_a_id JOIN brands b ON b.id=c.brand_b_id WHERE c.is_active=1 AND c.is_indexable=1 AND a.is_active=1 AND b.is_active=1 AND TRIM(COALESCE(c.intro,''))<>'' AND TRIM(COALESCE(c.analysis,''))<>''") as $row)$urls[]=['/bandingkan/'.$row['slug'].'/',$row['updated_at']?:$row['created_at']];
$excluded=array_column(dbRows('SELECT old_path FROM redirects WHERE is_active=1'),'old_path');
header('Content-Type: application/xml; charset=utf-8');echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach($urls as $entry){if(in_array($entry[0],$excluded,true))continue;echo '<url><loc>'.htmlspecialchars(url($entry[0]),ENT_XML1|ENT_QUOTES,'UTF-8').'</loc>';if($entry[1])echo '<lastmod>'.date('c',strtotime($entry[1])).'</lastmod>';echo '</url>';}
echo '</urlset>';

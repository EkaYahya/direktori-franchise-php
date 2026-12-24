<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../includes/db.php';
// These are expired anonymous tracking/rate-limit records, never CRM leads.
$db=getDB();
$attribution=$db->exec('DELETE FROM visitor_attributions WHERE expires_at<NOW()');
$q=$db->prepare('DELETE FROM rate_limits WHERE expires_at<?');$q->execute([time()]);
echo 'Expired attribution rows: '.$attribution.'; rate-limit rows: '.$q->rowCount().PHP_EOL;

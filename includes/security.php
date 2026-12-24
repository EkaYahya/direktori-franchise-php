<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
function sfSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode','1');
        session_set_cookie_params(['lifetime'=>0,'path'=> (parse_url(BASE_URL,PHP_URL_PATH) ?: '').'/','secure'=> !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Lax']);
        if(!session_start())throw new RuntimeException('Session storage is unavailable.');
    }
}
function csrfToken(): string { sfSession(); return $_SESSION['csrf'] ?? ($_SESSION['csrf']=bin2hex(random_bytes(32))); }
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.htmlspecialchars(csrfToken(),ENT_QUOTES,'UTF-8').'">'; }
function verifyCsrf(): void {
    $token=$_POST['csrf'] ?? ''; if(!is_string($token) || !hash_equals(csrfToken(),$token)) { http_response_code(403); exit('Form kedaluwarsa. Muat ulang halaman dan coba lagi.'); }
}
function input(array $data,string $key,int $max=255): string {
    $v=$data[$key]??''; return is_scalar($v) ? mb_substr(trim(str_replace("\0",'',(string)$v)),0,$max) : '';
}
function getClientIp(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $trusted = getenv('SF_TRUSTED_PROXIES');
    if ($trusted !== false && isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $proxies = array_map('trim', explode(',', $trusted));
        if (in_array($ip, $proxies, true) || $trusted === '*') {
            $forwarded = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']));
            return $forwarded[0] ?? $ip;
        }
    }
    return $ip;
}
function rateLimit(string $scope,int $limit,int $seconds): bool {
    $db=getDB(); $now=time(); $key=hash('sha256',$scope.'|'.getClientIp().'|'.intdiv($now,$seconds));
    $db->prepare('INSERT INTO rate_limits(bucket,attempts,expires_at) VALUES (?,1,?) ON DUPLICATE KEY UPDATE attempts=attempts+1')->execute([$key,$now+$seconds]);
    $q=$db->prepare('SELECT attempts FROM rate_limits WHERE bucket=?'); $q->execute([$key]); return (int)$q->fetchColumn() <= $limit;
}
function safeHtml(?string $html): string {
    if(trim(strip_tags($html??''))==='') return '';
    $doc=new DOMDocument(); $old=libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8" ?><div>'.($html??'').'</div>', LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
    $allowed=['div','p','br','strong','b','em','i','u','ul','ol','li','h2','h3','h4','blockquote','a','table','thead','tbody','tr','th','td'];
    $clean=function($node) use (&$clean,$allowed) {
        foreach(iterator_to_array($node->childNodes) as $child) {
            if($child instanceof DOMElement) {
                if(!in_array(strtolower($child->tagName),$allowed,true)) { $node->removeChild($child); continue; }
                foreach(iterator_to_array($child->attributes) as $attr) {
                    if($child->tagName==='a' && $attr->name==='href' && preg_match('~^(https?://|/(?!/)|#)~i',$attr->value)) continue;
                    $child->removeAttribute($attr->name);
                }
                $clean($child);
            }
        }
    }; $clean($doc); $out=$doc->saveHTML(); libxml_clear_errors(); libxml_use_internal_errors($old);
    return preg_replace('/<\?xml.*?\?>/','',$out);
}
function csvCell($value): string { $s=(string)($value??''); return preg_match('/^[\s]*[=+@\-]/u',$s) ? "'".$s : $s; }

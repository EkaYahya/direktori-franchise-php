<?php
require_once __DIR__.'/../../includes/security.php';
sfSession();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    verifyCsrf();
    $arrayFields=['ids','labels','values','icons','orders'];
    foreach($_POST as $key=>$value) {
        $expectsArray=in_array($key,$arrayFields,true);
        if(($expectsArray&&!is_array($value))||(!$expectsArray&&!is_string($value))) {http_response_code(422);exit('Format input tidak valid.');}
        if($expectsArray)foreach($value as $item)if(!is_string($item)){http_response_code(422);exit('Format input tidak valid.');}
    }
}
foreach($_GET as $value)if(!is_string($value)){http_response_code(400);exit('Parameter tidak valid.');}
require_once __DIR__.'/../../config.php';

function isLoggedIn() {
    return isset($_SESSION[SESSION_KEY]) && $_SESSION[SESSION_KEY]===true;
}
function requireLogin() {
    if (!isLoggedIn()) { header('Location: '.BASE_URL.'/admin/index.php'); exit; }
}
function adminLogin($username, $password) {
    require_once __DIR__.'/../../includes/db.php';
    $db = getDB();
    if (!rateLimit('login', 10, 900)) return false;
    $stmt = $db->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        $_SESSION[SESSION_KEY] = true;
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_id'] = $admin['id'];
        return true;
    }
    return false;
}
function adminLogout() {
    $_SESSION = [];
    session_destroy();
    header('Location: '.BASE_URL.'/admin/index.php');
    exit;
}
function currentAdmin() {
    return $_SESSION['admin_username'] ?? 'Admin';
}

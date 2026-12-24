<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

function getSetting($key, $default = '') {
    static $settings = null;
    if ($settings === null) $settings = getAllSettings();
    return $settings[$key] ?? $default;
}
function updateSetting($key, $value) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    return $stmt->execute([$key, $value]);
}
function getAllSettings() {
    $db = getDB();
    $rows = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
    $s = [];
    foreach ($rows as $r) $s[$r['setting_key']] = $r['setting_value'];
    return $s;
}
function getCategories($activeOnly = true) {
    $db = getDB();
    $where = $activeOnly ? "WHERE is_active=1" : "";
    return $db->query("SELECT * FROM categories $where ORDER BY sort_order ASC, name ASC")->fetchAll();
}
function getCategoryById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}
function getBrands($categoryId = null, $activeOnly = true, $featuredOnly = false) {
    $db = getDB();
    $conds = []; $params = [];
    if ($activeOnly)   { $conds[] = "b.is_active=1"; }
    if ($featuredOnly) { $conds[] = "b.is_featured=1"; }
    if ($categoryId)   { $conds[] = "b.category_id=?"; $params[] = $categoryId; }
    $where = $conds ? "WHERE ".implode(" AND ",$conds) : "";
    $stmt = $db->prepare("SELECT b.*, c.name as category_name, c.icon as category_icon, c.slug as category_slug FROM brands b LEFT JOIN categories c ON b.category_id=c.id $where ORDER BY b.sort_order ASC, b.name ASC");
    $stmt->execute($params);
    return $stmt->fetchAll();
}
function getBrandById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT b.*, c.name as category_name FROM brands b LEFT JOIN categories c ON b.category_id=c.id WHERE b.id=?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}
function getTestimonials($activeOnly = true) {
    $db = getDB();
    $where = $activeOnly ? "WHERE is_active=1" : "";
    return $db->query("SELECT * FROM testimonials $where ORDER BY id DESC")->fetchAll();
}
function getSteps($activeOnly = true) {
    $db = getDB();
    $where = $activeOnly ? "WHERE is_active=1" : "";
    return $db->query("SELECT * FROM steps $where ORDER BY sort_order ASC")->fetchAll();
}
function getStats() {
    return getDB()->query("SELECT * FROM stats ORDER BY sort_order ASC")->fetchAll();
}
function uploadImage($file, $subdir = 'brands') {
    if (!preg_match('/^[a-z]+$/',$subdir) || ($file['error']??1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return ['error'=>'Upload tidak valid.'];
    if (filesize($file['tmp_name'])>5*1024*1024) return ['error'=>'Ukuran maksimal 5MB.'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $size=@getimagesize($file['tmp_name']);
    if(!isset($types[$mime]) || !$size || $size[0]*$size[1]>25000000 || !in_array(strtolower(pathinfo($file['name'],PATHINFO_EXTENSION)),['jpg','jpeg','png','webp'],true)) return ['error'=>'Gunakan gambar JPG, PNG atau WebP yang valid.'];
    $dir=UPLOAD_DIR.$subdir.'/'; if(!is_dir($dir)) mkdir($dir,0755,true);
    $stem=bin2hex(random_bytes(16)); $ext=$types[$mime];
    if(function_exists('imagecreatefromstring')) {
        $im=@imagecreatefromstring(file_get_contents($file['tmp_name']));
        if(!$im) return ['error'=>'Gambar tidak dapat dibaca.'];
        if(function_exists('imagewebp')) $ext='webp';
        foreach([''=>1600,'-thumb'=>480] as $suffix=>$max) {
            $ratio=min(1,$max/max($size[0],$size[1])); $w=max(1,(int)round($size[0]*$ratio)); $h=max(1,(int)round($size[1]*$ratio));
            $out=imagecreatetruecolor($w,$h); imagealphablending($out,false); imagesavealpha($out,true);
            imagecopyresampled($out,$im,0,0,0,0,$w,$h,$size[0],$size[1]);
            $path=$dir.$stem.$suffix.'.'.$ext;
            $ok=$ext==='webp'?imagewebp($out,$path,82):($ext==='png'?imagepng($out,$path):imagejpeg($out,$path,85)); imagedestroy($out);
            if(!$ok) { imagedestroy($im); return ['error'=>'Gagal menyimpan gambar.']; }
        } imagedestroy($im);
    } elseif(!move_uploaded_file($file['tmp_name'],$dir.$stem.'.'.$ext)) return ['error'=>'Gagal upload.'];
    return ['success'=>true,'path'=>$subdir.'/'.$stem.'.'.$ext];
}
function deleteImage($path) {
    $base=realpath(UPLOAD_DIR); $full=realpath(UPLOAD_DIR.$path);
    if($base && $full && strpos($full,$base.DIRECTORY_SEPARATOR)===0 && is_file($full)) {
        unlink($full); $thumb=preg_replace('/(\.[^.]+)$/','-thumb$1',$full); if(is_file($thumb)) unlink($thumb);
    }
}
function getImageUrl($path) {
    if (empty($path)) return BASE_URL.'/assets/img/no-image.svg';
    if (preg_match('~^https?://~i',$path)) return $path;
    if (strpos($path,'..')!==false || !preg_match('~^[a-zA-Z0-9_/.-]+$~',$path)) return BASE_URL.'/assets/img/no-image.svg';
    return UPLOAD_URL . $path;
}
function e($str) { return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8'); }
function slugify($str) {
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
    $str = strtolower(trim($ascii !== false ? $ascii : $str));
    $str = preg_replace('/[^a-z0-9\s-]/','', $str);
    $str = preg_replace('/[\s-]+/','-', $str);
    return trim($str,'-');
}
function formatWhatsApp($number, $message = '') {
    $clean = preg_replace('/[^0-9]/','', $number);
    if (substr($clean,0,1)==='0') $clean = '62'.substr($clean,1);
    $url = 'https://wa.me/'.$clean;
    if ($message) $url .= '?text='.urlencode($message);
    return $url;
}
function countBrands($activeOnly = false) {
    $where = $activeOnly ? "WHERE is_active=1" : "";
    return getDB()->query("SELECT COUNT(*) FROM brands $where")->fetchColumn();
}
function countCategories() {
    return getDB()->query("SELECT COUNT(*) FROM categories WHERE is_active=1")->fetchColumn();
}
function countTestimonials() {
    return getDB()->query("SELECT COUNT(*) FROM testimonials WHERE is_active=1")->fetchColumn();
}

// Scheduled articles: a blog row goes live once published_at (Asia/Jakarta, PHP clock) has passed.
// No cron needed; every public query filters on it. The column is added on first use when the
// host has not run migrations/017 yet, so the feature works right after uploading the files.
function blogScheduleReady(): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    $db = getDB();
    try {
        if ($db->query("SHOW COLUMNS FROM blogs LIKE 'published_at'")->fetch()) return $ready = true;
        $db->exec('ALTER TABLE blogs ADD COLUMN published_at DATETIME NULL');
        $db->exec('UPDATE blogs SET published_at=created_at WHERE published_at IS NULL');
        $db->exec('ALTER TABLE blogs ADD INDEX blogs_published (is_active, published_at)');
        return $ready = true;
    } catch (PDOException $e) {
        error_log('blogScheduleReady: ' . $e->getMessage());
        return $ready = (bool) $db->query("SHOW COLUMNS FROM blogs LIKE 'published_at'")->fetch();
    }
}

// SQL condition for articles visible to the public. $alias is a table alias such as 'b.'.
function blogLiveWhere(string $alias = ''): string {
    $sql = $alias . 'is_active=1';
    if (blogScheduleReady()) $sql .= ' AND (' . $alias . 'published_at IS NULL OR ' . $alias . "published_at<='" . date('Y-m-d H:i:s') . "')";
    return $sql;
}

function blogOrderBy(string $alias = ''): string {
    return blogScheduleReady() ? 'COALESCE(' . $alias . 'published_at,' . $alias . 'created_at) DESC, ' . $alias . 'id DESC' : $alias . 'created_at DESC, ' . $alias . 'id DESC';
}

function blogIsLive(array $blog): bool {
    return !empty($blog['is_active']) && (empty($blog['published_at']) || strtotime($blog['published_at']) <= time());
}

function blogPublishedAt(array $blog): string {
    return (string) (($blog['published_at'] ?? null) ?: $blog['created_at']);
}

function getBlogs($activeOnly = true, $limit = null) {
    $db = getDB();
    $where = $activeOnly ? 'WHERE ' . blogLiveWhere() : '';
    $limitClause = $limit ? "LIMIT " . (int)$limit : "";
    return $db->query("SELECT * FROM blogs $where ORDER BY " . blogOrderBy() . " $limitClause")->fetchAll();
}

function getBlogById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM blogs WHERE id=?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getBlogBySlug($slug) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM blogs WHERE slug=?");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

function countBlogs($activeOnly = false) {
    $where = $activeOnly ? 'WHERE ' . blogLiveWhere() : '';
    return getDB()->query("SELECT COUNT(*) FROM blogs $where")->fetchColumn();
}

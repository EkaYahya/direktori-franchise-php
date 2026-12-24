<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/functions.php';
$db = getDB();
if (!$db->query("SELECT GET_LOCK('sf_migrations', 30)")->fetchColumn()) throw new RuntimeException('Migration lock unavailable');
$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(190) PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB');
foreach (glob(__DIR__ . '/*.sql') as $file) {
    $version = basename($file);
    $done = $db->prepare('SELECT 1 FROM schema_migrations WHERE version=?'); $done->execute([$version]);
    if ($done->fetchColumn()) { echo "Already applied: $version\n"; continue; }
    $sql = preg_replace('/^--.*$/m', '', file_get_contents($file));
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement); if (!$statement) continue;
        if (preg_match('/ALTER TABLE `?(\w+)`? ADD COLUMN `?(\w+)`?/i', $statement, $m)) {
            $check=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
            $check->execute([$m[1],$m[2]]); if($check->fetchColumn()) continue;
        }
        if (preg_match('/ALTER TABLE (\w+) ADD (?:UNIQUE )?INDEX (\w+)/i', $statement, $m)) {
            $check=$db->prepare('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?');
            $check->execute([$m[1],$m[2]]); if($check->fetchColumn()) continue;
        }
        if (preg_match('/ALTER TABLE (\w+) MODIFY COLUMN (\w+) (VARCHAR\((\d+)\)|LONGTEXT)/i', $statement, $m)) {
            $check=$db->prepare('SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
            $check->execute([$m[1],$m[2]]); $capacity=$check->fetchColumn();
            $target=strtoupper($m[3])==='LONGTEXT'?4294967295:(int)$m[4];
            if($capacity!==false && (float)$capacity >= $target) continue;
        }
        $db->exec($statement);
    }
    $db->prepare('INSERT INTO schema_migrations VALUES (?,NOW())')->execute([$version]);
    echo "Applied: $version\n";
}
// Names only supply a slug once. Subsequent name edits never rewrite public URLs.
foreach ($db->query("SELECT id,name FROM brands WHERE slug IS NULL OR slug='' ORDER BY id")->fetchAll() as $b) {
    $base=substr(slugify($b['name']),0,160) ?: 'brand'; $slug=$base; $n=1;
    $q=$db->prepare('SELECT id FROM brands WHERE slug=? AND id<>?');
    do { $q->execute([$slug,$b['id']]); $exists=$q->fetchColumn(); if($exists) $slug=$base.'-'.++$n; } while($exists);
    $db->prepare('UPDATE brands SET slug=? WHERE id=?')->execute([$slug,$b['id']]);
}
$pages = [
 'tentang-kami'=>['Tentang Kami','Seputar Franchise menyajikan direktori dan informasi peluang usaha. Gunakan informasi sebagai bahan awal untuk berdiskusi langsung dengan pemilik brand.'],
 'kebijakan-privasi'=>['Kebijakan Privasi',"Kami menerima nama, nomor WhatsApp, email opsional, kota, pilihan brand, budget, timeline dan pesan melalui formulir untuk menindaklanjuti permintaan Anda.\nCookie pihak pertama menyimpan pengenal acak untuk atribusi kunjungan selama 30 hari. Parameter kampanye, pengenal klik iklan, halaman pertama dan situs perujuk dapat disimpan bersama permintaan.\nJika Google Tag Manager diaktifkan, pengelola dapat menggunakan tag analitik dan iklan sesuai pengaturan persetujuan. Klik WhatsApp dicatat sebagai interaksi dan membuka layanan WhatsApp yang memiliki kebijakan sendiri.\nData permintaan disimpan selama diperlukan untuk tindak lanjut dan administrasi. Hubungi pengelola melalui kontak WhatsApp website untuk permintaan akses, koreksi atau penghapusan. Pengelola dapat menyesuaikan periode retensi dan kebijakan ini."],
 'syarat-ketentuan'=>['Syarat dan Ketentuan','Informasi website menjadi referensi awal. Persyaratan, biaya dan perjanjian kemitraan harus dikonfirmasi langsung kepada brand. Mengirim formulir bukan persetujuan investasi atau jaminan diterima sebagai mitra.'],
 'disclaimer'=>['Disclaimer','Kisaran modal dan estimasi BEP, jika tersedia, bukan jaminan keuntungan atau harga resmi. Hasil usaha bergantung pada banyak faktor. Periksa sumber, tanggal verifikasi, biaya terbaru dan risiko sebelum mengambil keputusan.']
];
foreach($pages as $slug=>$p) $db->prepare('INSERT IGNORE INTO pages(slug,title,content) VALUES (?,?,?)')->execute([$slug,$p[0],$p[1]]);
foreach(['gtm_container_id'=>'','lead_hot_threshold'=>'70','lead_warm_threshold'=>'40'] as $key=>$value) $db->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES (?,?)')->execute([$key,$value]);
$db->query("SELECT RELEASE_LOCK('sf_migrations')");
echo "Migration complete; existing rows preserved.\n";

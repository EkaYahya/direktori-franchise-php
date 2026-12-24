<?php
// Membuat zip deploy cPanel dari folder lokal. Jalankan: php tools/build_deploy_zip.php
// Hasil: ../seputarfranchise_deploy/seputarfranchise_deploy_YYYY-MM-DD.zip
// Tidak ikut: config.local.php lokal, tests, database, isi storage, .git, docs, sabar, *.md, *.log, error_log.
// config.production.php (tidak di-commit) masuk ke zip sebagai config.local.php, jadi kredensial DB server ikut terbawa.
if (PHP_SAPI !== 'cli') exit;
$root = str_replace('\\', '/', dirname(__DIR__));
if (!is_file("$root/config.production.php")) exit("config.production.php belum ada. Salin dari config.local.example.php dan isi kredensial DB server.\n");
$outDir = dirname($root) . '/seputarfranchise_deploy';
if (!is_dir($outDir)) mkdir($outDir, 0755, true);
$out = $argv[1] ?? $outDir . '/seputarfranchise_deploy_' . date('Y-m-d') . '.zip';
$skipTop = ['docs', 'sabar', 'tests', 'database', 'storage', 'config.local.php', 'config.production.php', 'error_log'];
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) exit("Gagal membuat $out\n");
$n = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    $top = explode('/', $rel)[0];
    if (in_array($top, $skipTop, true)) continue;
    // Top-level dot folders (.git, editor and tool settings) stay local; the root .htaccess file still ships.
    if ($top[0] === '.' && $top !== $rel) continue;
    if (preg_match('~\.(md|log|zip)$~i', $rel) || preg_match('~(^|/)error_log$~', $rel)) continue;
    if (preg_match('~\.sql$~i', $rel) && $top !== 'migrations') continue;
    // The site now runs on the .id kit; the old .com kit stays local only, as do the kit's guide files.
    if (str_starts_with($rel, 'assets/seputarfranchise-com-website-kit/') || preg_match('~^assets/seputarfranchise-id-website-kit/(06-panduan/|MULAI-DI-SINI\.txt$)~', $rel)) continue;
    $zip->addFile($f->getPathname(), $rel);
    $n++;
}
$zip->addFile("$root/config.production.php", 'config.local.php'); $n++;
if (is_file("$root/storage/.htaccess")) { $zip->addFile("$root/storage/.htaccess", 'storage/.htaccess'); $n++; }
$zip->close();
printf("%d file, %.1f MB: %s\n", $n, filesize($out) / 1048576, $out);

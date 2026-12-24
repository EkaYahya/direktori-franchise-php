<?php
declare(strict_types=1);
// Create an admin account, or reset its password if the username exists.
// Run: php tools/create_admin.php <username>
// The password is read from the terminal so it never lands in shell history.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/db.php';
$username = trim($argv[1] ?? '');
if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) exit("Pakai: php tools/create_admin.php <username>  (3-100 huruf, angka, _ . -)\n");
echo 'Password baru (minimal 12 karakter): ';
$password = trim((string) fgets(STDIN));
if (strlen($password) < 12) exit("Password minimal 12 karakter.\n");
$q = getDB()->prepare('INSERT INTO admins (username, password) VALUES (?, ?) ON DUPLICATE KEY UPDATE password = VALUES(password)');
$q->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
echo $q->rowCount() === 1 ? "Admin '$username' dibuat.\n" : "Password admin '$username' diperbarui.\n";

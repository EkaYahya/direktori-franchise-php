<?php
require_once __DIR__ . '/config.php';
// Existing installations are upgraded only by the CLI migration runner.
http_response_code(403);
header('Content-Type: text/plain; charset=utf-8');
exit('Installer publik dinonaktifkan. Gunakan prosedur deployment CLI.');

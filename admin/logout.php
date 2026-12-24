<?php
require_once __DIR__.'/includes/auth.php';
requireLogin();
if (($_SERVER['REQUEST_METHOD']??'GET') !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
adminLogout();

<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/../config.php';
if (isLoggedIn()) { header('Location: '.BASE_URL.'/admin/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if ($u && $p) {
        if (adminLogin($u, $p)) { header('Location: '.BASE_URL.'/admin/dashboard.php'); exit; }
        else $error = 'Username atau password salah.';
    } else $error = 'Username dan password harus diisi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login CMS SeputarFranchise</title>
<meta name="robots" content="noindex,nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
<main class="login-page">
  <div class="login-box">
    <div class="login-logo">
      <img src="<?= BASE_URL ?>/assets/seputarfranchise-id-website-kit/01-wordpress/seputarfranchise-id-logo-header.webp" alt="SeputarFranchise.id" width="900" height="124">
      <div class="login-logo-sub">CMS admin</div>
    </div>
    <h1>Masuk ke CMS</h1>
    <p>Kelola brand, artikel, dan lead yang masuk.</p>
    <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" novalidate><?= csrfField() ?>
      <div class="form-group" style="margin-bottom:16px;">
        <label class="form-label" for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control" placeholder="Username" autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
      </div>
      <div class="form-group" style="margin-bottom:20px;">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="Password" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn-yellow btn-lg btn-login" id="loginBtn">Masuk ke CMS</button>
    </form>
    <p class="login-back"><a href="<?= BASE_URL ?>/">Kembali ke website</a></p>
  </div>
</main>
<script src="<?= BASE_URL ?>/assets/js/admin.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/admin.js') ?>"></script>
</body>
</html>

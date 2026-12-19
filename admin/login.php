<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

if (sgmcIsAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!sgmcVerifyCsrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = sgmcDb()->prepare('SELECT id, username, password_hash FROM admins WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        $row = $stmt->fetch();

        if ($row && password_verify($password, (string) $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['sgmc_admin_id'] = (int) $row['id'];
            $_SESSION['sgmc_admin_user'] = (string) $row['username'];
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Sign In | Shree Gurukrupa Metal Cast</title>
  <link rel="icon" type="image/png" href="../assets/images/logo-2.png" />
  <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Roboto+Mono:wght@400;500;600&family=Work+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/admin.css" />
</head>
<body class="adm-body">
  <div class="adm-login-wrap">
    <div class="adm-login-card">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
        <img src="../assets/images/logo-2.png" alt="SGMC" style="width:44px;height:44px;object-fit:contain;" />
        <div>
          <div style="font-weight:700;font-size:16px;">Shree Gurukrupa Metal Cast</div>
          <div style="font-size:12px;color:#5c6268;">Admin &amp; RFQ Management Portal</div>
        </div>
      </div>

      <?php if ($error !== ''): ?>
        <div class="adm-alert adm-alert-err"><?= sgmcEsc($error) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
        <div class="adm-field">
          <label for="username">Username</label>
          <input id="username" name="username" type="text" class="adm-input" required autofocus autocomplete="username" />
        </div>
        <div class="adm-field">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" class="adm-input" required autocomplete="current-password" />
        </div>
        <button type="submit" class="adm-btn adm-btn-primary" style="width:100%;padding:10px;">Sign In</button>
      </form>

      <div style="margin-top:16px;padding-top:12px;border-top:1px solid #e2e2dc;font-size:12px;color:#5c6268;display:flex;justify-content:space-between;align-items:center;">
        <span>Default: <code>admin</code> / <code>Sgmc@1996</code></span>
        <a href="../index.php" style="color:#9c7930;text-decoration:none;font-weight:600;">&larr; Back to Site</a>
      </div>
    </div>
  </div>
</body>
</html>

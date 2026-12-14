<?php
require __DIR__ . '/lib/bootstrap.php';
start_app_session();
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Same message for unknown email and wrong password, so accounts cannot be guessed.
    if ($user && password_verify($pass, $user['password_hash'])) {
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
        audit((int)$user['id'], 'login');
        header('Location: dashboard.php');
        exit;
    }
    audit(null, 'login_failed', substr($email, 0, 120));
    $error = 'Email or password is not correct.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Log in | Independent Education</title>
<style>
body{font-family:system-ui,sans-serif;background:#f6f8fc;color:#10213f;margin:0;padding:24px}
.box{max-width:420px;margin:40px auto;background:#fff;border:1px solid #dde3ee;border-radius:14px;padding:28px}
label{display:block;margin:14px 0 6px;font-weight:600}
input{width:100%;box-sizing:border-box;padding:11px;border:1px solid #dde3ee;border-radius:10px;font-size:16px}
button{margin-top:20px;width:100%;padding:12px;border:0;border-radius:10px;background:#ff914d;color:#10213f;font-weight:700;font-size:16px;cursor:pointer}
.err{background:#fff1ea;border:1px solid #ffb98a;padding:10px 12px;border-radius:10px;margin-bottom:12px}
a{color:#1d6fb0}
</style>
</head>
<body>
<main class="box">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" required maxlength="190" value="<?= e($email) ?>" autocomplete="username">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <button type="submit">Log in</button>
  </form>
  <p>New student? <a href="register.php">Create an account</a></p>
</main>
</body>
</html>

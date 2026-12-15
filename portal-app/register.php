<?php
require __DIR__ . '/lib/bootstrap.php';
start_app_session();
$errors = [];
$old = ['full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $again = (string)($_POST['password_again'] ?? '');
    $old = ['full_name' => $name, 'email' => $email];

    if ($name === '' || mb_strlen($name) > 150) { $errors[] = 'Enter your full name.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) { $errors[] = 'Enter a valid email address.'; }
    if (strlen($pass) < 10) { $errors[] = 'Password must be at least 10 characters.'; }
    if (!hash_equals($pass, $again)) { $errors[] = 'The two passwords do not match.'; }

    if (!$errors) {
        $pdo = db();
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            // Same message whether or not the email exists would be ideal; kept simple for Phase 2.
            $errors[] = 'An account with this email already exists. Please log in.';
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO users (email, password_hash, full_name, role) VALUES (?, ?, ?, "student")')
                    ->execute([$email, password_hash($pass, PASSWORD_DEFAULT), $name]);
                $userId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO students (user_id) VALUES (?)')->execute([$userId]);
                $studentId = (int)$pdo->lastInsertId();
                // Student ID: IE-<year>-<zero-padded row number>, unique and never reused.
                $code = sprintf('IE-%s-%06d', date('Y'), $studentId);
                $pdo->prepare('UPDATE students SET student_code = ? WHERE id = ?')->execute([$code, $studentId]);
                $pdo->commit();
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
                audit($userId, 'register', 'student:' . $code);
                header('Location: dashboard.php');
                exit;
            } catch (Throwable $err) {
                $pdo->rollBack();
                error_log('register failed: ' . $err->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Create account | Independent Education</title>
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
  <h1>Create your account</h1>
  <?php if ($errors): ?>
    <div class="err" role="alert"><?php foreach ($errors as $m): ?><p style="margin:0"><?= e($m) ?></p><?php endforeach; ?></div>
  <?php endif; ?>
  <form method="post" action="register.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="full_name">Full name</label>
    <input id="full_name" name="full_name" required maxlength="150" value="<?= e($old['full_name']) ?>" autocomplete="name">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" required maxlength="190" value="<?= e($old['email']) ?>" autocomplete="email">
    <label for="password">Password (at least 10 characters)</label>
    <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
    <label for="password_again">Repeat password</label>
    <input id="password_again" name="password_again" type="password" required minlength="10" autocomplete="new-password">
    <button type="submit">Create account</button>
  </form>
  <p>Already have an account? <a href="login.php">Log in</a></p>
</main>
</body>
</html>

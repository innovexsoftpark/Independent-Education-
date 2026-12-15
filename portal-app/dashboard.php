<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_role('student');

// Every query is limited to this student's own rows.
$stmt = db()->prepare(
    'SELECT s.id AS student_id, s.student_code FROM students s WHERE s.user_id = ?'
);
$stmt->execute([$user['id']]);
$student = $stmt->fetch();

$apps = [];
$unread = 0;
if ($student) {
    $a = db()->prepare(
        'SELECT a.reference_no, a.status, a.intake, c.title AS course, u.name AS university
           FROM applications a
           JOIN courses c ON c.id = a.course_id
           JOIN universities u ON u.id = c.university_id
          WHERE a.student_id = ?
          ORDER BY a.created_at DESC'
    );
    $a->execute([$student['student_id']]);
    $apps = $a->fetchAll();
}
$n = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$n->execute([$user['id']]);
$unread = (int)$n->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>My dashboard | Independent Education</title>
<style>
body{font-family:system-ui,sans-serif;background:#f6f8fc;color:#10213f;margin:0;padding:24px}
.box{max-width:720px;margin:24px auto;background:#fff;border:1px solid #dde3ee;border-radius:14px;padding:24px}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px;border-bottom:1px solid #dde3ee}
button{padding:10px 16px;border:0;border-radius:10px;background:#1d6fb0;color:#fff;font-weight:700;cursor:pointer}
</style>
</head>
<body>
<main class="box">
  <h1>Hello, <?= e($user['full_name']) ?></h1>
  <p>Student ID: <strong><?= e($student['student_code'] ?? 'not assigned yet') ?></strong></p>
  <p>Unread notifications: <?= $unread ?></p>
  <h2>My applications</h2>
  <?php if (!$apps): ?>
    <p>No applications yet. Your counsellor will add them here.</p>
  <?php else: ?>
    <table>
      <tr><th>Reference</th><th>University</th><th>Course</th><th>Intake</th><th>Status</th></tr>
      <?php foreach ($apps as $row): ?>
      <tr>
        <td><?= e($row['reference_no']) ?></td>
        <td><?= e($row['university']) ?></td>
        <td><?= e($row['course']) ?></td>
        <td><?= e($row['intake']) ?></td>
        <td><?= e(str_replace('_', ' ', $row['status'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
  <form method="post" action="logout.php" style="margin-top:24px">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button type="submit">Log out</button>
  </form>
</main>
</body>
</html>

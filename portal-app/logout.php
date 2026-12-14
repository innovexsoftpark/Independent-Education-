<?php
require __DIR__ . '/lib/bootstrap.php';
start_app_session();
// Logout only by POST with the CSRF token, so another site cannot log people out with a link.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the logout button.');
}
csrf_check();
if (!empty($_SESSION['user_id'])) {
    audit((int)$_SESSION['user_id'], 'logout');
}
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;

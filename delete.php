<?php
require_once 'db.php';
require_once 'auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$token = $_POST['_csrf'] ?? '';

if (!verify_csrf($token)) {
    die('Invalid CSRF token.');
}

if ($id <= 0) {
    header('Location: dashboard.php');
    exit;
}

$conn = db_connect();
$stmt = $conn->prepare('DELETE FROM visitors WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: dashboard.php');
exit;

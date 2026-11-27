<?php
require_once __DIR__ . '/../includes/auth_check.php';

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'student'], true)) {
    http_response_code(403);
    exit;
}
require_role($role);

$studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
if (!$studentId) {
    http_response_code(404);
    exit;
}

$pending = $role === 'admin' && ($_GET['pending'] ?? '') === '1';
$photoColumn = $pending ? 'pending_photo_path' : 'profile_photo_path';
$sql = "SELECT $photoColumn AS photo_path FROM students WHERE student_id=?";
$params = [$studentId];
if ($role === 'student') {
    $sql .= ' AND user_id=?';
    $params[] = $_SESSION['user_id'];
}
$st = db()->prepare($sql);
$st->execute($params);
$filename = $st->fetchColumn();
$path = student_photo_file(is_string($filename) ? $filename : null);

if ($path === null || !is_file($path)) {
    http_response_code(404);
    exit;
}

if (!class_exists('finfo')) {
    http_response_code(500);
    exit;
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($path);

<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/exam_engine.php';
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') json_out(['ok' => false, 'error' => 'Not logged in'], 401);
require_role('student');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) json_out(['ok' => false, 'error' => 'Bad token'], 419);

$types = ['copy_attempt','cut_attempt','paste_attempt','print_attempt','screenshot_key',
    'visibility_hidden','fullscreen_exit','paste_suspected','recording_interrupted','recording_error'];
$type = (string)($_POST['event_type'] ?? '');
if (!in_array($type, $types, true)) json_out(['ok' => false, 'error' => 'Invalid event'], 400);
$aid = (int)($_POST['attempt_id'] ?? 0);
$st = db()->prepare('SELECT attempt_id FROM exam_attempts WHERE attempt_id=? AND student_id=?');
$st->execute([$aid, current_student()['student_id']]);
if (!$st->fetch()) json_out(['ok' => false, 'error' => 'Attempt not found'], 403);
$details = mb_substr(trim((string)($_POST['details'] ?? '')), 0, 255);
db()->prepare('INSERT INTO exam_security_events (attempt_id, event_type, details) VALUES (?,?,?)')
    ->execute([$aid, $type, $details ?: null]);
json_out(['ok' => true]);

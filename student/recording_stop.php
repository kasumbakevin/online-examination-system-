<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) json_out(['ok' => false, 'error' => 'Bad token'], 419);
$aid = (int)($_POST['attempt_id'] ?? 0);
$recordingId = (int)($_POST['recording_id'] ?? 0);
$status = (string)($_POST['status'] ?? '');
if (!in_array($status, ['completed', 'interrupted', 'failed'], true)) json_out(['ok' => false, 'error' => 'Invalid recording status'], 400);
$st = db()->prepare('UPDATE exam_recordings r JOIN exam_attempts a ON a.attempt_id=r.attempt_id
                     SET r.status=?, r.ended_at=NOW() WHERE a.attempt_id=? AND r.recording_id=? AND a.student_id=? AND r.status="recording"');
$st->execute([$status, $aid, $recordingId, current_student()['student_id']]);
if ($st->rowCount() !== 1) json_out(['ok' => false, 'error' => 'No active recording session was found'], 409);
json_out(['ok' => true]);

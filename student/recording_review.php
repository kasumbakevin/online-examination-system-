<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/exam_engine.php';
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'examiner'], true)) json_out(['ok' => false, 'error' => 'Forbidden'], 403);
require_role($role);
$aid = (int)($_GET['attempt'] ?? 0);
$owner = $role === 'admin' ? '' : ' AND e.created_by=?';
$st = db()->prepare('SELECT a.attempt_id FROM exam_attempts a JOIN examinations e ON e.exam_id=a.exam_id
                     WHERE a.attempt_id=?' . $owner);
$st->execute($role === 'admin' ? [$aid] : [$aid, (int)$_SESSION['user_id']]);
if (!$st->fetch()) json_out(['ok' => false, 'error' => 'Submission not found'], 404);

$recordingId = (int)($_GET['recording_id'] ?? 0);
if ($recordingId) {
    $st = db()->prepare('SELECT r.recording_id, r.mime_type FROM exam_recordings r
                         WHERE r.recording_id=? AND r.attempt_id=?');
    $st->execute([$recordingId, $aid]); $recording = $st->fetch();
    if (!$recording) json_out(['ok' => false, 'error' => 'Recording not found'], 404);
    $chunk = filter_var($_GET['chunk'] ?? null, FILTER_VALIDATE_INT);
    if ($chunk !== false && $chunk !== null) {
        $st = db()->prepare('SELECT chunk_data FROM exam_recording_chunks WHERE recording_id=? AND sequence_number=?');
        $st->execute([$recordingId, $chunk]); $data = $st->fetchColumn();
        if ($data === false) { http_response_code(404); exit; }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $data; exit;
    }
}

$st = db()->prepare('SELECT r.recording_id, r.session_number, r.mime_type, r.status, r.started_at, r.ended_at,
                            (SELECT COUNT(*) FROM exam_recording_chunks c WHERE c.recording_id=r.recording_id) chunk_count
                     FROM exam_recordings r WHERE r.attempt_id=? ORDER BY r.session_number');
$st->execute([$aid]);
json_out(['ok' => true, 'recordings' => $st->fetchAll()]);

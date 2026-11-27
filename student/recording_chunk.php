<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) json_out(['ok' => false, 'error' => 'Bad token'], 419);
$aid = (int)($_POST['attempt_id'] ?? 0);
$recordingId = (int)($_POST['recording_id'] ?? 0);
$sequence = filter_var($_POST['sequence'] ?? null, FILTER_VALIDATE_INT);
$upload = $_FILES['chunk'] ?? null;
if ($sequence === false || $sequence === null || !$upload || $upload['error'] !== UPLOAD_ERR_OK || $upload['size'] < 1 || $upload['size'] > 4 * 1024 * 1024) {
    json_out(['ok' => false, 'error' => 'Invalid or oversized recording chunk'], 400);
}
$pdo = db();
$pdo->beginTransaction();
try {
    $st = $pdo->prepare('SELECT r.recording_id FROM exam_recordings r JOIN exam_attempts a ON a.attempt_id=r.attempt_id
                         WHERE a.attempt_id=? AND r.recording_id=? AND a.student_id=? AND a.status="in_progress" AND r.status="recording" FOR UPDATE');
    $st->execute([$aid, $recordingId, current_student()['student_id']]); $rec = $st->fetch();
    if (!$rec) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Recording session is not active'], 409); }
    $next = $pdo->prepare('SELECT COALESCE(MAX(sequence_number)+1,0) FROM exam_recording_chunks WHERE recording_id=?');
    $next->execute([$rec['recording_id']]);
    if ((int)$sequence !== (int)$next->fetchColumn()) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Unexpected recording chunk sequence'], 409); }
    $data = file_get_contents($upload['tmp_name']);
    if ($data === false) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Could not read recording chunk'], 400); }
    $pdo->prepare('INSERT INTO exam_recording_chunks (recording_id, sequence_number, chunk_data) VALUES (?,?,?)')
        ->execute([$rec['recording_id'], $sequence, $data]);
    $pdo->commit();
    json_out(['ok' => true, 'next_sequence' => (int)$sequence + 1]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('recording_chunk: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not store recording chunk'], 500);
}

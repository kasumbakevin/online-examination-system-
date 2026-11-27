<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) json_out(['ok' => false, 'error' => 'Bad token'], 419);
$aid = (int)($_POST['attempt_id'] ?? 0);
$mime = (string)($_POST['mime_type'] ?? '');
if (!preg_match('/^video\\/(webm|mp4)(;codecs=[a-zA-Z0-9., _-]+)?$/', $mime)) json_out(['ok' => false, 'error' => 'Unsupported recording format'], 400);
$pdo = db();
$pdo->beginTransaction();
try {
    $st = $pdo->prepare('SELECT *, NOW()>deadline_at AS expired FROM exam_attempts WHERE attempt_id=? AND student_id=? FOR UPDATE');
    $st->execute([$aid, current_student()['student_id']]); $att = $st->fetch();
    if (!$att || $att['status'] !== 'in_progress' || $att['recording_mode'] === 'off' || !$att['recording_consent_at']) {
        $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Recording is not allowed for this attempt'], 403);
    }
    if ((int)$att['expired']) {
        $pdo->commit(); finalize_attempt($aid); json_out(['ok' => false, 'error' => 'The exam deadline has passed'], 409);
    }
    $pdo->prepare('UPDATE exam_recordings SET status="interrupted", ended_at=NOW()
                   WHERE attempt_id=? AND status="recording"')->execute([$aid]);
    $number = $pdo->prepare('SELECT COALESCE(MAX(session_number)+1,1) FROM exam_recordings WHERE attempt_id=?');
    $number->execute([$aid]); $sessionNumber = (int)$number->fetchColumn();
    $pdo->prepare('INSERT INTO exam_recordings (attempt_id, session_number, mime_type, status, started_at)
                   VALUES (?,?,?,"recording",NOW())')->execute([$aid, $sessionNumber, $mime]);
    $rid = (int)$pdo->lastInsertId();
    $pdo->commit();

    $retention = (int)setting('recording_retention_days', '90');
    if ($retention > 0) {
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . $retention . ' days'));
        $pdo->prepare('UPDATE exam_recordings r JOIN exam_attempts a ON a.attempt_id=r.attempt_id
                       SET r.status="interrupted", r.ended_at=COALESCE(a.submitted_at,a.deadline_at)
                       WHERE r.status="recording" AND (a.status<>"in_progress" OR a.deadline_at<?)')
            ->execute([$cutoff]);
        $pdo->prepare('DELETE FROM exam_recordings WHERE ended_at IS NOT NULL AND ended_at < ?')->execute([$cutoff]);
    }
    log_activity((int)$_SESSION['user_id'], 'exam_recording_started', "attempt $aid");
    json_out(['ok' => true, 'recording_id' => $rid, 'next_sequence' => 0]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('recording_start: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not start recording storage'], 500);
}

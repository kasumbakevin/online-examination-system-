<?php
/** Review one attempt and manually mark short-answer questions. Wrapper sets $role. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../exam_engine.php';
$pdo = db(); $uid = (int)$_SESSION['user_id']; $aid = (int)($_GET['id'] ?? $_POST['attempt_id'] ?? 0);
$st = $pdo->prepare('SELECT a.*, e.title, e.created_by, e.total_marks, u.full_name, s.registration_number
    FROM exam_attempts a JOIN examinations e ON e.exam_id=a.exam_id JOIN students s ON s.student_id=a.student_id JOIN users u ON u.user_id=s.user_id WHERE a.attempt_id=?');
$st->execute([$aid]); $att = $st->fetch();
if (!$att || ($role !== 'admin' && (int)$att['created_by'] !== $uid)) { http_response_code(403); exit('403 Forbidden - submission not found or not yours.'); }
if ($att['status'] === 'in_progress') { flash('warning', 'This attempt is still in progress.'); redirect("$role/submissions.php"); }

$rowsSql = 'SELECT q.question_id, q.question_text, q.question_type, q.marks, q.correct_answer, eq.question_order,
    sa.answer_id, sa.selected_option_id, sa.answer_text, sa.is_correct, sa.marks_awarded, mm.feedback,
    (SELECT option_text FROM question_options WHERE option_id=sa.selected_option_id) chosen_text,
    (SELECT CONCAT(option_label, ". ", option_text) FROM question_options WHERE question_id=q.question_id AND is_correct=1 LIMIT 1) correct_text
  FROM examination_questions eq JOIN questions q ON q.question_id=eq.question_id
  LEFT JOIN student_answers sa ON sa.question_id=q.question_id AND sa.attempt_id=?
  LEFT JOIN manual_marks mm ON mm.answer_id=sa.answer_id
  WHERE eq.exam_id=? ORDER BY eq.question_order, q.question_id';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $r = $pdo->prepare($rowsSql); $r->execute([$aid, $att['exam_id']]);
    $orderIds = attempt_question_ids($aid, (int)$att['exam_id']); $position = array_flip($orderIds);
    $reviewRows = $r->fetchAll();
    usort($reviewRows, fn($a, $b) => $position[(int)$a['question_id']] <=> $position[(int)$b['question_id']]);
    $errors = []; $updates = [];
    foreach ($reviewRows as $row) {
        if ($row['question_type'] !== 'short_answer' || !$row['answer_id']) continue;
        $key = 'mark_' . $row['answer_id'];
        if (!isset($_POST[$key]) || trim($_POST[$key]) === '') continue;
        $m = (float)$_POST[$key];
        if (!is_numeric($_POST[$key]) || $m < 0 || $m > (float)$row['marks']) { $errors[] = 'Marks for question ' . ((int)$position[(int)$row['question_id']] + 1) . ' must be between 0 and ' . ($row['marks'] + 0) . '.'; continue; }
        $updates[] = [(int)$row['answer_id'], round($m, 2), mb_substr(trim((string)($_POST['fb_' . $row['answer_id']] ?? '')), 0, 500)];
    }
    if ($errors) { foreach ($errors as $er) flash('error', $er); }
    else {
        $pdo->beginTransaction();
        foreach ($updates as [$ansId, $m, $fb]) {
            $pdo->prepare('INSERT INTO manual_marks (answer_id, examiner_user_id, marks_awarded, feedback) VALUES (?,?,?,?)
                           ON DUPLICATE KEY UPDATE examiner_user_id=VALUES(examiner_user_id), marks_awarded=VALUES(marks_awarded), feedback=VALUES(feedback), marked_at=NOW()')
                ->execute([$ansId, $uid, $m, $fb ?: null]);
            $pdo->prepare('UPDATE student_answers SET marks_awarded=?, is_correct=IF(?>0,1,0) WHERE answer_id=? AND attempt_id=?')->execute([$m, $m, $ansId, $aid]);
        }
        recompute_result($aid); $pdo->commit();
        log_activity($uid, 'manual_marking', "attempt $aid");
        flash('success', 'Marks saved and the result recalculated.');
    }
    redirect("$role/submission_view.php?id=$aid");
}
$r = $pdo->prepare($rowsSql); $r->execute([$aid, $att['exam_id']]); $rows = $r->fetchAll();
$orderIds = attempt_question_ids($aid, (int)$att['exam_id']); $position = array_flip($orderIds);
usort($rows, fn($a, $b) => $position[(int)$a['question_id']] <=> $position[(int)$b['question_id']]);
$rs = $pdo->prepare('SELECT * FROM results WHERE attempt_id=?'); $rs->execute([$aid]); $res = $rs->fetch();
$recordingStmt = $pdo->prepare('SELECT r.*, (SELECT COUNT(*) FROM exam_recording_chunks c WHERE c.recording_id=r.recording_id) chunk_count
    FROM exam_recordings r WHERE r.attempt_id=? ORDER BY r.session_number');
$recordingStmt->execute([$aid]); $recordings = $recordingStmt->fetchAll();
$eventsStmt = $pdo->prepare('SELECT event_type, details, created_at FROM exam_security_events WHERE attempt_id=? ORDER BY created_at');
$eventsStmt->execute([$aid]); $securityEvents = $eventsStmt->fetchAll();
$pageTitle = 'Review Submission'; include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3"><div><h4 class="mb-0"><?= e($att['full_name']) ?> <small class="text-muted"><?= e($att['registration_number']) ?></small></h4>
  <div class="text-muted"><?= e($att['title']) ?> &middot; submitted <?= e(date('d M Y H:i', strtotime($att['submitted_at']))) ?><?= $att['status'] === 'auto_submitted' ? ' (auto-submitted)' : '' ?></div></div>
  <a class="btn btn-outline-secondary" href="submissions.php">Back</a></div><?= render_flash() ?>
<?php if ($res): ?><div class="alert alert-<?= ['pass' => 'success', 'fail' => 'danger', 'pending_marking' => 'warning'][$res['status']] ?>">
  Score: <strong><?= e($res['marks_obtained'] + 0) ?> / <?= e($res['total_marks'] + 0) ?></strong> (<?= e($res['percentage'] + 0) ?>%)
  <?= $res['status'] === 'pending_marking' ? ' - short answers still need marking' : ' - Grade <strong>' . e($res['grade']) . '</strong>, ' . e(strtoupper($res['status'])) ?></div><?php endif; ?>
<?php if ($recordings): ?><div class="card mb-3"><div class="card-header">Exam recordings</div><div class="card-body">
  <div class="small text-muted mb-2">Consent recorded: <?= e($att['recording_consent_at'] ?? 'Not recorded') ?>. A separate clip is stored for each time the exam was opened or recording restarted.</div>
  <label class="form-label" for="recordingSession">Recording session</label>
  <select class="form-select mb-2" id="recordingSession"><?php foreach ($recordings as $rec): ?>
    <option value="<?= (int)$rec['recording_id'] ?>" data-chunks="<?= (int)$rec['chunk_count'] ?>" <?= (int)$rec['chunk_count'] ? '' : 'disabled' ?>>
      Session <?= (int)$rec['session_number'] ?> · <?= e($rec['status']) ?> · <?= (int)$rec['chunk_count'] ?> chunk(s) · <?= e($rec['started_at']) ?>
    </option><?php endforeach; ?></select>
  <button type="button" class="btn btn-outline-primary btn-sm mb-2" id="loadRecording" <?= array_sum(array_column($recordings, 'chunk_count')) ? '' : 'disabled' ?>>Load selected recording</button>
  <div id="recordingMessage" class="small mb-2" aria-live="polite"></div><video id="recordingPlayer" controls playsinline class="w-100" hidden></video>
</div></div><?php else: ?><div class="alert alert-secondary">No recording was stored for this attempt.</div><?php endif; ?>
<?php if ($securityEvents): ?><div class="card mb-3"><div class="card-header">Browser-reported security events (<?= count($securityEvents) ?>)</div><div class="table-responsive"><table class="table table-sm mb-0">
  <thead><tr><th>Time</th><th>Event</th><th>Details</th></tr></thead><tbody><?php foreach ($securityEvents as $event): ?>
    <tr><td><?= e($event['created_at']) ?></td><td><?= e(str_replace('_', ' ', $event['event_type'])) ?></td><td><?= e($event['details'] ?? '') ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="attempt_id" value="<?= $aid ?>">
<?php foreach ($rows as $i => $q): ?>
  <div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between"><strong>Q<?= $i + 1 ?>.</strong><span class="text-muted small"><?= e($q['marks'] + 0) ?> mark(s) &middot; <?= e(str_replace('_', ' ', $q['question_type'])) ?></span></div>
    <p class="mt-1" style="white-space:pre-wrap"><?= e($q['question_text']) ?></p>
    <?php if ($q['question_type'] === 'short_answer'): ?>
      <div class="border rounded p-2 bg-light mb-2" style="white-space:pre-wrap"><?= $q['answer_text'] !== null ? e($q['answer_text']) : '<em class="text-muted">No answer given</em>' ?></div>
      <?php if ($q['correct_answer']): ?><div class="small text-muted mb-2"><i class="bi bi-lightbulb"></i> Marking guide: <?= e($q['correct_answer']) ?></div><?php endif; ?>
      <?php if ($q['answer_id'] && trim((string)$q['answer_text']) !== ''): ?>
        <div class="row g-2 align-items-center"><div class="col-auto"><input type="number" step="0.5" min="0" max="<?= e($q['marks'] + 0) ?>" name="mark_<?= (int)$q['answer_id'] ?>" class="form-control form-control-sm" style="width:90px" value="<?= $q['marks_awarded'] !== null ? e($q['marks_awarded'] + 0) : '' ?>" placeholder="/ <?= e($q['marks'] + 0) ?>"></div>
          <div class="col"><input name="fb_<?= (int)$q['answer_id'] ?>" class="form-control form-control-sm" placeholder="Feedback (optional)" value="<?= e($q['feedback'] ?? '') ?>"></div></div>
      <?php else: ?><span class="badge bg-secondary">0 marks</span><?php endif; ?>
    <?php else:
      $given = $q['question_type'] === 'mcq' ? ($q['chosen_text'] ?? null) : $q['answer_text']; ?>
      <div class="small">Student answered: <strong><?= $given !== null ? e($given) : '<em>no answer</em>' ?></strong>
        &nbsp; <?= $q['is_correct'] ? '<span class="badge bg-success">Correct</span>' : '<span class="badge bg-danger">Incorrect</span>' ?>
        <span class="text-muted">(<?= e(($q['marks_awarded'] ?? 0) + 0) ?> / <?= e($q['marks'] + 0) ?>)</span></div>
      <div class="small text-muted">Correct answer: <?= e($q['question_type'] === 'mcq' ? $q['correct_text'] : $q['correct_answer']) ?></div>
    <?php endif; ?>
  </div></div>
<?php endforeach; ?>
<button class="btn btn-navy">Save marks</button></form>
<?php if ($recordings): ?><script>
const recordingUrl = <?= json_encode(url('student/recording_review.php?attempt=' . $aid)) ?>;
document.getElementById('loadRecording').addEventListener('click', async function () {
  const button = this, message = document.getElementById('recordingMessage'), player = document.getElementById('recordingPlayer');
  const sessionId = document.getElementById('recordingSession').value;
  button.disabled = true; message.textContent = 'Loading recording segments...';
  try {
    const metaResponse = await fetch(recordingUrl, {credentials:'same-origin'}), meta = await metaResponse.json();
    if (!metaResponse.ok || !meta.ok) throw new Error(meta.error || 'Unable to load recording');
    const recording = meta.recordings.find(item => Number(item.recording_id) === Number(sessionId));
    if (!recording) throw new Error('Recording session not found');
    const segments = [];
    for (let i = 0; i < Number(recording.chunk_count); i++) {
      const response = await fetch(recordingUrl + '&recording_id=' + sessionId + '&chunk=' + i, {credentials:'same-origin'});
      if (!response.ok) throw new Error('Unable to load segment ' + (i + 1));
      segments.push(await response.blob());
    }
    player.src = URL.createObjectURL(new Blob(segments, {type:recording.mime_type}));
    player.hidden = false; message.textContent = 'Recording loaded. Playback is available only to authorized staff.';
  } catch (error) {
    message.textContent = error.message;
  } finally { button.disabled = false; }
});
</script><?php endif; ?>
<?php include __DIR__ . '/../footer.php'; ?>

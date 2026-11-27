<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
$stu = current_student(); $examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$exam = assigned_exam($stu, $examId);
if (!$exam) { flash('error', 'That examination is not available to you.'); redirect('student/available_exams.php'); }
$open = open_attempt((int)$stu['student_id'], $examId);
$recordingMode = $open['recording_mode'] ?? $exam['recording_mode'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    [$attemptId, $err] = start_attempt($stu, $exam, isset($_POST['recording_consent']));
    if ($attemptId) redirect('student/take_exam.php?attempt=' . $attemptId);
    flash('error', $err); redirect('student/available_exams.php');
}
$pageTitle = 'Exam Instructions'; include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8"><div class="card"><div class="card-header"><?= e($exam['title']) ?></div><div class="card-body">
  <?= render_flash() ?>
  <div class="row text-center mb-3">
    <div class="col"><div class="text-muted small">Subject</div><strong><?= e($exam['subject_code']) ?></strong></div>
    <div class="col"><div class="text-muted small">Semester</div><strong><?= (int)$exam['semester'] ?></strong></div>
    <div class="col"><div class="text-muted small">Academic year</div><strong><?= e($exam['academic_year'] ?: 'Not specified') ?></strong></div>
    <div class="col"><div class="text-muted small">Duration</div><strong><?= (int)$exam['duration_minutes'] ?> min</strong></div>
    <div class="col"><div class="text-muted small">Total marks</div><strong><?= e($exam['total_marks'] + 0) ?></strong></div>
    <div class="col"><div class="text-muted small">Pass mark</div><strong><?= e($exam['pass_mark_percent'] + 0) ?>%</strong></div>
  </div>
  <h6>Instructions</h6>
  <div class="border rounded p-3 bg-light mb-3" style="white-space:pre-wrap"><?= e($exam['instructions'] ?: 'Answer all questions.') ?></div>
  <ul class="small text-muted">
    <li>The timer starts the moment you press the button below and cannot be paused.</li>
    <li>Your answers are saved automatically. The exam is submitted automatically when time runs out.</li>
    <li>The server keeps the official time; answers sent after the deadline are not accepted.</li>
    <?php if ($recordingMode !== 'off'): ?><li>This exam records <?= $recordingMode === 'camera_screen' ? 'your camera and the screen/window you share' : 'video from your camera' ?> for staff review. You must allow camera access<?= $recordingMode === 'camera_screen' ? ' and screen sharing' : '' ?> on the exam page.</li><?php endif; ?>
  </ul>
  <?php if ($exam['phase'] === 'open'): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="exam_id" value="<?= (int)$examId ?>">
      <?php if ($recordingMode !== 'off'): ?><div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="recording_consent" id="recordingConsent" required>
        <label class="form-check-label" for="recordingConsent">I understand and consent to recording for this exam and staff review.</label></div><?php endif; ?>
      <button class="btn btn-navy btn-lg" type="submit"><?= $open ? 'Resume exam' : 'Start exam' ?></button>
      <a class="btn btn-outline-secondary btn-lg" href="available_exams.php">Back</a></form>
  <?php else: ?><div class="alert alert-warning mb-0">This exam is <?= e($exam['phase']) ?>.</div><?php endif; ?>
</div></div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

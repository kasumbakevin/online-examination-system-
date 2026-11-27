<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
$stu = current_student(); sweep_expired_attempts((int)$stu['student_id']);
$st = db()->prepare('SELECT a.attempt_id, a.attempt_number, a.started_at, a.submitted_at, a.status attempt_status, e.title, e.semester, e.academic_year, s.subject_code,
    e.total_marks exam_total, r.marks_obtained, r.total_marks, r.percentage, r.grade, r.status result_status, r.is_released
  FROM exam_attempts a JOIN examinations e ON e.exam_id=a.exam_id JOIN subjects s ON s.subject_id=e.subject_id
  LEFT JOIN results r ON r.attempt_id=a.attempt_id WHERE a.student_id=? ORDER BY a.started_at DESC');
$st->execute([$stu['student_id']]); $rows = $st->fetchAll();
$completed = array_filter($rows, fn($r) => $r['is_released'] && $r['result_status'] !== 'pending_marking');
$avg = $completed ? round(array_sum(array_column($completed, 'percentage')) / count($completed), 1) : null;
$submittedAttemptId = (int)($_GET['attempt'] ?? 0);
$submittedResult = null;
foreach ($rows as $row) {
    if ((int)$row['attempt_id'] === $submittedAttemptId) { $submittedResult = $row; break; }
}
$pageTitle = 'My Results'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">My Examination History &amp; Results</h4><?= render_flash() ?>
<?php if ($completed): ?><div class="d-flex justify-content-end mb-3 flex-wrap gap-2">
  <a class="btn btn-navy" href="download_result_statement.php"><i class="bi bi-file-earmark-person me-1"></i>Download result statement</a>
  <a class="btn btn-outline-success" href="download_results.php"><i class="bi bi-filetype-csv me-1"></i>Download CSV</a>
</div><?php endif; ?>
<?php if ($submittedResult): ?>
  <?php if ($submittedResult['is_released'] && $submittedResult['result_status'] !== 'pending_marking'): ?>
    <div class="alert alert-success">
      <strong>Your results are ready.</strong> <?= e($submittedResult['title']) ?>:
      <?= e($submittedResult['marks_obtained'] + 0) ?> / <?= e($submittedResult['total_marks'] + 0) ?> marks
      (<?= e($submittedResult['percentage'] + 0) ?>%), grade <?= e($submittedResult['grade']) ?>,
      <?= e(strtoupper($submittedResult['result_status'])) ?>.
    </div>
  <?php elseif ($submittedResult['result_status'] === 'pending_marking'): ?>
    <div class="alert alert-info"><strong>Exam submitted.</strong> Written answers are awaiting examiner marking.</div>
  <?php else: ?>
    <div class="alert alert-info"><strong>Exam submitted.</strong> Your result is not available yet.</div>
  <?php endif; ?>
<?php endif; ?>
<?php if ($avg !== null): ?><div class="row g-3 mb-3">
  <div class="col-sm-4"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Released results</div><div class="stat-value"><?= count($completed) ?></div></div></div></div>
  <div class="col-sm-4"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Average score</div><div class="stat-value"><?= $avg ?>%</div></div></div></div>
  <div class="col-sm-4"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Passed</div><div class="stat-value"><?= count(array_filter($completed, fn($r) => $r['result_status'] === 'pass')) ?></div></div></div></div>
</div><?php endif; ?>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle small">
  <thead><tr><th>Exam</th><th>Subject</th><th>Semester</th><th>Academic year</th><th>Attempt</th><th>Submitted</th><th>Marks</th><th>%</th><th>Grade</th><th>Outcome</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $rel = $r['is_released'] && $r['result_status'] !== null; ?><tr>
    <td><?= e($r['title']) ?></td><td><?= e($r['subject_code']) ?></td><td><?= (int)$r['semester'] ?></td><td><?= e($r['academic_year'] ?: 'Not specified') ?></td><td><?= (int)$r['attempt_number'] ?></td>
    <td><?= $r['submitted_at'] ? e(date('d M Y H:i', strtotime($r['submitted_at']))) : '<span class="badge bg-warning text-dark">In progress</span>' ?>
        <?= $r['attempt_status'] === 'auto_submitted' ? '<div class="text-muted">auto-submitted</div>' : '' ?></td>
    <?php if ($r['attempt_status'] === 'in_progress'): ?><td colspan="4"><a class="btn btn-sm btn-navy" href="take_exam.php?attempt=<?= (int)$r['attempt_id'] ?>">Resume</a></td>
    <?php elseif (!$rel): ?><td colspan="4" class="text-muted">Result not released yet</td>
    <?php elseif ($r['result_status'] === 'pending_marking'): ?><td colspan="4" class="text-muted">Awaiting examiner marking</td>
    <?php else: ?><td><?= e($r['marks_obtained'] + 0) ?> / <?= e($r['total_marks'] + 0) ?></td><td><?= e($r['percentage'] + 0) ?>%</td><td><strong><?= e($r['grade']) ?></strong></td>
      <td><span class="badge bg-<?= $r['result_status'] === 'pass' ? 'success' : 'danger' ?> text-uppercase"><?= e($r['result_status']) ?></span></td>
    <?php endif; ?></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="10" class="text-center text-muted">You have not taken any exams yet.</td></tr>'; ?></tbody></table></div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

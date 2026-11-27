<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
$stu = current_student(); $sid = (int)$stu['student_id'];
sweep_expired_attempts($sid);
$st = db()->prepare('SELECT e.*, s.subject_code,
    (SELECT COUNT(*) FROM examination_questions WHERE exam_id=e.exam_id) qcount,
    (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.exam_id AND student_id=?) used,
    (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.exam_id AND student_id=? AND status="in_progress") running,
    CASE WHEN NOW() < e.start_time THEN "scheduled" WHEN NOW() > e.end_time THEN "closed" ELSE "open" END phase
  FROM examinations e JOIN subjects s ON s.subject_id=e.subject_id
  WHERE e.is_published=1 AND EXISTS (
    SELECT 1 FROM examination_assignments a
    WHERE a.exam_id=e.exam_id
      AND (
        a.student_id=?
        OR (
          a.course_id=?
          AND (a.year_of_study IS NULL OR a.year_of_study=?)
          AND (
            e.academic_year=""
            OR ((? IS NULL OR e.semester=?) AND (?="" OR e.academic_year=?))
          )
        )
      )
  )
  ORDER BY FIELD(phase,"open","scheduled","closed"), e.start_time');
$st->execute([$sid, $sid, $sid, $stu['course_id'], $stu['year_of_study'],
    $stu['semester'], $stu['semester'], $stu['academic_year'], $stu['academic_year']]);
$rows = $st->fetchAll();
$pageTitle = 'Available Exams'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Available Examinations</h4><?= render_flash() ?>
<div class="row g-3">
<?php foreach ($rows as $r):
  $exhausted = (int)$r['used'] >= (int)$r['max_attempts'] && !$r['running'];
  $canStart = $r['phase'] === 'open' && ($r['running'] || !$exhausted);
  $badge = ['open' => 'success', 'scheduled' => 'info', 'closed' => 'secondary'][$r['phase']]; ?>
  <div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-body d-flex flex-column">
    <div class="d-flex justify-content-between"><span class="badge bg-light text-dark"><?= e($r['subject_code']) ?></span><span class="badge bg-<?= $badge ?> text-capitalize"><?= e($r['phase']) ?></span></div>
    <h5 class="mt-2"><?= e($r['title']) ?></h5>
    <ul class="list-unstyled small text-muted mb-3">
      <li><i class="bi bi-clock me-1"></i><?= (int)$r['duration_minutes'] ?> minutes &middot; <?= e($r['total_marks'] + 0) ?> marks &middot; <?= (int)$r['qcount'] ?> questions</li>
      <li>Semester <?= (int)$r['semester'] ?> · <?= e($r['academic_year'] ?: 'Academic year not specified') ?></li>
      <li><i class="bi bi-calendar-event me-1"></i>Opens <?= e(date('d M Y H:i', strtotime($r['start_time']))) ?></li>
      <li><i class="bi bi-calendar-x me-1"></i>Closes <?= e(date('d M Y H:i', strtotime($r['end_time']))) ?></li>
      <li><i class="bi bi-arrow-repeat me-1"></i>Attempts used: <?= (int)$r['used'] ?> / <?= (int)$r['max_attempts'] ?></li></ul>
    <div class="mt-auto"><?php if ($canStart): ?><a class="btn btn-navy w-100" href="instructions.php?exam_id=<?= (int)$r['exam_id'] ?>"><?= $r['running'] ? 'Resume exam' : 'View instructions' ?></a>
      <?php else: ?><button class="btn btn-outline-secondary w-100" disabled><?= $exhausted ? 'Attempts used' : ($r['phase'] === 'scheduled' ? 'Not open yet' : 'Closed') ?></button><?php endif; ?></div>
  </div></div></div>
<?php endforeach; if (!$rows) echo '<div class="col-12"><div class="alert alert-info">No examinations have been assigned to you yet.</div></div>'; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

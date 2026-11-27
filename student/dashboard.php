<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/dashboard_cards.php';
$pdo = db();
$st = $pdo->prepare('SELECT student_id, registration_number, course_id, year_of_study, semester, academic_year,
                            profile_photo_path, pending_photo_path
                     FROM students WHERE user_id = ?');
$st->execute([$_SESSION['user_id']]); $stu = $st->fetch();
$sid = (int)$stu['student_id'];

$avail = scalar('SELECT COUNT(DISTINCT e.exam_id) FROM examinations e JOIN examination_assignments a ON a.exam_id=e.exam_id
   WHERE e.is_published=1 AND NOW() BETWEEN e.start_time AND e.end_time
   AND (a.student_id = ? OR (a.course_id = ? AND (a.year_of_study IS NULL OR a.year_of_study = ?)
     AND (e.academic_year = "" OR ((? IS NULL OR e.semester = ?) AND (? = "" OR e.academic_year = ?)))))',
   [$sid, $stu['course_id'], $stu['year_of_study'], $stu['semester'], $stu['semester'], $stu['academic_year'], $stu['academic_year']]);

$examNotice = $pdo->prepare('SELECT e.exam_id, e.title, e.start_time, e.end_time, s.subject_code,
        CASE WHEN NOW() BETWEEN e.start_time AND e.end_time THEN "open" ELSE "upcoming" END AS notice_status
    FROM examinations e JOIN subjects s ON s.subject_id=e.subject_id
    WHERE e.is_published=1 AND e.end_time >= NOW()
      AND EXISTS (
        SELECT 1 FROM examination_assignments a
        WHERE a.exam_id=e.exam_id
          AND (
            a.student_id=?
            OR (
              a.course_id=?
              AND (a.year_of_study IS NULL OR a.year_of_study=?)
              AND (e.academic_year="" OR ((? IS NULL OR e.semester=?) AND (?="" OR e.academic_year=?)))
            )
          )
      )
    ORDER BY e.start_time ASC LIMIT 5');
$examNotice->execute([$sid, $stu['course_id'], $stu['year_of_study'], $stu['semester'],
    $stu['semester'], $stu['academic_year'], $stu['academic_year']]);
$examNotices = $examNotice->fetchAll();

$resultNotice = $pdo->prepare('SELECT e.title, s.subject_code, r.percentage, r.grade, r.status, a.submitted_at
    FROM results r JOIN examinations e ON e.exam_id=r.exam_id
    JOIN subjects s ON s.subject_id=e.subject_id
    JOIN exam_attempts a ON a.attempt_id=r.attempt_id
    WHERE r.student_id=? AND r.is_released=1 AND r.status<>"pending_marking"
    ORDER BY a.submitted_at DESC LIMIT 5');
$resultNotice->execute([$sid]); $resultNotices = $resultNotice->fetchAll();

$pageTitle = 'Student Dashboard'; include __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-brand"><img src="<?= e(url('assets/images/mru-logo.png')) ?>" alt="Muteesa I Royal University"></div>
<?= render_flash() ?>
<section class="student-welcome card mb-4">
  <div class="card-body d-flex align-items-center gap-3">
    <?php if (!empty($stu['profile_photo_path'])): ?>
      <img class="student-avatar" src="<?= url('student/photo.php?student_id=' . $sid . '&v=' . rawurlencode($stu['profile_photo_path'])) ?>" alt="Approved profile photo">
    <?php else: ?>
      <div class="student-avatar student-avatar-placeholder"><i class="bi bi-person"></i></div>
    <?php endif; ?>
    <div>
      <h4 class="mb-1">Welcome, <?= e($_SESSION['full_name']) ?></h4>
      <div class="text-muted small">Reg. No: <?= e($stu['registration_number']) ?> &middot;
        Year <?= (int)$stu['year_of_study'] ?> &middot;
        Semester <?= $stu['semester'] ? (int)$stu['semester'] : 'Not specified' ?> &middot;
        <?= e($stu['academic_year'] ?: 'Academic year not specified') ?>
      </div>
      <?php if (!empty($stu['pending_photo_path'])): ?><span class="badge text-bg-warning mt-2">Passport photo awaiting approval</span><?php endif; ?>
    </div>
    <a class="btn btn-outline-primary ms-auto" href="profile.php"><i class="bi bi-person-gear me-1"></i>My profile</a>
  </div>
</section>
<?php
stat_cards([
  'Available exams' => [$avail, 'journal-check'],
  'Attempts taken'  => [scalar('SELECT COUNT(*) FROM exam_attempts WHERE student_id = ?', [$sid]), 'clock-history'],
  'Results released'=> [scalar('SELECT COUNT(*) FROM results WHERE student_id = ? AND is_released = 1 AND status <> "pending_marking"', [$sid]), 'award'],
]);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Your notifications</h5>
  <a class="btn btn-navy btn-sm" href="available_exams.php">View all exams</a>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <section class="card notification-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-bell me-2"></i>Exam schedule</span><span class="badge text-bg-primary"><?= count($examNotices) ?></span></div>
      <div class="list-group list-group-flush">
        <?php foreach ($examNotices as $notice): ?>
          <a class="list-group-item list-group-item-action notification-item" href="instructions.php?exam_id=<?= (int)$notice['exam_id'] ?>">
            <div class="d-flex justify-content-between gap-2">
              <strong><?= e($notice['title']) ?></strong>
              <span class="badge text-bg-<?= $notice['notice_status'] === 'open' ? 'success' : 'warning' ?> align-self-start"><?= $notice['notice_status'] === 'open' ? 'Open now' : 'Upcoming' ?></span>
            </div>
            <div class="small text-muted"><?= e($notice['subject_code']) ?> &middot; <?= e(date('d M Y, H:i', strtotime($notice['start_time']))) ?></div>
          </a>
        <?php endforeach; ?>
        <?php if (!$examNotices): ?><div class="list-group-item text-muted small py-4 text-center">No current or upcoming exams are assigned to you.</div><?php endif; ?>
      </div>
    </section>
  </div>
  <div class="col-lg-6">
    <section class="card notification-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-award me-2"></i>Recent result updates</span><a class="small" href="results.php">All results</a></div>
      <div class="list-group list-group-flush">
        <?php foreach ($resultNotices as $notice): ?>
          <a class="list-group-item list-group-item-action notification-item" href="results.php">
            <div class="d-flex justify-content-between gap-2">
              <strong><?= e($notice['title']) ?></strong>
              <span class="badge text-bg-success align-self-start"><?= e(number_format((float)$notice['percentage'], 1)) ?>%</span>
            </div>
            <div class="small text-muted"><?= e($notice['subject_code']) ?> &middot; Grade <?= e($notice['grade'] ?: '-') ?> &middot; <?= e(date('d M Y', strtotime($notice['submitted_at']))) ?></div>
          </a>
        <?php endforeach; ?>
        <?php if (!$resultNotices): ?><div class="list-group-item text-muted small py-4 text-center">No released results yet.</div><?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

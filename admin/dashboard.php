<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('admin');
require_once __DIR__ . '/../includes/dashboard_cards.php';
require_once __DIR__ . '/../includes/report_data.php';
$pendingPhotos = (int)scalar('SELECT COUNT(*) FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.role="student" AND s.pending_photo_path IS NOT NULL AND s.pending_photo_path <> ""');
$pageTitle = 'Admin Dashboard'; include __DIR__ . '/../includes/header.php';
echo '<div class="dashboard-brand"><img src="' . e(url('assets/images/mru-logo.png')) . '" alt="Muteesa I Royal University"></div>';
echo '<h4 class="mb-3">Administrator Dashboard</h4>' . render_flash();
stat_cards([
  'Students'    => [scalar('SELECT COUNT(*) FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.role="student"'), 'people'],
  'Examiners'   => [scalar('SELECT COUNT(*) FROM examiners x JOIN users u ON u.user_id=x.user_id WHERE u.role="examiner"'), 'person-badge'],
  'Examinations'=> [scalar('SELECT COUNT(*) FROM examinations'), 'journal-text'],
  'Questions'   => [scalar('SELECT COUNT(*) FROM questions'), 'question-circle'],
  'Randomized versions' => [scalar('SELECT COUNT(*) FROM exam_versions'), 'shuffle'],
  'Completed attempts' => [scalar('SELECT COUNT(*) FROM exam_attempts WHERE status <> "in_progress"'), 'check2-circle'],
  'Upcoming exams' => [scalar('SELECT COUNT(*) FROM examinations WHERE start_time > NOW()'), 'calendar-event'],
  'Avg. score (%)' => [round((float)scalar('SELECT AVG(percentage) FROM results'), 1), 'bar-chart'],
  'Pass rate (%)' => [round((float)scalar('SELECT 100*SUM(status="pass")/NULLIF(COUNT(*),0) FROM results WHERE status<>"pending_marking"'), 1), 'trophy'],
]);
if ($pendingPhotos > 0) echo '<div class="alert alert-warning d-flex justify-content-between align-items-center gap-3"><span><i class="bi bi-person-bounding-box me-2"></i>' . (int)$pendingPhotos . ' passport photo' . ($pendingPhotos === 1 ? ' is' : 's are') . ' awaiting review.</span><a class="btn btn-sm btn-outline-dark text-nowrap" href="students.php">Review photos</a></div>';
echo '<div class="card"><div class="card-header">Quick actions</div><div class="card-body d-flex flex-wrap gap-2">'
   . '<a class="btn btn-navy" href="users.php"><i class="bi bi-people-fill"></i> Manage users</a>'
   . '<a class="btn btn-navy" href="students.php"><i class="bi bi-people"></i> Manage students</a>'
   . '<a class="btn btn-navy" href="examiners.php"><i class="bi bi-person-badge"></i> Manage examiners</a>'
   . '<a class="btn btn-navy" href="questions.php"><i class="bi bi-question-circle"></i> Question bank</a>'
   . '<a class="btn btn-navy" href="examinations.php"><i class="bi bi-journal-text"></i> Examinations</a>'
   . '<a class="btn btn-navy" href="exam_papers.php"><i class="bi bi-shuffle"></i> Exam versions &amp; keys</a></div></div>';
render_charts(report_data(report_scope('admin', (int)$_SESSION['user_id'])), false);
include __DIR__ . '/../includes/footer.php';

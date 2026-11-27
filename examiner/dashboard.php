<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('examiner');
require_once __DIR__ . '/../includes/dashboard_cards.php';
require_once __DIR__ . '/../includes/report_data.php';
$uid = (int)$_SESSION['user_id'];
$pageTitle = 'Examiner Dashboard'; include __DIR__ . '/../includes/header.php';
echo '<div class="dashboard-brand"><img src="' . e(url('assets/images/mru-logo.png')) . '" alt="Muteesa I Royal University"></div>';
echo '<h4 class="mb-3">Welcome, ' . e($_SESSION['full_name']) . '</h4>' . render_flash();
stat_cards([
  'My subjects'   => [scalar('SELECT COUNT(*) FROM subjects WHERE created_by = ?', [$uid]), 'book'],
  'My questions'  => [scalar('SELECT COUNT(*) FROM questions WHERE created_by = ?', [$uid]), 'question-circle'],
  'My examinations' => [scalar('SELECT COUNT(*) FROM examinations WHERE created_by = ?', [$uid]), 'journal-text'],
  'Randomized versions' => [scalar('SELECT COUNT(*) FROM exam_versions ev JOIN examinations e ON e.exam_id=ev.exam_id WHERE e.created_by = ?', [$uid]), 'shuffle'],
  'Submissions'   => [scalar('SELECT COUNT(*) FROM exam_attempts a JOIN examinations e ON e.exam_id=a.exam_id WHERE e.created_by = ? AND a.status<>"in_progress"', [$uid]), 'inbox'],
]);
echo '<div class="card mb-4"><div class="card-header">Exam versions</div><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">'
   . '<span class="small text-muted mb-0">Each examination has five randomized versions of the same questions, with separate candidate papers and confidential answer keys.</span>'
   . '<a class="btn btn-navy" href="exam_papers.php"><i class="bi bi-shuffle"></i> Generate papers &amp; keys</a></div></div>';
render_charts(report_data(report_scope('examiner', (int)$_SESSION['user_id'])), false);
include __DIR__ . '/../includes/footer.php';

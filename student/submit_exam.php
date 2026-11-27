<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
$stu = current_student();
$aid = (int)($_POST['attempt_id'] ?? $_GET['expired'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_verify();
$st = db()->prepare('SELECT status FROM exam_attempts WHERE attempt_id=? AND student_id=?');   // ownership check
$st->execute([$aid, $stu['student_id']]); $att = $st->fetch();
if (!$att) { http_response_code(403); exit('403 Forbidden'); }
// GET is only allowed as the "time expired" redirect and only finalises when the deadline really passed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $late = db()->prepare('SELECT NOW() > deadline_at FROM exam_attempts WHERE attempt_id=?'); $late->execute([$aid]);
    if (!$late->fetchColumn()) redirect('student/take_exam.php?attempt=' . $aid);
}
$done = finalize_attempt($aid);
if ($done) { log_activity((int)$_SESSION['user_id'], 'exam_submitted', "attempt $aid"); flash('success', 'Your exam has been submitted.'); }
else flash('info', 'This exam was already submitted.');
redirect('student/results.php?attempt=' . $aid);

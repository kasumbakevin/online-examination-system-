<?php
$menus = [
  'admin' => [
    ['dashboard.php','speedometer2','Dashboard'], ['users.php','people-fill','Users'], ['students.php','people','Students'],
    ['examiners.php','person-badge','Examiners'], ['courses.php','diagram-3','Courses'],
    ['subjects.php','book','Subjects'], ['questions.php','question-circle','Questions'],
    ['examinations.php','journal-text','Examinations'], ['exam_papers.php','shuffle','Exam Versions & Keys'], ['submissions.php','inbox','Submissions'],
    ['results.php','award','Results'], ['reports.php','graph-up','Reports'],
    ['settings.php','gear','Settings'], ['logs.php','clock-history','Activity Logs'],
  ],
  'examiner' => [
    ['dashboard.php','speedometer2','Dashboard'], ['subjects.php','book','Subjects'],
    ['questions.php','question-circle','My Questions'], ['question_add.php','plus-circle','Add Question'],
    ['examinations.php','journal-text','My Examinations'], ['create_exam.php','calendar-plus','Create Exam'], ['exam_papers.php','shuffle','Exam Versions & Keys'], ['submissions.php','inbox','Submissions'],
    ['results.php','award','Results'], ['reports.php','graph-up','Reports'],
  ],
  'student' => [
    ['dashboard.php','speedometer2','Dashboard'], ['available_exams.php','journal-check','Available Exams'],
    ['results.php','award','My Results'], ['profile.php','person-circle','My Profile'],
  ],
];
$role = $_SESSION['role'];
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="app-sidebar" id="appSidebar">
  <ul class="nav flex-column">
    <?php foreach ($menus[$role] as [$file, $icon, $label]): ?>
      <li class="nav-item"><a class="nav-link <?= $current === $file ? 'active' : '' ?>" href="<?= url("$role/$file") ?>"><i class="bi bi-<?= $icon ?> me-2"></i><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
</aside>

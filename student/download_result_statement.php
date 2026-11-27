<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';

$stu = current_student();
$pdo = db();
$profileQuery = $pdo->prepare('SELECT s.registration_number, s.gender, s.year_of_study, s.semester, s.academic_year,
        s.profile_photo_path, u.full_name, u.email, c.course_code, c.course_name
    FROM students s JOIN users u ON u.user_id=s.user_id JOIN courses c ON c.course_id=s.course_id
    WHERE s.student_id=?');
$profileQuery->execute([$stu['student_id']]);
$profile = $profileQuery->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Student profile not found.');
}

$resultQuery = $pdo->prepare('SELECT e.title, s.subject_code, e.semester, e.academic_year,
        r.total_marks, r.marks_obtained, r.percentage, r.grade, r.status, a.submitted_at
    FROM results r JOIN examinations e ON e.exam_id=r.exam_id
    JOIN subjects s ON s.subject_id=e.subject_id
    JOIN exam_attempts a ON a.attempt_id=r.attempt_id
    WHERE r.student_id=? AND r.is_released=1 AND r.status<>"pending_marking"
    ORDER BY a.submitted_at DESC');
$resultQuery->execute([$stu['student_id']]);
$results = $resultQuery->fetchAll();

$logoPath = __DIR__ . '/../assets/images/mru-logo.png';
$logoContents = is_readable($logoPath) ? file_get_contents($logoPath) : false;
if ($logoContents === false) {
    error_log('Unable to read MRU logo for student result statement.');
    http_response_code(500);
    exit('The university logo is unavailable. Please try again later.');
}
$logoData = 'data:image/png;base64,' . base64_encode($logoContents);
$portraitData = '';
if (!empty($profile['profile_photo_path'])) {
    $portraitPath = student_photo_file($profile['profile_photo_path']);
    $extension = $portraitPath ? strtolower(pathinfo($portraitPath, PATHINFO_EXTENSION)) : '';
    $portraitMime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$extension] ?? '';
    if ($portraitPath && $portraitMime && is_readable($portraitPath)) {
        $portraitContents = file_get_contents($portraitPath);
        if ($portraitContents !== false) $portraitData = 'data:' . $portraitMime . ';base64,' . base64_encode($portraitContents);
    }
}

log_activity((int)$_SESSION['user_id'], 'student_result_statement_downloaded', count($results) . ' released results');
$filename = 'mru_result_statement_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $profile['registration_number']) . '.html';
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: private, no-store');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Academic Results Statement - Muteesa I Royal University</title>
  <style>
    :root{--navy:#24469b;--brown:#8c4f32;--ink:#1f2937;--muted:#667085;--line:#dce2eb}
    *{box-sizing:border-box}
    body{margin:0;background:#f2f5fa;color:var(--ink);font:15px/1.5 "Segoe UI",Arial,sans-serif}
    .sheet{max-width:980px;margin:32px auto;padding:36px 42px;background:#fff;border:1px solid var(--line);box-shadow:0 10px 32px rgba(20,35,65,.1)}
    .actions{max-width:980px;margin:18px auto 0;display:flex;justify-content:flex-end;gap:10px}
    .actions button{border:0;border-radius:6px;padding:10px 16px;background:var(--navy);color:#fff;font-size:14px;cursor:pointer}
    .masthead{display:flex;align-items:center;justify-content:center;gap:18px;padding-bottom:22px;border-bottom:3px solid var(--brown);text-align:left}
    .logo{width:88px;height:88px;object-fit:contain}
    .university{margin:0;color:var(--navy);font-size:25px;line-height:1.2}
    .subtitle{margin:5px 0 0;color:var(--muted);font-size:14px}
    h2{margin:26px 0 18px;text-align:center;color:var(--navy);font-size:21px;text-transform:uppercase;letter-spacing:.04em}
    .student{display:grid;grid-template-columns:1fr 104px;gap:20px;align-items:center;padding:18px;background:#f7f9fc;border:1px solid var(--line);border-radius:8px}
    .details{display:grid;grid-template-columns:1fr 1fr;gap:11px 22px}
    .field span{display:block;color:var(--muted);font-size:12px}
    .field strong{font-weight:600;overflow-wrap:anywhere}
    .portrait{width:96px;height:112px;object-fit:cover;border:1px solid var(--line);border-radius:5px}
    .portrait-placeholder{display:flex;width:96px;height:112px;align-items:center;justify-content:center;background:#e8edf7;color:var(--navy);font-size:34px;border-radius:5px}
    table{width:100%;margin-top:22px;border-collapse:collapse}
    th,td{padding:10px 9px;border:1px solid var(--line);text-align:left;vertical-align:top}
    th{background:#f0f3f8;color:#344054;font-weight:600}
    td.numeric{text-align:right;white-space:nowrap}
    .empty{text-align:center;color:var(--muted);padding:24px}
    .foot{margin-top:22px;padding-top:12px;border-top:1px solid var(--line);color:var(--muted);font-size:12px}
    @media(max-width:700px){.sheet{margin:0;padding:22px 16px;border:0}.actions{padding:12px}.masthead{gap:10px}.logo{width:64px;height:64px}.university{font-size:19px}.student{grid-template-columns:1fr 76px;padding:12px}.details{grid-template-columns:1fr}.portrait,.portrait-placeholder{width:72px;height:88px}}
    @media print{body{background:#fff}.sheet{max-width:none;margin:0;padding:14mm;border:0;box-shadow:none}.actions{display:none}thead{display:table-header-group}tr{break-inside:avoid}}
  </style>
</head>
<body>
  <div class="actions"><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
  <main class="sheet">
    <header class="masthead">
      <img class="logo" src="<?= $logoData ?>" alt="Muteesa I Royal University logo">
      <div><h1 class="university">Muteesa I Royal University</h1><p class="subtitle">Academic Results Statement</p></div>
    </header>
    <h2>Student Results</h2>
    <section class="student">
      <div class="details">
        <div class="field"><span>Student name</span><strong><?= e($profile['full_name']) ?></strong></div>
        <div class="field"><span>Registration number</span><strong><?= e($profile['registration_number']) ?></strong></div>
        <div class="field"><span>Email</span><strong><?= e($profile['email']) ?></strong></div>
        <div class="field"><span>Gender</span><strong><?= e($profile['gender'] ?: 'Not specified') ?></strong></div>
        <div class="field"><span>Course / programme</span><strong><?= e($profile['course_code'] . ' - ' . $profile['course_name']) ?></strong></div>
        <div class="field"><span>Year of study</span><strong><?= (int)$profile['year_of_study'] ?></strong></div>
        <div class="field"><span>Semester</span><strong><?= $profile['semester'] ? (int)$profile['semester'] : 'Not specified' ?></strong></div>
        <div class="field"><span>Academic year</span><strong><?= e($profile['academic_year'] ?: 'Not specified') ?></strong></div>
      </div>
      <?php if ($portraitData): ?><img class="portrait" src="<?= $portraitData ?>" alt="Approved student passport photo">
      <?php else: ?><div class="portrait-placeholder" aria-hidden="true">&#128100;</div><?php endif; ?>
    </section>
    <table>
      <thead><tr><th>Examination</th><th>Subject</th><th>Semester / Year</th><th>Submitted</th><th>Total</th><th>Marks</th><th>Percent</th><th>Grade</th><th>Outcome</th></tr></thead>
      <tbody>
        <?php foreach ($results as $result): ?>
          <tr>
            <td><?= e($result['title']) ?></td>
            <td><?= e($result['subject_code']) ?></td>
            <td><?= (int)$result['semester'] ?> / <?= e($result['academic_year'] ?: 'Not specified') ?></td>
            <td><?= e(date('d M Y', strtotime($result['submitted_at']))) ?></td>
            <td class="numeric"><?= e($result['total_marks'] + 0) ?></td>
            <td class="numeric"><?= e($result['marks_obtained'] + 0) ?></td>
            <td class="numeric"><?= e(number_format((float)$result['percentage'], 1)) ?>%</td>
            <td><?= e($result['grade'] ?: '-') ?></td>
            <td><?= e(strtoupper($result['status'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$results): ?><tr><td class="empty" colspan="9">No released, marked results are available yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
    <footer class="foot">
      Generated <?= e(date('d M Y H:i')) ?>. This statement includes only results released by the university.
      Open the downloaded file and choose “Print / Save as PDF” for a PDF copy.
    </footer>
  </main>
</body>
</html>

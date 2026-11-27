<?php
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../exam_engine.php';
require_once __DIR__ . '/../exam_documents.php';
$pdo = db(); $uid = (int)$_SESSION['user_id'];
$where = $role === 'admin' ? '1=1' : 'e.created_by=' . $uid;
$exams = $pdo->query("SELECT e.exam_id, e.title, s.subject_code FROM examinations e JOIN subjects s ON s.subject_id=e.subject_id WHERE $where ORDER BY e.start_time DESC")->fetchAll();
$examId = (int)($_GET['exam_id'] ?? 0);
$exam = null;
foreach ($exams as $x) if ((int)$x['exam_id'] === $examId) $exam = $x;
$labels = exam_version_labels();
$view = $_GET['view'] ?? '';
$label = strtoupper((string)($_GET['version'] ?? 'A'));
if (!in_array($label, $labels, true)) $label = 'A';

if ($exam && $view === 'key') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
if ($exam && in_array($view, ['paper', 'key'], true)) {
    $data = exam_document_data($examId, $label);
    $html = $view === 'paper' ? render_question_paper_html($data) : render_answer_key_html($data);
    if (($_GET['download'] ?? '') === '1') {
        $file = preg_replace('/[^A-Za-z0-9_-]+/', '-', $exam['title']) . '-version-' . $label . '-' . ($view === 'paper' ? 'student-paper' : 'confidential-answer-key') . '.html';
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        echo $html; exit;
    }
    echo $html; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $postExamId = (int)post('exam_id');
    foreach ($exams as $x) if ((int)$x['exam_id'] === $postExamId) $exam = $x;
    if (!$exam) { http_response_code(403); exit('403 Forbidden'); }
    ensure_exam_versions($postExamId);
    log_activity($uid, 'exam_versions_regenerated', 'exam ' . $postExamId);
    flash('success', 'Five randomized versions were regenerated from the current question set.');
    redirect('exam_papers.php?exam_id=' . $postExamId);
}

$versions = $exam ? exam_versions_for($examId) : [];
$issues = $exam ? validate_exam_versions($examId) : [];
$byLabel = [];
foreach ($versions as $v) $byLabel[$v['version_label']] = $v;
$st = $pdo->prepare('SELECT v.version_label, COUNT(a.attempt_id) used FROM exam_versions v LEFT JOIN exam_attempts a ON a.version_id=v.version_id WHERE v.exam_id=? GROUP BY v.version_label');
$st->execute([$examId]); $usage = [];
foreach ($st->fetchAll() as $row) $usage[$row['version_label']] = (int)$row['used'];
$pageTitle = 'Randomized Papers and Answer Keys'; include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><div><h4 class="mb-0">Randomized papers and answer keys</h4><div class="text-muted small">Each version contains the same questions, options and marks in a different order. Answer keys are confidential.</div></div>
  <a class="btn btn-outline-secondary" href="<?= e($role) ?>/examinations.php">Back to examinations</a></div><?= render_flash() ?>
<div class="card mb-3"><div class="card-body"><form method="get" class="row g-2 align-items-end">
  <div class="col-md-6"><label class="form-label">Examination</label><select class="form-select" name="exam_id" onchange="this.form.submit()"><option value="0">Select an examination...</option>
    <?php foreach ($exams as $x): ?><option value="<?= (int)$x['exam_id'] ?>" <?= $examId === (int)$x['exam_id'] ? 'selected' : '' ?>><?= e($x['title'] . ' (' . $x['subject_code'] . ')') ?></option><?php endforeach; ?></select></div>
</form></div></div>
<?php if (!$exam): ?><div class="alert alert-info">Select an examination to view its versions.</div><?php else: ?>
<div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0"><?= e($exam['title']) ?></h5>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="exam_id" value="<?= (int)$examId ?>"><button class="btn btn-outline-primary btn-sm">Regenerate five versions</button></form></div>
<div class="alert alert-<?= $issues ? 'danger' : 'success' ?>"><strong>Quality control:</strong> <?= $issues ? e(implode(' | ', $issues)) : 'All checks passed: identical question set, no duplicates, wording/options/marks preserved, total marks unchanged, five distinct sequences, keys match version numbering.' ?></div>
<?php if (count(exam_question_ids($examId)) < 2): ?><div class="alert alert-info">This examination has fewer than two questions, so different sequences are not mathematically possible.</div><?php endif; ?>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Version</th><th>Question sequence (new &larr; original)</th><th>Assignments</th><th>Candidate paper</th><th>Confidential answer key</th></tr></thead><tbody>
<?php $originalNumbers = $exam ? exam_original_numbers($examId) : [];
foreach ($labels as $lbl): $v = $byLabel[$lbl] ?? null; $ids = $v && same_question_set($v['ids'], exam_question_ids($examId)) ? $v['ids'] : []; $pairs = [];
  foreach ($ids as $i => $qid) $pairs[] = ($i + 1) . ' ← ' . (int)($originalNumbers[$qid] ?? 0); ?>
  <tr><td><strong><?= e($lbl) ?></strong></td><td class="small"><?= $pairs ? e(implode(', ', $pairs)) : 'Not generated' ?></td><td><?= (int)($usage[$lbl] ?? 0) ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?= e(url("$role/exam_papers.php?exam_id=$examId&view=paper&version=$lbl")) ?>">Open</a>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url("$role/exam_papers.php?exam_id=$examId&view=paper&version=$lbl&download=1")) ?>">Download</a></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="<?= e(url("$role/exam_papers.php?exam_id=$examId&view=key&version=$lbl")) ?>">Open</a>
      <a class="btn btn-sm btn-outline-danger" href="<?= e(url("$role/exam_papers.php?exam_id=$examId&view=key&version=$lbl&download=1")) ?>">Download</a></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<?php include __DIR__ . '/../footer.php'; ?>

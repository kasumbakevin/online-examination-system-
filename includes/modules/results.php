<?php
/** Results management: search, filter, CSV export, print, release/withhold. Admin: all; examiner: own exams. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../crud_helpers.php'; require_once __DIR__ . '/../report_data.php';
$pdo = db(); $uid = (int)$_SESSION['user_id'];
$scope = report_scope($role, $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'release') {
    csrf_verify(); $id = (int)post('exam_id');
    $s = $pdo->prepare("SELECT e.results_released FROM examinations e WHERE e.exam_id=? AND $scope"); $s->execute([$id]); $cur = $s->fetchColumn();
    if ($cur === false) { http_response_code(403); exit('403 Forbidden'); }
    $new = $cur ? 0 : 1;
    $pdo->prepare('UPDATE examinations SET results_released=? WHERE exam_id=?')->execute([$new, $id]);
    $pdo->prepare('UPDATE results SET is_released=? WHERE exam_id=?')->execute([$new, $id]);
    log_activity($uid, $new ? 'results_released' : 'results_withheld', "exam $id");
    flash('success', $new ? 'Results released to students.' : 'Results withheld from students.');
    redirect("$role/results.php?exam_id=$id");
}

$examId = (int)($_GET['exam_id'] ?? 0); $status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
$where = [$scope]; $p = [];
if ($examId) { $where[] = 'r.exam_id = ?'; $p[] = $examId; }
if (in_array($status, ['pass', 'fail', 'pending_marking'], true)) { $where[] = 'r.status = ?'; $p[] = $status; }
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR s.registration_number LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
$w = implode(' AND ', $where);
$from = 'FROM results r JOIN examinations e ON e.exam_id=r.exam_id JOIN subjects sb ON sb.subject_id=e.subject_id
         JOIN exam_attempts a ON a.attempt_id=r.attempt_id JOIN students s ON s.student_id=r.student_id JOIN users u ON u.user_id=s.user_id';
$cols = 'u.full_name, s.registration_number, e.title, sb.subject_code, r.total_marks, r.marks_obtained, r.percentage, r.grade, r.status, a.submitted_at, r.is_released';

if (($_GET['export'] ?? '') === 'csv') {
    $x = $pdo->prepare("SELECT $cols $from WHERE $w ORDER BY e.title, u.full_name"); $x->execute($p);
    $rows = array_map(fn($r) => [$r['full_name'], $r['registration_number'], $r['title'], $r['subject_code'], $r['total_marks'] + 0, $r['marks_obtained'] + 0,
        $r['percentage'] + 0, $r['grade'] ?? '', strtoupper(str_replace('_', ' ', $r['status'])), $r['submitted_at'], $r['is_released'] ? 'Released' : 'Withheld'], $x->fetchAll());
    log_activity($uid, 'results_exported', count($rows) . ' rows');
    csv_send('results_' . date('Ymd_His') . '.csv', ['Student', 'Reg No', 'Examination', 'Subject', 'Total Marks', 'Marks Obtained', 'Percentage', 'Grade', 'Status', 'Exam Date', 'Release'], $rows);
}
$c = $pdo->prepare("SELECT COUNT(*) $from WHERE $w"); $c->execute($p);
[$page, $pages, $off, $per] = paginate((int)$c->fetchColumn(), 15);
$l = $pdo->prepare("SELECT $cols $from WHERE $w ORDER BY a.submitted_at DESC LIMIT $per OFFSET $off"); $l->execute($p); $rows = $l->fetchAll();
$exams = $pdo->query("SELECT e.exam_id, e.title, e.results_released FROM examinations e WHERE $scope ORDER BY e.title")->fetchAll();
$selExam = null; foreach ($exams as $x) if ((int)$x['exam_id'] === $examId) $selExam = $x;
$pageTitle = 'Results'; include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2"><h4 class="mb-0">Examination Results</h4>
  <div class="no-print d-flex gap-2">
    <a class="btn btn-outline-success" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv', 'page' => null]))) ?>"><i class="bi bi-filetype-csv"></i> Export CSV</a>
    <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
    <?php if ($selExam) echo post_button('release', ['exam_id' => $examId], $selExam['results_released'] ? 'Withhold results' : 'Release results', 'btn-warning', $selExam['results_released'] ? 'Hide these results from students?' : 'Release these results to students now?'); ?>
  </div></div>
<?= render_flash() ?>
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3 no-print">
    <div class="col-md-4"><select name="exam_id" class="form-select"><option value="0">All examinations</option>
      <?php foreach ($exams as $x) echo '<option value="' . (int)$x['exam_id'] . '"' . ($examId === (int)$x['exam_id'] ? ' selected' : '') . '>' . e($x['title']) . '</option>'; ?></select></div>
    <div class="col-md-2"><select name="status" class="form-select"><option value="">Any outcome</option>
      <?php foreach (['pass' => 'Pass', 'fail' => 'Fail', 'pending_marking' => 'Pending marking'] as $k => $lbl) echo '<option value="' . $k . '"' . ($status === $k ? ' selected' : '') . '>' . $lbl . '</option>'; ?></select></div>
    <div class="col-md-4"><input name="q" class="form-control" placeholder="Student name or reg. no." value="<?= e($q) ?>"></div>
    <div class="col-md-2"><button class="btn btn-navy w-100">Filter</button></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle small"><thead><tr>
    <th>Student</th><th>Reg. no.</th><th>Examination</th><th>Subject</th><th>Total</th><th>Obtained</th><th>%</th><th>Grade</th><th>Outcome</th><th>Date</th><th class="no-print">Release</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['registration_number']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['subject_code']) ?></td>
    <td><?= e($r['total_marks'] + 0) ?></td><td><?= e($r['marks_obtained'] + 0) ?></td><td><?= e($r['percentage'] + 0) ?>%</td><td><strong><?= e($r['grade'] ?? '-') ?></strong></td>
    <td><span class="badge bg-<?= ['pass' => 'success', 'fail' => 'danger', 'pending_marking' => 'warning text-dark'][$r['status']] ?>"><?= e(strtoupper(str_replace('_', ' ', $r['status']))) ?></span></td>
    <td><?= e(date('d M Y', strtotime($r['submitted_at']))) ?></td>
    <td class="no-print"><?= $r['is_released'] ? '<span class="badge bg-primary">Released</span>' : '<span class="badge bg-secondary">Withheld</span>' ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="11" class="text-center text-muted">No results found.</td></tr>'; ?></tbody></table></div>
  <div class="no-print"><?= pager($page, $pages) ?></div>
</div></div>
<?php include __DIR__ . '/../footer.php'; ?>

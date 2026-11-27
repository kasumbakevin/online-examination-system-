<?php
/** List of submitted attempts. Admin: all exams. Examiner: own exams. Wrapper sets $role. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../crud_helpers.php';
$pdo = db(); $uid = (int)$_SESSION['user_id'];
$scope = $role === 'admin' ? '1=1' : 'e.created_by = ' . $uid;
$examId = (int)($_GET['exam_id'] ?? 0); $status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
$where = [$scope, 'a.status <> "in_progress"']; $p = [];
if ($examId) { $where[] = 'a.exam_id = ?'; $p[] = $examId; }
if ($status === 'pending') $where[] = 'r.status = "pending_marking"';
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR s.registration_number LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
$w = implode(' AND ', $where);
$from = 'FROM exam_attempts a JOIN examinations e ON e.exam_id=a.exam_id JOIN students s ON s.student_id=a.student_id
         JOIN users u ON u.user_id=s.user_id LEFT JOIN results r ON r.attempt_id=a.attempt_id';
$c = $pdo->prepare("SELECT COUNT(*) $from WHERE $w"); $c->execute($p);
[$page, $pages, $off, $per] = paginate((int)$c->fetchColumn(), 12);
$l = $pdo->prepare("SELECT a.attempt_id, a.submitted_at, a.status astatus, e.title, u.full_name, s.registration_number,
    r.marks_obtained, r.total_marks, r.percentage, r.grade, r.status rstatus $from WHERE $w ORDER BY a.submitted_at DESC LIMIT $per OFFSET $off");
$l->execute($p); $rows = $l->fetchAll();
$exams = $pdo->query("SELECT e.exam_id, e.title FROM examinations e WHERE $scope ORDER BY e.title")->fetchAll();
$pageTitle = 'Submissions'; include __DIR__ . '/../header.php';
?>
<h4 class="mb-3">Examination Submissions</h4><?= render_flash() ?>
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3">
    <div class="col-md-4"><select name="exam_id" class="form-select"><option value="0">All exams</option>
      <?php foreach ($exams as $x) echo '<option value="' . (int)$x['exam_id'] . '"' . ($examId === (int)$x['exam_id'] ? ' selected' : '') . '>' . e($x['title']) . '</option>'; ?></select></div>
    <div class="col-md-3"><select name="status" class="form-select"><option value="">All</option><option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Needs marking</option></select></div>
    <div class="col-md-3"><input name="q" class="form-control" placeholder="Student name / reg. no." value="<?= e($q) ?>"></div>
    <div class="col-md-2"><button class="btn btn-navy w-100">Filter</button></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle small"><thead><tr><th>Student</th><th>Exam</th><th>Submitted</th><th>Score</th><th>Grade</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr>
    <td><?= e($r['full_name']) ?><div class="text-muted"><?= e($r['registration_number']) ?></div></td><td><?= e($r['title']) ?></td>
    <td><?= e(date('d M H:i', strtotime($r['submitted_at']))) ?><?= $r['astatus'] === 'auto_submitted' ? '<div class="text-muted">auto</div>' : '' ?></td>
    <td><?= $r['rstatus'] === 'pending_marking' ? '<span class="text-muted">' . e($r['marks_obtained'] + 0) . ' + pending</span>' : e($r['marks_obtained'] + 0) . ' / ' . e($r['total_marks'] + 0) . ' (' . e($r['percentage'] + 0) . '%)' ?></td>
    <td><?= e($r['grade']) ?></td>
    <td><span class="badge bg-<?= ['pass' => 'success', 'fail' => 'danger', 'pending_marking' => 'warning text-dark'][$r['rstatus']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', (string)$r['rstatus'])) ?></span></td>
    <td><a class="btn btn-sm btn-outline-primary" href="submission_view.php?id=<?= (int)$r['attempt_id'] ?>"><?= $r['rstatus'] === 'pending_marking' ? 'Mark' : 'Review' ?></a></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="text-center text-muted">No submissions found.</td></tr>'; ?></tbody></table></div>
  <?= pager($page, $pages) ?>
</div></div>
<?php include __DIR__ . '/../footer.php'; ?>

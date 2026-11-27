<?php
/** Examination list with publish / delete actions. Admin sees all; examiner sees own. Wrapper sets $role. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../crud_helpers.php';
$pdo = db(); $uid = (int)$_SESSION['user_id'];
$formPage = $role === 'admin' ? 'exam_form.php' : 'create_exam.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $act = post('action'); $id = (int)post('exam_id');
    $s = $pdo->prepare('SELECT * FROM examinations WHERE exam_id=?'); $s->execute([$id]); $ex = $s->fetch();
    if (!$ex || ($role !== 'admin' && (int)$ex['created_by'] !== $uid)) { http_response_code(403); exit('403 Forbidden'); }

    if ($act === 'publish') {
        if (!$ex['is_published']) {
            $academicYears = academic_year_options();
            if ($ex['academic_year'] !== '' && !in_array($ex['academic_year'], $academicYears, true)) $academicYears[] = $ex['academic_year'];
            if (!in_array((int)$ex['semester'], [1, 2, 3], true) || !in_array($ex['academic_year'], $academicYears, true)) {
                flash('error', 'Select a semester and academic year in the exam form before publishing.');
                redirect("$role/examinations.php");
            }
            $n = $pdo->prepare('SELECT (SELECT COUNT(*) FROM examination_questions WHERE exam_id=?), (SELECT COUNT(*) FROM examination_assignments WHERE exam_id=?)');
            $n->execute([$id, $id]); [$qc, $ac] = $n->fetch(PDO::FETCH_NUM);
            if (!$qc) { flash('error', 'Add at least one question before publishing.'); redirect("$role/examinations.php"); }
            if (!$ac) { flash('error', 'Assign the exam to candidates before publishing.'); redirect("$role/examinations.php"); }
        }
        $pdo->prepare('UPDATE examinations SET is_published = 1 - is_published WHERE exam_id=?')->execute([$id]);
        log_activity($uid, $ex['is_published'] ? 'exam_unpublished' : 'exam_published', "id $id");
        flash('success', $ex['is_published'] ? 'Exam unpublished.' : 'Exam published.');
    } elseif ($act === 'release') {
        $new = $ex['results_released'] ? 0 : 1;
        $pdo->prepare('UPDATE examinations SET results_released=? WHERE exam_id=?')->execute([$new, $id]);
        $pdo->prepare('UPDATE results SET is_released=? WHERE exam_id=?')->execute([$new, $id]);
        log_activity($uid, $new ? 'results_released' : 'results_withheld', "exam $id");
        flash('success', $new ? 'Results released to students.' : 'Results withheld from students.');
    } elseif ($act === 'delete') {
        $n = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE exam_id=?'); $n->execute([$id]);
        if ($n->fetchColumn() > 0) flash('error', 'Cannot delete: candidates have already attempted this exam. Unpublish it instead.');
        else { $pdo->prepare('DELETE FROM examinations WHERE exam_id=?')->execute([$id]); log_activity($uid, 'exam_deleted', "id $id"); flash('success', 'Exam deleted.'); }
    }
    redirect("$role/examinations.php");
}

$where = $role === 'admin' ? '1=1' : 'e.created_by = ' . $uid;
$q = trim($_GET['q'] ?? ''); $like = "%$q%";
$cnt = $pdo->prepare("SELECT COUNT(*) FROM examinations e WHERE $where AND e.title LIKE ?"); $cnt->execute([$like]);
[$page, $pages, $off, $per] = paginate((int)$cnt->fetchColumn(), 10);
$l = $pdo->prepare("SELECT e.*, s.subject_code, u.full_name creator,
    (SELECT COUNT(*) FROM examination_questions WHERE exam_id=e.exam_id) qcount,
    (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.exam_id) attempts,
    CASE WHEN NOW() < e.start_time THEN 'Scheduled' WHEN NOW() > e.end_time THEN 'Closed' ELSE 'Open' END phase
  FROM examinations e JOIN subjects s ON s.subject_id=e.subject_id JOIN users u ON u.user_id=e.created_by
  WHERE $where AND e.title LIKE ? ORDER BY e.start_time DESC LIMIT $per OFFSET $off");
$l->execute([$like]); $rows = $l->fetchAll();
$phaseCls = ['Scheduled' => 'info', 'Open' => 'success', 'Closed' => 'secondary'];
$pageTitle = 'Examinations'; include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Examinations</h4>
  <a class="btn btn-navy" href="<?= e($formPage) ?>"><i class="bi bi-plus-lg"></i> Create exam</a></div><?= render_flash() ?>
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3"><div class="col"><input name="q" class="form-control" placeholder="Search by title" value="<?= e($q) ?>"></div><div class="col-auto"><button class="btn btn-navy">Search</button></div></form>
  <div class="table-responsive"><table class="table table-hover align-middle small">
    <thead><tr><th>Title</th><th>Subject</th><th>Semester</th><th>Academic year</th><th>Window</th><th>Dur.</th><th>Marks</th><th>Qs</th><th>Status</th><?php if ($role === 'admin') echo '<th>By</th>'; ?><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr>
    <td><?= e($r['title']) ?><div class="text-muted"><?= (int)$r['attempts'] ?> attempt(s)</div></td><td><?= e($r['subject_code']) ?></td>
    <td><?= (int)$r['semester'] ?></td><td><?= e($r['academic_year'] ?: 'Not specified') ?></td>
    <td><?= e(date('d M H:i', strtotime($r['start_time']))) ?><br><?= e(date('d M H:i', strtotime($r['end_time']))) ?></td>
    <td><?= (int)$r['duration_minutes'] ?>m</td><td><?= e($r['total_marks'] + 0) ?></td><td><?= (int)$r['qcount'] ?></td>
    <td><span class="badge bg-<?= $r['is_published'] ? 'primary' : 'warning text-dark' ?>"><?= $r['is_published'] ? 'Published' : 'Draft' ?></span>
        <span class="badge bg-<?= $phaseCls[$r['phase']] ?>"><?= e($r['phase']) ?></span></td>
    <?php if ($role === 'admin') echo '<td>' . e($r['creator']) . '</td>'; ?>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e($formPage) ?>?id=<?= (int)$r['exam_id'] ?>"><i class="bi bi-pencil"></i></a>
      <?= post_button('publish', ['exam_id' => $r['exam_id']], $r['is_published'] ? 'Unpublish' : 'Publish', 'btn-outline-success') ?>
      <?= post_button('release', ['exam_id' => $r['exam_id']], $r['results_released'] ? 'Withhold results' : 'Release results', 'btn-outline-warning', $r['results_released'] ? 'Hide results from students?' : 'Release results to students now?') ?>
      <?= post_button('delete', ['exam_id' => $r['exam_id']], '<i class="bi bi-trash"></i>', 'btn-outline-danger', 'Delete this exam?') ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="' . ($role === 'admin' ? 11 : 10) . '" class="text-center text-muted">No examinations yet.</td></tr>'; ?></tbody></table></div>
  <?= pager($page, $pages) ?>
</div></div>
<?php include __DIR__ . '/../footer.php'; ?>

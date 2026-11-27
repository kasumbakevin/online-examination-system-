<?php
/** Question bank list (search + filters + pagination). Admin sees all; examiner sees own. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../crud_helpers.php';
$pdo = db(); $uid = (int)$_SESSION['user_id'];
$formPage = $role === 'admin' ? 'question_form.php' : 'question_add.php';
$listParams = array_intersect_key($_GET, array_flip(['q', 'subject', 'type', 'diff', 'page']));
$back = "$role/questions.php" . ($listParams ? '?' . http_build_query($listParams) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'assign_exam') {
    csrf_verify();
    $qid = (int)post('question_id'); $eid = (int)post('exam_id');
    $s = $pdo->prepare('SELECT question_id, subject_id, created_by FROM questions WHERE question_id=?'); $s->execute([$qid]); $question = $s->fetch();
    $s = $pdo->prepare('SELECT exam_id, subject_id, created_by, title FROM examinations WHERE exam_id=?'); $s->execute([$eid]); $exam = $s->fetch();
    if (!$question || !$exam || ($role !== 'admin' && ((int)$question['created_by'] !== $uid || (int)$exam['created_by'] !== $uid))) {
        http_response_code(403); exit('403 Forbidden');
    }
    if ((int)$exam['subject_id'] !== (int)$question['subject_id']) {
        flash('error', 'The question subject must match the exam subject.');
    } else {
        $n = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE exam_id=?'); $n->execute([$eid]);
        $x = $pdo->prepare('SELECT COUNT(*) FROM examination_questions WHERE exam_id=? AND question_id=?'); $x->execute([$eid, $qid]);
        if ($n->fetchColumn() > 0) flash('error', 'Cannot change questions: candidates have already attempted this exam.');
        elseif ($x->fetchColumn() > 0) flash('warning', 'That question is already in this exam.');
        else {
            try {
                $pdo->beginTransaction();
                $o = $pdo->prepare('SELECT COALESCE(MAX(question_order), 0) + 1 FROM examination_questions WHERE exam_id=?'); $o->execute([$eid]);
                $pdo->prepare('INSERT INTO examination_questions (exam_id, question_id, question_order) VALUES (?,?,?)')->execute([$eid, $qid, (int)$o->fetchColumn()]);
                $pdo->prepare('UPDATE examinations SET total_marks = (SELECT COALESCE(SUM(q.marks),0) FROM examination_questions eq JOIN questions q ON q.question_id=eq.question_id WHERE eq.exam_id=?) WHERE exam_id=?')->execute([$eid, $eid]);
                $pdo->commit();
                log_activity($uid, 'exam_question_assigned', "exam $eid question $qid");
                flash('success', 'Question assigned to ' . $exam['title'] . '.');
            } catch (PDOException $ex) { $pdo->rollBack(); error_log($ex->getMessage()); flash('error', 'Could not assign the question.'); }
        }
    }
    redirect($back);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    csrf_verify(); $id = (int)post('question_id');
    $s = $pdo->prepare('SELECT created_by FROM questions WHERE question_id=?'); $s->execute([$id]); $owner = $s->fetchColumn();
    if ($owner === false || ($role !== 'admin' && (int)$owner !== $uid)) { http_response_code(403); exit('403 Forbidden'); }
    $u = $pdo->prepare('SELECT COUNT(*) FROM examination_questions WHERE question_id=?'); $u->execute([$id]);
    if ($u->fetchColumn() > 0) flash('error', 'Cannot delete: the question is used in an examination. Remove it from the exam first.');
    else { $pdo->prepare('DELETE FROM questions WHERE question_id=?')->execute([$id]); log_activity($uid, 'question_deleted', "id $id"); flash('success', 'Question deleted.'); }
    redirect($back);
}

$f = ['subject' => (int)($_GET['subject'] ?? 0), 'type' => $_GET['type'] ?? '', 'diff' => $_GET['diff'] ?? '', 'q' => trim($_GET['q'] ?? '')];
$where = ['1=1']; $p = [];
if ($role !== 'admin') { $where[] = 'q.created_by = ?'; $p[] = $uid; }
if ($f['subject']) { $where[] = 'q.subject_id = ?'; $p[] = $f['subject']; }
if (in_array($f['type'], ['mcq', 'true_false', 'short_answer'], true)) { $where[] = 'q.question_type = ?'; $p[] = $f['type']; }
if (in_array($f['diff'], ['easy', 'medium', 'hard'], true)) { $where[] = 'q.difficulty = ?'; $p[] = $f['diff']; }
if ($f['q'] !== '') { $where[] = 'q.question_text LIKE ?'; $p[] = '%' . $f['q'] . '%'; }
$w = implode(' AND ', $where);
$cnt = $pdo->prepare("SELECT COUNT(*) FROM questions q WHERE $w"); $cnt->execute($p);
[$page, $pages, $off, $per] = paginate((int)$cnt->fetchColumn(), 10);
$l = $pdo->prepare("SELECT q.*, s.subject_code, (SELECT COUNT(*) FROM examination_questions eq WHERE eq.question_id=q.question_id) used
  FROM questions q JOIN subjects s ON s.subject_id=q.subject_id WHERE $w ORDER BY q.question_id DESC LIMIT $per OFFSET $off");
$l->execute($p); $rows = $l->fetchAll();
$subjects = $pdo->query('SELECT subject_id, subject_code FROM subjects ORDER BY subject_code')->fetchAll();
$eligible = []; $assigned = [];
$exSql = 'SELECT exam_id, title, subject_id FROM examinations e WHERE NOT EXISTS (SELECT 1 FROM exam_attempts a WHERE a.exam_id=e.exam_id)';
if ($role !== 'admin') $exSql .= ' AND e.created_by = ' . $uid;
foreach ($pdo->query($exSql . ' ORDER BY e.start_time DESC, e.exam_id DESC')->fetchAll() as $ex) $eligible[$ex['subject_id']][] = $ex;
foreach ($pdo->query('SELECT exam_id, question_id FROM examination_questions')->fetchAll() as $eq) $assigned[$eq['question_id']][$eq['exam_id']] = true;
$typeLabel = ['mcq' => 'Multiple choice', 'true_false' => 'True/False', 'short_answer' => 'Short answer'];
$pageTitle = 'Questions'; include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Question Bank</h4>
  <a class="btn btn-navy" href="<?= e($formPage) ?>"><i class="bi bi-plus-lg"></i> Add question</a></div><?= render_flash() ?>
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3">
    <div class="col-md-3"><input name="q" class="form-control" placeholder="Search text" value="<?= e($f['q']) ?>"></div>
    <div class="col-md-3"><select name="subject" class="form-select"><option value="0">All subjects</option>
      <?php foreach ($subjects as $s) echo '<option value="' . (int)$s['subject_id'] . '"' . ($f['subject'] === (int)$s['subject_id'] ? ' selected' : '') . '>' . e($s['subject_code']) . '</option>'; ?></select></div>
    <div class="col-md-2"><select name="type" class="form-select"><option value="">All types</option>
      <?php foreach ($typeLabel as $k => $lbl) echo '<option value="' . $k . '"' . ($f['type'] === $k ? ' selected' : '') . '>' . $lbl . '</option>'; ?></select></div>
    <div class="col-md-2"><select name="diff" class="form-select"><option value="">Any difficulty</option>
      <?php foreach (['easy', 'medium', 'hard'] as $d) echo '<option' . ($f['diff'] === $d ? ' selected' : '') . '>' . $d . '</option>'; ?></select></div>
    <div class="col-md-2"><button class="btn btn-navy w-100">Filter</button></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle small"><thead><tr><th>No.</th><th>Question</th><th>Subject</th><th>Type</th><th>Level</th><th>Marks</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= (int)$r['question_id'] ?></td><td><?= e(mb_strimwidth($r['question_text'], 0, 90, '...')) ?></td>
    <td><?= e($r['subject_code']) ?></td><td><?= e($typeLabel[$r['question_type']]) ?></td><td><span class="badge bg-light text-dark"><?= e($r['difficulty']) ?></span></td><td><?= e($r['marks'] + 0) ?></td>
    <td class="text-nowrap"><?php
      $targets = [];
      foreach ($eligible[$r['subject_id']] ?? [] as $ex) if (empty($assigned[$r['question_id']][$ex['exam_id']])) $targets[] = $ex;
      ?><a class="btn btn-sm btn-outline-primary" href="<?= e($formPage) ?>?id=<?= (int)$r['question_id'] ?>"><i class="bi bi-pencil"></i></a>
      <?= post_button('delete', ['question_id' => $r['question_id']], '<i class="bi bi-trash"></i>', 'btn-outline-danger', 'Delete this question?') ?>
      <?php if ($targets): ?><details class="d-inline-block"><summary class="btn btn-sm btn-outline-info">Assign to exam</summary>
        <form method="post" action="<?= e($back) ?>" class="mt-2">
          <?= csrf_field() ?><input type="hidden" name="action" value="assign_exam"><input type="hidden" name="question_id" value="<?= (int)$r['question_id'] ?>">
          <select name="exam_id" class="form-select form-select-sm" required><?php foreach ($targets as $ex) echo '<option value="' . (int)$ex['exam_id'] . '">' . e($ex['title']) . '</option>'; ?></select>
          <button class="btn btn-sm btn-navy mt-1">Assign</button>
        </form></details>
      <?php else: ?><button class="btn btn-sm btn-outline-secondary" disabled title="No available exam for this subject">Assign to exam</button><?php endif; ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="text-center text-muted">No questions found.</td></tr>'; ?></tbody></table></div>
  <?= pager($page, $pages) ?>
</div></div>
<?php include __DIR__ . '/../footer.php'; ?>

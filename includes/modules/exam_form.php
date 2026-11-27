<?php
/** Create / edit an examination: details, question selection from the bank, candidate assignment. Wrapper sets $role. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../crud_helpers.php';
$pdo = db(); $uid = (int)$_SESSION['user_id']; $errors = [];
$academicYears = academic_year_options();
$id = (int)($_GET['id'] ?? $_POST['exam_id'] ?? 0);
$ex = null; $attempts = 0;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM examinations WHERE exam_id=?'); $s->execute([$id]); $ex = $s->fetch();
    if (!$ex || ($role !== 'admin' && (int)$ex['created_by'] !== $uid)) { http_response_code(403); exit('403 Forbidden - exam not found or not yours.'); }
    if ($ex['academic_year'] !== '' && !in_array($ex['academic_year'], $academicYears, true)) $academicYears[] = $ex['academic_year'];
    $a = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE exam_id=?'); $a->execute([$id]); $attempts = (int)$a->fetchColumn();
}
$subjects = $pdo->query('SELECT subject_id, subject_code, subject_name FROM subjects ORDER BY subject_code')->fetchAll();
$courses  = $pdo->query('SELECT course_id, course_code FROM courses ORDER BY course_code')->fetchAll();
$students = $pdo->query('SELECT s.student_id, s.registration_number, s.year_of_study, s.semester, s.academic_year, u.full_name
                         FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.status="active" AND u.role="student" ORDER BY s.registration_number')->fetchAll();
$qSql = 'SELECT q.question_id, q.subject_id, q.question_text, q.question_type, q.marks, s.subject_code FROM questions q JOIN subjects s ON s.subject_id=q.subject_id'
      . ($role === 'admin' ? '' : ' WHERE q.created_by = ' . $uid) . ' ORDER BY s.subject_code, q.question_id';
$bank = $pdo->query($qSql)->fetchAll(); $bankById = array_column($bank, null, 'question_id');

// Existing selection / assignments
$selQ = []; $grpCourse = 0; $grpYear = 0; $selStudents = [];
if ($ex) {
    $x = $pdo->prepare('SELECT question_id FROM examination_questions WHERE exam_id=? ORDER BY question_order'); $x->execute([$id]); $selQ = array_map('intval', $x->fetchAll(PDO::FETCH_COLUMN));
    $x = $pdo->prepare('SELECT * FROM examination_assignments WHERE exam_id=?'); $x->execute([$id]);
    foreach ($x->fetchAll() as $as) { if ($as['student_id']) $selStudents[] = (int)$as['student_id']; else { $grpCourse = (int)$as['course_id']; $grpYear = (int)$as['year_of_study']; } }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $title = post('title'); $subject = (int)post('subject_id'); $instr = post('instructions'); $dur = (int)post('duration_minutes');
    $semester = (int)post('semester'); $academicYear = post('academic_year');
    $pass = (float)post('pass_mark_percent'); $start = parse_dt(post('start_time')); $end = parse_dt(post('end_time'));
    $maxAtt = (int)post('max_attempts'); $pub = isset($_POST['is_published']) ? 1 : 0;
    $recordingMode = post('recording_mode', 'off');
    $selQ = array_values(array_unique(array_map('intval', (array)($_POST['qids'] ?? []))));
    $grpCourse = (int)post('assign_course'); $grpYear = (int)post('assign_year');
    $selStudents = array_values(array_unique(array_map('intval', (array)($_POST['assign_students'] ?? []))));

    if (mb_strlen($title) < 3 || mb_strlen($title) > 200) $errors[] = 'Enter an exam title (3-200 characters).';
    if (!in_array($subject, array_column($subjects, 'subject_id'))) $errors[] = 'Select a subject.';
    if ($attempts && (int)$subject !== (int)$ex['subject_id']) $errors[] = 'The subject cannot be changed after candidates have attempted this exam.';
    if ($dur < 1 || $dur > 600) $errors[] = 'Duration must be 1-600 minutes.';
    if (!in_array($semester, [1, 2, 3], true)) $errors[] = 'Select semester 1, 2 or 3.';
    if (!in_array($academicYear, $academicYears, true)) $errors[] = 'Select an academic year.';
    if ($pass < 0 || $pass > 100) $errors[] = 'Pass mark must be 0-100%.';
    if ($maxAtt < 1 || $maxAtt > 10) $errors[] = 'Attempts must be 1-10.';
    if (!in_array($recordingMode, ['off', 'camera', 'camera_screen'], true)) $errors[] = 'Select a valid recording mode.';
    if (!$start || !$end) $errors[] = 'Enter valid start and end date/times.';
    elseif ($end <= $start) $errors[] = 'The end time must be after the start time.';
    elseif (!$id && strtotime($end) <= time()) $errors[] = 'The end time must be in the future.';
    if ($grpCourse && !in_array($grpCourse, array_column($courses, 'course_id'))) $errors[] = 'Invalid course for assignment.';
    if ($grpYear < 0 || $grpYear > 6) $errors[] = 'Invalid year for assignment.';
    $validStudents = array_column($students, 'student_id');
    foreach ($selStudents as $sid) if (!in_array($sid, $validStudents)) $errors[] = 'Invalid student selected.';
    if (!$grpCourse && !$selStudents) $errors[] = 'Assign the exam to a course group or to specific students.';

    $total = (float)($ex['total_marks'] ?? 0);
    if ($attempts === 0) {
        foreach ($selQ as $qid) {
            if (!isset($bankById[$qid])) { $errors[] = 'A selected question is not available to you.'; break; }
            if ((int)$bankById[$qid]['subject_id'] !== $subject) { $errors[] = 'All questions must belong to the selected subject.'; break; }
        }
        if ($pub && !$selQ) $errors[] = 'Select at least one question before publishing.';
        if (!$errors) $total = array_sum(array_map(fn($qid) => (float)$bankById[$qid]['marks'], $selQ));
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare('UPDATE examinations SET title=?, subject_id=?, semester=?, academic_year=?, instructions=?, recording_mode=?, duration_minutes=?, total_marks=?, pass_mark_percent=?, start_time=?, end_time=?, max_attempts=?, is_published=? WHERE exam_id=?')
                    ->execute([$title, $subject, $semester, $academicYear, $instr ?: null, $recordingMode, $dur, $total, $pass, $start, $end, $maxAtt, $pub, $id]);
            } else {
                $pdo->prepare('INSERT INTO examinations (title, subject_id, semester, academic_year, instructions, recording_mode, duration_minutes, total_marks, pass_mark_percent, start_time, end_time, max_attempts, is_published, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$title, $subject, $semester, $academicYear, $instr ?: null, $recordingMode, $dur, $total, $pass, $start, $end, $maxAtt, $pub, $uid]);
                $id = (int)$pdo->lastInsertId();
            }
            if ($attempts === 0) {
                $pdo->prepare('DELETE FROM examination_questions WHERE exam_id=?')->execute([$id]);
                $ins = $pdo->prepare('INSERT INTO examination_questions (exam_id, question_id, question_order) VALUES (?,?,?)');
                foreach ($selQ as $i => $qid) $ins->execute([$id, $qid, $i + 1]);
            }
            $pdo->prepare('DELETE FROM examination_assignments WHERE exam_id=?')->execute([$id]);
            if ($grpCourse) $pdo->prepare('INSERT INTO examination_assignments (exam_id, course_id, year_of_study) VALUES (?,?,?)')->execute([$id, $grpCourse, $grpYear ?: null]);
            $ia = $pdo->prepare('INSERT INTO examination_assignments (exam_id, student_id) VALUES (?,?)');
            foreach ($selStudents as $sid) $ia->execute([$id, $sid]);
            $pdo->commit();
            if ($attempts === 0) {
                try { ensure_exam_versions($id); }
                catch (Throwable $e) { error_log('exam_form versions: ' . $e->getMessage()); }
            }
            log_activity($uid, 'exam_saved', "id $id: $title");
            flash('success', 'Examination saved.'); redirect("$role/examinations.php");
        } catch (PDOException $ex2) { $pdo->rollBack(); error_log($ex2->getMessage()); $errors[] = 'Could not save the examination.'; }
    }
}
$val = fn($k, $d = '') => e($_POST[$k] ?? $ex[$k] ?? $d);
$curSubject = (int)($_POST['subject_id'] ?? $ex['subject_id'] ?? 0);
$defStart = dt_input($ex['start_time'] ?? date('Y-m-d H:i', strtotime('+1 day 09:00')));
$defEnd   = dt_input($ex['end_time'] ?? date('Y-m-d H:i', strtotime('+1 day 17:00')));
$pageTitle = $id ? 'Edit Examination' : 'Create Examination'; include __DIR__ . '/../header.php';
?>
<h4 class="mb-3"><?= $id ? 'Edit examination' : 'Create examination' ?></h4>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach (array_unique($errors) as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
<?php if ($attempts): ?><div class="alert alert-warning">Candidates have already attempted this exam, so its question set is locked. You can still change the schedule, instructions and assignments.</div><?php endif; ?>
<form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="exam_id" value="<?= (int)$id ?>">
<div class="card mb-4"><div class="card-header">Exam details</div><div class="card-body"><div class="row g-3">
  <div class="col-md-8"><label class="form-label">Title</label><input name="title" class="form-control" value="<?= $val('title') ?>" required></div>
  <div class="col-md-4"><label class="form-label">Subject</label><select name="subject_id" id="subjectSel" class="form-select" required <?= $attempts ? 'style="pointer-events:none;background:#eee"' : '' ?>><option value="">Select...</option>
    <?php foreach ($subjects as $s) echo '<option value="' . (int)$s['subject_id'] . '"' . ($curSubject === (int)$s['subject_id'] ? ' selected' : '') . '>' . e($s['subject_code'] . ' - ' . $s['subject_name']) . '</option>'; ?></select></div>
  <div class="col-md-3"><label class="form-label">Semester</label><select name="semester" class="form-select" required>
    <?php foreach ([1, 2, 3] as $term) echo '<option value="' . $term . '"' . ((int)($_POST['semester'] ?? $ex['semester'] ?? 1) === $term ? ' selected' : '') . '>Semester ' . $term . '</option>'; ?>
  </select></div>
  <div class="col-md-3"><label class="form-label">Academic year</label><select name="academic_year" class="form-select" required>
    <option value="">Select academic year...</option>
    <?php foreach ($academicYears as $year) echo '<option value="' . e($year) . '"' . (($_POST['academic_year'] ?? ($ex['academic_year'] ?? date('Y') . '/' . (date('Y') + 1))) === $year ? ' selected' : '') . '>' . e($year) . '</option>'; ?>
  </select></div>
  <div class="col-12"><label class="form-label">Instructions</label><textarea name="instructions" rows="3" class="form-control"><?= $val('instructions') ?></textarea></div>
  <div class="col-md-6"><label class="form-label" for="recordingMode">Candidate recording</label><select class="form-select" name="recording_mode" id="recordingMode">
    <option value="off" <?= ($_POST['recording_mode'] ?? $ex['recording_mode'] ?? 'off') === 'off' ? 'selected' : '' ?>>Off</option>
    <option value="camera" <?= ($_POST['recording_mode'] ?? $ex['recording_mode'] ?? '') === 'camera' ? 'selected' : '' ?>>Camera only</option>
    <option value="camera_screen" <?= ($_POST['recording_mode'] ?? $ex['recording_mode'] ?? '') === 'camera_screen' ? 'selected' : '' ?>>Camera and shared screen</option>
  </select><div class="form-text">Recording requires browser permission and a secure connection (HTTPS or localhost). Screen capture is not available in every browser.</div></div>
  <div class="col-md-3"><label class="form-label">Duration (minutes)</label><input type="number" min="1" max="600" name="duration_minutes" class="form-control" value="<?= $val('duration_minutes', '30') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Pass mark (%)</label><input type="number" min="0" max="100" step="0.5" name="pass_mark_percent" class="form-control" value="<?= $val('pass_mark_percent', setting('default_pass_mark', '50')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Max attempts</label><input type="number" min="1" max="10" name="max_attempts" class="form-control" value="<?= $val('max_attempts', '1') ?>"></div>
  <div class="col-md-3 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_published" id="pub" <?= ($_POST ? isset($_POST['is_published']) : ($ex['is_published'] ?? 0)) ? 'checked' : '' ?>><label class="form-check-label" for="pub">Publish now</label></div></div>
  <div class="col-md-6"><label class="form-label">Available from</label><input type="datetime-local" name="start_time" class="form-control" value="<?= e($_POST['start_time'] ?? $defStart) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Available until</label><input type="datetime-local" name="end_time" class="form-control" value="<?= e($_POST['end_time'] ?? $defEnd) ?>" required></div>
</div></div></div>

<div class="card mb-4"><div class="card-header">Assign to candidates</div><div class="card-body"><div class="row g-3">
  <div class="col-12 small text-muted">Course assignments match the selected year, semester and academic year. Individually selected students are assigned directly.</div>
  <div class="col-md-4"><label class="form-label">Course group</label><select name="assign_course" class="form-select"><option value="0">None</option>
    <?php foreach ($courses as $c) echo '<option value="' . (int)$c['course_id'] . '"' . ($grpCourse === (int)$c['course_id'] ? ' selected' : '') . '>' . e($c['course_code']) . '</option>'; ?></select></div>
  <div class="col-md-3"><label class="form-label">Year of study</label><select name="assign_year" class="form-select"><option value="0">All years</option>
    <?php for ($y = 1; $y <= 6; $y++) echo '<option value="' . $y . '"' . ($grpYear === $y ? ' selected' : '') . '>Year ' . $y . '</option>'; ?></select></div>
  <div class="col-md-5"><label class="form-label">Specific students (Ctrl/Cmd-click for many)</label><select name="assign_students[]" multiple size="5" class="form-select">
    <?php foreach ($students as $s) {
        $cohort = 'Year ' . (int)$s['year_of_study'] . ', Semester ' . ($s['semester'] ? (int)$s['semester'] : 'not specified');
        if ($s['academic_year'] !== '') $cohort .= ', ' . $s['academic_year'];
        echo '<option value="' . (int)$s['student_id'] . '"' . (in_array((int)$s['student_id'], $selStudents, true) ? ' selected' : '') . '>' . e($s['registration_number'] . ' - ' . $s['full_name'] . ' (' . $cohort . ')') . '</option>';
    } ?></select></div>
</div></div></div>

<div class="card mb-4"><div class="card-header d-flex justify-content-between"><span>Select questions from the bank</span><span class="small">Total marks: <strong id="totalMarks">0</strong></span></div><div class="card-body">
  <p class="small text-muted">Choose a subject above to show only its questions. Changing the subject clears the current selection. Each candidate receives one of five randomized versions containing the same questions and marks.</p>
  <div class="table-responsive"><table class="table table-sm align-middle small"><thead><tr><th></th><th>Question</th><th>Type</th><th>Marks</th></tr></thead><tbody>
  <?php foreach ($bank as $b): ?><tr class="qrow" data-subject="<?= (int)$b['subject_id'] ?>" data-marks="<?= e($b['marks'] + 0) ?>">
    <td><input type="checkbox" class="form-check-input qchk" name="qids[]" value="<?= (int)$b['question_id'] ?>" <?= in_array((int)$b['question_id'], $selQ, true) ? 'checked' : '' ?> <?= $attempts ? 'disabled' : '' ?>></td>
    <td><?= e(mb_strimwidth($b['question_text'], 0, 100, '...')) ?></td><td><?= e($b['question_type']) ?></td><td><?= e($b['marks'] + 0) ?></td></tr>
  <?php endforeach; ?>
  <tr id="selectSubjectQuestion" style="display:none"><td colspan="4" class="text-center text-muted py-3">Select a subject above to show its question bank.</td></tr>
  </tbody></table></div>
  <div id="noQ" class="text-muted small" style="display:none">No questions for this subject yet. Add some in the question bank first.</div>
</div></div>
<button class="btn btn-navy">Save examination</button> <a class="btn btn-outline-secondary" href="examinations.php">Back</a>
</form>
<script>
const sel = document.getElementById('subjectSel'), rows = [...document.querySelectorAll('.qrow')];
function refresh() {
  let shown = 0, total = 0; const hasSubject = Boolean(sel.value);
  rows.forEach(r => { const ok = hasSubject && r.dataset.subject === sel.value; r.style.display = ok ? '' : 'none';
    const c = r.querySelector('.qchk'); if (!ok && !c.disabled) c.checked = false;
    if (ok) shown++; if (ok && c.checked) total += parseFloat(r.dataset.marks); });
  document.getElementById('selectSubjectQuestion').style.display = hasSubject ? 'none' : '';
  document.getElementById('noQ').style.display = (hasSubject && !shown) ? 'block' : 'none';
  document.getElementById('totalMarks').textContent = total;
}
sel.addEventListener('change', refresh); rows.forEach(r => r.querySelector('.qchk').addEventListener('change', refresh)); refresh();
</script>
<?php include __DIR__ . '/../footer.php'; ?>

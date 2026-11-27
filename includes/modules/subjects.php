<?php
/** Subjects page shared by admin and examiner. Wrapper sets $role before including. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../crud_helpers.php';
$pdo = db(); $uid = (int)$_SESSION['user_id']; $errors = [];
$academicYears = academic_year_options();
$courses = $pdo->query('SELECT course_id, course_code FROM courses ORDER BY course_code')->fetchAll();
$canManage = fn(array $s) => $role === 'admin' || (int)$s['created_by'] === $uid;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $act = post('action'); $id = (int)post('subject_id');
    $cur = null;
    if ($id) { $s = $pdo->prepare('SELECT * FROM subjects WHERE subject_id=?'); $s->execute([$id]); $cur = $s->fetch(); }
    if ($id && (!$cur || !$canManage($cur))) { http_response_code(403); exit('403 Forbidden'); }
    if ($cur && $cur['academic_year'] !== '' && !in_array($cur['academic_year'], $academicYears, true)) $academicYears[] = $cur['academic_year'];

    if ($act === 'delete') {
        $n = $pdo->prepare('SELECT (SELECT COUNT(*) FROM questions WHERE subject_id=?) + (SELECT COUNT(*) FROM examinations WHERE subject_id=?)');
        $n->execute([$id, $id]);
        if ($n->fetchColumn() > 0) flash('error', 'Cannot delete: the subject has questions or examinations.');
        else { $pdo->prepare('DELETE FROM subjects WHERE subject_id=?')->execute([$id]); log_activity($uid, 'subject_deleted', "id $id"); flash('success', 'Subject deleted.'); }
        redirect("$role/subjects.php");
    }
    if ($act === 'save') {
        $code = strtoupper(post('subject_code')); $name = post('subject_name'); $course = (int)post('course_id');
        $studyYear = (int)post('year_of_study'); $semester = (int)post('semester'); $academicYear = post('academic_year');
        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $code)) $errors[] = 'Subject code must be 2-20 letters/digits.';
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) $errors[] = 'Enter the subject name.';
        if ($course && !in_array($course, array_column($courses, 'course_id'))) $errors[] = 'Invalid course.';
        if ($studyYear < 1 || $studyYear > 6) $errors[] = 'Select a year of study from 1 to 6.';
        if (!in_array($semester, [1, 2, 3], true)) $errors[] = 'Select semester 1, 2 or 3.';
        if (!in_array($academicYear, $academicYears, true)) $errors[] = 'Select an academic year.';
        if (!$errors) { $d = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE subject_code=? AND subject_id<>?'); $d->execute([$code, $id]); if ($d->fetchColumn()) $errors[] = 'Subject code already exists.'; }
        if (!$errors) {
            if ($id) $pdo->prepare('UPDATE subjects SET subject_code=?, subject_name=?, course_id=?, year_of_study=?, semester=?, academic_year=? WHERE subject_id=?')
                ->execute([$code, $name, $course ?: null, $studyYear, $semester, $academicYear, $id]);
            else $pdo->prepare('INSERT INTO subjects (subject_code, subject_name, course_id, year_of_study, semester, academic_year, created_by) VALUES (?,?,?,?,?,?,?)')
                ->execute([$code, $name, $course ?: null, $studyYear, $semester, $academicYear, $uid]);
            log_activity($uid, $id ? 'subject_updated' : 'subject_created', $code);
            flash('success', 'Subject saved.'); redirect("$role/subjects.php");
        }
    }
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM subjects WHERE subject_id=?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; if ($edit && !$canManage($edit)) $edit = null; }
if ($edit && $edit['academic_year'] !== '' && !in_array($edit['academic_year'], $academicYears, true)) $academicYears[] = $edit['academic_year'];
$v = fn($k, $d = '') => e($_POST[$k] ?? $edit[$k] ?? $d);

$q = trim($_GET['q'] ?? ''); $like = "%$q%";
$filterYear = (int)($_GET['year_of_study'] ?? 0);
$filterSemester = (int)($_GET['semester'] ?? 0);
$filterAcademicYear = (string)($_GET['academic_year'] ?? '');
if (!in_array($filterYear, [1, 2, 3, 4, 5, 6], true)) $filterYear = 0;
if (!in_array($filterSemester, [1, 2, 3], true)) $filterSemester = 0;
if ($filterAcademicYear !== '' && $filterAcademicYear !== 'unspecified' && !in_array($filterAcademicYear, $academicYears, true)) $filterAcademicYear = '';
$where = ['(s.subject_code LIKE ? OR s.subject_name LIKE ?)']; $params = [$like, $like];
if ($filterYear) { $where[] = 's.year_of_study=?'; $params[] = $filterYear; }
if ($filterSemester) { $where[] = 's.semester=?'; $params[] = $filterSemester; }
if ($filterAcademicYear === 'unspecified') $where[] = 's.academic_year=""';
elseif ($filterAcademicYear !== '') { $where[] = 's.academic_year=?'; $params[] = $filterAcademicYear; }
$whereSql = implode(' AND ', $where);
$cnt = $pdo->prepare("SELECT COUNT(*) FROM subjects s WHERE $whereSql"); $cnt->execute($params);
[$page, $pages, $off, $per] = paginate((int)$cnt->fetchColumn(), 10);
$l = $pdo->prepare("SELECT s.*, c.course_code, u.full_name creator, (SELECT COUNT(*) FROM questions WHERE subject_id=s.subject_id) qcount
  FROM subjects s LEFT JOIN courses c ON c.course_id=s.course_id LEFT JOIN users u ON u.user_id=s.created_by
  WHERE $whereSql ORDER BY s.subject_code, s.academic_year DESC, s.semester LIMIT $per OFFSET $off");
$l->execute($params); $rows = $l->fetchAll();
$pageTitle = 'Subjects'; include __DIR__ . '/../header.php';
?>
<h4 class="mb-3">Subjects</h4><?= render_flash() ?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= $edit ? 'Edit subject' : 'Add subject' ?></div><div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 small"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="subject_id" value="<?= (int)($edit['subject_id'] ?? $_POST['subject_id'] ?? 0) ?>">
      <div class="mb-2"><label class="form-label small">Code</label><input name="subject_code" class="form-control" value="<?= $v('subject_code') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Name</label><input name="subject_name" class="form-control" value="<?= $v('subject_name') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Year of study</label><select name="year_of_study" class="form-select" required><option value="">Select...</option>
        <?php for ($year = 1; $year <= 6; $year++) echo '<option value="' . $year . '"' . ((int)($_POST['year_of_study'] ?? $edit['year_of_study'] ?? 0) === $year ? ' selected' : '') . '>Year ' . $year . '</option>'; ?>
      </select></div>
      <div class="mb-2"><label class="form-label small">Semester</label><select name="semester" class="form-select" required><option value="">Select...</option>
        <?php foreach ([1, 2, 3] as $term) echo '<option value="' . $term . '"' . ((int)($_POST['semester'] ?? $edit['semester'] ?? 0) === $term ? ' selected' : '') . '>Semester ' . $term . '</option>'; ?>
      </select></div>
      <div class="mb-2"><label class="form-label small">Academic year</label><select name="academic_year" class="form-select" required><option value="">Select academic year...</option>
        <?php $selectedAcademicYear = $_POST['academic_year'] ?? (($edit['academic_year'] ?? '') ?: date('Y') . '/' . (date('Y') + 1)); foreach ($academicYears as $year) echo '<option value="' . e($year) . '"' . ($selectedAcademicYear === $year ? ' selected' : '') . '>' . e($year) . '</option>'; ?>
      </select></div>
      <div class="mb-3"><label class="form-label small">Course (optional)</label><select name="course_id" class="form-select"><option value="0">-</option>
        <?php foreach ($courses as $c) echo '<option value="' . (int)$c['course_id'] . '"' . ((int)($_POST['course_id'] ?? $edit['course_id'] ?? 0) === (int)$c['course_id'] ? ' selected' : '') . '>' . e($c['course_code']) . '</option>'; ?></select></div>
      <button class="btn btn-navy">Save</button><?php if ($edit): ?> <a class="btn btn-outline-secondary" href="subjects.php">Cancel</a><?php endif; ?>
    </form></div></div></div>
  <div class="col-lg-8"><div class="card"><div class="card-body">
    <form class="row g-2 mb-3">
      <div class="col-md-3"><input name="q" class="form-control" placeholder="Search subjects" value="<?= e($q) ?>"></div>
      <div class="col-md-2"><select name="year_of_study" class="form-select"><option value="0">All years</option><?php for ($year = 1; $year <= 6; $year++) echo '<option value="' . $year . '"' . ($filterYear === $year ? ' selected' : '') . '>Year ' . $year . '</option>'; ?></select></div>
      <div class="col-md-2"><select name="semester" class="form-select"><option value="0">All semesters</option><?php foreach ([1, 2, 3] as $term) echo '<option value="' . $term . '"' . ($filterSemester === $term ? ' selected' : '') . '>Semester ' . $term . '</option>'; ?></select></div>
      <div class="col-md-3"><select name="academic_year" class="form-select"><option value="">All academic years</option><option value="unspecified" <?= $filterAcademicYear === 'unspecified' ? 'selected' : '' ?>>Not specified</option>
        <?php foreach ($academicYears as $year) echo '<option value="' . e($year) . '"' . ($filterAcademicYear === $year ? ' selected' : '') . '>' . e($year) . '</option>'; ?>
      </select></div>
      <div class="col-md-2"><button class="btn btn-navy w-100">Filter</button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle small"><thead><tr><th>Code</th><th>Name</th><th>Course</th><th>Year</th><th>Semester</th><th>Academic year</th><th>Questions</th><th>Created by</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= e($r['subject_code']) ?></td><td><?= e($r['subject_name']) ?></td><td><?= e($r['course_code']) ?></td>
      <td><?= $r['year_of_study'] ? (int)$r['year_of_study'] : 'Not specified' ?></td><td><?= $r['semester'] ? (int)$r['semester'] : 'Not specified' ?></td><td><?= e($r['academic_year'] ?: 'Not specified') ?></td>
      <td><?= (int)$r['qcount'] ?></td><td><?= e($r['creator']) ?></td>
      <td class="text-nowrap"><?php if ($canManage($r)): ?><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$r['subject_id'] ?>"><i class="bi bi-pencil"></i></a>
        <?= post_button('delete', ['subject_id' => $r['subject_id']], '<i class="bi bi-trash"></i>', 'btn-outline-danger', 'Delete this subject?') ?><?php endif; ?></td></tr>
    <?php endforeach; if (!$rows) echo '<tr><td colspan="9" class="text-center text-muted">No subjects.</td></tr>'; ?></tbody></table></div><?= pager($page, $pages) ?>
  </div></div></div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>

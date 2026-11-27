<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('admin');
require_once __DIR__ . '/../includes/crud_helpers.php';
$pdo = db(); $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $act = post('action');
    if ($act === 'delete') {
        $id = (int)post('course_id');
        $used = $pdo->prepare('SELECT (SELECT COUNT(*) FROM students WHERE course_id=?) + (SELECT COUNT(*) FROM subjects WHERE course_id=?)');
        $used->execute([$id, $id]);
        if ($used->fetchColumn() > 0) flash('error', 'Cannot delete: students or subjects use this course.');
        else { $pdo->prepare('DELETE FROM courses WHERE course_id=?')->execute([$id]); log_activity((int)$_SESSION['user_id'], 'course_deleted', "id $id"); flash('success', 'Course deleted.'); }
        redirect('admin/courses.php');
    }
    if ($act === 'save') {
        $id = (int)post('course_id'); $code = strtoupper(post('course_code')); $name = post('course_name');
        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $code)) $errors[] = 'Course code must be 2-20 letters/digits.';
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) $errors[] = 'Enter the course name.';
        if (!$errors) {
            $d = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE course_code=? AND course_id<>?'); $d->execute([$code, $id]);
            if ($d->fetchColumn()) $errors[] = 'Course code already exists.';
        }
        if (!$errors) {
            if ($id) $pdo->prepare('UPDATE courses SET course_code=?, course_name=? WHERE course_id=?')->execute([$code, $name, $id]);
            else $pdo->prepare('INSERT INTO courses (course_code, course_name) VALUES (?,?)')->execute([$code, $name]);
            log_activity((int)$_SESSION['user_id'], $id ? 'course_updated' : 'course_created', $code);
            flash('success', 'Course saved.'); redirect('admin/courses.php');
        }
    }
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM courses WHERE course_id=?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$v = fn($k) => e($_POST[$k] ?? $edit[$k] ?? '');
$rows = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.course_id=c.course_id) students FROM courses c ORDER BY course_code')->fetchAll();
$pageTitle = 'Courses'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Courses / Programmes</h4><?= render_flash() ?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= $edit ? 'Edit course' : 'Add course' ?></div><div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 small"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="course_id" value="<?= (int)($edit['course_id'] ?? $_POST['course_id'] ?? 0) ?>">
      <div class="mb-2"><label class="form-label small">Code</label><input name="course_code" class="form-control" value="<?= $v('course_code') ?>" required></div>
      <div class="mb-3"><label class="form-label small">Name</label><input name="course_name" class="form-control" value="<?= $v('course_name') ?>" required></div>
      <button class="btn btn-navy">Save</button><?php if ($edit): ?> <a class="btn btn-outline-secondary" href="courses.php">Cancel</a><?php endif; ?>
    </form></div></div></div>
  <div class="col-lg-8"><div class="card"><div class="card-body"><table class="table align-middle small">
    <thead><tr><th>Code</th><th>Name</th><th>Students</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= e($r['course_code']) ?></td><td><?= e($r['course_name']) ?></td><td><?= (int)$r['students'] ?></td>
      <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$r['course_id'] ?>"><i class="bi bi-pencil"></i></a>
      <?= post_button('delete', ['course_id' => $r['course_id']], '<i class="bi bi-trash"></i>', 'btn-outline-danger', 'Delete this course?') ?></td></tr>
    <?php endforeach; ?></tbody></table></div></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

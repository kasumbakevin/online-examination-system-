<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('admin');
require_once __DIR__ . '/../includes/crud_helpers.php';
$pdo = db(); $errors = [];
$academicYears = academic_year_options();
$courses = $pdo->query('SELECT course_id, course_code, course_name FROM courses ORDER BY course_code')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $act = post('action');
    if ($act === 'toggle') {
        $pdo->prepare('UPDATE users SET status = IF(status="active","inactive","active") WHERE user_id = ? AND role = "student"')->execute([(int)post('user_id')]);
        log_activity((int)$_SESSION['user_id'], 'student_status_toggled', 'user_id ' . (int)post('user_id'));
        flash('success', 'Student status updated.'); redirect('admin/students.php');
    }
    if ($act === 'delete') {
        $sid = (int)post('student_id');
        $s = $pdo->prepare('SELECT user_id, profile_photo_path, pending_photo_path FROM students WHERE student_id = ?');
        $s->execute([$sid]); $student = $s->fetch();
        if (!$student) {
            flash('error', 'Student not found.');
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM students WHERE student_id = ?')->execute([$sid]);
                $pdo->prepare('DELETE FROM users WHERE user_id = ? AND role = "student"')->execute([(int)$student['user_id']]);
                $pdo->commit();
                delete_student_photo($student['profile_photo_path']);
                delete_student_photo($student['pending_photo_path']);
                log_activity((int)$_SESSION['user_id'], 'student_deleted', 'student_id ' . $sid);
                flash('success', 'Student deleted.');
            } catch (PDOException $ex) {
                $pdo->rollBack(); error_log($ex->getMessage());
                flash('error', 'Could not delete the student.');
            }
        }
        redirect('admin/students.php');
    }
    if (in_array($act, ['photo_approve', 'photo_reject'], true)) {
        $sid = (int)post('student_id');
        $s = $pdo->prepare('SELECT profile_photo_path, pending_photo_path FROM students WHERE student_id=?');
        $s->execute([$sid]); $photo = $s->fetch();
        if (!$photo || !$photo['pending_photo_path']) {
            flash('error', 'There is no pending passport photo to review.');
        } elseif ($act === 'photo_approve') {
            $u = $pdo->prepare('UPDATE students SET profile_photo_path=?, pending_photo_path=NULL WHERE student_id=? AND pending_photo_path=?');
            $u->execute([$photo['pending_photo_path'], $sid, $photo['pending_photo_path']]);
            if ($u->rowCount()) {
                if ($photo['profile_photo_path'] !== $photo['pending_photo_path']) delete_student_photo($photo['profile_photo_path']);
                log_activity((int)$_SESSION['user_id'], 'student_photo_approved', 'student_id ' . $sid);
                flash('success', 'Passport photo approved and now visible on the student profile.');
            } else flash('warning', 'The pending photo changed before it could be approved. Refresh and review it again.');
        } else {
            $u = $pdo->prepare('UPDATE students SET pending_photo_path=NULL WHERE student_id=? AND pending_photo_path=?');
            $u->execute([$sid, $photo['pending_photo_path']]);
            if ($u->rowCount()) {
                delete_student_photo($photo['pending_photo_path']);
                log_activity((int)$_SESSION['user_id'], 'student_photo_rejected', 'student_id ' . $sid);
                flash('success', 'Pending passport photo rejected.');
            } else flash('warning', 'The pending photo changed before it could be rejected. Refresh and review it again.');
        }
        redirect('admin/students.php');
    }
    if ($act === 'save') {
        $sid = (int)post('student_id'); $uid = 0;
        if ($sid) {
            $s = $pdo->prepare('SELECT user_id, academic_year FROM students WHERE student_id = ?'); $s->execute([$sid]); $existingStudent = $s->fetch();
            $uid = (int)($existingStudent['user_id'] ?? 0);
            if (!$uid) $errors[] = 'Student not found.';
            elseif ($existingStudent['academic_year'] !== '' && !in_array($existingStudent['academic_year'], $academicYears, true)) $academicYears[] = $existingStudent['academic_year'];
        }
        $reg = strtoupper(post('registration_number')); $name = post('full_name'); $email = strtolower(post('email'));
        $gender = post('gender'); $course = (int)post('course_id'); $year = (int)post('year_of_study');
        $semester = (int)post('semester'); $academicYear = post('academic_year'); $pass = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Z0-9\/\-]{4,30}$/', $reg)) $errors[] = 'Invalid registration number.';
        if (mb_strlen($name) < 3) $errors[] = 'Enter the full name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if ($gender !== '' && !in_array($gender, ['Male','Female','Other'], true)) $errors[] = 'Invalid gender.';
        if (!in_array($course, array_column($courses, 'course_id'))) $errors[] = 'Select a course.';
        if ($year < 1 || $year > 6) $errors[] = 'Year must be 1-6.';
        if (!in_array($semester, [1, 2, 3], true)) $errors[] = 'Select semester 1, 2 or 3.';
        if (!in_array($academicYear, $academicYears, true)) $errors[] = 'Select an academic year.';
        if (($sid === 0 || $pass !== '') && !valid_password($pass)) $errors[] = 'Password must be 8+ characters with letters and numbers.';
        if (!$errors) {
            $d = $pdo->prepare('SELECT (SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?) e, (SELECT COUNT(*) FROM students WHERE registration_number = ? AND student_id <> ?) r');
            $d->execute([$email, $uid, $reg, $sid]); $d = $d->fetch();
            if ($d['e']) $errors[] = 'Email already in use.';
            if ($d['r']) $errors[] = 'Registration number already in use.';
        }
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                if ($sid) {
                    $pdo->prepare('UPDATE users SET full_name=?, email=? WHERE user_id=?')->execute([$name, $email, $uid]);
                    if ($pass !== '') $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
                    $pdo->prepare('UPDATE students SET registration_number=?, gender=?, course_id=?, year_of_study=?, semester=?, academic_year=? WHERE student_id=?')->execute([$reg, $gender ?: null, $course, $year, $semester, $academicYear, $sid]);
                } else {
                    $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,"student")')->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                    $uid = (int)$pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO students (user_id,registration_number,gender,course_id,year_of_study,semester,academic_year) VALUES (?,?,?,?,?,?,?)')->execute([$uid, $reg, $gender ?: null, $course, $year, $semester, $academicYear]);
                }
                $pdo->commit();
                log_activity((int)$_SESSION['user_id'], $sid ? 'student_updated' : 'student_created', $reg);
                flash('success', 'Student saved.'); redirect('admin/students.php');
            } catch (PDOException $ex) { $pdo->rollBack(); error_log($ex->getMessage()); $errors[] = 'Could not save the student.'; }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT s.*, u.full_name, u.email FROM students s JOIN users u ON u.user_id = s.user_id WHERE s.student_id = ?');
    $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null;
}
if ($edit && $edit['academic_year'] !== '' && !in_array($edit['academic_year'], $academicYears, true)) $academicYears[] = $edit['academic_year'];
$v = fn($k) => e($_POST[$k] ?? $edit[$k] ?? '');

$q = trim($_GET['q'] ?? ''); $like = "%$q%";
$cnt = $pdo->prepare('SELECT COUNT(*) FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.role="student" AND (u.full_name LIKE ? OR u.email LIKE ? OR s.registration_number LIKE ?)');
$cnt->execute([$like, $like, $like]);
[$page, $pages, $off, $per] = paginate((int)$cnt->fetchColumn(), 10);
$list = $pdo->prepare("SELECT s.student_id, s.registration_number, s.year_of_study, s.semester, s.academic_year,
  s.profile_photo_path, s.pending_photo_path, u.user_id, u.full_name, u.email, u.status, c.course_code
  FROM students s JOIN users u ON u.user_id=s.user_id JOIN courses c ON c.course_id=s.course_id
  WHERE u.role='student' AND (u.full_name LIKE ? OR u.email LIKE ? OR s.registration_number LIKE ?) ORDER BY s.student_id DESC LIMIT $per OFFSET $off");
$list->execute([$like, $like, $like]); $rows = $list->fetchAll();

$pageTitle = 'Students'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Student Management</h4><?= render_flash() ?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= $edit ? 'Edit student' : 'Register student' ?></div><div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 small"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
    <form method="post" data-loading novalidate><?= csrf_field() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="student_id" value="<?= (int)($edit['student_id'] ?? $_POST['student_id'] ?? 0) ?>">
      <div class="mb-2"><label class="form-label small">Registration no.</label><input name="registration_number" class="form-control" value="<?= $v('registration_number') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Full name</label><input name="full_name" class="form-control" value="<?= $v('full_name') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" value="<?= $v('email') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Gender</label><select name="gender" class="form-select"><option value="">-</option>
        <?php foreach (['Male','Female','Other'] as $g) echo '<option' . (($_POST['gender'] ?? $edit['gender'] ?? '') === $g ? ' selected' : '') . '>' . $g . '</option>'; ?></select></div>
      <div class="mb-2"><label class="form-label small">Course</label><select name="course_id" class="form-select" required><option value="">Select...</option>
        <?php foreach ($courses as $c) echo '<option value="' . (int)$c['course_id'] . '"' . ((int)($_POST['course_id'] ?? $edit['course_id'] ?? 0) === (int)$c['course_id'] ? ' selected' : '') . '>' . e($c['course_code']) . '</option>'; ?></select></div>
      <div class="mb-2"><label class="form-label small">Year of study</label><input type="number" min="1" max="6" name="year_of_study" class="form-control" value="<?= $v('year_of_study') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Semester</label><select name="semester" class="form-select" required><option value="">Select...</option>
        <?php foreach ([1, 2, 3] as $term) echo '<option value="' . $term . '"' . ((int)($_POST['semester'] ?? $edit['semester'] ?? 0) === $term ? ' selected' : '') . '>Semester ' . $term . '</option>'; ?>
      </select></div>
      <div class="mb-2"><label class="form-label small">Academic year</label><select name="academic_year" class="form-select" required><option value="">Select academic year...</option>
        <?php $selectedAcademicYear = $_POST['academic_year'] ?? (($edit['academic_year'] ?? '') ?: date('Y') . '/' . (date('Y') + 1)); foreach ($academicYears as $academicYearOption) echo '<option value="' . e($academicYearOption) . '"' . ($selectedAcademicYear === $academicYearOption ? ' selected' : '') . '>' . e($academicYearOption) . '</option>'; ?>
      </select></div>
      <div class="mb-3"><label class="form-label small">Password <?= $edit ? '<span class="text-muted">(leave blank to keep)</span>' : '' ?></label><input type="password" name="password" class="form-control" <?= $edit ? '' : 'required' ?>></div>
      <button class="btn btn-navy" type="submit">Save</button>
      <?php if ($edit): ?><a class="btn btn-outline-secondary" href="students.php">Cancel</a><?php endif; ?>
    </form></div></div></div>
  <div class="col-lg-8"><div class="card"><div class="card-body">
    <form class="row g-2 mb-3"><div class="col"><input name="q" class="form-control" placeholder="Search name, email or reg. no." value="<?= e($q) ?>"></div><div class="col-auto"><button class="btn btn-navy">Search</button></div></form>
    <div class="table-responsive"><table class="table table-hover align-middle small">
      <thead><tr><th>Reg. no.</th><th>Name</th><th>Course</th><th>Year</th><th>Semester</th><th>Academic year</th><th>Passport photo</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $r): ?><tr>
        <td><?= e($r['registration_number']) ?></td><td><?= e($r['full_name']) ?><div class="text-muted"><?= e($r['email']) ?></div></td>
        <td><?= e($r['course_code']) ?></td><td><?= (int)$r['year_of_study'] ?></td><td><?= $r['semester'] ? (int)$r['semester'] : 'Not specified' ?></td><td><?= e($r['academic_year'] ?: 'Not specified') ?></td>
        <td><?php if ($r['pending_photo_path']): ?>
          <div class="d-flex align-items-center gap-2"><img class="passport-thumb" src="<?= url('student/photo.php?student_id=' . (int)$r['student_id'] . '&pending=1&v=' . rawurlencode($r['pending_photo_path'])) ?>" alt="Pending passport photo">
            <div><span class="badge text-bg-warning">Pending</span><div class="mt-1 text-nowrap">
              <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="photo_approve"><input type="hidden" name="student_id" value="<?= (int)$r['student_id'] ?>"><button class="btn btn-sm btn-success" type="submit">Approve</button></form>
              <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="photo_reject"><input type="hidden" name="student_id" value="<?= (int)$r['student_id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
            </div></div></div>
          <?php elseif ($r['profile_photo_path']): ?><img class="passport-thumb" src="<?= url('student/photo.php?student_id=' . (int)$r['student_id'] . '&v=' . rawurlencode($r['profile_photo_path'])) ?>" alt="Approved passport photo"><span class="badge text-bg-success ms-1">Approved</span>
          <?php else: ?><span class="text-muted">Not uploaded</span><?php endif; ?></td>
        <td><span class="badge bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($r['status']) ?></span></td>
        <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$r['student_id'] ?>"><i class="bi bi-pencil"></i></a>
          <?= post_button('toggle', ['user_id' => $r['user_id']], $r['status'] === 'active' ? 'Deactivate' : 'Activate', 'btn-outline-secondary', 'Change this account status?') ?>
          <?= post_button('delete', ['student_id' => $r['student_id']], '<i class="bi bi-trash"></i>', 'btn-outline-danger', 'Delete this student and all their exam records? This cannot be undone.') ?></td>
      </tr><?php endforeach; if (!$rows) echo '<tr><td colspan="9" class="text-center text-muted">No students found.</td></tr>'; ?>
      </tbody></table></div><?= pager($page, $pages) ?>
  </div></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

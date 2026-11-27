<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('admin');
require_once __DIR__ . '/../includes/crud_helpers.php';

$pdo = db(); $errors = [];
$roles = ['admin' => 'Administrator', 'examiner' => 'Examiner', 'student' => 'Student'];
$courses = $pdo->query('SELECT course_id, course_code FROM courses ORDER BY course_code')->fetchAll();
$academicYears = academic_year_options();
$editId = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') $editId = (int)($_POST['user_id'] ?? 0);
$editUser = null; $studentProfile = null; $examinerProfile = null;
if ($editId) {
    $s = $pdo->prepare('SELECT user_id, full_name, email, role, status, last_login FROM users WHERE user_id=?');
    $s->execute([$editId]); $editUser = $s->fetch() ?: null;
    if ($editUser) {
        $s = $pdo->prepare('SELECT * FROM students WHERE user_id=?'); $s->execute([$editId]); $studentProfile = $s->fetch() ?: null;
        $s = $pdo->prepare('SELECT * FROM examiners WHERE user_id=?'); $s->execute([$editId]); $examinerProfile = $s->fetch() ?: null;
        if ($studentProfile && $studentProfile['academic_year'] !== '' && !in_array($studentProfile['academic_year'], $academicYears, true)) {
            $academicYears[] = $studentProfile['academic_year'];
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $errors[] = 'User not found.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $uid = $editId;
    $name = post('full_name'); $email = strtolower(post('email')); $role = post('role');
    $password = (string)($_POST['password'] ?? '');
    $reg = strtoupper(post('registration_number')); $gender = post('gender');
    $courseId = (int)post('course_id'); $year = (int)post('year_of_study');
    $semester = (int)post('semester'); $academicYear = post('academic_year');
    $staffNumber = strtoupper(post('staff_number')); $department = post('department');

    if (mb_strlen($name) < 3 || mb_strlen($name) > 120) $errors[] = 'Enter a name between 3 and 120 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if (!isset($roles[$role])) $errors[] = 'Select a valid role.';
    if ((!$uid || $password !== '') && !valid_password($password)) $errors[] = 'Password must be 8+ characters with letters and numbers.';
    if ($uid === (int)$_SESSION['user_id'] && $role !== 'admin') $errors[] = 'You cannot change your own administrator role.';

    if ($role === 'student') {
        if (!preg_match('/^[A-Z0-9\/\-]{4,30}$/', $reg)) $errors[] = 'Enter a valid student registration number.';
        if ($gender !== '' && !in_array($gender, ['Male', 'Female', 'Other'], true)) $errors[] = 'Select a valid gender.';
        if (!in_array($courseId, array_map('intval', array_column($courses, 'course_id')), true)) $errors[] = 'Select a course.';
        if ($year < 1 || $year > 6) $errors[] = 'Year of study must be 1-6.';
        if (!in_array($semester, [1, 2, 3], true)) $errors[] = 'Select semester 1, 2 or 3.';
        if (!in_array($academicYear, $academicYears, true)) $errors[] = 'Select an academic year.';
    } elseif ($role === 'examiner') {
        if (!preg_match('/^[A-Z0-9\/\-]{3,30}$/', $staffNumber)) $errors[] = 'Enter a valid examiner staff number.';
        if (mb_strlen($department) > 100) $errors[] = 'Department cannot exceed 100 characters.';
    }

    if (!$errors) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email=? AND user_id<>?');
        $s->execute([$email, $uid]); if ((int)$s->fetchColumn()) $errors[] = 'Email address is already in use.';
    }
    if (!$errors && $role === 'student') {
        $studentId = (int)($studentProfile['student_id'] ?? 0);
        $s = $pdo->prepare('SELECT COUNT(*) FROM students WHERE registration_number=? AND student_id<>?');
        $s->execute([$reg, $studentId]); if ((int)$s->fetchColumn()) $errors[] = 'Registration number is already in use.';
    }
    if (!$errors && $role === 'examiner') {
        $examinerId = (int)($examinerProfile['examiner_id'] ?? 0);
        $s = $pdo->prepare('SELECT COUNT(*) FROM examiners WHERE staff_number=? AND examiner_id<>?');
        $s->execute([$staffNumber, $examinerId]); if ((int)$s->fetchColumn()) $errors[] = 'Staff number is already in use.';
    }

    if (!$errors) {
        $pendingPhotoToDelete = null;
        try {
            $pdo->beginTransaction();
            if ($uid) {
                $pdo->prepare('UPDATE users SET full_name=?, email=?, role=? WHERE user_id=?')->execute([$name, $email, $role, $uid]);
                if ($password !== '') $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $uid]);
            } else {
                $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?,?,?,?)')
                    ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                $uid = (int)$pdo->lastInsertId();
            }

            if ($role === 'student') {
                if ($studentProfile) {
                    $pdo->prepare('UPDATE students SET registration_number=?, gender=?, course_id=?, year_of_study=?, semester=?, academic_year=? WHERE student_id=?')
                        ->execute([$reg, $gender ?: null, $courseId, $year, $semester, $academicYear, $studentProfile['student_id']]);
                } else {
                    $pdo->prepare('INSERT INTO students (user_id, registration_number, gender, course_id, year_of_study, semester, academic_year) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$uid, $reg, $gender ?: null, $courseId, $year, $semester, $academicYear]);
                }
            } elseif ($role === 'examiner') {
                if ($examinerProfile) {
                    $pdo->prepare('UPDATE examiners SET staff_number=?, department=? WHERE examiner_id=?')
                        ->execute([$staffNumber, $department ?: null, $examinerProfile['examiner_id']]);
                } else {
                    $pdo->prepare('INSERT INTO examiners (user_id, staff_number, department) VALUES (?,?,?)')
                        ->execute([$uid, $staffNumber, $department ?: null]);
                }
            }

            if ($role !== 'student' && $studentProfile && !empty($studentProfile['pending_photo_path'])) {
                $pendingPhotoToDelete = $studentProfile['pending_photo_path'];
                $pdo->prepare('UPDATE students SET pending_photo_path=NULL WHERE student_id=?')->execute([$studentProfile['student_id']]);
            }
            $pdo->commit();
            if ($pendingPhotoToDelete) delete_student_photo($pendingPhotoToDelete);
            log_activity((int)$_SESSION['user_id'], $editUser ? 'user_updated' : 'user_created', 'user_id ' . $uid . ', role ' . $role);
            flash('success', $editUser ? 'User updated.' : 'User created.');
            redirect('admin/users.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($ex->getMessage());
            $errors[] = 'Could not save this user. Check that the supplied identifiers are unique.';
        }
    }
}

$value = fn($key, $default = '') => e($_POST[$key] ?? $editUser[$key] ?? $default);
$studentValue = fn($key, $default = '') => e($_POST[$key] ?? $studentProfile[$key] ?? $default);
$examinerValue = fn($key, $default = '') => e($_POST[$key] ?? $examinerProfile[$key] ?? $default);
$selectedRole = $_POST['role'] ?? $editUser['role'] ?? '';
$search = trim($_GET['q'] ?? ''); $like = '%' . $search . '%';
$countQuery = $pdo->prepare('SELECT COUNT(*) FROM users WHERE full_name LIKE ? OR email LIKE ?');
$countQuery->execute([$like, $like]);
[$page, $pages, $offset, $perPage] = paginate((int)$countQuery->fetchColumn(), 15);
$list = $pdo->prepare("SELECT u.user_id, u.full_name, u.email, u.role, u.status, u.last_login,
        s.registration_number, x.staff_number
    FROM users u LEFT JOIN students s ON s.user_id=u.user_id LEFT JOIN examiners x ON x.user_id=u.user_id
    WHERE u.full_name LIKE ? OR u.email LIKE ?
    ORDER BY u.user_id DESC LIMIT $perPage OFFSET $offset");
$list->execute([$like, $like]); $users = $list->fetchAll();

$pageTitle = 'User Management'; include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">User Management</h4>
  <a class="btn btn-outline-secondary" href="users.php">Add another user</a></div><?= render_flash() ?>
<div class="alert alert-info small">Changing a user’s role preserves their existing student or examiner records so examination history remains intact. A profile is required before assigning the Student or Examiner role.</div>
<div class="row g-4">
  <div class="col-xl-4"><div class="card"><div class="card-header"><?= $editUser ? 'Edit user / change role' : 'Add user' ?></div><div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 small"><?php foreach (array_unique($errors) as $error) echo '<li>' . e($error) . '</li>'; ?></ul></div><?php endif; ?>
    <form method="post" data-loading novalidate><?= csrf_field() ?>
      <input type="hidden" name="user_id" value="<?= (int)$editId ?>">
      <div class="mb-2"><label class="form-label small">Full name</label><input name="full_name" class="form-control" value="<?= $value('full_name') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" value="<?= $value('email') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Role</label><select name="role" id="userRole" class="form-select" required>
        <option value="">Select role...</option><?php foreach ($roles as $key => $label) echo '<option value="' . e($key) . '"' . ($selectedRole === $key ? ' selected' : '') . '>' . e($label) . '</option>'; ?>
      </select></div>
      <div id="studentFields" class="role-fields border rounded p-3 mb-3" hidden>
        <h6 class="text-primary">Student profile</h6>
        <div class="mb-2"><label class="form-label small">Registration number</label><input name="registration_number" class="form-control" value="<?= $studentValue('registration_number') ?>"></div>
        <div class="mb-2"><label class="form-label small">Gender</label><select name="gender" class="form-select"><option value="">Prefer not to say</option>
          <?php foreach (['Male', 'Female', 'Other'] as $gender) echo '<option value="' . e($gender) . '"' . ($studentValue('gender') === $gender ? ' selected' : '') . '>' . e($gender) . '</option>'; ?>
        </select></div>
        <div class="mb-2"><label class="form-label small">Course</label><select name="course_id" class="form-select"><option value="">Select course...</option>
          <?php foreach ($courses as $course) echo '<option value="' . (int)$course['course_id'] . '"' . ((int)($_POST['course_id'] ?? $studentProfile['course_id'] ?? 0) === (int)$course['course_id'] ? ' selected' : '') . '>' . e($course['course_code']) . '</option>'; ?>
        </select></div>
        <div class="mb-2"><label class="form-label small">Year of study</label><input type="number" min="1" max="6" name="year_of_study" class="form-control" value="<?= $studentValue('year_of_study') ?>"></div>
        <div class="mb-2"><label class="form-label small">Semester</label><select name="semester" class="form-select"><option value="">Select...</option>
          <?php foreach ([1, 2, 3] as $term) echo '<option value="' . $term . '"' . ((int)($_POST['semester'] ?? $studentProfile['semester'] ?? 0) === $term ? ' selected' : '') . '>Semester ' . $term . '</option>'; ?>
        </select></div>
        <div><label class="form-label small">Academic year</label><select name="academic_year" class="form-select"><option value="">Select academic year...</option>
          <?php $selectedYear = $_POST['academic_year'] ?? (($studentProfile['academic_year'] ?? '') ?: date('Y') . '/' . (date('Y') + 1)); foreach ($academicYears as $academicYear) echo '<option value="' . e($academicYear) . '"' . ($selectedYear === $academicYear ? ' selected' : '') . '>' . e($academicYear) . '</option>'; ?>
        </select></div>
      </div>
      <div id="examinerFields" class="role-fields border rounded p-3 mb-3" hidden>
        <h6 class="text-primary">Examiner profile</h6>
        <div class="mb-2"><label class="form-label small">Staff number</label><input name="staff_number" class="form-control" value="<?= $examinerValue('staff_number') ?>"></div>
        <div><label class="form-label small">Department</label><input name="department" class="form-control" value="<?= $examinerValue('department') ?>"></div>
      </div>
      <div class="mb-3"><label class="form-label small">Password <?= $editUser ? '<span class="text-muted">(leave blank to keep current)</span>' : '' ?></label><input type="password" name="password" class="form-control" <?= $editUser ? '' : 'required' ?>></div>
      <button class="btn btn-navy" type="submit"><?= $editUser ? 'Save changes' : 'Create user' ?></button>
      <?php if ($editUser): ?><a class="btn btn-outline-secondary" href="users.php">Cancel</a><?php endif; ?>
    </form>
  </div></div></div>
  <div class="col-xl-8"><div class="card"><div class="card-body">
    <form class="row g-2 mb-3"><div class="col"><input name="q" class="form-control" placeholder="Search name or email" value="<?= e($search) ?>"></div><div class="col-auto"><button class="btn btn-navy">Search</button></div></form>
    <div class="table-responsive"><table class="table table-hover align-middle small">
      <thead><tr><th>User</th><th>Role</th><th>Role profile</th><th>Status</th><th>Last login</th><th></th></tr></thead><tbody>
      <?php foreach ($users as $user):
        $profileLabel = $user['role'] === 'student' ? ($user['registration_number'] ?: 'Student profile missing')
          : ($user['role'] === 'examiner' ? ($user['staff_number'] ?: 'Examiner profile missing') : 'Administrator');
      ?>
        <tr><td><?= e($user['full_name']) ?><div class="text-muted"><?= e($user['email']) ?></div></td>
          <td><span class="badge text-bg-primary"><?= e($roles[$user['role']] ?? $user['role']) ?></span></td>
          <td><?= e($profileLabel) ?></td>
          <td><span class="badge bg-<?= $user['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($user['status']) ?></span></td>
          <td><?= $user['last_login'] ? e(date('d M Y H:i', strtotime($user['last_login']))) : 'Never' ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="?id=<?= (int)$user['user_id'] ?>"><i class="bi bi-pencil"></i> Edit</a></td>
        </tr>
      <?php endforeach; if (!$users) echo '<tr><td colspan="6" class="text-center text-muted">No users found.</td></tr>'; ?>
      </tbody></table></div><?= pager($page, $pages) ?>
  </div></div></div>
</div>
<script>
const userRole = document.getElementById('userRole');
function updateRoleFields() {
  const student = userRole.value === 'student', examiner = userRole.value === 'examiner';
  document.getElementById('studentFields').hidden = !student;
  document.getElementById('examinerFields').hidden = !examiner;
  ['registration_number', 'course_id', 'year_of_study', 'semester', 'academic_year'].forEach(name => {
    document.querySelector('[name="' + name + '"]').required = student;
  });
  document.querySelector('[name="staff_number"]').required = examiner;
}
userRole.addEventListener('change', updateRoleFields); updateRoleFields();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>

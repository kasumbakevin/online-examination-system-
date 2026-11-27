<?php
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['role'])) redirect(dashboard_path($_SESSION['role']));

$courses = db()->query('SELECT course_id, course_code, course_name FROM courses ORDER BY course_name')->fetchAll();
$academicYears = academic_year_options();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $reg = strtoupper(post('registration_number')); $name = post('full_name'); $email = strtolower(post('email'));
    $gender = post('gender'); $course = (int)post('course_id'); $year = (int)post('year_of_study');
    $semester = (int)post('semester'); $academicYear = post('academic_year');
    $pass = (string)($_POST['password'] ?? ''); $pass2 = (string)($_POST['password2'] ?? '');

    if (!preg_match('/^[A-Z0-9\/\-]{4,30}$/', $reg)) $errors[] = 'Registration number must be 4-30 characters (letters, digits, / or -).';
    if (mb_strlen($name) < 3 || mb_strlen($name) > 120) $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($gender !== '' && !in_array($gender, ['Male', 'Female', 'Other'], true)) $errors[] = 'Invalid gender selection.';
    if (!in_array($course, array_column($courses, 'course_id'))) $errors[] = 'Select a course.';
    if ($year < 1 || $year > 6) $errors[] = 'Year of study must be between 1 and 6.';
    if (!in_array($semester, [1, 2, 3], true)) $errors[] = 'Select semester 1, 2 or 3.';
    if (!in_array($academicYear, $academicYears, true)) $errors[] = 'Select an academic year.';
    if (!valid_password($pass)) $errors[] = 'Password must be at least 8 characters with letters and numbers.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $pdo = db();
        $dup = $pdo->prepare('SELECT (SELECT COUNT(*) FROM users WHERE email = ?) AS e, (SELECT COUNT(*) FROM students WHERE registration_number = ?) AS r');
        $dup->execute([$email, $reg]); $d = $dup->fetch();
        if ($d['e']) $errors[] = 'That email address is already registered.';
        if ($d['r']) $errors[] = 'That registration number is already registered.';
    }
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?,?,?,"student")')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO students (user_id, registration_number, gender, course_id, year_of_study, semester, academic_year) VALUES (?,?,?,?,?,?,?)')
                ->execute([$uid, $reg, $gender ?: null, $course, $year, $semester, $academicYear]);
            $pdo->commit();
            log_activity($uid, 'register', 'Student registered: ' . $reg);
            flash('success', 'Registration successful. You can now log in.');
            redirect('auth/login.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            error_log($ex->getMessage());
            $errors[] = 'Registration failed. The email or registration number may already exist.';
        }
    }
}
$pageTitle = 'Student Registration'; $publicPage = true;
include __DIR__ . '/../includes/header.php';
$old = fn($k) => e($_POST[$k] ?? '');
?>
<div class="auth-wrap">
  <div class="card auth-card wide shadow">
    <div class="card-body p-4">
      <div class="d-flex align-items-center gap-3 mb-3">
        <img src="<?= url('assets/images/mru-logo.png') ?>" alt="Muteesa I Royal University" class="auth-logo">
        <div><h4 class="mb-1">Muteesa I Royal University</h4><p class="text-muted small mb-0">Student Registration</p></div>
      </div>
      <p class="text-muted small">Create your candidate account.</p>
      <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
      <form method="post" data-loading novalidate>
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Registration number</label><input name="registration_number" class="form-control" required value="<?= $old('registration_number') ?>"></div>
          <div class="col-md-6"><label class="form-label">Full name</label><input name="full_name" class="form-control" required value="<?= $old('full_name') ?>"></div>
          <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="<?= $old('email') ?>"></div>
          <div class="col-md-6"><label class="form-label">Gender <small class="text-muted">(optional)</small></label>
            <select name="gender" class="form-select"><option value="">Prefer not to say</option>
              <?php foreach (['Male', 'Female', 'Other'] as $g) echo '<option' . (($_POST['gender'] ?? '') === $g ? ' selected' : '') . '>' . $g . '</option>'; ?></select></div>
          <div class="col-md-6"><label class="form-label">Course / programme</label>
            <select name="course_id" class="form-select" required><option value="">Select...</option>
              <?php foreach ($courses as $c) echo '<option value="' . (int)$c['course_id'] . '"' . ((int)($_POST['course_id'] ?? 0) === (int)$c['course_id'] ? ' selected' : '') . '>' . e($c['course_code'] . ' - ' . $c['course_name']) . '</option>'; ?></select></div>
          <div class="col-md-3"><label class="form-label">Year of study</label><input type="number" min="1" max="6" name="year_of_study" class="form-control" required value="<?= $old('year_of_study') ?>"></div>
          <div class="col-md-3"><label class="form-label">Semester</label><select name="semester" class="form-select" required><option value="">Select...</option>
            <?php foreach ([1, 2, 3] as $term) echo '<option value="' . $term . '"' . ((int)($_POST['semester'] ?? 0) === $term ? ' selected' : '') . '>Semester ' . $term . '</option>'; ?>
          </select></div>
          <div class="col-md-4"><label class="form-label">Academic year</label><select name="academic_year" class="form-select" required><option value="">Select academic year...</option>
            <?php $selectedAcademicYear = $_POST['academic_year'] ?? date('Y') . '/' . (date('Y') + 1); foreach ($academicYears as $academicYearOption) echo '<option value="' . e($academicYearOption) . '"' . ($selectedAcademicYear === $academicYearOption ? ' selected' : '') . '>' . e($academicYearOption) . '</option>'; ?>
          </select></div>
          <div class="col-md-4"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
          <div class="col-md-4"><label class="form-label">Confirm password</label><input type="password" name="password2" class="form-control" required></div>
        </div>
        <button class="btn btn-navy w-100 mt-4" type="submit">Create account</button>
      </form>
      <p class="small mt-3 mb-0 text-center">Already registered? <a href="login.php">Log in</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

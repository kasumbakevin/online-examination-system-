<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
$stu = current_student(); $pdo = db(); $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name = post('full_name'); $gender = post('gender'); $new = (string)($_POST['new_password'] ?? ''); $cur = (string)($_POST['current_password'] ?? '');
    $photo = $_FILES['passport_photo'] ?? null; $photoFilename = null; $newPhotoPath = null;
    if (mb_strlen($name) < 3 || mb_strlen($name) > 120) $errors[] = 'Enter your full name.';
    if ($gender !== '' && !in_array($gender, ['Male', 'Female', 'Other'], true)) $errors[] = 'Invalid gender.';
    if ($new !== '') {
        $h = $pdo->prepare('SELECT password_hash FROM users WHERE user_id=?'); $h->execute([$_SESSION['user_id']]);
        if (!password_verify($cur, (string)$h->fetchColumn())) $errors[] = 'Current password is incorrect.';
        if (!valid_password($new)) $errors[] = 'New password must be 8+ characters with letters and numbers.';
    }
    if ($photo && $photo['error'] !== UPLOAD_ERR_NO_FILE) {
        if (!class_exists('finfo')) $errors[] = 'Image validation is unavailable. Contact the administrator.';
        elseif ($photo['error'] !== UPLOAD_ERR_OK) $errors[] = 'The photo upload failed. Please try again.';
        elseif ((int)$photo['size'] > 2 * 1024 * 1024) $errors[] = 'The photo must be 2 MB or smaller.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
            $image = getimagesize($photo['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!$image || !isset($extensions[$mime]) || $image['mime'] !== $mime) {
                $errors[] = 'Upload a valid JPG, PNG or WebP image.';
            } elseif ($image[0] > 6000 || $image[1] > 6000 || $image[0] * $image[1] > 20000000) {
                $errors[] = 'The photo dimensions are too large.';
            } else {
                $photoFilename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                if (!is_writable(student_photo_storage_dir())) $errors[] = 'Photo storage is unavailable. Contact the administrator.';
            }
        }
    }
    if (!$errors) {
        if ($photoFilename !== null) {
            $newPhotoPath = student_photo_file($photoFilename);
            if ($newPhotoPath === null || !move_uploaded_file($photo['tmp_name'], $newPhotoPath)) {
                $newPhotoPath = null;
                $errors[] = 'The photo could not be saved. Please try again.';
            }
        }
        if (!$errors) {
            try {
                $pdo->prepare('UPDATE users SET full_name=? WHERE user_id=?')->execute([$name, $_SESSION['user_id']]);
                $pdo->prepare('UPDATE students SET gender=? WHERE student_id=?')->execute([$gender ?: null, $stu['student_id']]);
                if ($newPhotoPath !== null) {
                    $pdo->prepare('UPDATE students SET pending_photo_path=? WHERE student_id=?')->execute([$photoFilename, $stu['student_id']]);
                }
                if ($new !== '') $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            } catch (PDOException $ex) {
                if ($newPhotoPath !== null) delete_student_photo($photoFilename);
                throw $ex;
            }
            if ($newPhotoPath !== null) delete_student_photo($stu['pending_photo_path'] ?? null);
            $_SESSION['full_name'] = $name; log_activity((int)$_SESSION['user_id'], 'profile_updated');
            flash('success', $newPhotoPath !== null
                ? 'Profile updated. Your passport photo is waiting for administrator approval.'
                : 'Profile updated.');
            redirect('student/profile.php');
        }
    }
}
$cn = $pdo->prepare('SELECT course_code, course_name FROM courses WHERE course_id=?'); $cn->execute([$stu['course_id']]); $course = $cn->fetch();
$pageTitle = 'My Profile'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">My Profile</h4><?= render_flash() ?>
<div class="row"><div class="col-lg-7"><div class="card"><div class="card-body">
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
  <div class="profile-photo-panel d-flex align-items-center gap-3 mb-4">
    <?php if (!empty($stu['profile_photo_path'])): ?>
      <img class="profile-photo" src="<?= url('student/photo.php?student_id=' . (int)$stu['student_id'] . '&v=' . rawurlencode($stu['profile_photo_path'])) ?>" alt="Approved passport photo">
    <?php else: ?>
      <div class="profile-photo-placeholder"><i class="bi bi-person"></i></div>
    <?php endif; ?>
    <div><h6 class="mb-1">Passport photo</h6>
      <?php if (!empty($stu['pending_photo_path'])): ?><span class="badge text-bg-warning">Photo awaiting admin approval</span>
      <?php elseif (!empty($stu['profile_photo_path'])): ?><span class="badge text-bg-success">Approved</span>
      <?php else: ?><span class="small text-muted">No approved photo yet</span><?php endif; ?>
    </div>
  </div>
  <form method="post" enctype="multipart/form-data" novalidate><?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Registration number</label><input class="form-control" value="<?= e($stu['registration_number']) ?>" disabled></div>
      <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" value="<?= e($stu['email']) ?>" disabled></div>
      <div class="col-md-8"><label class="form-label">Course</label><input class="form-control" value="<?= e($course['course_code'] . ' - ' . $course['course_name']) ?>" disabled></div>
      <div class="col-md-4"><label class="form-label">Year of study</label><input class="form-control" value="<?= (int)$stu['year_of_study'] ?>" disabled></div>
      <div class="col-md-4"><label class="form-label">Semester</label><input class="form-control" value="<?= $stu['semester'] ? (int)$stu['semester'] : 'Not specified' ?>" disabled></div>
      <div class="col-md-4"><label class="form-label">Academic year</label><input class="form-control" value="<?= e($stu['academic_year'] ?: 'Not specified') ?>" disabled></div>
      <div class="col-md-8"><label class="form-label">Full name</label><input name="full_name" class="form-control" value="<?= e($_POST['full_name'] ?? $stu['full_name']) ?>" required></div>
      <div class="col-md-4"><label class="form-label">Gender</label><select name="gender" class="form-select"><option value="">-</option>
        <?php foreach (['Male', 'Female', 'Other'] as $g) echo '<option' . (($_POST['gender'] ?? $stu['gender']) === $g ? ' selected' : '') . '>' . $g . '</option>'; ?></select></div>
      <div class="col-12"><label class="form-label">Upload a passport photo</label><input type="file" name="passport_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <div class="form-text">JPG, PNG or WebP, up to 2 MB. It will appear on your profile after administrator approval.</div></div>
      <div class="col-12"><hr><h6>Change password <small class="text-muted">(optional)</small></h6></div>
      <div class="col-md-6"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control"></div>
      <div class="col-md-6"><label class="form-label">New password</label><input type="password" name="new_password" class="form-control"></div>
    </div>
    <button class="btn btn-navy mt-3">Save changes</button>
  </form><p class="small text-muted mt-3 mb-0">To change your course, year or email, contact the administrator.</p>
</div></div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

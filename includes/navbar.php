<nav class="navbar navbar-dark bg-navy fixed-top px-3">
  <?php
  $navStudent = null;
  if (($_SESSION['role'] ?? '') === 'student') {
      $navPhotoQuery = db()->prepare('SELECT student_id, profile_photo_path FROM students WHERE user_id=?');
      $navPhotoQuery->execute([$_SESSION['user_id']]);
      $navStudent = $navPhotoQuery->fetch() ?: null;
  }
  ?>
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-sm btn-outline-light d-lg-none" id="sidebarToggle" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
    <a class="navbar-brand mb-0 fw-semibold d-flex align-items-center gap-2" href="<?= url(dashboard_path($_SESSION['role'])) ?>">
      <img src="<?= url('assets/images/mru-logo.png') ?>" alt="Muteesa I Royal University" class="mru-logo">
      <span>Muteesa I Royal University</span>
    </a>
  </div>
  <div class="text-white small d-flex align-items-center gap-3">
    <?php if (($_SESSION['role'] ?? '') === 'student' && $navStudent): ?>
      <a class="navbar-user" href="<?= url('student/profile.php') ?>">
        <?php if (!empty($navStudent['profile_photo_path'])): ?>
          <img class="navbar-avatar" src="<?= url('student/photo.php?student_id=' . (int)$navStudent['student_id'] . '&v=' . rawurlencode($navStudent['profile_photo_path'])) ?>" alt="Approved passport photo">
        <?php else: ?>
          <span class="navbar-avatar navbar-avatar-placeholder"><i class="bi bi-person"></i></span>
        <?php endif; ?>
        <span class="d-none d-sm-inline"><?= e($_SESSION['full_name']) ?> <span class="badge bg-light text-dark text-capitalize"><?= e($_SESSION['role']) ?></span></span>
      </a>
    <?php else: ?>
      <span class="d-none d-sm-inline"><i class="bi bi-person-circle me-1"></i><?= e($_SESSION['full_name']) ?> <span class="badge bg-light text-dark text-capitalize"><?= e($_SESSION['role']) ?></span></span>
    <?php endif; ?>
    <a class="btn btn-sm btn-outline-light" href="<?= url('auth/logout.php') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </div>
</nav>

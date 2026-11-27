<?php
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['role'])) redirect(dashboard_path($_SESSION['role']));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(post('email'));
    $pass  = (string)($_POST['password'] ?? '');
    // Basic brute-force throttle: 5 failures -> 2 minute lock per session
    if (($_SESSION['fails'] ?? 0) >= 5 && time() < ($_SESSION['lock_until'] ?? 0)) {
        $error = 'Too many failed attempts. Please wait two minutes and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        $st = db()->prepare('SELECT user_id, full_name, password_hash, role, status FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            if ($u['status'] !== 'active') {
                $error = 'This account is inactive. Contact the administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION = ['user_id' => (int)$u['user_id'], 'full_name' => $u['full_name'],
                             'role' => $u['role'], 'last_activity' => time()];
                db()->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')->execute([$u['user_id']]);
                log_activity((int)$u['user_id'], 'login', 'Successful login');
                redirect(dashboard_path($u['role']));
            }
        } else {
            $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
            if ($_SESSION['fails'] >= 5) $_SESSION['lock_until'] = time() + 120;
            log_activity($u['user_id'] ?? null, 'login_failed', 'Failed login for ' . $email);
            $error = 'Invalid email or password.';
        }
    }
}
$pageTitle = 'Login'; $publicPage = true;
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
  <div class="card auth-card shadow">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <img src="<?= url('assets/images/mru-logo.png') ?>" alt="Muteesa I Royal University" class="auth-logo">
        <h4 class="mt-2 mb-0"><?= e(setting('site_name', 'Muteesa I Royal University Examination Portal')) ?></h4>
        <small class="text-muted">Sign in to continue</small>
      </div>
      <?= render_flash() ?>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" data-loading novalidate>
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required autofocus value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required></div>
        <button class="btn btn-navy w-100" type="submit">Login</button>
      </form>
      <div class="mt-3 small text-center"><a href="forgot_password.php">Forgot password?</a></div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Password reset (localhost-friendly): no mail server on XAMPP, so the one-time reset link
 * is shown on screen. In production, email this link instead of displaying it.
 */
require_once __DIR__ . '/../includes/functions.php';
$link = ''; $msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(post('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $msg = 'Enter a valid email address.'; }
    else {
        $st = db()->prepare('SELECT user_id FROM users WHERE email = ? AND status = "active"');
        $st->execute([$email]); $u = $st->fetch();
        if ($u) {
            $token = bin2hex(random_bytes(32));
            db()->prepare('UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE user_id = ?')
                ->execute([hash('sha256', $token), $u['user_id']]);
            log_activity((int)$u['user_id'], 'password_reset_requested');
            $link = url('auth/reset_password.php?token=' . $token);
        }
        $msg = 'If that email exists, a reset link has been generated (valid 30 minutes).';
    }
}
$pageTitle = 'Forgot Password'; $publicPage = true;
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap"><div class="card auth-card shadow"><div class="card-body p-4">
  <div class="text-center mb-3"><img src="<?= url('assets/images/mru-logo.png') ?>" alt="Muteesa I Royal University" class="auth-logo"></div>
  <h4>Forgot password</h4>
  <?php if ($msg): ?><div class="alert alert-info"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($link): ?><div class="alert alert-warning small">Demo mode (no mail server): <a href="<?= e($link) ?>">open reset link</a></div><?php endif; ?>
  <form method="post" data-loading><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
    <button class="btn btn-navy w-100" type="submit">Generate reset link</button>
  </form>
  <p class="small mt-3 mb-0 text-center"><a href="login.php">Back to login</a></p>
</div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

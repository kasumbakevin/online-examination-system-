<?php
require_once __DIR__ . '/../includes/functions.php';
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$hash = hash('sha256', $token);
$st = db()->prepare('SELECT user_id FROM users WHERE reset_token = ? AND reset_expires > NOW()');
$st->execute([$hash]); $u = $st->fetch();
$error = '';
if (!$u) { flash('error', 'This reset link is invalid or has expired.'); redirect('auth/forgot_password.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $p = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['password2'] ?? '');
    if (!valid_password($p)) $error = 'Password must be at least 8 characters with letters and numbers.';
    elseif ($p !== $p2) $error = 'Passwords do not match.';
    else {
        db()->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE user_id = ?')
            ->execute([password_hash($p, PASSWORD_DEFAULT), $u['user_id']]);
        log_activity((int)$u['user_id'], 'password_reset_completed');
        flash('success', 'Password updated. Please log in.');
        redirect('auth/login.php');
    }
}
$pageTitle = 'Reset Password'; $publicPage = true;
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap"><div class="card auth-card shadow"><div class="card-body p-4">
  <div class="text-center mb-3"><img src="<?= url('assets/images/mru-logo.png') ?>" alt="Muteesa I Royal University" class="auth-logo"></div>
  <h4>Set a new password</h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post" data-loading><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="mb-3"><label class="form-label">New password</label><input type="password" name="password" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" name="password2" class="form-control" required></div>
    <button class="btn btn-navy w-100" type="submit">Update password</button>
  </form>
</div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

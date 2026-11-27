<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('admin');
$pdo = db(); $uid = (int)$_SESSION['user_id']; $errors = [];
$keys = ['site_name', 'session_timeout_minutes', 'default_pass_mark', 'grade_A', 'grade_B', 'grade_C', 'grade_D', 'recording_retention_days'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $v = []; foreach ($keys as $k) $v[$k] = post($k);
    if (mb_strlen($v['site_name']) < 3 || mb_strlen($v['site_name']) > 100) $errors[] = 'Site name must be 3-100 characters.';
    if (!ctype_digit($v['session_timeout_minutes']) || $v['session_timeout_minutes'] < 5 || $v['session_timeout_minutes'] > 240) $errors[] = 'Session timeout must be 5-240 minutes.';
    if (!ctype_digit($v['recording_retention_days']) || $v['recording_retention_days'] > 3650) $errors[] = 'Recording retention must be 0-3650 days (0 disables automatic cleanup).';
    foreach (['default_pass_mark', 'grade_A', 'grade_B', 'grade_C', 'grade_D'] as $k) if (!is_numeric($v[$k]) || $v[$k] < 0 || $v[$k] > 100) $errors[] = "$k must be between 0 and 100.";
    if (!$errors && !($v['grade_A'] > $v['grade_B'] && $v['grade_B'] > $v['grade_C'] && $v['grade_C'] > $v['grade_D'])) $errors[] = 'Grade boundaries must descend: A > B > C > D.';
    if (!$errors) {
        $up = $pdo->prepare('UPDATE system_settings SET setting_value=? WHERE setting_key=?');
        foreach ($keys as $k) $up->execute([$v[$k], $k]);
        log_activity($uid, 'settings_updated'); flash('success', 'Settings saved.'); redirect('admin/settings.php');
    }
}
$cur = $pdo->query('SELECT setting_key, setting_value, description FROM system_settings')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$val = fn($k) => e($_POST[$k] ?? $cur[$k]['setting_value'] ?? '');
$pageTitle = 'System Settings'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">System Settings</h4><?= render_flash() ?>
<div class="row"><div class="col-lg-7"><div class="card"><div class="card-body">
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
  <form method="post" novalidate><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">System name</label><input name="site_name" class="form-control" value="<?= $val('site_name') ?>"></div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label class="form-label">Session timeout (minutes)</label><input type="number" name="session_timeout_minutes" class="form-control" value="<?= $val('session_timeout_minutes') ?>"></div>
      <div class="col-md-6"><label class="form-label">Default pass mark (%)</label><input type="number" step="0.5" name="default_pass_mark" class="form-control" value="<?= $val('default_pass_mark') ?>"></div></div>
    <div class="mb-3"><label class="form-label">Recording retention (days)</label><input type="number" min="0" max="3650" name="recording_retention_days" class="form-control" value="<?= $val('recording_retention_days') ?>">
      <div class="form-text">Old recordings are deleted automatically when a new exam recording starts. Set to 0 to disable cleanup.</div></div>
    <h6>Grade boundaries (minimum %)</h6>
    <div class="row g-3 mb-3"><?php foreach (['A', 'B', 'C', 'D'] as $g): ?><div class="col-6 col-md-3"><label class="form-label">Grade <?= $g ?></label><input type="number" step="0.5" name="grade_<?= $g ?>" class="form-control" value="<?= $val("grade_$g") ?>"></div><?php endforeach; ?></div>
    <p class="small text-muted">Anything below the D boundary is graded F. New boundaries apply to results calculated or re-marked from now on.</p>
    <button class="btn btn-navy">Save settings</button>
  </form></div></div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

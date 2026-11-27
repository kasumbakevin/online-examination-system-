<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('admin');
require_once __DIR__ . '/../includes/crud_helpers.php';
$pdo = db(); $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $act = post('action');
    if ($act === 'toggle') {
        $pdo->prepare('UPDATE users SET status = IF(status="active","inactive","active") WHERE user_id = ? AND role = "examiner"')->execute([(int)post('user_id')]);
        log_activity((int)$_SESSION['user_id'], 'examiner_status_toggled', 'user_id ' . (int)post('user_id'));
        flash('success', 'Examiner status updated.'); redirect('admin/examiners.php');
    }
    if ($act === 'save') {
        $eid = (int)post('examiner_id'); $uid = 0;
        if ($eid) { $s = $pdo->prepare('SELECT user_id FROM examiners WHERE examiner_id = ?'); $s->execute([$eid]); $uid = (int)$s->fetchColumn(); if (!$uid) $errors[] = 'Examiner not found.'; }
        $name = post('full_name'); $email = strtolower(post('email')); $staff = strtoupper(post('staff_number')); $dept = post('department'); $pass = (string)($_POST['password'] ?? '');
        if (mb_strlen($name) < 3) $errors[] = 'Enter the full name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (!preg_match('/^[A-Z0-9\/\-]{3,30}$/', $staff)) $errors[] = 'Invalid staff number.';
        if (mb_strlen($dept) > 100) $errors[] = 'Department is too long.';
        if (($eid === 0 || $pass !== '') && !valid_password($pass)) $errors[] = 'Password must be 8+ characters with letters and numbers.';
        if (!$errors) {
            $d = $pdo->prepare('SELECT (SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?) e, (SELECT COUNT(*) FROM examiners WHERE staff_number = ? AND examiner_id <> ?) r');
            $d->execute([$email, $uid, $staff, $eid]); $d = $d->fetch();
            if ($d['e']) $errors[] = 'Email already in use.';
            if ($d['r']) $errors[] = 'Staff number already in use.';
        }
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                if ($eid) {
                    $pdo->prepare('UPDATE users SET full_name=?, email=? WHERE user_id=?')->execute([$name, $email, $uid]);
                    if ($pass !== '') $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
                    $pdo->prepare('UPDATE examiners SET staff_number=?, department=? WHERE examiner_id=?')->execute([$staff, $dept ?: null, $eid]);
                } else {
                    $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,"examiner")')->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                    $uid = (int)$pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO examiners (user_id,staff_number,department) VALUES (?,?,?)')->execute([$uid, $staff, $dept ?: null]);
                }
                $pdo->commit();
                log_activity((int)$_SESSION['user_id'], $eid ? 'examiner_updated' : 'examiner_created', $staff);
                flash('success', 'Examiner saved.'); redirect('admin/examiners.php');
            } catch (PDOException $ex) { $pdo->rollBack(); error_log($ex->getMessage()); $errors[] = 'Could not save the examiner.'; }
        }
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT x.*, u.full_name, u.email FROM examiners x JOIN users u ON u.user_id=x.user_id WHERE x.examiner_id = ?');
    $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null;
}
$v = fn($k) => e($_POST[$k] ?? $edit[$k] ?? '');
$total = (int)$pdo->query('SELECT COUNT(*) FROM examiners x JOIN users u ON u.user_id=x.user_id WHERE u.role="examiner"')->fetchColumn();
[$page, $pages, $off, $per] = paginate($total, 10);
$rows = $pdo->query("SELECT x.examiner_id, x.staff_number, x.department, u.user_id, u.full_name, u.email, u.status, u.last_login
  FROM examiners x JOIN users u ON u.user_id=x.user_id WHERE u.role='examiner' ORDER BY x.examiner_id DESC LIMIT $per OFFSET $off")->fetchAll();
$pageTitle = 'Examiners'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Examiner Management</h4><?= render_flash() ?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= $edit ? 'Edit examiner' : 'Create examiner' ?></div><div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 small"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
    <form method="post" data-loading novalidate><?= csrf_field() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="examiner_id" value="<?= (int)($edit['examiner_id'] ?? $_POST['examiner_id'] ?? 0) ?>">
      <div class="mb-2"><label class="form-label small">Full name</label><input name="full_name" class="form-control" value="<?= $v('full_name') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" value="<?= $v('email') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Staff number</label><input name="staff_number" class="form-control" value="<?= $v('staff_number') ?>" required></div>
      <div class="mb-2"><label class="form-label small">Department</label><input name="department" class="form-control" value="<?= $v('department') ?>"></div>
      <div class="mb-3"><label class="form-label small">Password <?= $edit ? '<span class="text-muted">(leave blank to keep)</span>' : '' ?></label><input type="password" name="password" class="form-control" <?= $edit ? '' : 'required' ?>></div>
      <button class="btn btn-navy" type="submit">Save</button>
      <?php if ($edit): ?><a class="btn btn-outline-secondary" href="examiners.php">Cancel</a><?php endif; ?>
    </form></div></div></div>
  <div class="col-lg-8"><div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table table-hover align-middle small">
      <thead><tr><th>Staff no.</th><th>Name</th><th>Department</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $r): ?><tr>
        <td><?= e($r['staff_number']) ?></td><td><?= e($r['full_name']) ?><div class="text-muted"><?= e($r['email']) ?></div></td><td><?= e($r['department']) ?></td>
        <td><span class="badge bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($r['status']) ?></span></td>
        <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$r['examiner_id'] ?>"><i class="bi bi-pencil"></i></a>
          <?= post_button('toggle', ['user_id' => $r['user_id']], $r['status'] === 'active' ? 'Deactivate' : 'Activate', 'btn-outline-secondary', 'Change this account status?') ?></td>
      </tr><?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="text-center text-muted">No examiners.</td></tr>'; ?>
      </tbody></table></div><?= pager($page, $pages) ?>
  </div></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

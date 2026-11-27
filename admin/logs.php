<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('admin');
require_once __DIR__ . '/../includes/crud_helpers.php';
$pdo = db(); $q = trim($_GET['q'] ?? ''); $act = trim($_GET['action'] ?? '');
$where = ['1=1']; $p = [];
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR l.details LIKE ? OR l.ip_address LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
if ($act !== '') { $where[] = 'l.action = ?'; $p[] = $act; }
$w = implode(' AND ', $where);
$c = $pdo->prepare("SELECT COUNT(*) FROM activity_logs l LEFT JOIN users u ON u.user_id=l.user_id WHERE $w"); $c->execute($p);
[$page, $pages, $off, $per] = paginate((int)$c->fetchColumn(), 20);
$l = $pdo->prepare("SELECT l.*, u.full_name, u.role FROM activity_logs l LEFT JOIN users u ON u.user_id=l.user_id WHERE $w ORDER BY l.log_id DESC LIMIT $per OFFSET $off");
$l->execute($p); $rows = $l->fetchAll();
$actions = $pdo->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'Activity Logs'; include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">System Activity Log</h4>
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3"><div class="col-md-5"><input name="q" class="form-control" placeholder="Search user, details or IP" value="<?= e($q) ?>"></div>
    <div class="col-md-4"><select name="action" class="form-select"><option value="">All actions</option><?php foreach ($actions as $a) echo '<option' . ($act === $a ? ' selected' : '') . '>' . e($a) . '</option>'; ?></select></div>
    <div class="col-md-3"><button class="btn btn-navy w-100">Filter</button></div></form>
  <div class="table-responsive"><table class="table table-sm table-hover align-middle small"><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td class="text-nowrap"><?= e($r['created_at']) ?></td><td><?= e($r['full_name'] ?? 'Guest') ?> <span class="text-muted"><?= e($r['role'] ?? '') ?></span></td>
    <td><span class="badge bg-light text-dark"><?= e($r['action']) ?></span></td><td><?= e($r['details']) ?></td><td><?= e($r['ip_address']) ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="text-center text-muted">No activity recorded.</td></tr>'; ?></tbody></table></div><?= pager($page, $pages) ?>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

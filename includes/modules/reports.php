<?php
/** Reports & analytics with Chart.js. Admin: system-wide; examiner: own exams. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../report_data.php';
$uid = (int)$_SESSION['user_id']; $d = report_data(report_scope($role, $uid));
if (($_GET['export'] ?? '') === 'summary') {
    log_activity($uid, 'report_exported', 'exam summary');
    csv_send('exam_summary_' . date('Ymd_His') . '.csv', ['Examination', 'Subject', 'Total Marks', 'Submissions', 'Average %', 'Highest %', 'Lowest %', 'Pass rate %'],
        array_map(fn($r) => [$r['title'], $r['subject_code'], $r['total_marks'] + 0, $r['subs'], $r['avg_pct'] ?? '', $r['max_pct'] ?? '', $r['min_pct'] ?? '',
            $r['graded'] ? round($r['pass'] / $r['graded'] * 100, 1) : ''], $d['summary']));
}
if (($_GET['export'] ?? '') === 'report') {
    $logoPath = __DIR__ . '/../../assets/images/mru-logo.png';
    $logoContents = is_readable($logoPath) ? file_get_contents($logoPath) : false;
    if ($logoContents === false) {
        error_log('Unable to read MRU logo for performance report.');
        http_response_code(500);
        exit('The university logo is unavailable. Please try again later.');
    }
    $reportLogo = 'data:image/png;base64,' . base64_encode($logoContents);
    log_activity($uid, 'report_exported', 'formatted performance report');
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="mru_performance_report_' . $role . '_' . date('Ymd') . '.html"');
    header('Cache-Control: private, no-store');
    require __DIR__ . '/report_statement.php';
    exit;
}
$pageTitle = 'Reports'; include __DIR__ . '/../header.php';
require_once __DIR__ . '/../dashboard_cards.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Reports &amp; Performance Analytics</h4>
  <div class="no-print d-flex flex-wrap gap-2"><a class="btn btn-navy" href="?export=report"><i class="bi bi-file-earmark-bar-graph"></i> Download formatted report</a>
  <a class="btn btn-outline-success" href="?export=summary"><i class="bi bi-filetype-csv"></i> Download CSV</a>
  <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button></div></div>
<?php
stat_cards([
  'Examinations' => [$d['exams'], 'journal-text'], 'Submissions' => [$d['kpi']['subs'], 'inbox'],
  'Average score (%)' => [$d['kpi']['avg_pct'] ?? 0, 'bar-chart'], 'Pending marking' => [$d['kpi']['pending'], 'hourglass-split'],
  'Pass rate (%)' => [$d['pass_rate'], 'trophy'], 'Fail rate (%)' => [$d['fail_rate'], 'x-octagon'],
]);
render_charts($d, true);
?>
<div class="card"><div class="card-header">Examination summary</div><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle small">
  <thead><tr><th>Examination</th><th>Subject</th><th>Submissions</th><th>Average %</th><th>Highest %</th><th>Lowest %</th><th>Pass rate</th></tr></thead><tbody>
  <?php foreach ($d['summary'] as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['subject_code']) ?></td><td><?= (int)$r['subs'] ?></td>
    <td><?= $r['avg_pct'] !== null ? e($r['avg_pct']) : '-' ?></td><td><?= $r['max_pct'] !== null ? e($r['max_pct'] + 0) : '-' ?></td><td><?= $r['min_pct'] !== null ? e($r['min_pct'] + 0) : '-' ?></td>
    <td><?= $r['graded'] ? e(round($r['pass'] / $r['graded'] * 100, 1)) . '%' : '-' ?></td></tr><?php endforeach; if (!$d['summary']) echo '<tr><td colspan="7" class="text-center text-muted">No examinations yet.</td></tr>'; ?></tbody></table></div></div></div>
<?php include __DIR__ . '/../footer.php'; ?>

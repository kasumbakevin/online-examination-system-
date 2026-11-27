<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Performance Report - Muteesa I Royal University</title>
  <style>
    :root{--navy:#24469b;--brown:#8c4f32;--ink:#1f2937;--muted:#667085;--line:#dce2eb}
    *{box-sizing:border-box}
    body{margin:0;background:#f2f5fa;color:var(--ink);font:14px/1.5 "Segoe UI",Arial,sans-serif}
    .sheet{max-width:1120px;margin:28px auto;padding:34px 40px;background:#fff;border:1px solid var(--line);box-shadow:0 10px 32px rgba(20,35,65,.1)}
    .actions{max-width:1120px;margin:16px auto 0;display:flex;justify-content:flex-end}
    .actions button{border:0;border-radius:6px;padding:10px 16px;background:var(--navy);color:#fff;font-size:14px;cursor:pointer}
    .masthead{display:flex;align-items:center;justify-content:center;gap:18px;padding-bottom:20px;border-bottom:3px solid var(--brown);text-align:left}
    .logo{width:78px;height:78px;object-fit:contain}
    .university{margin:0;color:var(--navy);font-size:24px;line-height:1.2}
    .subtitle{margin:5px 0 0;color:var(--muted)}
    .meta{display:flex;justify-content:space-between;gap:12px;margin:16px 0 22px;color:var(--muted);font-size:12px}
    .kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:24px}
    .kpi{padding:14px;border:1px solid var(--line);border-left:4px solid var(--navy);border-radius:6px;background:#fbfcfe}
    .kpi span{display:block;color:var(--muted);font-size:12px}
    .kpi strong{display:block;margin-top:3px;color:var(--navy);font-size:21px}
    h2{margin:24px 0 10px;color:var(--navy);font-size:17px}
    table{width:100%;border-collapse:collapse;margin-bottom:18px}
    th,td{padding:8px;border:1px solid var(--line);text-align:left;vertical-align:middle}
    th{background:#f0f3f8;color:#344054;font-size:12px}
    td.numeric{text-align:right;white-space:nowrap}
    .bar-track{height:8px;min-width:55px;background:#e8edf5;border-radius:9px;overflow:hidden}
    .bar-fill{height:100%;background:var(--brown);border-radius:9px}
    .section-grid{display:grid;grid-template-columns:1fr 1fr;gap:22px}
    .empty{text-align:center;color:var(--muted);padding:18px}
    .foot{margin-top:22px;padding-top:12px;border-top:1px solid var(--line);color:var(--muted);font-size:12px}
    @media(max-width:720px){.sheet{margin:0;padding:22px 14px;border:0}.actions{padding:12px}.university{font-size:19px}.logo{width:62px;height:62px}.kpis{grid-template-columns:repeat(2,1fr)}.section-grid{grid-template-columns:1fr}.table-wrap{overflow-x:auto}}
    @media print{body{background:#fff;font-size:11px}.sheet{max-width:none;margin:0;padding:10mm;border:0;box-shadow:none}.actions{display:none}thead{display:table-header-group}tr{break-inside:avoid}.kpi,th,.bar-fill{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
  </style>
</head>
<body>
  <div class="actions"><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
  <main class="sheet">
    <header class="masthead">
      <img class="logo" src="<?= $reportLogo ?>" alt="Muteesa I Royal University logo">
      <div><h1 class="university">Muteesa I Royal University</h1><p class="subtitle">Examination Performance Report</p></div>
    </header>
    <div class="meta"><span>Prepared for <?= e($_SESSION['full_name']) ?> (<?= e(ucfirst($role)) ?>)</span><span>Generated <?= e(date('d M Y, H:i')) ?></span></div>
    <section class="kpis">
      <div class="kpi"><span>Examinations</span><strong><?= (int)$d['exams'] ?></strong></div>
      <div class="kpi"><span>Submissions</span><strong><?= (int)$d['kpi']['subs'] ?></strong></div>
      <div class="kpi"><span>Average score</span><strong><?= $d['kpi']['avg_pct'] !== null ? e($d['kpi']['avg_pct']) . '%' : '-' ?></strong></div>
      <div class="kpi"><span>Pass rate</span><strong><?= e($d['pass_rate']) ?>%</strong></div>
      <div class="kpi"><span>Fail rate</span><strong><?= e($d['fail_rate']) ?>%</strong></div>
      <div class="kpi"><span>Pending marking</span><strong><?= (int)$d['kpi']['pending'] ?></strong></div>
    </section>

    <h2>Examination summary</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Examination</th><th>Subject</th><th>Submissions</th><th>Average %</th><th>Highest %</th><th>Lowest %</th><th>Pass rate</th></tr></thead>
      <tbody>
        <?php foreach ($d['summary'] as $r): ?>
          <tr>
            <td><?= e($r['title']) ?></td><td><?= e($r['subject_code']) ?></td><td class="numeric"><?= (int)$r['subs'] ?></td>
            <td class="numeric"><?= $r['avg_pct'] !== null ? e($r['avg_pct']) . '%' : '-' ?></td>
            <td class="numeric"><?= $r['max_pct'] !== null ? e($r['max_pct'] + 0) . '%' : '-' ?></td>
            <td class="numeric"><?= $r['min_pct'] !== null ? e($r['min_pct'] + 0) . '%' : '-' ?></td>
            <td class="numeric"><?= $r['graded'] ? e(round($r['pass'] / $r['graded'] * 100, 1)) . '%' : '-' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$d['summary']): ?><tr><td class="empty" colspan="7">No examinations are available in this report.</td></tr><?php endif; ?>
      </tbody>
    </table></div>

    <div class="section-grid">
      <section>
        <h2>Subject performance</h2>
        <table><thead><tr><th>Subject</th><th>Average score</th><th>Performance</th></tr></thead><tbody>
          <?php foreach ($d['subjects'] as $r): $value = max(0, min(100, (float)$r['value'])); ?>
            <tr><td><?= e($r['label']) ?></td><td class="numeric"><?= e($r['value']) ?>%</td><td><div class="bar-track"><div class="bar-fill" style="width:<?= e($value) ?>%"></div></div></td></tr>
          <?php endforeach; ?>
          <?php if (!$d['subjects']): ?><tr><td class="empty" colspan="3">No graded subject results yet.</td></tr><?php endif; ?>
        </tbody></table>
      </section>
      <section>
        <h2>Participation</h2>
        <table><thead><tr><th>Examination</th><th>Submissions</th></tr></thead><tbody>
          <?php foreach ($d['participation'] as $r): ?><tr><td><?= e($r['label']) ?></td><td class="numeric"><?= (int)$r['value'] ?></td></tr><?php endforeach; ?>
          <?php if (!$d['participation']): ?><tr><td class="empty" colspan="2">No participation data yet.</td></tr><?php endif; ?>
        </tbody></table>
      </section>
    </div>

    <h2>Top student averages</h2>
    <table><thead><tr><th>Student</th><th>Average score</th><th>Performance</th></tr></thead><tbody>
      <?php foreach ($d['students'] as $r): $value = max(0, min(100, (float)$r['value'])); ?>
        <tr><td><?= e($r['label']) ?></td><td class="numeric"><?= e($r['value']) ?>%</td><td><div class="bar-track"><div class="bar-fill" style="width:<?= e($value) ?>%"></div></div></td></tr>
      <?php endforeach; ?>
      <?php if (!$d['students']): ?><tr><td class="empty" colspan="3">No graded student results yet.</td></tr><?php endif; ?>
    </tbody></table>
    <footer class="foot">This report reflects <?= $role === 'admin' ? 'all system examinations' : 'examinations created by the signed-in examiner' ?>. Open the downloaded file and choose “Print / Save as PDF” for a PDF copy.</footer>
  </main>
</body>
</html>

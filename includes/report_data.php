<?php
/** Aggregated report queries. $scope is a trusted SQL fragment built by report_scope() (ints only). */
require_once __DIR__ . '/functions.php';

function report_scope(string $role, int $uid): string { return $role === 'admin' ? '1=1' : 'e.created_by = ' . (int)$uid; }

function report_data(string $scope): array {
    $pdo = db();
    $d = [];
    $d['exams'] = (int)$pdo->query("SELECT COUNT(*) FROM examinations e WHERE $scope")->fetchColumn();
    $d['kpi'] = $pdo->query("SELECT COUNT(*) subs,
        ROUND(AVG(IF(r.status<>'pending_marking', r.percentage, NULL)),1) avg_pct,
        COALESCE(SUM(r.status='pass'),0) pass, COALESCE(SUM(r.status='fail'),0) fail, COALESCE(SUM(r.status='pending_marking'),0) pending
        FROM results r JOIN examinations e ON e.exam_id=r.exam_id WHERE $scope")->fetch();
    $graded = (int)$d['kpi']['pass'] + (int)$d['kpi']['fail'];
    $d['pass_rate'] = $graded ? round($d['kpi']['pass'] / $graded * 100, 1) : 0;
    $d['fail_rate'] = $graded ? round($d['kpi']['fail'] / $graded * 100, 1) : 0;
    $d['students'] = $pdo->query("SELECT u.full_name label, ROUND(AVG(r.percentage),1) value
        FROM results r JOIN examinations e ON e.exam_id=r.exam_id JOIN students s ON s.student_id=r.student_id JOIN users u ON u.user_id=s.user_id
        WHERE $scope AND r.status<>'pending_marking' GROUP BY r.student_id, u.full_name ORDER BY value DESC LIMIT 10")->fetchAll();
    $d['participation'] = $pdo->query("SELECT e.title label, COUNT(a.attempt_id) value
        FROM examinations e LEFT JOIN exam_attempts a ON a.exam_id=e.exam_id AND a.status<>'in_progress'
        WHERE $scope GROUP BY e.exam_id, e.title, e.start_time ORDER BY e.start_time DESC LIMIT 10")->fetchAll();
    $d['subjects'] = $pdo->query("SELECT sb.subject_code label, ROUND(AVG(r.percentage),1) value
        FROM results r JOIN examinations e ON e.exam_id=r.exam_id JOIN subjects sb ON sb.subject_id=e.subject_id
        WHERE $scope AND r.status<>'pending_marking' GROUP BY sb.subject_id, sb.subject_code ORDER BY sb.subject_code")->fetchAll();
    $d['summary'] = $pdo->query("SELECT e.exam_id, e.title, sb.subject_code, e.total_marks, COUNT(r.result_id) subs,
        ROUND(AVG(IF(r.status<>'pending_marking', r.percentage, NULL)),1) avg_pct,
        MAX(IF(r.status<>'pending_marking', r.percentage, NULL)) max_pct, MIN(IF(r.status<>'pending_marking', r.percentage, NULL)) min_pct,
        COALESCE(SUM(r.status='pass'),0) pass, COALESCE(SUM(r.status IN ('pass','fail')),0) graded
        FROM examinations e JOIN subjects sb ON sb.subject_id=e.subject_id LEFT JOIN results r ON r.exam_id=e.exam_id
        WHERE $scope GROUP BY e.exam_id, e.title, sb.subject_code, e.total_marks ORDER BY e.start_time DESC")->fetchAll();
    return $d;
}

/** CSV helper: neutralises spreadsheet formula injection and adds a UTF-8 BOM for Excel. */
function csv_send(string $filename, array $header, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    $safe = fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
    fputcsv($out, $header);
    foreach ($rows as $r) fputcsv($out, array_map($safe, array_values($r)));
    fclose($out); exit;
}

/** Prints the chart canvases + script. $data comes from report_data(). */
function render_charts(array $d, bool $all = true): void {
    $j = fn($rows, $k) => json_encode(array_map(fn($r) => $k === 'label' ? $r['label'] : (float)$r['value'], $rows), JSON_HEX_TAG | JSON_HEX_AMP);
    echo '<div class="row g-3 mb-4">';
    echo '<div class="col-md-5"><div class="card h-100"><div class="card-header">Pass / fail distribution</div><div class="card-body"><canvas id="chPass" height="220"></canvas></div></div></div>';
    echo '<div class="col-md-7"><div class="card h-100"><div class="card-header">Subject performance (average %)</div><div class="card-body"><canvas id="chSubj" height="220"></canvas></div></div></div>';
    if ($all) {
        echo '<div class="col-md-7"><div class="card h-100"><div class="card-header">Examination participation (submissions)</div><div class="card-body"><canvas id="chPart" height="220"></canvas></div></div></div>';
        echo '<div class="col-md-5"><div class="card h-100"><div class="card-header">Top students (average %)</div><div class="card-body"><canvas id="chStu" height="220"></canvas></div></div></div>';
    }
    echo '</div>';
    echo '<script src="' . e(url('assets/vendor/chartjs/chart.umd.js')) . '"></script><script>(function(){';
    echo 'const navy="#24469b",blue="#8c4f32",opt={responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,suggestedMax:100}}};';
    echo 'function bar(id,l,v,max){const c=document.getElementById(id);if(!c)return;if(!l.length){c.replaceWith(Object.assign(document.createElement("p"),{className:"text-muted small mb-0",textContent:"No data yet."}));return;}'
       . 'const o=JSON.parse(JSON.stringify(opt));if(!max)delete o.scales.y.suggestedMax;new Chart(c,{type:"bar",data:{labels:l,datasets:[{data:v,backgroundColor:blue,borderRadius:4}]},options:o});}';
    echo 'const pf=[' . (int)$d['kpi']['pass'] . ',' . (int)$d['kpi']['fail'] . ',' . (int)$d['kpi']['pending'] . '];';
    echo 'if(pf.reduce((a,b)=>a+b,0)){new Chart(document.getElementById("chPass"),{type:"doughnut",data:{labels:["Pass","Fail","Pending marking"],datasets:[{data:pf,backgroundColor:["#198754","#dc3545","#ffc107"]}]},options:{plugins:{legend:{position:"bottom"}}}});}'
       . 'else{document.getElementById("chPass").replaceWith(Object.assign(document.createElement("p"),{className:"text-muted small mb-0",textContent:"No results yet."}));}';
    echo 'bar("chSubj",' . $j($d['subjects'], 'label') . ',' . $j($d['subjects'], 'value') . ',true);';
    if ($all) {
        echo 'bar("chPart",' . $j($d['participation'], 'label') . ',' . $j($d['participation'], 'value') . ',false);';
        echo 'bar("chStu",' . $j($d['students'], 'label') . ',' . $j($d['students'], 'value') . ',true);';
    }
    echo '})();</script>';
}

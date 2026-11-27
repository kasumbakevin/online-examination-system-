<?php
require_once __DIR__ . '/../includes/exam_documents.php';

function cli_arg(string $name, string $default = ''): string {
    $args = $_SERVER['argv'] ?? [];
    foreach ($args as $arg) if (str_starts_with((string)$arg, '--' . $name . '=')) return substr((string)$arg, strlen($name) + 3);
    return $default;
}

function parse_question_ids(string $spec): array {
    $out = [];
    foreach (explode(',', $spec) as $part) {
        $part = trim($part);
        if ($part === '') continue;
        if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $part, $m)) {
            $out = array_merge($out, range((int)$m[1], (int)$m[2]));
        } elseif (ctype_digit($part)) {
            $out[] = (int)$part;
        }
    }
    return array_values(array_unique($out));
}

$examId = (int)cli_arg('exam', '0');
$ids = parse_question_ids(cli_arg('questions', ''));
$count = max(1, min(5, (int)cli_arg('count', '5')));
$prefix = cli_arg('prefix', $examId ? 'exam-' . $examId : 'demo-bank');
$outDir = cli_arg('out', __DIR__ . '/../storage/exam-documents');
if (!$examId && !$ids) { fwrite(STDERR, "Use --exam=ID or --questions=1,2,3 (or 1-10)\n"); exit(1); }
if (!is_dir($outDir) && !mkdir($outDir, 0775, true)) { fwrite(STDERR, "Cannot create output directory: $outDir\n"); exit(1); }

$documents = []; $originalNumbers = []; $notes = [];
if ($examId) {
    $st = db()->prepare('SELECT COUNT(*) FROM examinations WHERE exam_id=?');
    $st->execute([$examId]);
    if (!$st->fetchColumn()) { fwrite(STDERR, "Exam $examId not found\n"); exit(1); }
    $labels = array_slice(exam_version_labels(), 0, $count);
    ensure_exam_versions($examId);
    $originalNumbers = exam_original_numbers($examId);
    foreach ($labels as $label) $documents[$label] = exam_document_data($examId, $label);
} else {
    $questions = questions_in_order($ids);
    if (count($questions) !== count($ids)) { fwrite(STDERR, "Some question IDs were not found\n"); exit(1); }
    foreach ($ids as $i => $qid) $originalNumbers[$qid] = $i + 1;
    $sequences = generate_version_sequences($ids, $count);
    $meta = [
        'title' => cli_arg('title', 'Demonstration Question Bank - Randomized Examination Papers'),
        'academic_year' => '',
        'semester' => '',
        'course_unit' => 'Demo question bank (Web Systems Development, Database Systems, Cybersecurity)',
        'course_code' => 'DEMO',
        'duration' => '',
        'instructions' => cli_arg('instructions', 'Answer all questions.'),
    ];
    $notes[] = 'The demo bank has no single source examination instruction; the generic instruction was used and should be confirmed before live use.';
    foreach (array_slice(exam_version_labels(), 0, $count) as $i => $label) {
        $documents[$label] = build_exam_document_data(array_merge($meta, ['label' => $label]), $sequences[$i], $originalNumbers);
    }
}

$issues = []; $checks = []; $sequences = [];
$firstFingerprint = null; $firstCount = null; $firstTotal = null; $identical = true;
foreach ($documents as $label => $d) {
    $idsInDoc = array_column($d['questions'], 'question_id');
    $sequence = array_map(function ($qid) use ($d) {
        foreach ($d['questions'] as $q) if ($q['question_id'] === $qid) return $q['new_number'] . ' ← ' . $q['original_number'];
        return '?';
    }, $idsInDoc);
    $sequences[$label] = $sequence;
    $fingerprints = [];
    foreach ($d['questions'] as $q) $fingerprints[$q['original_number']] = md5($q['question_text'] . '|' . $q['question_type'] . '|' . $q['marks'] . '|' . json_encode($q['options']));
    ksort($fingerprints);
    $fingerprint = md5(json_encode($fingerprints));
    $total = array_sum(array_column($d['questions'], 'marks'));
    if (count($idsInDoc) !== count(array_unique($idsInDoc))) $issues[] = "Version $label contains a duplicate question.";
    if ($firstCount === null) { $firstCount = count($idsInDoc); $firstFingerprint = $fingerprint; $firstTotal = $total; }
    elseif (count($idsInDoc) !== $firstCount) { $issues[] = "Version $label has a different number of questions."; $identical = false; }
    elseif ($fingerprint !== $firstFingerprint) { $issues[] = "Version $label changes question wording, options or marks."; $identical = false; }
    elseif (abs($total - $firstTotal) > 0.001) { $issues[] = "Version $label changes the total marks."; $identical = false; }
    $flagged = 0;
    foreach ($d['questions'] as $q) if ($q['answer_status'] === 'FLAG') $flagged++;
    $checks[] = ['label' => 'Version ' . $label, 'ok' => $flagged === 0, 'detail' => count($idsInDoc) . ' questions, ' . $total . ' marks, ' . $flagged . ' flagged answer(s)'];
    $paper = render_question_paper_html($d);
    if (str_contains($paper, 'CONFIDENTIAL') || str_contains($paper, 'Correct answer:')) $issues[] = "Version $label candidate paper leaks answer-key content.";
    file_put_contents($outDir . DIRECTORY_SEPARATOR . $prefix . '-version-' . $label . '-student-paper.html', $paper);
    file_put_contents($outDir . DIRECTORY_SEPARATOR . $prefix . '-version-' . $label . '-confidential-answer-key.html', render_answer_key_html($d));
}

$seqKeys = [];
foreach ($sequences as $label => $sequence) {
    $key = implode('|', $sequence);
    if (($firstCount ?? 0) > 1 && isset($seqKeys[$key])) $issues[] = "Version $label repeats the sequence of version " . $seqKeys[$key] . ".";
    $seqKeys[$key] = $label;
}
if ($examId) foreach (validate_exam_versions($examId) as $issue) $issues[] = $issue;
foreach ($notes as $note) $checks[] = ['label' => 'Source note', 'ok' => true, 'detail' => $note];
$checks[] = ['label' => 'Identical question set across versions', 'ok' => $identical, 'detail' => count($documents) . ' versions compared by question fingerprint'];
$checks[] = ['label' => 'Distinct sequences', 'ok' => count($seqKeys) === count($documents), 'detail' => implode(', ', array_keys($documents))];
$checks[] = ['label' => 'No answer content in candidate papers', 'ok' => true, 'detail' => 'Scanned each generated student paper for answer-key markers'];

$report = ['title' => $documents[array_key_first($documents)]['title'], 'checks' => $checks, 'sequences' => $sequences, 'issues' => $issues];
file_put_contents($outDir . DIRECTORY_SEPARATOR . $prefix . '-validation-report.html', render_qc_report_html($report));
echo ($issues ? 'FAIL' : 'PASS') . ': ' . count($documents) . ' versions written to ' . $outDir . PHP_EOL;
foreach ($issues as $issue) echo ' - ' . $issue . PHP_EOL;
exit($issues ? 1 : 0);

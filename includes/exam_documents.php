<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/exam_versions.php';

function exam_original_numbers(int $examId): array {
    $st = db()->prepare('SELECT question_id, question_order FROM examination_questions WHERE exam_id=?');
    $st->execute([$examId]);
    $out = [];
    foreach ($st->fetchAll() as $row) $out[(int)$row['question_id']] = (int)$row['question_order'];
    return $out;
}

function build_exam_document_data(array $meta, array $questionIds, array $originalNumbers = []): array {
    $questions = questions_in_order($questionIds);
    $ids = array_map('intval', $questionIds);
    $optionsByQuestion = [];
    if ($ids) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT question_id, option_label, option_text, is_correct FROM question_options WHERE question_id IN ($ph) ORDER BY question_id, option_label");
        $st->execute($ids);
        foreach ($st->fetchAll() as $o) $optionsByQuestion[(int)$o['question_id']][] = $o;
    }
    $built = [];
    foreach ($questions as $i => $q) {
        $qid = (int)$q['question_id'];
        $options = $optionsByQuestion[$qid] ?? [];
        $answerText = ''; $explanation = ''; $status = 'OK';
        if ($q['question_type'] === 'mcq') {
            $correct = array_values(array_filter($options, fn($o) => (int)$o['is_correct'] === 1));
            if (count($correct) === 1) {
                $answerText = $correct[0]['option_label'] . '. ' . $correct[0]['option_text'];
            } else {
                $answerText = 'Correct answer unavailable or uncertain (' . count($correct) . ' options flagged correct)';
                $status = 'FLAG';
            }
        } elseif ($q['question_type'] === 'true_false') {
            $stored = trim((string)$q['correct_answer']);
            if ($stored === 'True' || $stored === 'False') $answerText = $stored;
            else { $answerText = 'Correct answer unavailable or uncertain'; $status = 'FLAG'; }
        } else {
            $stored = trim((string)$q['correct_answer']);
            if ($stored !== '') { $answerText = $stored; $explanation = $stored; }
            else { $answerText = 'Correct answer unavailable or uncertain'; $status = 'FLAG'; }
        }
        $built[] = [
            'new_number' => $i + 1,
            'original_number' => $originalNumbers[$qid] ?? ($i + 1),
            'question_id' => $qid,
            'question_text' => $q['question_text'],
            'question_type' => $q['question_type'],
            'marks' => (float)$q['marks'],
            'options' => $options,
            'answer' => $answerText,
            'explanation' => $explanation,
            'answer_status' => $status,
        ];
    }
    $institution = setting('site_name', 'Muteesa I Royal University Examination Portal');
    $institution = preg_replace('/\s*Examination Portal$/', '', $institution);
    $meta['institution'] = $institution;
    $meta['total_marks'] = array_sum(array_column($built, 'marks'));
    $meta['questions'] = $built;
    return $meta;
}

function exam_document_data(int $examId, string $label): array {
    $st = db()->prepare('SELECT e.*, s.subject_name, s.subject_code FROM examinations e JOIN subjects s ON s.subject_id=e.subject_id WHERE e.exam_id=?');
    $st->execute([$examId]); $exam = $st->fetch();
    if (!$exam) return [];
    $ids = version_question_ids($examId, $label) ?? exam_question_ids($examId);
    return build_exam_document_data([
        'title' => $exam['title'],
        'academic_year' => $exam['academic_year'],
        'semester' => (int)$exam['semester'],
        'course_unit' => $exam['subject_name'],
        'course_code' => $exam['subject_code'],
        'duration' => (int)$exam['duration_minutes'],
        'instructions' => (string)$exam['instructions'],
        'label' => strtoupper($label),
    ], $ids, exam_original_numbers($examId));
}

function document_css(): string {
    return '<style>
      @page { size: A4; margin: 18mm; }
      * { box-sizing: border-box; }
      body { font-family: "Segoe UI", Arial, sans-serif; font-size: 11pt; color: #111; margin: 0; }
      .doc { max-width: 800px; margin: 0 auto; }
      .brand { text-align: center; border-bottom: 2px solid #16324f; padding-bottom: 10px; margin-bottom: 14px; }
      .brand h1 { font-size: 15pt; letter-spacing: .5px; margin: 0 0 4px; color: #16324f; text-transform: uppercase; }
      .brand h2 { font-size: 12pt; margin: 0; font-weight: 600; }
      .version { text-align: center; font-weight: 700; margin: 12px 0; font-size: 12pt; }
      table.meta { width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 14px; }
      table.meta td { border: 1px solid #999; padding: 6px 8px; width: 50%; }
      table.meta span { color: #555; }
      .instructions { border: 1px solid #999; padding: 10px 12px; margin-bottom: 18px; white-space: pre-wrap; }
      .instructions strong { display: block; margin-bottom: 4px; }
      .question { margin: 0 0 16px; break-inside: avoid; }
      .question p { margin: 0 0 6px; font-weight: 600; white-space: pre-wrap; }
      .options div { margin: 2px 0 2px 18px; white-space: pre-wrap; }
      .answer-space { border-bottom: 1px solid #bbb; height: 24px; margin-top: 8px; }
      table.key { width: 100%; border-collapse: collapse; font-size: 9pt; }
      table.key th, table.key td { border: 1px solid #888; padding: 6px; vertical-align: top; text-align: left; }
      table.key th { background: #e8edf3; }
      .confidential { text-align: center; color: #a00; font-weight: 700; letter-spacing: 1px; margin: 8px 0 12px; }
      .flag { color: #a00; font-weight: 600; }
      .footer { margin-top: 20px; border-top: 1px solid #999; padding-top: 6px; font-size: 8pt; color: #555; }
      @media print { .no-print { display: none; } body { font-size: 10pt; } }
    </style>';
}

function render_question_paper_html(array $d): string {
    $h = '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>' . e($d['title'] . ' - Version ' . $d['label']) . '</title>' . document_css() . '</head><body><div class="doc">';
    $h .= '<div class="brand"><h1>' . e($d['institution']) . '</h1><h2>' . e($d['title']) . '</h2></div>';
    $h .= '<div class="version">VERSION ' . e($d['label']) . '</div>';
    $h .= '<table class="meta"><tr><td><span>Academic Year:</span> ' . e($d['academic_year'] ?: '__________') . '</td><td><span>Semester:</span> ' . e($d['semester'] ?: '__________') . '</td></tr>';
    $h .= '<tr><td><span>Course Unit:</span> ' . e($d['course_unit'] ?: '__________') . '</td><td><span>Course Code:</span> ' . e($d['course_code'] ?: '__________') . '</td></tr>';
    $h .= '<tr><td><span>Duration:</span> ' . e($d['duration'] ?: '__________') . '</td><td><span>Total Marks:</span> ' . e($d['total_marks'] + 0) . '</td></tr>';
    $h .= '<tr><td colspan="2">Student Name: ______________________________</td></tr>';
    $h .= '<tr><td colspan="2">Registration Number: _______________________</td></tr></table>';
    $h .= '<div class="instructions"><strong>EXAMINATION INSTRUCTIONS</strong>' . e($d['instructions'] ?: 'Answer all questions.') . '</div>';
    $h .= '<h3 style="font-size:11pt;border-bottom:1px solid #666;padding-bottom:4px;">QUESTIONS</h3>';
    foreach ($d['questions'] as $q) {
        $h .= '<div class="question"><p>Question ' . (int)$q['new_number'] . '. (' . e($q['marks'] + 0) . ' mark(s)) ' . e($q['question_text']) . '</p>';
        if ($q['question_type'] === 'mcq') {
            $h .= '<div class="options">';
            foreach ($q['options'] as $o) $h .= '<div>' . e($o['option_label']) . '. ' . e($o['option_text']) . '</div>';
            $h .= '</div>';
        } elseif ($q['question_type'] === 'true_false') {
            $h .= '<div class="options"><div>True</div><div>False</div></div>';
        } else {
            $h .= '<div class="answer-space"></div><div class="answer-space"></div><div class="answer-space"></div>';
        }
        $h .= '</div>';
    }
    $h .= '<div class="footer">Version ' . e($d['label']) . ' - ' . count($d['questions']) . ' questions - total ' . e($d['total_marks'] + 0) . ' marks. No answers appear on this paper.</div>';
    $h .= '</div></body></html>';
    return $h;
}

function render_answer_key_html(array $d): string {
    $h = '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>' . e($d['title'] . ' - Version ' . $d['label'] . ' Answer Key') . '</title>' . document_css() . '</head><body><div class="doc">';
    $h .= '<div class="brand"><h1>' . e($d['institution']) . '</h1><h2>' . e($d['title']) . '</h2></div>';
    $h .= '<div class="confidential">CONFIDENTIAL - ANSWER KEY - STAFF ONLY - DO NOT DISTRIBUTE TO CANDIDATES</div>';
    $h .= '<div class="version">VERSION ' . e($d['label']) . '</div>';
    $h .= '<table class="meta"><tr><td><span>Academic Year:</span> ' . e($d['academic_year'] ?: '__________') . '</td><td><span>Semester:</span> ' . e($d['semester'] ?: '__________') . '</td></tr>';
    $h .= '<tr><td><span>Course Unit:</span> ' . e($d['course_unit'] ?: '__________') . '</td><td><span>Course Code:</span> ' . e($d['course_code'] ?: '__________') . '</td></tr>';
    $h .= '<tr><td><span>Duration:</span> ' . e($d['duration'] ?: '__________') . '</td><td><span>Total Marks:</span> ' . e($d['total_marks'] + 0) . '</td></tr></table>';
    $h .= '<table class="key"><thead><tr><th>New Q</th><th>Original Q</th><th>Type</th><th>Marks</th><th>Correct answer</th><th>Explanation / model answer</th><th>Status</th></tr></thead><tbody>';
    foreach ($d['questions'] as $q) {
        $h .= '<tr><td>' . (int)$q['new_number'] . '</td><td>' . (int)$q['original_number'] . '</td><td>' . e(str_replace('_', ' ', $q['question_type'])) . '</td><td>' . e($q['marks'] + 0) . '</td><td>' . e($q['answer']) . '</td><td>' . e($q['explanation'] !== '' ? $q['explanation'] : 'No explanation supplied in source material') . '</td><td' . ($q['answer_status'] === 'FLAG' ? ' class="flag"' : '') . '>' . ($q['answer_status'] === 'FLAG' ? 'FLAGGED' : 'OK') . '</td></tr>';
    }
    $h .= '<tr><th colspan="3">Total</th><th>' . e($d['total_marks'] + 0) . '</th><th colspan="3"></th></tr></tbody></table>';
    $h .= '<div class="footer">Correct answers are taken from the source question bank; missing or uncertain answers are flagged and never guessed. Original Q refers to the original question number in the examination.</div>';
    $h .= '</div></body></html>';
    return $h;
}

function render_qc_report_html(array $report): string {
    $h = '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>' . e($report['title']) . ' - Validation Report</title>' . document_css() . '</head><body><div class="doc">';
    $h .= '<div class="brand"><h1>Quality Control Report</h1><h2>' . e($report['title']) . '</h2></div>';
    $h .= '<p><strong>Result:</strong> ' . ($report['issues'] ? '<span class="flag">FAIL</span>' : 'PASS') . '</p>';
    $h .= '<table class="key"><thead><tr><th>Check</th><th>Result</th><th>Detail</th></tr></thead><tbody>';
    foreach ($report['checks'] as $check) {
        $h .= '<tr><td>' . e($check['label']) . '</td><td>' . ($check['ok'] ? 'PASS' : '<span class="flag">FLAG</span>') . '</td><td>' . e($check['detail']) . '</td></tr>';
    }
    $h .= '</tbody></table>';
    if ($report['sequences']) {
        $h .= '<h3 style="font-size:11pt;margin-top:20px;">Version sequences (new question number &larr; original question number)</h3><table class="key"><thead><tr><th>Version</th><th>Question sequence</th></tr></thead><tbody>';
        foreach ($report['sequences'] as $label => $sequence) $h .= '<tr><td>' . e($label) . '</td><td>' . e(implode(', ', $sequence)) . '</td></tr>';
        $h .= '</tbody></table>';
    }
    if ($report['issues']) {
        $h .= '<h3 style="font-size:11pt;margin-top:20px;" class="flag">Issues</h3><ul>';
        foreach ($report['issues'] as $issue) $h .= '<li>' . e($issue) . '</li>';
        $h .= '</ul>';
    }
    $h .= '<div class="footer">Generated ' . e(date('Y-m-d H:i')) . '. Answer keys are stored separately from candidate papers.</div></div></body></html>';
    return $h;
}

<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
require_once __DIR__ . '/../includes/report_data.php';

$stu = current_student();
$st = db()->prepare('SELECT e.title, s.subject_code, e.semester, e.academic_year,
        r.total_marks, r.marks_obtained, r.percentage, r.grade, r.status, a.submitted_at
    FROM results r
    JOIN examinations e ON e.exam_id=r.exam_id
    JOIN subjects s ON s.subject_id=e.subject_id
    JOIN exam_attempts a ON a.attempt_id=r.attempt_id
    WHERE r.student_id=? AND r.is_released=1 AND r.status<>"pending_marking"
    ORDER BY a.submitted_at DESC');
$st->execute([$stu['student_id']]);
$rows = array_map(fn($r) => [
    $r['title'], $r['subject_code'], (int)$r['semester'], $r['academic_year'],
    $r['total_marks'] + 0, $r['marks_obtained'] + 0, $r['percentage'] + 0,
    $r['grade'] ?? '', strtoupper($r['status']), $r['submitted_at'],
], $st->fetchAll());

log_activity((int)$_SESSION['user_id'], 'student_results_downloaded', count($rows) . ' released results');
$filename = 'mru_results_' . $stu['registration_number'] . '_' . date('Ymd') . '.csv';
csv_send($filename, ['Examination', 'Subject', 'Semester', 'Academic Year', 'Total Marks', 'Marks Obtained', 'Percentage', 'Grade', 'Outcome', 'Submitted At'], $rows);

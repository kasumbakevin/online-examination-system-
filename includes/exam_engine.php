<?php
/**
 * Exam engine: access rules, attempt start, auto-marking and result calculation.
 * ALL timing decisions use the database clock (NOW()), never the browser.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/exam_versions.php';

/** Current student row for the logged-in user. */
function current_student(): array {
    $st = db()->prepare('SELECT s.*, u.full_name, u.email FROM students s JOIN users u ON u.user_id=s.user_id WHERE s.user_id=?');
    $st->execute([$_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row) { http_response_code(403); exit('Student profile not found.'); }
    return $row;
}

/** Exam row if the student is assigned to it and it is published (any time window). */
function assigned_exam(array $stu, int $examId): ?array {
    $st = db()->prepare('SELECT e.*, s.subject_name, s.subject_code,
          (SELECT COUNT(*) FROM examination_questions WHERE exam_id=e.exam_id) qcount,
          CASE WHEN NOW() < e.start_time THEN "scheduled" WHEN NOW() > e.end_time THEN "closed" ELSE "open" END phase
        FROM examinations e JOIN subjects s ON s.subject_id=e.subject_id
        WHERE e.exam_id=? AND e.is_published=1 AND EXISTS (
          SELECT 1 FROM examination_assignments a
          WHERE a.exam_id=e.exam_id
            AND (
              a.student_id=?
              OR (
                a.course_id=?
                AND (a.year_of_study IS NULL OR a.year_of_study=?)
                AND (
                  e.academic_year=""
                  OR ((? IS NULL OR e.semester=?) AND (?="" OR e.academic_year=?))
                )
              )
            )
        )');
    $st->execute([$examId, $stu['student_id'], $stu['course_id'], $stu['year_of_study'],
        $stu['semester'], $stu['semester'], $stu['academic_year'], $stu['academic_year']]);
    return $st->fetch() ?: null;
}

/** The student's in-progress attempt for an exam (with seconds left from the DB clock), if any. */
function open_attempt(int $studentId, int $examId): ?array {
    $st = db()->prepare('SELECT *, TIMESTAMPDIFF(SECOND, NOW(), deadline_at) AS seconds_left FROM exam_attempts
                         WHERE student_id=? AND exam_id=? AND status="in_progress" LIMIT 1');
    $st->execute([$studentId, $examId]);
    return $st->fetch() ?: null;
}

/**
 * Start (or resume) an attempt. Returns [attemptId|null, errorMessage].
 * Deadline = the earlier of (now + duration) and the exam's closing time.
 */
function start_attempt(array $stu, array $exam, bool $recordingConsent = false): array {
    $pdo = db();
    if ($exam['phase'] === 'scheduled') return [null, 'This exam has not opened yet.'];
    if ($exam['phase'] === 'closed')    return [null, 'This exam is closed.'];
    if ((int)$exam['qcount'] === 0)     return [null, 'This exam has no questions.'];
    if ($open = open_attempt((int)$stu['student_id'], (int)$exam['exam_id'])) {
        if (($open['recording_mode'] ?? 'off') !== 'off' && !$recordingConsent) return [null, 'Consent is required to resume this recorded exam.'];
        return [(int)$open['attempt_id'], ''];
    }
    if (($exam['recording_mode'] ?? 'off') !== 'off' && !$recordingConsent) return [null, 'Consent is required for this exam recording.'];

    $n = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE student_id=? AND exam_id=?');
    $n->execute([$stu['student_id'], $exam['exam_id']]);
    $used = (int)$n->fetchColumn();
    if ($used >= (int)$exam['max_attempts']) return [null, 'You have used all your attempts for this exam.'];
    try {
        $pdo->prepare('INSERT INTO exam_attempts (exam_id, student_id, attempt_number, started_at, deadline_at, recording_mode, recording_consent_at)
                       VALUES (?,?,?,NOW(), LEAST(DATE_ADD(NOW(), INTERVAL ? MINUTE), ?), ?, IF(?="off",NULL,NOW()))')
            ->execute([$exam['exam_id'], $stu['student_id'], $used + 1, (int)$exam['duration_minutes'], $exam['end_time'],
                $exam['recording_mode'] ?? 'off', $exam['recording_mode'] ?? 'off']);
    } catch (PDOException $e) {            // unique key (exam, student, attempt_number) = double click protection
        if ($open = open_attempt((int)$stu['student_id'], (int)$exam['exam_id'])) return [(int)$open['attempt_id'], ''];
        return [null, 'Could not start the exam. Please try again.'];
    }
    $id = (int)$pdo->lastInsertId();
    try { assign_attempt_version($id, (int)$exam['exam_id']); }
    catch (Throwable $e) { error_log('assign_attempt_version: ' . $e->getMessage()); }
    log_activity((int)$_SESSION['user_id'], 'exam_started', 'exam ' . $exam['exam_id'] . ' attempt ' . $id);
    return [$id, ''];
}

/**
 * Submit an attempt exactly once. Late (past deadline) submissions are recorded as auto_submitted.
 * Objective questions are marked here against the stored correct answers.
 * @return bool true if this call performed the submission, false if it was already submitted.
 */
function finalize_attempt(int $attemptId): bool {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT status, NOW() > deadline_at AS late FROM exam_attempts WHERE attempt_id=? FOR UPDATE');
        $s->execute([$attemptId]); $a = $s->fetch();
        if (!$a || $a['status'] !== 'in_progress') { $pdo->rollBack(); return false; }   // duplicate submission prevented
        $pdo->prepare('UPDATE exam_attempts SET status=?, submitted_at=NOW() WHERE attempt_id=?')
            ->execute([$a['late'] ? 'auto_submitted' : 'submitted', $attemptId]);
        $pdo->prepare('UPDATE exam_recordings SET status="interrupted", ended_at=NOW()
                       WHERE attempt_id=? AND status="recording"')->execute([$attemptId]);

        // MCQ: correct if the chosen option is flagged correct
        $pdo->prepare('UPDATE student_answers sa JOIN questions q ON q.question_id=sa.question_id
                       LEFT JOIN question_options o ON o.option_id=sa.selected_option_id
                       SET sa.is_correct = IF(o.is_correct=1,1,0), sa.marks_awarded = IF(o.is_correct=1, q.marks, 0)
                       WHERE sa.attempt_id=? AND q.question_type="mcq"')->execute([$attemptId]);
        // True/False: compare with stored answer
        $pdo->prepare('UPDATE student_answers sa JOIN questions q ON q.question_id=sa.question_id
                       SET sa.is_correct = IF(sa.answer_text IS NOT NULL AND sa.answer_text = q.correct_answer,1,0),
                           sa.marks_awarded = IF(sa.answer_text IS NOT NULL AND sa.answer_text = q.correct_answer, q.marks, 0)
                       WHERE sa.attempt_id=? AND q.question_type="true_false"')->execute([$attemptId]);
        // Short answer left blank = 0 marks; written answers wait for the examiner (marks_awarded stays NULL)
        $pdo->prepare('UPDATE student_answers sa JOIN questions q ON q.question_id=sa.question_id
                       SET sa.marks_awarded = 0, sa.is_correct = 0
                       WHERE sa.attempt_id=? AND q.question_type="short_answer" AND (sa.answer_text IS NULL OR TRIM(sa.answer_text)="")')->execute([$attemptId]);
        recompute_result($attemptId);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('finalize_attempt: ' . $e->getMessage());
        throw $e;
    }
}

/** (Re)calculate marks, percentage, grade and pass/fail for an attempt. Safe to call repeatedly. */
function recompute_result(int $attemptId): void {
    $pdo = db();
    $s = $pdo->prepare('SELECT a.exam_id, a.student_id, e.total_marks, e.pass_mark_percent, e.results_released,
                          (SELECT COUNT(*) FROM examination_questions eq JOIN questions q ON q.question_id=eq.question_id
                           WHERE eq.exam_id=e.exam_id AND q.question_type NOT IN ("mcq","true_false")) AS non_objective_count
                        FROM exam_attempts a JOIN examinations e ON e.exam_id=a.exam_id WHERE a.attempt_id=?');
    $s->execute([$attemptId]); $x = $s->fetch();
    if (!$x) return;
    $sum = $pdo->prepare('SELECT COALESCE(SUM(marks_awarded),0) obtained, SUM(marks_awarded IS NULL) pending FROM student_answers WHERE attempt_id=?');
    $sum->execute([$attemptId]); $r = $sum->fetch();
    $total = (float)$x['total_marks']; $obtained = (float)$r['obtained'];
    $pct = $total > 0 ? round($obtained / $total * 100, 2) : 0.0;
    $pending = (int)$r['pending'] > 0;
    $status = $pending ? 'pending_marking' : ($pct >= (float)$x['pass_mark_percent'] ? 'pass' : 'fail');
    $grade = $pending ? null : grade_for($pct);
    $released = (int)$x['results_released'] || (int)$x['non_objective_count'] === 0;
    $pdo->prepare('INSERT INTO results (attempt_id, exam_id, student_id, total_marks, marks_obtained, percentage, grade, status, is_released)
                   VALUES (?,?,?,?,?,?,?,?,?)
                   ON DUPLICATE KEY UPDATE total_marks=VALUES(total_marks), marks_obtained=VALUES(marks_obtained),
                       percentage=VALUES(percentage), grade=VALUES(grade), status=VALUES(status), is_released=VALUES(is_released)')
        ->execute([$attemptId, $x['exam_id'], $x['student_id'], $total, $obtained, $pct, $grade, $status, $released]);
}

/** Finalise any in-progress attempt whose deadline has passed (called on student page loads). */
function sweep_expired_attempts(int $studentId): void {
    $st = db()->prepare('SELECT attempt_id FROM exam_attempts WHERE student_id=? AND status="in_progress" AND NOW() > deadline_at');
    $st->execute([$studentId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) finalize_attempt((int)$id);
}

function json_out(array $data, int $code = 200): never {
    http_response_code($code); header('Content-Type: application/json'); echo json_encode($data); exit;
}

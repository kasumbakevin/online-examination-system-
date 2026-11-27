<?php
/** Saves the current answer and, when requested, permanently advances the attempt. */
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/exam_engine.php';
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') json_out(['ok' => false, 'error' => 'Not logged in'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) json_out(['ok' => false, 'error' => 'Bad token'], 419);
$_SESSION['last_activity'] = time();

$pdo = db(); $stu = current_student();
$aid = (int)($_POST['attempt_id'] ?? 0); $qid = (int)($_POST['question_id'] ?? 0);
$index = filter_var($_POST['question_index'] ?? null, FILTER_VALIDATE_INT);
$advance = ($_POST['advance'] ?? '') === '1';
if ($index === false || $index === null) json_out(['ok' => false, 'error' => 'Invalid question position'], 400);

$pdo->beginTransaction();
try {
    $st = $pdo->prepare('SELECT a.*, TIMESTAMPDIFF(SECOND, NOW(), a.deadline_at) AS seconds_left
                         FROM exam_attempts a WHERE a.attempt_id=? AND a.student_id=? FOR UPDATE');
    $st->execute([$aid, $stu['student_id']]); $att = $st->fetch();
    if (!$att) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Attempt not found'], 403); }
    if ($att['status'] !== 'in_progress') { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Exam already submitted', 'expired' => true], 409); }
    if ((int)$att['seconds_left'] <= 0) { $pdo->commit(); finalize_attempt($aid); json_out(['ok' => false, 'error' => 'Time is up', 'expired' => true], 409); }

    $questionList = questions_in_order(attempt_question_ids($aid, (int)$att['exam_id']));
    $currentIndex = (int)$att['current_question_index'];
    if ($currentIndex >= count($questionList)) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'No current question'], 409); }
    if ((int)$index !== $currentIndex || (int)$questionList[$currentIndex]['question_id'] !== $qid) {
        $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Questions can only be answered in forward order'], 409);
    }

    $qq = $questionList[$currentIndex]; $opt = null; $text = null;
    if ($qq['question_type'] === 'mcq') {
        $oid = (int)($_POST['option_id'] ?? 0);
        if ($oid) {
            $o = $pdo->prepare('SELECT option_id FROM question_options WHERE option_id=? AND question_id=?');
            $o->execute([$oid, $qid]);
            if (!$o->fetch()) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Invalid option'], 400); }
            $opt = $oid;
        }
    } elseif ($qq['question_type'] === 'true_false') {
        $t = (string)($_POST['answer_text'] ?? '');
        if ($t !== '' && !in_array($t, ['True', 'False'], true)) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Invalid answer'], 400); }
        $text = $t !== '' ? $t : null;
    } else {
        $t = (string)($_POST['answer_text'] ?? '');
        if (mb_strlen($t) > 5000) { $pdo->rollBack(); json_out(['ok' => false, 'error' => 'Answer is too long'], 400); }
        $text = trim($t) === '' ? null : $t;
    }

    $saved = $pdo->prepare('SELECT is_locked FROM student_answers WHERE attempt_id=? AND question_id=? FOR UPDATE');
    $saved->execute([$aid, $qid]); $existing = $saved->fetch();
    if (!$existing || !(int)$existing['is_locked']) {
        $lock = $advance || ($qq['question_type'] !== 'short_answer' && ($opt !== null || $text !== null));
        $pdo->prepare('INSERT INTO student_answers (attempt_id, question_id, selected_option_id, answer_text, is_locked)
                       VALUES (?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE selected_option_id=VALUES(selected_option_id),
                           answer_text=VALUES(answer_text), is_locked=VALUES(is_locked)')
            ->execute([$aid, $qid, $opt, $text, $lock ? 1 : 0]);
    }
    if ($advance) {
        $nextIndex = min($currentIndex + 1, count($questionList));
        $pdo->prepare('UPDATE exam_attempts SET current_question_index=? WHERE attempt_id=?')->execute([$nextIndex, $aid]);
        $currentIndex = $nextIndex;
    }
    $pdo->commit();
    json_out(['ok' => true, 'seconds_left' => (int)$att['seconds_left'], 'current_index' => $currentIndex,
        'locked' => (bool)($existing['is_locked'] ?? false) || $advance || ($qq['question_type'] !== 'short_answer' && ($opt !== null || $text !== null))]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('save_answer: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save your answer'], 500);
}

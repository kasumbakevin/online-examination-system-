<?php
/** Add / edit a question (MCQ, true/false, short answer). Wrapper sets $role. */
require_once __DIR__ . '/../auth_check.php'; require_role($role);
require_once __DIR__ . '/../crud_helpers.php';
$pdo = db(); $uid = (int)$_SESSION['user_id']; $errors = [];
$subjects = $pdo->query('SELECT subject_id, subject_code, subject_name FROM subjects ORDER BY subject_code')->fetchAll();
$id = (int)($_GET['id'] ?? $_POST['question_id'] ?? 0);
$q = null; $opts = [];
if ($id) {
    $s = $pdo->prepare('SELECT * FROM questions WHERE question_id=?'); $s->execute([$id]); $q = $s->fetch();
    if (!$q || ($role !== 'admin' && (int)$q['created_by'] !== $uid)) { http_response_code(403); exit('403 Forbidden - question not found or not yours.'); }
    $o = $pdo->prepare('SELECT * FROM question_options WHERE question_id=? ORDER BY option_label'); $o->execute([$id]); $opts = $o->fetchAll();
}
$answered = 0;
if ($id) { $a = $pdo->prepare('SELECT COUNT(*) FROM student_answers WHERE question_id=?'); $a->execute([$id]); $answered = (int)$a->fetchColumn(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $subject = (int)post('subject_id'); $type = post('question_type'); $diff = post('difficulty'); $marks = (float)post('marks'); $text = post('question_text');
    if ($answered) $errors[] = 'This question already has student answers and can no longer be edited.';
    if (!in_array($subject, array_column($subjects, 'subject_id'))) $errors[] = 'Select a subject.';
    if (!in_array($type, ['mcq', 'true_false', 'short_answer'], true)) $errors[] = 'Select a question type.';
    if (!in_array($diff, ['easy', 'medium', 'hard'], true)) $errors[] = 'Select a difficulty.';
    if ($marks <= 0 || $marks > 100) $errors[] = 'Marks must be between 0 and 100.';
    if (mb_strlen($text) < 5) $errors[] = 'Enter the question text.';
    $correct = null; $optRows = [];
    if ($type === 'mcq') {
        $correctLabel = post('correct_option');
        foreach (['A', 'B', 'C', 'D'] as $lbl) { $t = post("option_$lbl"); if ($t !== '') $optRows[$lbl] = $t; }
        if (count($optRows) < 2) $errors[] = 'Provide at least two options.';
        if (!isset($optRows[$correctLabel])) $errors[] = 'Mark one filled option as the correct answer.';
    } elseif ($type === 'true_false') {
        $correct = post('tf_answer');
        if (!in_array($correct, ['True', 'False'], true)) $errors[] = 'Select True or False as the correct answer.';
    } else { $correct = post('model_answer') ?: null; }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare('UPDATE questions SET subject_id=?, question_text=?, question_type=?, difficulty=?, marks=?, correct_answer=? WHERE question_id=?')
                    ->execute([$subject, $text, $type, $diff, $marks, $correct, $id]);
                $pdo->prepare('DELETE FROM question_options WHERE question_id=?')->execute([$id]);
            } else {
                $pdo->prepare('INSERT INTO questions (subject_id, question_text, question_type, difficulty, marks, correct_answer, created_by) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$subject, $text, $type, $diff, $marks, $correct, $uid]);
                $id = (int)$pdo->lastInsertId();
            }
            foreach ($optRows as $lbl => $t) {
                $pdo->prepare('INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (?,?,?,?)')->execute([$id, $lbl, $t, $lbl === $correctLabel ? 1 : 0]);
            }
            // Keep total marks of any exam using this question in sync
            $pdo->prepare('UPDATE examinations e SET total_marks = (SELECT COALESCE(SUM(q.marks),0) FROM examination_questions eq JOIN questions q ON q.question_id=eq.question_id WHERE eq.exam_id=e.exam_id)
                           WHERE e.exam_id IN (SELECT exam_id FROM examination_questions WHERE question_id=?)')->execute([$id]);
            $pdo->commit();
            log_activity($uid, 'question_saved', "id $id");
            flash('success', 'Question saved.'); redirect("$role/questions.php");
        } catch (PDOException $ex) { $pdo->rollBack(); error_log($ex->getMessage()); $errors[] = 'Could not save the question.'; }
    }
}
$val = fn($k, $d = '') => e($_POST[$k] ?? $q[$k] ?? $d);
$selectedSubject = (int)($_POST['subject_id'] ?? $q['subject_id'] ?? $_GET['subject_id'] ?? 0);
$curType = $_POST['question_type'] ?? $q['question_type'] ?? 'mcq';
$optText = fn($l) => e($_POST["option_$l"] ?? (array_column($opts, 'option_text', 'option_label')[$l] ?? ''));
$correctLbl = $_POST['correct_option'] ?? (array_column(array_filter($opts, fn($o) => $o['is_correct']), 'option_label')[0] ?? '');
$tf = $_POST['tf_answer'] ?? ((($q['question_type'] ?? '') === 'true_false') ? ($q['correct_answer'] ?? '') : '');
$pageTitle = $id ? 'Edit Question' : 'Add Question'; include __DIR__ . '/../header.php';
?>
<h4 class="mb-3"><?= $id ? 'Edit question' : 'Add question' ?></h4>
<?php if ($answered): ?><div class="alert alert-warning">This question already has student answers, so it is locked.</div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div><?php endif; ?>
<div class="card"><div class="card-body"><form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="question_id" value="<?= (int)$id ?>">
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label" for="questionSubject">Subject</label><select name="subject_id" id="questionSubject" class="form-select" required><option value="">Select subject...</option>
      <?php foreach ($subjects as $s) echo '<option value="' . (int)$s['subject_id'] . '"' . ($selectedSubject === (int)$s['subject_id'] ? ' selected' : '') . '>' . e($s['subject_code'] . ' - ' . $s['subject_name']) . '</option>'; ?></select>
      <div class="form-text">The question will be available only to exams for this subject.</div></div>
    <div class="col-md-3"><label class="form-label">Type</label><select name="question_type" id="qtype" class="form-select">
      <?php foreach (['mcq' => 'Multiple choice', 'true_false' => 'True / False', 'short_answer' => 'Short answer'] as $k => $lbl) echo '<option value="' . $k . '"' . ($curType === $k ? ' selected' : '') . '>' . $lbl . '</option>'; ?></select></div>
    <div class="col-md-3"><label class="form-label">Difficulty</label><select name="difficulty" class="form-select">
      <?php foreach (['easy', 'medium', 'hard'] as $d) echo '<option' . (($_POST['difficulty'] ?? $q['difficulty'] ?? 'medium') === $d ? ' selected' : '') . '>' . $d . '</option>'; ?></select></div>
    <div class="col-md-2"><label class="form-label">Marks</label><input type="number" step="0.5" min="0.5" name="marks" class="form-control" value="<?= $val('marks', '1') ?>" required></div>
    <div class="col-12"><label class="form-label">Question text</label><textarea name="question_text" rows="3" class="form-control" required><?= $val('question_text') ?></textarea></div>
  </div>
  <div id="sec-mcq" class="mt-3"><label class="form-label">Options (select the correct one)</label>
    <?php foreach (['A', 'B', 'C', 'D'] as $l): ?><div class="input-group mb-2"><div class="input-group-text"><input class="form-check-input mt-0" type="radio" name="correct_option" value="<?= $l ?>" <?= $correctLbl === $l ? 'checked' : '' ?>></div>
      <span class="input-group-text"><?= $l ?></span><input name="option_<?= $l ?>" class="form-control" value="<?= $optText($l) ?>"></div><?php endforeach; ?></div>
  <div id="sec-tf" class="mt-3"><label class="form-label d-block">Correct answer</label>
    <?php foreach (['True', 'False'] as $o): ?><div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="tf_answer" value="<?= $o ?>" <?= $tf === $o ? 'checked' : '' ?>><label class="form-check-label"><?= $o ?></label></div><?php endforeach; ?></div>
  <div id="sec-short" class="mt-3"><label class="form-label">Model answer / marking guide (visible to examiners only)</label><textarea name="model_answer" rows="2" class="form-control"><?= e($_POST['model_answer'] ?? (($q['question_type'] ?? '') === 'short_answer' ? $q['correct_answer'] : '')) ?></textarea></div>
  <div class="mt-4"><button class="btn btn-navy" <?= $answered ? 'disabled' : '' ?>>Save question</button> <a class="btn btn-outline-secondary" href="questions.php">Back</a></div>
</form></div></div>
<script>
const qt = document.getElementById('qtype');
function showSec() { ['mcq','tf','short'].forEach(s => document.getElementById('sec-' + s).style.display = 'none');
  document.getElementById({mcq:'sec-mcq', true_false:'sec-tf', short_answer:'sec-short'}[qt.value]).style.display = 'block'; }
qt.addEventListener('change', showSec); showSec();
</script>
<?php include __DIR__ . '/../footer.php'; ?>

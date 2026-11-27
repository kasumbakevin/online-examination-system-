<?php
require_once __DIR__ . '/functions.php';

function exam_version_labels(): array {
    return ['A', 'B', 'C', 'D', 'E'];
}

function exam_question_ids(int $examId): array {
    $st = db()->prepare('SELECT question_id FROM examination_questions WHERE exam_id=? ORDER BY question_order, question_id');
    $st->execute([$examId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function shuffled_question_ids(array $ids): array {
    $ids = array_values($ids);
    for ($i = count($ids) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
    }
    return $ids;
}

function generate_version_sequences(array $ids, int $count = 5): array {
    $ids = array_values(array_map('intval', $ids));
    $count = max(1, min($count, count(exam_version_labels())));
    if (!$ids) return [];
    $sequences = []; $keys = [];
    if (count($ids) > 1) {
        for ($try = 0; $try < 800 && count($sequences) < $count; $try++) {
            $candidate = shuffled_question_ids($ids);
            $key = implode(',', $candidate);
            if (isset($keys[$key])) continue;
            $keys[$key] = true; $sequences[] = $candidate;
        }
    } else {
        $sequences[] = $ids; $keys[implode(',', $ids)] = true;
    }
    if (count($sequences) < $count) {
        $fallbacks = [];
        for ($r = 0; $r < count($ids); $r++) $fallbacks[] = array_merge(array_slice($ids, $r), array_slice($ids, 0, $r));
        $fallbacks[] = array_reverse($ids);
        foreach ($fallbacks as $candidate) {
            if (count($sequences) >= $count) break;
            $key = implode(',', $candidate);
            if (isset($keys[$key])) continue;
            $keys[$key] = true; $sequences[] = $candidate;
        }
    }
    while (count($sequences) < $count) $sequences[] = $sequences[0];
    return array_slice($sequences, 0, $count);
}

function same_question_set(array $a, array $b): bool {
    if (count($a) !== count($b)) return false;
    $x = array_map('intval', $a); $y = array_map('intval', $b);
    sort($x, SORT_NUMERIC); sort($y, SORT_NUMERIC);
    return $x === $y;
}

function exam_versions_for(int $examId): array {
    $st = db()->prepare('SELECT version_id, exam_id, version_label, question_ids, created_at FROM exam_versions WHERE exam_id=? ORDER BY version_label');
    $st->execute([$examId]);
    $rows = $st->fetchAll();
    foreach ($rows as &$row) {
        $decoded = json_decode((string)$row['question_ids'], true);
        $row['ids'] = is_array($decoded) ? array_map('intval', $decoded) : [];
    }
    return $rows;
}

function ensure_exam_versions(int $examId): array {
    $pdo = db();
    $labels = exam_version_labels();
    $ids = exam_question_ids($examId);
    $existing = exam_versions_for($examId);
    $byLabel = [];
    foreach ($existing as $v) $byLabel[$v['version_label']] = $v;
    $valid = count($existing) === count($labels);
    if ($valid) foreach ($labels as $label) {
        if (!isset($byLabel[$label]) || !same_question_set($byLabel[$label]['ids'], $ids)) { $valid = false; break; }
    }
    if ($valid || !$ids) return $existing;
    $n = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE exam_id=?');
    $n->execute([$examId]); $hasAttempts = (int)$n->fetchColumn() > 0;
    $sequences = generate_version_sequences($ids, count($labels));
    $pdo->beginTransaction();
    try {
        if (!$hasAttempts && $existing) {
            $pdo->prepare('DELETE FROM exam_versions WHERE exam_id=?')->execute([$examId]);
            $byLabel = [];
        }
        $ins = $pdo->prepare('INSERT INTO exam_versions (exam_id, version_label, question_ids) VALUES (?,?,?)');
        $upd = $pdo->prepare('UPDATE exam_versions SET question_ids=? WHERE version_id=?');
        foreach ($labels as $i => $label) {
            $json = json_encode($sequences[$i]);
            if (isset($byLabel[$label])) {
                if (!$hasAttempts) $upd->execute([$json, $byLabel[$label]['version_id']]);
            } else {
                $ins->execute([$examId, $label, $json]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('ensure_exam_versions: ' . $e->getMessage());
    }
    return exam_versions_for($examId);
}

function assign_attempt_version(int $attemptId, int $examId): void {
    $versions = ensure_exam_versions($examId);
    if (!$versions) return;
    $st = db()->prepare('SELECT v.version_id, COUNT(a.attempt_id) AS used FROM exam_versions v
                         LEFT JOIN exam_attempts a ON a.version_id=v.version_id
                         WHERE v.exam_id=? GROUP BY v.version_id');
    $st->execute([$examId]);
    $uses = [];
    foreach ($st->fetchAll() as $row) $uses[(int)$row['version_id']] = (int)$row['used'];
    if (!$uses) return;
    $least = min($uses);
    $pool = array_keys($uses, $least, true);
    $chosen = $pool[random_int(0, count($pool) - 1)];
    db()->prepare('UPDATE exam_attempts SET version_id=? WHERE attempt_id=? AND version_id IS NULL')->execute([$chosen, $attemptId]);
}

function attempt_question_ids(int $attemptId, int $examId): array {
    $st = db()->prepare('SELECT v.question_ids FROM exam_attempts a
                         LEFT JOIN exam_versions v ON v.version_id=a.version_id WHERE a.attempt_id=?');
    $st->execute([$attemptId]);
    $decoded = json_decode((string)$st->fetchColumn(), true);
    $ids = is_array($decoded) ? array_map('intval', $decoded) : [];
    $original = exam_question_ids($examId);
    return same_question_set($ids, $original) ? $ids : $original;
}

function questions_in_order(array $ids): array {
    $ids = array_values(array_map('intval', $ids));
    if (!$ids) return [];
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT question_id, question_text, question_type, marks, correct_answer FROM questions WHERE question_id IN ($ph)");
    $st->execute($ids);
    $byId = [];
    foreach ($st->fetchAll() as $row) $byId[(int)$row['question_id']] = $row;
    $out = [];
    foreach ($ids as $id) if (isset($byId[$id])) $out[] = $byId[$id];
    return $out;
}

function version_question_ids(int $examId, string $label): ?array {
    $versions = ensure_exam_versions($examId);
    $label = strtoupper($label);
    $expected = exam_question_ids($examId);
    foreach ($versions as $v) {
        if ($v['version_label'] === $label && same_question_set($v['ids'], $expected)) return $v['ids'];
    }
    return null;
}

function validate_exam_versions(int $examId): array {
    $issues = [];
    $expected = exam_question_ids($examId);
    if (!$expected) return ['This examination has no questions.'];
    $versions = ensure_exam_versions($examId);
    $labels = exam_version_labels();
    if (count($versions) !== count($labels)) $issues[] = 'Expected ' . count($labels) . ' versions; found ' . count($versions) . '.';
    $seenLabels = []; $seenSequences = [];
    foreach ($versions as $v) {
        $label = $v['version_label'];
        if (!in_array($label, $labels, true)) $issues[] = 'Unexpected version label ' . $label . '.';
        if (isset($seenLabels[$label])) $issues[] = 'Duplicate version label ' . $label . '.';
        $seenLabels[$label] = true;
        if (!same_question_set($v['ids'], $expected)) { $issues[] = 'Version ' . $label . ' does not contain the same question set as the examination.'; continue; }
        $key = implode(',', $v['ids']);
        if (count($expected) > 1 && isset($seenSequences[$key])) $issues[] = 'Version ' . $label . ' repeats the sequence of ' . $seenSequences[$key] . '.';
        $seenSequences[$key] = $label;
    }
    foreach ($labels as $label) if (!isset($seenLabels[$label])) $issues[] = 'Missing version ' . $label . '.';
    $sum = array_sum(array_column(questions_in_order($expected), 'marks'));
    $st = db()->prepare('SELECT total_marks FROM examinations WHERE exam_id=?');
    $st->execute([$examId]); $total = (float)$st->fetchColumn();
    if (abs($sum - $total) > 0.001) $issues[] = 'Question marks total ' . $sum . ' but the examination total is ' . $total . '.';
    $st = db()->prepare('SELECT a.attempt_id, a.version_id, v.question_ids FROM exam_attempts a
                         LEFT JOIN exam_versions v ON v.version_id=a.version_id WHERE a.exam_id=?');
    $st->execute([$examId]);
    foreach ($st->fetchAll() as $a) {
        if ($a['version_id'] === null) continue;
        $decoded = json_decode((string)$a['question_ids'], true);
        if (!is_array($decoded) || !same_question_set($decoded, $expected)) $issues[] = 'Attempt ' . $a['attempt_id'] . ' uses a version whose question set no longer matches the examination.';
    }
    return $issues;
}

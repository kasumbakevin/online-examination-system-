<?php
require_once __DIR__ . '/../includes/auth_check.php'; require_role('student');
require_once __DIR__ . '/../includes/exam_engine.php';
$stu = current_student(); $pdo = db();
$aid = (int)($_GET['attempt'] ?? 0);
$st = $pdo->prepare('SELECT a.*, TIMESTAMPDIFF(SECOND, NOW(), a.deadline_at) AS seconds_left, e.title, e.instructions
                     FROM exam_attempts a JOIN examinations e ON e.exam_id=a.exam_id WHERE a.attempt_id=? AND a.student_id=?');
$st->execute([$aid, $stu['student_id']]); $att = $st->fetch();
if (!$att) { http_response_code(403); exit('403 Forbidden - this attempt does not belong to you.'); }
if ($att['status'] !== 'in_progress') { flash('info', 'This exam has already been submitted.'); redirect('student/results.php'); }
if ((int)$att['seconds_left'] <= 0) {
    finalize_attempt($aid); flash('warning', 'Time expired - your exam was submitted automatically.'); redirect('student/results.php');
}
$questions = questions_in_order(attempt_question_ids($aid, (int)$att['exam_id']));
$initialIndex = min((int)$att['current_question_index'], count($questions));
$visibleQuestions = array_slice($questions, $initialIndex);
$os = $pdo->prepare('SELECT o.option_id, o.question_id, o.option_label, o.option_text FROM question_options o
                     JOIN examination_questions eq ON eq.question_id=o.question_id WHERE eq.exam_id=? ORDER BY o.question_id, o.option_label');
$os->execute([$att['exam_id']]); $opts = [];
foreach ($os->fetchAll() as $o) $opts[$o['question_id']][] = $o;
$as = $pdo->prepare('SELECT question_id, selected_option_id, answer_text, is_locked FROM student_answers WHERE attempt_id=?');
$as->execute([$aid]); $saved = array_column($as->fetchAll(), null, 'question_id');
$answeredBefore = 0;
foreach (array_slice($questions, 0, $initialIndex) as $previousQuestion) {
    $previousAnswer = $saved[$previousQuestion['question_id']] ?? null;
    if ($previousAnswer && ($previousAnswer['selected_option_id'] !== null || trim((string)$previousAnswer['answer_text']) !== '')) $answeredBefore++;
}

$pageTitle = $att['title']; $publicPage = true; $bodyExtraClass = 'exam-lock'; include __DIR__ . '/../includes/header.php';
?>
<style>
  .exam-lock, .exam-lock * { user-select: none !important; -webkit-user-select: none !important; }
  .exam-lock textarea { user-select: text !important; -webkit-user-select: text !important; }
</style>
<nav class="navbar navbar-dark bg-navy sticky-top px-3">
  <div class="d-flex align-items-center gap-2 overflow-hidden">
    <img src="<?= url('assets/images/mru-logo.png') ?>" alt="Muteesa I Royal University" class="exam-mru-logo">
    <span class="navbar-brand mb-0 h6 text-truncate"><?= e($att['title']) ?></span>
  </div>
  <div class="d-flex align-items-center gap-3 text-white"><small id="saveState" class="text-white-50">All changes saved</small>
    <span class="badge bg-light text-dark fs-6" id="timer"><span id="timeText">--:--</span></span></div>
</nav>
<?php if ($att['recording_mode'] !== 'off'): ?>
<div class="container py-3" id="recordingGate">
  <div class="alert alert-warning"><strong>Recording required.</strong> The exam timer is running. Allow camera access<?= $att['recording_mode'] === 'camera_screen' ? ' and choose the screen or window to share' : '' ?> to open the questions. Keep this page open until you submit.</div>
  <button type="button" class="btn btn-navy btn-lg" id="startRecording">Enable recording and continue</button>
  <span class="ms-2 small" id="recordingState">Waiting for permissions</span>
</div>
<?php endif; ?>
<div class="container-fluid py-3" id="examContent" <?= $att['recording_mode'] !== 'off' ? 'hidden' : '' ?>><div class="row g-3">
  <div class="col-lg-9"><div class="card"><div class="card-body">
  <?php foreach ($visibleQuestions as $i => $q): $absoluteIndex = $initialIndex + $i; $sv = $saved[$q['question_id']] ?? null; $locked = $sv && (int)$sv['is_locked']; ?>
    <div class="qpane" data-qid="<?= (int)$q['question_id'] ?>" data-index="<?= $absoluteIndex ?>" data-type="<?= e($q['question_type']) ?>" style="display:none">
      <div class="d-flex justify-content-between text-muted small mb-2"><span>Question <?= $absoluteIndex + 1 ?> of <?= count($questions) ?></span><span><?= e($q['marks'] + 0) ?> mark(s)</span></div>
      <h5 class="mb-3 question-copy" style="white-space:pre-wrap"><?= e($q['question_text']) ?></h5>
      <?php if ($q['question_type'] === 'mcq'): foreach ($opts[$q['question_id']] ?? [] as $o): ?>
        <label class="list-group-item d-block border rounded p-3 mb-2"><input class="form-check-input me-2 ans-opt" type="radio" name="q<?= (int)$q['question_id'] ?>" value="<?= (int)$o['option_id'] ?>" <?= $sv && (int)$sv['selected_option_id'] === (int)$o['option_id'] ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>><strong><?= e($o['option_label']) ?>.</strong> <?= e($o['option_text']) ?></label>
      <?php endforeach; elseif ($q['question_type'] === 'true_false'): foreach (['True', 'False'] as $tf): ?>
        <label class="list-group-item d-block border rounded p-3 mb-2"><input class="form-check-input me-2 ans-tf" type="radio" name="q<?= (int)$q['question_id'] ?>" value="<?= $tf ?>" <?= $sv && $sv['answer_text'] === $tf ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>><?= $tf ?></label>
      <?php endforeach; else: ?>
        <textarea class="form-control ans-text" rows="6" maxlength="5000" placeholder="Type your answer here..." <?= $locked ? 'readonly' : '' ?>><?= e($sv['answer_text'] ?? '') ?></textarea>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
    <div id="examDoneQuestions" class="alert alert-info" hidden>You have reached the end of the question sequence. Submit when ready.</div>
    <div class="d-flex justify-content-end mt-4"><button class="btn btn-navy" id="nextBtn">Save and continue <i class="bi bi-arrow-right"></i></button></div>
  </div></div></div>
  <div class="col-lg-3"><div class="card"><div class="card-header">Question progress</div><div class="card-body">
    <div class="small">Questions are presented in your assigned order. You cannot return to a question after continuing.</div>
    <div class="small mt-3"><strong id="answeredCount"><?= $answeredBefore ?></strong> of <?= count($questions) ?> answered</div>
    <button class="btn btn-success w-100 mt-3" data-bs-toggle="modal" data-bs-target="#submitModal"><i class="bi bi-send-check"></i> Submit exam</button>
    <div class="small text-muted mt-3">Candidate: <?= e($stu['full_name']) ?><br><?= e($stu['registration_number']) ?></div>
  </div></div></div>
</div></div>

<div class="modal fade" id="submitModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">Submit examination?</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><p class="mb-1">You have answered <strong id="mAnswered">0</strong> of <?= count($questions) ?> questions.</p><p class="text-muted small mb-0">You cannot change your answers after submitting.</p></div>
  <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep working</button>
    <form method="post" action="submit_exam.php" id="submitForm" class="d-inline"><?= csrf_field() ?><input type="hidden" name="attempt_id" value="<?= $aid ?>"><button class="btn btn-success">Yes, submit</button></form></div>
</div></div></div>

<script>
const ATTEMPT = <?= $aid ?>, CSRF = <?= json_encode(csrf_token()) ?>, SAVE_URL = 'save_answer.php';
const RECORDING_MODE = <?= json_encode($att['recording_mode']) ?>;
const CANDIDATE_WATERMARK = <?= json_encode($stu['full_name'] . ' · ' . $stu['registration_number']) ?>;
let secondsLeft = <?= (int)$att['seconds_left'] ?>, endAt = performance.now() + secondsLeft * 1000;
const panes = [...document.querySelectorAll('.qpane')];
let cur = 0, completedAnswered = <?= $answeredBefore ?>, pending = 0, submitting = false;
let saveChain = Promise.resolve(), recorder = null, mediaTracks = [], drawTimer = null, recordingQueue = Promise.resolve(), recordingSequence = 0, recordingId = 0, recordingBroken = false, recordingSessionStarted = false, recordingFinishPromise = null;

function isAnswered(p) {
  if (p.dataset.type === 'short_answer') return p.querySelector('.ans-text').value.trim() !== '';
  return !!p.querySelector('input:checked');
}
function refreshPalette() {
  let n = completedAnswered;
  panes.forEach(p => { if (isAnswered(p)) n++; });
  document.getElementById('answeredCount').textContent = n; document.getElementById('mAnswered').textContent = n;
}
function show(i) {
  cur = Math.max(0, Math.min(panes.length, i));
  panes.forEach((p, k) => p.style.display = k === cur ? 'block' : 'none');
  document.getElementById('examDoneQuestions').hidden = cur < panes.length;
  document.getElementById('nextBtn').disabled = cur >= panes.length;
  refreshPalette();
}
function setState(t, bad) { const s = document.getElementById('saveState'); s.textContent = t; s.className = bad ? 'text-warning' : 'text-white-50'; }
function logEvent(type, details) {
  const fd = new FormData(); fd.append('csrf', CSRF); fd.append('attempt_id', ATTEMPT); fd.append('event_type', type);
  if (details) fd.append('details', details.slice(0, 255));
  fetch('security_event.php', {method: 'POST', body: fd, credentials: 'same-origin', keepalive: true}).catch(() => {});
}
function lockPane(p) {
  p.querySelectorAll('input, textarea').forEach(el => { if (el.type === 'radio') el.disabled = true; else el.readOnly = true; });
}
function save(pane, advance) {
  const operation = async () => {
    const fd = new FormData(); fd.append('csrf', CSRF); fd.append('attempt_id', ATTEMPT);
    fd.append('question_id', pane.dataset.qid); fd.append('question_index', pane.dataset.index); fd.append('advance', advance ? '1' : '0');
    const t = pane.dataset.type;
    if (t === 'mcq') { const c = pane.querySelector('input:checked'); fd.append('option_id', c ? c.value : ''); }
    else if (t === 'true_false') { const c = pane.querySelector('input:checked'); fd.append('answer_text', c ? c.value : ''); }
    else fd.append('answer_text', pane.querySelector('.ans-text').value);
    pending++; setState('Saving...');
    try {
      const r = await fetch(SAVE_URL, {method: 'POST', body: fd, credentials: 'same-origin'});
      const j = await r.json();
      if (!r.ok || !j.ok) { if (j && j.expired) { location.href = 'submit_exam.php?expired=' + ATTEMPT; return null; } throw new Error(j.error || 'Could not save'); }
      if (typeof j.seconds_left === 'number') endAt = performance.now() + j.seconds_left * 1000;
      if (j.locked) lockPane(pane);
      setState('All changes saved');
      return j;
    } finally { pending--; }
  };
  const task = saveChain.then(operation);
  saveChain = task.catch(() => {});
  return task;
}
panes.forEach(p => {
  p.querySelectorAll('input[type=radio]').forEach(r => r.addEventListener('change', async () => {
    refreshPalette(); try { await save(p, false); } catch (e) { setState('Not saved - check your connection', true); }
  }));
  const ta = p.querySelector('.ans-text');
  if (ta) {
    let tm;
    ta.addEventListener('input', e => {
      refreshPalette(); setState('Typing...');
      if (e.inputType === 'insertFromPaste' || (e.inputType === 'insertText' && e.data && e.data.length > 40)) logEvent('paste_suspected', 'Large text insertion detected');
      clearTimeout(tm); tm = setTimeout(() => save(p, false).catch(() => setState('Not saved - check your connection', true)), 900); p._answerSaveTimer = tm;
    });
    ta.addEventListener('blur', () => save(p, false).catch(() => setState('Not saved - check your connection', true)));
  }
});
document.getElementById('nextBtn').onclick = async () => {
  if (cur >= panes.length) return;
  clearTimeout(panes[cur]._answerSaveTimer);
  try {
    const pane = panes[cur], result = await save(pane, true);
    if (result) {
      if (isAnswered(pane)) completedAnswered++;
      pane.remove(); panes.shift(); show(0);
    }
  }
  catch (e) { setState('Could not save - stay on this question and retry', true); }
};

const timeText = document.getElementById('timeText'), timerBox = document.getElementById('timer');
function autoSubmit() { if (!submitting) document.getElementById('submitForm').requestSubmit(); }
setInterval(() => {
  const s = Math.max(0, Math.round((endAt - performance.now()) / 1000));
  const m = Math.floor(s / 60), sec = s % 60, h = Math.floor(m / 60);
  timeText.textContent = (h ? h + ':' + String(m % 60).padStart(2, '0') : String(m).padStart(2, '0')) + ':' + String(sec).padStart(2, '0');
  if (s <= 300) timerBox.className = 'badge bg-danger fs-6';
  if (s === 0) autoSubmit();
}, 500);

['copy','cut','paste'].forEach(eventName => document.addEventListener(eventName, e => {
  e.preventDefault(); logEvent(eventName + '_attempt');
}));
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('keydown', e => {
  const key = e.key.toLowerCase(), mod = e.ctrlKey || e.metaKey;
  if (e.key === 'PrintScreen') logEvent('screenshot_key', 'PrintScreen key detected; operating-system capture cannot be blocked by a webpage');
  if (mod && ['c','x','v','p','s','u','f'].includes(key)) {
    e.preventDefault(); logEvent(key === 'v' ? 'paste_attempt' : key === 'c' ? 'copy_attempt' : key === 'x' ? 'cut_attempt' : 'print_attempt', 'Keyboard shortcut');
  }
});
document.addEventListener('visibilitychange', () => { if (document.hidden) logEvent('visibility_hidden', 'Exam tab became hidden'); });
document.addEventListener('fullscreenchange', () => { if (!document.fullscreenElement) logEvent('fullscreen_exit'); });

async function postRecordingStatus(status) {
  const fd = new FormData(); fd.append('csrf', CSRF); fd.append('attempt_id', ATTEMPT); fd.append('recording_id', recordingId); fd.append('status', status);
  const r = await fetch('recording_stop.php', {method: 'POST', body: fd, credentials: 'same-origin'});
  const j = await r.json(); if (!r.ok || !j.ok) throw new Error(j.error || 'Recording status was not saved');
}
function queueRecordingChunk(blob) {
  if (!blob.size) return;
  const sequence = recordingSequence++;
  recordingQueue = recordingQueue.then(async () => {
    if (recordingBroken) return;
    const fd = new FormData(); fd.append('csrf', CSRF); fd.append('attempt_id', ATTEMPT); fd.append('recording_id', recordingId);
    fd.append('sequence', sequence); fd.append('chunk', blob, 'chunk.webm');
    const r = await fetch('recording_chunk.php', {method: 'POST', body: fd, credentials: 'same-origin'});
    const j = await r.json(); if (!r.ok || !j.ok) throw new Error(j.error || 'Chunk upload failed');
  }).catch(e => {
    recordingBroken = true; document.getElementById('recordingState').textContent = 'Recording upload failed: ' + e.message;
    logEvent('recording_error', e.message);
  });
}
async function finishRecording(status) {
  if (recordingFinishPromise) return recordingFinishPromise;
  recordingFinishPromise = (async () => {
    if (drawTimer) clearInterval(drawTimer);
    if (recorder && recorder.state !== 'inactive') await new Promise(resolve => { recorder.addEventListener('stop', resolve, {once:true}); recorder.stop(); });
    mediaTracks.forEach(t => t.stop());
    await recordingQueue;
    try { await postRecordingStatus(recordingBroken ? 'interrupted' : status); }
    catch (e) { document.getElementById('recordingState').textContent = 'Could not confirm recording status: ' + e.message; }
  })();
  return recordingFinishPromise;
}
async function beginRecording() {
  const status = document.getElementById('recordingState'), button = document.getElementById('startRecording');
  button.disabled = true; status.textContent = 'Requesting camera and screen permissions...';
  let camera, screen, combined;
  try {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) throw new Error('Camera capture is not supported or this page is not using HTTPS/localhost.');
    camera = await navigator.mediaDevices.getUserMedia({video: true, audio: false});
    if (RECORDING_MODE === 'camera_screen') {
      if (!navigator.mediaDevices.getDisplayMedia) throw new Error('Screen capture is not supported by this browser.');
      screen = await navigator.mediaDevices.getDisplayMedia({video: true, audio: false});
    }
    const cameraVideo = document.createElement('video'); cameraVideo.muted = true; cameraVideo.playsInline = true; cameraVideo.srcObject = camera;
    const screenVideo = document.createElement('video'); screenVideo.muted = true; screenVideo.playsInline = true;
    if (screen) screenVideo.srcObject = screen;
    await cameraVideo.play(); if (screen) await screenVideo.play();
    const canvas = document.createElement('canvas'), ctx = canvas.getContext('2d');
    const baseVideo = screen ? screenVideo : cameraVideo;
    const sourceWidth = baseVideo.videoWidth || 640, sourceHeight = baseVideo.videoHeight || 360;
    const scale = Math.min(1, 1280 / sourceWidth, 720 / sourceHeight);
    canvas.width = Math.round(sourceWidth * scale); canvas.height = Math.round(sourceHeight * scale);
    const paint = () => {
      ctx.drawImage(baseVideo, 0, 0, canvas.width, canvas.height);
      if (screen) {
        const w = Math.round(canvas.width * 0.22), h = Math.round(w * ((cameraVideo.videoHeight || 3) / (cameraVideo.videoWidth || 4)));
        ctx.drawImage(cameraVideo, canvas.width - w - 16, canvas.height - h - 48, w, h);
      }
      ctx.fillStyle = 'rgba(0,0,0,.55)'; ctx.fillRect(0, canvas.height - 30, canvas.width, 30);
      ctx.fillStyle = '#fff'; ctx.font = '16px sans-serif'; ctx.fillText(CANDIDATE_WATERMARK, 12, canvas.height - 9);
    };
    paint(); drawTimer = setInterval(paint, 100);
    combined = canvas.captureStream(10); mediaTracks = [...camera.getTracks(), ...(screen ? screen.getTracks() : []), ...combined.getTracks()];
    const types = ['video/webm;codecs=vp8','video/webm;codecs=vp9','video/webm','video/mp4'];
    const mime = types.find(t => MediaRecorder.isTypeSupported(t));
    if (!mime) throw new Error('This browser cannot create a supported video recording.');
    const fd = new FormData(); fd.append('csrf', CSRF); fd.append('attempt_id', ATTEMPT); fd.append('mime_type', mime);
    const startResponse = await fetch('recording_start.php', {method:'POST', body:fd, credentials:'same-origin'});
    const startData = await startResponse.json();
    if (!startResponse.ok || !startData.ok) throw new Error(startData.error || 'Could not start recording storage');
    recordingSessionStarted = true;
    recordingId = startData.recording_id; recordingSequence = startData.next_sequence;
    recorder = new MediaRecorder(combined, {mimeType:mime, videoBitsPerSecond:350000});
    recorder.addEventListener('dataavailable', e => queueRecordingChunk(e.data));
    recorder.start(10000);
    if (screen) screen.getVideoTracks()[0].addEventListener('ended', () => {
      logEvent('recording_interrupted', 'Screen sharing stopped');
      status.textContent = 'Screen sharing stopped. Recording is interrupted; contact the exam supervisor.';
      finishRecording('interrupted');
    });
    camera.getVideoTracks()[0].addEventListener('ended', () => {
      logEvent('recording_interrupted', 'Camera stopped');
      status.textContent = 'Camera stopped. Recording is interrupted; contact the exam supervisor.';
      finishRecording('interrupted');
    });
    document.getElementById('recordingGate').hidden = true; document.getElementById('examContent').hidden = false;
    status.textContent = 'Recording active';
  } catch (e) {
    if (drawTimer) clearInterval(drawTimer);
    [...(camera ? camera.getTracks() : []), ...(screen ? screen.getTracks() : []), ...(combined ? combined.getTracks() : [])].forEach(t => t.stop());
    button.disabled = false; status.textContent = e.message;
    if (recordingSessionStarted) {
      try { await postRecordingStatus('failed'); } catch (statusError) { status.textContent += ' Could not update recording status: ' + statusError.message; }
    }
    logEvent('recording_error', e.message);
  }
}
if (RECORDING_MODE !== 'off') document.getElementById('startRecording').addEventListener('click', beginRecording);
document.getElementById('submitForm').addEventListener('submit', async e => {
  if (submitting) return;
  e.preventDefault(); submitting = true;
  const form = e.target, button = form.querySelector('button'); button.disabled = true;
  try {
    await saveChain;
    if (recorder) await finishRecording('completed');
    form.submit();
  } catch (err) {
    submitting = false; button.disabled = false; setState('Could not finish saving. Retry submission.', true);
  }
});
window.addEventListener('beforeunload', e => {
  if (!submitting && recorder && recorder.state === 'recording') { e.preventDefault(); e.returnValue = ''; }
});
show(cur);
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>

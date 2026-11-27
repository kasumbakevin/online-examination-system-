<?php
/** Shared helpers: sessions, CSRF, flash messages, validation, logging. */
require_once __DIR__ . '/../config/database.php';

function start_secure_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
            'secure' => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}
start_secure_session();

/** Escape output (XSS protection). */
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }

function redirect(string $path): never { header('Location: ' . url($path)); exit; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function render_flash(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $cls = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'][$f['type']] ?? 'info';
        $out .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">' . e($f['msg'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- Input helpers ---------- */
function post(string $key, string $default = ''): string { return trim((string)($_POST[$key] ?? $default)); }
function valid_password(string $p): bool {
    return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p);
}

/* ---------- Settings & logging ---------- */
function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$key] ?? $default;
}
function log_activity(?int $userId, string $action, string $details = ''): void {
    $st = db()->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)');
    $st->execute([$userId, $action, mb_substr($details, 0, 500), $_SERVER['REMOTE_ADDR'] ?? null]);
}

/* ---------- Grading (used in later phases) ---------- */
function grade_for(float $percent): string {
    foreach (['A', 'B', 'C', 'D'] as $g) {
        if ($percent >= (float)setting("grade_$g", '0')) return $g;
    }
    return 'F';
}

function academic_year_options(): array {
    $currentYear = (int)date('Y');
    $options = [];
    for ($year = 2010; $year <= $currentYear + 5; $year++) {
        $options[] = $year . '/' . ($year + 1);
    }
    return $options;
}

function student_photo_storage_dir(): string {
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'student-photos';
}

function student_photo_file(?string $filename): ?string {
    if (!$filename || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $filename)) return null;
    return student_photo_storage_dir() . DIRECTORY_SEPARATOR . $filename;
}

function delete_student_photo(?string $filename): void {
    $path = student_photo_file($filename);
    if ($path !== null && is_file($path) && !unlink($path)) {
        error_log('Could not delete student photo: ' . basename($path));
    }
}

function dashboard_path(string $role): string { return "$role/dashboard.php"; }

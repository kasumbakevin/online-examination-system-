<?php
/**
 * Include at the top of every protected page, after setting $requiredRole
 * ('admin' | 'examiner' | 'student'). Enforces login, role and idle timeout server-side.
 */
require_once __DIR__ . '/functions.php';

function require_role(string $role): void {
    if (empty($_SESSION['user_id'])) {
        flash('warning', 'Please log in to continue.');
        redirect('auth/login.php');
    }
    $timeout = (int)setting('session_timeout_minutes', '30') * 60;
    if (time() - ($_SESSION['last_activity'] ?? 0) > $timeout) {
        session_unset(); session_destroy(); session_start();
        flash('warning', 'Your session expired. Please log in again.');
        redirect('auth/login.php');
    }
    $_SESSION['last_activity'] = time();

    // Re-check the account is still active in the database on every request.
    $st = db()->prepare('SELECT status, role FROM users WHERE user_id = ?');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u || $u['status'] !== 'active') {
        session_unset(); session_destroy(); session_start();
        flash('error', 'Your account is inactive.');
        redirect('auth/login.php');
    }
    if ($u['role'] !== $role) {
        http_response_code(403);
        exit('403 Forbidden - you do not have permission to view this page.');
    }
}

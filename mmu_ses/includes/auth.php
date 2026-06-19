<?php
/**
 * Authentication helpers
 * --------------------------------------------------------------------
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function is_student(): bool {
    return is_logged_in() && $_SESSION['role'] === 'student';
}

function is_admin(): bool {
    return is_logged_in() && $_SESSION['role'] === 'admin';
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function require_student(): void {
    require_login();
    if (!is_student()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function current_user(): array {
    return [
        'id'        => $_SESSION['user_id']    ?? null,
        'role'      => $_SESSION['role']       ?? null,
        'full_name' => $_SESSION['full_name']  ?? '',
        'login_id'  => $_SESSION['login_id']   ?? '',
        'programme' => $_SESSION['programme']  ?? '',
        'trimester' => $_SESSION['trimester']  ?? 0,
    ];
}

/**
 * Returns the base URL for the application.
 * Detects whether we're in a subfolder (e.g. /mmu_ses/) under htdocs.
 */
function base_url(string $path = ''): string {
    $script = $_SERVER['SCRIPT_NAME'];
    // strip the script name and any /student or /admin
    $dir = str_replace('\\', '/', dirname($script));
    if (basename($dir) === 'student' || basename($dir) === 'admin') {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    return $dir . '/' . ltrim($path, '/');
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function flash_set(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function flash_render(): string {
    $f = flash_get();
    if (!$f) return '';
    $cls = 'alert-info';
    switch ($f['type']) {
        case 'success': $cls = 'alert-success'; break;
        case 'error':   $cls = 'alert-error';   break;
        case 'warning': $cls = 'alert-warning'; break;
    }
    return '<div class="alert ' . $cls . '">' . e($f['message']) . '</div>';
}

<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_role(): string {
    return (string)($_SESSION['role'] ?? '');
}

function is_admin(): bool {
    return current_role() === 'QuanLy';
}

function can_operate(): bool {
    return in_array(current_role(), ['QuanLy', 'LeTan'], true);
}

function require_login(): void {
    if (!is_logged_in()) {
        $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
        redirect('login.php?next=' . urlencode($next));
    }
}

/** @param array<int, string> $allowed */
function require_roles(array $allowed): void {
    require_login();
    if (!in_array(current_role(), $allowed, true)) {
        flash('Bạn không có quyền truy cập chức năng này.', 'danger');
        redirect('index.php');
    }
}

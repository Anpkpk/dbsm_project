<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $maKS = post_int('ma_ks', 0);
    if (!set_active_hotel($maKS)) {
        flash('Bạn không có quyền chuyển sang khách sạn này.', 'danger');
    }
    $return = safe_internal_next(post_str('return', 'index.php'));
    redirect($return);
}

redirect('index.php');


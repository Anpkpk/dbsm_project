<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Tự động hết phiên sau 30 phút không hoạt động
if (isset($_SESSION['user_id'])) {
    $last = (int)($_SESSION['last_activity'] ?? time());
    if (time() - $last > SESSION_TIMEOUT_SEC) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Phiên làm việc đã hết hạn sau 30 phút không hoạt động. Vui lòng đăng nhập lại.', 'warning');
        if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'login.php') {
            redirect('login.php');
        }
    }
    $_SESSION['last_activity'] = time();
}

// =====================================================================
//  CSRF Protection
// =====================================================================
function csrf_token(): string {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $sent = (string)($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $real = (string)($_SESSION['_csrf_token'] ?? '');
    if ($real === '' || !hash_equals($real, $sent)) {
        http_response_code(403);
        exit('Yêu cầu bị từ chối: thiếu hoặc sai mã bảo mật CSRF.');
    }
}

// =====================================================================
//  Authentication & Multi-Hotel Context
// =====================================================================
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function is_chain_admin(): bool {
    return !empty($_SESSION['is_chain_admin']);
}

/**
 * Danh sách khách sạn mà nhân viên hiện tại được phép truy cập (server-side).
 * @return array<int, array<string, mixed>>
 */
function user_hotels(): array {
    if (!is_logged_in()) {
        return [];
    }
    if (is_chain_admin()) {
        return db_query("SELECT MaKS, MaCode, TenKS, ThanhPho, 'QuanTriChuoi' AS VaiTro FROM KHACH_SAN ORDER BY MaKS");
    }
    return db_query(
        'SELECT ks.MaKS, ks.MaCode, ks.TenKS, ks.ThanhPho, nvks.VaiTro
         FROM NHAN_VIEN_KHACH_SAN nvks
         JOIN KHACH_SAN ks ON ks.MaKS = nvks.MaKS
         WHERE nvks.MaNV = ?
         ORDER BY ks.MaKS',
        [(int)$_SESSION['user_id']]
    );
}

/**
 * Lấy MaKS đang chọn từ session (luôn kiểm tra lại quyền truy cập ở server).
 * Trả về 0 nếu là Quản trị chuỗi đang xem "Toàn chuỗi".
 */
function active_hotel_id(): int {
    if (!is_logged_in()) {
        return 0;
    }
    $sel = (int)($_SESSION['active_hotel_id'] ?? 0);
    if (is_chain_admin()) {
        return $sel >= 0 ? $sel : 0;
    }
    $hotels = user_hotels();
    if (!$hotels) {
        return 0;
    }
    foreach ($hotels as $h) {
        if ((int)$h['MaKS'] === $sel) {
            return $sel;
        }
    }
    // Fallback an toàn về khách sạn đầu tiên được phân quyền
    $first = (int)$hotels[0]['MaKS'];
    $_SESSION['active_hotel_id'] = $first;
    $_SESSION['role'] = (string)$hotels[0]['VaiTro'];
    return $first;
}

/** @return array<string, mixed>|null */
function active_hotel(): ?array {
    $id = active_hotel_id();
    if ($id <= 0) {
        return null;
    }
    foreach (user_hotels() as $h) {
        if ((int)$h['MaKS'] === $id) {
            return $h;
        }
    }
    return null;
}

function set_active_hotel(int $maKS): bool {
    if (is_chain_admin()) {
        if ($maKS === 0) {
            $_SESSION['active_hotel_id'] = 0;
            $_SESSION['role'] = 'QuanTriChuoi';
            return true;
        }
        $exists = db_query('SELECT MaKS FROM KHACH_SAN WHERE MaKS = ?', [$maKS], true);
        if ($exists) {
            $_SESSION['active_hotel_id'] = $maKS;
            $_SESSION['role'] = 'QuanTriChuoi';
            return true;
        }
        return false;
    }
    foreach (user_hotels() as $h) {
        if ((int)$h['MaKS'] === $maKS) {
            $_SESSION['active_hotel_id'] = $maKS;
            $_SESSION['role'] = (string)$h['VaiTro'];
            return true;
        }
    }
    return false;
}

function current_role(): string {
    if (is_chain_admin()) {
        return 'QuanTriChuoi';
    }
    $h = active_hotel();
    return $h ? (string)$h['VaiTro'] : (string)($_SESSION['role'] ?? '');
}

function is_admin(): bool {
    return in_array(current_role(), ['QuanTriChuoi', 'QuanLyKS'], true);
}

function can_operate(): bool {
    return in_array(current_role(), ['QuanTriChuoi', 'QuanLyKS', 'LeTan'], true);
}

function can_finance(): bool {
    return in_array(current_role(), ['QuanTriChuoi', 'QuanLyKS', 'KeToan'], true);
}

function can_housekeep(): bool {
    return in_array(current_role(), ['QuanTriChuoi', 'QuanLyKS', 'LeTan', 'BuongPhong'], true);
}

function require_login(): void {
    if (!is_logged_in()) {
        $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
        redirect('login.php?next=' . urlencode($next));
    }
    if (!is_chain_admin() && active_hotel_id() <= 0) {
        http_response_code(403);
        exit('Tài khoản của bạn chưa được phân công vào khách sạn nào.');
    }
}

/** @param array<int, string> $allowed */
function require_roles(array $allowed): void {
    require_login();
    if (!in_array(current_role(), $allowed, true)) {
        http_response_code(403);
        flash('Bạn không có quyền truy cập chức năng này.', 'danger');
        redirect('index.php');
    }
}

function require_chain_admin(): void {
    require_login();
    if (!is_chain_admin()) {
        http_response_code(403);
        exit('403 - Chức năng này chỉ dành cho Quản trị chuỗi khách sạn.');
    }
}

/**
 * Kiểm tra quyền theo bản ghi: ngăn người dùng KS A đổi id trên URL để xem dữ liệu KS B.
 */
function require_record_hotel_access(int $recordMaKS): void {
    require_login();
    if (is_chain_admin()) {
        return;
    }
    foreach (user_hotels() as $h) {
        if ((int)$h['MaKS'] === $recordMaKS) {
            return;
        }
    }
    http_response_code(403);
    exit('403 - Bạn không có quyền truy cập dữ liệu của khách sạn khác.');
}

/**
 * Xác thực mật khẩu hỗ trợ cả password_hash (bcrypt) và SHA2-256 cũ.
 * Nếu khớp SHA2 cũ, tự động nâng cấp lên bcrypt!
 */
function verify_and_upgrade_password(int $maNV, string $plain, string $storedHash): bool {
    if (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2')) {
        return password_verify($plain, $storedHash);
    }
    // Hỗ trợ SHA2-256 cũ để chuyển đổi mượt
    $sha2 = hash('sha256', $plain);
    if (hash_equals(strtolower($storedHash), $sha2)) {
        $newHash = password_hash($plain, PASSWORD_DEFAULT);
        db_exec('UPDATE NHAN_VIEN SET MatKhau = ? WHERE MaNV = ?', [$newHash, $maNV]);
        return true;
    }
    return false;
}

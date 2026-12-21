<?php
declare(strict_types=1);

const TT_PHONG = [
    'Trong'  => ['Trống', 'success'],
    'DangO'  => ['Đang ở', 'danger'],
    'DonDep' => ['Dọn dẹp', 'warning'],
    'BaoTri' => ['Bảo trì', 'secondary'],
];

const TT_DATPHONG = [
    'DaDat'  => ['Đã đặt', 'primary'],
    'DaNhan' => ['Đang ở', 'danger'],
    'DaTra'  => ['Đã trả', 'success'],
    'DaHuy'  => ['Đã hủy', 'secondary'],
];

const PTTT = [
    'TienMat'     => 'Tiền mặt',
    'ChuyenKhoan' => 'Chuyển khoản',
    'TheTinDung'  => 'Thẻ tín dụng',
];

const VAI_TRO = [
    'QuanLy' => 'Quản lý',
    'LeTan'  => 'Lễ tân',
    'KeToan' => 'Kế toán',
];

const GIOI_TINH = [
    'Nam'  => 'Nam',
    'Nu'   => 'Nữ',
    'Khac' => 'Khác',
];

function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function vnd(mixed $v): string {
    if ($v === null || $v === '') {
        return '0 đ';
    }
    return number_format((float)$v, 0, ',', '.') . ' đ';
}

function fmt_date(?string $v): string {
    if (!$v) {
        return '';
    }
    $ts = strtotime($v);
    return $ts ? date('d/m/Y', $ts) : $v;
}

function fmt_dt(?string $v): string {
    if (!$v) {
        return '';
    }
    $ts = strtotime($v);
    return $ts ? date('d/m/Y H:i', $ts) : $v;
}

function post_str(string $key, ?string $default = null): ?string {
    if (!isset($_POST[$key])) {
        return $default;
    }
    $v = trim((string)$_POST[$key]);
    return $v !== '' ? $v : $default;
}

function get_str(string $key, string $default = ''): string {
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
}

function get_int(string $key, int $default = 0): int {
    return isset($_GET[$key]) && is_numeric($_GET[$key]) ? (int)$_GET[$key] : $default;
}

function flash(string $msg, string $cat = 'info'): void {
    $_SESSION['_flashes'][] = [$cat, $msg];
}

/** @return array<int, array{0: string, 1: string}> */
function pop_flashes(): array {
    $list = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $list;
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function redirect_back(string $fallback = 'index.php'): never {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    redirect($ref !== '' ? $ref : $fallback);
}

function badge_phong(string $tt): string {
    $info = TT_PHONG[$tt] ?? [$tt, 'secondary'];
    return sprintf('<span class="badge text-bg-%s">%s</span>', e($info[1]), e($info[0]));
}

function badge_dp(string $tt): string {
    $info = TT_DATPHONG[$tt] ?? [$tt, 'secondary'];
    return sprintf('<span class="badge text-bg-%s">%s</span>', e($info[1]), e($info[0]));
}

function badge_hang(?string $hang): string {
    $map = ['VIP' => 'warning', 'Thân thiết' => 'primary'];
    $color = $map[$hang ?? ''] ?? 'light text-dark border';
    return sprintf('<span class="badge text-bg-%s">%s</span>', $color, e($hang ?: 'Thường'));
}

function render_pager(int $page, int $pages): string {
    if ($pages <= 1) {
        return '';
    }
    $qs = $_GET;
    $link = function (int $p) use ($qs): string {
        $qs['page'] = $p;
        return '?' . http_build_query($qs);
    };
    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);
    $html  = '<nav><ul class="pagination pagination-sm justify-content-end mb-0">';
    $html .= sprintf(
        '<li class="page-item %s"><a class="page-link" href="%s">&laquo;</a></li>',
        $page <= 1 ? 'disabled' : '',
        e($link(max(1, $page - 1)))
    );
    for ($p = $start; $p <= $end; $p++) {
        $html .= sprintf(
            '<li class="page-item %s"><a class="page-link" href="%s">%d</a></li>',
            $p === $page ? 'active' : '',
            e($link($p)),
            $p
        );
    }
    $html .= sprintf(
        '<li class="page-item %s"><a class="page-link" href="%s">&raquo;</a></li>',
        $page >= $pages ? 'disabled' : '',
        e($link(min($pages, $page + 1)))
    );
    $html .= '</ul></nav>';
    return $html;
}

function json_attr(mixed $data): string {
    return htmlspecialchars(json_encode($data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
}

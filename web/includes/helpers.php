<?php
declare(strict_types=1);

const TT_PHONG = [
    'Trong'  => ['Trống', 'success'],
    'DangO'  => ['Đang ở', 'danger'],
    'DonDep' => ['Dọn dẹp', 'warning'],
    'BaoTri' => ['Bảo trì', 'secondary'],
];

const TT_DATPHONG = [
    'ChoCoc' => ['Chờ cọc', 'info'],
    'DaDat'  => ['Đã đặt', 'primary'],
    'DaNhan' => ['Đang ở', 'danger'],
    'DaTra'  => ['Đã trả', 'success'],
    'DaHuy'  => ['Đã hủy', 'secondary'],
    'NoShow' => ['No-show', 'dark'],
];

const PTTT = [
    'TienMat'     => 'Tiền mặt',
    'ChuyenKhoan' => 'Chuyển khoản',
    'TheTinDung'  => 'Thẻ tín dụng',
    'ViDienTu'    => 'Ví điện tử',
];

const LOAI_TT = [
    'DatCoc'    => ['Đặt cọc', 'info'],
    'ThanhToan' => ['Thanh toán', 'success'],
    'HoanTien'  => ['Hoàn tiền', 'danger'],
];

const NGUON_DAT = [
    'TaiQuay'   => 'Tại quầy',
    'DienThoai' => 'Điện thoại',
    'Website'   => 'Website',
    'OTA'       => 'OTA',
];

const VAI_TRO = [
    'QuanTriChuoi' => 'Quản trị chuỗi',
    'QuanLyKS'     => 'Quản lý KS',
    'LeTan'        => 'Lễ tân',
    'KeToan'       => 'Kế toán',
    'BuongPhong'   => 'Buồng phòng',
];

const GIOI_TINH = [
    'Nam'  => 'Nam',
    'Nu'   => 'Nữ',
    'Khac' => 'Khác',
];

const TT_BUONG_PHONG = [
    'ChoDon'    => ['Chờ dọn', 'warning'],
    'DangDon'   => ['Đang dọn', 'info'],
    'HoanThanh' => ['Hoàn thành', 'success'],
];

const LOAI_VIEC_BP = [
    'DonTraPhong' => 'Dọn trả phòng',
    'DonHangNgay' => 'Dọn hằng ngày',
    'SauBaoTri'   => 'Sau bảo trì',
    'YeuCauKhach' => 'Yêu cầu khách',
];

const TT_BAO_TRI = [
    'DaLenLich'    => ['Đã lên lịch', 'info'],
    'DangThucHien' => ['Đang thực hiện', 'warning'],
    'HoanThanh'    => ['Hoàn thành', 'success'],
    'DaHuy'        => ['Đã hủy', 'secondary'],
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

function mask_cccd(?string $cccd): string {
    $s = trim((string)($cccd ?? ''));
    if ($s === '') {
        return '';
    }
    $len = strlen($s);
    if ($len <= 4) {
        return str_repeat('*', $len);
    }
    return str_repeat('*', $len - 4) . substr($s, -4);
}

/** Chỉ cho phép redirect tới đường dẫn nội bộ, từ chối URL ngoài hoặc chuỗi bắt đầu bằng // */
function safe_internal_next(?string $next, string $fallback = 'index.php'): string {
    $next = trim((string)($next ?? ''));
    if ($next === '' || str_starts_with($next, '//') || str_contains($next, '://') || str_contains($next, "\n") || str_contains($next, "\r")) {
        return $fallback;
    }
    if (str_starts_with($next, '/')) {
        return $next;
    }
    if (preg_match('/^[a-zA-Z0-9_.\-\/?&=%#]+$/', $next)) {
        return $next;
    }
    return $fallback;
}

function post_str(string $key, ?string $default = null): ?string {
    if (!isset($_POST[$key])) {
        return $default;
    }
    $v = trim((string)$_POST[$key]);
    return $v !== '' ? $v : $default;
}

function post_int(string $key, int $default = 0): int {
    return isset($_POST[$key]) && is_numeric($_POST[$key]) ? (int)$_POST[$key] : $default;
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

function badge_tt_gd(string $loai): string {
    $info = LOAI_TT[$loai] ?? [$loai, 'secondary'];
    return sprintf('<span class="badge text-bg-%s">%s</span>', e($info[1]), e($info[0]));
}

function export_csv(string $filename, array $headers, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM để mở tiếng Việt chuẩn trên Microsoft Excel
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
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

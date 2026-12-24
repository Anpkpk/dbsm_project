<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
if (current_role() === 'BuongPhong') {
    redirect('housekeeping.php');
}

$ksId = active_hotel_id();
$tu   = get_str('tu') ?: date('Y-m-01');
$den  = get_str('den') ?: date('Y-m-d');
$loai = get_str('loai');
$pt   = get_str('pt');
$page = max(1, get_int('page', 1));

$where = ['DATE(tt.ThoiGian) BETWEEN ? AND ?'];
$args  = [$tu, $den];
if ($ksId > 0) { $where[] = 'tt.MaKS = ?'; $args[] = $ksId; }
if ($loai !== '') { $where[] = 'tt.Loai = ?'; $args[] = $loai; }
if ($pt !== '') { $where[] = 'tt.PhuongThuc = ?'; $args[] = $pt; }
$w = implode(' AND ', $where);

if (get_str('export') === 'csv') {
    $all = db_query(
        "SELECT tt.MaTT, ks.MaCode, dp.MaPhieu, tt.Loai, tt.SoTien, tt.PhuongThuc, tt.MaThamChieu, nv.HoTen, tt.ThoiGian, tt.GhiChu
         FROM THANH_TOAN tt JOIN KHACH_SAN ks ON ks.MaKS=tt.MaKS JOIN DAT_PHONG dp ON dp.MaDP=tt.MaDP
         LEFT JOIN NHAN_VIEN nv ON nv.MaNV=tt.MaNV WHERE {$w} ORDER BY tt.ThoiGian DESC",
        $args
    );
    export_csv('thanh_toan_' . date('Ymd') . '.csv', ['MaTT', 'KS', 'Mã phiếu', 'Loại', 'Số tiền', 'PTTT', 'Tham chiếu', 'Nhân viên', 'Thời gian', 'Ghi chú'], $all);
}

$summary = db_query(
    "SELECT COUNT(*) AS c,
            IFNULL(SUM(CASE WHEN tt.Loai='DatCoc' THEN tt.SoTien ELSE 0 END), 0) AS Coc,
            IFNULL(SUM(CASE WHEN tt.Loai='ThanhToan' THEN tt.SoTien ELSE 0 END), 0) AS TT,
            IFNULL(SUM(CASE WHEN tt.Loai='HoanTien' THEN tt.SoTien ELSE 0 END), 0) AS Hoan
     FROM THANH_TOAN tt WHERE {$w}",
    $args,
    true
);
$total = (int)($summary['c'] ?? 0);
$pages = (int)ceil($total / PAGE_SIZE);
$offset = ($page - 1) * PAGE_SIZE;

$rows = db_query(
    "SELECT tt.*, ks.MaCode, dp.MaPhieu, kh.HoTen AS TenKhach, nv.HoTen AS TenNV
     FROM THANH_TOAN tt
     JOIN KHACH_SAN ks ON ks.MaKS=tt.MaKS
     JOIN DAT_PHONG dp ON dp.MaDP=tt.MaDP
     JOIN KHACH_HANG kh ON kh.MaKH=dp.MaKH
     LEFT JOIN NHAN_VIEN nv ON nv.MaNV=tt.MaNV
     WHERE {$w} ORDER BY tt.ThoiGian DESC, tt.MaTT DESC LIMIT ? OFFSET ?",
    [...$args, PAGE_SIZE, $offset]
);

$exportUrl = '?' . http_build_query([...$_GET, 'export' => 'csv']);
$pageTitle = 'Sổ cái thanh toán';
$pageHeading = 'Sổ cái giao dịch thanh toán (bất biến)';
$activeNav = 'payments';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="card card-body py-2"><small class="text-muted">Đặt cọc</small><div class="fs-5 fw-bold text-info"><?= vnd($summary['Coc'] ?? 0) ?></div></div></div>
  <div class="col-md-3"><div class="card card-body py-2"><small class="text-muted">Thanh toán</small><div class="fs-5 fw-bold text-success"><?= vnd($summary['TT'] ?? 0) ?></div></div></div>
  <div class="col-md-3"><div class="card card-body py-2"><small class="text-muted">Hoàn tiền</small><div class="fs-5 fw-bold text-danger"><?= vnd($summary['Hoan'] ?? 0) ?></div></div></div>
  <div class="col-md-3"><div class="card card-body py-2"><small class="text-muted">Thực thu ròng</small><div class="fs-5 fw-bold text-primary"><?= vnd((float)($summary['Coc'] ?? 0) + (float)($summary['TT'] ?? 0) - (float)($summary['Hoan'] ?? 0)) ?></div></div></div>
</div>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-wallet2"></i> Lịch sử giao dịch (<?= $total ?>)</span>
    <form class="d-flex flex-wrap gap-2">
      <select name="loai" class="form-select form-select-sm" style="width:130px"><option value="">Mọi loại</option><?php foreach (LOAI_TT as $k => $v): ?><option value="<?= e($k) ?>" <?= $loai === $k ? 'selected' : '' ?>><?= e($v[0]) ?></option><?php endforeach; ?></select>
      <select name="pt" class="form-select form-select-sm" style="width:135px"><option value="">Mọi PTTT</option><?php foreach (PTTT as $k => $v): ?><option value="<?= e($k) ?>" <?= $pt === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
      <input name="tu" type="date" value="<?= e($tu) ?>" class="form-control form-control-sm" style="width:135px">
      <input name="den" type="date" value="<?= e($den) ?>" class="form-control form-control-sm" style="width:135px">
      <button class="btn btn-sm btn-outline-dark">Lọc</button>
      <a href="<?= e($exportUrl) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>#</th><th>KS</th><th>Thời gian</th><th>Phiếu</th><th>Khách</th><th>Loại</th><th>PT</th><th class="text-end">Số tiền</th><th>Ghi chú / Tham chiếu</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['MaTT']) ?></td>
        <td><span class="badge text-bg-light border"><?= e($r['MaCode']) ?></span></td>
        <td class="small text-nowrap"><?= fmt_dt($r['ThoiGian']) ?></td>
        <td><a href="booking_detail.php?id=<?= (int)$r['MaDP'] ?>"><?= e($r['MaPhieu']) ?></a></td>
        <td><?= e($r['TenKhach']) ?></td>
        <td><?= badge_tt_gd($r['Loai']) ?></td>
        <td class="small"><?= e(PTTT[$r['PhuongThuc']] ?? $r['PhuongThuc']) ?></td>
        <td class="text-end fw-semibold"><?= $r['Loai'] === 'HoanTien' ? '-' : '' ?><?= vnd($r['SoTien']) ?></td>
        <td class="small text-muted"><?= e($r['GhiChu']) ?> <?= $r['MaThamChieu'] ? ('· Ref: ' . e($r['MaThamChieu'])) : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?><div class="card-footer bg-white"><?= render_pager($page, $pages) ?></div><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>


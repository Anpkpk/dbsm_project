<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$ksId = active_hotel_id();
$tu   = get_str('tu') ?: date('Y-m-01');
$den  = get_str('den') ?: date('Y-m-d');
$kw   = get_str('q');
$page = max(1, get_int('page', 1));

$where = 'DATE(NgayLap) BETWEEN ? AND ?';
$args = [$tu, $den];
if ($ksId > 0) { $where .= ' AND MaKS = ?'; $args[] = $ksId; }
if ($kw !== '') {
    $where .= ' AND (SoHoaDon LIKE ? OR TenKhach LIKE ? OR SDT LIKE ? OR MaHD = ?)';
    $like = "%{$kw}%";
    $args = [...$args, $like, $like, $like, ctype_digit($kw) ? (int)$kw : -1];
}

if (get_str('export') === 'csv') {
    $all = db_query("SELECT SoHoaDon, MaCode, NgayLap, TenKhach, MaPhieu, TienPhong, TienDichVu, PhuThuNhanSom, PhuThuTraMuon, GiamGia, PhiDichVu, ThueVAT, TongTien, PhuongThucTT, TrangThai FROM v_hoa_don_chi_tiet WHERE {$where} ORDER BY NgayLap DESC", $args);
    export_csv('hoa_don_' . date('Ymd') . '.csv', ['Số HĐ', 'KS', 'Ngày lập', 'Khách', 'Mã phiếu', 'Tiền phòng', 'Dịch vụ', 'Phụ thu NS', 'Phụ thu TM', 'Giảm giá', 'Phí DV', 'VAT', 'Tổng tiền', 'PTTT', 'Trạng thái'], $all);
}

$summary = db_query("SELECT COUNT(*) AS c, IFNULL(SUM(CASE WHEN TrangThai='HoatDong' THEN TongTien ELSE 0 END), 0) AS s FROM v_hoa_don_chi_tiet WHERE {$where}", $args, true);
$total = (int)($summary['c'] ?? 0);
$pages = (int)ceil($total / PAGE_SIZE);
$offset = ($page - 1) * PAGE_SIZE;

$rows = db_query(
    "SELECT * FROM v_hoa_don_chi_tiet WHERE {$where} ORDER BY NgayLap DESC LIMIT ? OFFSET ?",
    [...$args, PAGE_SIZE, $offset]
);

$exportUrl = '?' . http_build_query([...$_GET, 'export' => 'csv']);
$pageTitle = 'Hóa đơn';
$pageHeading = 'Phiếu thanh toán nội bộ';
$activeNav = 'invoices';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-receipt"></i> Hóa đơn (<?= $total ?> · Tổng hoạt động: <b class="text-primary"><?= vnd($summary['s'] ?? 0) ?></b>)</span>
    <form class="d-flex flex-wrap gap-2">
      <input name="q" value="<?= e($kw) ?>" class="form-control form-control-sm" style="width:180px" placeholder="Số HĐ, khách, SĐT...">
      <input name="tu" type="date" value="<?= e($tu) ?>" class="form-control form-control-sm" style="width:138px">
      <input name="den" type="date" value="<?= e($den) ?>" class="form-control form-control-sm" style="width:138px">
      <button class="btn btn-sm btn-outline-dark">Lọc</button>
      <a href="<?= e($exportUrl) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Số HĐ</th><th>KS</th><th>Ngày lập</th><th>Khách hàng</th><th>Phiếu</th><th class="text-end">Phòng</th><th class="text-end">DV</th><th class="text-end">VAT/Phí</th><th class="text-end">Tổng tiền</th><th>TT</th><th></th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $r): ?>
      <tr class="<?= $r['TrangThai'] !== 'HoatDong' ? 'table-light text-muted' : '' ?>">
        <td><b><?= e($r['SoHoaDon']) ?></b></td>
        <td><span class="badge text-bg-light border"><?= e($r['MaCode']) ?></span></td>
        <td class="small"><?= fmt_dt($r['NgayLap']) ?></td>
        <td><?= e($r['TenKhach']) ?><br><small class="text-muted"><?= e($r['SDT']) ?></small></td>
        <td><a href="booking_detail.php?id=<?= (int)$r['MaDP'] ?>"><?= e($r['MaPhieu']) ?></a></td>
        <td class="text-end"><?= vnd($r['TienPhong']) ?></td>
        <td class="text-end"><?= vnd($r['TienDichVu']) ?></td>
        <td class="text-end"><?= vnd((float)$r['PhiDichVu'] + (float)$r['ThueVAT']) ?></td>
        <td class="text-end fw-bold text-primary"><?= vnd($r['TongTien']) ?></td>
        <td><span class="badge text-bg-<?= $r['TrangThai'] === 'HoatDong' ? 'success' : 'secondary' ?>"><?= e($r['TrangThai']) ?></span></td>
        <td class="text-end"><a href="invoice_detail.php?id=<?= (int)$r['MaHD'] ?>" class="btn btn-sm btn-outline-secondary">Xem / In</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="11" class="text-center text-muted py-4">Không có hóa đơn trong khoảng thời gian này</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <div class="card-footer bg-white"><?= render_pager($page, $pages) ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

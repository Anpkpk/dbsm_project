<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$tu  = get_str('tu') ?: date('Y-m-01');
$den = get_str('den') ?: date('Y-m-d');
$kw  = get_str('q');
$page = max(1, get_int('page', 1));

$where = 'DATE(NgayLap) BETWEEN ? AND ?';
$args = [$tu, $den];
if ($kw !== '') {
    $where .= ' AND (TenKhach LIKE ? OR SDT LIKE ? OR MaHD = ?)';
    $like = "%{$kw}%";
    $args = [...$args, $like, $like, ctype_digit($kw) ? (int)$kw : -1];
}
$summary = db_query("SELECT COUNT(*) AS c, IFNULL(SUM(TongTien), 0) AS s FROM v_hoa_don_chi_tiet WHERE {$where}", $args, true);
$total = (int)($summary['c'] ?? 0);
$pages = (int)ceil($total / PAGE_SIZE);
$offset = ($page - 1) * PAGE_SIZE;

$rows = db_query(
    "SELECT * FROM v_hoa_don_chi_tiet WHERE {$where} ORDER BY NgayLap DESC LIMIT ? OFFSET ?",
    [...$args, PAGE_SIZE, $offset]
);

$pageTitle = 'Hóa đơn';
$pageHeading = 'Quản lý hóa đơn';
$activeNav = 'invoices';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-receipt"></i> Hóa đơn (<?= $total ?> · Tổng: <b class="text-primary"><?= vnd($summary['s'] ?? 0) ?></b>)</span>
    <form class="d-flex flex-wrap gap-2">
      <input name="q" value="<?= e($kw) ?>" class="form-control form-control-sm" style="width:190px" placeholder="Mã HĐ, khách, SĐT...">
      <input name="tu" type="date" value="<?= e($tu) ?>" class="form-control form-control-sm" style="width:145px">
      <input name="den" type="date" value="<?= e($den) ?>" class="form-control form-control-sm" style="width:145px">
      <button class="btn btn-sm btn-outline-dark">Lọc</button>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>#HĐ</th><th>Ngày lập</th><th>Khách hàng</th><th>Phiếu ĐP</th><th class="text-end">Tiền phòng</th><th class="text-end">Dịch vụ</th><th class="text-end">Giảm giá</th><th class="text-end">Tổng tiền</th><th>Thanh toán</th><th></th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $r): ?>
      <tr>
        <td><b>#<?= e($r['MaHD']) ?></b></td>
        <td class="small"><?= fmt_dt($r['NgayLap']) ?></td>
        <td><?= e($r['TenKhach']) ?><br><small class="text-muted"><?= e($r['SDT']) ?></small></td>
        <td><a href="booking_detail.php?id=<?= (int)$r['MaDP'] ?>">#<?= e($r['MaDP']) ?></a></td>
        <td class="text-end"><?= vnd($r['TienPhong']) ?></td>
        <td class="text-end"><?= vnd($r['TienDichVu']) ?></td>
        <td class="text-end text-muted"><?= vnd($r['GiamGia']) ?></td>
        <td class="text-end fw-bold text-primary"><?= vnd($r['TongTien']) ?></td>
        <td><span class="badge text-bg-light border"><?= e(PTTT[$r['PhuongThucTT']] ?? $r['PhuongThucTT']) ?></span></td>
        <td class="text-end"><a href="invoice_detail.php?id=<?= (int)$r['MaHD'] ?>" class="btn btn-sm btn-outline-secondary">In / Xem</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="10" class="text-center text-muted py-4">Không có hóa đơn trong khoảng thời gian này</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <div class="card-footer bg-white"><?= render_pager($page, $pages) ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

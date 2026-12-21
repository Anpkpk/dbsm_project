<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = get_int('id', 0);
$hd = db_query('SELECT * FROM v_hoa_don_chi_tiet WHERE MaHD = ?', [$id], true);
if (!$hd) {
    flash('Không tìm thấy hóa đơn.', 'danger');
    redirect('invoices.php');
}
$rooms = db_query(
    'SELECT ct.*, lp.TenLoai FROM CHI_TIET_DAT_PHONG ct
     JOIN PHONG p USING (MaPhong) JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai WHERE ct.MaDP = ?',
    [$hd['MaDP']]
);
$services = db_query(
    'SELECT sd.*, dv.TenDV, dv.DonViTinh FROM SU_DUNG_DICH_VU sd
     JOIN DICH_VU dv USING (MaDV) WHERE sd.MaDP = ? ORDER BY sd.ThoiGian',
    [$hd['MaDP']]
);

$pageTitle = 'Hóa đơn #' . $hd['MaHD'];
$pageHeading = 'Hóa đơn thanh toán #' . $hd['MaHD'];
$activeNav = 'invoices';
require __DIR__ . '/includes/header.php';
?>
<div class="mb-3 d-print-none d-flex justify-content-between">
  <a href="invoices.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Danh sách hóa đơn</a>
  <button class="btn btn-sm btn-dark" onclick="window.print()"><i class="bi bi-printer"></i> In hóa đơn</button>
</div>

<div class="card mx-auto" style="max-width: 820px;">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
      <div>
        <h4 class="fw-bold mb-1">KHÁCH SẠN HOTELDB</h4>
        <div class="text-muted small">Hóa đơn thanh toán dịch vụ lưu trú</div>
      </div>
      <div class="text-end">
        <div class="fs-5 fw-bold text-primary">HÓA ĐƠN #<?= e($hd['MaHD']) ?></div>
        <div class="small text-muted">Ngày lập: <?= fmt_dt($hd['NgayLap']) ?></div>
      </div>
    </div>

    <div class="row mb-4 small">
      <div class="col-6">
        <div><b>Khách hàng:</b> <?= e($hd['TenKhach']) ?></div>
        <div><b>SĐT:</b> <?= e($hd['SDT']) ?> · <b>CCCD:</b> <?= e($hd['CCCD']) ?></div>
      </div>
      <div class="col-6 text-end">
        <div><b>Phiếu đặt phòng:</b> #<?= e($hd['MaDP']) ?> (<?= fmt_date($hd['NgayNhan']) ?> → <?= fmt_date($hd['NgayTra']) ?>)</div>
        <div><b>Nhân viên lập:</b> <?= e($hd['TenNhanVien'] ?: '—') ?></div>
        <div><b>Thanh toán:</b> <?= e(PTTT[$hd['PhuongThucTT']] ?? $hd['PhuongThucTT']) ?></div>
      </div>
    </div>

    <h6 class="fw-bold">1. Chi tiết phòng</h6>
    <table class="table table-sm table-bordered mb-3">
      <thead class="table-light"><tr><th>Phòng</th><th>Loại phòng</th><th class="text-end">Đơn giá/đêm</th></tr></thead>
      <tbody>
      <?php foreach ($rooms as $r): ?>
        <tr><td><?= e($r['MaPhong']) ?></td><td><?= e($r['TenLoai']) ?></td><td class="text-end"><?= vnd($r['DonGia']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <?php if ($services): ?>
    <h6 class="fw-bold">2. Dịch vụ sử dụng</h6>
    <table class="table table-sm table-bordered mb-3">
      <thead class="table-light"><tr><th>Thời gian</th><th>Dịch vụ</th><th>SL</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead>
      <tbody>
      <?php foreach ($services as $s): ?>
        <tr>
          <td class="small"><?= fmt_dt($s['ThoiGian']) ?></td><td><?= e($s['TenDV']) ?></td>
          <td><?= e($s['SoLuong']) ?> <?= e($s['DonViTinh']) ?></td>
          <td class="text-end"><?= vnd($s['DonGia']) ?></td>
          <td class="text-end"><?= vnd($s['ThanhTien']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <div class="row justify-content-end mt-4">
      <div class="col-md-6">
        <table class="table table-sm mb-0">
          <tr><td>Tiền phòng</td><td class="text-end"><?= vnd($hd['TienPhong']) ?></td></tr>
          <tr><td>Tiền dịch vụ</td><td class="text-end"><?= vnd($hd['TienDichVu']) ?></td></tr>
          <tr><td>Giảm giá</td><td class="text-end text-success">-<?= vnd($hd['GiamGia']) ?></td></tr>
          <tr class="table-light fs-5"><th>TỔNG THANH TOÁN</th><th class="text-end text-primary"><?= vnd($hd['TongTien']) ?></th></tr>
        </table>
      </div>
    </div>
    <div class="text-center text-muted small mt-4 pt-3 border-top">Cảm ơn quý khách đã sử dụng dịch vụ!</div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

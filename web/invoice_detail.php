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
require_record_hotel_access((int)$hd['MaKS']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'split') {
    verify_csrf();
    require_roles(['QuanTriChuoi', 'QuanLyKS', 'KeToan']);
    try {
        $pct = (float)post_str('TiLe', '50');
        db_call_proc('CALL sp_tach_hoa_don(?, ?, ?, @h1, @h2)', [$id, $pct, (int)$_SESSION['user_id']]);
        flash('Đã tách hóa đơn thành 2 phiếu (tổng sau tách bằng tổng ban đầu).', 'success');
        redirect('invoices.php');
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('invoice_detail.php?id=' . $id);
}

$ks = db_query('SELECT * FROM KHACH_SAN WHERE MaKS = ?', [(int)$hd['MaKS']], true);
$rooms = db_query(
    'SELECT ct.*, p.SoPhong, lp.TenLoai FROM CHI_TIET_DAT_PHONG ct
     JOIN PHONG p ON p.PhongID = ct.PhongID JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai WHERE ct.MaDP = ?',
    [(int)$hd['MaDP']]
);
$services = db_query(
    'SELECT sd.*, dv.TenDV, dv.DonViTinh FROM SU_DUNG_DICH_VU sd
     JOIN DICH_VU dv USING (MaDV) WHERE sd.MaDP = ? ORDER BY sd.ThoiGian',
    [(int)$hd['MaDP']]
);

$pageTitle = 'Hóa đơn ' . $hd['SoHoaDon'];
$pageHeading = 'Phiếu thanh toán ' . $hd['SoHoaDon'];
$activeNav = 'invoices';
require __DIR__ . '/includes/header.php';
?>
<div class="mb-3 d-print-none d-flex justify-content-between flex-wrap gap-2">
  <a href="invoices.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Danh sách hóa đơn</a>
  <div class="d-flex gap-2">
    <?php if ($hd['TrangThai'] === 'HoatDong' && can_finance()): ?>
      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#splitModal"><i class="bi bi-scissors"></i> Tách hóa đơn</button>
    <?php endif; ?>
    <button class="btn btn-sm btn-dark" onclick="window.print()"><i class="bi bi-printer"></i> In phiếu thanh toán</button>
  </div>
</div>

<div class="card mx-auto" style="max-width: 820px;">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
      <div>
        <h4 class="fw-bold mb-1"><?= e($ks['TenKS']) ?></h4>
        <div class="text-muted small"><?= e($ks['DiaChi']) ?>, <?= e($ks['ThanhPho']) ?> · ĐT: <?= e($ks['SDT']) ?></div>
        <div class="text-muted small fst-italic">Phiếu thanh toán nội bộ (chưa phải hóa đơn điện tử)</div>
      </div>
      <div class="text-end">
        <div class="fs-5 fw-bold text-primary"><?= e($hd['SoHoaDon']) ?></div>
        <div class="small text-muted">Ngày lập: <?= fmt_dt($hd['NgayLap']) ?></div>
        <span class="badge text-bg-<?= $hd['TrangThai'] === 'HoatDong' ? 'success' : 'secondary' ?>"><?= e($hd['TrangThai']) ?></span>
      </div>
    </div>

    <div class="row mb-4 small">
      <div class="col-6">
        <div><b>Khách hàng:</b> <?= e($hd['TenKhach']) ?></div>
        <div><b>SĐT:</b> <?= e($hd['SDT']) ?> · <b>CCCD:</b> <?= e(mask_cccd($hd['CCCD'])) ?></div>
      </div>
      <div class="col-6 text-end">
        <div><b>Phiếu đặt:</b> <?= e($hd['MaPhieu']) ?> (<?= fmt_date($hd['NgayNhan']) ?> → <?= fmt_date($hd['NgayTra']) ?>)</div>
        <div><b>Nhân viên lập:</b> <?= e($hd['TenNhanVien'] ?: '—') ?></div>
        <div><b>Thanh toán:</b> <?= e(PTTT[$hd['PhuongThucTT']] ?? $hd['PhuongThucTT']) ?></div>
      </div>
    </div>

    <h6 class="fw-bold">1. Chi tiết phòng</h6>
    <table class="table table-sm table-bordered mb-3">
      <thead class="table-light"><tr><th>Phòng</th><th>Loại phòng</th><th class="text-end">Đơn giá TB/đêm</th></tr></thead>
      <tbody>
      <?php foreach ($rooms as $r): ?>
        <tr><td><?= e($r['SoPhong']) ?></td><td><?= e($r['TenLoai']) ?></td><td class="text-end"><?= vnd($r['DonGia']) ?></td></tr>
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
          <?php if ((float)$hd['PhuThuNhanSom'] > 0): ?><tr><td>Phụ thu nhận sớm</td><td class="text-end"><?= vnd($hd['PhuThuNhanSom']) ?></td></tr><?php endif; ?>
          <?php if ((float)$hd['PhuThuTraMuon'] > 0): ?><tr><td>Phụ thu trả muộn</td><td class="text-end"><?= vnd($hd['PhuThuTraMuon']) ?></td></tr><?php endif; ?>
          <tr><td>Giảm giá</td><td class="text-end text-success">-<?= vnd($hd['GiamGia']) ?></td></tr>
          <tr><td>Phí dịch vụ</td><td class="text-end"><?= vnd($hd['PhiDichVu']) ?></td></tr>
          <tr><td>Thuế VAT</td><td class="text-end"><?= vnd($hd['ThueVAT']) ?></td></tr>
          <tr class="table-light fs-5"><th>TỔNG CỘNG</th><th class="text-end text-primary"><?= vnd($hd['TongTien']) ?></th></tr>
          <tr><td>Đã thu (phiếu đặt)</td><td class="text-end text-success"><?= vnd($hd['TongDaThu']) ?></td></tr>
          <tr><th>Còn phải thu</th><th class="text-end text-danger"><?= vnd($hd['ConPhaiThu']) ?></th></tr>
        </table>
      </div>
    </div>
    <div class="text-center text-muted small mt-4 pt-3 border-top">Cảm ơn quý khách đã sử dụng dịch vụ tại <?= e($ks['TenKS']) ?>!</div>
  </div>
</div>

<div class="modal fade" id="splitModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="split">
  <div class="modal-header"><h5 class="modal-title">Tách hóa đơn <?= e($hd['SoHoaDon']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <p class="small text-muted">Tách thành 2 phiếu thanh toán với tổng giá trị không đổi.</p>
    <label class="form-label">Tỷ lệ hóa đơn 1 (%)</label>
    <input name="TiLe" type="number" min="1" max="99" step="1" value="50" class="form-control" required>
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Xác nhận tách</button></div>
</form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>

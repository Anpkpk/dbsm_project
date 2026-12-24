<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = get_int('id', 0);
$dp = db_query('SELECT * FROM v_dat_phong_tong_hop WHERE MaDP = ?', [$id], true);
if (!$dp) {
    flash('Không tìm thấy phiếu đặt phòng.', 'danger');
    redirect('bookings.php');
}
require_record_hotel_access((int)$dp['MaKS']);
$ks = db_query('SELECT * FROM KHACH_SAN WHERE MaKS = ?', [(int)$dp['MaKS']], true);
$rooms = db_query(
    'SELECT ct.*, p.SoPhong, lp.TenLoai FROM CHI_TIET_DAT_PHONG ct
     JOIN PHONG p ON p.PhongID = ct.PhongID JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai WHERE ct.MaDP = ?',
    [$id]
);
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Xác nhận đặt phòng <?= e($dp['MaPhieu']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
  <div class="d-print-none text-end mb-3 mx-auto" style="max-width:760px">
    <button onclick="window.print()" class="btn btn-dark btn-sm">In xác nhận</button>
  </div>
  <div class="card mx-auto shadow-sm" style="max-width:760px"><div class="card-body p-4">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
      <div>
        <h4 class="fw-bold mb-1"><?= e($ks['TenKS']) ?></h4>
        <div class="small text-muted"><?= e($ks['DiaChi']) ?>, <?= e($ks['ThanhPho']) ?> · ĐT: <?= e($ks['SDT']) ?></div>
      </div>
      <div class="text-end">
        <div class="fw-bold text-primary">XÁC NHẬN ĐẶT PHÒNG</div>
        <div>Mã phiếu: <b><?= e($dp['MaPhieu']) ?></b></div>
      </div>
    </div>
    <div class="row mb-3 small">
      <div class="col-6">
        <div><b>Khách hàng:</b> <?= e($dp['TenKhach']) ?></div>
        <div><b>SĐT:</b> <?= e($dp['SDT']) ?></div>
        <div><b>Nguồn:</b> <?= e(NGUON_DAT[$dp['Nguon']] ?? $dp['Nguon']) ?></div>
      </div>
      <div class="col-6 text-end">
        <div><b>Nhận phòng:</b> <?= fmt_date($dp['NgayNhan']) ?> (từ <?= substr((string)$ks['GioNhanPhong'], 0, 5) ?>)</div>
        <div><b>Trả phòng:</b> <?= fmt_date($dp['NgayTra']) ?> (trước <?= substr((string)$ks['GioTraPhong'], 0, 5) ?>)</div>
        <div><b>Số người:</b> <?= e($dp['SoNguoi']) ?></div>
      </div>
    </div>
    <table class="table table-bordered table-sm">
      <thead class="table-light"><tr><th>Phòng</th><th>Loại phòng</th><th class="text-end">Giá TB/đêm</th></tr></thead>
      <tbody>
        <?php foreach ($rooms as $r): ?>
          <tr><td><?= e($r['SoPhong']) ?></td><td><?= e($r['TenLoai']) ?></td><td class="text-end"><?= vnd($r['DonGia']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="2">Tổng tiền phòng dự kiến</th><th class="text-end"><?= vnd($dp['TienPhongDuKien']) ?></th></tr>
        <tr><th colspan="2">Đã cọc / thanh toán</th><th class="text-end text-success"><?= vnd($dp['TongDaThu']) ?></th></tr>
      </tfoot>
    </table>
    <p class="small text-muted mb-0 mt-3">Lưu ý: Đây là phiếu xác nhận đặt phòng nội bộ. Vui lòng mang theo CCCD/Hộ chiếu khi nhận phòng.</p>
  </div></div>
</body>
</html>


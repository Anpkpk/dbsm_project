<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = get_int('id', 0);
$kh = db_query(
    'SELECT kh.*, t.SoLanLuuTru, t.TongChiTieu, t.HangKhach
     FROM KHACH_HANG kh JOIN v_khach_hang_thong_ke t ON t.MaKH = kh.MaKH WHERE kh.MaKH = ?',
    [$id],
    true
);
if (!$kh) {
    flash('Không tìm thấy khách hàng.', 'danger');
    redirect('customers.php');
}
$bookings = db_query('SELECT * FROM v_dat_phong_tong_hop WHERE MaKH = ? ORDER BY NgayNhan DESC', [$id]);

$pageTitle = 'Khách hàng: ' . $kh['HoTen'];
$pageHeading = 'Hồ sơ khách hàng #' . $kh['MaKH'];
$activeNav = 'customers';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-vcard"></i> <?= e($kh['HoTen']) ?></span>
        <?= badge_hang($kh['HangKhach']) ?>
      </div>
      <div class="card-body">
        <dl class="row small mb-0">
          <dt class="col-5">Giới tính</dt><dd class="col-7"><?= e(GIOI_TINH[$kh['GioiTinh']] ?? $kh['GioiTinh']) ?></dd>
          <dt class="col-5">Ngày sinh</dt><dd class="col-7"><?= fmt_date($kh['NgaySinh']) ?: '—' ?></dd>
          <dt class="col-5">CCCD</dt><dd class="col-7"><code><?= e($kh['CCCD']) ?></code></dd>
          <dt class="col-5">SĐT</dt><dd class="col-7"><?= e($kh['SDT']) ?></dd>
          <dt class="col-5">Email</dt><dd class="col-7"><?= e($kh['Email'] ?: '—') ?></dd>
          <dt class="col-5">Quốc tịch</dt><dd class="col-7"><?= e($kh['QuocTich']) ?></dd>
          <dt class="col-5">Địa chỉ</dt><dd class="col-7"><?= e($kh['DiaChi'] ?: '—') ?></dd>
          <dt class="col-5">Số lần lưu trú</dt><dd class="col-7 fw-semibold"><?= e($kh['SoLanLuuTru']) ?></dd>
          <dt class="col-5">Tổng chi tiêu</dt><dd class="col-7 fw-bold text-primary"><?= vnd($kh['TongChiTieu']) ?></dd>
        </dl>
        <?php if (can_operate()): ?>
        <div class="mt-3 pt-3 border-top d-flex gap-2">
          <a href="customer_form.php?id=<?= (int)$kh['MaKH'] ?>" class="btn btn-sm btn-outline-primary">Sửa hồ sơ</a>
          <a href="booking_create.php?makh=<?= (int)$kh['MaKH'] ?>" class="btn btn-sm btn-dark">Đặt phòng mới</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><i class="bi bi-calendar-check"></i> Lịch sử đặt phòng (<?= count($bookings) ?>)</div>
      <div class="table-responsive"><table class="table table-hover table-sm mb-0">
        <thead><tr><th>#</th><th>Phòng</th><th>Nhận → Trả</th><th class="text-center">Số đêm</th><th>Trạng thái</th><th class="text-end">Tiền phòng dự kiến</th><th></th></tr></thead>
        <tbody>
        <?php if ($bookings): foreach ($bookings as $b): ?>
          <tr>
            <td><?= e($b['MaDP']) ?></td>
            <td><?= e($b['DanhSachPhong']) ?></td>
            <td><?= fmt_date($b['NgayNhan']) ?> → <?= fmt_date($b['NgayTra']) ?></td>
            <td class="text-center"><?= e($b['SoDemDuKien']) ?></td>
            <td><?= badge_dp($b['TrangThai']) ?></td>
            <td class="text-end"><?= vnd($b['TienPhongDuKien']) ?></td>
            <td class="text-end"><a href="booking_detail.php?id=<?= (int)$b['MaDP'] ?>" class="btn btn-sm btn-outline-secondary">Chi tiết</a></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Chưa có đặt phòng</td></tr>
        <?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

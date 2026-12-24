<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS']);

$hotels = user_hotels();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $maKS = post_int('MaKS', 0);
        db_exec(
            'INSERT INTO KHUYEN_MAI (MaKM, TenKM, LoaiGiam, GiaTriGiam, GiamToiDa, DonToiThieu, TuNgay, DenNgay, MaKS, SoLuotToiDa, TrangThai)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE TenKM=VALUES(TenKM), LoaiGiam=VALUES(LoaiGiam), GiaTriGiam=VALUES(GiaTriGiam),
             GiamToiDa=VALUES(GiamToiDa), DonToiThieu=VALUES(DonToiThieu), TuNgay=VALUES(TuNgay), DenNgay=VALUES(DenNgay),
             MaKS=VALUES(MaKS), SoLuotToiDa=VALUES(SoLuotToiDa), TrangThai=VALUES(TrangThai)',
            [
                strtoupper((string)post_str('MaKM')), post_str('TenKM'), post_str('LoaiGiam', 'PhanTram'),
                (float)post_str('GiaTriGiam', '0'), post_str('GiamToiDa') ? (float)post_str('GiamToiDa') : null,
                (float)post_str('DonToiThieu', '0'), post_str('TuNgay'), post_str('DenNgay'),
                $maKS > 0 ? $maKS : null, post_int('SoLuotToiDa', 100), isset($_POST['TrangThai']) ? 1 : 0,
            ]
        );
        flash('Đã lưu mã khuyến mãi.', 'success');
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('promotions.php');
}

$rows = db_query('SELECT km.*, ks.MaCode FROM KHUYEN_MAI km LEFT JOIN KHACH_SAN ks ON ks.MaKS = km.MaKS ORDER BY km.DenNgay DESC');
$pageTitle = 'Khuyến mãi';
$pageHeading = 'Quản lý mã khuyến mãi';
$activeNav = 'promotions';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-percent"></i> Mã khuyến mãi (<?= count($rows) ?>)</span>
    <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#kmModal">+ Thêm mã</button>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Mã</th><th>Tên chương trình</th><th>Áp dụng</th><th>Giảm</th><th>Thời hạn</th><th class="text-center">Đã dùng</th><th>Trạng thái</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><code><?= e($r['MaKM']) ?></code></td>
        <td class="fw-semibold"><?= e($r['TenKM']) ?></td>
        <td><span class="badge text-bg-light border"><?= e($r['MaCode'] ?: 'Toàn chuỗi') ?></span></td>
        <td><?= $r['LoaiGiam'] === 'PhanTram' ? e($r['GiaTriGiam']) . '%' : vnd($r['GiaTriGiam']) ?></td>
        <td class="small"><?= fmt_date($r['TuNgay']) ?> - <?= fmt_date($r['DenNgay']) ?></td>
        <td class="text-center"><?= e($r['DaSuDung']) ?> / <?= e($r['SoLuotToiDa']) ?></td>
        <td><?= $r['TrangThai'] ? '<span class="badge text-bg-success">Bật</span>' : '<span class="badge text-bg-secondary">Tắt</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="modal fade" id="kmModal"><div class="modal-dialog modal-lg"><form method="post" class="modal-content">
  <?= csrf_field() ?>
  <div class="modal-header"><h5 class="modal-title">Thêm / cập nhật mã khuyến mãi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-4"><label class="form-label">Mã *</label><input name="MaKM" class="form-control" required></div>
    <div class="col-md-8"><label class="form-label">Tên *</label><input name="TenKM" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">Loại giảm</label><select name="LoaiGiam" class="form-select"><option value="PhanTram">Phần trăm (%)</option><option value="SoTien">Số tiền (đ)</option></select></div>
    <div class="col-md-4"><label class="form-label">Giá trị *</label><input name="GiaTriGiam" type="number" step="0.01" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">Giảm tối đa (đ)</label><input name="GiamToiDa" type="number" step="1000" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Đơn tối thiểu (đ)</label><input name="DonToiThieu" type="number" value="0" step="1000" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Từ ngày *</label><input name="TuNgay" type="date" value="<?= date('Y-m-d') ?>" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">Đến ngày *</label><input name="DenNgay" type="date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label">Khách sạn áp dụng</label><select name="MaKS" class="form-select">
      <option value="0">Toàn chuỗi</option><?php foreach ($hotels as $h): ?><option value="<?= (int)$h['MaKS'] ?>"><?= e($h['MaCode']) ?> · <?= e($h['TenKS']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-4"><label class="form-label">Số lượt tối đa</label><input name="SoLuotToiDa" type="number" value="100" class="form-control"></div>
    <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input name="TrangThai" type="checkbox" class="form-check-input" id="kmtt" checked><label for="kmtt" class="form-check-label">Bật</label></div></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>


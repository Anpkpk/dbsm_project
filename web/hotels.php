<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_chain_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $id = post_int('MaKS', 0);
        $data = [
            strtoupper((string)post_str('MaCode', '')),
            post_str('TenKS'), post_str('DiaChi'), post_str('ThanhPho'),
            post_str('SDT'), post_str('Email'), post_int('HangSao', 4),
            post_str('GioNhanPhong', '14:00:00'), post_str('GioTraPhong', '12:00:00'),
            post_str('TrangThai', 'HoatDong'),
        ];
        if ($id > 0) {
            db_exec(
                'UPDATE KHACH_SAN SET MaCode=?, TenKS=?, DiaChi=?, ThanhPho=?, SDT=?, Email=?, HangSao=?,
                 GioNhanPhong=?, GioTraPhong=?, TrangThai=? WHERE MaKS=?',
                [...$data, $id]
            );
            flash('Đã cập nhật thông tin khách sạn.', 'success');
        } else {
            $newId = (int)db_exec(
                'INSERT INTO KHACH_SAN (MaCode, TenKS, DiaChi, ThanhPho, SDT, Email, HangSao, GioNhanPhong, GioTraPhong, TrangThai)
                 VALUES (?,?,?,?,?,?,?,?,?,?)',
                $data
            );
            // Khởi tạo chính sách & bảng giá mặc định cho KS mới
            db_exec('INSERT IGNORE INTO CHINH_SACH (MaKS) VALUES (?)', [$newId]);
            db_exec('INSERT IGNORE INTO KHACH_SAN_LOAI_PHONG (MaKS, MaLoai, GiaCoBan) SELECT ?, MaLoai, GiaNgay FROM LOAI_PHONG', [$newId]);
            db_exec('INSERT IGNORE INTO KHACH_SAN_DICH_VU (MaKS, MaDV, DonGia) SELECT ?, MaDV, DonGia FROM DICH_VU', [$newId]);
            flash('Đã thêm khách sạn mới kèm chính sách & bảng giá mặc định.', 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('hotels.php');
}

$rows = db_query(
    'SELECT ks.*, (SELECT COUNT(*) FROM PHONG p WHERE p.MaKS = ks.MaKS) AS SoPhong,
            (SELECT IFNULL(SUM(hd.TongTien), 0) FROM HOA_DON hd WHERE hd.MaKS = ks.MaKS AND hd.TrangThai="HoatDong") AS DoanhThu
     FROM KHACH_SAN ks ORDER BY ks.MaKS'
);

$pageTitle = 'Khách sạn';
$pageHeading = 'Quản lý danh sách khách sạn trong chuỗi';
$activeNav = 'hotels';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-buildings"></i> Các cơ sở khách sạn (<?= count($rows) ?>)</span>
    <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#ksModal" onclick="fillKS({})">+ Thêm khách sạn</button>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Mã</th><th>Tên khách sạn</th><th>Thành phố</th><th>Sao</th><th>Giờ nhận / trả</th><th class="text-center">Số phòng</th><th class="text-end">Doanh thu</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><b><?= e($r['MaCode']) ?></b></td>
        <td class="fw-semibold"><?= e($r['TenKS']) ?><br><small class="text-muted"><?= e($r['DiaChi']) ?></small></td>
        <td><?= e($r['ThanhPho']) ?></td>
        <td><?= str_repeat('★', (int)($r['HangSao'] ?? 0)) ?></td>
        <td class="small"><?= substr((string)$r['GioNhanPhong'], 0, 5) ?> / <?= substr((string)$r['GioTraPhong'], 0, 5) ?></td>
        <td class="text-center"><?= e($r['SoPhong']) ?></td>
        <td class="text-end fw-semibold text-primary"><?= vnd($r['DoanhThu']) ?></td>
        <td><?= $r['TrangThai'] === 'HoatDong' ? '<span class="badge text-bg-success">Hoạt động</span>' : '<span class="badge text-bg-secondary">Tạm ngưng</span>' ?></td>
        <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ksModal" onclick='fillKS(<?= json_attr($r) ?>)'><i class="bi bi-pencil"></i></button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="modal fade" id="ksModal"><div class="modal-dialog modal-lg"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="MaKS" id="k_id">
  <div class="modal-header"><h5 class="modal-title">Khách sạn</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-3"><label class="form-label">Mã code *</label><input name="MaCode" id="k_code" class="form-control" required maxlength="10"></div>
    <div class="col-md-9"><label class="form-label">Tên khách sạn *</label><input name="TenKS" id="k_ten" class="form-control" required></div>
    <div class="col-md-8"><label class="form-label">Địa chỉ *</label><input name="DiaChi" id="k_dc" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">Thành phố *</label><input name="ThanhPho" id="k_tp" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">SĐT</label><input name="SDT" id="k_sdt" class="form-control"></div>
    <div class="col-md-5"><label class="form-label">Email</label><input name="Email" id="k_email" type="email" class="form-control"></div>
    <div class="col-md-3"><label class="form-label">Hạng sao</label><input name="HangSao" id="k_sao" type="number" min="1" max="5" value="4" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Giờ nhận phòng</label><input name="GioNhanPhong" id="k_ci" type="time" value="14:00" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Giờ trả phòng</label><input name="GioTraPhong" id="k_co" type="time" value="12:00" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Trạng thái</label><select name="TrangThai" id="k_tt" class="form-select"><option value="HoatDong">Hoạt động</option><option value="TamNgung">Tạm ngưng</option></select></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php
$extraScripts = <<<'HTML'
<script>
const q = id => document.getElementById(id);
function fillKS(k) {
  q('k_id').value = k.MaKS || 0; q('k_code').value = k.MaCode || ''; q('k_ten').value = k.TenKS || '';
  q('k_dc').value = k.DiaChi || ''; q('k_tp').value = k.ThanhPho || ''; q('k_sdt').value = k.SDT || '';
  q('k_email').value = k.Email || ''; q('k_sao').value = k.HangSao || 4;
  q('k_ci').value = (k.GioNhanPhong || '14:00').substring(0,5);
  q('k_co').value = (k.GioTraPhong || '12:00').substring(0,5);
  q('k_tt').value = k.TrangThai || 'HoatDong';
}
</script>
HTML;
require __DIR__ . '/includes/footer.php';


<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanLy', 'LeTan']);

$id = get_int('id', 0);
$kh = $id > 0 ? db_query('SELECT * FROM KHACH_HANG WHERE MaKH = ?', [$id], true) : null;
if ($id > 0 && !$kh) {
    flash('Không tìm thấy khách hàng.', 'danger');
    redirect('customers.php');
}
$edit = $kh !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        post_str('HoTen'), post_str('GioiTinh'), post_str('NgaySinh'), post_str('CCCD'),
        post_str('SDT'), post_str('Email'), post_str('DiaChi'), post_str('QuocTich', 'Việt Nam'),
    ];
    try {
        if ($edit) {
            db_exec(
                'UPDATE KHACH_HANG SET HoTen=?, GioiTinh=?, NgaySinh=?, CCCD=?, SDT=?, Email=?, DiaChi=?, QuocTich=? WHERE MaKH=?',
                [...$data, $id]
            );
            flash('Đã cập nhật khách hàng.', 'success');
        } else {
            $id = (int)db_exec(
                'INSERT INTO KHACH_HANG (HoTen, GioiTinh, NgaySinh, CCCD, SDT, Email, DiaChi, QuocTich) VALUES (?,?,?,?,?,?,?,?)',
                $data
            );
            flash("Đã thêm khách hàng #{$id}.", 'success');
        }
        $nxt = get_str('next');
        if ($nxt !== '') {
            $sep = str_contains($nxt, '?') ? '&' : '?';
            redirect($nxt . $sep . 'makh=' . $id);
        }
        redirect('customer_detail.php?id=' . $id);
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
        $kh = array_combine(['HoTen', 'GioiTinh', 'NgaySinh', 'CCCD', 'SDT', 'Email', 'DiaChi', 'QuocTich'], $data);
    }
}

$pageTitle = $edit ? 'Sửa khách hàng' : 'Thêm khách hàng';
$pageHeading = $pageTitle;
$activeNav = 'customers';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width: 720px;">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-8">
        <label class="form-label">Họ tên *</label>
        <input name="HoTen" class="form-control" required value="<?= e($kh['HoTen'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Giới tính</label>
        <select name="GioiTinh" class="form-select">
          <?php foreach (GIOI_TINH as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= ($kh['GioiTinh'] ?? 'Nam') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">CCCD / Hộ chiếu *</label>
        <input name="CCCD" class="form-control" required value="<?= e($kh['CCCD'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Số điện thoại *</label>
        <input name="SDT" class="form-control" required value="<?= e($kh['SDT'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Ngày sinh</label>
        <input name="NgaySinh" type="date" class="form-control" value="<?= e($kh['NgaySinh'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input name="Email" type="email" class="form-control" value="<?= e($kh['Email'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Quốc tịch</label>
        <input name="QuocTich" class="form-control" value="<?= e($kh['QuocTich'] ?? 'Việt Nam') ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Địa chỉ</label>
        <input name="DiaChi" class="form-control" value="<?= e($kh['DiaChi'] ?? '') ?>">
      </div>
      <div class="col-12">
        <button class="btn btn-dark">Lưu</button>
        <a href="customers.php" class="btn btn-outline-secondary">Hủy</a>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

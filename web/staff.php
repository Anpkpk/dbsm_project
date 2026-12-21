<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanLy']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_str('action', '');
    try {
        if ($action === 'save') {
            $data = [
                post_str('HoTen'), post_str('GioiTinh'), post_str('NgaySinh'), post_str('SDT'),
                post_str('Email'), post_str('ChucVu'), post_str('Luong', '0'),
                post_str('NgayVaoLam') ?: date('Y-m-d'), post_str('TenDangNhap'),
                post_str('VaiTro'), isset($_POST['TrangThai']) ? 1 : 0,
            ];
            $id = post_str('MaNV');
            $pw = post_str('MatKhau');
            if ($id) {
                db_exec(
                    'UPDATE NHAN_VIEN SET HoTen=?, GioiTinh=?, NgaySinh=?, SDT=?, Email=?, ChucVu=?, Luong=?,
                     NgayVaoLam=?, TenDangNhap=?, VaiTro=?, TrangThai=? WHERE MaNV=?',
                    [...$data, $id]
                );
                if ($pw) {
                    db_exec('UPDATE NHAN_VIEN SET MatKhau = SHA2(?, 256) WHERE MaNV = ?', [$pw, $id]);
                }
                flash('Đã lưu nhân viên.', 'success');
            } else {
                if (!$pw) {
                    flash('Nhân viên mới cần mật khẩu.', 'danger');
                    redirect('staff.php');
                }
                db_exec(
                    'INSERT INTO NHAN_VIEN (HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam,
                     TenDangNhap, VaiTro, TrangThai, MatKhau) VALUES (?,?,?,?,?,?,?,?,?,?,?,SHA2(?,256))',
                    [...$data, $pw]
                );
                flash('Đã thêm nhân viên.', 'success');
            }
        } elseif ($action === 'delete') {
            $id = (int)post_str('MaNV', '0');
            if ($id === (int)$_SESSION['user_id']) {
                flash('Không thể xóa chính mình.', 'danger');
            } else {
                db_exec('DELETE FROM NHAN_VIEN WHERE MaNV = ?', [$id]);
                flash('Đã xóa nhân viên.', 'success');
            }
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('staff.php');
}

$rows = db_query(
    'SELECT nv.*, (SELECT COUNT(*) FROM DAT_PHONG WHERE MaNV = nv.MaNV) AS SoPhieu,
            (SELECT COUNT(*) FROM HOA_DON WHERE MaNV = nv.MaNV) AS SoHoaDon
     FROM NHAN_VIEN nv ORDER BY MaNV'
);

$pageTitle = 'Nhân viên';
$pageHeading = 'Quản lý nhân viên & Phân quyền';
$activeNav = 'staff';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-person-badge"></i> Danh sách nhân viên (<?= count($rows) ?>)</span>
    <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#staffModal" onclick="fillStaff({})"><i class="bi bi-plus"></i> Thêm nhân viên</button>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>#</th><th>Họ tên</th><th>Tài khoản</th><th>Vai trò</th><th>Chức vụ</th><th class="text-end">Lương</th><th class="text-center">Phiếu / HĐ</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
      $safe = $r;
      unset($safe['MatKhau']);
    ?>
      <tr>
        <td><?= e($r['MaNV']) ?></td>
        <td class="fw-semibold"><?= e($r['HoTen']) ?><br><small class="text-muted"><?= e($r['SDT']) ?></small></td>
        <td><code><?= e($r['TenDangNhap']) ?></code></td>
        <td><span class="badge text-bg-light border"><?= e(VAI_TRO[$r['VaiTro']] ?? $r['VaiTro']) ?></span></td>
        <td><?= e($r['ChucVu']) ?></td>
        <td class="text-end"><?= vnd($r['Luong']) ?></td>
        <td class="text-center"><?= e($r['SoPhieu']) ?> / <?= e($r['SoHoaDon']) ?></td>
        <td><?= $r['TrangThai'] ? '<span class="badge text-bg-success">Hoạt động</span>' : '<span class="badge text-bg-secondary">Khóa</span>' ?></td>
        <td class="text-end text-nowrap">
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#staffModal"
                  onclick='fillStaff(<?= json_attr($safe) ?>)'><i class="bi bi-pencil"></i></button>
          <?php if ((int)$r['MaNV'] !== (int)$_SESSION['user_id']): ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Xóa nhân viên này?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="MaNV" value="<?= (int)$r['MaNV'] ?>">
              <button class="btn btn-sm btn-outline-danger">Xóa</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="modal fade" id="staffModal"><div class="modal-dialog modal-lg"><form method="post" class="modal-content">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="MaNV" id="st_id">
  <div class="modal-header"><h5 class="modal-title">Nhân viên</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-6"><label class="form-label">Họ tên *</label><input name="HoTen" id="st_ten" class="form-control" required></div>
    <div class="col-md-3"><label class="form-label">Giới tính</label><select name="GioiTinh" id="st_gt" class="form-select">
      <?php foreach (GIOI_TINH as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Ngày sinh</label><input type="date" name="NgaySinh" id="st_ns" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">SĐT</label><input name="SDT" id="st_sdt" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="Email" id="st_email" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Chức vụ</label><input name="ChucVu" id="st_cv" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Lương (đ)</label><input type="number" name="Luong" id="st_luong" min="0" step="100000" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Ngày vào làm</label><input type="date" name="NgayVaoLam" id="st_nvl" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Vai trò *</label><select name="VaiTro" id="st_vt" class="form-select">
      <?php foreach (VAI_TRO as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Tên đăng nhập *</label><input name="TenDangNhap" id="st_user" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label">Mật khẩu <small class="text-muted">(để trống nếu giữ nguyên)</small></label>
      <input type="password" name="MatKhau" id="st_pw" class="form-control"></div>
    <div class="col-12 form-check ms-2"><input type="checkbox" name="TrangThai" id="st_tt" class="form-check-input" checked>
      <label class="form-check-label" for="st_tt">Đang hoạt động</label></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php
$extraScripts = <<<'HTML'
<script>
const g = id => document.getElementById(id);
function fillStaff(s) {
  g('st_id').value = s.MaNV || ''; g('st_ten').value = s.HoTen || ''; g('st_gt').value = s.GioiTinh || 'Nam';
  g('st_ns').value = s.NgaySinh || ''; g('st_sdt').value = s.SDT || ''; g('st_email').value = s.Email || '';
  g('st_cv').value = s.ChucVu || ''; g('st_luong').value = s.Luong ? parseInt(s.Luong, 10) : 0;
  g('st_nvl').value = s.NgayVaoLam || ''; g('st_vt').value = s.VaiTro || 'LeTan';
  g('st_user').value = s.TenDangNhap || ''; g('st_pw').value = '';
  g('st_tt').checked = s.MaNV ? !!Number(s.TrangThai) : true;
}
</script>
HTML;
require __DIR__ . '/includes/footer.php';

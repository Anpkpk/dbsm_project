<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS']);

$ksId = active_hotel_id();
$hotels = user_hotels();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_str('action', '');
    try {
        if ($action === 'save') {
            $id = post_int('MaNV', 0);
            $pw = post_str('MatKhau');
            $laChain = is_chain_admin() && isset($_POST['LaQuanTriChuoi']) ? 1 : 0;
            $data = [
                post_str('HoTen'), post_str('GioiTinh', 'Nam'), post_str('NgaySinh'), post_str('SDT'),
                post_str('Email'), post_str('ChucVu'), (float)post_str('Luong', '0'),
                post_str('NgayVaoLam') ?: date('Y-m-d'), post_str('TenDangNhap'),
                $laChain, isset($_POST['TrangThai']) ? 1 : 0,
            ];
            if ($id > 0) {
                db_exec(
                    'UPDATE NHAN_VIEN SET HoTen=?, GioiTinh=?, NgaySinh=?, SDT=?, Email=?, ChucVu=?, Luong=?,
                     NgayVaoLam=?, TenDangNhap=?, LaQuanTriChuoi=?, TrangThai=? WHERE MaNV=?',
                    [...$data, $id]
                );
                if ($pw) {
                    db_exec('UPDATE NHAN_VIEN SET MatKhau = ? WHERE MaNV = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
                }
            } else {
                if (!$pw) {
                    flash('Nhân viên mới cần mật khẩu.', 'danger');
                    redirect('staff.php');
                }
                $id = (int)db_exec(
                    'INSERT INTO NHAN_VIEN (HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam,
                     TenDangNhap, LaQuanTriChuoi, TrangThai, MatKhau) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                    [...$data, password_hash($pw, PASSWORD_DEFAULT)]
                );
            }
            $assignKS = post_int('AssignMaKS', 0);
            $assignRole = post_str('AssignVaiTro', 'LeTan');
            if ($assignKS > 0) {
                require_record_hotel_access($assignKS);
                db_exec(
                    'INSERT INTO NHAN_VIEN_KHACH_SAN (MaNV, MaKS, VaiTro) VALUES (?,?,?)
                     ON DUPLICATE KEY UPDATE VaiTro=VALUES(VaiTro)',
                    [$id, $assignKS, $assignRole]
                );
            }
            flash('Đã lưu thông tin nhân viên & phân quyền.', 'success');
        } elseif ($action === 'remove_assign') {
            $rmNV = post_int('MaNV');
            $rmKS = post_int('MaKS');
            require_record_hotel_access($rmKS);
            db_exec('DELETE FROM NHAN_VIEN_KHACH_SAN WHERE MaNV=? AND MaKS=?', [$rmNV, $rmKS]);
            flash('Đã gỡ phân công khách sạn.', 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('staff.php');
}

if ($ksId > 0 && !is_chain_admin()) {
    $rows = db_query(
        'SELECT DISTINCT nv.* FROM NHAN_VIEN nv JOIN NHAN_VIEN_KHACH_SAN nvks ON nvks.MaNV = nv.MaNV WHERE nvks.MaKS = ? ORDER BY nv.MaNV',
        [$ksId]
    );
} else {
    $rows = db_query('SELECT * FROM NHAN_VIEN ORDER BY MaNV');
}

$assignRows = db_query(
    'SELECT nvks.*, ks.MaCode FROM NHAN_VIEN_KHACH_SAN nvks JOIN KHACH_SAN ks ON ks.MaKS = nvks.MaKS ORDER BY nvks.MaNV, nvks.MaKS'
);
$assignMap = [];
foreach ($assignRows as $a) {
    $assignMap[(int)$a['MaNV']][] = $a;
}

$pageTitle = 'Nhân viên';
$pageHeading = 'Quản lý nhân viên & Phân quyền đa khách sạn';
$activeNav = 'staff';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-person-badge"></i> Danh sách nhân viên (<?= count($rows) ?>)</span>
    <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#staffModal" onclick="fillStaff({})"><i class="bi bi-plus"></i> Thêm nhân viên</button>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>#</th><th>Họ tên</th><th>Tài khoản</th><th>Phân quyền theo KS</th><th>Chức vụ</th><th class="text-end">Lương</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
      $safe = $r;
      unset($safe['MatKhau']);
    ?>
      <tr>
        <td><?= e($r['MaNV']) ?></td>
        <td class="fw-semibold"><?= e($r['HoTen']) ?><br><small class="text-muted"><?= e($r['SDT']) ?></small></td>
        <td><code><?= e($r['TenDangNhap']) ?></code></td>
        <td>
          <?php if ((int)$r['LaQuanTriChuoi'] === 1): ?>
            <span class="badge text-bg-dark mb-1">Quản trị chuỗi</span><br>
          <?php endif; ?>
          <?php foreach ($assignMap[(int)$r['MaNV']] ?? [] as $as): ?>
            <span class="badge text-bg-light border me-1"><?= e($as['MaCode']) ?>: <?= e(VAI_TRO[$as['VaiTro']] ?? $as['VaiTro']) ?></span>
          <?php endforeach; ?>
        </td>
        <td><?= e($r['ChucVu']) ?></td>
        <td class="text-end"><?= vnd($r['Luong']) ?></td>
        <td><?= $r['TrangThai'] ? '<span class="badge text-bg-success">Hoạt động</span>' : '<span class="badge text-bg-secondary">Khóa</span>' ?></td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#staffModal" onclick='fillStaff(<?= json_attr($safe) ?>)'><i class="bi bi-pencil"></i></button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="modal fade" id="staffModal"><div class="modal-dialog modal-lg"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="MaNV" id="st_id">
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
    <div class="col-md-4"><label class="form-label">Tên đăng nhập *</label><input name="TenDangNhap" id="st_user" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">Mật khẩu <small class="text-muted">(trống=giữ nguyên)</small></label><input type="password" name="MatKhau" id="st_pw" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Gán / cập nhật khách sạn</label><select name="AssignMaKS" class="form-select">
      <option value="0">-- Không thay đổi --</option>
      <?php foreach ($hotels as $h): ?><option value="<?= (int)$h['MaKS'] ?>"><?= e($h['MaCode']) ?> · <?= e($h['TenKS']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Vai trò tại KS đó</label><select name="AssignVaiTro" class="form-select">
      <option value="QuanLyKS">Quản lý KS</option><option value="LeTan" selected>Lễ tân</option>
      <option value="KeToan">Kế toán</option><option value="BuongPhong">Buồng phòng</option>
    </select></div>
    <?php if (is_chain_admin()): ?>
    <div class="col-6 form-check ms-2"><input type="checkbox" name="LaQuanTriChuoi" id="st_chain" class="form-check-input"><label for="st_chain" class="form-check-label">Quản trị toàn chuỗi</label></div>
    <?php endif; ?>
    <div class="col-5 form-check ms-2"><input type="checkbox" name="TrangThai" id="st_tt" class="form-check-input" checked><label for="st_tt" class="form-check-label">Đang hoạt động</label></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php
$extraScripts = <<<'HTML'
<script>
const g = id => document.getElementById(id);
function fillStaff(s) {
  g('st_id').value = s.MaNV || 0; g('st_ten').value = s.HoTen || ''; g('st_gt').value = s.GioiTinh || 'Nam';
  g('st_ns').value = s.NgaySinh || ''; g('st_sdt').value = s.SDT || ''; g('st_email').value = s.Email || '';
  g('st_cv').value = s.ChucVu || ''; g('st_luong').value = s.Luong ? parseInt(s.Luong, 10) : 0;
  g('st_user').value = s.TenDangNhap || ''; g('st_pw').value = '';
  if (g('st_chain')) g('st_chain').checked = !!Number(s.LaQuanTriChuoi || 0);
  g('st_tt').checked = s.MaNV ? !!Number(s.TrangThai) : true;
}
</script>
HTML;
require __DIR__ . '/includes/footer.php';

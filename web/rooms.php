<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_str('action', '');
    try {
        if ($action === 'room_save') {
            require_roles(['QuanLy']);
            $old = post_str('old_id');
            $data = [post_str('MaPhong'), post_str('Tang'), post_str('MaLoai'), post_str('GhiChu')];
            if ($old) {
                db_exec('UPDATE PHONG SET MaPhong = ?, Tang = ?, MaLoai = ?, GhiChu = ? WHERE MaPhong = ?', [...$data, $old]);
                flash("Đã cập nhật phòng {$data[0]}.", 'success');
            } else {
                db_exec('INSERT INTO PHONG (MaPhong, Tang, MaLoai, GhiChu) VALUES (?, ?, ?, ?)', $data);
                flash("Đã thêm phòng {$data[0]}.", 'success');
            }
        } elseif ($action === 'room_delete') {
            require_roles(['QuanLy']);
            $ma = post_str('MaPhong');
            db_exec('DELETE FROM PHONG WHERE MaPhong = ?', [$ma]);
            flash("Đã xóa phòng {$ma}.", 'success');
        } elseif ($action === 'room_status') {
            require_roles(['QuanLy', 'LeTan']);
            $ma = post_str('MaPhong');
            $tt = post_str('TrangThai');
            if (!in_array($tt, ['Trong', 'DonDep', 'BaoTri'], true)) {
                flash('Trạng thái không hợp lệ.', 'danger');
            } else {
                db_exec('UPDATE PHONG SET TrangThai = ?, GhiChu = ? WHERE MaPhong = ?', [$tt, post_str('GhiChu'), $ma]);
                flash("Phòng {$ma}: " . TT_PHONG[$tt][0] . '.', 'success');
            }
        } elseif ($action === 'type_save') {
            require_roles(['QuanLy']);
            $old = post_str('old_id');
            $data = [
                post_str('MaLoai'), post_str('TenLoai'), post_str('GiaNgay'),
                post_str('SucChua'), post_str('DienTich'), post_str('MoTa')
            ];
            if ($old) {
                db_exec('UPDATE LOAI_PHONG SET MaLoai = ?, TenLoai = ?, GiaNgay = ?, SucChua = ?, DienTich = ?, MoTa = ? WHERE MaLoai = ?', [...$data, $old]);
            } else {
                db_exec('INSERT INTO LOAI_PHONG (MaLoai, TenLoai, GiaNgay, SucChua, DienTich, MoTa) VALUES (?, ?, ?, ?, ?, ?)', $data);
            }
            flash('Đã lưu loại phòng.', 'success');
        } elseif ($action === 'type_delete') {
            require_roles(['QuanLy']);
            db_exec('DELETE FROM LOAI_PHONG WHERE MaLoai = ?', [post_str('MaLoai')]);
            flash('Đã xóa loại phòng.', 'success');
        } elseif ($action === 'type_adjust_price') {
            require_roles(['QuanLy']);
            $pct = post_str('PhanTram');
            db_call_proc('CALL sp_dieu_chinh_gia(?)', [$pct]);
            flash("Đã điều chỉnh giá tất cả loại phòng {$pct}% (procedure dùng CURSOR).", 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('rooms.php');
}

$where = ['1=1'];
$args = [];
$fTang = get_str('tang');
$fLoai = get_str('loai');
$fTt   = get_str('tt');
if ($fTang !== '') { $where[] = 'p.Tang = ?';      $args[] = $fTang; }
if ($fLoai !== '') { $where[] = 'p.MaLoai = ?';    $args[] = $fLoai; }
if ($fTt   !== '') { $where[] = 'p.TrangThai = ?'; $args[] = $fTt; }

$rows = db_query(
    'SELECT p.*, v.TenLoai, v.GiaNgay, v.SucChua, v.KhachHienTai, v.MaDPHienTai, v.NgayTraDuKien
     FROM PHONG p JOIN v_phong_chi_tiet v ON v.MaPhong = p.MaPhong
     WHERE ' . implode(' AND ', $where) . ' ORDER BY p.Tang, p.MaPhong',
    $args
);
$types = db_query('SELECT lp.*, (SELECT COUNT(*) FROM PHONG WHERE MaLoai = lp.MaLoai) AS SoPhong FROM LOAI_PHONG lp ORDER BY GiaNgay');
$floors = db_query('SELECT DISTINCT Tang FROM PHONG ORDER BY Tang');

$admin = is_admin();
$pageTitle = 'Phòng & Loại phòng';
$pageHeading = 'Phòng & Loại phòng';
$activeNav = 'rooms';
require __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-tags"></i> Loại phòng</span>
    <?php if ($admin): ?>
    <div class="d-flex gap-2">
      <a href="price_history.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clock-history"></i> Lịch sử giá</a>
      <form method="post" class="d-flex gap-1" onsubmit="return confirm('Điều chỉnh giá tất cả loại phòng?')">
        <input type="hidden" name="action" value="type_adjust_price">
        <input name="PhanTram" type="number" step="0.5" class="form-control form-control-sm" style="width:90px" placeholder="%" required>
        <button class="btn btn-sm btn-outline-warning text-nowrap">± Giá %</button>
      </form>
      <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#typeModal" onclick="fillType({})"><i class="bi bi-plus"></i> Loại phòng</button>
    </div>
    <?php endif; ?>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Mã</th><th>Tên loại</th><th class="text-end">Giá/đêm</th><th>Sức chứa</th><th>Diện tích</th><th>Mô tả</th><th>Số phòng</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($types as $t): ?>
      <tr>
        <td><b><?= e($t['MaLoai']) ?></b></td>
        <td><?= e($t['TenLoai']) ?></td>
        <td class="text-end"><?= vnd($t['GiaNgay']) ?></td>
        <td><?= e($t['SucChua']) ?> người</td>
        <td><?= $t['DienTich'] !== null ? e($t['DienTich']) . ' m²' : '' ?></td>
        <td class="small text-muted"><?= e($t['MoTa']) ?></td>
        <td><?= e($t['SoPhong']) ?></td>
        <td class="text-end text-nowrap">
          <?php if ($admin): ?>
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#typeModal"
                  onclick='fillType(<?= json_attr($t) ?>)'><i class="bi bi-pencil"></i></button>
          <form method="post" class="d-inline" onsubmit="return confirm('Xóa loại phòng này?')">
            <input type="hidden" name="action" value="type_delete">
            <input type="hidden" name="MaLoai" value="<?= e($t['MaLoai']) ?>">
            <button class="btn btn-sm btn-outline-danger">Xóa</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-door-open"></i> Danh sách phòng (<?= count($rows) ?>)</span>
    <form class="d-flex gap-2">
      <select name="tang" class="form-select form-select-sm"><option value="">Tất cả tầng</option>
        <?php foreach ($floors as $fl): ?>
          <option value="<?= e($fl['Tang']) ?>" <?= $fTang === (string)$fl['Tang'] ? 'selected' : '' ?>>Tầng <?= e($fl['Tang']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="loai" class="form-select form-select-sm"><option value="">Tất cả loại</option>
        <?php foreach ($types as $t): ?>
          <option value="<?= e($t['MaLoai']) ?>" <?= $fLoai === $t['MaLoai'] ? 'selected' : '' ?>><?= e($t['TenLoai']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="tt" class="form-select form-select-sm"><option value="">Mọi trạng thái</option>
        <?php foreach (TT_PHONG as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $fTt === $k ? 'selected' : '' ?>><?= e($v[0]) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-dark">Lọc</button>
      <?php if ($admin): ?>
        <button type="button" class="btn btn-sm btn-dark text-nowrap" data-bs-toggle="modal" data-bs-target="#roomModal" onclick="fillRoom({})"><i class="bi bi-plus"></i> Phòng</button>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Phòng</th><th>Tầng</th><th>Loại</th><th class="text-end">Giá/đêm</th><th>Trạng thái</th><th>Khách hiện tại</th><th>Ghi chú</th><th class="text-end">Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><b><?= e($r['MaPhong']) ?></b></td>
        <td><?= e($r['Tang']) ?></td>
        <td><?= e($r['TenLoai']) ?></td>
        <td class="text-end"><?= vnd($r['GiaNgay']) ?></td>
        <td><?= badge_phong($r['TrangThai']) ?></td>
        <td>
          <?php if ($r['MaDPHienTai']): ?>
            <a href="booking_detail.php?id=<?= (int)$r['MaDPHienTai'] ?>"><?= e($r['KhachHienTai']) ?></a>
            <small class="text-muted">(đến <?= fmt_date($r['NgayTraDuKien']) ?>)</small>
          <?php endif; ?>
        </td>
        <td class="small text-muted"><?= e($r['GhiChu']) ?></td>
        <td class="text-end text-nowrap">
          <?php if (can_operate() && $r['TrangThai'] !== 'DangO'): ?>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="room_status">
              <input type="hidden" name="MaPhong" value="<?= e($r['MaPhong']) ?>">
              <input type="hidden" name="GhiChu" value="<?= e($r['GhiChu']) ?>">
              <?php if ($r['TrangThai'] !== 'Trong'): ?><button name="TrangThai" value="Trong" class="btn btn-sm btn-outline-success" title="Sẵn sàng"><i class="bi bi-check2-circle"></i></button><?php endif; ?>
              <?php if ($r['TrangThai'] !== 'BaoTri'): ?><button name="TrangThai" value="BaoTri" class="btn btn-sm btn-outline-secondary" title="Bảo trì"><i class="bi bi-tools"></i></button><?php endif; ?>
            </form>
          <?php endif; ?>
          <?php if ($admin): ?>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#roomModal"
                    onclick='fillRoom(<?= json_attr($r) ?>)'><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline" onsubmit="return confirm('Xóa phòng <?= e($r['MaPhong']) ?>?')">
              <input type="hidden" name="action" value="room_delete">
              <input type="hidden" name="MaPhong" value="<?= e($r['MaPhong']) ?>">
              <button class="btn btn-sm btn-outline-danger">Xóa</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<?php if ($admin): ?>
<div class="modal fade" id="roomModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <input type="hidden" name="action" value="room_save">
  <div class="modal-header"><h5 class="modal-title">Phòng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <input type="hidden" name="old_id" id="r_old">
    <div class="col-6"><label class="form-label">Mã phòng</label><input name="MaPhong" id="r_ma" class="form-control" required maxlength="10"></div>
    <div class="col-6"><label class="form-label">Tầng</label><input name="Tang" id="r_tang" type="number" min="1" class="form-control" required></div>
    <div class="col-12"><label class="form-label">Loại phòng</label><select name="MaLoai" id="r_loai" class="form-select">
      <?php foreach ($types as $t): ?><option value="<?= e($t['MaLoai']) ?>"><?= e($t['TenLoai']) ?> (<?= vnd($t['GiaNgay']) ?>)</option><?php endforeach; ?>
    </select></div>
    <div class="col-12"><label class="form-label">Ghi chú</label><input name="GhiChu" id="r_gc" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>

<div class="modal fade" id="typeModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <input type="hidden" name="action" value="type_save">
  <div class="modal-header"><h5 class="modal-title">Loại phòng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <input type="hidden" name="old_id" id="t_old">
    <div class="col-4"><label class="form-label">Mã</label><input name="MaLoai" id="t_ma" class="form-control" required maxlength="10"></div>
    <div class="col-8"><label class="form-label">Tên loại</label><input name="TenLoai" id="t_ten" class="form-control" required></div>
    <div class="col-4"><label class="form-label">Giá/đêm</label><input name="GiaNgay" id="t_gia" type="number" min="1000" step="1000" class="form-control" required></div>
    <div class="col-4"><label class="form-label">Sức chứa</label><input name="SucChua" id="t_sc" type="number" min="1" max="10" class="form-control" required></div>
    <div class="col-4"><label class="form-label">Diện tích</label><input name="DienTich" id="t_dt" type="number" step="0.1" class="form-control"></div>
    <div class="col-12"><label class="form-label">Mô tả</label><input name="MoTa" id="t_mt" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php endif; ?>

<?php
$extraScripts = <<<'HTML'
<script>
const $ = id => document.getElementById(id);
function fillRoom(r) {
  $('r_old').value = r.MaPhong || ''; $('r_ma').value = r.MaPhong || '';
  $('r_tang').value = r.Tang || ''; $('r_loai').value = r.MaLoai || $('r_loai').value;
  $('r_gc').value = r.GhiChu || '';
}
function fillType(t) {
  $('t_old').value = t.MaLoai || ''; $('t_ma').value = t.MaLoai || ''; $('t_ten').value = t.TenLoai || '';
  $('t_gia').value = t.GiaNgay ? parseInt(t.GiaNgay, 10) : ''; $('t_sc').value = t.SucChua || 2;
  $('t_dt').value = t.DienTich || ''; $('t_mt').value = t.MoTa || '';
}
</script>
HTML;
require __DIR__ . '/includes/footer.php';

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
if (current_role() === 'BuongPhong') {
    redirect('housekeeping.php');
}

$ksId = active_hotel_id();
$hotels = user_hotels();
$editKS = $ksId > 0 ? $ksId : (int)($hotels[0]['MaKS'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_str('action', '');
    try {
        if ($action === 'room_save') {
            require_roles(['QuanTriChuoi', 'QuanLyKS']);
            $targetKS = post_int('MaKS', $editKS);
            require_record_hotel_access($targetKS);
            $pid = post_int('PhongID', 0);
            $data = [$targetKS, post_str('SoPhong'), post_int('Tang'), post_str('MaLoai'), post_str('GhiChu')];
            if ($pid > 0) {
                db_exec('UPDATE PHONG SET MaKS=?, SoPhong=?, Tang=?, MaLoai=?, GhiChu=? WHERE PhongID=?', [...$data, $pid]);
                flash('Đã cập nhật phòng.', 'success');
            } else {
                db_exec('INSERT INTO PHONG (MaKS, SoPhong, Tang, MaLoai, GhiChu) VALUES (?,?,?,?,?)', $data);
                flash('Đã thêm phòng mới.', 'success');
            }
        } elseif ($action === 'room_delete') {
            require_roles(['QuanTriChuoi', 'QuanLyKS']);
            $pid = post_int('PhongID');
            $p = db_query('SELECT MaKS FROM PHONG WHERE PhongID=?', [$pid], true);
            if ($p) {
                require_record_hotel_access((int)$p['MaKS']);
                db_exec('DELETE FROM PHONG WHERE PhongID=?', [$pid]);
                flash('Đã xóa phòng.', 'success');
            }
        } elseif ($action === 'room_status') {
            require_roles(['QuanTriChuoi', 'QuanLyKS', 'LeTan']);
            $pid = post_int('PhongID');
            $p = db_query('SELECT MaKS FROM PHONG WHERE PhongID=?', [$pid], true);
            if ($p) {
                require_record_hotel_access((int)$p['MaKS']);
                $tt = post_str('TrangThai');
                if (in_array($tt, ['Trong', 'DonDep', 'BaoTri'], true)) {
                    db_exec('UPDATE PHONG SET TrangThai=?, GhiChu=? WHERE PhongID=?', [$tt, post_str('GhiChu'), $pid]);
                    flash('Đã cập nhật trạng thái phòng.', 'success');
                }
            }
        } elseif ($action === 'type_save') {
            require_roles(['QuanTriChuoi', 'QuanLyKS']);
            $targetKS = post_int('MaKS', $editKS);
            require_record_hotel_access($targetKS);
            db_exec(
                'INSERT INTO KHACH_SAN_LOAI_PHONG (MaKS, MaLoai, GiaCoBan, TrangThai) VALUES (?,?,?,1)
                 ON DUPLICATE KEY UPDATE GiaCoBan=VALUES(GiaCoBan), TrangThai=1',
                [$targetKS, post_str('MaLoai'), (float)post_str('GiaCoBan', '0')]
            );
            flash('Đã cập nhật giá cơ bản loại phòng.', 'success');
        } elseif ($action === 'type_adjust_price') {
            require_roles(['QuanTriChuoi', 'QuanLyKS']);
            $targetKS = post_int('MaKS', $editKS);
            require_record_hotel_access($targetKS);
            $pct = (float)post_str('PhanTram', '0');
            db_call_proc('CALL sp_dieu_chinh_gia(?, ?)', [$targetKS, $pct]);
            flash("Đã điều chỉnh giá cơ bản KS theo {$pct}% (CURSOR + trigger ghi lịch sử).", 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('rooms.php');
}

$where = ['1=1'];
$args = [];
if ($ksId > 0) { $where[] = 'MaKS = ?'; $args[] = $ksId; }
$fTang = get_str('tang');
$fLoai = get_str('loai');
$fTt   = get_str('tt');
if ($fTang !== '') { $where[] = 'Tang = ?';      $args[] = $fTang; }
if ($fLoai !== '') { $where[] = 'MaLoai = ?';    $args[] = $fLoai; }
if ($fTt   !== '') { $where[] = 'TrangThai = ?'; $args[] = $fTt; }

$rows = db_query('SELECT * FROM v_phong_chi_tiet WHERE ' . implode(' AND ', $where) . ' ORDER BY MaKS, Tang, SoPhong', $args);
$allTypes = db_query('SELECT * FROM LOAI_PHONG ORDER BY GiaNgay');
$ksTypes = db_query(
    'SELECT kslp.*, lp.TenLoai, lp.SucChua, lp.DienTich,
            (SELECT COUNT(*) FROM PHONG p WHERE p.MaKS = kslp.MaKS AND p.MaLoai = kslp.MaLoai) AS SoPhong,
            ks.MaCode
     FROM KHACH_SAN_LOAI_PHONG kslp
     JOIN LOAI_PHONG lp ON lp.MaLoai = kslp.MaLoai
     JOIN KHACH_SAN ks ON ks.MaKS = kslp.MaKS
     ' . ($ksId > 0 ? 'WHERE kslp.MaKS = ?' : '') . '
     ORDER BY kslp.MaKS, kslp.GiaCoBan',
    $ksId > 0 ? [$ksId] : []
);
$floors = db_query('SELECT DISTINCT Tang FROM PHONG ' . ($ksId > 0 ? 'WHERE MaKS = ?' : '') . ' ORDER BY Tang', $ksId > 0 ? [$ksId] : []);

$admin = is_admin();
$pageTitle = 'Phòng & Loại phòng';
$pageHeading = 'Phòng & Giá cơ bản theo khách sạn';
$activeNav = 'rooms';
require __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-tags"></i> Giá cơ bản loại phòng theo khách sạn</span>
    <?php if ($admin): ?>
    <div class="d-flex gap-2 flex-wrap">
      <a href="price_history.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clock-history"></i> Lịch sử giá</a>
      <a href="pricing.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-calendar2-week"></i> Giá mùa & cuối tuần</a>
      <form method="post" class="d-flex gap-1" onsubmit="return confirm('Điều chỉnh giá cơ bản của khách sạn đang chọn?')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="type_adjust_price">
        <input type="hidden" name="MaKS" value="<?= $editKS ?>">
        <input name="PhanTram" type="number" step="0.5" class="form-control form-control-sm" style="width:82px" placeholder="%" required>
        <button class="btn btn-sm btn-outline-warning text-nowrap">± Giá %</button>
      </form>
      <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#typeModal" onclick="fillType({})">+ Gán giá</button>
    </div>
    <?php endif; ?>
  </div>
  <div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>KS</th><th>Mã</th><th>Tên loại</th><th class="text-end">Giá cơ bản/đêm</th><th>Sức chứa</th><th>Số phòng</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($ksTypes as $t): ?>
      <tr>
        <td><span class="badge text-bg-light border"><?= e($t['MaCode']) ?></span></td>
        <td><b><?= e($t['MaLoai']) ?></b></td>
        <td><?= e($t['TenLoai']) ?></td>
        <td class="text-end fw-semibold"><?= vnd($t['GiaCoBan']) ?></td>
        <td><?= e($t['SucChua']) ?> khách</td>
        <td><?= e($t['SoPhong']) ?></td>
        <td class="text-end">
          <?php if ($admin): ?>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#typeModal" onclick='fillType(<?= json_attr($t) ?>)'><i class="bi bi-pencil"></i></button>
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
    <form class="d-flex flex-wrap gap-2">
      <select name="tang" class="form-select form-select-sm" style="width:auto"><option value="">Tất cả tầng</option>
        <?php foreach ($floors as $fl): ?><option value="<?= e($fl['Tang']) ?>" <?= $fTang === (string)$fl['Tang'] ? 'selected' : '' ?>>Tầng <?= e($fl['Tang']) ?></option><?php endforeach; ?>
      </select>
      <select name="loai" class="form-select form-select-sm" style="width:auto"><option value="">Tất cả loại</option>
        <?php foreach ($allTypes as $t): ?><option value="<?= e($t['MaLoai']) ?>" <?= $fLoai === $t['MaLoai'] ? 'selected' : '' ?>><?= e($t['TenLoai']) ?></option><?php endforeach; ?>
      </select>
      <select name="tt" class="form-select form-select-sm" style="width:auto"><option value="">Mọi trạng thái</option>
        <?php foreach (TT_PHONG as $k => $v): ?><option value="<?= e($k) ?>" <?= $fTt === $k ? 'selected' : '' ?>><?= e($v[0]) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-dark">Lọc</button>
      <?php if ($admin): ?>
        <button type="button" class="btn btn-sm btn-dark text-nowrap" data-bs-toggle="modal" data-bs-target="#roomModal" onclick="fillRoom({})"><i class="bi bi-plus"></i> Phòng</button>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>KS</th><th>Số phòng</th><th>Tầng</th><th>Loại</th><th class="text-end">Giá cơ bản</th><th>Trạng thái</th><th>Khách hiện tại</th><th class="text-end">Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="badge text-bg-light border"><?= e($r['MaCode']) ?></span></td>
        <td><b><?= e($r['SoPhong']) ?></b></td>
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
        <td class="text-end text-nowrap">
          <?php if (can_operate() && $r['TrangThai'] !== 'DangO'): ?>
            <form method="post" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="room_status">
              <input type="hidden" name="PhongID" value="<?= (int)$r['PhongID'] ?>">
              <input type="hidden" name="GhiChu" value="<?= e($r['GhiChu']) ?>">
              <?php if ($r['TrangThai'] !== 'Trong'): ?><button name="TrangThai" value="Trong" class="btn btn-sm btn-outline-success" title="Trống"><i class="bi bi-check2-circle"></i></button><?php endif; ?>
              <?php if ($r['TrangThai'] !== 'BaoTri'): ?><button name="TrangThai" value="BaoTri" class="btn btn-sm btn-outline-secondary" title="Bảo trì"><i class="bi bi-tools"></i></button><?php endif; ?>
            </form>
          <?php endif; ?>
          <?php if ($admin): ?>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#roomModal" onclick='fillRoom(<?= json_attr($r) ?>)'><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline" onsubmit="return confirm('Xóa phòng <?= e($r['SoPhong']) ?>?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="room_delete">
              <input type="hidden" name="PhongID" value="<?= (int)$r['PhongID'] ?>">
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
  <?= csrf_field() ?><input type="hidden" name="action" value="room_save"><input type="hidden" name="PhongID" id="r_id">
  <div class="modal-header"><h5 class="modal-title">Phòng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Khách sạn</label><select name="MaKS" id="r_ks" class="form-select">
      <?php foreach ($hotels as $h): ?><option value="<?= (int)$h['MaKS'] ?>"><?= e($h['MaCode']) ?> · <?= e($h['TenKS']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-6"><label class="form-label">Số phòng *</label><input name="SoPhong" id="r_so" class="form-control" required maxlength="10"></div>
    <div class="col-6"><label class="form-label">Tầng *</label><input name="Tang" id="r_tang" type="number" min="1" class="form-control" required></div>
    <div class="col-12"><label class="form-label">Loại phòng</label><select name="MaLoai" id="r_loai" class="form-select">
      <?php foreach ($allTypes as $t): ?><option value="<?= e($t['MaLoai']) ?>"><?= e($t['TenLoai']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-12"><label class="form-label">Ghi chú</label><input name="GhiChu" id="r_gc" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>

<div class="modal fade" id="typeModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="type_save">
  <div class="modal-header"><h5 class="modal-title">Giá cơ bản loại phòng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Khách sạn</label><select name="MaKS" id="t_ks" class="form-select">
      <?php foreach ($hotels as $h): ?><option value="<?= (int)$h['MaKS'] ?>"><?= e($h['MaCode']) ?> · <?= e($h['TenKS']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-6"><label class="form-label">Loại phòng</label><select name="MaLoai" id="t_loai" class="form-select">
      <?php foreach ($allTypes as $t): ?><option value="<?= e($t['MaLoai']) ?>"><?= e($t['TenLoai']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-6"><label class="form-label">Giá cơ bản (đ)</label><input name="GiaCoBan" id="t_gia" type="number" min="1000" step="1000" class="form-control" required></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php endif; ?>

<?php
$extraScripts = <<<'HTML'
<script>
const $ = id => document.getElementById(id);
function fillRoom(r) {
  $('r_id').value = r.PhongID || 0;
  if (r.MaKS) $('r_ks').value = r.MaKS;
  $('r_so').value = r.SoPhong || '';
  $('r_tang').value = r.Tang || '';
  if (r.MaLoai) $('r_loai').value = r.MaLoai;
  $('r_gc').value = r.GhiChu || '';
}
function fillType(t) {
  if (t.MaKS) $('t_ks').value = t.MaKS;
  if (t.MaLoai) $('t_loai').value = t.MaLoai;
  $('t_gia').value = t.GiaCoBan ? parseInt(t.GiaCoBan, 10) : '';
}
</script>
HTML;
require __DIR__ . '/includes/footer.php';

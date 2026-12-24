<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS', 'LeTan', 'BuongPhong']);

$ksId = active_hotel_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_str('action', '');
    try {
        if ($action === 'start') {
            db_exec("UPDATE CONG_VIEC_BUONG_PHONG SET TrangThai='DangDon', MaNVThucHien=?, ThoiGianBatDau=NOW() WHERE MaCV=?", [(int)$_SESSION['user_id'], post_int('MaCV')]);
            flash('Đã bắt đầu dọn phòng.', 'info');
        } elseif ($action === 'done') {
            db_call_proc('CALL sp_hoan_thanh_don_phong(?, ?)', [post_int('MaCV'), (int)$_SESSION['user_id']]);
            flash('Đã hoàn thành dọn phòng, phòng chuyển về Trống.', 'success');
        } elseif ($action === 'create') {
            $pid = post_int('PhongID');
            $p = db_query('SELECT MaKS FROM PHONG WHERE PhongID=?', [$pid], true);
            if ($p) {
                require_record_hotel_access((int)$p['MaKS']);
                db_exec(
                    'INSERT INTO CONG_VIEC_BUONG_PHONG (MaKS, PhongID, LoaiViec, TrangThai, MaNVGiao, GhiChu) VALUES (?,?,?,?,?,?)',
                    [(int)$p['MaKS'], $pid, post_str('LoaiViec', 'DonHangNgay'), 'ChoDon', (int)$_SESSION['user_id'], post_str('GhiChu')]
                );
                flash('Đã giao việc buồng phòng mới.', 'success');
            }
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('housekeeping.php');
}

$fTt = get_str('tt', 'pending');
$where = ['1=1'];
$args = [];
if ($ksId > 0) { $where[] = 'MaKS = ?'; $args[] = $ksId; }
if ($fTt === 'pending') { $where[] = "TrangThai IN ('ChoDon','DangDon')"; }
elseif ($fTt !== 'all') { $where[] = 'TrangThai = ?'; $args[] = $fTt; }

$tasks = db_query('SELECT * FROM v_buong_phong_chi_tiet WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(TrangThai, "DangDon","ChoDon","HoanThanh"), ThoiGianTao DESC LIMIT 100', $args);
$rooms = db_query('SELECT p.PhongID, p.SoPhong, ks.MaCode FROM PHONG p JOIN KHACH_SAN ks ON ks.MaKS=p.MaKS ' . ($ksId > 0 ? 'WHERE p.MaKS=?' : '') . ' ORDER BY p.MaKS, p.SoPhong', $ksId > 0 ? [$ksId] : []);

$pageTitle = 'Buồng phòng';
$pageHeading = 'Công việc buồng phòng';
$activeNav = 'housekeeping';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div class="btn-group btn-group-sm">
    <a href="?tt=pending" class="btn btn-<?= $fTt === 'pending' ? 'dark' : 'outline-dark' ?>">Cần dọn</a>
    <a href="?tt=HoanThanh" class="btn btn-<?= $fTt === 'HoanThanh' ? 'dark' : 'outline-dark' ?>">Hoàn thành</a>
    <a href="?tt=all" class="btn btn-<?= $fTt === 'all' ? 'dark' : 'outline-dark' ?>">Tất cả</a>
  </div>
  <?php if (can_operate()): ?>
    <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#taskModal">+ Tạo việc dọn</button>
  <?php endif; ?>
</div>

<div class="row g-3">
<?php if ($tasks): foreach ($tasks as $t): $bi = TT_BUONG_PHONG[$t['TrangThai']] ?? [$t['TrangThai'], 'secondary']; ?>
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <span class="fs-5 fw-bold">Phòng <?= e($t['SoPhong']) ?></span>
            <span class="badge text-bg-light border ms-1"><?= e($t['MaCode']) ?></span>
            <div class="small text-muted">Tầng <?= e($t['Tang']) ?> · <?= e($t['TenLoai']) ?></div>
          </div>
          <span class="badge text-bg-<?= e($bi[1]) ?>"><?= e($bi[0]) ?></span>
        </div>
        <div class="small mb-2"><b>Loại việc:</b> <?= e(LOAI_VIEC_BP[$t['LoaiViec']] ?? $t['LoaiViec']) ?></div>
        <?php if ($t['GhiChu']): ?><div class="small text-muted mb-2"><?= e($t['GhiChu']) ?></div><?php endif; ?>
        <div class="small text-muted mb-3">Tạo lúc: <?= fmt_dt($t['ThoiGianTao']) ?> <?= $t['NguoiThucHien'] ? '· NV: ' . e($t['NguoiThucHien']) : '' ?></div>
        <div class="d-flex gap-2">
          <?php if ($t['TrangThai'] === 'ChoDon'): ?>
            <form method="post" class="flex-grow-1"><?= csrf_field() ?><input type="hidden" name="action" value="start"><input type="hidden" name="MaCV" value="<?= (int)$t['MaCV'] ?>"><button class="btn btn-sm btn-outline-primary w-100">Bắt đầu dọn</button></form>
          <?php endif; ?>
          <?php if ($t['TrangThai'] !== 'HoanThanh'): ?>
            <form method="post" class="flex-grow-1"><?= csrf_field() ?><input type="hidden" name="action" value="done"><input type="hidden" name="MaCV" value="<?= (int)$t['MaCV'] ?>"><button class="btn btn-sm btn-success w-100"><i class="bi bi-check-lg"></i> Hoàn thành</button></form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; else: ?>
  <div class="col-12"><div class="card card-body text-center text-muted py-4">Không có công việc buồng phòng nào.</div></div>
<?php endif; ?>
</div>

<div class="modal fade" id="taskModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <div class="modal-header"><h5 class="modal-title">Giao việc buồng phòng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-6"><label class="form-label">Phòng</label><select name="PhongID" class="form-select"><?php foreach ($rooms as $r): ?><option value="<?= (int)$r['PhongID'] ?>"><?= e($r['MaCode']) ?> - P.<?= e($r['SoPhong']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Loại việc</label><select name="LoaiViec" class="form-select"><?php foreach (LOAI_VIEC_BP as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Ghi chú</label><input name="GhiChu" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Tạo việc</button></div>
</form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>


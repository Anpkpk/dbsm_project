<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS', 'LeTan']);

$ksId = active_hotel_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_str('action', '');
    try {
        if ($action === 'create') {
            $pid = post_int('PhongID');
            $tu = post_str('TuNgay');
            $den = post_str('DenNgay');
            $p = db_query('SELECT MaKS FROM PHONG WHERE PhongID=?', [$pid], true);
            if ($p) {
                require_record_hotel_access((int)$p['MaKS']);
                $conflict = db_query('SELECT COUNT(*) AS c FROM PHONG_DEM WHERE PhongID=? AND Ngay BETWEEN ? AND ?', [$pid, $tu, $den], true);
                if ((int)($conflict['c'] ?? 0) > 0) {
                    flash('Không thể lên lịch bảo trì: phòng đã có khách đặt trong khoảng ngày này.', 'danger');
                } else {
                    db_exec(
                        'INSERT INTO LICH_BAO_TRI (MaKS, PhongID, TuNgay, DenNgay, LyDo, TrangThai, MaNV) VALUES (?,?,?,?,?,?,?)',
                        [(int)$p['MaKS'], $pid, $tu, $den, post_str('LyDo'), 'DaLenLich', (int)$_SESSION['user_id']]
                    );
                    flash('Đã thêm lịch bảo trì (chặn đặt phòng trong khoảng ngày này).', 'success');
                }
            }
        } elseif ($action === 'status') {
            $btId = post_int('MaBT');
            $tt = post_str('TrangThai');
            db_exec('UPDATE LICH_BAO_TRI SET TrangThai=? WHERE MaBT=?', [$tt, $btId]);
            if ($tt === 'HoanThanh' || $tt === 'DaHuy') {
                $bt = db_query('SELECT PhongID FROM LICH_BAO_TRI WHERE MaBT=?', [$btId], true);
                if ($bt) {
                    db_exec("UPDATE PHONG SET TrangThai='Trong' WHERE PhongID=? AND TrangThai='BaoTri'", [(int)$bt['PhongID']]);
                }
            }
            flash('Đã cập nhật lịch bảo trì.', 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('maintenance.php');
}

$rows = db_query('SELECT * FROM v_lich_bao_tri_chi_tiet ' . ($ksId > 0 ? 'WHERE MaKS=?' : '') . ' ORDER BY TuNgay DESC', $ksId > 0 ? [$ksId] : []);
$rooms = db_query('SELECT p.PhongID, p.SoPhong, ks.MaCode FROM PHONG p JOIN KHACH_SAN ks ON ks.MaKS=p.MaKS ' . ($ksId > 0 ? 'WHERE p.MaKS=?' : '') . ' ORDER BY p.MaKS, p.SoPhong', $ksId > 0 ? [$ksId] : []);

$pageTitle = 'Lịch bảo trì';
$pageHeading = 'Lịch bảo trì phòng';
$activeNav = 'maintenance';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-tools"></i> Danh sách lịch bảo trì (<?= count($rows) ?>)</span>
    <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#btModal">+ Thêm lịch bảo trì</button>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>KS</th><th>Phòng</th><th>Khoảng ngày</th><th>Lý do</th><th>Trạng thái</th><th>Người tạo</th><th></th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $r): $bi = TT_BAO_TRI[$r['TrangThai']] ?? [$r['TrangThai'], 'secondary']; ?>
      <tr>
        <td><span class="badge text-bg-light border"><?= e($r['MaCode']) ?></span></td>
        <td><b><?= e($r['SoPhong']) ?></b> <small class="text-muted"><?= e($r['TenLoai']) ?></small></td>
        <td class="small"><?= fmt_date($r['TuNgay']) ?> → <?= fmt_date($r['DenNgay']) ?></td>
        <td><?= e($r['LyDo']) ?></td>
        <td><span class="badge text-bg-<?= e($bi[1]) ?>"><?= e($bi[0]) ?></span></td>
        <td class="small"><?= e($r['NguoiTao']) ?></td>
        <td class="text-end text-nowrap">
          <?php if (in_array($r['TrangThai'], ['DaLenLich', 'DangThucHien'], true)): ?>
          <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="MaBT" value="<?= (int)$r['MaBT'] ?>">
            <button name="TrangThai" value="HoanThanh" class="btn btn-sm btn-outline-success">Hoàn thành</button>
            <button name="TrangThai" value="DaHuy" class="btn btn-sm btn-outline-danger">Hủy</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7" class="text-center text-muted py-4">Chưa có lịch bảo trì</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="modal fade" id="btModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <div class="modal-header"><h5 class="modal-title">Thêm lịch bảo trì</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Phòng</label><select name="PhongID" class="form-select"><?php foreach ($rooms as $r): ?><option value="<?= (int)$r['PhongID'] ?>"><?= e($r['MaCode']) ?> - P.<?= e($r['SoPhong']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Từ ngày</label><input name="TuNgay" type="date" value="<?= date('Y-m-d') ?>" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Đến ngày</label><input name="DenNgay" type="date" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" class="form-control" required></div>
    <div class="col-12"><label class="form-label">Lý do bảo trì *</label><input name="LyDo" class="form-control" required placeholder="Sửa điều hòa, thay thiết bị..."></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>


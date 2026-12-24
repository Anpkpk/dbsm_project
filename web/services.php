<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$ksId = active_hotel_id();
$hotels = user_hotels();
$editKS = $ksId > 0 ? $ksId : (int)($hotels[0]['MaKS'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_roles(['QuanTriChuoi', 'QuanLyKS']);
    $action = post_str('action', '');
    try {
        if ($action === 'save') {
            $id = post_int('MaDV', 0);
            $data = [post_str('TenDV'), (float)post_str('DonGia', '0'), post_str('DonViTinh', 'lần'), isset($_POST['TrangThai']) ? 1 : 0];
            if ($id > 0) {
                db_exec('UPDATE DICH_VU SET TenDV=?, DonGia=?, DonViTinh=?, TrangThai=? WHERE MaDV=?', [...$data, $id]);
            } else {
                $id = (int)db_exec('INSERT INTO DICH_VU (TenDV, DonGia, DonViTinh, TrangThai) VALUES (?,?,?,?)', $data);
            }
            if ($editKS > 0) {
                db_exec(
                    'INSERT INTO KHACH_SAN_DICH_VU (MaKS, MaDV, DonGia, TrangThai) VALUES (?,?,?,?)
                     ON DUPLICATE KEY UPDATE DonGia=VALUES(DonGia), TrangThai=VALUES(TrangThai)',
                    [$editKS, $id, $data[1], $data[3]]
                );
            }
            flash('Đã lưu dịch vụ.', 'success');
        } elseif ($action === 'ks_price') {
            $targetKS = post_int('MaKS', $editKS);
            require_record_hotel_access($targetKS);
            db_exec(
                'INSERT INTO KHACH_SAN_DICH_VU (MaKS, MaDV, DonGia, TrangThai) VALUES (?,?,?,?)
                 ON DUPLICATE KEY UPDATE DonGia=VALUES(DonGia), TrangThai=VALUES(TrangThai)',
                [$targetKS, post_int('MaDV'), (float)post_str('DonGia', '0'), isset($_POST['TrangThai']) ? 1 : 0]
            );
            flash('Đã cập nhật giá dịch vụ theo khách sạn.', 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('services.php');
}

$rows = db_query(
    'SELECT dv.*, t.SoLanSuDung, t.DoanhThu,
            IFNULL(ksdv.DonGia, dv.DonGia) AS GiaKS,
            IFNULL(ksdv.TrangThai, dv.TrangThai) AS TrangThaiKS
     FROM DICH_VU dv
     JOIN v_dich_vu_thong_ke t ON t.MaDV = dv.MaDV
     LEFT JOIN KHACH_SAN_DICH_VU ksdv ON ksdv.MaDV = dv.MaDV AND ksdv.MaKS = ?
     ORDER BY dv.MaDV',
    [$editKS]
);

$admin = is_admin();
$pageTitle = 'Dịch vụ';
$pageHeading = 'Quản lý dịch vụ & giá theo khách sạn';
$activeNav = 'services';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-cup-hot"></i> Danh mục dịch vụ (<?= count($rows) ?>)</span>
    <?php if ($admin): ?>
      <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#svcModal" onclick="fillSvc({})"><i class="bi bi-plus"></i> Thêm dịch vụ</button>
    <?php endif; ?>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>#</th><th>Tên dịch vụ</th><th class="text-end">Giá mặc định</th><th class="text-end">Giá KS đang chọn</th><th>Đơn vị</th><th>Trạng thái</th><th class="text-center">Lượt dùng</th><th class="text-end">Doanh thu</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['MaDV']) ?></td>
        <td class="fw-semibold"><?= e($r['TenDV']) ?></td>
        <td class="text-end text-muted"><?= vnd($r['DonGia']) ?></td>
        <td class="text-end fw-semibold text-primary"><?= vnd($r['GiaKS']) ?></td>
        <td><?= e($r['DonViTinh']) ?></td>
        <td><?= $r['TrangThaiKS'] ? '<span class="badge text-bg-success">Đang phục vụ</span>' : '<span class="badge text-bg-secondary">Ngưng</span>' ?></td>
        <td class="text-center"><?= e($r['SoLanSuDung']) ?></td>
        <td class="text-end"><?= vnd($r['DoanhThu']) ?></td>
        <td class="text-end text-nowrap">
          <?php if ($admin): ?>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#svcModal" onclick='fillSvc(<?= json_attr($r) ?>)'><i class="bi bi-pencil"></i></button>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<?php if ($admin): ?>
<div class="modal fade" id="svcModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="MaDV" id="s_id">
  <div class="modal-header"><h5 class="modal-title">Dịch vụ</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Tên dịch vụ *</label><input name="TenDV" id="s_ten" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Đơn giá (đ) *</label><input name="DonGia" id="s_gia" type="number" min="0" step="1000" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Đơn vị tính</label><input name="DonViTinh" id="s_dvt" class="form-control" value="lần"></div>
    <div class="col-12 form-check ms-2"><input type="checkbox" name="TrangThai" id="s_tt" class="form-check-input" checked><label class="form-check-label" for="s_tt">Đang phục vụ</label></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>
<?php endif; ?>
<?php
$extraScripts = <<<'HTML'
<script>
function fillSvc(s) {
  document.getElementById('s_id').value = s.MaDV || 0;
  document.getElementById('s_ten').value = s.TenDV || '';
  document.getElementById('s_gia').value = s.GiaKS ? parseInt(s.GiaKS, 10) : (s.DonGia ? parseInt(s.DonGia, 10) : '');
  document.getElementById('s_dvt').value = s.DonViTinh || 'lần';
  document.getElementById('s_tt').checked = s.MaDV ? !!Number(s.TrangThaiKS) : true;
}
</script>
HTML;
require __DIR__ . '/includes/footer.php';

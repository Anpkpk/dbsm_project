<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = get_int('id', 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_roles(['QuanLy', 'LeTan']);
    $action = post_str('action', '');
    try {
        if ($action === 'checkin') {
            db_call_proc('CALL sp_check_in(?)', [$id]);
            flash("Check-in phiếu #{$id} thành công.", 'success');
        } elseif ($action === 'add_service') {
            db_call_proc('CALL sp_them_dich_vu(?, ?, ?)', [$id, post_str('MaDV'), post_str('SoLuong', '1')]);
            flash('Đã ghi nhận dịch vụ.', 'success');
        } elseif ($action === 'del_service') {
            db_exec(
                "DELETE sd FROM SU_DUNG_DICH_VU sd JOIN DAT_PHONG dp ON dp.MaDP = sd.MaDP
                 WHERE sd.MaSD = ? AND dp.MaDP = ? AND dp.TrangThai = 'DaNhan'",
                [(int)post_str('MaSD', '0'), $id]
            );
            flash('Đã xóa dịch vụ.', 'success');
        } elseif ($action === 'checkout') {
            [, $mahd] = db_call_proc(
                'CALL sp_check_out(?, ?, ?, ?, @mahd)',
                [$id, $_SESSION['user_id'], post_str('GiamGia', '0'), post_str('PhuongThucTT')],
                '@mahd'
            );
            flash("Check-out thành công, đã lập hóa đơn #{$mahd}.", 'success');
            redirect('invoice_detail.php?id=' . (int)$mahd);
        } elseif ($action === 'cancel') {
            db_call_proc('CALL sp_huy_dat_phong(?, ?)', [$id, post_str('LyDo')]);
            flash("Đã hủy phiếu #{$id}.", 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('booking_detail.php?id=' . $id);
}

$dp = db_query('SELECT * FROM v_dat_phong_tong_hop WHERE MaDP = ?', [$id], true);
if (!$dp) {
    flash('Không tìm thấy phiếu đặt phòng.', 'danger');
    redirect('bookings.php');
}
$rooms = db_query(
    'SELECT ct.*, p.Tang, p.TrangThai, lp.TenLoai FROM CHI_TIET_DAT_PHONG ct
     JOIN PHONG p ON p.MaPhong = ct.MaPhong JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai WHERE ct.MaDP = ?',
    [$id]
);
$services = db_query(
    'SELECT sd.*, dv.TenDV, dv.DonViTinh FROM SU_DUNG_DICH_VU sd
     JOIN DICH_VU dv ON dv.MaDV = sd.MaDV WHERE sd.MaDP = ? ORDER BY sd.ThoiGian',
    [$id]
);
$money = db_query(
    'SELECT fn_so_dem(?) AS SoDem, fn_tien_phong(?) AS TienPhong, fn_tien_dich_vu(?) AS TienDV',
    [$id, $id, $id],
    true
);
$invoice = db_query('SELECT MaHD FROM HOA_DON WHERE MaDP = ?', [$id], true);
$allServices = db_query('SELECT * FROM DICH_VU WHERE TrangThai = 1 ORDER BY TenDV');

$canEdit = can_operate();
$pageTitle = 'Phiếu đặt phòng #' . $dp['MaDP'];
$pageHeading = 'Chi tiết phiếu đặt phòng #' . $dp['MaDP'];
$activeNav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-info-circle"></i> Thông tin phiếu #<?= e($dp['MaDP']) ?></span>
        <?= badge_dp($dp['TrangThai']) ?>
      </div>
      <div class="card-body">
        <dl class="row small mb-0">
          <dt class="col-5">Khách hàng</dt>
          <dd class="col-7"><a href="customer_detail.php?id=<?= (int)$dp['MaKH'] ?>" class="fw-semibold"><?= e($dp['TenKhach']) ?></a></dd>
          <dt class="col-5">SĐT / CCCD</dt><dd class="col-7"><?= e($dp['SDT']) ?> · <?= e($dp['CCCD']) ?></dd>
          <dt class="col-5">Ngày đặt</dt><dd class="col-7"><?= fmt_dt($dp['NgayDat']) ?></dd>
          <dt class="col-5">Nhận → Trả</dt><dd class="col-7"><?= fmt_date($dp['NgayNhan']) ?> → <?= fmt_date($dp['NgayTra']) ?> (<?= e($money['SoDem']) ?> đêm)</dd>
          <dt class="col-5">Check-in thực tế</dt><dd class="col-7"><?= fmt_dt($dp['ThoiGianCheckIn']) ?: '—' ?></dd>
          <dt class="col-5">Check-out thực tế</dt><dd class="col-7"><?= fmt_dt($dp['ThoiGianCheckOut']) ?: '—' ?></dd>
          <dt class="col-5">Số người</dt><dd class="col-7"><?= e($dp['SoNguoi']) ?></dd>
          <dt class="col-5">Tiền cọc</dt><dd class="col-7"><?= vnd($dp['TienCoc']) ?></dd>
          <dt class="col-5">Nhân viên lập</dt><dd class="col-7"><?= e($dp['TenNhanVien'] ?: '—') ?></dd>
          <dt class="col-5">Ghi chú</dt><dd class="col-7"><?= e($dp['GhiChu'] ?: '—') ?></dd>
        </dl>

        <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-2">
          <?php if ($dp['TrangThai'] === 'DaDat' && $canEdit): ?>
            <form method="post">
              <input type="hidden" name="action" value="checkin">
              <button class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-right"></i> Check-in</button>
            </form>
            <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal">
              <i class="bi bi-x-circle"></i> Hủy phiếu</button>
          <?php endif; ?>
          <?php if ($invoice): ?>
            <a href="invoice_detail.php?id=<?= (int)$invoice['MaHD'] ?>" class="btn btn-success btn-sm">
              <i class="bi bi-receipt"></i> Xem hóa đơn #<?= e($invoice['MaHD']) ?></a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if ($dp['TrangThai'] === 'DaNhan' && $canEdit): ?>
    <div class="card border-danger" id="checkout">
      <div class="card-header text-danger"><i class="bi bi-cash-coin"></i> Thanh toán & Check-out (<code>sp_check_out</code>)</div>
      <div class="card-body">
        <table class="table table-sm mb-3">
          <tr><td>Tiền phòng (<?= e($money['SoDem']) ?> đêm)</td><td class="text-end fw-semibold"><?= vnd($money['TienPhong']) ?></td></tr>
          <tr><td>Tiền dịch vụ</td><td class="text-end fw-semibold"><?= vnd($money['TienDV']) ?></td></tr>
          <tr><td>Đã cọc</td><td class="text-end text-success">-<?= vnd($dp['TienCoc']) ?></td></tr>
          <tr class="table-light"><th>Tạm tính còn lại</th>
            <th class="text-end text-danger"><?= vnd((float)$money['TienPhong'] + (float)$money['TienDV'] - (float)$dp['TienCoc']) ?></th></tr>
        </table>
        <form method="post" onsubmit="return confirm('Xác nhận check-out và lập hóa đơn?')">
          <input type="hidden" name="action" value="checkout">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small">Giảm giá (đ)</label>
              <input type="number" name="GiamGia" value="0" min="0" step="1000" class="form-control form-control-sm">
            </div>
            <div class="col-6">
              <label class="form-label small">Phương thức thanh toán</label>
              <select name="PhuongThucTT" class="form-select form-select-sm">
                <?php foreach (PTTT as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <button class="btn btn-danger w-100"><i class="bi bi-box-arrow-right"></i> Check-out & Lập hóa đơn</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-door-open"></i> Danh sách phòng đặt (<?= count($rooms) ?>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Phòng</th><th>Tầng</th><th>Loại phòng</th><th>Trạng thái</th><th class="text-end">Đơn giá chốt/đêm</th></tr></thead>
        <tbody>
        <?php foreach ($rooms as $r): ?>
          <tr>
            <td><b><?= e($r['MaPhong']) ?></b></td><td><?= e($r['Tang']) ?></td><td><?= e($r['TenLoai']) ?></td>
            <td><?= badge_phong($r['TrangThai']) ?></td><td class="text-end"><?= vnd($r['DonGia']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot class="table-light"><tr><th colspan="4">Tổng tiền phòng (<?= e($money['SoDem']) ?> đêm)</th>
          <th class="text-end"><?= vnd($money['TienPhong']) ?></th></tr></tfoot>
      </table></div>
    </div>

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-cup-hot"></i> Dịch vụ đã sử dụng (<?= count($services) ?>)</span>
        <span class="fw-bold text-primary"><?= vnd($money['TienDV']) ?></span>
      </div>
      <?php if ($dp['TrangThai'] === 'DaNhan' && $canEdit): ?>
      <div class="card-body border-bottom bg-light py-2">
        <form method="post" class="row g-2 align-items-center">
          <input type="hidden" name="action" value="add_service">
          <div class="col-md-7">
            <select name="MaDV" class="form-select form-select-sm" required>
              <option value="">-- Chọn dịch vụ --</option>
              <?php foreach ($allServices as $dv): ?>
                <option value="<?= (int)$dv['MaDV'] ?>"><?= e($dv['TenDV']) ?> (<?= vnd($dv['DonGia']) ?>/<?= e($dv['DonViTinh']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2"><input type="number" name="SoLuong" value="1" min="1" class="form-control form-control-sm"></div>
          <div class="col-md-3"><button class="btn btn-sm btn-dark w-100"><i class="bi bi-plus"></i> Thêm</button></div>
        </form>
      </div>
      <?php endif; ?>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Thời gian</th><th>Dịch vụ</th><th>SL</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th><th></th></tr></thead>
        <tbody>
        <?php if ($services): foreach ($services as $s): ?>
          <tr>
            <td class="small"><?= fmt_dt($s['ThoiGian']) ?></td>
            <td><?= e($s['TenDV']) ?></td>
            <td><?= e($s['SoLuong']) ?> <?= e($s['DonViTinh']) ?></td>
            <td class="text-end"><?= vnd($s['DonGia']) ?></td>
            <td class="text-end fw-semibold"><?= vnd($s['ThanhTien']) ?></td>
            <td class="text-end">
              <?php if ($dp['TrangThai'] === 'DaNhan' && $canEdit): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Xóa dịch vụ này?')">
                  <input type="hidden" name="action" value="del_service">
                  <input type="hidden" name="MaSD" value="<?= (int)$s['MaSD'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Xóa</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center text-muted py-3">Chưa sử dụng dịch vụ</td></tr>
        <?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>

<?php if ($dp['TrangThai'] === 'DaDat' && $canEdit): ?>
<div class="modal fade" id="cancelModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <input type="hidden" name="action" value="cancel">
  <div class="modal-header"><h5 class="modal-title">Hủy phiếu đặt #<?= e($dp['MaDP']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <label class="form-label">Lý do hủy</label>
    <input name="LyDo" class="form-control" placeholder="Khách đổi kế hoạch..." required>
  </div>
  <div class="modal-footer"><button class="btn btn-danger">Xác nhận hủy</button></div>
</form></div></div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>

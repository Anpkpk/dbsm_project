<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = get_int('id', 0);
$dp = db_query('SELECT * FROM v_dat_phong_tong_hop WHERE MaDP = ?', [$id], true);
if (!$dp) {
    flash('Không tìm thấy phiếu đặt phòng.', 'danger');
    redirect('bookings.php');
}
// Kiểm tra quyền theo bản ghi: chặn truy cập phiếu của khách sạn khác -> HTTP 403
require_record_hotel_access((int)$dp['MaKS']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_roles(['QuanTriChuoi', 'QuanLyKS', 'LeTan']);
    $action = post_str('action', '');
    try {
        if ($action === 'confirm_online') {
            db_call_proc(
                'CALL sp_xac_nhan_dat_phong_online(?, ?, ?, ?, ?)',
                [$id, (float)post_str('SoTienCoc', '0'), post_str('PhuongThuc', 'ChuyenKhoan'), post_str('MaThamChieu'), (int)$_SESSION['user_id']]
            );
            flash('Đã xác nhận cọc phiếu trực tuyến.', 'success');
        } elseif ($action === 'checkin') {
            db_call_proc('CALL sp_check_in(?)', [$id]);
            flash("Check-in phiếu {$dp['MaPhieu']} thành công.", 'success');
        } elseif ($action === 'change_dates') {
            db_call_proc('CALL sp_doi_ngay(?, ?, ?)', [$id, post_str('NgayNhanMoi'), post_str('NgayTraMoi')]);
            flash('Đã đổi ngày / gia hạn thành công.', 'success');
        } elseif ($action === 'change_room') {
            db_call_proc(
                'CALL sp_doi_phong(?, ?, ?, ?, ?, ?)',
                [$id, post_int('PhongIDCu'), post_int('PhongIDMoi'), isset($_POST['GiuGiaCu']) ? 1 : 0, post_str('LyDo'), (int)$_SESSION['user_id']]
            );
            flash('Đã đổi phòng thành công.', 'success');
        } elseif ($action === 'add_guest') {
            $phongId = post_int('PhongID');
            $curCnt = (int)(db_query('SELECT COUNT(*) AS c FROM KHACH_LUU_TRU WHERE MaDP = ? AND PhongID = ?', [$id, $phongId], true)['c'] ?? 0);
            $cap = (int)(db_query('SELECT lp.SucChua FROM PHONG p JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai WHERE p.PhongID = ?', [$phongId], true)['SucChua'] ?? 2);
            if ($curCnt >= $cap) {
                flash("Phòng đã đủ sức chứa tối đa ({$cap} khách).", 'danger');
            } else {
                db_exec(
                    'INSERT INTO KHACH_LUU_TRU (MaDP, PhongID, HoTen, GioiTinh, CCCD, SDT, QuocTich) VALUES (?,?,?,?,?,?,?)',
                    [$id, $phongId, post_str('HoTen'), post_str('GioiTinh', 'Nam'), post_str('CCCD'), post_str('SDT'), post_str('QuocTich', 'Việt Nam')]
                );
                flash('Đã thêm khách ở cùng.', 'success');
            }
        } elseif ($action === 'del_guest') {
            db_exec('DELETE FROM KHACH_LUU_TRU WHERE MaKLT = ? AND MaDP = ?', [post_int('MaKLT'), $id]);
            flash('Đã xóa khách ở cùng.', 'success');
        } elseif ($action === 'add_service') {
            db_call_proc('CALL sp_them_dich_vu(?, ?, ?)', [$id, post_int('MaDV'), post_int('SoLuong', 1)]);
            flash('Đã ghi nhận dịch vụ.', 'success');
        } elseif ($action === 'del_service') {
            db_exec(
                "DELETE sd FROM SU_DUNG_DICH_VU sd JOIN DAT_PHONG dp ON dp.MaDP = sd.MaDP
                 WHERE sd.MaSD = ? AND dp.MaDP = ? AND dp.TrangThai = 'DaNhan'",
                [post_int('MaSD'), $id]
            );
            flash('Đã xóa dịch vụ.', 'success');
        } elseif ($action === 'payment') {
            $loai = post_str('Loai', 'ThanhToan');
            if ($loai === 'HoanTien' && !is_admin()) {
                flash('Chỉ Quản lý KS hoặc Quản trị chuỗi mới được hoàn tiền.', 'danger');
            } else {
                db_call_proc(
                    'CALL sp_ghi_nhan_thanh_toan(?, NULL, ?, ?, ?, ?, ?, ?)',
                    [$id, $loai, (float)post_str('SoTien', '0'), post_str('PhuongThuc', 'TienMat'), post_str('MaThamChieu'), post_str('GhiChu'), (int)$_SESSION['user_id']]
                );
                flash('Đã ghi nhận giao dịch vào sổ cái.', 'success');
            }
        } elseif ($action === 'checkout') {
            [, $mahd] = db_call_proc(
                'CALL sp_check_out(?, ?, ?, ?, ?, @mahd)',
                [$id, (int)$_SESSION['user_id'], (float)post_str('GiamGia', '0'), post_str('PhuongThucTT', 'TienMat'), isset($_POST['ThuNgay']) ? 1 : 0],
                '@mahd'
            );
            flash("Check-out thành công, đã lập hóa đơn #{$mahd}.", 'success');
            redirect('invoice_detail.php?id=' . (int)$mahd);
        } elseif ($action === 'cancel') {
            db_call_proc('CALL sp_huy_dat_phong(?, ?, ?)', [$id, post_str('LyDo'), (int)$_SESSION['user_id']]);
            flash("Đã hủy phiếu {$dp['MaPhieu']} và xử lý hoàn cọc theo chính sách.", 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('booking_detail.php?id=' . $id);
}

$rooms = db_query(
    'SELECT ct.*, p.SoPhong, p.Tang, p.TrangThai, lp.TenLoai, lp.SucChua
     FROM CHI_TIET_DAT_PHONG ct
     JOIN PHONG p ON p.PhongID = ct.PhongID
     JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
     WHERE ct.MaDP = ?',
    [$id]
);
$nightly = db_query(
    'SELECT pd.*, p.SoPhong FROM PHONG_DEM pd JOIN PHONG p ON p.PhongID = pd.PhongID WHERE pd.MaDP = ? ORDER BY pd.PhongID, pd.Ngay',
    [$id]
);
$guests = db_query(
    'SELECT klt.*, p.SoPhong FROM KHACH_LUU_TRU klt JOIN PHONG p ON p.PhongID = klt.PhongID WHERE klt.MaDP = ? ORDER BY klt.MaKLT',
    [$id]
);
$services = db_query(
    'SELECT sd.*, dv.TenDV, dv.DonViTinh FROM SU_DUNG_DICH_VU sd
     JOIN DICH_VU dv ON dv.MaDV = sd.MaDV WHERE sd.MaDP = ? ORDER BY sd.ThoiGian',
    [$id]
);
$payments = db_query(
    'SELECT tt.*, nv.HoTen AS TenNV FROM THANH_TOAN tt LEFT JOIN NHAN_VIEN nv ON nv.MaNV = tt.MaNV WHERE tt.MaDP = ? ORDER BY tt.ThoiGian DESC',
    [$id]
);
$money = db_query(
    'SELECT fn_so_dem(?) AS SoDem, fn_tien_phong(?) AS TienPhong, fn_tien_dich_vu(?) AS TienDV, fn_tong_da_thu(?) AS DaThu, fn_cong_no(?) AS CongNo',
    [$id, $id, $id, $id, $id],
    true
);
$invoices = db_query("SELECT MaHD, SoHoaDon, TongTien, TrangThai FROM HOA_DON WHERE MaDP = ? ORDER BY MaHD DESC", [$id]);
$allServices = db_query(
    'SELECT dv.MaDV, dv.TenDV, dv.DonViTinh, IFNULL(ksdv.DonGia, dv.DonGia) AS DonGia
     FROM DICH_VU dv LEFT JOIN KHACH_SAN_DICH_VU ksdv ON ksdv.MaDV = dv.MaDV AND ksdv.MaKS = ?
     WHERE IFNULL(ksdv.TrangThai, dv.TrangThai) = 1 ORDER BY dv.TenDV',
    [(int)$dp['MaKS']]
);
$otherRooms = db_query(
    "SELECT p.PhongID, p.SoPhong, lp.TenLoai FROM PHONG p JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
     WHERE p.MaKS = ? AND p.TrangThai <> 'BaoTri' ORDER BY p.Tang, p.SoPhong",
    [(int)$dp['MaKS']]
);

$canEdit = can_operate();
$pageTitle = 'Phiếu ' . $dp['MaPhieu'];
$pageHeading = 'Phiếu đặt phòng ' . $dp['MaPhieu'];
$activeNav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-info-circle"></i> <?= e($dp['MaPhieu']) ?> <span class="badge text-bg-light border"><?= e($dp['MaCode']) ?></span></span>
        <?= badge_dp($dp['TrangThai']) ?>
      </div>
      <div class="card-body">
        <dl class="row small mb-0">
          <dt class="col-5">Khách hàng</dt>
          <dd class="col-7"><a href="customer_detail.php?id=<?= (int)$dp['MaKH'] ?>" class="fw-semibold"><?= e($dp['TenKhach']) ?></a></dd>
          <dt class="col-5">SĐT / CCCD</dt><dd class="col-7"><?= e($dp['SDT']) ?> · <?= e(mask_cccd($dp['CCCD'])) ?></dd>
          <dt class="col-5">Nguồn đặt</dt><dd class="col-7"><?= e(NGUON_DAT[$dp['Nguon']] ?? $dp['Nguon']) ?></dd>
          <dt class="col-5">Nhận → Trả</dt><dd class="col-7"><?= fmt_date($dp['NgayNhan']) ?> → <?= fmt_date($dp['NgayTra']) ?> (<?= e($money['SoDem']) ?> đêm)</dd>
          <dt class="col-5">Check-in thực tế</dt><dd class="col-7"><?= fmt_dt($dp['ThoiGianCheckIn']) ?: '—' ?></dd>
          <dt class="col-5">Check-out thực tế</dt><dd class="col-7"><?= fmt_dt($dp['ThoiGianCheckOut']) ?: '—' ?></dd>
          <dt class="col-5">Số người</dt><dd class="col-7"><?= e($dp['SoNguoi']) ?></dd>
          <?php if ($dp['MaKM']): ?>
          <dt class="col-5">Khuyến mãi</dt><dd class="col-7"><code><?= e($dp['MaKM']) ?></code> (-<?= vnd($dp['TienGiamKM']) ?>)</dd>
          <?php endif; ?>
          <dt class="col-5">Đã thu (sổ cái)</dt><dd class="col-7 text-success fw-semibold"><?= vnd($money['DaThu']) ?></dd>
          <dt class="col-5">Công nợ còn lại</dt><dd class="col-7 fw-bold <?= (float)$money['CongNo'] > 0 ? 'text-danger' : 'text-success' ?>"><?= vnd($money['CongNo']) ?></dd>
          <dt class="col-5">Ghi chú</dt><dd class="col-7"><?= e($dp['GhiChu'] ?: '—') ?></dd>
        </dl>

        <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-2">
          <a href="booking_confirm.php?id=<?= (int)$dp['MaDP'] ?>" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer"></i> In xác nhận</a>
          <?php if ($dp['TrangThai'] === 'ChoCoc' && $canEdit): ?>
            <button class="btn btn-info btn-sm text-white" data-bs-toggle="modal" data-bs-target="#confirmOnlineModal">Xác nhận cọc</button>
          <?php endif; ?>
          <?php if ($dp['TrangThai'] === 'DaDat' && $canEdit): ?>
            <form method="post" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="checkin">
              <button class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-right"></i> Check-in</button>
            </form>
          <?php endif; ?>
          <?php if (in_array($dp['TrangThai'], ['DaDat', 'DaNhan'], true) && $canEdit): ?>
            <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#changeDatesModal"><i class="bi bi-calendar-range"></i> Đổi ngày</button>
            <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#changeRoomModal"><i class="bi bi-arrow-left-right"></i> Đổi phòng</button>
          <?php endif; ?>
          <?php if ($canEdit): ?>
            <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="bi bi-cash"></i> Thu / Hoàn tiền</button>
          <?php endif; ?>
          <?php if (in_array($dp['TrangThai'], ['ChoCoc', 'DaDat'], true) && $canEdit): ?>
            <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-x-circle"></i> Hủy phiếu</button>
          <?php endif; ?>
        </div>
        <?php if ($invoices): ?>
          <div class="mt-2 pt-2 border-top small">
            <b>Hóa đơn:</b>
            <?php foreach ($invoices as $inv): ?>
              <a href="invoice_detail.php?id=<?= (int)$inv['MaHD'] ?>" class="badge text-bg-<?= $inv['TrangThai'] === 'HoatDong' ? 'success' : 'secondary' ?> text-decoration-none me-1">
                <?= e($inv['SoHoaDon']) ?> (<?= vnd($inv['TongTien']) ?>)
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($dp['TrangThai'] === 'DaNhan' && $canEdit): ?>
    <div class="card border-danger mb-3" id="checkout">
      <div class="card-header text-danger"><i class="bi bi-cash-coin"></i> Check-out & Lập hóa đơn</div>
      <div class="card-body">
        <table class="table table-sm mb-3">
          <tr><td>Tiền phòng (<?= e($money['SoDem']) ?> đêm)</td><td class="text-end fw-semibold"><?= vnd($money['TienPhong']) ?></td></tr>
          <tr><td>Tiền dịch vụ</td><td class="text-end fw-semibold"><?= vnd($money['TienDV']) ?></td></tr>
          <tr><td>Đã thu (cọc/TT)</td><td class="text-end text-success">-<?= vnd($money['DaThu']) ?></td></tr>
          <tr class="table-light"><th>Tạm tính trước thuế/phí</th>
            <th class="text-end text-danger"><?= vnd((float)$money['TienPhong'] + (float)$money['TienDV'] - (float)$dp['TienGiamKM'] - (float)$money['DaThu']) ?></th></tr>
        </table>
        <form method="post" onsubmit="return confirm('Xác nhận check-out, giải phóng đêm chưa ở (nếu trả sớm) và lập hóa đơn?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="checkout">
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small">Giảm giá thêm (đ)</label>
              <input type="number" name="GiamGia" value="0" min="0" step="1000" class="form-control form-control-sm">
            </div>
            <div class="col-6">
              <label class="form-label small">PT thanh toán</label>
              <select name="PhuongThucTT" class="form-select form-select-sm">
                <?php foreach (PTTT as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-check mb-3">
            <input type="checkbox" name="ThuNgay" id="chkThuNgay" class="form-check-input" checked>
            <label for="chkThuNgay" class="form-check-label small">Thu đủ công nợ còn lại ngay khi check-out</label>
          </div>
          <button class="btn btn-danger w-100"><i class="bi bi-box-arrow-right"></i> Check-out & Lập hóa đơn</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-wallet2"></i> Sổ cái thanh toán (<?= count($payments) ?>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Thời gian</th><th>Loại</th><th>PT</th><th class="text-end">Số tiền</th></tr></thead>
        <tbody>
        <?php if ($payments): foreach ($payments as $p): ?>
          <tr>
            <td class="small"><?= fmt_dt($p['ThoiGian']) ?><br><span class="text-muted"><?= e($p['GhiChu']) ?></span></td>
            <td><?= badge_tt_gd($p['Loai']) ?></td>
            <td class="small"><?= e(PTTT[$p['PhuongThuc']] ?? $p['PhuongThuc']) ?></td>
            <td class="text-end fw-semibold"><?= $p['Loai'] === 'HoanTien' ? '-' : '' ?><?= vnd($p['SoTien']) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4" class="text-center text-muted py-3">Chưa có giao dịch</td></tr>
        <?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-door-open"></i> Phòng đặt & Giá chốt từng đêm (<?= count($rooms) ?> phòng)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Phòng</th><th>Tầng</th><th>Loại</th><th>Trạng thái</th><th class="text-end">Đơn giá TB/đêm</th></tr></thead>
        <tbody>
        <?php foreach ($rooms as $r): ?>
          <tr>
            <td><b><?= e($r['SoPhong']) ?></b></td><td><?= e($r['Tang']) ?></td><td><?= e($r['TenLoai']) ?></td>
            <td><?= badge_phong($r['TrangThai']) ?></td><td class="text-end"><?= vnd($r['DonGia']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot class="table-light"><tr><th colspan="4">Tổng tiền phòng (<?= count($nightly) ?> đêm-phòng)</th>
          <th class="text-end"><?= vnd($money['TienPhong']) ?></th></tr></tfoot>
      </table></div>
      <?php if ($nightly): ?>
      <div class="card-body py-2 bg-light small">
        <b>Chi tiết <code>PHONG_DEM</code>:</b>
        <div class="d-flex flex-wrap gap-1 mt-1">
          <?php foreach ($nightly as $nd): ?>
            <span class="badge text-bg-light border">P.<?= e($nd['SoPhong']) ?> · <?= fmt_date($nd['Ngay']) ?>: <?= vnd($nd['DonGia']) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people"></i> Danh sách khách ở cùng (<?= count($guests) ?>)</span>
        <?php if (in_array($dp['TrangThai'], ['DaDat', 'DaNhan'], true) && $canEdit): ?>
          <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#guestModal">+ Thêm khách</button>
        <?php endif; ?>
      </div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Phòng</th><th>Họ tên</th><th>CCCD</th><th>SĐT</th><th>Quốc tịch</th><th></th></tr></thead>
        <tbody>
        <?php if ($guests): foreach ($guests as $g): ?>
          <tr>
            <td><b><?= e($g['SoPhong']) ?></b></td><td><?= e($g['HoTen']) ?></td>
            <td><code><?= e(mask_cccd($g['CCCD'])) ?></code></td><td><?= e($g['SDT']) ?></td><td><?= e($g['QuocTich']) ?></td>
            <td class="text-end">
              <?php if ($canEdit): ?>
              <form method="post" class="d-inline"><?= csrf_field() ?>
                <input type="hidden" name="action" value="del_guest"><input type="hidden" name="MaKLT" value="<?= (int)$g['MaKLT'] ?>">
                <button class="btn btn-sm btn-outline-danger">Xóa</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center text-muted py-2">Chưa khai báo khách ở cùng</td></tr>
        <?php endif; ?>
        </tbody>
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
          <?= csrf_field() ?>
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
            <td class="small"><?= fmt_dt($s['ThoiGian']) ?></td><td><?= e($s['TenDV']) ?></td>
            <td><?= e($s['SoLuong']) ?> <?= e($s['DonViTinh']) ?></td>
            <td class="text-end"><?= vnd($s['DonGia']) ?></td><td class="text-end fw-semibold"><?= vnd($s['ThanhTien']) ?></td>
            <td class="text-end">
              <?php if ($dp['TrangThai'] === 'DaNhan' && $canEdit): ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Xóa dịch vụ này?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="del_service"><input type="hidden" name="MaSD" value="<?= (int)$s['MaSD'] ?>">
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

<!-- Modals -->
<div class="modal fade" id="changeDatesModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="change_dates">
  <div class="modal-header"><h5 class="modal-title">Đổi ngày / Gia hạn</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-6"><label class="form-label">Ngày nhận mới</label><input type="date" name="NgayNhanMoi" value="<?= e($dp['NgayNhan']) ?>" class="form-control" <?= $dp['TrangThai'] === 'DaNhan' ? 'readonly' : '' ?> required></div>
    <div class="col-6"><label class="form-label">Ngày trả mới</label><input type="date" name="NgayTraMoi" value="<?= e($dp['NgayTra']) ?>" class="form-control" required></div>
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Cập nhật ngày</button></div>
</form></div></div>

<div class="modal fade" id="changeRoomModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="change_room">
  <div class="modal-header"><h5 class="modal-title">Đổi phòng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-6"><label class="form-label">Phòng cũ</label><select name="PhongIDCu" class="form-select">
      <?php foreach ($rooms as $r): ?><option value="<?= (int)$r['PhongID'] ?>">P.<?= e($r['SoPhong']) ?> (<?= e($r['TenLoai']) ?>)</option><?php endforeach; ?>
    </select></div>
    <div class="col-6"><label class="form-label">Phòng mới</label><select name="PhongIDMoi" class="form-select">
      <?php foreach ($otherRooms as $or): ?><option value="<?= (int)$or['PhongID'] ?>">P.<?= e($or['SoPhong']) ?> (<?= e($or['TenLoai']) ?>)</option><?php endforeach; ?>
    </select></div>
    <div class="col-12"><label class="form-label">Lý do đổi phòng *</label><input name="LyDo" class="form-control" required placeholder="Khách yêu cầu nâng hạng / sự cố phòng..."></div>
    <div class="col-12 form-check ms-2"><input type="checkbox" name="GiuGiaCu" id="giuGia" class="form-check-input" checked><label for="giuGia" class="form-check-label">Giữ nguyên giá cũ</label></div>
  </div>
  <div class="modal-footer"><button class="btn btn-warning">Xác nhận đổi phòng</button></div>
</form></div></div>

<div class="modal fade" id="paymentModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="payment">
  <div class="modal-header"><h5 class="modal-title">Ghi nhận giao dịch thanh toán</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-6"><label class="form-label">Loại</label><select name="Loai" class="form-select">
      <option value="DatCoc">Đặt cọc</option><option value="ThanhToan" selected>Thanh toán</option>
      <?php if (is_admin()): ?><option value="HoanTien">Hoàn tiền</option><?php endif; ?>
    </select></div>
    <div class="col-6"><label class="form-label">Phương thức</label><select name="PhuongThuc" class="form-select">
      <?php foreach (PTTT as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-6"><label class="form-label">Số tiền (đ) *</label><input type="number" name="SoTien" min="1000" step="1000" value="<?= max(0, (int)$money['CongNo']) ?>" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Mã tham chiếu</label><input name="MaThamChieu" class="form-control" placeholder="Mã giao dịch NH..."></div>
    <div class="col-12"><label class="form-label">Ghi chú</label><input name="GhiChu" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-success">Ghi sổ cái</button></div>
</form></div></div>

<div class="modal fade" id="guestModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="add_guest">
  <div class="modal-header"><h5 class="modal-title">Thêm khách ở cùng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-6"><label class="form-label">Phòng</label><select name="PhongID" class="form-select">
      <?php foreach ($rooms as $r): ?><option value="<?= (int)$r['PhongID'] ?>">P.<?= e($r['SoPhong']) ?> (tối đa <?= e($r['SucChua']) ?>)</option><?php endforeach; ?>
    </select></div>
    <div class="col-6"><label class="form-label">Giới tính</label><select name="GioiTinh" class="form-select">
      <?php foreach (GIOI_TINH as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-12"><label class="form-label">Họ tên *</label><input name="HoTen" class="form-control" required></div>
    <div class="col-6"><label class="form-label">CCCD / Hộ chiếu</label><input name="CCCD" class="form-control"></div>
    <div class="col-6"><label class="form-label">SĐT</label><input name="SDT" class="form-control"></div>
    <div class="col-12"><label class="form-label">Quốc tịch</label><input name="QuocTich" value="Việt Nam" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-dark">Lưu</button></div>
</form></div></div>

<div class="modal fade" id="cancelModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
  <div class="modal-header"><h5 class="modal-title">Hủy phiếu <?= e($dp['MaPhieu']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <p class="small text-muted">Hệ thống tự động tính phí hủy theo chính sách khách sạn và tạo giao dịch hoàn cọc dư (nếu có).</p>
    <label class="form-label">Lý do hủy *</label><input name="LyDo" class="form-control" required>
  </div>
  <div class="modal-footer"><button class="btn btn-danger">Xác nhận hủy</button></div>
</form></div></div>

<?php if ($dp['TrangThai'] === 'ChoCoc'): ?>
<div class="modal fade" id="confirmOnlineModal"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="confirm_online">
  <div class="modal-header"><h5 class="modal-title">Xác nhận cọc đặt phòng online</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-6"><label class="form-label">Số tiền cọc (đ) *</label><input type="number" name="SoTienCoc" min="1000" step="1000" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Phương thức</label><select name="PhuongThuc" class="form-select">
      <?php foreach (PTTT as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-12"><label class="form-label">Mã tham chiếu CK</label><input name="MaThamChieu" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-info text-white">Xác nhận</button></div>
</form></div></div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>

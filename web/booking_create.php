<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS', 'LeTan']);

$hotels = user_hotels();
$ksId = active_hotel_id();
if ($ksId === 0 && $hotels) {
    $ksId = get_int('ma_ks', (int)$hotels[0]['MaKS']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $postKS = post_int('MaKS', $ksId);
    require_record_hotel_access($postKS);
    $phongs = isset($_POST['phong']) && is_array($_POST['phong']) ? array_map('intval', $_POST['phong']) : [];
    try {
        [, $madp] = db_call_proc(
            'CALL sp_tao_dat_phong(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @madp)',
            [
                $postKS,
                post_int('MaKH'),
                (int)$_SESSION['user_id'],
                post_str('Nguon', 'TaiQuay'),
                post_str('NgayNhan'),
                post_str('NgayTra'),
                post_int('SoNguoi', 1),
                (float)post_str('TienCoc', '0'),
                post_str('PhuongThucCoc', 'TienMat'),
                post_str('MaKM'),
                post_str('GhiChu'),
                implode(',', $phongs),
            ],
            '@madp'
        );
        flash("Đặt phòng thành công! Mã phiếu #{$madp}.", 'success');
        redirect('booking_detail.php?id=' . (int)$madp);
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
        $q = http_build_query([
            'ma_ks' => $postKS,
            'nhan'  => post_str('NgayNhan', ''),
            'tra'   => post_str('NgayTra', ''),
            'makh'  => post_str('MaKH', ''),
            'loai'  => get_str('loai'),
        ]);
        redirect('booking_create.php?' . $q);
    }
}

$nhan = get_str('nhan') ?: date('Y-m-d');
$tra  = get_str('tra')  ?: date('Y-m-d', strtotime('+1 day'));
$loai = get_str('loai');
$makh = get_int('makh', 0);
$selKS = get_int('ma_ks', $ksId);
if ($selKS <= 0 && $hotels) {
    $selKS = (int)$hotels[0]['MaKS'];
}
require_record_hotel_access($selKS);

$available = null;
if (isset($_GET['nhan'])) {
    try {
        [$available] = db_call_proc('CALL sp_tim_phong_trong(?, ?, ?, ?)', [$selKS, $nhan, $tra, $loai !== '' ? $loai : null]);
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
}

$customers = db_query('SELECT MaKH, HoTen, SDT, CCCD FROM KHACH_HANG ORDER BY HoTen');
$types = db_query('SELECT lp.MaLoai, lp.TenLoai, kslp.GiaCoBan FROM KHACH_SAN_LOAI_PHONG kslp JOIN LOAI_PHONG lp ON lp.MaLoai = kslp.MaLoai WHERE kslp.MaKS = ? ORDER BY kslp.GiaCoBan', [$selKS]);
$promos = db_query('SELECT MaKM, TenKM FROM KHUYEN_MAI WHERE TrangThai = 1 AND CURDATE() BETWEEN TuNgay AND DenNgay AND (MaKS IS NULL OR MaKS = ?) AND DaSuDung < SoLuotToiDa', [$selKS]);
$soDem = max(0, (int)((strtotime($tra) - strtotime($nhan)) / 86400));

$pageTitle = 'Đặt phòng mới';
$pageHeading = 'Tạo phiếu đặt phòng (PHONG_DEM + Giá động)';
$activeNav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
  <div class="card-header"><i class="bi bi-search"></i> Bước 1: Tìm phòng trống</div>
  <div class="card-body">
    <form class="row g-3 align-items-end">
      <div class="col-md-3">
        <label class="form-label">Khách sạn</label>
        <select name="ma_ks" class="form-select" required>
          <?php foreach ($hotels as $h): ?>
            <option value="<?= (int)$h['MaKS'] ?>" <?= $selKS === (int)$h['MaKS'] ? 'selected' : '' ?>><?= e($h['MaCode']) ?> · <?= e($h['TenKS']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Ngày nhận</label>
        <input type="date" name="nhan" value="<?= e($nhan) ?>" class="form-control" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Ngày trả</label>
        <input type="date" name="tra" value="<?= e($tra) ?>" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Loại phòng</label>
        <select name="loai" class="form-select">
          <option value="">Tất cả loại</option>
          <?php foreach ($types as $t): ?>
            <option value="<?= e($t['MaLoai']) ?>" <?= $loai === $t['MaLoai'] ? 'selected' : '' ?>><?= e($t['TenLoai']) ?> (<?= vnd($t['GiaCoBan']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($makh): ?><input type="hidden" name="makh" value="<?= $makh ?>"><?php endif; ?>
      <div class="col-md-2">
        <button class="btn btn-dark w-100"><i class="bi bi-search"></i> Tìm</button>
      </div>
    </form>
  </div>
</div>

<?php if ($available !== null): ?>
<form method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="MaKS" value="<?= $selKS ?>">
  <input type="hidden" name="NgayNhan" value="<?= e($nhan) ?>">
  <input type="hidden" name="NgayTra" value="<?= e($tra) ?>">
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header d-flex justify-content-between">
          <span><i class="bi bi-door-open"></i> Bước 2: Chọn phòng trống (<?= count($available) ?> phòng · <?= $soDem ?> đêm)</span>
        </div>
        <div class="card-body">
          <?php if ($available): ?>
            <div class="row g-2">
              <?php foreach ($available as $r): ?>
              <div class="col-sm-6 col-md-4 room-pick">
                <input type="checkbox" class="btn-check" name="phong[]" value="<?= (int)$r['PhongID'] ?>" id="p_<?= (int)$r['PhongID'] ?>">
                <label class="btn btn-outline-secondary text-start p-2" for="p_<?= (int)$r['PhongID'] ?>">
                  <div class="d-flex justify-content-between fw-bold">
                    <span>P.<?= e($r['SoPhong']) ?></span><span>Tầng <?= e($r['Tang']) ?></span>
                  </div>
                  <div class="small"><?= e($r['TenLoai']) ?> · <?= e($r['SucChua']) ?> khách</div>
                  <div class="small fw-semibold text-warning-emphasis"><?= vnd($r['TongGiaDuKien']) ?> / <?= $soDem ?> đêm</div>
                </label>
              </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="text-muted text-center py-4">Không còn phòng trống phù hợp trong khoảng ngày này.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-header"><i class="bi bi-person-check"></i> Bước 3: Thông tin khách & xác nhận</div>
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label d-flex justify-content-between">
              <span>Khách hàng *</span>
              <a href="customer_form.php?next=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="small">+ Khách mới</a>
            </label>
            <select name="MaKH" class="form-select" required>
              <option value="">-- Chọn khách hàng --</option>
              <?php foreach ($customers as $c): ?>
                <option value="<?= (int)$c['MaKH'] ?>" <?= $makh === (int)$c['MaKH'] ? 'selected' : '' ?>>
                  <?= e($c['HoTen']) ?> · <?= e($c['SDT']) ?> (<?= e(mask_cccd($c['CCCD'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Số người</label>
              <input type="number" name="SoNguoi" value="2" min="1" class="form-control" required>
            </div>
            <div class="col-6">
              <label class="form-label">Nguồn đặt</label>
              <select name="Nguon" class="form-select">
                <?php foreach (NGUON_DAT as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Tiền cọc (đ)</label>
              <input type="number" name="TienCoc" value="0" min="0" step="50000" class="form-control">
            </div>
            <div class="col-6">
              <label class="form-label">PT đặt cọc</label>
              <select name="PhuongThucCoc" class="form-select">
                <?php foreach (PTTT as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Mã khuyến mãi (nếu có)</label>
            <select name="MaKM" class="form-select">
              <option value="">-- Không áp dụng --</option>
              <?php foreach ($promos as $pr): ?>
                <option value="<?= e($pr['MaKM']) ?>"><?= e($pr['MaKM']) ?> · <?= e($pr['TenKM']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Ghi chú</label>
            <input name="GhiChu" class="form-control" placeholder="Yêu cầu đặc biệt...">
          </div>
          <button class="btn btn-primary w-100" <?= $available ? '' : 'disabled' ?>>
            <i class="bi bi-check-lg"></i> Xác nhận đặt phòng
          </button>
        </div>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>

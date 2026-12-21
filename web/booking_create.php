<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanLy', 'LeTan']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phongs = isset($_POST['phong']) && is_array($_POST['phong']) ? $_POST['phong'] : [];
    try {
        [, $madp] = db_call_proc(
            'CALL sp_tao_dat_phong(?, ?, ?, ?, ?, ?, ?, ?, @madp)',
            [
                post_str('MaKH'),
                $_SESSION['user_id'],
                post_str('NgayNhan'),
                post_str('NgayTra'),
                post_str('SoNguoi', '1'),
                post_str('TienCoc', '0'),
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
            'nhan' => post_str('NgayNhan', ''),
            'tra'  => post_str('NgayTra', ''),
            'makh' => post_str('MaKH', ''),
            'loai' => get_str('loai'),
        ]);
        redirect('booking_create.php?' . $q);
    }
}

$nhan = get_str('nhan') ?: date('Y-m-d');
$tra  = get_str('tra')  ?: date('Y-m-d', strtotime('+1 day'));
$loai = get_str('loai');
$makh = get_int('makh', 0);

$available = null;
if (isset($_GET['nhan'])) {
    try {
        [$available] = db_call_proc('CALL sp_tim_phong_trong(?, ?, ?)', [$nhan, $tra, $loai !== '' ? $loai : null]);
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
}

$customers = db_query('SELECT MaKH, HoTen, SDT, CCCD FROM KHACH_HANG ORDER BY HoTen');
$types = db_query('SELECT * FROM LOAI_PHONG ORDER BY GiaNgay');
$soDem = max(0, (int)((strtotime($tra) - strtotime($nhan)) / 86400));

$pageTitle = 'Đặt phòng mới';
$pageHeading = 'Tạo phiếu đặt phòng (sp_tim_phong_trong & sp_tao_dat_phong)';
$activeNav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
  <div class="card-header"><i class="bi bi-search"></i> Bước 1: Tìm phòng trống</div>
  <div class="card-body">
    <form class="row g-3 align-items-end">
      <div class="col-md-3">
        <label class="form-label">Ngày nhận phòng</label>
        <input type="date" name="nhan" value="<?= e($nhan) ?>" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Ngày trả phòng</label>
        <input type="date" name="tra" value="<?= e($tra) ?>" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Loại phòng</label>
        <select name="loai" class="form-select">
          <option value="">Tất cả loại</option>
          <?php foreach ($types as $t): ?>
            <option value="<?= e($t['MaLoai']) ?>" <?= $loai === $t['MaLoai'] ? 'selected' : '' ?>><?= e($t['TenLoai']) ?> (<?= vnd($t['GiaNgay']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($makh): ?><input type="hidden" name="makh" value="<?= $makh ?>"><?php endif; ?>
      <div class="col-md-3">
        <button class="btn btn-dark w-100"><i class="bi bi-search"></i> Tìm phòng trống</button>
      </div>
    </form>
  </div>
</div>

<?php if ($available !== null): ?>
<form method="post">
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
                <input type="checkbox" class="btn-check" name="phong[]" value="<?= e($r['MaPhong']) ?>" id="p_<?= e($r['MaPhong']) ?>">
                <label class="btn btn-outline-secondary text-start p-2" for="p_<?= e($r['MaPhong']) ?>">
                  <div class="d-flex justify-content-between fw-bold">
                    <span>Phòng <?= e($r['MaPhong']) ?></span><span>Tầng <?= e($r['Tang']) ?></span>
                  </div>
                  <div class="small"><?= e($r['TenLoai']) ?> · <?= e($r['SucChua']) ?> khách</div>
                  <div class="small fw-semibold text-warning-emphasis"><?= vnd($r['GiaNgay']) ?>/đêm</div>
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
                  <?= e($c['HoTen']) ?> · <?= e($c['SDT']) ?> (<?= e($c['CCCD']) ?>)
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
              <label class="form-label">Tiền cọc (đ)</label>
              <input type="number" name="TienCoc" value="0" min="0" step="50000" class="form-control">
            </div>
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

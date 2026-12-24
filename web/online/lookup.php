<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$ma = get_str('ma', post_str('ma', '') ?? '');
$code = strtoupper(get_str('code', post_str('code', '') ?? ''));
$dp = null;
$msg = '';
$err = '';

if ($ma !== '' && $code !== '') {
    $dp = db_query(
        'SELECT * FROM v_dat_phong_tong_hop WHERE MaPhieu = ? AND MaXacMinh = ?',
        [$ma, $code],
        true
    );
    if (!$dp) {
        $err = 'Không tìm thấy phiếu đặt hoặc mã xác minh không đúng.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'cancel' && $dp) {
    verify_csrf();
    try {
        db_call_proc('CALL sp_huy_dat_phong(?, ?, NULL)', [(int)$dp['MaDP'], 'Khách tự hủy online']);
        $msg = 'Đã hủy đặt phòng thành công.';
        $dp = db_query('SELECT * FROM v_dat_phong_tong_hop WHERE MaPhieu = ? AND MaXacMinh = ?', [$ma, $code], true);
    } catch (DBException $e) {
        $err = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tra cứu đặt phòng · HotelDB</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:600px">
  <div class="card shadow-sm mb-3"><div class="card-body">
    <h5 class="fw-bold mb-3">Tra cứu / Hủy đặt phòng trực tuyến</h5>
    <form class="row g-2">
      <div class="col-md-5"><input name="ma" value="<?= e($ma) ?>" class="form-control" placeholder="Mã phiếu (VD: HN01-...)" required></div>
      <div class="col-md-4"><input name="code" value="<?= e($code) ?>" class="form-control" placeholder="Mã xác minh" required></div>
      <div class="col-md-3"><button class="btn btn-dark w-100">Tra cứu</button></div>
    </form>
  </div></div>

  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

  <?php if ($dp): ?>
    <div class="card shadow-sm"><div class="card-body">
      <div class="d-flex justify-content-between mb-2"><b><?= e($dp['MaPhieu']) ?></b><?= badge_dp($dp['TrangThai']) ?></div>
      <div class="small mb-1"><b>Khách sạn:</b> <?= e($dp['TenKS']) ?></div>
      <div class="small mb-1"><b>Phòng:</b> <?= e($dp['DanhSachPhong']) ?></div>
      <div class="small mb-1"><b>Nhận → Trả:</b> <?= fmt_date($dp['NgayNhan']) ?> → <?= fmt_date($dp['NgayTra']) ?></div>
      <div class="small mb-1"><b>Tổng dự kiến:</b> <?= vnd($dp['TienPhongDuKien']) ?></div>
      <?php if ($dp['TrangThai'] === 'ChoCoc' && $dp['GiuPhongDen']): ?>
        <div class="alert alert-info py-2 small mt-2">Đang giữ phòng chờ cọc đến: <b><?= fmt_dt($dp['GiuPhongDen']) ?></b></div>
      <?php endif; ?>
      <?php if (in_array($dp['TrangThai'], ['ChoCoc', 'DaDat'], true)): ?>
        <form method="post" class="mt-3" onsubmit="return confirm('Xác nhận hủy đặt phòng này?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="cancel">
          <input type="hidden" name="ma" value="<?= e($ma) ?>"><input type="hidden" name="code" value="<?= e($code) ?>">
          <button class="btn btn-outline-danger btn-sm">Hủy đặt phòng</button>
        </form>
      <?php endif; ?>
    </div></div>
  <?php endif; ?>
  <div class="text-center mt-3"><a href="index.php" class="small">← Quay lại tìm phòng</a></div>
</div>
</body>
</html>


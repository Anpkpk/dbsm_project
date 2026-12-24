<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$maKS = get_int('ma_ks', post_int('MaKS', 0));
$phongId = get_int('phong', post_int('PhongID', 0));
$nhan = get_str('nhan', post_str('NgayNhan', '') ?? '');
$tra  = get_str('tra', post_str('NgayTra', '') ?? '');
$nguoi = max(1, get_int('nguoi', post_int('SoNguoi', 2)));

$done = null;
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $cccd = post_str('CCCD', '');
        $kh = db_query('SELECT MaKH FROM KHACH_HANG WHERE CCCD = ?', [$cccd], true);
        if ($kh) {
            $maKH = (int)$kh['MaKH'];
        } else {
            $maKH = (int)db_exec(
                'INSERT INTO KHACH_HANG (HoTen, CCCD, SDT, Email) VALUES (?,?,?,?)',
                [post_str('HoTen'), $cccd, post_str('SDT'), post_str('Email')]
            );
        }
        $pdo = get_db();
        $stmt = $pdo->prepare('CALL sp_giu_phong_truc_tuyen(?, ?, ?, ?, ?, ?, ?, @phieu, @code)');
        $stmt->execute([$maKS, $maKH, $nhan, $tra, $nguoi, post_str('GhiChu'), (string)$phongId]);
        while ($stmt->nextRowset()) {}
        $stmt->closeCursor();
        $res = $pdo->query('SELECT @phieu AS MaPhieu, @code AS MaXacMinh')->fetch();
        $done = $res;
    } catch (PDOException $e) {
        $err = db_friendly_error($e);
    } catch (DBException $e) {
        $err = $e->getMessage();
    }
}

$room = db_query(
    'SELECT p.PhongID, p.SoPhong, ks.TenKS, ks.DiaChi, lp.TenLoai FROM PHONG p
     JOIN KHACH_SAN ks ON ks.MaKS=p.MaKS JOIN LOAI_PHONG lp ON lp.MaLoai=p.MaLoai WHERE p.PhongID=?',
    [$phongId],
    true
);
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Giữ phòng trực tuyến · HotelDB</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:600px">
  <?php if ($done): ?>
    <div class="card shadow-sm"><div class="card-body p-4 text-center">
      <h4 class="text-success fw-bold">Giữ phòng thành công (15 phút)!</h4>
      <p class="text-muted">Vui lòng lưu lại mã phiếu và mã xác minh để tra cứu hoặc hủy đặt phòng. Phòng sẽ tự động nhả nếu không nhận được đặt cọc trong 15 phút.</p>
      <div class="bg-light border rounded p-3 mb-3">
        <div>Mã phiếu: <b class="fs-5 text-primary"><?= e($done['MaPhieu']) ?></b></div>
        <div>Mã xác minh: <b class="fs-5 text-danger"><?= e($done['MaXacMinh']) ?></b></div>
      </div>
      <a href="lookup.php?ma=<?= urlencode($done['MaPhieu']) ?>&code=<?= urlencode($done['MaXacMinh']) ?>" class="btn btn-dark">Xem phiếu của tôi</a>
      <a href="index.php" class="btn btn-outline-secondary">Về trang tìm kiếm</a>
    </div></div>
  <?php else: ?>
    <div class="card shadow-sm"><div class="card-body p-4">
      <h5 class="fw-bold mb-1">Xác nhận giữ phòng 15 phút</h5>
      <?php if ($room): ?><div class="small text-muted mb-3"><?= e($room['TenKS']) ?> · P.<?= e($room['SoPhong']) ?> (<?= e($room['TenLoai']) ?>) · <?= fmt_date($nhan) ?> → <?= fmt_date($tra) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
      <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="MaKS" value="<?= $maKS ?>"><input type="hidden" name="PhongID" value="<?= $phongId ?>">
        <input type="hidden" name="NgayNhan" value="<?= e($nhan) ?>"><input type="hidden" name="NgayTra" value="<?= e($tra) ?>">
        <input type="hidden" name="SoNguoi" value="<?= $nguoi ?>">
        <div class="col-12"><label class="form-label">Họ tên *</label><input name="HoTen" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">CCCD / Hộ chiếu *</label><input name="CCCD" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Số điện thoại *</label><input name="SDT" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Email</label><input name="Email" type="email" class="form-control"></div>
        <div class="col-12"><label class="form-label">Ghi chú</label><input name="GhiChu" class="form-control"></div>
        <div class="col-12"><button class="btn btn-warning w-100 fw-semibold">Giữ phòng ngay (15 phút chờ cọc)</button></div>
      </form>
    </div></div>
  <?php endif; ?>
</div>
</body>
</html>


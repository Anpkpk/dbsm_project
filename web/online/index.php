<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$cities = array_column(db_query("SELECT DISTINCT ThanhPho FROM KHACH_SAN WHERE TrangThai='HoatDong' ORDER BY ThanhPho"), 'ThanhPho');
$city   = get_str('city');
$nhan   = get_str('nhan') ?: date('Y-m-d', strtotime('+1 day'));
$tra    = get_str('tra')  ?: date('Y-m-d', strtotime('+2 days'));
$nguoi  = max(1, get_int('nguoi', 2));

$results = [];
$err = '';
if (isset($_GET['search'])) {
    try {
        if ($tra <= $nhan) {
            throw new DBException('Ngày trả phòng phải sau ngày nhận phòng.');
        }
        $hotels = db_query(
            "SELECT * FROM KHACH_SAN WHERE TrangThai='HoatDong' " . ($city !== '' ? 'AND ThanhPho=?' : '') . ' ORDER BY MaKS',
            $city !== '' ? [$city] : []
        );
        foreach ($hotels as $h) {
            [$avail] = db_call_proc('CALL sp_tim_phong_trong(?, ?, ?, NULL)', [(int)$h['MaKS'], $nhan, $tra]);
            $filtered = array_values(array_filter($avail, fn($r) => (int)$r['SucChua'] >= $nguoi));
            if ($filtered) {
                $results[] = ['hotel' => $h, 'rooms' => $filtered];
            }
        }
    } catch (DBException $e) {
        $err = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đặt phòng trực tuyến · HotelDB</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-3">
  <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-building text-warning"></i> HotelDB Chain</a>
  <div class="d-flex gap-2">
    <a href="lookup.php" class="btn btn-sm btn-outline-light">Tra cứu / Hủy đặt phòng</a>
    <a href="../login.php" class="btn btn-sm btn-warning">Cổng nhân viên</a>
  </div>
</nav>
<div class="container py-4">
  <div class="card shadow-sm mb-4"><div class="card-body">
    <h4 class="fw-bold mb-3">Tìm & đặt phòng trực tuyến</h4>
    <?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
    <form class="row g-2 align-items-end">
      <input type="hidden" name="search" value="1">
      <div class="col-md-3"><label class="form-label small">Thành phố</label><select name="city" class="form-select">
        <option value="">Tất cả thành phố</option>
        <?php foreach ($cities as $c): ?><option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select></div>
      <div class="col-md-3"><label class="form-label small">Ngày nhận</label><input type="date" name="nhan" value="<?= e($nhan) ?>" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label small">Ngày trả</label><input type="date" name="tra" value="<?= e($tra) ?>" class="form-control" required></div>
      <div class="col-md-1"><label class="form-label small">Khách</label><input type="number" name="nguoi" min="1" max="10" value="<?= $nguoi ?>" class="form-control"></div>
      <div class="col-md-2"><button class="btn btn-dark w-100">Tìm phòng</button></div>
    </form>
  </div></div>

  <?php if (isset($_GET['search'])): ?>
    <?php if (!$results): ?>
      <div class="alert alert-info">Không tìm thấy phòng trống phù hợp.</div>
    <?php else: foreach ($results as $item): $h = $item['hotel']; ?>
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
          <h5 class="mb-0"><?= e($h['TenKS']) ?> <span class="text-warning"><?= str_repeat('★', (int)$h['HangSao']) ?></span></h5>
          <small class="text-muted"><?= e($h['DiaChi']) ?>, <?= e($h['ThanhPho']) ?></small>
        </div>
        <div class="card-body"><div class="row g-3">
          <?php foreach ($item['rooms'] as $r): ?>
            <div class="col-md-6 col-lg-4">
              <div class="border rounded p-3 h-100 bg-white d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between"><b>Phòng <?= e($r['SoPhong']) ?></b><span class="badge text-bg-light border"><?= e($r['TenLoai']) ?></span></div>
                  <div class="small text-muted">Sức chứa: <?= e($r['SucChua']) ?> khách · <?= e($r['DienTich']) ?> m²</div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                  <div><div class="fw-bold text-primary"><?= vnd($r['TongGiaDuKien']) ?></div><small class="text-muted"><?= e($r['SoDem']) ?> đêm</small></div>
                  <a href="book.php?ma_ks=<?= (int)$h['MaKS'] ?>&phong=<?= (int)$r['PhongID'] ?>&nhan=<?= urlencode($nhan) ?>&tra=<?= urlencode($tra) ?>&nguoi=<?= $nguoi ?>" class="btn btn-sm btn-warning">Giữ phòng</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div></div>
      </div>
    <?php endforeach; endif; ?>
  <?php endif; ?>
</div>
</body>
</html>


<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS']);

$ksId = active_hotel_id();
$where = $ksId > 0 ? 'WHERE ls.MaKS = ?' : '';
$args  = $ksId > 0 ? [$ksId] : [];
$rows = db_query(
    "SELECT ls.*, lp.TenLoai, ks.MaCode FROM LICH_SU_GIA ls
     JOIN LOAI_PHONG lp USING (MaLoai)
     LEFT JOIN KHACH_SAN ks ON ks.MaKS = ls.MaKS
     {$where} ORDER BY ls.ThoiGian DESC LIMIT 200",
    $args
);

$pageTitle = 'Lịch sử điều chỉnh giá';
$pageHeading = 'Lịch sử điều chỉnh giá (Trigger)';
$activeNav = 'rooms';
require __DIR__ . '/includes/header.php';
?>
<div class="mb-3"><a href="rooms.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Quay lại Phòng</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>KS</th><th>Thời gian</th><th>Loại phòng</th><th class="text-end">Giá cũ</th><th class="text-end">Giá mới</th><th>Người sửa</th></tr></thead>
  <tbody>
  <?php if ($rows): foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['MaLS']) ?></td>
      <td><span class="badge text-bg-light border"><?= e($r['MaCode'] ?: 'Chuỗi') ?></span></td>
      <td class="small"><?= fmt_dt($r['ThoiGian']) ?></td>
      <td><b><?= e($r['MaLoai']) ?></b> · <?= e($r['TenLoai']) ?></td>
      <td class="text-end text-muted"><?= vnd($r['GiaCu']) ?></td>
      <td class="text-end fw-semibold"><?= vnd($r['GiaMoi']) ?></td>
      <td><code><?= e($r['NguoiSua']) ?></code></td>
    </tr>
  <?php endforeach; else: ?>
    <tr><td colspan="7" class="text-center text-muted py-4">Chưa có biến động giá</td></tr>
  <?php endif; ?>
  </tbody>
</table></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>

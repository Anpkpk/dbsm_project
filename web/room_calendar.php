<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS', 'LeTan']);

$ksId = active_hotel_id();
$hotels = user_hotels();
if ($ksId <= 0 && $hotels) {
    $ksId = (int)$hotels[0]['MaKS'];
}
$start = get_str('tu') ?: date('Y-m-d', strtotime('-2 days'));
$days = min(31, max(7, get_int('days', 14)));
$dates = [];
for ($i = 0; $i < $days; $i++) {
    $dates[] = date('Y-m-d', strtotime($start . " +{$i} days"));
}
$end = $dates[count($dates) - 1];

$rooms = db_query(
    'SELECT p.PhongID, p.SoPhong, p.Tang, lp.TenLoai FROM PHONG p JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai WHERE p.MaKS = ? ORDER BY p.Tang, p.SoPhong',
    [$ksId]
);
$bookedRaw = db_query(
    'SELECT pd.PhongID, pd.Ngay, pd.MaDP, dp.MaPhieu, dp.TrangThai, kh.HoTen
     FROM PHONG_DEM pd
     JOIN PHONG p ON p.PhongID = pd.PhongID
     JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP
     JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH
     WHERE p.MaKS = ? AND pd.Ngay BETWEEN ? AND ?',
    [$ksId, $start, $end]
);
$btRaw = db_query(
    "SELECT PhongID, TuNgay, DenNgay, LyDo FROM LICH_BAO_TRI
     WHERE MaKS = ? AND TrangThai IN ('DaLenLich','DangThucHien') AND TuNgay <= ? AND DenNgay >= ?",
    [$ksId, $end, $start]
);

$grid = [];
foreach ($bookedRaw as $b) {
    $grid[(int)$b['PhongID']][$b['Ngay']] = $b;
}
$btGrid = [];
foreach ($btRaw as $bt) {
    foreach ($dates as $d) {
        if ($d >= $bt['TuNgay'] && $d <= $bt['DenNgay']) {
            $btGrid[(int)$bt['PhongID']][$d] = $bt['LyDo'];
        }
    }
}

$pageTitle = 'Lịch phòng';
$pageHeading = 'Lịch phòng (Phòng × Ngày)';
$activeNav = 'room_calendar';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-grid-3x2-gap"></i> Lịch phòng từ <?= fmt_date($start) ?> đến <?= fmt_date($end) ?></span>
    <form class="d-flex gap-2 align-items-center flex-wrap">
      <input type="date" name="tu" value="<?= e($start) ?>" class="form-control form-control-sm" style="width:145px">
      <select name="days" class="form-select form-select-sm" style="width:110px">
        <option value="14" <?= $days === 14 ? 'selected' : '' ?>>14 ngày</option>
        <option value="21" <?= $days === 21 ? 'selected' : '' ?>>21 ngày</option>
        <option value="31" <?= $days === 31 ? 'selected' : '' ?>>31 ngày</option>
      </select>
      <button class="btn btn-sm btn-dark">Xem</button>
    </form>
  </div>
  <div class="card-body py-2 small border-bottom d-flex gap-3 flex-wrap">
    <span><span class="badge cal-cell-booked">&nbsp;&nbsp;</span> Đã đặt</span>
    <span><span class="badge cal-cell-stay">&nbsp;&nbsp;</span> Đang ở</span>
    <span><span class="badge cal-cell-hold">&nbsp;&nbsp;</span> Chờ cọc (Online)</span>
    <span><span class="badge cal-cell-bt">&nbsp;&nbsp;</span> Bảo trì</span>
  </div>
  <div class="table-responsive">
    <table class="table table-bordered table-sm cal-grid mb-0">
      <thead class="table-light">
        <tr>
          <th class="text-start" style="min-width:115px">Phòng</th>
          <?php foreach ($dates as $d): $isToday = ($d === date('Y-m-d')); ?>
            <th class="<?= $isToday ? 'table-warning' : '' ?>"><?= date('d/m', strtotime($d)) ?><br><span class="text-muted fw-normal"><?= ['CN','T2','T3','T4','T5','T6','T7'][(int)date('w', strtotime($d))] ?></span></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rooms as $r): $pid = (int)$r['PhongID']; ?>
        <tr>
          <td class="text-start text-nowrap"><b><?= e($r['SoPhong']) ?></b> <small class="text-muted"><?= e($r['TenLoai']) ?></small></td>
          <?php foreach ($dates as $d):
            if (isset($grid[$pid][$d])):
              $cell = $grid[$pid][$d];
              $cls = match ($cell['TrangThai']) {
                'DaNhan' => 'cal-cell-stay',
                'ChoCoc' => 'cal-cell-hold',
                default  => 'cal-cell-booked',
              };
          ?>
            <td><a href="booking_detail.php?id=<?= (int)$cell['MaDP'] ?>" class="d-block text-decoration-none <?= $cls ?>" title="<?= e($cell['MaPhieu'] . ' - ' . $cell['HoTen']) ?>">&nbsp;</a></td>
          <?php elseif (isset($btGrid[$pid][$d])): ?>
            <td><div class="cal-cell-bt" title="Bảo trì: <?= e($btGrid[$pid][$d]) ?>">BT</div></td>
          <?php else: ?>
            <td></td>
          <?php endif; endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>


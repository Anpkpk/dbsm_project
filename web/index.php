<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$countsRaw = db_query('SELECT TrangThai, COUNT(*) AS c FROM PHONG GROUP BY TrangThai');
$counts = [];
foreach ($countsRaw as $r) {
    $counts[$r['TrangThai']] = (int)$r['c'];
}
$tongPhong = array_sum($counts);
$khachDangO = (int)(db_query("SELECT IFNULL(SUM(SoNguoi), 0) AS s FROM DAT_PHONG WHERE TrangThai = 'DaNhan'", [], true)['s'] ?? 0);
$doanhThuThang = (float)(db_query(
    "SELECT IFNULL(SUM(TongTien), 0) AS s FROM HOA_DON WHERE NgayLap >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
    [],
    true
)['s'] ?? 0);

$arrivals = db_query("SELECT * FROM v_dat_phong_tong_hop WHERE TrangThai = 'DaDat' AND NgayNhan <= CURDATE() ORDER BY NgayNhan, MaDP");
$departures = db_query("SELECT * FROM v_dat_phong_tong_hop WHERE TrangThai = 'DaNhan' AND NgayTra <= CURDATE() ORDER BY NgayTra, MaDP");
$rooms = db_query('SELECT * FROM v_phong_chi_tiet ORDER BY Tang, MaPhong');
$floors = [];
foreach ($rooms as $r) {
    $floors[$r['Tang']][] = $r;
}

$chartRows = db_query('SELECT Thang, DoanhThu FROM v_doanh_thu_thang WHERE Nam = YEAR(CURDATE()) ORDER BY Thang');
$monthRev = array_fill(0, 12, 0.0);
foreach ($chartRows as $c) {
    $monthRev[(int)$c['Thang'] - 1] = (float)$c['DoanhThu'];
}

$todayStr = date('Y-m-d');
$pageTitle = 'Tổng quan';
$pageHeading = 'Tổng quan · ' . date('d/m/Y');
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <?php
  $cards = [
      ['Phòng trống', ($counts['Trong'] ?? 0) . ' / ' . $tongPhong, 'door-open', 'success'],
      ['Đang có khách', (string)($counts['DangO'] ?? 0), 'person-fill', 'danger'],
      ['Khách đang lưu trú', (string)$khachDangO, 'people-fill', 'primary'],
      ['Doanh thu tháng này', vnd($doanhThuThang), 'cash-stack', 'warning'],
  ];
  foreach ($cards as [$label, $value, $icon, $color]): ?>
  <div class="col-md-6 col-xl-3">
    <div class="card stat-card"><div class="card-body d-flex align-items-center gap-3">
      <div class="icon bg-<?= $color ?>-subtle text-<?= $color ?>"><i class="bi bi-<?= $icon ?>"></i></div>
      <div><div class="text-muted small"><?= e($label) ?></div><div class="value"><?= e($value) ?></div></div>
    </div></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-box-arrow-in-right text-primary"></i> Chờ nhận phòng (hôm nay / trễ)</span>
        <span class="badge text-bg-primary"><?= count($arrivals) ?></span>
      </div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>#</th><th>Khách</th><th>Phòng</th><th>Ngày nhận</th><th></th></tr></thead>
        <tbody>
        <?php if ($arrivals): foreach ($arrivals as $b): ?>
          <tr>
            <td><?= e($b['MaDP']) ?></td>
            <td><?= e($b['TenKhach']) ?><br><small class="text-muted"><?= e($b['SDT']) ?></small></td>
            <td><?= e($b['DanhSachPhong']) ?></td>
            <td><?= fmt_date($b['NgayNhan']) ?>
              <?php if ($b['NgayNhan'] < $todayStr): ?> <span class="badge text-bg-warning">trễ</span><?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <?php if (can_operate()): ?>
              <form method="post" action="booking_detail.php?id=<?= (int)$b['MaDP'] ?>" class="d-inline">
                <input type="hidden" name="action" value="checkin">
                <button class="btn btn-sm btn-primary">Check-in</button>
              </form>
              <?php endif; ?>
              <a class="btn btn-sm btn-outline-secondary" href="booking_detail.php?id=<?= (int)$b['MaDP'] ?>"><i class="bi bi-eye"></i></a>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="5" class="text-muted text-center py-3">Không có</td></tr>
        <?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-box-arrow-right text-danger"></i> Cần trả phòng hôm nay</span>
        <span class="badge text-bg-danger"><?= count($departures) ?></span>
      </div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>#</th><th>Khách</th><th>Phòng</th><th>Ngày trả</th><th></th></tr></thead>
        <tbody>
        <?php if ($departures): foreach ($departures as $b): ?>
          <tr>
            <td><?= e($b['MaDP']) ?></td>
            <td><?= e($b['TenKhach']) ?></td>
            <td><?= e($b['DanhSachPhong']) ?></td>
            <td><?= fmt_date($b['NgayTra']) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-danger" href="booking_detail.php?id=<?= (int)$b['MaDP'] ?>#checkout">Check-out</a></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="5" class="text-muted text-center py-3">Không có</td></tr>
        <?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-xl-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-grid-3x3-gap"></i> Sơ đồ phòng</span>
        <span class="small">
          <?php foreach (TT_PHONG as $k => $v): ?>
            <span class="badge text-bg-<?= $v[1] ?> me-1"><?= e($v[0]) ?>: <?= $counts[$k] ?? 0 ?></span>
          <?php endforeach; ?>
        </span>
      </div>
      <div class="card-body">
        <?php foreach ($floors as $tang => $rs): ?>
          <div class="d-flex align-items-start mb-1">
            <div class="text-muted small fw-semibold pt-2" style="width:58px">Tầng <?= e($tang) ?></div>
            <div>
              <?php foreach ($rs as $r):
                $href = $r['MaDPHienTai']
                    ? ('booking_detail.php?id=' . (int)$r['MaDPHienTai'])
                    : ('rooms.php?tang=' . urlencode((string)$r['Tang']));
              ?>
                <a href="<?= e($href) ?>" class="room-tile <?= e($r['TrangThai']) ?>"
                   title="<?= e($r['TenLoai'] . ' - ' . vnd($r['GiaNgay'])) ?>">
                  <div class="no"><?= e($r['MaPhong']) ?></div>
                  <div><?= e($r['TenLoai']) ?></div>
                  <div class="text-truncate"><?= e($r['KhachHienTai'] ?: (TT_PHONG[$r['TrangThai']][0] ?? '')) ?></div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="card">
      <div class="card-header"><i class="bi bi-graph-up"></i> Doanh thu <?= date('Y') ?> (triệu đồng)</div>
      <div class="card-body"><canvas id="revChart" height="230"></canvas></div>
    </div>
  </div>
</div>
<?php
$monthRevJson = json_encode($monthRev);
$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('revChart'), {
  type: 'bar',
  data: {
    labels: ['T1','T2','T3','T4','T5','T6','T7','T8','T9','T10','T11','T12'],
    datasets: [{
      label: 'Doanh thu',
      data: {$monthRevJson}.map(v => +(v / 1e6).toFixed(1)),
      backgroundColor: '#f59e0b',
      borderRadius: 4
    }]
  },
  options: { plugins: { legend: { display: false } } }
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanLy', 'KeToan']);

$nam = get_int('nam', (int)date('Y'));
$tu  = get_str('tu') ?: date('Y-m-01');
$den = get_str('den') ?: date('Y-m-d', strtotime('+1 day'));

[$monthly] = db_call_proc('CALL sp_doanh_thu_theo_thang(?)', [$nam]);
$occupancy = [];
try {
    [$occupancy] = db_call_proc('CALL sp_cong_suat_phong(?, ?)', [$tu, $den]);
} catch (DBException $e) {
    flash($e->getMessage(), 'danger');
}
$byType = db_query('SELECT * FROM v_doanh_thu_loai_phong ORDER BY DoanhThuPhong DESC');
$topCustomers = db_query('SELECT * FROM v_khach_hang_thong_ke ORDER BY TongChiTieu DESC LIMIT 10');
$svc = db_query('SELECT * FROM v_dich_vu_thong_ke ORDER BY DoanhThu DESC');
$yearRows = db_query('SELECT DISTINCT Nam FROM v_doanh_thu_thang ORDER BY Nam DESC');
$years = $yearRows ? array_map(fn($r) => (int)$r['Nam'], $yearRows) : [$nam];

$pageTitle = 'Báo cáo thống kê';
$pageHeading = 'Báo cáo & Thống kê';
$activeNav = 'reports';
require __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-bar-chart"></i> Doanh thu theo tháng năm <?= $nam ?> (<code>sp_doanh_thu_theo_thang</code> · WITH RECURSIVE CTE)</span>
    <form class="d-flex gap-2">
      <input type="hidden" name="tu" value="<?= e($tu) ?>"><input type="hidden" name="den" value="<?= e($den) ?>">
      <select name="nam" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ($years as $y): ?><option value="<?= $y ?>" <?= $y === $nam ? 'selected' : '' ?>>Năm <?= $y ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="card-body">
    <canvas id="monthlyChart" height="90" class="mb-3"></canvas>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
      <thead><tr><th>Tháng</th><th class="text-center">Số HĐ</th><th class="text-end">Tiền phòng</th><th class="text-end">Dịch vụ</th><th class="text-end">Tổng doanh thu</th></tr></thead>
      <tbody>
      <?php $sumHD = 0; $sumP = 0.0; $sumDV = 0.0; $sumT = 0.0;
      foreach ($monthly as $m):
        $sumHD += (int)$m['SoHoaDon']; $sumP += (float)$m['TienPhong'];
        $sumDV += (float)$m['TienDichVu']; $sumT += (float)$m['DoanhThu'];
      ?>
        <tr>
          <td>Tháng <?= e($m['Thang']) ?></td>
          <td class="text-center"><?= e($m['SoHoaDon']) ?></td>
          <td class="text-end"><?= vnd($m['TienPhong']) ?></td>
          <td class="text-end"><?= vnd($m['TienDichVu']) ?></td>
          <td class="text-end fw-semibold"><?= vnd($m['DoanhThu']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot class="table-light">
        <tr><th>Tổng cả năm</th><th class="text-center"><?= $sumHD ?></th><th class="text-end"><?= vnd($sumP) ?></th><th class="text-end"><?= vnd($sumDV) ?></th><th class="text-end text-primary"><?= vnd($sumT) ?></th></tr>
      </tfoot>
    </table></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-speedometer"></i> Công suất phòng (<code>sp_cong_suat_phong</code>)</span>
        <form class="d-flex gap-1">
          <input type="hidden" name="nam" value="<?= $nam ?>">
          <input type="date" name="tu" value="<?= e($tu) ?>" class="form-control form-control-sm">
          <input type="date" name="den" value="<?= e($den) ?>" class="form-control form-control-sm">
          <button class="btn btn-sm btn-outline-dark">Xem</button>
        </form>
      </div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Loại phòng</th><th class="text-center">Số phòng</th><th class="text-center">Đêm đã bán / Khả dụng</th><th class="text-end">Công suất</th></tr></thead>
        <tbody>
        <?php foreach ($occupancy as $o): ?>
          <tr>
            <td><?= e($o['TenLoai']) ?></td>
            <td class="text-center"><?= e($o['SoPhong']) ?></td>
            <td class="text-center"><?= e($o['DemDaBan']) ?> / <?= e($o['DemKhaDung']) ?></td>
            <td class="text-end fw-semibold"><?= e($o['CongSuat'] ?? 0) ?>%</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-tags"></i> Doanh thu theo loại phòng (<code>v_doanh_thu_loai_phong</code>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Loại phòng</th><th class="text-center">Số lượt thuê</th><th class="text-end">Doanh thu phòng</th></tr></thead>
        <tbody>
        <?php foreach ($byType as $bt): ?>
          <tr>
            <td><?= e($bt['TenLoai']) ?></td>
            <td class="text-center"><?= e($bt['SoLuotThue']) ?></td>
            <td class="text-end fw-semibold"><?= vnd($bt['DoanhThuPhong']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><i class="bi bi-trophy"></i> Top 10 khách hàng chi tiêu cao nhất</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Khách hàng</th><th>SĐT</th><th class="text-center">Lần ở</th><th>Hạng</th><th class="text-end">Tổng chi tiêu</th></tr></thead>
        <tbody>
        <?php foreach ($topCustomers as $c): ?>
          <tr>
            <td><a href="customer_detail.php?id=<?= (int)$c['MaKH'] ?>"><?= e($c['HoTen']) ?></a></td>
            <td><?= e($c['SDT']) ?></td>
            <td class="text-center"><?= e($c['SoLanLuuTru']) ?></td>
            <td><?= badge_hang($c['HangKhach']) ?></td>
            <td class="text-end fw-semibold"><?= vnd($c['TongChiTieu']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><i class="bi bi-cup-hot"></i> Thống kê dịch vụ</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Dịch vụ</th><th class="text-center">Lượt</th><th class="text-end">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($svc as $s): ?>
          <tr>
            <td><?= e($s['TenDV']) ?></td>
            <td class="text-center"><?= e($s['SoLanSuDung']) ?></td>
            <td class="text-end fw-semibold"><?= vnd($s['DoanhThu']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
<?php
$chartLabels = json_encode(array_map(fn($m) => 'T' . $m['Thang'], $monthly));
$chartPhong  = json_encode(array_map(fn($m) => round((float)$m['TienPhong'] / 1e6, 2), $monthly));
$chartDV     = json_encode(array_map(fn($m) => round((float)$m['TienDichVu'] / 1e6, 2), $monthly));
$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: {$chartLabels},
    datasets: [
      { label: 'Tiền phòng (triệu)', data: {$chartPhong}, backgroundColor: '#1e293b' },
      { label: 'Dịch vụ (triệu)', data: {$chartDV}, backgroundColor: '#f59e0b' }
    ]
  },
  options: { scales: { x: { stacked: true }, y: { stacked: true } } }
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';

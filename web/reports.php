<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS', 'KeToan']);

$ksId = active_hotel_id();
$nam  = get_int('nam', (int)date('Y'));
$tu   = get_str('tu') ?: date('Y-m-01');
$den  = get_str('den') ?: date('Y-m-d', strtotime('+1 day'));

[$monthly] = db_call_proc('CALL sp_doanh_thu_theo_thang(?, ?)', [$ksId, $nam]);
$occupancy = [];
$chainKpi = [];
try {
    [$occupancy] = db_call_proc('CALL sp_cong_suat_phong(?, ?, ?)', [$ksId, $tu, $den]);
    if (is_chain_admin()) {
        [$chainKpi] = db_call_proc('CALL sp_bao_cao_kpi_chuoi(?, ?)', [$tu, $den]);
    }
} catch (DBException $e) {
    flash($e->getMessage(), 'danger');
}

$ksCond = $ksId > 0 ? 'AND MaKS = ?' : '';
$ksArg  = $ksId > 0 ? [$ksId] : [];
$payByMethod = db_query(
    "SELECT PhuongThuc, SUM(CASE WHEN Loai='HoanTien' THEN -SoTien ELSE SoTien END) AS ThucThu, COUNT(*) AS SoGD
     FROM THANH_TOAN WHERE DATE(ThoiGian) >= ? AND DATE(ThoiGian) < ? {$ksCond} GROUP BY PhuongThuc",
    [$tu, $den, ...$ksArg]
);
$bySource = db_query(
    "SELECT Nguon, COUNT(*) AS SoPhieu, SUM(CASE WHEN TrangThai='DaHuy' THEN 1 ELSE 0 END) AS Huy,
            SUM(CASE WHEN TrangThai='NoShow' THEN 1 ELSE 0 END) AS NoShow
     FROM DAT_PHONG WHERE NgayNhan >= ? AND NgayNhan < ? {$ksCond} GROUP BY Nguon",
    [$tu, $den, ...$ksArg]
);
$topCustomers = db_query('SELECT * FROM v_khach_hang_thong_ke ORDER BY TongChiTieu DESC LIMIT 10');
$years = array_column(db_query('SELECT DISTINCT Nam FROM v_doanh_thu_thang ORDER BY Nam DESC'), 'Nam') ?: [$nam];

$pageTitle = 'Báo cáo KPI';
$pageHeading = 'Báo cáo doanh thu, Công suất, ADR & RevPAR';
$activeNav = 'reports';
require __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
  <div class="card-body py-2">
    <form class="row g-2 align-items-end">
      <div class="col-md-2"><label class="form-label small mb-0">Năm</label><select name="nam" class="form-select form-select-sm">
        <?php foreach ($years as $y): ?><option value="<?= (int)$y ?>" <?= (int)$y === $nam ? 'selected' : '' ?>>Năm <?= (int)$y ?></option><?php endforeach; ?>
      </select></div>
      <div class="col-md-3"><label class="form-label small mb-0">Từ ngày (KPI)</label><input type="date" name="tu" value="<?= e($tu) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-3"><label class="form-label small mb-0">Đến ngày (KPI)</label><input type="date" name="den" value="<?= e($den) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-2"><button class="btn btn-sm btn-dark w-100">Xem báo cáo</button></div>
    </form>
  </div>
</div>

<?php if ($chainKpi): ?>
<div class="card mb-4">
  <div class="card-header"><i class="bi bi-buildings"></i> So sánh hiệu quả giữa các khách sạn (Toàn chuỗi)</div>
  <div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Khách sạn</th><th>Thành phố</th><th class="text-center">Phòng</th><th class="text-center">Đêm bán</th><th class="text-end">ADR</th><th class="text-end">RevPAR</th><th class="text-end">Doanh thu HĐ</th><th class="text-center">Tỷ lệ hủy/NS</th></tr></thead>
    <tbody>
    <?php foreach ($chainKpi as $k):
      $demKhaDung = max(1, (int)$k['SoPhong'] * (int)$k['SoNgay']);
      $adr = (int)$k['DemDaBan'] > 0 ? (float)$k['DoanhThuPhong'] / (int)$k['DemDaBan'] : 0;
      $revpar = (float)$k['DoanhThuPhong'] / $demKhaDung;
      $cancelRate = (int)$k['TongPhieu'] > 0 ? round(100 * ((int)$k['PhieuHuy'] + (int)$k['PhieuNoShow']) / (int)$k['TongPhieu'], 1) : 0;
    ?>
      <tr>
        <td><b><?= e($k['MaCode']) ?></b> · <?= e($k['TenKS']) ?></td>
        <td><?= e($k['ThanhPho']) ?></td>
        <td class="text-center"><?= e($k['SoPhong']) ?></td>
        <td class="text-center"><?= e($k['DemDaBan']) ?></td>
        <td class="text-end"><?= vnd($adr) ?></td>
        <td class="text-end"><?= vnd($revpar) ?></td>
        <td class="text-end fw-bold text-primary"><?= vnd($k['TongDoanhThu']) ?></td>
        <td class="text-center"><?= $cancelRate ?>%</td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-header"><i class="bi bi-bar-chart"></i> Doanh thu 12 tháng năm <?= $nam ?> (CTE đệ quy)</div>
  <div class="card-body">
    <canvas id="monthlyChart" height="85" class="mb-3"></canvas>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
      <thead><tr><th>Tháng</th><th class="text-center">Số HĐ</th><th class="text-end">Tiền phòng</th><th class="text-end">Dịch vụ</th><th class="text-end">Thuế & Phí</th><th class="text-end">Tổng doanh thu</th></tr></thead>
      <tbody>
      <?php $sHD = 0; $sP = 0.0; $sDV = 0.0; $sTP = 0.0; $sT = 0.0;
      foreach ($monthly as $m):
        $sHD += (int)$m['SoHoaDon']; $sP += (float)$m['TienPhong']; $sDV += (float)$m['TienDichVu'];
        $sTP += (float)$m['ThuePhi']; $sT += (float)$m['DoanhThu'];
      ?>
        <tr>
          <td>Tháng <?= e($m['Thang']) ?></td><td class="text-center"><?= e($m['SoHoaDon']) ?></td>
          <td class="text-end"><?= vnd($m['TienPhong']) ?></td><td class="text-end"><?= vnd($m['TienDichVu']) ?></td>
          <td class="text-end"><?= vnd($m['ThuePhi']) ?></td><td class="text-end fw-semibold"><?= vnd($m['DoanhThu']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot class="table-light"><tr><th>Tổng năm</th><th class="text-center"><?= $sHD ?></th><th class="text-end"><?= vnd($sP) ?></th><th class="text-end"><?= vnd($sDV) ?></th><th class="text-end"><?= vnd($sTP) ?></th><th class="text-end text-primary"><?= vnd($sT) ?></th></tr></tfoot>
    </table></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-speedometer"></i> Công suất, ADR & RevPAR theo loại phòng</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Loại</th><th class="text-center">Đêm bán / Khả dụng</th><th class="text-end">Công suất</th><th class="text-end">ADR</th><th class="text-end">RevPAR</th></tr></thead>
        <tbody>
        <?php foreach ($occupancy as $o): ?>
          <tr>
            <td><?= e($o['TenLoai']) ?></td>
            <td class="text-center"><?= e($o['DemDaBan']) ?> / <?= e($o['DemKhaDung']) ?></td>
            <td class="text-end fw-semibold"><?= e($o['CongSuat'] ?? 0) ?>%</td>
            <td class="text-end"><?= vnd($o['ADR'] ?? 0) ?></td>
            <td class="text-end"><?= vnd($o['RevPAR'] ?? 0) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-wallet2"></i> Tiền thực thu theo phương thức</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Phương thức</th><th class="text-center">Số GD</th><th class="text-end">Thực thu</th></tr></thead>
        <tbody>
        <?php if ($payByMethod): foreach ($payByMethod as $pm): ?>
          <tr><td><?= e(PTTT[$pm['PhuongThuc']] ?? $pm['PhuongThuc']) ?></td><td class="text-center"><?= e($pm['SoGD']) ?></td><td class="text-end fw-semibold"><?= vnd($pm['ThucThu']) ?></td></tr>
        <?php endforeach; else: ?>
          <tr><td colspan="3" class="text-center text-muted py-3">Không có dữ liệu</td></tr>
        <?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card"><div class="card-header"><i class="bi bi-diagram-3"></i> Nguồn đặt phòng & Tỷ lệ hủy</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Nguồn</th><th class="text-center">Phiếu</th><th class="text-center">Hủy</th><th class="text-center">No-show</th></tr></thead>
        <tbody>
        <?php foreach ($bySource as $bs): ?>
          <tr><td><?= e(NGUON_DAT[$bs['Nguon']] ?? $bs['Nguon']) ?></td><td class="text-center"><?= e($bs['SoPhieu']) ?></td><td class="text-center"><?= e($bs['Huy']) ?></td><td class="text-center"><?= e($bs['NoShow']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card"><div class="card-header"><i class="bi bi-trophy"></i> Top 10 khách hàng toàn chuỗi</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Khách hàng</th><th class="text-center">Lần ở</th><th>Hạng</th><th class="text-end">Tổng chi</th></tr></thead>
        <tbody>
        <?php foreach ($topCustomers as $c): ?>
          <tr><td><a href="customer_detail.php?id=<?= (int)$c['MaKH'] ?>"><?= e($c['HoTen']) ?></a></td><td class="text-center"><?= e($c['SoLanLuuTru']) ?></td><td><?= badge_hang($c['HangKhach']) ?></td><td class="text-end fw-semibold"><?= vnd($c['TongChiTieu']) ?></td></tr>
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

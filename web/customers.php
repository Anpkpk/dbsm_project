<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'delete') {
    verify_csrf();
    require_roles(['QuanTriChuoi', 'QuanLyKS']);
    try {
        db_exec('DELETE FROM KHACH_HANG WHERE MaKH = ?', [post_int('MaKH', 0)]);
        flash('Đã xóa khách hàng.', 'success');
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('customers.php');
}

$curKS = active_hotel_id();
$curHotel = active_hotel();
$scope = get_str('scope');
if ($curKS <= 0) {
    $scope = 'all';
} elseif (!in_array($scope, ['hotel', 'all'], true)) {
    $scope = 'hotel'; // Mặc định lọc theo cơ sở đang chọn
}

$kw = get_str('q');
$page = max(1, get_int('page', 1));
$whereParts = ['1=1'];
$args = [];

if ($scope === 'hotel' && $curKS > 0) {
    $whereParts[] = 'EXISTS (SELECT 1 FROM DAT_PHONG dp_f WHERE dp_f.MaKH = kh.MaKH AND dp_f.MaKS = ?)';
    $args[] = $curKS;
}
if ($kw !== '') {
    $whereParts[] = '(kh.HoTen LIKE ? OR kh.SDT LIKE ? OR kh.CCCD LIKE ? OR kh.Email LIKE ?)';
    $like = "%{$kw}%";
    $args = [...$args, $like, $like, $like, $like];
}
$where = implode(' AND ', $whereParts);

if (get_str('export') === 'csv') {
    if ($scope === 'hotel' && $curKS > 0) {
        $all = db_query(
            "SELECT kh.MaKH, kh.HoTen, kh.SDT, kh.Email, kh.QuocTich,
                    (SELECT COUNT(DISTINCT CASE WHEN dp2.TrangThai = 'DaTra' THEN dp2.MaDP END)
                     FROM DAT_PHONG dp2 WHERE dp2.MaKH = kh.MaKH AND dp2.MaKS = ?) AS SoLanLuuTru,
                    (SELECT IFNULL(SUM(hd2.TongTien), 0)
                     FROM HOA_DON hd2 JOIN DAT_PHONG dp3 ON dp3.MaDP = hd2.MaDP
                     WHERE dp3.MaKH = kh.MaKH AND hd2.MaKS = ?) AS TongChiTieu,
                    t.HangKhach
             FROM KHACH_HANG kh JOIN v_khach_hang_thong_ke t ON t.MaKH = kh.MaKH
             WHERE {$where} ORDER BY TongChiTieu DESC, kh.MaKH DESC",
            [$curKS, $curKS, ...$args]
        );
    } else {
        $all = db_query(
            "SELECT kh.MaKH, kh.HoTen, kh.SDT, kh.Email, kh.QuocTich, t.SoLanLuuTru, t.TongChiTieu, t.HangKhach
             FROM KHACH_HANG kh JOIN v_khach_hang_thong_ke t ON t.MaKH = kh.MaKH WHERE {$where} ORDER BY kh.MaKH DESC",
            $args
        );
    }
    $suffix = ($scope === 'hotel' && $curHotel) ? ('_' . $curHotel['MaCode']) : '';
    export_csv('khach_hang' . $suffix . '_' . date('Ymd') . '.csv', ['MaKH', 'Họ tên', 'SĐT', 'Email', 'Quốc tịch', 'Số lần ở', 'Tổng chi tiêu', 'Hạng'], $all);
}

$total = (int)(db_query("SELECT COUNT(*) AS c FROM KHACH_HANG kh WHERE {$where}", $args, true)['c'] ?? 0);
$pages = (int)ceil($total / PAGE_SIZE);
$offset = ($page - 1) * PAGE_SIZE;

if ($scope === 'hotel' && $curKS > 0) {
    $rows = db_query(
        "SELECT kh.*, t.HangKhach,
                (SELECT COUNT(DISTINCT CASE WHEN dp2.TrangThai = 'DaTra' THEN dp2.MaDP END)
                 FROM DAT_PHONG dp2 WHERE dp2.MaKH = kh.MaKH AND dp2.MaKS = ?) AS SoLanLuuTru,
                (SELECT IFNULL(SUM(hd2.TongTien), 0)
                 FROM HOA_DON hd2 JOIN DAT_PHONG dp3 ON dp3.MaDP = hd2.MaDP
                 WHERE dp3.MaKH = kh.MaKH AND hd2.MaKS = ?) AS TongChiTieu
         FROM KHACH_HANG kh JOIN v_khach_hang_thong_ke t ON t.MaKH = kh.MaKH
         WHERE {$where} ORDER BY TongChiTieu DESC, kh.MaKH DESC LIMIT ? OFFSET ?",
        [$curKS, $curKS, ...$args, PAGE_SIZE, $offset]
    );
} else {
    $rows = db_query(
        "SELECT kh.*, t.SoLanLuuTru, t.TongChiTieu, t.HangKhach
         FROM KHACH_HANG kh JOIN v_khach_hang_thong_ke t ON t.MaKH = kh.MaKH
         WHERE {$where} ORDER BY kh.MaKH DESC LIMIT ? OFFSET ?",
        [...$args, PAGE_SIZE, $offset]
    );
}

$exportUrl = '?' . http_build_query([...$_GET, 'scope' => $scope, 'export' => 'csv']);
$pageTitle = 'Khách hàng';
$pageHeading = ($scope === 'hotel' && $curHotel)
    ? ('Khách hàng tại ' . $curHotel['TenKS'])
    : 'Quản lý khách hàng (toàn chuỗi)';
$activeNav = 'customers';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center flex-wrap gap-2">
      <span>
        <i class="bi bi-people"></i>
        <?= ($scope === 'hotel' && $curHotel) ? ('Khách tại ' . e($curHotel['MaCode'])) : 'Khách hàng toàn chuỗi' ?>
        (<?= $total ?>)
      </span>
      <?php if ($curKS > 0): ?>
        <div class="btn-group btn-group-sm" role="group">
          <a href="?scope=hotel<?= $kw !== '' ? '&q=' . urlencode($kw) : '' ?>"
             class="btn <?= $scope === 'hotel' ? 'btn-dark' : 'btn-outline-secondary' ?>">Khách của cơ sở này</a>
          <a href="?scope=all<?= $kw !== '' ? '&q=' . urlencode($kw) : '' ?>"
             class="btn <?= $scope === 'all' ? 'btn-dark' : 'btn-outline-secondary' ?>">Toàn chuỗi</a>
        </div>
      <?php endif; ?>
    </div>
    <form class="d-flex flex-wrap gap-2">
      <input type="hidden" name="scope" value="<?= e($scope) ?>">
      <input name="q" value="<?= e($kw) ?>" class="form-control form-control-sm" style="width:220px" placeholder="Tên, SĐT, CCCD, Email...">
      <button class="btn btn-sm btn-outline-dark">Tìm</button>
      <a href="<?= e($exportUrl) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
      <?php if (can_operate()): ?>
        <a href="customer_form.php" class="btn btn-sm btn-dark text-nowrap"><i class="bi bi-plus"></i> Thêm khách</a>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr>
      <th>#</th><th>Họ tên</th><th>CCCD (che)</th><th>SĐT</th><th>Quốc tịch</th>
      <th class="text-center"><?= $scope === 'hotel' ? 'Lần ở (KS này)' : 'Số lần ở' ?></th>
      <th class="text-end"><?= $scope === 'hotel' ? 'Chi tiêu (KS này)' : 'Tổng chi tiêu' ?></th>
      <th>Hạng chuỗi</th><th></th>
    </tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['MaKH']) ?></td>
        <td><a href="customer_detail.php?id=<?= (int)$r['MaKH'] ?>" class="fw-semibold text-decoration-none"><?= e($r['HoTen']) ?></a>
          <?php if ($r['Email']): ?><br><small class="text-muted"><?= e($r['Email']) ?></small><?php endif; ?></td>
        <td><code><?= e(mask_cccd($r['CCCD'])) ?></code></td>
        <td><?= e($r['SDT']) ?></td>
        <td><?= e($r['QuocTich']) ?></td>
        <td class="text-center"><?= e($r['SoLanLuuTru']) ?></td>
        <td class="text-end"><?= vnd($r['TongChiTieu']) ?></td>
        <td><?= badge_hang($r['HangKhach']) ?></td>
        <td class="text-end text-nowrap">
          <a href="customer_detail.php?id=<?= (int)$r['MaKH'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
          <?php if (can_operate()): ?>
            <a href="customer_form.php?id=<?= (int)$r['MaKH'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
          <?php endif; ?>
          <?php if (is_admin()): ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Xóa khách hàng này?')">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="MaKH" value="<?= (int)$r['MaKH'] ?>">
              <button class="btn btn-sm btn-outline-danger">Xóa</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="9" class="text-center text-muted py-4">Không tìm thấy khách hàng</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <div class="card-footer bg-white"><?= render_pager($page, $pages) ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

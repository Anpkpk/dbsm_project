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

$kw = get_str('q');
$page = max(1, get_int('page', 1));
$where = '1=1';
$args = [];
if ($kw !== '') {
    $where = '(kh.HoTen LIKE ? OR kh.SDT LIKE ? OR kh.CCCD LIKE ? OR kh.Email LIKE ?)';
    $like = "%{$kw}%";
    $args = [$like, $like, $like, $like];
}

if (get_str('export') === 'csv') {
    $all = db_query(
        "SELECT kh.MaKH, kh.HoTen, kh.SDT, kh.Email, kh.QuocTich, t.SoLanLuuTru, t.TongChiTieu, t.HangKhach
         FROM KHACH_HANG kh JOIN v_khach_hang_thong_ke t ON t.MaKH = kh.MaKH WHERE {$where} ORDER BY kh.MaKH DESC",
        $args
    );
    export_csv('khach_hang_' . date('Ymd') . '.csv', ['MaKH', 'Họ tên', 'SĐT', 'Email', 'Quốc tịch', 'Số lần ở', 'Tổng chi tiêu', 'Hạng'], $all);
}

$total = (int)(db_query("SELECT COUNT(*) AS c FROM KHACH_HANG kh WHERE {$where}", $args, true)['c'] ?? 0);
$pages = (int)ceil($total / PAGE_SIZE);
$offset = ($page - 1) * PAGE_SIZE;

$rows = db_query(
    "SELECT kh.*, t.SoLanLuuTru, t.TongChiTieu, t.HangKhach
     FROM KHACH_HANG kh JOIN v_khach_hang_thong_ke t ON t.MaKH = kh.MaKH
     WHERE {$where} ORDER BY kh.MaKH DESC LIMIT ? OFFSET ?",
    [...$args, PAGE_SIZE, $offset]
);

$exportUrl = '?' . http_build_query([...$_GET, 'export' => 'csv']);
$pageTitle = 'Khách hàng';
$pageHeading = 'Quản lý khách hàng (dùng chung toàn chuỗi)';
$activeNav = 'customers';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-people"></i> Danh sách khách hàng (<?= $total ?>)</span>
    <form class="d-flex flex-wrap gap-2">
      <input name="q" value="<?= e($kw) ?>" class="form-control form-control-sm" style="width:220px" placeholder="Tên, SĐT, CCCD, Email...">
      <button class="btn btn-sm btn-outline-dark">Tìm</button>
      <a href="<?= e($exportUrl) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
      <?php if (can_operate()): ?>
        <a href="customer_form.php" class="btn btn-sm btn-dark text-nowrap"><i class="bi bi-plus"></i> Thêm khách</a>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>#</th><th>Họ tên</th><th>CCCD (che)</th><th>SĐT</th><th>Quốc tịch</th><th class="text-center">Số lần ở</th><th class="text-end">Tổng chi tiêu</th><th>Hạng</th><th></th></tr></thead>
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

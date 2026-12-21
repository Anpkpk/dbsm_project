<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanLy', 'LeTan']);

$tt  = get_str('tt');
$kw  = get_str('q');
$tu  = get_str('tu');
$den = get_str('den');
$page = max(1, get_int('page', 1));

$where = ['1=1'];
$args = [];
if ($tt !== '') { $where[] = 'TrangThai = ?'; $args[] = $tt; }
if ($kw !== '') {
    $where[] = '(TenKhach LIKE ? OR SDT LIKE ? OR DanhSachPhong LIKE ? OR MaDP = ?)';
    $like = "%{$kw}%";
    $args = [...$args, $like, $like, $like, ctype_digit($kw) ? (int)$kw : -1];
}
if ($tu !== '')  { $where[] = 'NgayTra > ?';   $args[] = $tu; }
if ($den !== '') { $where[] = 'NgayNhan <= ?'; $args[] = $den; }
$w = implode(' AND ', $where);

$total = (int)(db_query("SELECT COUNT(*) AS c FROM v_dat_phong_tong_hop WHERE {$w}", $args, true)['c'] ?? 0);
$pages = (int)ceil($total / PAGE_SIZE);
$offset = ($page - 1) * PAGE_SIZE;

$rows = db_query(
    "SELECT * FROM v_dat_phong_tong_hop WHERE {$w} ORDER BY NgayNhan DESC, MaDP DESC LIMIT ? OFFSET ?",
    [...$args, PAGE_SIZE, $offset]
);

$pageTitle = 'Đặt phòng';
$pageHeading = 'Quản lý đặt phòng';
$activeNav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-calendar-check"></i> Danh sách phiếu đặt phòng (<?= $total ?>)</span>
    <form class="d-flex flex-wrap gap-2">
      <input name="q" value="<?= e($kw) ?>" class="form-control form-control-sm" style="width:190px" placeholder="Mã, khách, SĐT, phòng...">
      <select name="tt" class="form-select form-select-sm" style="width:140px">
        <option value="">Mọi trạng thái</option>
        <?php foreach (TT_DATPHONG as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $tt === $k ? 'selected' : '' ?>><?= e($v[0]) ?></option>
        <?php endforeach; ?>
      </select>
      <input name="tu" type="date" value="<?= e($tu) ?>" class="form-control form-control-sm" style="width:145px" title="Từ ngày">
      <input name="den" type="date" value="<?= e($den) ?>" class="form-control form-control-sm" style="width:145px" title="Đến ngày">
      <button class="btn btn-sm btn-outline-dark">Lọc</button>
      <a href="booking_create.php" class="btn btn-sm btn-dark text-nowrap"><i class="bi bi-plus"></i> Đặt phòng mới</a>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>#</th><th>Khách hàng</th><th>Phòng</th><th>Nhận → Trả</th><th class="text-center">Số đêm</th><th>Trạng thái</th><th class="text-end">Tiền phòng dự kiến</th><th></th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $b): ?>
      <tr>
        <td><b><?= e($b['MaDP']) ?></b></td>
        <td><a href="customer_detail.php?id=<?= (int)$b['MaKH'] ?>" class="text-decoration-none fw-semibold"><?= e($b['TenKhach']) ?></a>
          <br><small class="text-muted"><?= e($b['SDT']) ?></small></td>
        <td><?= e($b['DanhSachPhong']) ?></td>
        <td><?= fmt_date($b['NgayNhan']) ?> → <?= fmt_date($b['NgayTra']) ?></td>
        <td class="text-center"><?= e($b['SoDemDuKien']) ?></td>
        <td><?= badge_dp($b['TrangThai']) ?></td>
        <td class="text-end"><?= vnd($b['TienPhongDuKien']) ?></td>
        <td class="text-end"><a href="booking_detail.php?id=<?= (int)$b['MaDP'] ?>" class="btn btn-sm btn-outline-primary">Chi tiết</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="8" class="text-center text-muted py-4">Không có phiếu đặt phòng nào</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <div class="card-footer bg-white"><?= render_pager($page, $pages) ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

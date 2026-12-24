<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS', 'LeTan']);

$ksId = active_hotel_id();
$tt   = get_str('tt');
$kw   = get_str('q');
$tu   = get_str('tu');
$den  = get_str('den');
$nguon = get_str('nguon');
$page = max(1, get_int('page', 1));

$where = ['1=1'];
$args = [];
if ($ksId > 0) { $where[] = 'MaKS = ?'; $args[] = $ksId; }
if ($tt !== '') { $where[] = 'TrangThai = ?'; $args[] = $tt; }
if ($nguon !== '') { $where[] = 'Nguon = ?'; $args[] = $nguon; }
if ($kw !== '') {
    $where[] = '(MaPhieu LIKE ? OR TenKhach LIKE ? OR SDT LIKE ? OR DanhSachPhong LIKE ? OR MaDP = ?)';
    $like = "%{$kw}%";
    $args = [...$args, $like, $like, $like, $like, ctype_digit($kw) ? (int)$kw : -1];
}
if ($tu !== '')  { $where[] = 'NgayTra > ?';   $args[] = $tu; }
if ($den !== '') { $where[] = 'NgayNhan <= ?'; $args[] = $den; }
$w = implode(' AND ', $where);

if (get_str('export') === 'csv') {
    $all = db_query("SELECT MaPhieu, MaCode, TenKhach, SDT, DanhSachPhong, NgayNhan, NgayTra, SoDemDuKien, Nguon, TrangThai, TienPhongDuKien, TongDaThu, CongNo FROM v_dat_phong_tong_hop WHERE {$w} ORDER BY NgayNhan DESC, MaDP DESC", $args);
    export_csv('dat_phong_' . date('Ymd') . '.csv', ['Mã phiếu', 'KS', 'Khách', 'SĐT', 'Phòng', 'Nhận', 'Trả', 'Số đêm', 'Nguồn', 'Trạng thái', 'Tiền phòng dự kiến', 'Đã thu', 'Công nợ'], $all);
}

$total = (int)(db_query("SELECT COUNT(*) AS c FROM v_dat_phong_tong_hop WHERE {$w}", $args, true)['c'] ?? 0);
$pages = (int)ceil($total / PAGE_SIZE);
$offset = ($page - 1) * PAGE_SIZE;

$rows = db_query(
    "SELECT * FROM v_dat_phong_tong_hop WHERE {$w} ORDER BY NgayNhan DESC, MaDP DESC LIMIT ? OFFSET ?",
    [...$args, PAGE_SIZE, $offset]
);

$exportUrl = '?' . http_build_query([...$_GET, 'export' => 'csv']);
$pageTitle = 'Đặt phòng';
$pageHeading = 'Quản lý đặt phòng';
$activeNav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-calendar-check"></i> Danh sách phiếu đặt phòng (<?= $total ?>)</span>
    <form class="d-flex flex-wrap gap-2">
      <input name="q" value="<?= e($kw) ?>" class="form-control form-control-sm" style="width:180px" placeholder="Mã phiếu, khách, SĐT...">
      <select name="tt" class="form-select form-select-sm" style="width:130px">
        <option value="">Mọi trạng thái</option>
        <?php foreach (TT_DATPHONG as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $tt === $k ? 'selected' : '' ?>><?= e($v[0]) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="nguon" class="form-select form-select-sm" style="width:120px">
        <option value="">Mọi nguồn</option>
        <?php foreach (NGUON_DAT as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $nguon === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
      <input name="tu" type="date" value="<?= e($tu) ?>" class="form-control form-control-sm" style="width:135px" title="Từ ngày">
      <input name="den" type="date" value="<?= e($den) ?>" class="form-control form-control-sm" style="width:135px" title="Đến ngày">
      <button class="btn btn-sm btn-outline-dark">Lọc</button>
      <a href="<?= e($exportUrl) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
      <a href="booking_create.php" class="btn btn-sm btn-dark text-nowrap"><i class="bi bi-plus"></i> Đặt phòng mới</a>
    </form>
  </div>
  <div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Mã phiếu</th><th>KS</th><th>Khách hàng</th><th>Phòng</th><th>Nhận → Trả</th><th>Nguồn</th><th>Trạng thái</th><th class="text-end">Dự kiến</th><th class="text-end">Công nợ</th><th></th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $b): ?>
      <tr>
        <td><b><?= e($b['MaPhieu']) ?></b></td>
        <td><span class="badge text-bg-light border"><?= e($b['MaCode']) ?></span></td>
        <td><a href="customer_detail.php?id=<?= (int)$b['MaKH'] ?>" class="text-decoration-none fw-semibold"><?= e($b['TenKhach']) ?></a>
          <br><small class="text-muted"><?= e($b['SDT']) ?></small></td>
        <td><?= e($b['DanhSachPhong']) ?></td>
        <td class="small"><?= fmt_date($b['NgayNhan']) ?> → <?= fmt_date($b['NgayTra']) ?><br><span class="text-muted"><?= e($b['SoDemDuKien']) ?> đêm</span></td>
        <td class="small"><?= e(NGUON_DAT[$b['Nguon']] ?? $b['Nguon']) ?></td>
        <td><?= badge_dp($b['TrangThai']) ?></td>
        <td class="text-end"><?= vnd($b['TienPhongDuKien']) ?></td>
        <td class="text-end <?= (float)$b['CongNo'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>"><?= vnd($b['CongNo']) ?></td>
        <td class="text-end"><a href="booking_detail.php?id=<?= (int)$b['MaDP'] ?>" class="btn btn-sm btn-outline-primary">Chi tiết</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="10" class="text-center text-muted py-4">Không có phiếu đặt phòng nào</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <div class="card-footer bg-white"><?= render_pager($page, $pages) ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

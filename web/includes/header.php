<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var string $pageHeading */
/** @var string $activeNav */
$role = current_role();
$activeNav = $activeNav ?? '';
$hotelsList = user_hotels();
$curHotelId = active_hotel_id();
$navItem = function (string $href, string $key, string $icon, string $label) use ($activeNav): void {
    $cls = $activeNav === $key ? ' active' : '';
    echo '<a href="' . e($href) . '" class="nav-item' . $cls . '"><i class="bi bi-' . e($icon) . '"></i> ' . e($label) . '</a>';
};
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Quản lý chuỗi khách sạn') ?> · HotelDB</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
  <nav class="sidebar offcanvas-lg offcanvas-start d-print-none" tabindex="-1" id="appSidebar">
    <div class="offcanvas-header d-lg-none border-bottom border-secondary">
      <span class="fw-bold text-white"><i class="bi bi-building text-warning"></i> HotelDB</span>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar"></button>
    </div>
    <a href="index.php" class="brand d-none d-lg-block"><i class="bi bi-building"></i> Hotel<span>DB</span></a>

    <div class="nav-section">Vận hành</div>
    <?php $navItem('index.php', 'dashboard', 'speedometer2', 'Tổng quan'); ?>
    <?php if (can_operate()): ?>
      <?php $navItem('bookings.php', 'bookings', 'calendar-check', 'Đặt phòng'); ?>
      <?php $navItem('room_calendar.php', 'room_calendar', 'grid-3x2-gap', 'Lịch phòng'); ?>
    <?php endif; ?>
    <?php if ($role !== 'BuongPhong'): ?>
      <?php $navItem('rooms.php', 'rooms', 'door-open', 'Phòng & Loại'); ?>
      <?php $navItem('customers.php', 'customers', 'people', 'Khách hàng'); ?>
      <?php $navItem('services.php', 'services', 'cup-hot', 'Dịch vụ'); ?>
      <?php $navItem('invoices.php', 'invoices', 'receipt', 'Hóa đơn'); ?>
      <?php $navItem('payments.php', 'payments', 'wallet2', 'Thanh toán'); ?>
    <?php endif; ?>
    <?php if (can_housekeep()): ?>
      <?php $navItem('housekeeping.php', 'housekeeping', 'stars', 'Buồng phòng'); ?>
    <?php endif; ?>
    <?php if (in_array($role, ['QuanTriChuoi', 'QuanLyKS', 'LeTan'], true)): ?>
      <?php $navItem('maintenance.php', 'maintenance', 'tools', 'Bảo trì'); ?>
    <?php endif; ?>

    <?php if (can_finance()): ?>
      <div class="nav-section">Thống kê</div>
      <?php $navItem('reports.php', 'reports', 'bar-chart-line', 'Báo cáo KPI'); ?>
    <?php endif; ?>

    <?php if (is_admin()): ?>
      <div class="nav-section">Cấu hình & Quản trị</div>
      <?php if (is_chain_admin()): ?>
        <?php $navItem('hotels.php', 'hotels', 'buildings', 'Khách sạn'); ?>
      <?php endif; ?>
      <?php $navItem('pricing.php', 'pricing', 'tags', 'Bảng giá'); ?>
      <?php $navItem('promotions.php', 'promotions', 'percent', 'Khuyến mãi'); ?>
      <?php $navItem('policies.php', 'policies', 'sliders', 'Chính sách'); ?>
      <?php $navItem('staff.php', 'staff', 'person-badge', 'Nhân viên'); ?>
      <?php $navItem('audit_log.php', 'audit_log', 'journal-text', 'Nhật ký'); ?>
      <?php $navItem('db_objects.php', 'db_objects', 'database', 'Đối tượng CSDL'); ?>
    <?php endif; ?>
    <div class="nav-section">Khác</div>
    <a href="online/index.php" target="_blank" class="nav-item"><i class="bi bi-globe2"></i> Đặt phòng Online</a>
  </nav>

  <main class="flex-grow-1 min-vh-100 w-100" style="min-width:0">
    <header class="topbar d-print-none gap-2 flex-wrap">
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar">
          <i class="bi bi-list fs-5"></i>
        </button>
        <h1 class="h5 mb-0 text-truncate"><?= e($pageHeading ?? $pageTitle ?? 'Quản lý khách sạn') ?></h1>
      </div>

      <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if (count($hotelsList) > 1 || is_chain_admin()): ?>
        <form method="post" action="switch_hotel.php" class="d-flex align-items-center">
          <?= csrf_field() ?>
          <input type="hidden" name="return" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
          <select name="ma_ks" class="form-select form-select-sm" style="max-width:230px" onchange="this.form.submit()" title="Chọn cơ sở khách sạn">
            <?php if (is_chain_admin()): ?>
              <option value="0" <?= $curHotelId === 0 ? 'selected' : '' ?>>🌐 Toàn chuỗi (<?= count($hotelsList) ?> KS)</option>
            <?php endif; ?>
            <?php foreach ($hotelsList as $hl): ?>
              <option value="<?= (int)$hl['MaKS'] ?>" <?= $curHotelId === (int)$hl['MaKS'] ? 'selected' : '' ?>>
                <?= e($hl['MaCode']) ?> · <?= e($hl['TenKS']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <?php elseif ($hotelsList): ?>
          <span class="badge text-bg-light border"><i class="bi bi-building"></i> <?= e($hotelsList[0]['MaCode']) ?> · <?= e($hotelsList[0]['TenKS']) ?></span>
        <?php endif; ?>

        <div class="dropdown">
          <a class="text-decoration-none text-body dropdown-toggle" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle"></i> <span class="d-none sm-inline d-sm-inline"><?= e($_SESSION['name'] ?? '') ?></span>
            <span class="badge text-bg-light border"><?= e(VAI_TRO[$role] ?? $role) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="change_password.php"><i class="bi bi-key"></i> Đổi mật khẩu</a></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a></li>
          </ul>
        </div>
      </div>
    </header>
    <div class="container-fluid p-3 p-md-4">
      <?php foreach (pop_flashes() as [$cat, $msg]): ?>
        <div class="alert alert-<?= e($cat) ?> alert-dismissible fade show d-print-none">
          <?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endforeach; ?>

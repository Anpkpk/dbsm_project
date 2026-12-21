<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var string $pageHeading */
/** @var string $activeNav */
$role = current_role();
$activeNav = $activeNav ?? '';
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
  <title><?= e($pageTitle ?? 'Quản lý khách sạn') ?> · Hotel DBMS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
  <nav class="sidebar d-print-none">
    <a href="index.php" class="brand"><i class="bi bi-building"></i> Hotel<span>DB</span></a>
    <div class="nav-section">Vận hành</div>
    <?php $navItem('index.php', 'dashboard', 'speedometer2', 'Tổng quan'); ?>
    <?php if (in_array($role, ['QuanLy', 'LeTan'], true)): ?>
      <?php $navItem('bookings.php', 'bookings', 'calendar-check', 'Đặt phòng'); ?>
    <?php endif; ?>
    <?php $navItem('rooms.php', 'rooms', 'door-open', 'Phòng'); ?>
    <?php $navItem('customers.php', 'customers', 'people', 'Khách hàng'); ?>
    <?php $navItem('services.php', 'services', 'cup-hot', 'Dịch vụ'); ?>
    <?php $navItem('invoices.php', 'invoices', 'receipt', 'Hóa đơn'); ?>
    <?php if (in_array($role, ['QuanLy', 'KeToan'], true)): ?>
      <div class="nav-section">Thống kê</div>
      <?php $navItem('reports.php', 'reports', 'bar-chart-line', 'Báo cáo'); ?>
    <?php endif; ?>
    <?php if ($role === 'QuanLy'): ?>
      <div class="nav-section">Quản trị</div>
      <?php $navItem('staff.php', 'staff', 'person-badge', 'Nhân viên'); ?>
      <?php $navItem('audit_log.php', 'audit_log', 'journal-text', 'Nhật ký'); ?>
      <?php $navItem('db_objects.php', 'db_objects', 'database', 'Đối tượng CSDL'); ?>
    <?php endif; ?>
  </nav>

  <main class="flex-grow-1 min-vh-100">
    <header class="topbar d-print-none">
      <h1 class="h5 mb-0"><?= e($pageHeading ?? $pageTitle ?? 'Quản lý khách sạn') ?></h1>
      <div class="dropdown">
        <a class="text-decoration-none text-body dropdown-toggle" href="#" data-bs-toggle="dropdown">
          <i class="bi bi-person-circle"></i> <?= e($_SESSION['name'] ?? '') ?>
          <span class="badge text-bg-light border"><?= e(VAI_TRO[$role] ?? '') ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="change_password.php"><i class="bi bi-key"></i> Đổi mật khẩu</a></li>
          <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a></li>
        </ul>
      </div>
    </header>
    <div class="container-fluid p-4">
      <?php foreach (pop_flashes() as [$cat, $msg]): ?>
        <div class="alert alert-<?= e($cat) ?> alert-dismissible fade show d-print-none">
          <?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endforeach; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanLy']);

$perPage = PAGE_SIZE * 2;
$page = max(1, get_int('page', 1));
$total = (int)(db_query('SELECT COUNT(*) AS c FROM NHAT_KY_HE_THONG', [], true)['c'] ?? 0);
$pages = (int)ceil($total / $perPage);
$offset = ($page - 1) * $perPage;
$rows = db_query('SELECT * FROM NHAT_KY_HE_THONG ORDER BY MaNK DESC LIMIT ? OFFSET ?', [$perPage, $offset]);

$pageTitle = 'Nhật ký hệ thống';
$pageHeading = 'Nhật ký hệ thống (Audit Log từ Trigger)';
$activeNav = 'audit_log';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header"><i class="bi bi-journal-text"></i> Lịch sử thao tác (<?= $total ?> bản ghi)</div>
  <div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>#</th><th>Thời gian</th><th>Bảng</th><th>Hành động</th><th>Khóa</th><th>Nội dung</th><th>Người thực hiện</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['MaNK']) ?></td>
        <td class="small text-nowrap"><?= fmt_dt($r['ThoiGian']) ?></td>
        <td><code><?= e($r['BangDuLieu']) ?></code></td>
        <td><span class="badge text-bg-secondary"><?= e($r['HanhDong']) ?></span></td>
        <td><code><?= e($r['KhoaChinh']) ?></code></td>
        <td class="small"><?= e($r['NoiDung']) ?></td>
        <td><code><?= e($r['NguoiThucHien']) ?></code></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <div class="card-footer bg-white"><?= render_pager($page, $pages) ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

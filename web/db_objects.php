<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanLy']);

$tables = db_query(
    "SELECT TABLE_NAME, ENGINE, ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024, 1) AS KB, TABLE_COMMENT
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
     ORDER BY TABLE_NAME"
);
foreach ($tables as &$t) {
    $tbl = $t['TABLE_NAME'];
    $t['TABLE_ROWS'] = (int)(db_query("SELECT COUNT(*) AS c FROM `{$tbl}`", [], true)['c'] ?? 0);
}
unset($t);

$views = db_query("SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME");
$routines = db_query(
    "SELECT ROUTINE_NAME, ROUTINE_TYPE, CREATED FROM information_schema.ROUTINES
     WHERE ROUTINE_SCHEMA = DATABASE() ORDER BY ROUTINE_TYPE, ROUTINE_NAME"
);
$triggers = db_query(
    "SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING
     FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY EVENT_OBJECT_TABLE"
);
$events = db_query(
    "SELECT EVENT_NAME, STATUS, INTERVAL_VALUE, INTERVAL_FIELD, LAST_EXECUTED
     FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE()"
);
$constraints = db_query(
    "SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() ORDER BY TABLE_NAME, CONSTRAINT_TYPE"
);
$version = db_query('SELECT VERSION() AS v', [], true)['v'] ?? '';

$pageTitle = 'Đối tượng CSDL';
$pageHeading = 'Kiểm tra đối tượng CSDL · MariaDB ' . $version;
$activeNav = 'db_objects';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <?php foreach ([
      ['Bảng (Tables)', count($tables), 'primary'],
      ['Views', count($views), 'info'],
      ['Functions & Procedures', count($routines), 'success'],
      ['Triggers', count($triggers), 'warning'],
      ['Events', count($events), 'danger'],
      ['Ràng buộc (Constraints)', count($constraints), 'dark'],
  ] as [$label, $val, $col]): ?>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card text-center"><div class="card-body py-3">
      <div class="fs-3 fw-bold text-<?= $col ?>"><?= $val ?></div>
      <div class="small text-muted"><?= e($label) ?></div>
    </div></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-table"></i> Bảng dữ liệu (<?= count($tables) ?>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Tên bảng</th><th class="text-end">Số dòng</th><th>Engine</th><th class="text-end">Dung lượng</th></tr></thead>
        <tbody>
        <?php foreach ($tables as $t): ?>
          <tr><td><code><?= e($t['TABLE_NAME']) ?></code></td><td class="text-end fw-semibold"><?= number_format($t['TABLE_ROWS']) ?></td>
            <td><?= e($t['ENGINE']) ?></td><td class="text-end"><?= e($t['KB']) ?> KB</td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-eye"></i> Views (<?= count($views) ?>)</div>
      <div class="card-body py-2">
        <?php foreach ($views as $v): ?><span class="badge text-bg-light border me-1 mb-1"><code><?= e($v['TABLE_NAME']) ?></code></span><?php endforeach; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-clock"></i> Scheduled Events (<?= count($events) ?>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Event</th><th>Trạng thái</th><th>Chu kỳ</th></tr></thead>
        <tbody>
        <?php foreach ($events as $ev): ?>
          <tr><td><code><?= e($ev['EVENT_NAME']) ?></code></td><td><span class="badge text-bg-success"><?= e($ev['STATUS']) ?></span></td>
            <td>Mỗi <?= e($ev['INTERVAL_VALUE']) ?> <?= e($ev['INTERVAL_FIELD']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-code-square"></i> Stored Functions & Procedures (<?= count($routines) ?>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Tên</th><th>Loại</th></tr></thead>
        <tbody>
        <?php foreach ($routines as $rt): ?>
          <tr><td><code><?= e($rt['ROUTINE_NAME']) ?></code></td>
            <td><span class="badge text-bg-<?= $rt['ROUTINE_TYPE'] === 'FUNCTION' ? 'info' : 'success' ?>"><?= e($rt['ROUTINE_TYPE']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-lightning"></i> Triggers (<?= count($triggers) ?>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Trigger</th><th>Bảng</th><th>Thời điểm</th></tr></thead>
        <tbody>
        <?php foreach ($triggers as $tr): ?>
          <tr><td><code><?= e($tr['TRIGGER_NAME']) ?></code></td><td><code><?= e($tr['EVENT_OBJECT_TABLE']) ?></code></td>
            <td><span class="badge text-bg-warning"><?= e($tr['ACTION_TIMING'] . ' ' . $tr['EVENT_MANIPULATION']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

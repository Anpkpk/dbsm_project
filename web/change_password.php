<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old  = post_str('old', '') ?? '';
    $new  = post_str('new', '') ?? '';
    $new2 = post_str('new2', '') ?? '';
    try {
        if (strlen($new) < 6 || $new !== $new2) {
            flash('Mật khẩu mới phải ≥ 6 ký tự và nhập lại khớp.', 'danger');
        } elseif (!db_query('SELECT 1 FROM NHAN_VIEN WHERE MaNV = ? AND MatKhau = SHA2(?, 256)', [$_SESSION['user_id'], $old], true)) {
            flash('Mật khẩu cũ không đúng.', 'danger');
        } else {
            db_exec('UPDATE NHAN_VIEN SET MatKhau = SHA2(?, 256) WHERE MaNV = ?', [$new, $_SESSION['user_id']]);
            flash('Đã đổi mật khẩu.', 'success');
            redirect('index.php');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
}

$pageTitle = 'Đổi mật khẩu';
$pageHeading = 'Đổi mật khẩu';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width: 460px;">
  <div class="card-body">
    <form method="post">
      <div class="mb-3">
        <label class="form-label">Mật khẩu hiện tại</label>
        <input type="password" name="old" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Mật khẩu mới (≥ 6 ký tự)</label>
        <input type="password" name="new" class="form-control" minlength="6" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Nhập lại mật khẩu mới</label>
        <input type="password" name="new2" class="form-control" minlength="6" required>
      </div>
      <button class="btn btn-dark">Cập nhật mật khẩu</button>
      <a href="index.php" class="btn btn-outline-secondary">Hủy</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

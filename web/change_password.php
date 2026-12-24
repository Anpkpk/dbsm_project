<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old  = post_str('old', '') ?? '';
    $new  = post_str('new', '') ?? '';
    $new2 = post_str('new2', '') ?? '';
    try {
        if (strlen($new) < 6 || $new !== $new2) {
            flash('Mật khẩu mới phải ≥ 6 ký tự và nhập lại khớp.', 'danger');
        } else {
            $u = db_query('SELECT MatKhau FROM NHAN_VIEN WHERE MaNV = ?', [(int)$_SESSION['user_id']], true);
            if (!$u || !verify_and_upgrade_password((int)$_SESSION['user_id'], $old, (string)$u['MatKhau'])) {
                flash('Mật khẩu cũ không đúng.', 'danger');
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                db_exec('UPDATE NHAN_VIEN SET MatKhau = ? WHERE MaNV = ?', [$hash, (int)$_SESSION['user_id']]);
                flash('Đã cập nhật mật khẩu bảo mật (bcrypt).', 'success');
                redirect('index.php');
            }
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
      <?= csrf_field() ?>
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

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_str('username', '');
    $password = post_str('password', '');
    try {
        $user = db_query(
            'SELECT MaNV, HoTen, TenDangNhap, VaiTro FROM NHAN_VIEN
             WHERE TenDangNhap = ? AND MatKhau = SHA2(?, 256) AND TrangThai = 1',
            [$username, $password],
            true
        );
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int)$user['MaNV'];
            $_SESSION['name']     = $user['HoTen'];
            $_SESSION['username'] = $user['TenDangNhap'];
            $_SESSION['role']     = $user['VaiTro'];
            flash('Xin chào ' . $user['HoTen'] . '!', 'success');
            $next = get_str('next');
            redirect($next !== '' && str_starts_with($next, '/') ? $next : 'index.php');
        }
        flash('Sai tên đăng nhập hoặc mật khẩu.', 'danger');
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập · Hotel DBMS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="login-bg d-flex align-items-center justify-content-center p-3">
  <div class="card shadow-lg" style="width: 100%; max-width: 400px;">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <i class="bi bi-building display-5 text-warning"></i>
        <h4 class="fw-bold mt-2 mb-0">HotelDB Management</h4>
        <div class="text-muted small">Hệ quản trị CSDL · PHP + MariaDB</div>
      </div>

      <?php foreach (pop_flashes() as [$cat, $msg]): ?>
        <div class="alert alert-<?= e($cat) ?> py-2 small"><?= e($msg) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <div class="mb-3">
          <label class="form-label">Tên đăng nhập</label>
          <input name="username" class="form-control" autofocus required value="<?= e(post_str('username', '')) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Mật khẩu</label>
          <input name="password" type="password" class="form-control" required>
        </div>
        <button class="btn btn-dark w-100">Đăng nhập</button>
      </form>

      <hr class="my-3">
      <div class="small text-muted">
        <b>Tài khoản demo:</b><br>
        Quản lý: <code>admin / admin123</code><br>
        Lễ tân: <code>letan1 / 123456</code> · Kế toán: <code>ketoan1 / 123456</code>
      </div>
    </div>
  </div>
</body>
</html>

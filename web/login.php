<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = post_str('username', '') ?? '';
    $password = post_str('password', '') ?? '';
    try {
        $user = db_query(
            'SELECT MaNV, HoTen, TenDangNhap, MatKhau, LaQuanTriChuoi, TrangThai, SoLanDangNhapSai, KhoaDen
             FROM NHAN_VIEN WHERE TenDangNhap = ?',
            [$username],
            true
        );

        if ($user && (int)$user['TrangThai'] === 1) {
            if (!empty($user['KhoaDen']) && strtotime((string)$user['KhoaDen']) > time()) {
                flash('Tài khoản đang tạm khóa do đăng nhập sai nhiều lần. Vui lòng thử lại sau ' . fmt_dt($user['KhoaDen']) . '.', 'danger');
            } elseif (verify_and_upgrade_password((int)$user['MaNV'], $password, (string)$user['MatKhau'])) {
                db_exec('UPDATE NHAN_VIEN SET SoLanDangNhapSai = 0, KhoaDen = NULL WHERE MaNV = ?', [(int)$user['MaNV']]);
                session_regenerate_id(true);
                $_SESSION['user_id']        = (int)$user['MaNV'];
                $_SESSION['name']           = $user['HoTen'];
                $_SESSION['username']       = $user['TenDangNhap'];
                $_SESSION['is_chain_admin'] = (int)$user['LaQuanTriChuoi'] === 1;
                $_SESSION['last_activity']  = time();

                if ($_SESSION['is_chain_admin']) {
                    $_SESSION['active_hotel_id'] = 0; // Mặc định Toàn chuỗi
                    $_SESSION['role']            = 'QuanTriChuoi';
                } else {
                    $firstHotel = db_query(
                        'SELECT MaKS, VaiTro FROM NHAN_VIEN_KHACH_SAN WHERE MaNV = ? ORDER BY MaKS LIMIT 1',
                        [(int)$user['MaNV']],
                        true
                    );
                    if (!$firstHotel) {
                        session_destroy();
                        flash('Tài khoản chưa được phân công vào khách sạn nào.', 'danger');
                        redirect('login.php');
                    }
                    $_SESSION['active_hotel_id'] = (int)$firstHotel['MaKS'];
                    $_SESSION['role']            = (string)$firstHotel['VaiTro'];
                }

                flash('Xin chào ' . $user['HoTen'] . '!', 'success');
                $next = safe_internal_next(get_str('next'));
                redirect($next);
            } else {
                $fails = (int)$user['SoLanDangNhapSai'] + 1;
                if ($fails >= MAX_LOGIN_FAILS) {
                    $lockUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCK_MIN * 60);
                    db_exec('UPDATE NHAN_VIEN SET SoLanDangNhapSai = ?, KhoaDen = ? WHERE MaNV = ?', [$fails, $lockUntil, (int)$user['MaNV']]);
                    flash('Sai mật khẩu ' . MAX_LOGIN_FAILS . ' lần liên tiếp. Tài khoản đã bị tạm khóa ' . LOGIN_LOCK_MIN . ' phút.', 'danger');
                } else {
                    db_exec('UPDATE NHAN_VIEN SET SoLanDangNhapSai = ? WHERE MaNV = ?', [$fails, (int)$user['MaNV']]);
                    flash('Sai tên đăng nhập hoặc mật khẩu.', 'danger');
                }
            }
        } else {
            flash('Sai tên đăng nhập hoặc mật khẩu.', 'danger');
        }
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
  <title>Đăng nhập · HotelDB</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="login-bg d-flex align-items-center justify-content-center p-3">
  <div class="card shadow-lg" style="width: 100%; max-width: 410px;">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <i class="bi bi-building display-5 text-warning"></i>
        <h4 class="fw-bold mt-2 mb-0">HotelDB Chain</h4>
        <div class="text-muted small">Hệ thống quản lý chuỗi khách sạn</div>
      </div>

      <?php foreach (pop_flashes() as [$cat, $msg]): ?>
        <div class="alert alert-<?= e($cat) ?> py-2 small"><?= e($msg) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <?= csrf_field() ?>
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

      <?php
      $hostOnly = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
      $remoteIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
      $isProxied = !empty($_SERVER['HTTP_CF_CONNECTING_IP'])
          || !empty($_SERVER['HTTP_X_FORWARDED_FOR'])
          || !empty($_SERVER['HTTP_X_FORWARDED_HOST']);
      $showDevAccounts = (APP_ENV !== 'prod')
          && !$isProxied
          && in_array($hostOnly, ['localhost', '127.0.0.1', '[::1]'], true)
          && in_array($remoteIp, ['127.0.0.1', '::1'], true);
      ?>
      <?php if ($showDevAccounts): ?>
      <hr class="my-3">
      <div class="small text-muted">
        <b>Tài khoản môi trường dev:</b><br>
        Quản trị chuỗi: <code>admin / admin123</code><br>
        Quản lý KS HN: <code>ql_hn / 123456</code> · Lễ tân HN: <code>letan1 / 123456</code><br>
        Kế toán: <code>ketoan1 / 123456</code> · Buồng phòng: <code>buong1 / 123456</code>
      </div>
      <?php endif; ?>

      <div class="text-center mt-3">
        <a href="online/index.php" class="small text-decoration-none"><i class="bi bi-globe2"></i> Đặt phòng trực tuyến</a>
      </div>
    </div>
  </div>
</body>
</html>

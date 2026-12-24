<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

define('APP_ENV', getenv('APP_ENV') ?: 'dev');
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'hotel_db');
define('DB_USER', getenv('DB_USER') ?: 'hotel_app');

$_envPass = getenv('DB_PASSWORD');
if ($_envPass === false && APP_ENV === 'prod') {
    http_response_code(500);
    exit('Thiếu cấu hình biến môi trường DB_PASSWORD.');
}
define('DB_PASS', $_envPass !== false ? $_envPass : 'Hotel@123');

define('PAGE_SIZE', 20);
define('SESSION_TIMEOUT_SEC', 1800); // 30 phút không hoạt động
define('MAX_LOGIN_FAILS', 5);
define('LOGIN_LOCK_MIN', 15);
define('LOG_DIR', dirname(__DIR__) . '/logs');

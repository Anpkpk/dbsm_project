<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'hotel_db');
define('DB_USER', getenv('DB_USER') ?: 'hotel_app');
define('DB_PASS', getenv('DB_PASSWORD') ?: 'Hotel@123');
define('PAGE_SIZE', 20);

-- =====================================================================
--  ĐỒ ÁN CUỐI KỲ - HỆ QUẢN TRỊ CƠ SỞ DỮ LIỆU
--  Đề tài : HỆ THỐNG QUẢN LÝ CHUỖI KHÁCH SẠN  (MariaDB 10.11+)
--  File   : 00_setup_user.sql
--  Mục đích: Tạo database + tài khoản ứng dụng. CHẠY 1 LẦN BẰNG ROOT:
--      sudo mariadb < database/00_setup_user.sql
--   hoặc mariadb -u root -p < database/00_setup_user.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS hotel_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Tài khoản ứng dụng (khuyến nghị đổi mật khẩu qua biến môi trường khi triển khai thật)
CREATE USER IF NOT EXISTS 'hotel_app'@'localhost' IDENTIFIED BY 'Hotel@123';

-- Toàn quyền trên hotel_db (bảng, view, procedure, trigger, event)
GRANT ALL PRIVILEGES ON hotel_db.* TO 'hotel_app'@'localhost' WITH GRANT OPTION;
GRANT CREATE USER ON *.* TO 'hotel_app'@'localhost';

-- Bật Event Scheduler để tự động hủy No-show & nhả phòng giữ trực tuyến hết hạn
SET GLOBAL event_scheduler = ON;

FLUSH PRIVILEGES;

SELECT 'Da tao database hotel_db, user hotel_app va bat event_scheduler' AS KetQua;

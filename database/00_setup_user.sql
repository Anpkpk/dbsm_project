-- =====================================================================
--  ĐỒ ÁN CUỐI KỲ - HỆ QUẢN TRỊ CƠ SỞ DỮ LIỆU
--  Đề tài : QUẢN LÝ KHÁCH SẠN  (MariaDB)
--  File   : 00_setup_user.sql
--  Mục đích: Tạo database + tài khoản ứng dụng. CHẠY 1 LẦN BẰNG ROOT:
--      sudo mariadb < database/00_setup_user.sql
--   hoặc mariadb -u root -p < database/00_setup_user.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS hotel_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Tài khoản mà web + các script cài đặt sử dụng
CREATE USER IF NOT EXISTS 'hotel_app'@'localhost' IDENTIFIED BY 'Hotel@123';

-- Toàn quyền trên hotel_db (bảng, view, procedure, trigger, event)
-- WITH GRANT OPTION + CREATE USER để hotel_app tự tạo ROLE/USER phân quyền (file 06)
GRANT ALL PRIVILEGES ON hotel_db.* TO 'hotel_app'@'localhost' WITH GRANT OPTION;
GRANT CREATE USER ON *.* TO 'hotel_app'@'localhost';

FLUSH PRIVILEGES;

SELECT 'Da tao database hotel_db va user hotel_app' AS KetQua;

-- =====================================================================
--  File 07_admin_checks.sql : KIỂM TRA PHÂN QUYỀN (CHẠY BẰNG ROOT)
--  Tách từ 07_test_queries.sql để sửa lỗi L4.
--  Chạy: sudo mariadb < database/07_admin_checks.sql
-- =====================================================================
SHOW VARIABLES LIKE 'event_scheduler';
SHOW GRANTS FOR role_quanly;
SHOW GRANTS FOR role_letan;
SHOW GRANTS FOR role_ketoan;
SHOW GRANTS FOR role_buongphong;
SHOW GRANTS FOR 'letan_hotel'@'localhost';
SHOW GRANTS FOR 'ketoan_hotel'@'localhost';
SHOW GRANTS FOR 'buongphong_hotel'@'localhost';


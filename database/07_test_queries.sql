-- =====================================================================
--  File 07_test_queries.sql : TRUY VẤN MẪU & KỊCH BẢN KIỂM THỬ DBMS
--  Chạy: mariadb -u hotel_app -pHotel@123 hotel_db < database/07_test_queries.sql
-- =====================================================================
USE hotel_db;

-- 1. Thống kê tổng quan số lượng bản ghi các bảng
SELECT 'LOAI_PHONG' AS Bang, COUNT(*) AS SoDong FROM LOAI_PHONG
UNION ALL SELECT 'PHONG', COUNT(*) FROM PHONG
UNION ALL SELECT 'KHACH_HANG', COUNT(*) FROM KHACH_HANG
UNION ALL SELECT 'NHAN_VIEN', COUNT(*) FROM NHAN_VIEN
UNION ALL SELECT 'DICH_VU', COUNT(*) FROM DICH_VU
UNION ALL SELECT 'DAT_PHONG', COUNT(*) FROM DAT_PHONG
UNION ALL SELECT 'CHI_TIET_DAT_PHONG', COUNT(*) FROM CHI_TIET_DAT_PHONG
UNION ALL SELECT 'SU_DUNG_DICH_VU', COUNT(*) FROM SU_DUNG_DICH_VU
UNION ALL SELECT 'HOA_DON', COUNT(*) FROM HOA_DON
UNION ALL SELECT 'NHAT_KY_HE_THONG', COUNT(*) FROM NHAT_KY_HE_THONG
UNION ALL SELECT 'LICH_SU_GIA', COUNT(*) FROM LICH_SU_GIA;

-- 2. Kiểm thử thủ tục tìm phòng trống 3 ngày tới
CALL sp_tim_phong_trong(CURDATE() + INTERVAL 1 DAY, CURDATE() + INTERVAL 4 DAY, NULL);

-- 3. Kiểm thử thủ tục doanh thu 12 tháng năm hiện tại (CTE đệ quy)
CALL sp_doanh_thu_theo_thang(YEAR(CURDATE()));

-- 4. Kiểm thử thủ tục công suất phòng tháng hiện tại
CALL sp_cong_suat_phong(DATE_FORMAT(CURDATE(), '%Y-%m-01'), CURDATE() + INTERVAL 1 DAY);

-- 5. Top 5 khách hàng chi tiêu cao nhất (View + Function)
SELECT MaKH, HoTen, SoLanLuuTru, TongChiTieu, fn_hang_khach_hang(MaKH) AS Hang
FROM v_khach_hang_thong_ke
ORDER BY TongChiTieu DESC
LIMIT 5;

-- 6. Kiểm thử EXPLAIN tối ưu hóa truy vấn với INDEX
EXPLAIN SELECT * FROM DAT_PHONG WHERE TrangThai = 'DaNhan';
EXPLAIN SELECT * FROM HOA_DON WHERE NgayLap >= DATE_FORMAT(CURDATE(), '%Y-%m-01');

-- 7. Kiểm tra phân quyền ROLE
SHOW GRANTS FOR role_letan;
SHOW GRANTS FOR role_ketoan;

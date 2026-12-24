-- =====================================================================
--  File 07_test_queries.sql : KIỂM THỬ DBMS (chạy bằng user hotel_app)
--  Sửa lỗi L4: đã tách phần SHOW GRANTS sang 07_admin_checks.sql (chạy root)
--  Chạy: mariadb -u hotel_app -pHotel@123 hotel_db < database/07_test_queries.sql
-- =====================================================================
USE hotel_db;

-- 1. Thống kê số lượng bản ghi các bảng chính
SELECT 'KHACH_SAN' AS Bang, COUNT(*) AS SoDong FROM KHACH_SAN
UNION ALL SELECT 'LOAI_PHONG', COUNT(*) FROM LOAI_PHONG
UNION ALL SELECT 'KHACH_SAN_LOAI_PHONG', COUNT(*) FROM KHACH_SAN_LOAI_PHONG
UNION ALL SELECT 'PHONG', COUNT(*) FROM PHONG
UNION ALL SELECT 'KHACH_HANG', COUNT(*) FROM KHACH_HANG
UNION ALL SELECT 'NHAN_VIEN', COUNT(*) FROM NHAN_VIEN
UNION ALL SELECT 'NHAN_VIEN_KHACH_SAN', COUNT(*) FROM NHAN_VIEN_KHACH_SAN
UNION ALL SELECT 'DICH_VU', COUNT(*) FROM DICH_VU
UNION ALL SELECT 'KHACH_SAN_DICH_VU', COUNT(*) FROM KHACH_SAN_DICH_VU
UNION ALL SELECT 'DAT_PHONG', COUNT(*) FROM DAT_PHONG
UNION ALL SELECT 'CHI_TIET_DAT_PHONG', COUNT(*) FROM CHI_TIET_DAT_PHONG
UNION ALL SELECT 'PHONG_DEM', COUNT(*) FROM PHONG_DEM
UNION ALL SELECT 'SU_DUNG_DICH_VU', COUNT(*) FROM SU_DUNG_DICH_VU
UNION ALL SELECT 'HOA_DON', COUNT(*) FROM HOA_DON
UNION ALL SELECT 'THANH_TOAN', COUNT(*) FROM THANH_TOAN
UNION ALL SELECT 'CONG_VIEC_BUONG_PHONG', COUNT(*) FROM CONG_VIEC_BUONG_PHONG
UNION ALL SELECT 'LICH_BAO_TRI', COUNT(*) FROM LICH_BAO_TRI
UNION ALL SELECT 'NHAT_KY_HE_THONG', COUNT(*) FROM NHAT_KY_HE_THONG
UNION ALL SELECT 'LICH_SU_GIA', COUNT(*) FROM LICH_SU_GIA;

-- 2. Kiểm tra tính giá động fn_gia_dem (thường / cuối tuần / mùa / lễ)
SELECT 'Thường' AS Loai, fn_gia_dem(1, 'DLX', '2026-10-06') AS Gia
UNION ALL SELECT 'Cuối tuần', fn_gia_dem(1, 'DLX', '2026-10-10')
UNION ALL SELECT 'Ngày lễ 02/09', fn_gia_dem(1, 'DLX', '2026-09-02')
UNION ALL SELECT 'Mùa hè ĐN', fn_gia_dem(2, 'DLX', '2026-07-15');

-- 3. Tìm phòng trống 3 ngày tới tại KS 1 (Hà Nội)
CALL sp_tim_phong_trong(1, CURDATE() + INTERVAL 1 DAY, CURDATE() + INTERVAL 4 DAY, NULL);

-- 4. Doanh thu 12 tháng toàn chuỗi (CTE đệ quy)
CALL sp_doanh_thu_theo_thang(0, YEAR(CURDATE()));

-- 5. Công suất phòng, ADR, RevPAR tháng hiện tại
CALL sp_cong_suat_phong(1, DATE_FORMAT(CURDATE(), '%Y-%m-01'), CURDATE() + INTERVAL 1 DAY);

-- 6. So sánh KPI giữa 3 khách sạn
CALL sp_bao_cao_kpi_chuoi(DATE_FORMAT(CURDATE(), '%Y-%m-01'), CURDATE() + INTERVAL 1 DAY);

-- 7. Top 5 khách hàng chi tiêu cao nhất
SELECT MaKH, HoTen, SoLanLuuTru, TongChiTieu, fn_hang_khach_hang(MaKH) AS Hang
FROM v_khach_hang_thong_ke
ORDER BY TongChiTieu DESC
LIMIT 5;

-- 8. Kiểm tra tính toàn vẹn: không có 2 phiếu trùng đêm trong PHONG_DEM
SELECT COUNT(*) AS LoiTrungPhongDem
FROM (
    SELECT PhongID, Ngay, COUNT(*) AS c FROM PHONG_DEM GROUP BY PhongID, Ngay HAVING c > 1
) x;

-- 9. EXPLAIN tối ưu hóa truy vấn với INDEX
EXPLAIN SELECT * FROM DAT_PHONG WHERE MaKS = 1 AND TrangThai = 'DaNhan';
EXPLAIN SELECT * FROM PHONG_DEM WHERE PhongID = 1 AND Ngay >= CURDATE();
EXPLAIN SELECT * FROM HOA_DON WHERE MaKS = 1 AND NgayLap >= DATE_FORMAT(CURDATE(), '%Y-%m-01');

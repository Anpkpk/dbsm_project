-- =====================================================================
--  File 06_security.sql : PHÂN QUYỀN BẰNG ROLE (MariaDB >= 10.0.5)
--  Chạy bằng user hotel_app (đã có CREATE USER + GRANT OPTION)
-- =====================================================================
USE hotel_db;

-- ---------- Tạo vai trò ----------
CREATE ROLE IF NOT EXISTS role_quanly;
CREATE ROLE IF NOT EXISTS role_letan;
CREATE ROLE IF NOT EXISTS role_ketoan;

-- ---------- Quản lý: toàn quyền dữ liệu ----------
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW ON hotel_db.* TO role_quanly;

-- ---------- Lễ tân: xem phòng, quản lý khách / đặt phòng / dịch vụ ----------
GRANT SELECT ON hotel_db.LOAI_PHONG          TO role_letan;
GRANT SELECT, UPDATE (TrangThai, GhiChu) ON hotel_db.PHONG TO role_letan;
GRANT SELECT, INSERT, UPDATE ON hotel_db.KHACH_HANG         TO role_letan;
GRANT SELECT, INSERT, UPDATE ON hotel_db.DAT_PHONG          TO role_letan;
GRANT SELECT, INSERT, DELETE ON hotel_db.CHI_TIET_DAT_PHONG TO role_letan;
GRANT SELECT, INSERT         ON hotel_db.SU_DUNG_DICH_VU    TO role_letan;
GRANT SELECT                 ON hotel_db.DICH_VU            TO role_letan;
GRANT SELECT                 ON hotel_db.HOA_DON            TO role_letan;
GRANT SELECT ON hotel_db.v_phong_chi_tiet     TO role_letan;
GRANT SELECT ON hotel_db.v_dat_phong_tong_hop TO role_letan;
GRANT SELECT ON hotel_db.v_hoa_don_chi_tiet   TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_tim_phong_trong TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_tao_dat_phong   TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_check_in        TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_them_dich_vu    TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_check_out       TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_huy_dat_phong   TO role_letan;

-- ---------- Kế toán: chỉ đọc số liệu tài chính & báo cáo ----------
GRANT SELECT ON hotel_db.HOA_DON                TO role_ketoan;
GRANT SELECT ON hotel_db.DICH_VU                TO role_ketoan;
GRANT SELECT ON hotel_db.SU_DUNG_DICH_VU        TO role_ketoan;
GRANT SELECT ON hotel_db.v_hoa_don_chi_tiet     TO role_ketoan;
GRANT SELECT ON hotel_db.v_doanh_thu_thang      TO role_ketoan;
GRANT SELECT ON hotel_db.v_doanh_thu_loai_phong TO role_ketoan;
GRANT SELECT ON hotel_db.v_dich_vu_thong_ke     TO role_ketoan;
GRANT SELECT ON hotel_db.v_khach_hang_thong_ke  TO role_ketoan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_doanh_thu_theo_thang TO role_ketoan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_cong_suat_phong      TO role_ketoan;

-- ---------- Tài khoản CSDL minh họa ----------
CREATE USER IF NOT EXISTS 'ql_hotel'@'localhost'     IDENTIFIED BY 'QuanLy@123';
CREATE USER IF NOT EXISTS 'letan_hotel'@'localhost'  IDENTIFIED BY 'LeTan@123';
CREATE USER IF NOT EXISTS 'ketoan_hotel'@'localhost' IDENTIFIED BY 'KeToan@123';

GRANT role_quanly TO 'ql_hotel'@'localhost';
GRANT role_letan  TO 'letan_hotel'@'localhost';
GRANT role_ketoan TO 'ketoan_hotel'@'localhost';

-- Mỗi user sau khi đăng nhập chạy:  SET ROLE role_xxx;
-- hoặc đặt mặc định 1 lần:          SET DEFAULT ROLE role_xxx;
-- Kiểm tra quyền:  SHOW GRANTS FOR role_letan;

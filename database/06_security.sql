-- =====================================================================
--  File 06_security.sql : PHÂN QUYỀN BẰNG ROLE (MariaDB 10.11+)
--  Sửa lỗi L5: thêm SET DEFAULT ROLE cho từng tài khoản CSDL
-- =====================================================================
USE hotel_db;

CREATE ROLE IF NOT EXISTS role_quanly;
CREATE ROLE IF NOT EXISTS role_letan;
CREATE ROLE IF NOT EXISTS role_ketoan;
CREATE ROLE IF NOT EXISTS role_buongphong;

-- ---------- Quản lý: toàn quyền dữ liệu ----------
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW ON hotel_db.* TO role_quanly;

-- ---------- Lễ tân ----------
GRANT SELECT ON hotel_db.KHACH_SAN            TO role_letan;
GRANT SELECT ON hotel_db.LOAI_PHONG           TO role_letan;
GRANT SELECT ON hotel_db.KHACH_SAN_LOAI_PHONG TO role_letan;
GRANT SELECT ON hotel_db.GIA_THEO_MUA         TO role_letan;
GRANT SELECT ON hotel_db.GIA_CUOI_TUAN        TO role_letan;
GRANT SELECT ON hotel_db.NGAY_LE              TO role_letan;
GRANT SELECT ON hotel_db.CHINH_SACH           TO role_letan;
GRANT SELECT ON hotel_db.KHUYEN_MAI           TO role_letan;
GRANT SELECT, UPDATE (TrangThai, GhiChu) ON hotel_db.PHONG TO role_letan;
GRANT SELECT, INSERT, UPDATE ON hotel_db.KHACH_HANG         TO role_letan;
GRANT SELECT, INSERT, UPDATE ON hotel_db.DAT_PHONG          TO role_letan;
GRANT SELECT, INSERT, DELETE ON hotel_db.CHI_TIET_DAT_PHONG TO role_letan;
GRANT SELECT, INSERT, DELETE ON hotel_db.PHONG_DEM          TO role_letan;
GRANT SELECT, INSERT, UPDATE, DELETE ON hotel_db.KHACH_LUU_TRU TO role_letan;
GRANT SELECT, INSERT         ON hotel_db.SU_DUNG_DICH_VU    TO role_letan;
GRANT SELECT                 ON hotel_db.DICH_VU            TO role_letan;
GRANT SELECT                 ON hotel_db.KHACH_SAN_DICH_VU  TO role_letan;
GRANT SELECT                 ON hotel_db.HOA_DON            TO role_letan;
GRANT SELECT, INSERT         ON hotel_db.THANH_TOAN         TO role_letan;
GRANT SELECT, INSERT, UPDATE ON hotel_db.CONG_VIEC_BUONG_PHONG TO role_letan;
GRANT SELECT                 ON hotel_db.LICH_BAO_TRI       TO role_letan;
GRANT SELECT ON hotel_db.v_phong_chi_tiet       TO role_letan;
GRANT SELECT ON hotel_db.v_dat_phong_tong_hop   TO role_letan;
GRANT SELECT ON hotel_db.v_hoa_don_chi_tiet     TO role_letan;
GRANT SELECT ON hotel_db.v_buong_phong_chi_tiet TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_tim_phong_trong     TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_tao_dat_phong       TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_doi_ngay            TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_doi_phong           TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_check_in            TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_them_dich_vu        TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_ghi_nhan_thanh_toan TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_check_out           TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_huy_dat_phong       TO role_letan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_hoan_thanh_don_phong TO role_letan;

-- ---------- Kế toán ----------
GRANT SELECT ON hotel_db.KHACH_SAN              TO role_ketoan;
GRANT SELECT ON hotel_db.HOA_DON                TO role_ketoan;
GRANT SELECT ON hotel_db.THANH_TOAN             TO role_ketoan;
GRANT SELECT ON hotel_db.DICH_VU                TO role_ketoan;
GRANT SELECT ON hotel_db.SU_DUNG_DICH_VU        TO role_ketoan;
GRANT SELECT ON hotel_db.v_hoa_don_chi_tiet     TO role_ketoan;
GRANT SELECT ON hotel_db.v_doanh_thu_thang      TO role_ketoan;
GRANT SELECT ON hotel_db.v_doanh_thu_khach_san  TO role_ketoan;
GRANT SELECT ON hotel_db.v_doanh_thu_loai_phong TO role_ketoan;
GRANT SELECT ON hotel_db.v_dich_vu_thong_ke     TO role_ketoan;
GRANT SELECT ON hotel_db.v_khach_hang_thong_ke  TO role_ketoan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_doanh_thu_theo_thang TO role_ketoan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_cong_suat_phong      TO role_ketoan;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_bao_cao_kpi_chuoi    TO role_ketoan;

-- ---------- Buồng phòng ----------
GRANT SELECT ON hotel_db.PHONG                  TO role_buongphong;
GRANT SELECT ON hotel_db.v_buong_phong_chi_tiet TO role_buongphong;
GRANT SELECT, UPDATE ON hotel_db.CONG_VIEC_BUONG_PHONG TO role_buongphong;
GRANT EXECUTE ON PROCEDURE hotel_db.sp_hoan_thanh_don_phong TO role_buongphong;

-- ---------- Tài khoản CSDL minh họa (Sửa L5: SET DEFAULT ROLE) ----------
CREATE USER IF NOT EXISTS 'ql_hotel'@'localhost'         IDENTIFIED BY 'QuanLy@123';
CREATE USER IF NOT EXISTS 'letan_hotel'@'localhost'      IDENTIFIED BY 'LeTan@123';
CREATE USER IF NOT EXISTS 'ketoan_hotel'@'localhost'     IDENTIFIED BY 'KeToan@123';
CREATE USER IF NOT EXISTS 'buongphong_hotel'@'localhost' IDENTIFIED BY 'BuongPhong@123';

GRANT role_quanly     TO 'ql_hotel'@'localhost';
GRANT role_letan      TO 'letan_hotel'@'localhost';
GRANT role_ketoan     TO 'ketoan_hotel'@'localhost';
GRANT role_buongphong TO 'buongphong_hotel'@'localhost';

SET DEFAULT ROLE role_quanly     FOR 'ql_hotel'@'localhost';
SET DEFAULT ROLE role_letan      FOR 'letan_hotel'@'localhost';
SET DEFAULT ROLE role_ketoan     FOR 'ketoan_hotel'@'localhost';
SET DEFAULT ROLE role_buongphong FOR 'buongphong_hotel'@'localhost';

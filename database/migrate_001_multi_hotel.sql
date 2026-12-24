-- =====================================================================
--  File migrate_001_multi_hotel.sql
--  Chuyển đổi dữ liệu từ CSDL cũ (1 khách sạn, 11 bảng) sang
--  CSDL chuỗi khách sạn (đa khách sạn, có PHONG_DEM & THANH_TOAN).
--
--  QUAN TRỌNG:
--    1. Sao lưu trước khi chạy: bash database/backup.sh
--    2. Chạy trên bản CSDL cũ:
--       mariadb -u hotel_app -pHotel@123 hotel_db < database/migrate_001_multi_hotel.sql
--    3. Script đối chiếu số dòng & tổng doanh thu trước/sau khi chuyển.
-- =====================================================================
USE hotel_db;

-- Lưu thống kê TRƯỚC khi nâng cấp
SELECT '=== THONG KE TRUOC MIGRATION ===' AS Buoc;
SELECT
    (SELECT COUNT(*) FROM PHONG)               AS SoPhong_Truoc,
    (SELECT COUNT(*) FROM KHACH_HANG)          AS SoKH_Truoc,
    (SELECT COUNT(*) FROM NHAN_VIEN)           AS SoNV_Truoc,
    (SELECT COUNT(*) FROM DAT_PHONG)           AS SoDP_Truoc,
    (SELECT COUNT(*) FROM HOA_DON)             AS SoHD_Truoc,
    (SELECT IFNULL(SUM(TongTien), 0) FROM HOA_DON) AS TongDoanhThu_Truoc;

SET FOREIGN_KEY_CHECKS = 0;

-- Sao lưu tạm các bảng cũ (trong cùng DB) để migrate an toàn & đối chiếu
DROP TABLE IF EXISTS _bak_LOAI_PHONG, _bak_PHONG, _bak_KHACH_HANG, _bak_NHAN_VIEN,
    _bak_DICH_VU, _bak_DAT_PHONG, _bak_CHI_TIET_DAT_PHONG, _bak_SU_DUNG_DICH_VU,
    _bak_HOA_DON, _bak_NHAT_KY_HE_THONG, _bak_LICH_SU_GIA;

CREATE TABLE _bak_LOAI_PHONG         AS SELECT * FROM LOAI_PHONG;
CREATE TABLE _bak_PHONG              AS SELECT * FROM PHONG;
CREATE TABLE _bak_KHACH_HANG         AS SELECT * FROM KHACH_HANG;
CREATE TABLE _bak_NHAN_VIEN          AS SELECT * FROM NHAN_VIEN;
CREATE TABLE _bak_DICH_VU            AS SELECT * FROM DICH_VU;
CREATE TABLE _bak_DAT_PHONG          AS SELECT * FROM DAT_PHONG;
CREATE TABLE _bak_CHI_TIET_DAT_PHONG AS SELECT * FROM CHI_TIET_DAT_PHONG;
CREATE TABLE _bak_SU_DUNG_DICH_VU    AS SELECT * FROM SU_DUNG_DICH_VU;
CREATE TABLE _bak_HOA_DON            AS SELECT * FROM HOA_DON;
CREATE TABLE _bak_NHAT_KY_HE_THONG   AS SELECT * FROM NHAT_KY_HE_THONG;
CREATE TABLE _bak_LICH_SU_GIA        AS SELECT * FROM LICH_SU_GIA;

SET FOREIGN_KEY_CHECKS = 1;

-- Tạo lược đồ mới (source 01_schema.sql trước khi nạp dữ liệu chuyển đổi)
SOURCE 01_schema.sql;

SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

-- 1) Tạo khách sạn mặc định số 1 từ hệ thống cũ
INSERT INTO KHACH_SAN (MaKS, MaCode, TenKS, DiaChi, ThanhPho, SDT, Email, HangSao, TrangThai)
VALUES (1, 'HN01', 'Khách sạn HotelDB Hà Nội (Cơ sở gốc)', '123 Tràng Tiền, Hoàn Kiếm', 'Hà Nội',
        '02438000001', 'hanoi@hoteldb.vn', 4, 'HoatDong');

-- 2) Chính sách mặc định cho KS #1 (VAT=0, PhiDichVu=0 để giữ nguyên tổng doanh thu cũ!)
INSERT INTO CHINH_SACH (MaKS, ThueVAT, PhiDichVu, GhiChu)
VALUES (1, 0.00, 0.00, 'Migrated from legacy single-hotel system');

-- 3) LOAI_PHONG & KHACH_SAN_LOAI_PHONG
INSERT INTO LOAI_PHONG (MaLoai, TenLoai, GiaNgay, SucChua, DienTich, MoTa)
SELECT MaLoai, TenLoai, GiaNgay, SucChua, DienTich, MoTa FROM _bak_LOAI_PHONG;

INSERT INTO KHACH_SAN_LOAI_PHONG (MaKS, MaLoai, GiaCoBan, TrangThai)
SELECT 1, MaLoai, GiaNgay, 1 FROM _bak_LOAI_PHONG;

-- 4) PHONG (gán MaKS = 1, SoPhong = MaPhong cũ)
INSERT INTO PHONG (MaKS, SoPhong, Tang, MaLoai, TrangThai, GhiChu)
SELECT 1, MaPhong, Tang, MaLoai, TrangThai, GhiChu FROM _bak_PHONG
ORDER BY Tang, MaPhong;

-- 5) KHACH_HANG (giữ nguyên MaKH)
INSERT INTO KHACH_HANG (MaKH, HoTen, GioiTinh, NgaySinh, CCCD, SDT, Email, DiaChi, QuocTich, NgayTao)
SELECT MaKH, HoTen, GioiTinh, NgaySinh, CCCD, SDT, Email, DiaChi, QuocTich, NgayTao
FROM _bak_KHACH_HANG;

-- 6) NHAN_VIEN + NHAN_VIEN_KHACH_SAN (admin thành quản trị chuỗi)
INSERT INTO NHAN_VIEN (MaNV, HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam,
                       TenDangNhap, MatKhau, LaQuanTriChuoi, TrangThai)
SELECT MaNV, HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam,
       TenDangNhap, MatKhau,
       IF(TenDangNhap = 'admin' OR VaiTro = 'QuanLy', 1, 0),
       TrangThai
FROM _bak_NHAN_VIEN;

INSERT INTO NHAN_VIEN_KHACH_SAN (MaNV, MaKS, VaiTro)
SELECT MaNV, 1,
       CASE VaiTro
           WHEN 'QuanLy' THEN 'QuanLyKS'
           WHEN 'LeTan'  THEN 'LeTan'
           WHEN 'KeToan' THEN 'KeToan'
           ELSE 'LeTan'
       END
FROM _bak_NHAN_VIEN;

-- 7) DICH_VU + KHACH_SAN_DICH_VU
INSERT INTO DICH_VU (MaDV, TenDV, DonGia, DonViTinh, TrangThai)
SELECT MaDV, TenDV, DonGia, DonViTinh, TrangThai FROM _bak_DICH_VU;

INSERT INTO KHACH_SAN_DICH_VU (MaKS, MaDV, DonGia, TrangThai)
SELECT 1, MaDV, DonGia, TrangThai FROM _bak_DICH_VU;

-- 8) DAT_PHONG (giữ nguyên MaDP, sinh MaPhieu duy nhất)
INSERT INTO DAT_PHONG (MaDP, MaPhieu, MaKS, MaKH, MaNV, Nguon, NgayDat, NgayNhan, NgayTra,
                       SoNguoi, TienCoc, TrangThai, ThoiGianCheckIn, ThoiGianCheckOut, GhiChu)
SELECT MaDP,
       CONCAT('HN01-', DATE_FORMAT(NgayDat, '%y%m%d'), '-', LPAD(MaDP, 4, '0')),
       1, MaKH, MaNV, 'TaiQuay', NgayDat, NgayNhan, NgayTra,
       SoNguoi, TienCoc, TrangThai, ThoiGianCheckIn, ThoiGianCheckOut, GhiChu
FROM _bak_DAT_PHONG;

-- 9) CHI_TIET_DAT_PHONG (map MaPhong cũ -> PhongID mới)
INSERT INTO CHI_TIET_DAT_PHONG (MaDP, PhongID, DonGia)
SELECT ct.MaDP, p.PhongID, ct.DonGia
FROM _bak_CHI_TIET_DAT_PHONG ct
JOIN PHONG p ON p.MaKS = 1 AND p.SoPhong = ct.MaPhong;

-- 10) Sinh PHONG_DEM cho các phiếu đang hiệu lực (DaDat, DaNhan)
WITH RECURSIVE dem AS (
    SELECT dp.MaDP, ct.PhongID, ct.DonGia, dp.NgayNhan AS Ngay, dp.NgayTra
    FROM DAT_PHONG dp
    JOIN CHI_TIET_DAT_PHONG ct ON ct.MaDP = dp.MaDP
    WHERE dp.TrangThai IN ('DaDat', 'DaNhan')
    UNION ALL
    SELECT MaDP, PhongID, DonGia, DATE_ADD(Ngay, INTERVAL 1 DAY), NgayTra
    FROM dem
    WHERE DATE_ADD(Ngay, INTERVAL 1 DAY) < NgayTra
)
INSERT IGNORE INTO PHONG_DEM (PhongID, Ngay, MaDP, DonGia)
SELECT PhongID, Ngay, MaDP, DonGia FROM dem;

-- 11) SU_DUNG_DICH_VU
INSERT INTO SU_DUNG_DICH_VU (MaSD, MaDP, MaDV, SoLuong, DonGia, ThoiGian)
SELECT MaSD, MaDP, MaDV, SoLuong, DonGia, ThoiGian FROM _bak_SU_DUNG_DICH_VU;

-- 12) HOA_DON (giữ nguyên doanh thu bằng cách set PhuThu/PhiDichVu/VAT = 0)
INSERT INTO HOA_DON (MaHD, MaKS, SoHoaDon, MaDP, MaNV, NgayLap, SoDem,
                     TienPhong, TienDichVu, PhuThuNhanSom, PhuThuTraMuon,
                     GiamGia, PhiDichVu, ThueVAT, PhuongThucTT, TrangThai)
SELECT MaHD, 1,
       CONCAT('HD-HN01-', LPAD(MaHD, 5, '0')),
       MaDP, MaNV, NgayLap, SoDem,
       TienPhong, TienDichVu, 0, 0,
       GiamGia, 0, 0, PhuongThucTT, 'HoatDong'
FROM _bak_HOA_DON;

-- 13) Sinh THANH_TOAN tương ứng tiền cọc & tiền hóa đơn
INSERT INTO THANH_TOAN (MaKS, MaDP, Loai, SoTien, PhuongThuc, GhiChu, MaNV, ThoiGian)
SELECT 1, MaDP, 'DatCoc', TienCoc, 'TienMat', 'Migration: tiền cọc cũ', MaNV, NgayDat
FROM DAT_PHONG WHERE TienCoc > 0;

INSERT INTO THANH_TOAN (MaKS, MaDP, MaHD, Loai, SoTien, PhuongThuc, GhiChu, MaNV, ThoiGian)
SELECT 1, hd.MaDP, hd.MaHD, 'ThanhToan',
       GREATEST(0, hd.TongTien - dp.TienCoc),
       hd.PhuongThucTT, 'Migration: thanh toán hóa đơn cũ', hd.MaNV, hd.NgayLap
FROM HOA_DON hd
JOIN DAT_PHONG dp ON dp.MaDP = hd.MaDP
WHERE hd.TongTien - dp.TienCoc > 0;

-- 14) NHAT_KY_HE_THONG & LICH_SU_GIA
INSERT INTO NHAT_KY_HE_THONG (MaNK, MaKS, BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien, ThoiGian)
SELECT MaNK, 1, BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien, ThoiGian
FROM _bak_NHAT_KY_HE_THONG;

INSERT INTO LICH_SU_GIA (MaLS, MaKS, MaLoai, GiaCu, GiaMoi, NguoiSua, ThoiGian)
SELECT MaLS, 1, MaLoai, GiaCu, GiaMoi, NguoiSua, ThoiGian
FROM _bak_LICH_SU_GIA;

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;

-- Đối chiếu SAU khi chuyển đổi
SELECT '=== DOI CHIEU TRUOC / SAU MIGRATION ===' AS Buoc;
SELECT
    (SELECT COUNT(*) FROM _bak_PHONG)       AS Phong_Cu,
    (SELECT COUNT(*) FROM PHONG)            AS Phong_Moi,
    (SELECT COUNT(*) FROM _bak_KHACH_HANG)  AS KH_Cu,
    (SELECT COUNT(*) FROM KHACH_HANG)       AS KH_Moi,
    (SELECT COUNT(*) FROM _bak_NHAN_VIEN)   AS NV_Cu,
    (SELECT COUNT(*) FROM NHAN_VIEN)        AS NV_Moi,
    (SELECT COUNT(*) FROM _bak_DAT_PHONG)   AS DP_Cu,
    (SELECT COUNT(*) FROM DAT_PHONG)        AS DP_Moi,
    (SELECT COUNT(*) FROM _bak_HOA_DON)     AS HD_Cu,
    (SELECT COUNT(*) FROM HOA_DON)          AS HD_Moi,
    (SELECT IFNULL(SUM(TongTien), 0) FROM _bak_HOA_DON) AS DoanhThu_Cu,
    (SELECT IFNULL(SUM(TongTien), 0) FROM HOA_DON)      AS DoanhThu_Moi,
    IF(
        (SELECT COUNT(*) FROM _bak_PHONG) = (SELECT COUNT(*) FROM PHONG)
        AND (SELECT COUNT(*) FROM _bak_DAT_PHONG) = (SELECT COUNT(*) FROM DAT_PHONG)
        AND (SELECT COUNT(*) FROM _bak_HOA_DON) = (SELECT COUNT(*) FROM HOA_DON)
        AND (SELECT IFNULL(SUM(TongTien), 0) FROM _bak_HOA_DON) = (SELECT IFNULL(SUM(TongTien), 0) FROM HOA_DON),
        'DAT', 'KHONG DAT'
    ) AS KetQuaDoiChieu;

-- Ghi chú: sau khi kiểm tra đạt, có thể xóa các bảng _bak_* thủ công.


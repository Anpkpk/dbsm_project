-- =====================================================================
--  File 04_views_events.sql : KHUNG NHÌN (VIEW) & SỰ KIỆN (EVENT)
-- =====================================================================
USE hotel_db;

-- 1) Thông tin phòng + khách đang ở (nếu có)
CREATE OR REPLACE VIEW v_phong_chi_tiet AS
SELECT p.MaPhong, p.Tang, p.TrangThai, p.GhiChu,
       lp.MaLoai, lp.TenLoai, lp.GiaNgay, lp.SucChua, lp.DienTich,
       dp.MaDP   AS MaDPHienTai,
       kh.HoTen  AS KhachHienTai,
       dp.NgayTra AS NgayTraDuKien
FROM PHONG p
JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
LEFT JOIN CHI_TIET_DAT_PHONG ct ON ct.MaPhong = p.MaPhong
     AND ct.MaDP IN (SELECT MaDP FROM DAT_PHONG WHERE TrangThai = 'DaNhan')
LEFT JOIN DAT_PHONG  dp ON dp.MaDP = ct.MaDP
LEFT JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH;

-- 2) Tổng hợp phiếu đặt phòng
CREATE OR REPLACE VIEW v_dat_phong_tong_hop AS
SELECT dp.MaDP, dp.NgayDat, dp.NgayNhan, dp.NgayTra, dp.SoNguoi, dp.TienCoc,
       dp.TrangThai, dp.ThoiGianCheckIn, dp.ThoiGianCheckOut, dp.GhiChu,
       kh.MaKH, kh.HoTen AS TenKhach, kh.SDT, kh.CCCD,
       nv.HoTen AS TenNhanVien,
       GROUP_CONCAT(ct.MaPhong ORDER BY ct.MaPhong SEPARATOR ', ') AS DanhSachPhong,
       COUNT(ct.MaPhong) AS SoPhong,
       DATEDIFF(dp.NgayTra, dp.NgayNhan) AS SoDemDuKien,
       SUM(ct.DonGia) * DATEDIFF(dp.NgayTra, dp.NgayNhan) AS TienPhongDuKien
FROM DAT_PHONG dp
JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH
LEFT JOIN NHAN_VIEN nv ON nv.MaNV = dp.MaNV
LEFT JOIN CHI_TIET_DAT_PHONG ct ON ct.MaDP = dp.MaDP
GROUP BY dp.MaDP;

-- 3) Hóa đơn chi tiết
CREATE OR REPLACE VIEW v_hoa_don_chi_tiet AS
SELECT hd.MaHD, hd.NgayLap, hd.SoDem, hd.TienPhong, hd.TienDichVu, hd.GiamGia,
       hd.TongTien, hd.PhuongThucTT,
       dp.MaDP, dp.NgayNhan, dp.NgayTra, dp.TienCoc,
       hd.TongTien - dp.TienCoc AS ConPhaiThu,
       kh.MaKH, kh.HoTen AS TenKhach, kh.SDT, kh.CCCD, kh.DiaChi,
       nv.HoTen AS TenNhanVien
FROM HOA_DON hd
JOIN DAT_PHONG dp  ON dp.MaDP = hd.MaDP
JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH
LEFT JOIN NHAN_VIEN nv ON nv.MaNV = hd.MaNV;

-- 4) Doanh thu theo tháng
CREATE OR REPLACE VIEW v_doanh_thu_thang AS
SELECT YEAR(NgayLap) AS Nam, MONTH(NgayLap) AS Thang,
       COUNT(*) AS SoHoaDon,
       SUM(TienPhong) AS TienPhong, SUM(TienDichVu) AS TienDichVu,
       SUM(GiamGia) AS GiamGia, SUM(TongTien) AS DoanhThu
FROM HOA_DON
GROUP BY YEAR(NgayLap), MONTH(NgayLap);

-- 5) Thống kê khách hàng (số lần lưu trú, chi tiêu, hạng)
CREATE OR REPLACE VIEW v_khach_hang_thong_ke AS
SELECT kh.MaKH, kh.HoTen, kh.SDT, kh.Email, kh.QuocTich,
       COUNT(DISTINCT CASE WHEN dp.TrangThai = 'DaTra' THEN dp.MaDP END) AS SoLanLuuTru,
       IFNULL(SUM(hd.TongTien), 0) AS TongChiTieu,
       MAX(dp.NgayNhan) AS LanGanNhat,
       CASE WHEN IFNULL(SUM(hd.TongTien),0) >= 30000000 THEN 'VIP'
            WHEN IFNULL(SUM(hd.TongTien),0) >= 10000000 THEN 'Thân thiết'
            ELSE 'Thường' END AS HangKhach
FROM KHACH_HANG kh
LEFT JOIN DAT_PHONG dp ON dp.MaKH = kh.MaKH
LEFT JOIN HOA_DON  hd ON hd.MaDP = dp.MaDP
GROUP BY kh.MaKH, kh.HoTen, kh.SDT, kh.Email, kh.QuocTich;

-- 6) Mức độ sử dụng dịch vụ
CREATE OR REPLACE VIEW v_dich_vu_thong_ke AS
SELECT dv.MaDV, dv.TenDV, dv.DonViTinh, dv.DonGia,
       COUNT(sd.MaSD) AS SoLanSuDung,
       IFNULL(SUM(sd.SoLuong), 0) AS TongSoLuong,
       IFNULL(SUM(sd.ThanhTien), 0) AS DoanhThu
FROM DICH_VU dv
LEFT JOIN SU_DUNG_DICH_VU sd ON sd.MaDV = dv.MaDV
GROUP BY dv.MaDV, dv.TenDV, dv.DonViTinh, dv.DonGia;

-- 7) Doanh thu tiền phòng theo loại phòng (phiếu đã trả)
CREATE OR REPLACE VIEW v_doanh_thu_loai_phong AS
SELECT lp.MaLoai, lp.TenLoai,
       COUNT(DISTINCT dp.MaDP) AS SoLuotThue,
       IFNULL(SUM(ct.DonGia * GREATEST(1, DATEDIFF(DATE(dp.ThoiGianCheckOut), DATE(dp.ThoiGianCheckIn)))), 0) AS DoanhThuPhong
FROM LOAI_PHONG lp
LEFT JOIN PHONG p ON p.MaLoai = lp.MaLoai
LEFT JOIN CHI_TIET_DAT_PHONG ct ON ct.MaPhong = p.MaPhong
LEFT JOIN DAT_PHONG dp ON dp.MaDP = ct.MaDP AND dp.TrangThai = 'DaTra'
GROUP BY lp.MaLoai, lp.TenLoai;

-- ---------------------------------------------------------------------
-- EVENT: mỗi ngày tự động hủy các phiếu "No-show"
--        (quá ngày nhận phòng mà chưa check-in)
-- Bật event scheduler (cần quyền root):  SET GLOBAL event_scheduler = ON;
-- ---------------------------------------------------------------------
DROP EVENT IF EXISTS ev_huy_dat_phong_no_show;
DELIMITER //
CREATE EVENT ev_huy_dat_phong_no_show
ON SCHEDULE EVERY 1 DAY STARTS (CURRENT_DATE + INTERVAL 1 DAY + INTERVAL 1 HOUR)
DO
BEGIN
    SET @app_user = 'EVENT_SCHEDULER';
    UPDATE DAT_PHONG
       SET TrangThai = 'DaHuy',
           GhiChu = CONCAT_WS(' | ', GhiChu, 'Tự động hủy: khách không đến (No-show)')
     WHERE TrangThai = 'DaDat' AND NgayNhan < CURDATE() - INTERVAL 1 DAY;
END//
DELIMITER ;

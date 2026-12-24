-- =====================================================================
--  File 04_views_events.sql : VIEWS & SCHEDULED EVENTS CHUỖI KHÁCH SẠN
-- =====================================================================
USE hotel_db;

-- 1) Thông tin phòng chi tiết theo từng khách sạn + khách đang ở
CREATE OR REPLACE VIEW v_phong_chi_tiet AS
SELECT p.PhongID, p.MaKS, ks.MaCode, ks.TenKS, p.SoPhong,
       CONCAT(ks.MaCode, '-', p.SoPhong) AS MaPhong,
       p.Tang, p.TrangThai, p.GhiChu,
       lp.MaLoai, lp.TenLoai, kslp.GiaCoBan AS GiaNgay, lp.SucChua, lp.DienTich,
       dp.MaDP   AS MaDPHienTai,
       kh.HoTen  AS KhachHienTai,
       dp.NgayTra AS NgayTraDuKien
FROM PHONG p
JOIN KHACH_SAN ks ON ks.MaKS = p.MaKS
JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
JOIN KHACH_SAN_LOAI_PHONG kslp ON kslp.MaKS = p.MaKS AND kslp.MaLoai = p.MaLoai
LEFT JOIN CHI_TIET_DAT_PHONG ct ON ct.PhongID = p.PhongID
     AND ct.MaDP IN (SELECT MaDP FROM DAT_PHONG WHERE TrangThai = 'DaNhan')
LEFT JOIN DAT_PHONG  dp ON dp.MaDP = ct.MaDP
LEFT JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH;

-- 2) Tổng hợp phiếu đặt phòng (kèm MaKS, MaPhieu, Nguon, công nợ)
CREATE OR REPLACE VIEW v_dat_phong_tong_hop AS
SELECT dp.MaDP, dp.MaPhieu, dp.MaKS, ks.MaCode, ks.TenKS, dp.Nguon,
       dp.NgayDat, dp.NgayNhan, dp.NgayTra, dp.SoNguoi, dp.TienCoc,
       dp.MaKM, dp.TienGiamKM, dp.TrangThai, dp.GiuPhongDen, dp.MaXacMinh,
       dp.ThoiGianCheckIn, dp.ThoiGianCheckOut, dp.GhiChu,
       kh.MaKH, kh.HoTen AS TenKhach, kh.SDT, kh.CCCD,
       nv.HoTen AS TenNhanVien,
       GROUP_CONCAT(DISTINCT p.SoPhong ORDER BY p.SoPhong SEPARATOR ', ') AS DanhSachPhong,
       COUNT(DISTINCT ct.PhongID) AS SoPhong,
       DATEDIFF(dp.NgayTra, dp.NgayNhan) AS SoDemDuKien,
       IFNULL((SELECT SUM(pd.DonGia) FROM PHONG_DEM pd WHERE pd.MaDP = dp.MaDP),
              IFNULL(SUM(ct.DonGia) * DATEDIFF(dp.NgayTra, dp.NgayNhan), 0)) AS TienPhongDuKien,
       fn_tong_da_thu(dp.MaDP) AS TongDaThu,
       fn_cong_no(dp.MaDP)     AS CongNo
FROM DAT_PHONG dp
JOIN KHACH_SAN ks ON ks.MaKS = dp.MaKS
JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH
LEFT JOIN NHAN_VIEN nv ON nv.MaNV = dp.MaNV
LEFT JOIN CHI_TIET_DAT_PHONG ct ON ct.MaDP = dp.MaDP
LEFT JOIN PHONG p ON p.PhongID = ct.PhongID
GROUP BY dp.MaDP;

-- 3) Hóa đơn chi tiết
CREATE OR REPLACE VIEW v_hoa_don_chi_tiet AS
SELECT hd.MaHD, hd.MaKS, ks.MaCode, ks.TenKS, hd.SoHoaDon, hd.MaHDGoc,
       hd.NgayLap, hd.SoDem, hd.TienPhong, hd.TienDichVu,
       hd.PhuThuNhanSom, hd.PhuThuTraMuon, hd.GiamGia, hd.PhiDichVu, hd.ThueVAT,
       hd.TongTien, hd.PhuongThucTT, hd.TrangThai, hd.GhiChu,
       dp.MaDP, dp.MaPhieu, dp.NgayNhan, dp.NgayTra, dp.TienCoc,
       fn_tong_da_thu(dp.MaDP) AS TongDaThu,
       fn_cong_no(dp.MaDP)     AS ConPhaiThu,
       kh.MaKH, kh.HoTen AS TenKhach, kh.SDT, kh.CCCD, kh.DiaChi,
       nv.HoTen AS TenNhanVien
FROM HOA_DON hd
JOIN KHACH_SAN ks  ON ks.MaKS = hd.MaKS
JOIN DAT_PHONG dp  ON dp.MaDP = hd.MaDP
JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH
LEFT JOIN NHAN_VIEN nv ON nv.MaNV = hd.MaNV;

-- 4) Doanh thu theo tháng (tách theo khách sạn)
CREATE OR REPLACE VIEW v_doanh_thu_thang AS
SELECT MaKS, YEAR(NgayLap) AS Nam, MONTH(NgayLap) AS Thang,
       COUNT(*) AS SoHoaDon,
       SUM(TienPhong) AS TienPhong,
       SUM(TienDichVu) AS TienDichVu,
       SUM(PhuThuNhanSom + PhuThuTraMuon) AS PhuThu,
       SUM(GiamGia) AS GiamGia,
       SUM(PhiDichVu + ThueVAT) AS ThuePhi,
       SUM(TongTien) AS DoanhThu
FROM HOA_DON
WHERE TrangThai = 'HoatDong'
GROUP BY MaKS, YEAR(NgayLap), MONTH(NgayLap);

-- 5) Tổng hợp doanh thu từng khách sạn
CREATE OR REPLACE VIEW v_doanh_thu_khach_san AS
SELECT ks.MaKS, ks.MaCode, ks.TenKS, ks.ThanhPho,
       COUNT(hd.MaHD) AS SoHoaDon,
       IFNULL(SUM(hd.TienPhong), 0) AS TienPhong,
       IFNULL(SUM(hd.TienDichVu), 0) AS TienDichVu,
       IFNULL(SUM(hd.TongTien), 0) AS TongDoanhThu
FROM KHACH_SAN ks
LEFT JOIN HOA_DON hd ON hd.MaKS = ks.MaKS AND hd.TrangThai = 'HoatDong'
GROUP BY ks.MaKS, ks.MaCode, ks.TenKS, ks.ThanhPho;

-- 6) Thống kê khách hàng toàn chuỗi
CREATE OR REPLACE VIEW v_khach_hang_thong_ke AS
SELECT kh.MaKH, kh.HoTen, kh.SDT, kh.Email, kh.QuocTich,
       COUNT(DISTINCT CASE WHEN dp.TrangThai = 'DaTra' THEN dp.MaDP END) AS SoLanLuuTru,
       IFNULL(SUM(CASE WHEN hd.TrangThai = 'HoatDong' THEN hd.TongTien ELSE 0 END), 0) AS TongChiTieu,
       MAX(dp.NgayNhan) AS LanGanNhat,
       CASE
           WHEN IFNULL(SUM(CASE WHEN hd.TrangThai = 'HoatDong' THEN hd.TongTien ELSE 0 END), 0) >= 30000000 THEN 'VIP'
           WHEN IFNULL(SUM(CASE WHEN hd.TrangThai = 'HoatDong' THEN hd.TongTien ELSE 0 END), 0) >= 10000000 THEN 'Thân thiết'
           ELSE 'Thường'
       END AS HangKhach
FROM KHACH_HANG kh
LEFT JOIN DAT_PHONG dp ON dp.MaKH = kh.MaKH
LEFT JOIN HOA_DON  hd ON hd.MaDP = dp.MaDP
GROUP BY kh.MaKH, kh.HoTen, kh.SDT, kh.Email, kh.QuocTich;

-- 7) Thống kê dịch vụ (theo khách sạn)
CREATE OR REPLACE VIEW v_dich_vu_thong_ke AS
SELECT dv.MaDV, dv.TenDV, dv.DonViTinh, dv.DonGia,
       COUNT(sd.MaSD) AS SoLanSuDung,
       IFNULL(SUM(sd.SoLuong), 0) AS TongSoLuong,
       IFNULL(SUM(sd.ThanhTien), 0) AS DoanhThu
FROM DICH_VU dv
LEFT JOIN SU_DUNG_DICH_VU sd ON sd.MaDV = dv.MaDV
GROUP BY dv.MaDV, dv.TenDV, dv.DonViTinh, dv.DonGia;

-- 8) Doanh thu tiền phòng theo loại phòng (theo MaKS)
CREATE OR REPLACE VIEW v_doanh_thu_loai_phong AS
SELECT p.MaKS, lp.MaLoai, lp.TenLoai,
       COUNT(DISTINCT pd.MaDP) AS SoLuotThue,
       IFNULL(SUM(pd.DonGia), 0) AS DoanhThuPhong
FROM LOAI_PHONG lp
JOIN PHONG p ON p.MaLoai = lp.MaLoai
LEFT JOIN PHONG_DEM pd ON pd.PhongID = p.PhongID
LEFT JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP AND dp.TrangThai = 'DaTra'
GROUP BY p.MaKS, lp.MaLoai, lp.TenLoai;

-- 9) Công việc buồng phòng chi tiết
CREATE OR REPLACE VIEW v_buong_phong_chi_tiet AS
SELECT cv.MaCV, cv.MaKS, ks.MaCode, ks.TenKS, cv.PhongID, p.SoPhong, p.Tang,
       lp.TenLoai, p.TrangThai AS TrangThaiPhong,
       cv.MaDP, dp.MaPhieu, cv.LoaiViec, cv.TrangThai,
       nvg.HoTen AS NguoiGiao, nvth.HoTen AS NguoiThucHien,
       cv.GhiChu, cv.ThoiGianTao, cv.ThoiGianBatDau, cv.ThoiGianHoanThanh
FROM CONG_VIEC_BUONG_PHONG cv
JOIN KHACH_SAN ks ON ks.MaKS = cv.MaKS
JOIN PHONG p ON p.PhongID = cv.PhongID
JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
LEFT JOIN DAT_PHONG dp ON dp.MaDP = cv.MaDP
LEFT JOIN NHAN_VIEN nvg  ON nvg.MaNV  = cv.MaNVGiao
LEFT JOIN NHAN_VIEN nvth ON nvth.MaNV = cv.MaNVThucHien;

-- 10) Lịch bảo trì chi tiết
CREATE OR REPLACE VIEW v_lich_bao_tri_chi_tiet AS
SELECT bt.MaBT, bt.MaKS, ks.MaCode, ks.TenKS, bt.PhongID, p.SoPhong, p.Tang,
       lp.TenLoai, bt.TuNgay, bt.DenNgay, bt.LyDo, bt.TrangThai,
       nv.HoTen AS NguoiTao, bt.ThoiGianTao
FROM LICH_BAO_TRI bt
JOIN KHACH_SAN ks ON ks.MaKS = bt.MaKS
JOIN PHONG p ON p.PhongID = bt.PhongID
JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
LEFT JOIN NHAN_VIEN nv ON nv.MaNV = bt.MaNV;

-- ---------------------------------------------------------------------
-- EVENT 1: mỗi ngày tự động chuyển các phiếu No-show & nhả PHONG_DEM
-- ---------------------------------------------------------------------
DROP EVENT IF EXISTS ev_huy_dat_phong_no_show;
DELIMITER //
CREATE EVENT ev_huy_dat_phong_no_show
ON SCHEDULE EVERY 1 DAY STARTS (CURRENT_DATE + INTERVAL 1 DAY + INTERVAL 1 HOUR)
DO
BEGIN
    SET @app_user = 'EVENT_SCHEDULER';

    DELETE pd FROM PHONG_DEM pd
    JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP
    WHERE dp.TrangThai = 'DaDat' AND dp.NgayNhan < CURDATE() - INTERVAL 1 DAY;

    UPDATE DAT_PHONG
       SET TrangThai = 'NoShow',
           GhiChu = CONCAT_WS(' | ', GhiChu, 'Tự động đánh dấu No-show (khách không đến)')
     WHERE TrangThai = 'DaDat' AND NgayNhan < CURDATE() - INTERVAL 1 DAY;
END//
DELIMITER ;

-- ---------------------------------------------------------------------
-- EVENT 2: mỗi 5 phút tự động nhả phòng giữ trực tuyến hết hạn 15 phút
-- ---------------------------------------------------------------------
DROP EVENT IF EXISTS ev_nha_phong_giu_het_han;
DELIMITER //
CREATE EVENT ev_nha_phong_giu_het_han
ON SCHEDULE EVERY 5 MINUTE
DO
BEGIN
    SET @app_user = 'EVENT_SCHEDULER';
    CALL sp_nha_phong_het_han();
END//
DELIMITER ;

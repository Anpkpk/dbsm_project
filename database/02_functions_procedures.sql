-- =====================================================================
--  File 02_functions_procedures.sql : HÀM & THỦ TỤC CHUỖI KHÁCH SẠN
--  MariaDB 10.11+
-- =====================================================================
USE hotel_db;

DROP FUNCTION IF EXISTS fn_gia_dem;
DROP FUNCTION IF EXISTS fn_phong_trong;
DROP FUNCTION IF EXISTS fn_so_dem;
DROP FUNCTION IF EXISTS fn_tien_phong;
DROP FUNCTION IF EXISTS fn_tien_dich_vu;
DROP FUNCTION IF EXISTS fn_tong_da_thu;
DROP FUNCTION IF EXISTS fn_cong_no;
DROP FUNCTION IF EXISTS fn_tong_chi_tieu;
DROP FUNCTION IF EXISTS fn_hang_khach_hang;
DROP FUNCTION IF EXISTS fn_tinh_giam_km;
DROP FUNCTION IF EXISTS fn_sinh_ma_phieu;
DROP FUNCTION IF EXISTS fn_sinh_so_hoa_don;

DROP PROCEDURE IF EXISTS sp_tim_phong_trong;
DROP PROCEDURE IF EXISTS sp_tao_dat_phong;
DROP PROCEDURE IF EXISTS sp_giu_phong_truc_tuyen;
DROP PROCEDURE IF EXISTS sp_xac_nhan_dat_phong_online;
DROP PROCEDURE IF EXISTS sp_doi_ngay;
DROP PROCEDURE IF EXISTS sp_doi_phong;
DROP PROCEDURE IF EXISTS sp_check_in;
DROP PROCEDURE IF EXISTS sp_them_dich_vu;
DROP PROCEDURE IF EXISTS sp_ghi_nhan_thanh_toan;
DROP PROCEDURE IF EXISTS sp_check_out;
DROP PROCEDURE IF EXISTS sp_huy_dat_phong;
DROP PROCEDURE IF EXISTS sp_nha_phong_het_han;
DROP PROCEDURE IF EXISTS sp_tach_hoa_don;
DROP PROCEDURE IF EXISTS sp_gop_hoa_don;
DROP PROCEDURE IF EXISTS sp_hoan_thanh_don_phong;
DROP PROCEDURE IF EXISTS sp_doanh_thu_theo_thang;
DROP PROCEDURE IF EXISTS sp_cong_suat_phong;
DROP PROCEDURE IF EXISTS sp_bao_cao_kpi_chuoi;
DROP PROCEDURE IF EXISTS sp_dieu_chinh_gia;

DELIMITER //

-- =====================================================================
--                              FUNCTIONS
-- =====================================================================

-- 1) Giá phòng theo đêm: Giá mùa (DoUuTien cao nhất) -> Giá cơ bản KS;
--    sau đó nhân hệ số NGAY_LE, nếu không phải ngày lễ thì nhân GIA_CUOI_TUAN.
CREATE FUNCTION fn_gia_dem(p_MaKS INT, p_MaLoai VARCHAR(10), p_Ngay DATE)
RETURNS DECIMAL(12,0)
READS SQL DATA
BEGIN
    DECLARE v_Gia DECIMAL(12,0);
    DECLARE v_HeSoLe DECIMAL(4,2);
    DECLARE v_HeSoCT DECIMAL(4,2);

    SELECT Gia INTO v_Gia
    FROM GIA_THEO_MUA
    WHERE MaKS = p_MaKS
      AND MaLoai = p_MaLoai
      AND p_Ngay BETWEEN TuNgay AND DenNgay
    ORDER BY DoUuTien DESC, MaGiaMua DESC
    LIMIT 1;

    IF v_Gia IS NULL THEN
        SELECT GiaCoBan INTO v_Gia
        FROM KHACH_SAN_LOAI_PHONG
        WHERE MaKS = p_MaKS AND MaLoai = p_MaLoai;
    END IF;

    IF v_Gia IS NULL THEN
        SELECT GiaNgay INTO v_Gia
        FROM LOAI_PHONG
        WHERE MaLoai = p_MaLoai;
    END IF;

    IF v_Gia IS NULL THEN
        RETURN 0;
    END IF;

    SELECT HeSo INTO v_HeSoLe FROM NGAY_LE WHERE Ngay = p_Ngay LIMIT 1;
    IF v_HeSoLe IS NOT NULL THEN
        RETURN ROUND(v_Gia * v_HeSoLe, -3);
    END IF;

    SELECT HeSo INTO v_HeSoCT
    FROM GIA_CUOI_TUAN
    WHERE MaKS = p_MaKS AND MaLoai = p_MaLoai AND ThuTrongTuan = DAYOFWEEK(p_Ngay)
    LIMIT 1;

    RETURN ROUND(v_Gia * IFNULL(v_HeSoCT, 1.00), -3);
END//

-- 2) Kiểm tra phòng có trống trong khoảng [p_TuNgay, p_DenNgay) không
--    Dựa vào bảng tồn phòng PHONG_DEM & lịch bảo trì LICH_BAO_TRI
CREATE FUNCTION fn_phong_trong(p_PhongID INT, p_TuNgay DATE,
                               p_DenNgay DATE, p_BoQuaMaDP INT)
RETURNS TINYINT(1)
READS SQL DATA
BEGIN
    DECLARE v_TrungDem INT DEFAULT 0;
    DECLARE v_BaoTri   INT DEFAULT 0;

    SELECT COUNT(*) INTO v_TrungDem
    FROM PHONG_DEM
    WHERE PhongID = p_PhongID
      AND Ngay >= p_TuNgay
      AND Ngay <  p_DenNgay
      AND MaDP <> IFNULL(p_BoQuaMaDP, 0);

    IF v_TrungDem > 0 THEN
        RETURN 0;
    END IF;

    SELECT COUNT(*) INTO v_BaoTri
    FROM LICH_BAO_TRI
    WHERE PhongID = p_PhongID
      AND TrangThai IN ('DaLenLich', 'DangThucHien')
      AND TuNgay < p_DenNgay
      AND DenNgay >= p_TuNgay;

    RETURN v_BaoTri = 0;
END//

-- 3) Số đêm lưu trú của phiếu đặt
CREATE FUNCTION fn_so_dem(p_MaDP INT)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_SoDem INT;
    SELECT GREATEST(1, DATEDIFF(
        IFNULL(DATE(ThoiGianCheckOut), NgayTra),
        IFNULL(DATE(ThoiGianCheckIn),  NgayNhan)
    )) INTO v_SoDem
    FROM DAT_PHONG WHERE MaDP = p_MaDP;
    RETURN IFNULL(v_SoDem, 1);
END//

-- 4) Tiền phòng theo giá chốt từng đêm trong PHONG_DEM (fallback CHI_TIET_DAT_PHONG)
CREATE FUNCTION fn_tien_phong(p_MaDP INT)
RETURNS DECIMAL(14,0)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(14,0) DEFAULT 0;
    SELECT IFNULL(SUM(DonGia), 0) INTO v_Tong
    FROM PHONG_DEM WHERE MaDP = p_MaDP;

    IF v_Tong = 0 THEN
        SELECT IFNULL(SUM(DonGia), 0) * fn_so_dem(p_MaDP) INTO v_Tong
        FROM CHI_TIET_DAT_PHONG WHERE MaDP = p_MaDP;
    END IF;
    RETURN v_Tong;
END//

-- 5) Tiền dịch vụ của phiếu đặt
CREATE FUNCTION fn_tien_dich_vu(p_MaDP INT)
RETURNS DECIMAL(14,0)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(14,0);
    SELECT IFNULL(SUM(ThanhTien), 0) INTO v_Tong
    FROM SU_DUNG_DICH_VU WHERE MaDP = p_MaDP;
    RETURN v_Tong;
END//

-- 6) Tổng tiền thực đã thu (cọc + thanh toán - hoàn tiền) từ sổ cái THANH_TOAN
CREATE FUNCTION fn_tong_da_thu(p_MaDP INT)
RETURNS DECIMAL(14,0)
READS SQL DATA
BEGIN
    DECLARE v_Thu DECIMAL(14,0);
    SELECT IFNULL(SUM(
        CASE Loai
            WHEN 'HoanTien' THEN -SoTien
            ELSE SoTien
        END
    ), 0) INTO v_Thu
    FROM THANH_TOAN WHERE MaDP = p_MaDP;
    RETURN v_Thu;
END//

-- 7) Công nợ còn lại = Tổng phải trả (hóa đơn HoatDong hoặc tạm tính) - Tổng đã thu
CREATE FUNCTION fn_cong_no(p_MaDP INT)
RETURNS DECIMAL(14,0)
READS SQL DATA
BEGIN
    DECLARE v_PhaiTra DECIMAL(14,0) DEFAULT 0;
    DECLARE v_SoHD INT DEFAULT 0;

    SELECT COUNT(*), IFNULL(SUM(TongTien), 0) INTO v_SoHD, v_PhaiTra
    FROM HOA_DON WHERE MaDP = p_MaDP AND TrangThai = 'HoatDong';

    IF v_SoHD = 0 THEN
        SELECT GREATEST(0, fn_tien_phong(p_MaDP) + fn_tien_dich_vu(p_MaDP) - TienGiamKM)
          INTO v_PhaiTra
        FROM DAT_PHONG WHERE MaDP = p_MaDP;
    END IF;

    RETURN v_PhaiTra - fn_tong_da_thu(p_MaDP);
END//

-- 8) Tổng chi tiêu của khách hàng toàn chuỗi (theo hóa đơn HoatDong)
CREATE FUNCTION fn_tong_chi_tieu(p_MaKH INT)
RETURNS DECIMAL(16,0)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(16,0);
    SELECT IFNULL(SUM(hd.TongTien), 0) INTO v_Tong
    FROM HOA_DON hd
    JOIN DAT_PHONG dp ON dp.MaDP = hd.MaDP
    WHERE dp.MaKH = p_MaKH AND hd.TrangThai = 'HoatDong';
    RETURN v_Tong;
END//

-- 9) Hạng khách hàng
CREATE FUNCTION fn_hang_khach_hang(p_MaKH INT)
RETURNS VARCHAR(20)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(16,0);
    SET v_Tong = fn_tong_chi_tieu(p_MaKH);
    RETURN CASE
        WHEN v_Tong >= 30000000 THEN 'VIP'
        WHEN v_Tong >= 10000000 THEN 'Thân thiết'
        ELSE 'Thường'
    END;
END//

-- 10) Tính tiền giảm của mã khuyến mãi
CREATE FUNCTION fn_tinh_giam_km(p_MaKM VARCHAR(20), p_MaKS INT, p_TongTien DECIMAL(14,0), p_Ngay DATE)
RETURNS DECIMAL(12,0)
READS SQL DATA
BEGIN
    DECLARE v_Loai VARCHAR(10);
    DECLARE v_GiaTri DECIMAL(12,2);
    DECLARE v_ToiDa DECIMAL(12,0);
    DECLARE v_ToiThieu DECIMAL(12,0);
    DECLARE v_Giam DECIMAL(12,0) DEFAULT 0;

    IF p_MaKM IS NULL OR TRIM(p_MaKM) = '' THEN
        RETURN 0;
    END IF;

    SELECT LoaiGiam, GiaTriGiam, GiamToiDa, DonToiThieu
      INTO v_Loai, v_GiaTri, v_ToiDa, v_ToiThieu
    FROM KHUYEN_MAI
    WHERE MaKM = p_MaKM
      AND TrangThai = 1
      AND p_Ngay BETWEEN TuNgay AND DenNgay
      AND (MaKS IS NULL OR MaKS = p_MaKS)
      AND DaSuDung < SoLuotToiDa
    LIMIT 1;

    IF v_Loai IS NULL OR p_TongTien < v_ToiThieu THEN
        RETURN 0;
    END IF;

    IF v_Loai = 'PhanTram' THEN
        SET v_Giam = ROUND(p_TongTien * v_GiaTri / 100, -3);
        IF v_ToiDa IS NOT NULL AND v_Giam > v_ToiDa THEN
            SET v_Giam = v_ToiDa;
        END IF;
    ELSE
        SET v_Giam = LEAST(p_TongTien, ROUND(v_GiaTri, 0));
    END IF;

    RETURN GREATEST(0, v_Giam);
END//

-- 11) Sinh mã phiếu đặt phòng đọc được: HN01-261224-0001
CREATE FUNCTION fn_sinh_ma_phieu(p_MaKS INT, p_MaDP INT)
RETURNS VARCHAR(24)
READS SQL DATA
BEGIN
    DECLARE v_Code VARCHAR(10);
    SELECT MaCode INTO v_Code FROM KHACH_SAN WHERE MaKS = p_MaKS;
    RETURN CONCAT(IFNULL(v_Code, 'KS'), '-', DATE_FORMAT(CURDATE(), '%y%m%d'), '-', LPAD(p_MaDP, 4, '0'));
END//

-- 12) Sinh số hóa đơn duy nhất trong từng khách sạn: HD-HN01-261224-00001
CREATE FUNCTION fn_sinh_so_hoa_don(p_MaKS INT)
RETURNS VARCHAR(30)
READS SQL DATA
BEGIN
    DECLARE v_Code VARCHAR(10);
    DECLARE v_Seq  INT;
    SELECT MaCode INTO v_Code FROM KHACH_SAN WHERE MaKS = p_MaKS;
    SELECT IFNULL(MAX(MaHD), 0) + 1 INTO v_Seq FROM HOA_DON WHERE MaKS = p_MaKS;
    RETURN CONCAT('HD-', IFNULL(v_Code, 'KS'), '-', DATE_FORMAT(CURDATE(), '%y%m%d'), '-', LPAD(v_Seq, 5, '0'));
END//

-- =====================================================================
--                              PROCEDURES
-- =====================================================================

-- 1) Tìm phòng trống theo khách sạn, khoảng ngày, loại phòng, số người
CREATE PROCEDURE sp_tim_phong_trong(
    IN p_MaKS INT,
    IN p_TuNgay DATE,
    IN p_DenNgay DATE,
    IN p_MaLoai VARCHAR(10)
)
BEGIN
    DECLARE v_SoDem INT;
    IF p_TuNgay IS NULL OR p_DenNgay IS NULL OR p_DenNgay <= p_TuNgay THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khoảng ngày không hợp lệ (ngày trả phải sau ngày nhận).';
    END IF;
    SET v_SoDem = DATEDIFF(p_DenNgay, p_TuNgay);

    SELECT p.PhongID, p.MaKS, ks.MaCode, ks.TenKS, p.SoPhong, p.Tang, p.TrangThai,
           lp.MaLoai, lp.TenLoai, lp.SucChua, lp.DienTich,
           kslp.GiaCoBan,
           fn_gia_dem(p.MaKS, p.MaLoai, p_TuNgay) AS GiaDemDau,
           (
               WITH RECURSIVE d AS (
                   SELECT p_TuNgay AS Ngay
                   UNION ALL
                   SELECT DATE_ADD(Ngay, INTERVAL 1 DAY) FROM d WHERE DATE_ADD(Ngay, INTERVAL 1 DAY) < p_DenNgay
               )
               SELECT IFNULL(SUM(fn_gia_dem(p.MaKS, p.MaLoai, d.Ngay)), 0) FROM d
           ) AS TongGiaDuKien,
           v_SoDem AS SoDem
    FROM PHONG p
    JOIN KHACH_SAN ks ON ks.MaKS = p.MaKS
    JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
    JOIN KHACH_SAN_LOAI_PHONG kslp ON kslp.MaKS = p.MaKS AND kslp.MaLoai = p.MaLoai
    WHERE ks.TrangThai = 'HoatDong'
      AND (p_MaKS IS NULL OR p_MaKS = 0 OR p.MaKS = p_MaKS)
      AND (p_MaLoai IS NULL OR p_MaLoai = '' OR p.MaLoai = p_MaLoai)
      AND fn_phong_trong(p.PhongID, p_TuNgay, p_DenNgay, NULL)
    ORDER BY p.MaKS, p.Tang, p.SoPhong;
END//

-- 2) Tạo phiếu đặt phòng (TRANSACTION + PHONG_DEM + retry deadlock 3 lần)
--    p_DanhSachPhongID: danh sách PhongID cách nhau dấu phẩy, vd: '1,2'
CREATE PROCEDURE sp_tao_dat_phong(
    IN  p_MaKS INT,
    IN  p_MaKH INT,
    IN  p_MaNV INT,
    IN  p_Nguon VARCHAR(20),
    IN  p_NgayNhan DATE,
    IN  p_NgayTra DATE,
    IN  p_SoNguoi INT,
    IN  p_TienCoc DECIMAL(12,0),
    IN  p_PhuongThucCoc VARCHAR(20),
    IN  p_MaKM VARCHAR(20),
    IN  p_GhiChu VARCHAR(500),
    IN  p_DanhSachPhongID VARCHAR(500),
    OUT p_MaDP INT
)
BEGIN
    DECLARE v_Retry    INT DEFAULT 0;
    DECLARE v_Done     TINYINT(1) DEFAULT 0;
    DECLARE v_Deadlock TINYINT(1) DEFAULT 0;
    DECLARE v_PhongID  INT;
    DECLARE v_MaLoai   VARCHAR(10);
    DECLARE v_Ngay     DATE;
    DECLARE v_GiaDem   DECIMAL(12,0);
    DECLARE v_TongP    DECIMAL(14,0);
    DECLARE v_SoDem    INT;
    DECLARE v_SucChua  INT DEFAULT 0;
    DECLARE v_GiamKM   DECIMAL(12,0) DEFAULT 0;
    DECLARE v_TongDuKien DECIMAL(14,0) DEFAULT 0;
    DECLARE v_PhieuTmp VARCHAR(24);
    DECLARE v_EndCur   INT DEFAULT 0;

    DECLARE cur_phong CURSOR FOR
        SELECT p.PhongID, p.MaLoai
        FROM PHONG p
        WHERE FIND_IN_SET(p.PhongID, REPLACE(p_DanhSachPhongID, ' ', '')) > 0
        ORDER BY p.PhongID ASC;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_EndCur = 1;

    IF p_NgayNhan IS NULL OR p_NgayTra IS NULL OR p_NgayTra <= p_NgayNhan THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ngày trả phòng phải sau ngày nhận phòng.';
    END IF;
    IF p_NgayNhan < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không thể đặt phòng cho ngày trong quá khứ.';
    END IF;
    IF TRIM(IFNULL(p_DanhSachPhongID, '')) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phải chọn ít nhất 1 phòng.';
    END IF;

    SET v_SoDem = DATEDIFF(p_NgayTra, p_NgayNhan);

    retry_loop: WHILE v_Retry < 3 AND v_Done = 0 DO
        SET v_Deadlock = 0;
        SET v_EndCur = 0;
        SET v_TongDuKien = 0;

        BEGIN
            DECLARE EXIT HANDLER FOR 1213, 1205
            BEGIN
                ROLLBACK;
                SET v_Deadlock = 1;
            END;
            DECLARE EXIT HANDLER FOR 1062
            BEGIN
                ROLLBACK;
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng đã có người đặt trong khoảng ngày này (trùng PHONG_DEM).';
            END;
            DECLARE EXIT HANDLER FOR SQLEXCEPTION
            BEGIN
                ROLLBACK;
                RESIGNAL;
            END;

            START TRANSACTION;

            SET v_PhieuTmp = CONCAT('TMP-', UUID_SHORT());
            INSERT INTO DAT_PHONG (MaPhieu, MaKS, MaKH, MaNV, Nguon, NgayNhan, NgayTra,
                                   SoNguoi, TienCoc, TrangThai, GhiChu)
            VALUES (v_PhieuTmp, p_MaKS, p_MaKH, p_MaNV, IFNULL(p_Nguon, 'TaiQuay'),
                    p_NgayNhan, p_NgayTra, IFNULL(p_SoNguoi, 1), IFNULL(p_TienCoc, 0),
                    'DaDat', p_GhiChu);
            SET p_MaDP = LAST_INSERT_ID();
            UPDATE DAT_PHONG SET MaPhieu = fn_sinh_ma_phieu(p_MaKS, p_MaDP) WHERE MaDP = p_MaDP;

            -- Duyệt theo thứ tự PhongID tăng dần để giảm deadlock
            OPEN cur_phong;
            phong_loop: LOOP
                FETCH cur_phong INTO v_PhongID, v_MaLoai;
                IF v_EndCur = 1 THEN LEAVE phong_loop; END IF;

                -- Trigger trg_ctdp_before_insert khóa dòng PHONG + kiểm tra bảo trì/khách sạn
                INSERT INTO CHI_TIET_DAT_PHONG (MaDP, PhongID, DonGia)
                VALUES (p_MaDP, v_PhongID, fn_gia_dem(p_MaKS, v_MaLoai, p_NgayNhan));

                SET v_Ngay = p_NgayNhan;
                SET v_TongP = 0;
                WHILE v_Ngay < p_NgayTra DO
                    IF EXISTS (
                        SELECT 1 FROM LICH_BAO_TRI
                        WHERE PhongID = v_PhongID
                          AND TrangThai IN ('DaLenLich', 'DangThucHien')
                          AND v_Ngay BETWEEN TuNgay AND DenNgay
                    ) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng có lịch bảo trì trong khoảng ngày đã chọn.';
                    END IF;

                    SET v_GiaDem = fn_gia_dem(p_MaKS, v_MaLoai, v_Ngay);
                    INSERT INTO PHONG_DEM (PhongID, Ngay, MaDP, DonGia)
                    VALUES (v_PhongID, v_Ngay, p_MaDP, v_GiaDem);
                    SET v_TongP = v_TongP + v_GiaDem;
                    SET v_Ngay = DATE_ADD(v_Ngay, INTERVAL 1 DAY);
                END WHILE;

                UPDATE CHI_TIET_DAT_PHONG
                   SET DonGia = ROUND(v_TongP / v_SoDem, 0)
                 WHERE MaDP = p_MaDP AND PhongID = v_PhongID;
                SET v_TongDuKien = v_TongDuKien + v_TongP;
            END LOOP;
            CLOSE cur_phong;

            IF v_TongDuKien = 0 THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không tìm thấy phòng hợp lệ trong danh sách đã chọn.';
            END IF;

            -- Kiểm tra sức chứa
            SELECT IFNULL(SUM(lp.SucChua), 0) INTO v_SucChua
            FROM CHI_TIET_DAT_PHONG ct
            JOIN PHONG p ON p.PhongID = ct.PhongID
            JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
            WHERE ct.MaDP = p_MaDP;

            IF v_SucChua < IFNULL(p_SoNguoi, 1) THEN
                SET @msg = CONCAT('Số người (', p_SoNguoi, ') vượt quá sức chứa các phòng đã chọn (', v_SucChua, ').');
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
            END IF;

            -- Áp dụng mã khuyến mãi nếu có
            IF p_MaKM IS NOT NULL AND TRIM(p_MaKM) <> '' THEN
                SET v_GiamKM = fn_tinh_giam_km(p_MaKM, p_MaKS, v_TongDuKien, CURDATE());
                IF v_GiamKM <= 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mã khuyến mãi không hợp lệ, đã hết hạn hoặc hết lượt.';
                END IF;
                UPDATE DAT_PHONG SET MaKM = UPPER(TRIM(p_MaKM)), TienGiamKM = v_GiamKM WHERE MaDP = p_MaDP;
                UPDATE KHUYEN_MAI SET DaSuDung = DaSuDung + 1 WHERE MaKM = UPPER(TRIM(p_MaKM));
            END IF;

            -- Ghi nhận sổ cái tiền cọc nếu > 0
            IF IFNULL(p_TienCoc, 0) > 0 THEN
                INSERT INTO THANH_TOAN (MaKS, MaDP, Loai, SoTien, PhuongThuc, GhiChu, MaNV)
                VALUES (p_MaKS, p_MaDP, 'DatCoc', p_TienCoc,
                        IFNULL(NULLIF(p_PhuongThucCoc, ''), 'TienMat'),
                        'Đặt cọc khi tạo phiếu', p_MaNV);
            END IF;

            COMMIT;
            SET v_Done = 1;
        END;

        IF v_Deadlock = 1 THEN
            SET v_Retry = v_Retry + 1;
        END IF;
    END WHILE;

    IF v_Done = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hệ thống bận (deadlock sau 3 lần thử), vui lòng thử lại.';
    END IF;
END//

-- 3) Giữ phòng trực tuyến 15 phút chờ cọc (Giai đoạn 6)
CREATE PROCEDURE sp_giu_phong_truc_tuyen(
    IN  p_MaKS INT,
    IN  p_MaKH INT,
    IN  p_NgayNhan DATE,
    IN  p_NgayTra DATE,
    IN  p_SoNguoi INT,
    IN  p_GhiChu VARCHAR(500),
    IN  p_DanhSachPhongID VARCHAR(500),
    OUT p_MaPhieu VARCHAR(24),
    OUT p_MaXacMinh VARCHAR(16)
)
BEGIN
    DECLARE v_MaDP INT;
    DECLARE v_Phut INT DEFAULT 15;

    SELECT IFNULL(GiuPhongOnlinePhut, 15) INTO v_Phut FROM CHINH_SACH WHERE MaKS = p_MaKS;

    CALL sp_tao_dat_phong(p_MaKS, p_MaKH, NULL, 'Website', p_NgayNhan, p_NgayTra,
                          p_SoNguoi, 0, 'ChuyenKhoan', NULL, p_GhiChu, p_DanhSachPhongID, v_MaDP);

    SET p_MaXacMinh = UPPER(SUBSTRING(MD5(CONCAT(v_MaDP, '-', UUID())), 1, 8));
    SET @allow_init_chococ = 1;
    UPDATE DAT_PHONG
       SET TrangThai = 'ChoCoc',
           GiuPhongDen = DATE_ADD(NOW(), INTERVAL v_Phut MINUTE),
           MaXacMinh = p_MaXacMinh
     WHERE MaDP = v_MaDP;
    SET @allow_init_chococ = NULL;

    SELECT MaPhieu INTO p_MaPhieu FROM DAT_PHONG WHERE MaDP = v_MaDP;
END//

-- 4) Xác nhận phiếu đặt online sau khi nhận cọc
CREATE PROCEDURE sp_xac_nhan_dat_phong_online(
    IN p_MaDP INT,
    IN p_SoTienCoc DECIMAL(12,0),
    IN p_PhuongThuc VARCHAR(20),
    IN p_MaThamChieu VARCHAR(100),
    IN p_MaNV INT
)
BEGIN
    DECLARE v_MaKS INT;
    DECLARE v_TT VARCHAR(15);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SELECT MaKS, TrangThai INTO v_MaKS, v_TT FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;
    IF v_TT IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt không tồn tại.';
    ELSEIF v_TT <> 'ChoCoc' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu không ở trạng thái Chờ cọc.';
    END IF;

    UPDATE DAT_PHONG
       SET TrangThai = 'DaDat',
           TienCoc = TienCoc + IFNULL(p_SoTienCoc, 0),
           GiuPhongDen = NULL
     WHERE MaDP = p_MaDP;

    IF IFNULL(p_SoTienCoc, 0) > 0 THEN
        INSERT INTO THANH_TOAN (MaKS, MaDP, Loai, SoTien, PhuongThuc, MaThamChieu, GhiChu, MaNV)
        VALUES (v_MaKS, p_MaDP, 'DatCoc', p_SoTienCoc, IFNULL(p_PhuongThuc, 'ChuyenKhoan'),
                p_MaThamChieu, 'Xác nhận cọc đặt phòng trực tuyến', p_MaNV);
    END IF;
    COMMIT;
END//

-- 5) Đổi ngày / gia hạn (N1) - kiểm tra tồn phòng PHONG_DEM & LICH_BAO_TRI
CREATE PROCEDURE sp_doi_ngay(
    IN p_MaDP INT,
    IN p_NgayNhanMoi DATE,
    IN p_NgayTraMoi DATE
)
BEGIN
    DECLARE v_MaKS INT;
    DECLARE v_TT VARCHAR(15);
    DECLARE v_NhanCu DATE;
    DECLARE v_TraCu DATE;
    DECLARE v_PhongID INT;
    DECLARE v_MaLoai VARCHAR(10);
    DECLARE v_Ngay DATE;
    DECLARE v_Gia DECIMAL(12,0);
    DECLARE v_SoDemMoi INT;
    DECLARE v_End INT DEFAULT 0;

    DECLARE cur_p CURSOR FOR
        SELECT ct.PhongID, p.MaLoai
        FROM CHI_TIET_DAT_PHONG ct
        JOIN PHONG p ON p.PhongID = ct.PhongID
        WHERE ct.MaDP = p_MaDP
        ORDER BY ct.PhongID ASC;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_End = 1;

    DECLARE EXIT HANDLER FOR 1062
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không thể đổi ngày/gia hạn: phòng đã có khách đặt vào đêm mới.';
    END;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT MaKS, TrangThai, NgayNhan, NgayTra
      INTO v_MaKS, v_TT, v_NhanCu, v_TraCu
    FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;

    IF v_TT IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    ELSEIF v_TT NOT IN ('DaDat', 'DaNhan') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ đổi ngày được cho phiếu Đã đặt hoặc Đang ở.';
    END IF;

    IF v_TT = 'DaNhan' AND p_NgayNhanMoi <> v_NhanCu THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đã check-in, không thể đổi ngày nhận phòng.';
    END IF;

    IF p_NgayTraMoi <= p_NgayNhanMoi THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ngày trả mới phải sau ngày nhận phòng.';
    END IF;

    SET v_SoDemMoi = DATEDIFF(p_NgayTraMoi, p_NgayNhanMoi);

    -- Xóa các đêm nằm ngoài khoảng ngày mới
    DELETE FROM PHONG_DEM
    WHERE MaDP = p_MaDP
      AND (Ngay < p_NgayNhanMoi OR Ngay >= p_NgayTraMoi);

    OPEN cur_p;
    p_loop: LOOP
        FETCH cur_p INTO v_PhongID, v_MaLoai;
        IF v_End = 1 THEN LEAVE p_loop; END IF;

        -- Khóa phòng
        SELECT PhongID INTO v_PhongID FROM PHONG WHERE PhongID = v_PhongID FOR UPDATE;

        SET v_Ngay = p_NgayNhanMoi;
        WHILE v_Ngay < p_NgayTraMoi DO
            IF NOT EXISTS (SELECT 1 FROM PHONG_DEM WHERE PhongID = v_PhongID AND Ngay = v_Ngay AND MaDP = p_MaDP) THEN
                IF EXISTS (
                    SELECT 1 FROM LICH_BAO_TRI
                    WHERE PhongID = v_PhongID
                      AND TrangThai IN ('DaLenLich', 'DangThucHien')
                      AND v_Ngay BETWEEN TuNgay AND DenNgay
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng có lịch bảo trì vào đêm gia hạn.';
                END IF;
                SET v_Gia = fn_gia_dem(v_MaKS, v_MaLoai, v_Ngay);
                INSERT INTO PHONG_DEM (PhongID, Ngay, MaDP, DonGia)
                VALUES (v_PhongID, v_Ngay, p_MaDP, v_Gia);
            END IF;
            SET v_Ngay = DATE_ADD(v_Ngay, INTERVAL 1 DAY);
        END WHILE;

        UPDATE CHI_TIET_DAT_PHONG
           SET DonGia = (SELECT ROUND(IFNULL(AVG(DonGia), 0), 0) FROM PHONG_DEM WHERE MaDP = p_MaDP AND PhongID = v_PhongID)
         WHERE MaDP = p_MaDP AND PhongID = v_PhongID;
    END LOOP;
    CLOSE cur_p;

    UPDATE DAT_PHONG
       SET NgayNhan = p_NgayNhanMoi,
           NgayTra  = p_NgayTraMoi,
           GhiChu   = CONCAT_WS(' | ', GhiChu, CONCAT('Đổi ngày: ', v_NhanCu, '→', v_TraCu, ' sang ', p_NgayNhanMoi, '→', p_NgayTraMoi))
     WHERE MaDP = p_MaDP;

    COMMIT;
END//

-- 6) Đổi phòng (N2) - kiểm tra phòng mới cùng KS, trống đủ các đêm còn lại
CREATE PROCEDURE sp_doi_phong(
    IN p_MaDP INT,
    IN p_PhongIDCu INT,
    IN p_PhongIDMoi INT,
    IN p_GiuGiaCu TINYINT(1),
    IN p_LyDo VARCHAR(255),
    IN p_MaNV INT
)
BEGIN
    DECLARE v_MaKS INT;
    DECLARE v_MaKSMoi INT;
    DECLARE v_TT VARCHAR(15);
    DECLARE v_LoaiMoi VARCHAR(10);
    DECLARE v_TrangThaiMoi VARCHAR(15);
    DECLARE v_NgayBatDau DATE;
    DECLARE v_NgayTra DATE;
    DECLARE v_Ngay DATE;
    DECLARE v_Gia DECIMAL(12,0);

    DECLARE EXIT HANDLER FOR 1062
    BEGIN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng mới đã có khách đặt trong khoảng đêm còn lại.';
    END;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_PhongIDCu = p_PhongIDMoi THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng mới phải khác phòng hiện tại.';
    END IF;

    START TRANSACTION;

    SELECT MaKS, TrangThai, NgayNhan, NgayTra
      INTO v_MaKS, v_TT, v_NgayBatDau, v_NgayTra
    FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;

    IF v_TT NOT IN ('DaDat', 'DaNhan') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ đổi phòng được cho phiếu Đã đặt hoặc Đang ở.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM CHI_TIET_DAT_PHONG WHERE MaDP = p_MaDP AND PhongID = p_PhongIDCu) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng cũ không thuộc phiếu đặt này.';
    END IF;

    SELECT MaKS, MaLoai, TrangThai INTO v_MaKSMoi, v_LoaiMoi, v_TrangThaiMoi
    FROM PHONG WHERE PhongID = p_PhongIDMoi FOR UPDATE;

    IF v_MaKSMoi IS NULL OR v_MaKSMoi <> v_MaKS THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng mới không tồn tại hoặc không thuộc cùng khách sạn.';
    END IF;
    IF v_TrangThaiMoi = 'BaoTri' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng mới đang bảo trì.';
    END IF;

    IF v_TT = 'DaNhan' THEN
        SET v_NgayBatDau = GREATEST(v_NgayBatDau, CURDATE());
    END IF;

    -- Chuyển các đêm còn lại sang phòng mới
    SET v_Ngay = v_NgayBatDau;
    WHILE v_Ngay < v_NgayTra DO
        IF EXISTS (
            SELECT 1 FROM LICH_BAO_TRI
            WHERE PhongID = p_PhongIDMoi
              AND TrangThai IN ('DaLenLich', 'DangThucHien')
              AND v_Ngay BETWEEN TuNgay AND DenNgay
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng mới có lịch bảo trì trong các đêm còn lại.';
        END IF;

        IF IFNULL(p_GiuGiaCu, 1) = 1 THEN
            SELECT DonGia INTO v_Gia FROM PHONG_DEM
            WHERE MaDP = p_MaDP AND PhongID = p_PhongIDCu AND Ngay = v_Ngay LIMIT 1;
            IF v_Gia IS NULL THEN
                SET v_Gia = fn_gia_dem(v_MaKS, v_LoaiMoi, v_Ngay);
            END IF;
        ELSE
            SET v_Gia = fn_gia_dem(v_MaKS, v_LoaiMoi, v_Ngay);
        END IF;

        DELETE FROM PHONG_DEM WHERE MaDP = p_MaDP AND PhongID = p_PhongIDCu AND Ngay = v_Ngay;
        INSERT INTO PHONG_DEM (PhongID, Ngay, MaDP, DonGia) VALUES (p_PhongIDMoi, v_Ngay, p_MaDP, v_Gia);

        SET v_Ngay = DATE_ADD(v_Ngay, INTERVAL 1 DAY);
    END WHILE;

    -- Cập nhật CHI_TIET_DAT_PHONG
    DELETE FROM CHI_TIET_DAT_PHONG WHERE MaDP = p_MaDP AND PhongID = p_PhongIDCu;
    INSERT INTO CHI_TIET_DAT_PHONG (MaDP, PhongID, DonGia)
    VALUES (
        p_MaDP, p_PhongIDMoi,
        (SELECT IFNULL(ROUND(AVG(DonGia), 0), fn_gia_dem(v_MaKS, v_LoaiMoi, v_NgayBatDau))
         FROM PHONG_DEM WHERE MaDP = p_MaDP AND PhongID = p_PhongIDMoi)
    );

    -- Cập nhật khách lưu trú đang ở phòng cũ sang phòng mới
    UPDATE KHACH_LUU_TRU SET PhongID = p_PhongIDMoi WHERE MaDP = p_MaDP AND PhongID = p_PhongIDCu;

    -- Đồng bộ trạng thái vật lý nếu đang check-in
    IF v_TT = 'DaNhan' THEN
        UPDATE PHONG SET TrangThai = 'DonDep' WHERE PhongID = p_PhongIDCu;
        UPDATE PHONG SET TrangThai = 'DangO'  WHERE PhongID = p_PhongIDMoi;
    END IF;

    INSERT INTO LICH_SU_DOI_PHONG (MaDP, PhongIDCu, PhongIDMoi, GiuGiaCu, LyDo, MaNV)
    VALUES (p_MaDP, p_PhongIDCu, p_PhongIDMoi, IFNULL(p_GiuGiaCu, 1), IFNULL(p_LyDo, 'Khách yêu cầu'), p_MaNV);

    COMMIT;
END//

-- 7) Check-in
CREATE PROCEDURE sp_check_in(IN p_MaDP INT)
BEGIN
    DECLARE v_TrangThai VARCHAR(15);
    DECLARE v_NgayNhan DATE;
    DECLARE v_NgayTra DATE;
    DECLARE v_PhongBan VARCHAR(255);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT TrangThai, NgayNhan, NgayTra INTO v_TrangThai, v_NgayNhan, v_NgayTra
    FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;

    IF v_TrangThai IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    ELSEIF v_TrangThai <> 'DaDat' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ check-in được phiếu ở trạng thái Đã đặt.';
    ELSEIF CURDATE() < v_NgayNhan THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chưa đến ngày nhận phòng.';
    ELSEIF CURDATE() >= v_NgayTra THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Đã quá ngày trả phòng, không thể check-in.';
    END IF;

    SELECT GROUP_CONCAT(p.SoPhong) INTO v_PhongBan
    FROM CHI_TIET_DAT_PHONG ct
    JOIN PHONG p ON p.PhongID = ct.PhongID
    WHERE ct.MaDP = p_MaDP AND p.TrangThai IN ('DangO', 'BaoTri');

    IF v_PhongBan IS NOT NULL THEN
        SET @msg = CONCAT('Phòng chưa sẵn sàng (đang có khách / bảo trì): ', v_PhongBan);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
    END IF;

    UPDATE DAT_PHONG
       SET TrangThai = 'DaNhan', ThoiGianCheckIn = NOW()
     WHERE MaDP = p_MaDP;

    COMMIT;
END//

-- 8) Ghi nhận sử dụng dịch vụ (ưu tiên giá riêng của khách sạn)
CREATE PROCEDURE sp_them_dich_vu(IN p_MaDP INT, IN p_MaDV INT, IN p_SoLuong INT)
BEGIN
    DECLARE v_MaKS INT;
    DECLARE v_DonGia DECIMAL(12,0);
    DECLARE v_HoatDong TINYINT(1);

    SELECT MaKS INTO v_MaKS FROM DAT_PHONG WHERE MaDP = p_MaDP;
    IF v_MaKS IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    END IF;

    SELECT DonGia, TrangThai INTO v_DonGia, v_HoatDong
    FROM KHACH_SAN_DICH_VU
    WHERE MaKS = v_MaKS AND MaDV = p_MaDV;

    IF v_DonGia IS NULL THEN
        SELECT DonGia, TrangThai INTO v_DonGia, v_HoatDong
        FROM DICH_VU WHERE MaDV = p_MaDV;
    END IF;

    IF v_DonGia IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dịch vụ không tồn tại.';
    END IF;
    IF v_HoatDong = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dịch vụ này đang ngừng cung cấp tại khách sạn.';
    END IF;

    INSERT INTO SU_DUNG_DICH_VU (MaDP, MaDV, SoLuong, DonGia)
    VALUES (p_MaDP, p_MaDV, p_SoLuong, v_DonGia);
END//

-- 9) Ghi nhận giao dịch thanh toán / đặt cọc / hoàn tiền (sổ cái bất biến)
CREATE PROCEDURE sp_ghi_nhan_thanh_toan(
    IN p_MaDP INT,
    IN p_MaHD INT,
    IN p_Loai VARCHAR(15),
    IN p_SoTien DECIMAL(14,0),
    IN p_PhuongThuc VARCHAR(20),
    IN p_MaThamChieu VARCHAR(100),
    IN p_GhiChu VARCHAR(255),
    IN p_MaNV INT
)
BEGIN
    DECLARE v_MaKS INT;
    SELECT MaKS INTO v_MaKS FROM DAT_PHONG WHERE MaDP = p_MaDP;
    IF v_MaKS IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    END IF;
    IF p_SoTien IS NULL OR p_SoTien <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Số tiền giao dịch phải lớn hơn 0.';
    END IF;

    INSERT INTO THANH_TOAN (MaKS, MaDP, MaHD, Loai, SoTien, PhuongThuc, MaThamChieu, GhiChu, MaNV)
    VALUES (v_MaKS, p_MaDP, p_MaHD, p_Loai, p_SoTien, p_PhuongThuc, p_MaThamChieu, p_GhiChu, p_MaNV);

    IF p_Loai = 'DatCoc' THEN
        UPDATE DAT_PHONG SET TienCoc = TienCoc + p_SoTien WHERE MaDP = p_MaDP;
    END IF;
END//

-- 10) Check-out + xử lý trả sớm + phụ thu nhận sớm/trả muộn + VAT/phí DV + hóa đơn
CREATE PROCEDURE sp_check_out(
    IN  p_MaDP INT,
    IN  p_MaNV INT,
    IN  p_GiamGia DECIMAL(14,0),
    IN  p_PhuongThuc VARCHAR(20),
    IN  p_ThuNgay TINYINT(1),
    OUT p_MaHD INT
)
BEGIN
    DECLARE v_MaKS INT;
    DECLARE v_TrangThai VARCHAR(15);
    DECLARE v_NgayTra DATE;
    DECLARE v_CI DATETIME;
    DECLARE v_TienGiamKM DECIMAL(12,0) DEFAULT 0;
    DECLARE v_GioNhan TIME;
    DECLARE v_GioTra TIME;
    DECLARE v_PctTraSom DECIMAL(5,2) DEFAULT 0;
    DECLARE v_PctNhanSom DECIMAL(5,2) DEFAULT 0;
    DECLARE v_PctTraMuon DECIMAL(5,2) DEFAULT 0;
    DECLARE v_VAT DECIMAL(5,2) DEFAULT 0;
    DECLARE v_PhiDVPct DECIMAL(5,2) DEFAULT 0;
    DECLARE v_TienChuaO DECIMAL(14,0) DEFAULT 0;
    DECLARE v_TienPhong DECIMAL(14,0) DEFAULT 0;
    DECLARE v_TienDV DECIMAL(14,0) DEFAULT 0;
    DECLARE v_PhuThuNS DECIMAL(14,0) DEFAULT 0;
    DECLARE v_PhuThuTM DECIMAL(14,0) DEFAULT 0;
    DECLARE v_GiaDemDau DECIMAL(12,0) DEFAULT 0;
    DECLARE v_GiaDemCuoi DECIMAL(12,0) DEFAULT 0;
    DECLARE v_TamTinh DECIMAL(14,0) DEFAULT 0;
    DECLARE v_PhiDV DECIMAL(14,0) DEFAULT 0;
    DECLARE v_TienVAT DECIMAL(14,0) DEFAULT 0;
    DECLARE v_GiamTong DECIMAL(14,0) DEFAULT 0;
    DECLARE v_TongHD DECIMAL(14,0) DEFAULT 0;
    DECLARE v_CongNo DECIMAL(14,0) DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT MaKS, TrangThai, NgayTra, ThoiGianCheckIn, TienGiamKM
      INTO v_MaKS, v_TrangThai, v_NgayTra, v_CI, v_TienGiamKM
    FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;

    IF v_TrangThai IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    ELSEIF v_TrangThai <> 'DaNhan' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ check-out được phiếu đang ở trạng thái Đã nhận phòng.';
    END IF;

    SELECT GioNhanPhong, GioTraPhong INTO v_GioNhan, v_GioTra FROM KHACH_SAN WHERE MaKS = v_MaKS;
    SELECT PhanTramPhiTraSom, PhuThuNhanSomPct, PhuThuTraMuonPct, ThueVAT, PhiDichVu
      INTO v_PctTraSom, v_PctNhanSom, v_PctTraMuon, v_VAT, v_PhiDVPct
    FROM CHINH_SACH WHERE MaKS = v_MaKS;

    -- Giá đêm đầu & đêm cuối để tính phụ thu nhận sớm / trả muộn
    SELECT IFNULL(SUM(DonGia), 0) INTO v_GiaDemDau
    FROM PHONG_DEM WHERE MaDP = p_MaDP AND Ngay = (SELECT MIN(Ngay) FROM PHONG_DEM WHERE MaDP = p_MaDP);
    SELECT IFNULL(SUM(DonGia), 0) INTO v_GiaDemCuoi
    FROM PHONG_DEM WHERE MaDP = p_MaDP AND Ngay = (SELECT MAX(Ngay) FROM PHONG_DEM WHERE MaDP = p_MaDP);

    -- N3: Trả sớm -> giải phóng các đêm chưa ở (sau đêm hiện tại, giữ tối thiểu đêm đầu)
    IF CURDATE() < v_NgayTra THEN
        SELECT IFNULL(SUM(DonGia), 0) INTO v_TienChuaO
        FROM PHONG_DEM
        WHERE MaDP = p_MaDP AND Ngay >= CURDATE() AND Ngay > (SELECT MIN(Ngay) FROM PHONG_DEM WHERE MaDP = p_MaDP);

        DELETE FROM PHONG_DEM
        WHERE MaDP = p_MaDP AND Ngay >= CURDATE() AND Ngay > (SELECT MIN(Ngay) FROM (SELECT Ngay FROM PHONG_DEM WHERE MaDP = p_MaDP) x);
    END IF;

    -- N4: Phụ thu nhận sớm (> 2 giờ trước giờ nhận chuẩn)
    IF v_CI IS NOT NULL AND TIME(v_CI) < SUBTIME(v_GioNhan, '02:00:00') AND v_PctNhanSom > 0 THEN
        SET v_PhuThuNS = ROUND(v_GiaDemDau * v_PctNhanSom / 100, -3);
    END IF;

    -- N4: Phụ thu trả muộn (> 2 giờ sau giờ trả chuẩn, vào đúng ngày trả)
    IF CURDATE() = v_NgayTra AND CURTIME() > ADDTIME(v_GioTra, '02:00:00') AND v_PctTraMuon > 0 THEN
        SET v_PhuThuTM = ROUND(v_GiaDemCuoi * v_PctTraMuon / 100, -3);
    END IF;

    -- Trigger trg_dp_after_update chuyển phòng sang DonDep & tạo CONG_VIEC_BUONG_PHONG
    UPDATE DAT_PHONG
       SET TrangThai = 'DaTra', ThoiGianCheckOut = NOW()
     WHERE MaDP = p_MaDP;

    SET v_TienPhong = fn_tien_phong(p_MaDP) + ROUND(v_TienChuaO * v_PctTraSom / 100, -3);
    SET v_TienDV    = fn_tien_dich_vu(p_MaDP);
    SET v_GiamTong  = IFNULL(p_GiamGia, 0) + IFNULL(v_TienGiamKM, 0);

    IF v_GiamTong > v_TienPhong + v_TienDV + v_PhuThuNS + v_PhuThuTM THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tổng giảm giá lớn hơn tổng tiền phòng & dịch vụ.';
    END IF;

    SET v_TamTinh = v_TienPhong + v_TienDV + v_PhuThuNS + v_PhuThuTM - v_GiamTong;
    SET v_PhiDV   = ROUND(v_TamTinh * IFNULL(v_PhiDVPct, 0) / 100, -3);
    SET v_TienVAT = ROUND((v_TamTinh + v_PhiDV) * IFNULL(v_VAT, 0) / 100, -3);
    SET v_TongHD  = v_TamTinh + v_PhiDV + v_TienVAT;

    INSERT INTO HOA_DON (MaKS, SoHoaDon, MaDP, MaNV, SoDem, TienPhong, TienDichVu,
                         PhuThuNhanSom, PhuThuTraMuon, GiamGia, PhiDichVu, ThueVAT, PhuongThucTT)
    VALUES (v_MaKS, fn_sinh_so_hoa_don(v_MaKS), p_MaDP, p_MaNV, fn_so_dem(p_MaDP),
            v_TienPhong, v_TienDV, v_PhuThuNS, v_PhuThuTM, v_GiamTong, v_PhiDV, v_TienVAT,
            IFNULL(NULLIF(p_PhuongThuc, ''), 'TienMat'));
    SET p_MaHD = LAST_INSERT_ID();

    -- Nếu thu tiền ngay khi check-out thì ghi sổ cái THANH_TOAN đúng phần công nợ còn lại
    IF IFNULL(p_ThuNgay, 1) = 1 THEN
        SET v_CongNo = v_TongHD - fn_tong_da_thu(p_MaDP);
        IF v_CongNo > 0 THEN
            INSERT INTO THANH_TOAN (MaKS, MaDP, MaHD, Loai, SoTien, PhuongThuc, GhiChu, MaNV)
            VALUES (v_MaKS, p_MaDP, p_MaHD, 'ThanhToan', v_CongNo,
                    IFNULL(NULLIF(p_PhuongThuc, ''), 'TienMat'),
                    CONCAT('Thanh toán khi check-out HĐ #', p_MaHD), p_MaNV);
        END IF;
    END IF;

    COMMIT;
END//

-- 11) Hủy đặt phòng (N5) - tính phí hủy muộn theo CHINH_SACH, hoàn cọc dư qua THANH_TOAN
CREATE PROCEDURE sp_huy_dat_phong(
    IN p_MaDP INT,
    IN p_LyDo VARCHAR(255),
    IN p_MaNV INT
)
BEGIN
    DECLARE v_MaKS INT;
    DECLARE v_TT VARCHAR(15);
    DECLARE v_NgayNhan DATE;
    DECLARE v_GioNhan TIME;
    DECLARE v_HanGio INT DEFAULT 24;
    DECLARE v_PctHuyMuon DECIMAL(5,2) DEFAULT 50;
    DECLARE v_DaThu DECIMAL(14,0) DEFAULT 0;
    DECLARE v_PhiHuy DECIMAL(14,0) DEFAULT 0;
    DECLARE v_HoanTien DECIMAL(14,0) DEFAULT 0;
    DECLARE v_GioConLai DECIMAL(10,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT MaKS, TrangThai, NgayNhan INTO v_MaKS, v_TT, v_NgayNhan
    FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;

    IF v_TT IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    ELSEIF v_TT NOT IN ('ChoCoc', 'DaDat') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ hủy được phiếu chưa nhận phòng (Chờ cọc / Đã đặt).';
    END IF;

    SELECT GioNhanPhong INTO v_GioNhan FROM KHACH_SAN WHERE MaKS = v_MaKS;
    SELECT HanHuyMienPhiGio, PhanTramPhiHuyMuon
      INTO v_HanGio, v_PctHuyMuon
    FROM CHINH_SACH WHERE MaKS = v_MaKS;

    SET v_GioConLai = TIMESTAMPDIFF(MINUTE, NOW(), TIMESTAMP(v_NgayNhan, IFNULL(v_GioNhan, '14:00:00'))) / 60;
    SET v_DaThu = fn_tong_da_thu(p_MaDP);

    IF v_GioConLai < IFNULL(v_HanGio, 24) AND v_DaThu > 0 THEN
        SET v_PhiHuy = ROUND(v_DaThu * IFNULL(v_PctHuyMuon, 50) / 100, -3);
    END IF;
    SET v_HoanTien = GREATEST(0, v_DaThu - v_PhiHuy);

    -- Giải phóng toàn bộ đêm phòng chưa sử dụng
    DELETE FROM PHONG_DEM WHERE MaDP = p_MaDP;

    UPDATE DAT_PHONG
       SET TrangThai = 'DaHuy',
           GhiChu = CONCAT_WS(' | ', GhiChu,
               CONCAT('Hủy: ', IFNULL(p_LyDo, ''),
                      ' (Phí hủy: ', v_PhiHuy, ', Hoàn: ', v_HoanTien, ')'))
     WHERE MaDP = p_MaDP;

    IF v_HoanTien > 0 THEN
        INSERT INTO THANH_TOAN (MaKS, MaDP, Loai, SoTien, PhuongThuc, GhiChu, MaNV)
        VALUES (v_MaKS, p_MaDP, 'HoanTien', v_HoanTien, 'ChuyenKhoan',
                CONCAT('Hoàn cọc do hủy phiếu (phí hủy: ', v_PhiHuy, ')'), p_MaNV);
    END IF;

    COMMIT;
END//

-- 12) Nhả phòng giữ trực tuyến hết hạn 15 phút
CREATE PROCEDURE sp_nha_phong_het_han()
BEGIN
    DELETE pd FROM PHONG_DEM pd
    JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP
    WHERE dp.TrangThai = 'ChoCoc' AND dp.GiuPhongDen IS NOT NULL AND dp.GiuPhongDen < NOW();

    UPDATE DAT_PHONG
       SET TrangThai = 'DaHuy',
           GhiChu = CONCAT_WS(' | ', GhiChu, 'Tự động hủy: hết thời gian giữ phòng chờ cọc')
     WHERE TrangThai = 'ChoCoc' AND GiuPhongDen IS NOT NULL AND GiuPhongDen < NOW();
END//

-- 13) Tách hóa đơn (N7): tổng tiền sau tách BẰNG tổng hóa đơn ban đầu
CREATE PROCEDURE sp_tach_hoa_don(
    IN p_MaHDGoc INT,
    IN p_TiLePhanTram DECIMAL(5,2),
    IN p_MaNV INT,
    OUT p_MaHD1 INT,
    OUT p_MaHD2 INT
)
BEGIN
    DECLARE v_MaKS INT; DECLARE v_MaDP INT; DECLARE v_SoDem INT; DECLARE v_TT VARCHAR(15);
    DECLARE v_TP DECIMAL(14,0); DECLARE v_TDV DECIMAL(14,0);
    DECLARE v_NS DECIMAL(14,0); DECLARE v_TM DECIMAL(14,0);
    DECLARE v_GG DECIMAL(14,0); DECLARE v_PDV DECIMAL(14,0); DECLARE v_VAT DECIMAL(14,0);
    DECLARE v_PTTT VARCHAR(20);
    DECLARE v_r DECIMAL(8,4);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_TiLePhanTram <= 0 OR p_TiLePhanTram >= 100 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tỷ lệ tách phải nằm trong khoảng (0, 100).';
    END IF;
    SET v_r = p_TiLePhanTram / 100;

    START TRANSACTION;
    SELECT MaKS, MaDP, SoDem, TrangThai, TienPhong, TienDichVu, PhuThuNhanSom, PhuThuTraMuon,
           GiamGia, PhiDichVu, ThueVAT, PhuongThucTT
      INTO v_MaKS, v_MaDP, v_SoDem, v_TT, v_TP, v_TDV, v_NS, v_TM, v_GG, v_PDV, v_VAT, v_PTTT
    FROM HOA_DON WHERE MaHD = p_MaHDGoc FOR UPDATE;

    IF v_TT IS NULL OR v_TT <> 'HoatDong' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ tách được hóa đơn đang hoạt động.';
    END IF;

    UPDATE HOA_DON SET TrangThai = 'DaTach', GhiChu = CONCAT_WS(' | ', GhiChu, CONCAT('Đã tách ', p_TiLePhanTram, '%')) WHERE MaHD = p_MaHDGoc;

    INSERT INTO HOA_DON (MaKS, SoHoaDon, MaDP, MaHDGoc, MaNV, SoDem, TienPhong, TienDichVu,
                         PhuThuNhanSom, PhuThuTraMuon, GiamGia, PhiDichVu, ThueVAT, PhuongThucTT, GhiChu)
    VALUES (v_MaKS, fn_sinh_so_hoa_don(v_MaKS), v_MaDP, p_MaHDGoc, p_MaNV, v_SoDem,
            ROUND(v_TP * v_r, 0), ROUND(v_TDV * v_r, 0), ROUND(v_NS * v_r, 0), ROUND(v_TM * v_r, 0),
            ROUND(v_GG * v_r, 0), ROUND(v_PDV * v_r, 0), ROUND(v_VAT * v_r, 0),
            v_PTTT, CONCAT('Tách phần 1 từ HĐ #', p_MaHDGoc));
    SET p_MaHD1 = LAST_INSERT_ID();

    INSERT INTO HOA_DON (MaKS, SoHoaDon, MaDP, MaHDGoc, MaNV, SoDem, TienPhong, TienDichVu,
                         PhuThuNhanSom, PhuThuTraMuon, GiamGia, PhiDichVu, ThueVAT, PhuongThucTT, GhiChu)
    VALUES (v_MaKS, fn_sinh_so_hoa_don(v_MaKS), v_MaDP, p_MaHDGoc, p_MaNV, v_SoDem,
            v_TP - ROUND(v_TP * v_r, 0), v_TDV - ROUND(v_TDV * v_r, 0),
            v_NS - ROUND(v_NS * v_r, 0), v_TM - ROUND(v_TM * v_r, 0),
            v_GG - ROUND(v_GG * v_r, 0), v_PDV - ROUND(v_PDV * v_r, 0), v_VAT - ROUND(v_VAT * v_r, 0),
            v_PTTT, CONCAT('Tách phần 2 từ HĐ #', p_MaHDGoc));
    SET p_MaHD2 = LAST_INSERT_ID();

    COMMIT;
END//

-- 14) Gộp 2 hóa đơn cùng khách sạn (N7)
CREATE PROCEDURE sp_gop_hoa_don(
    IN p_MaHD1 INT,
    IN p_MaHD2 INT,
    IN p_MaNV INT,
    OUT p_MaHDMoi INT
)
BEGIN
    DECLARE v_KS1 INT; DECLARE v_KS2 INT;
    DECLARE v_DP1 INT; DECLARE v_SD1 INT; DECLARE v_PTTT VARCHAR(20);
    DECLARE v_TP DECIMAL(14,0); DECLARE v_TDV DECIMAL(14,0);
    DECLARE v_NS DECIMAL(14,0); DECLARE v_TM DECIMAL(14,0);
    DECLARE v_GG DECIMAL(14,0); DECLARE v_PDV DECIMAL(14,0); DECLARE v_VAT DECIMAL(14,0);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_MaHD1 = p_MaHD2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vui lòng chọn 2 hóa đơn khác nhau.';
    END IF;

    START TRANSACTION;
    SELECT MaKS, MaDP, SoDem, PhuongThucTT INTO v_KS1, v_DP1, v_SD1, v_PTTT
    FROM HOA_DON WHERE MaHD = p_MaHD1 AND TrangThai = 'HoatDong' FOR UPDATE;
    SELECT MaKS INTO v_KS2
    FROM HOA_DON WHERE MaHD = p_MaHD2 AND TrangThai = 'HoatDong' FOR UPDATE;

    IF v_KS1 IS NULL OR v_KS2 IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cả 2 hóa đơn phải đang hoạt động.';
    END IF;
    IF v_KS1 <> v_KS2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ gộp được 2 hóa đơn cùng khách sạn.';
    END IF;

    SELECT SUM(TienPhong), SUM(TienDichVu), SUM(PhuThuNhanSom), SUM(PhuThuTraMuon),
           SUM(GiamGia), SUM(PhiDichVu), SUM(ThueVAT)
      INTO v_TP, v_TDV, v_NS, v_TM, v_GG, v_PDV, v_VAT
    FROM HOA_DON WHERE MaHD IN (p_MaHD1, p_MaHD2);

    UPDATE HOA_DON SET TrangThai = 'DaGop' WHERE MaHD IN (p_MaHD1, p_MaHD2);

    INSERT INTO HOA_DON (MaKS, SoHoaDon, MaDP, MaHDGoc, MaNV, SoDem, TienPhong, TienDichVu,
                         PhuThuNhanSom, PhuThuTraMuon, GiamGia, PhiDichVu, ThueVAT, PhuongThucTT, GhiChu)
    VALUES (v_KS1, fn_sinh_so_hoa_don(v_KS1), v_DP1, p_MaHD1, p_MaNV, v_SD1,
            v_TP, v_TDV, v_NS, v_TM, v_GG, v_PDV, v_VAT, v_PTTT,
            CONCAT('Gộp từ HĐ #', p_MaHD1, ' & #', p_MaHD2));
    SET p_MaHDMoi = LAST_INSERT_ID();
    COMMIT;
END//

-- 15) Hoàn thành công việc buồng phòng (N8) -> phòng tự về Trong
CREATE PROCEDURE sp_hoan_thanh_don_phong(IN p_MaCV INT, IN p_MaNV INT)
BEGIN
    DECLARE v_PhongID INT;
    DECLARE v_TT VARCHAR(15);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SELECT PhongID, TrangThai INTO v_PhongID, v_TT
    FROM CONG_VIEC_BUONG_PHONG WHERE MaCV = p_MaCV FOR UPDATE;

    IF v_PhongID IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Công việc buồng phòng không tồn tại.';
    END IF;
    IF v_TT = 'HoanThanh' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Công việc này đã hoàn thành trước đó.';
    END IF;

    UPDATE CONG_VIEC_BUONG_PHONG
       SET TrangThai = 'HoanThanh',
           MaNVThucHien = IFNULL(p_MaNV, MaNVThucHien),
           ThoiGianBatDau = IFNULL(ThoiGianBatDau, NOW()),
           ThoiGianHoanThanh = NOW()
     WHERE MaCV = p_MaCV;

    -- Chuyển phòng về Trống nếu đang DonDep và không có khách đang ở
    UPDATE PHONG
       SET TrangThai = 'Trong'
     WHERE PhongID = v_PhongID
       AND TrangThai = 'DonDep';

    COMMIT;
END//

-- 16) Báo cáo doanh thu 12 tháng (lọc theo MaKS; NULL/0 = toàn chuỗi)
CREATE PROCEDURE sp_doanh_thu_theo_thang(IN p_MaKS INT, IN p_Nam INT)
BEGIN
    WITH RECURSIVE thang AS (
        SELECT 1 AS Thang
        UNION ALL
        SELECT Thang + 1 FROM thang WHERE Thang < 12
    )
    SELECT t.Thang,
           COUNT(hd.MaHD) AS SoHoaDon,
           IFNULL(SUM(hd.TienPhong), 0) AS TienPhong,
           IFNULL(SUM(hd.TienDichVu), 0) AS TienDichVu,
           IFNULL(SUM(hd.PhuThuNhanSom + hd.PhuThuTraMuon), 0) AS PhuThu,
           IFNULL(SUM(hd.GiamGia), 0) AS GiamGia,
           IFNULL(SUM(hd.PhiDichVu + hd.ThueVAT), 0) AS ThuePhi,
           IFNULL(SUM(hd.TongTien), 0) AS DoanhThu
    FROM thang t
    LEFT JOIN HOA_DON hd
           ON MONTH(hd.NgayLap) = t.Thang
          AND YEAR(hd.NgayLap) = p_Nam
          AND hd.TrangThai = 'HoatDong'
          AND (p_MaKS IS NULL OR p_MaKS = 0 OR hd.MaKS = p_MaKS)
    GROUP BY t.Thang
    ORDER BY t.Thang;
END//

-- 17) Công suất phòng, ADR, RevPAR theo loại phòng (trừ đêm bảo trì)
CREATE PROCEDURE sp_cong_suat_phong(IN p_MaKS INT, IN p_TuNgay DATE, IN p_DenNgay DATE)
BEGIN
    DECLARE v_SoNgay INT;
    IF p_DenNgay <= p_TuNgay THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khoảng ngày không hợp lệ.';
    END IF;
    SET v_SoNgay = DATEDIFF(p_DenNgay, p_TuNgay);

    SELECT x.MaLoai, x.TenLoai, x.SoPhong, x.DemDaBan,
           GREATEST(0, x.DemTong - x.DemBaoTri) AS DemKhaDung,
           x.DoanhThuPhong,
           ROUND(100 * x.DemDaBan / NULLIF(GREATEST(0, x.DemTong - x.DemBaoTri), 0), 2) AS CongSuat,
           ROUND(x.DoanhThuPhong / NULLIF(x.DemDaBan, 0), 0) AS ADR,
           ROUND(x.DoanhThuPhong / NULLIF(GREATEST(0, x.DemTong - x.DemBaoTri), 0), 0) AS RevPAR
    FROM (
        SELECT lp.MaLoai, lp.TenLoai,
               COUNT(DISTINCT p.PhongID) AS SoPhong,
               COUNT(DISTINCT p.PhongID) * v_SoNgay AS DemTong,
               IFNULL((
                   SELECT SUM(GREATEST(0, DATEDIFF(LEAST(DATE_ADD(bt.DenNgay, INTERVAL 1 DAY), p_DenNgay),
                                                   GREATEST(bt.TuNgay, p_TuNgay))))
                   FROM LICH_BAO_TRI bt
                   JOIN PHONG p2 ON p2.PhongID = bt.PhongID
                   WHERE p2.MaLoai = lp.MaLoai
                     AND (p_MaKS IS NULL OR p_MaKS = 0 OR p2.MaKS = p_MaKS)
                     AND bt.TrangThai IN ('DaLenLich','DangThucHien','HoanThanh')
                     AND bt.TuNgay < p_DenNgay AND bt.DenNgay >= p_TuNgay
               ), 0) AS DemBaoTri,
               IFNULL((
                   SELECT COUNT(*)
                   FROM PHONG_DEM pd
                   JOIN PHONG p3 ON p3.PhongID = pd.PhongID
                   JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP
                   WHERE p3.MaLoai = lp.MaLoai
                     AND (p_MaKS IS NULL OR p_MaKS = 0 OR p3.MaKS = p_MaKS)
                     AND dp.TrangThai IN ('DaDat','DaNhan','DaTra')
                     AND pd.Ngay >= p_TuNgay AND pd.Ngay < p_DenNgay
               ), 0) AS DemDaBan,
               IFNULL((
                   SELECT SUM(pd.DonGia)
                   FROM PHONG_DEM pd
                   JOIN PHONG p4 ON p4.PhongID = pd.PhongID
                   JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP
                   WHERE p4.MaLoai = lp.MaLoai
                     AND (p_MaKS IS NULL OR p_MaKS = 0 OR p4.MaKS = p_MaKS)
                     AND dp.TrangThai IN ('DaDat','DaNhan','DaTra')
                     AND pd.Ngay >= p_TuNgay AND pd.Ngay < p_DenNgay
               ), 0) AS DoanhThuPhong
        FROM LOAI_PHONG lp
        JOIN PHONG p ON p.MaLoai = lp.MaLoai
        WHERE (p_MaKS IS NULL OR p_MaKS = 0 OR p.MaKS = p_MaKS)
        GROUP BY lp.MaLoai, lp.TenLoai
    ) x
    ORDER BY x.MaLoai;
END//

-- 18) So sánh KPI (Công suất, ADR, RevPAR, Doanh thu, Hủy/No-show) giữa các khách sạn
CREATE PROCEDURE sp_bao_cao_kpi_chuoi(IN p_TuNgay DATE, IN p_DenNgay DATE)
BEGIN
    DECLARE v_SoNgay INT;
    IF p_DenNgay <= p_TuNgay THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khoảng ngày không hợp lệ.';
    END IF;
    SET v_SoNgay = DATEDIFF(p_DenNgay, p_TuNgay);

    SELECT ks.MaKS, ks.MaCode, ks.TenKS, ks.ThanhPho,
           (SELECT COUNT(*) FROM PHONG p WHERE p.MaKS = ks.MaKS) AS SoPhong,
           (SELECT COUNT(*) FROM PHONG_DEM pd
             JOIN PHONG p ON p.PhongID = pd.PhongID
             JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP
             WHERE p.MaKS = ks.MaKS AND dp.TrangThai IN ('DaDat','DaNhan','DaTra')
               AND pd.Ngay >= p_TuNgay AND pd.Ngay < p_DenNgay) AS DemDaBan,
           (SELECT IFNULL(SUM(pd.DonGia), 0) FROM PHONG_DEM pd
             JOIN PHONG p ON p.PhongID = pd.PhongID
             JOIN DAT_PHONG dp ON dp.MaDP = pd.MaDP
             WHERE p.MaKS = ks.MaKS AND dp.TrangThai IN ('DaDat','DaNhan','DaTra')
               AND pd.Ngay >= p_TuNgay AND pd.Ngay < p_DenNgay) AS DoanhThuPhong,
           (SELECT IFNULL(SUM(hd.TongTien), 0) FROM HOA_DON hd
             WHERE hd.MaKS = ks.MaKS AND hd.TrangThai = 'HoatDong'
               AND DATE(hd.NgayLap) >= p_TuNgay AND DATE(hd.NgayLap) < p_DenNgay) AS TongDoanhThu,
           (SELECT COUNT(*) FROM DAT_PHONG dp
             WHERE dp.MaKS = ks.MaKS AND dp.NgayNhan >= p_TuNgay AND dp.NgayNhan < p_DenNgay) AS TongPhieu,
           (SELECT COUNT(*) FROM DAT_PHONG dp
             WHERE dp.MaKS = ks.MaKS AND dp.TrangThai = 'DaHuy'
               AND dp.NgayNhan >= p_TuNgay AND dp.NgayNhan < p_DenNgay) AS PhieuHuy,
           (SELECT COUNT(*) FROM DAT_PHONG dp
             WHERE dp.MaKS = ks.MaKS AND dp.TrangThai = 'NoShow'
               AND dp.NgayNhan >= p_TuNgay AND dp.NgayNhan < p_DenNgay) AS PhieuNoShow,
           v_SoNgay AS SoNgay
    FROM KHACH_SAN ks
    ORDER BY ks.MaKS;
END//

-- 19) Điều chỉnh giá tất cả loại phòng của 1 khách sạn theo % (CURSOR)
CREATE PROCEDURE sp_dieu_chinh_gia(IN p_MaKS INT, IN p_PhanTram DECIMAL(5,2))
BEGIN
    DECLARE v_Xong   INT DEFAULT 0;
    DECLARE v_MaLoai VARCHAR(10);
    DECLARE v_Gia    DECIMAL(12,0);
    DECLARE cur CURSOR FOR
        SELECT MaLoai, GiaCoBan FROM KHACH_SAN_LOAI_PHONG WHERE MaKS = p_MaKS;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_Xong = 1;

    IF p_PhanTram <= -100 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phần trăm điều chỉnh không hợp lệ.';
    END IF;

    OPEN cur;
    vong_lap: LOOP
        FETCH cur INTO v_MaLoai, v_Gia;
        IF v_Xong = 1 THEN LEAVE vong_lap; END IF;
        UPDATE KHACH_SAN_LOAI_PHONG
           SET GiaCoBan = GREATEST(1000, ROUND(v_Gia * (1 + p_PhanTram / 100), -3))
         WHERE MaKS = p_MaKS AND MaLoai = v_MaLoai;
    END LOOP;
    CLOSE cur;
END//

DELIMITER ;

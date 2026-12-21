-- =====================================================================
--  File 02_functions_procedures.sql : HÀM (FUNCTION) & THỦ TỤC (PROCEDURE)
-- =====================================================================
USE hotel_db;

DROP FUNCTION  IF EXISTS fn_phong_trong;
DROP FUNCTION  IF EXISTS fn_so_dem;
DROP FUNCTION  IF EXISTS fn_tien_phong;
DROP FUNCTION  IF EXISTS fn_tien_dich_vu;
DROP FUNCTION  IF EXISTS fn_tong_chi_tieu;
DROP FUNCTION  IF EXISTS fn_hang_khach_hang;
DROP PROCEDURE IF EXISTS sp_tim_phong_trong;
DROP PROCEDURE IF EXISTS sp_tao_dat_phong;
DROP PROCEDURE IF EXISTS sp_check_in;
DROP PROCEDURE IF EXISTS sp_them_dich_vu;
DROP PROCEDURE IF EXISTS sp_check_out;
DROP PROCEDURE IF EXISTS sp_huy_dat_phong;
DROP PROCEDURE IF EXISTS sp_doanh_thu_theo_thang;
DROP PROCEDURE IF EXISTS sp_cong_suat_phong;
DROP PROCEDURE IF EXISTS sp_dieu_chinh_gia;

DELIMITER //

-- =====================================================================
--                              FUNCTIONS
-- =====================================================================

-- 1) Kiểm tra phòng có trống trong khoảng [TuNgay, DenNgay) không
--    p_BoQuaMaDP: bỏ qua chính phiếu đặt đang xét (dùng khi kiểm tra trong trigger)
CREATE FUNCTION fn_phong_trong(p_MaPhong VARCHAR(10), p_TuNgay DATE,
                               p_DenNgay DATE, p_BoQuaMaDP INT)
RETURNS TINYINT(1)
READS SQL DATA
BEGIN
    DECLARE v_SoLuong INT DEFAULT 0;
    SELECT COUNT(*) INTO v_SoLuong
    FROM CHI_TIET_DAT_PHONG ct
    JOIN DAT_PHONG dp ON dp.MaDP = ct.MaDP
    WHERE ct.MaPhong = p_MaPhong
      AND dp.TrangThai IN ('DaDat','DaNhan')
      AND dp.MaDP <> IFNULL(p_BoQuaMaDP, 0)
      AND dp.NgayNhan < p_DenNgay          -- 2 khoảng thời gian giao nhau
      AND dp.NgayTra  > p_TuNgay;
    RETURN v_SoLuong = 0;
END//

-- 2) Số đêm lưu trú (ưu tiên thời gian check-in/out thực tế)
CREATE FUNCTION fn_so_dem(p_MaDP INT)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_SoDem INT;
    SELECT GREATEST(1, DATEDIFF(IFNULL(DATE(ThoiGianCheckOut), NgayTra),
                                IFNULL(DATE(ThoiGianCheckIn),  NgayNhan)))
      INTO v_SoDem
    FROM DAT_PHONG WHERE MaDP = p_MaDP;
    RETURN v_SoDem;
END//

-- 3) Tiền phòng của 1 phiếu đặt = số đêm * tổng đơn giá các phòng
CREATE FUNCTION fn_tien_phong(p_MaDP INT)
RETURNS DECIMAL(14,0)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(14,0);
    SELECT IFNULL(SUM(DonGia), 0) * fn_so_dem(p_MaDP) INTO v_Tong
    FROM CHI_TIET_DAT_PHONG WHERE MaDP = p_MaDP;
    RETURN v_Tong;
END//

-- 4) Tiền dịch vụ của 1 phiếu đặt
CREATE FUNCTION fn_tien_dich_vu(p_MaDP INT)
RETURNS DECIMAL(14,0)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(14,0);
    SELECT IFNULL(SUM(ThanhTien), 0) INTO v_Tong
    FROM SU_DUNG_DICH_VU WHERE MaDP = p_MaDP;
    RETURN v_Tong;
END//

-- 5) Tổng chi tiêu của khách hàng (theo hóa đơn)
CREATE FUNCTION fn_tong_chi_tieu(p_MaKH INT)
RETURNS DECIMAL(16,0)
READS SQL DATA
BEGIN
    DECLARE v_Tong DECIMAL(16,0);
    SELECT IFNULL(SUM(hd.TongTien), 0) INTO v_Tong
    FROM HOA_DON hd JOIN DAT_PHONG dp ON dp.MaDP = hd.MaDP
    WHERE dp.MaKH = p_MaKH;
    RETURN v_Tong;
END//

-- 6) Xếp hạng khách hàng theo tổng chi tiêu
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

-- =====================================================================
--                              PROCEDURES
-- =====================================================================

-- 1) Tìm phòng trống theo khoảng ngày, loại phòng (NULL = tất cả)
CREATE PROCEDURE sp_tim_phong_trong(IN p_TuNgay DATE, IN p_DenNgay DATE,
                                    IN p_MaLoai VARCHAR(10))
BEGIN
    IF p_TuNgay IS NULL OR p_DenNgay IS NULL OR p_DenNgay <= p_TuNgay THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khoảng ngày không hợp lệ (ngày trả phải sau ngày nhận).';
    END IF;

    SELECT p.MaPhong, p.Tang, p.TrangThai, lp.MaLoai, lp.TenLoai,
           lp.GiaNgay, lp.SucChua, lp.DienTich
    FROM PHONG p
    JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
    WHERE p.TrangThai <> 'BaoTri'
      AND (p_MaLoai IS NULL OR p_MaLoai = '' OR p.MaLoai = p_MaLoai)
      AND fn_phong_trong(p.MaPhong, p_TuNgay, p_DenNgay, NULL)
    ORDER BY p.Tang, p.MaPhong;
END//

-- 2) Tạo phiếu đặt phòng (TRANSACTION)
--    p_DanhSachPhong: danh sách mã phòng cách nhau dấu phẩy, ví dụ '101,102'
CREATE PROCEDURE sp_tao_dat_phong(
    IN  p_MaKH INT, IN p_MaNV INT,
    IN  p_NgayNhan DATE, IN p_NgayTra DATE,
    IN  p_SoNguoi INT, IN p_TienCoc DECIMAL(12,0),
    IN  p_GhiChu VARCHAR(255), IN p_DanhSachPhong VARCHAR(500),
    OUT p_MaDP INT)
BEGIN
    DECLARE v_Phong   VARCHAR(10);
    DECLARE v_ConLai  VARCHAR(500);
    DECLARE v_SucChua INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;            -- trả lỗi gốc về cho ứng dụng
    END;

    IF p_NgayNhan < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không thể đặt phòng cho ngày trong quá khứ.';
    END IF;
    IF TRIM(IFNULL(p_DanhSachPhong, '')) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phải chọn ít nhất 1 phòng.';
    END IF;

    START TRANSACTION;

    INSERT INTO DAT_PHONG (MaKH, MaNV, NgayNhan, NgayTra, SoNguoi, TienCoc, GhiChu)
    VALUES (p_MaKH, p_MaNV, p_NgayNhan, p_NgayTra, IFNULL(p_SoNguoi, 1),
            IFNULL(p_TienCoc, 0), p_GhiChu);
    SET p_MaDP = LAST_INSERT_ID();

    -- Tách chuỗi danh sách phòng và thêm từng phòng
    SET v_ConLai = CONCAT(REPLACE(p_DanhSachPhong, ' ', ''), ',');
    WHILE LOCATE(',', v_ConLai) > 0 DO
        SET v_Phong  = SUBSTRING_INDEX(v_ConLai, ',', 1);
        SET v_ConLai = SUBSTRING(v_ConLai, LOCATE(',', v_ConLai) + 1);
        IF v_Phong <> '' THEN
            -- Trigger trg_ctdp_before_insert sẽ kiểm tra phòng trống + gán giá
            INSERT INTO CHI_TIET_DAT_PHONG (MaDP, MaPhong, DonGia)
            SELECT p_MaDP, p.MaPhong, lp.GiaNgay
            FROM PHONG p JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
            WHERE p.MaPhong = v_Phong;
            IF ROW_COUNT() = 0 THEN
                SET @msg = CONCAT('Phòng ', v_Phong, ' không tồn tại.');
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
            END IF;
        END IF;
    END WHILE;

    -- Kiểm tra sức chứa
    SELECT SUM(lp.SucChua) INTO v_SucChua
    FROM CHI_TIET_DAT_PHONG ct
    JOIN PHONG p ON p.MaPhong = ct.MaPhong
    JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
    WHERE ct.MaDP = p_MaDP;
    IF v_SucChua < IFNULL(p_SoNguoi, 1) THEN
        SET @msg = CONCAT('Số người (', p_SoNguoi, ') vượt quá sức chứa các phòng đã chọn (', v_SucChua, ').');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
    END IF;

    COMMIT;
END//

-- 3) Check-in
CREATE PROCEDURE sp_check_in(IN p_MaDP INT)
BEGIN
    DECLARE v_TrangThai VARCHAR(10);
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
    FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;      -- khóa dòng

    IF v_TrangThai IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    ELSEIF v_TrangThai <> 'DaDat' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ check-in được phiếu ở trạng thái Đã đặt.';
    ELSEIF CURDATE() < v_NgayNhan THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chưa đến ngày nhận phòng.';
    ELSEIF CURDATE() >= v_NgayTra THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Đã quá ngày trả phòng, không thể check-in.';
    END IF;

    -- Phòng phải đang trống (khách trước đã trả, không bảo trì)
    SELECT GROUP_CONCAT(p.MaPhong) INTO v_PhongBan
    FROM CHI_TIET_DAT_PHONG ct JOIN PHONG p ON p.MaPhong = ct.MaPhong
    WHERE ct.MaDP = p_MaDP AND p.TrangThai IN ('DangO','BaoTri');
    IF v_PhongBan IS NOT NULL THEN
        SET @msg = CONCAT('Phòng chưa sẵn sàng (đang có khách / bảo trì): ', v_PhongBan);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
    END IF;

    -- Trigger trg_dp_after_update sẽ chuyển các phòng sang 'DangO'
    UPDATE DAT_PHONG
       SET TrangThai = 'DaNhan', ThoiGianCheckIn = NOW()
     WHERE MaDP = p_MaDP;

    COMMIT;
END//

-- 4) Ghi nhận sử dụng dịch vụ
CREATE PROCEDURE sp_them_dich_vu(IN p_MaDP INT, IN p_MaDV INT, IN p_SoLuong INT)
BEGIN
    DECLARE v_DonGia DECIMAL(12,0);
    SELECT DonGia INTO v_DonGia FROM DICH_VU WHERE MaDV = p_MaDV;
    IF v_DonGia IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dịch vụ không tồn tại.';
    END IF;
    -- Trigger trg_sddv_before_insert kiểm tra phiếu đang ở trạng thái Đã nhận
    INSERT INTO SU_DUNG_DICH_VU (MaDP, MaDV, SoLuong, DonGia)
    VALUES (p_MaDP, p_MaDV, p_SoLuong, v_DonGia);
END//

-- 5) Check-out + lập hóa đơn (TRANSACTION)
CREATE PROCEDURE sp_check_out(
    IN p_MaDP INT, IN p_MaNV INT, IN p_GiamGia DECIMAL(14,0),
    IN p_PhuongThuc VARCHAR(20), OUT p_MaHD INT)
BEGIN
    DECLARE v_TrangThai VARCHAR(10);
    DECLARE v_TienPhong DECIMAL(14,0);
    DECLARE v_TienDV    DECIMAL(14,0);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT TrangThai INTO v_TrangThai
    FROM DAT_PHONG WHERE MaDP = p_MaDP FOR UPDATE;

    IF v_TrangThai IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    ELSEIF v_TrangThai <> 'DaNhan' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ check-out được phiếu đang ở trạng thái Đã nhận phòng.';
    END IF;

    -- Trigger chuyển phòng sang 'DonDep'
    UPDATE DAT_PHONG
       SET TrangThai = 'DaTra', ThoiGianCheckOut = NOW()
     WHERE MaDP = p_MaDP;

    SET v_TienPhong = fn_tien_phong(p_MaDP);
    SET v_TienDV    = fn_tien_dich_vu(p_MaDP);

    IF IFNULL(p_GiamGia, 0) > v_TienPhong + v_TienDV THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Số tiền giảm giá lớn hơn tổng tiền.';
    END IF;

    INSERT INTO HOA_DON (MaDP, MaNV, SoDem, TienPhong, TienDichVu, GiamGia, PhuongThucTT)
    VALUES (p_MaDP, p_MaNV, fn_so_dem(p_MaDP), v_TienPhong, v_TienDV,
            IFNULL(p_GiamGia, 0), IFNULL(p_PhuongThuc, 'TienMat'));
    SET p_MaHD = LAST_INSERT_ID();

    COMMIT;
END//

-- 6) Hủy đặt phòng
CREATE PROCEDURE sp_huy_dat_phong(IN p_MaDP INT, IN p_LyDo VARCHAR(200))
BEGIN
    DECLARE v_TrangThai VARCHAR(10);
    SELECT TrangThai INTO v_TrangThai FROM DAT_PHONG WHERE MaDP = p_MaDP;
    IF v_TrangThai IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phiếu đặt phòng không tồn tại.';
    ELSEIF v_TrangThai <> 'DaDat' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ hủy được phiếu chưa nhận phòng.';
    END IF;
    UPDATE DAT_PHONG
       SET TrangThai = 'DaHuy',
           GhiChu = CONCAT_WS(' | ', GhiChu, CONCAT('Hủy: ', IFNULL(p_LyDo, '')))
     WHERE MaDP = p_MaDP;
END//

-- 7) Báo cáo doanh thu 12 tháng của 1 năm (dùng CTE đệ quy sinh tháng)
CREATE PROCEDURE sp_doanh_thu_theo_thang(IN p_Nam INT)
BEGIN
    WITH RECURSIVE thang AS (
        SELECT 1 AS Thang
        UNION ALL
        SELECT Thang + 1 FROM thang WHERE Thang < 12
    )
    SELECT t.Thang,
           COUNT(hd.MaHD)                 AS SoHoaDon,
           IFNULL(SUM(hd.TienPhong), 0)   AS TienPhong,
           IFNULL(SUM(hd.TienDichVu), 0)  AS TienDichVu,
           IFNULL(SUM(hd.GiamGia), 0)     AS GiamGia,
           IFNULL(SUM(hd.TongTien), 0)    AS DoanhThu
    FROM thang t
    LEFT JOIN HOA_DON hd
           ON MONTH(hd.NgayLap) = t.Thang AND YEAR(hd.NgayLap) = p_Nam
    GROUP BY t.Thang
    ORDER BY t.Thang;
END//

-- 8) Công suất phòng theo loại trong khoảng [TuNgay, DenNgay)
CREATE PROCEDURE sp_cong_suat_phong(IN p_TuNgay DATE, IN p_DenNgay DATE)
BEGIN
    IF p_DenNgay <= p_TuNgay THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khoảng ngày không hợp lệ.';
    END IF;

    SELECT x.MaLoai, x.TenLoai, x.SoPhong, x.DemDaBan,
           x.SoPhong * DATEDIFF(p_DenNgay, p_TuNgay) AS DemKhaDung,
           ROUND(100 * x.DemDaBan / NULLIF(x.SoPhong * DATEDIFF(p_DenNgay, p_TuNgay), 0), 2) AS CongSuat
    FROM (
        SELECT lp.MaLoai, lp.TenLoai,
               (SELECT COUNT(*) FROM PHONG WHERE MaLoai = lp.MaLoai) AS SoPhong,
               IFNULL(SUM(GREATEST(0, DATEDIFF(LEAST(dp.NgayTra, p_DenNgay),
                                               GREATEST(dp.NgayNhan, p_TuNgay)))), 0) AS DemDaBan
        FROM LOAI_PHONG lp
        LEFT JOIN PHONG p               ON p.MaLoai = lp.MaLoai
        LEFT JOIN CHI_TIET_DAT_PHONG ct ON ct.MaPhong = p.MaPhong
        LEFT JOIN DAT_PHONG dp          ON dp.MaDP = ct.MaDP
                                       AND dp.TrangThai IN ('DaNhan','DaTra')
                                       AND dp.NgayNhan < p_DenNgay
                                       AND dp.NgayTra  > p_TuNgay
        GROUP BY lp.MaLoai, lp.TenLoai
    ) x
    ORDER BY x.MaLoai;
END//

-- 9) Điều chỉnh giá tất cả loại phòng theo % (minh họa CURSOR)
--    Mỗi lần UPDATE sẽ kích hoạt trigger ghi LICH_SU_GIA
CREATE PROCEDURE sp_dieu_chinh_gia(IN p_PhanTram DECIMAL(5,2))
BEGIN
    DECLARE v_Xong   INT DEFAULT 0;
    DECLARE v_MaLoai VARCHAR(10);
    DECLARE v_Gia    DECIMAL(12,0);
    DECLARE cur CURSOR FOR SELECT MaLoai, GiaNgay FROM LOAI_PHONG;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_Xong = 1;

    IF p_PhanTram <= -100 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phần trăm điều chỉnh không hợp lệ.';
    END IF;

    OPEN cur;
    vong_lap: LOOP
        FETCH cur INTO v_MaLoai, v_Gia;
        IF v_Xong = 1 THEN LEAVE vong_lap; END IF;
        -- làm tròn đến nghìn đồng
        UPDATE LOAI_PHONG
           SET GiaNgay = ROUND(v_Gia * (1 + p_PhanTram / 100), -3)
         WHERE MaLoai = v_MaLoai;
    END LOOP;
    CLOSE cur;
END//

DELIMITER ;

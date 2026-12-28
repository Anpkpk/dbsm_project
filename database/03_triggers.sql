-- =====================================================================
--  File 03_triggers.sql : TRIGGER toàn vẹn nghiệp vụ & nhật ký chuỗi KS
--  Biến phiên: @app_user (tên đăng nhập), @app_ks (MaKS đang thao tác)
-- =====================================================================
USE hotel_db;

DROP TRIGGER IF EXISTS trg_ctdp_before_insert;
DROP TRIGGER IF EXISTS trg_dp_before_update;
DROP TRIGGER IF EXISTS trg_dp_after_insert;
DROP TRIGGER IF EXISTS trg_dp_after_update;
DROP TRIGGER IF EXISTS trg_sddv_before_insert;
DROP TRIGGER IF EXISTS trg_kslp_after_update;
DROP TRIGGER IF EXISTS trg_lp_after_update;
DROP TRIGGER IF EXISTS trg_hd_before_delete;
DROP TRIGGER IF EXISTS trg_hd_before_update;
DROP TRIGGER IF EXISTS trg_hd_after_insert;
DROP TRIGGER IF EXISTS trg_tt_before_update;
DROP TRIGGER IF EXISTS trg_tt_before_delete;
DROP TRIGGER IF EXISTS trg_tt_after_insert;
DROP TRIGGER IF EXISTS trg_p_before_update;

DELIMITER //

-- 1) Thêm phòng vào phiếu đặt:
--    Khóa dòng PHONG (FOR UPDATE) ngay đầu trigger để chống race condition (L2),
--    kiểm tra cùng MaKS, không bảo trì, phiếu ở trạng thái DaDat/ChoCoc.
CREATE TRIGGER trg_ctdp_before_insert
BEFORE INSERT ON CHI_TIET_DAT_PHONG
FOR EACH ROW
BEGIN
    DECLARE v_MaKSDP      INT;
    DECLARE v_MaKSP       INT;
    DECLARE v_NgayNhan    DATE;
    DECLARE v_NgayTra     DATE;
    DECLARE v_TrangThaiDP VARCHAR(15);
    DECLARE v_TrangThaiP  VARCHAR(15);
    DECLARE v_MaLoai      VARCHAR(10);

    -- Khóa dòng PHONG đầu tiên để tuần tự hóa 2 phiên đặt đồng thời
    SELECT MaKS, TrangThai, MaLoai
      INTO v_MaKSP, v_TrangThaiP, v_MaLoai
    FROM PHONG WHERE PhongID = NEW.PhongID FOR UPDATE;

    IF v_MaKSP IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng không tồn tại.';
    END IF;

    SELECT MaKS, NgayNhan, NgayTra, TrangThai
      INTO v_MaKSDP, v_NgayNhan, v_NgayTra, v_TrangThaiDP
    FROM DAT_PHONG WHERE MaDP = NEW.MaDP;

    IF v_TrangThaiDP IS NULL OR v_TrangThaiDP NOT IN ('ChoCoc', 'DaDat') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ thêm phòng vào phiếu ở trạng thái Chờ cọc / Đã đặt.';
    END IF;

    IF v_MaKSP <> v_MaKSDP THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng không thuộc cùng khách sạn với phiếu đặt phòng.';
    END IF;

    IF v_TrangThaiP = 'BaoTri' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng đang bảo trì, không thể đặt.';
    END IF;

    IF NOT fn_phong_trong(NEW.PhongID, v_NgayNhan, v_NgayTra, NEW.MaDP) THEN
        SET @msg = CONCAT('Phòng đã có người đặt hoặc có lịch bảo trì trong khoảng ',
                          DATE_FORMAT(v_NgayNhan, '%d/%m/%Y'), ' - ',
                          DATE_FORMAT(v_NgayTra, '%d/%m/%Y'), '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
    END IF;

    IF NEW.DonGia IS NULL OR NEW.DonGia = 0 THEN
        SET NEW.DonGia = fn_gia_dem(v_MaKSP, v_MaLoai, v_NgayNhan);
    END IF;
END//

-- 2) Kiểm soát luồng trạng thái phiếu đặt (máy trạng thái)
CREATE TRIGGER trg_dp_before_update
BEFORE UPDATE ON DAT_PHONG
FOR EACH ROW
BEGIN
    IF NEW.TrangThai <> OLD.TrangThai THEN
        IF NOT (
               (OLD.TrangThai = 'ChoCoc' AND NEW.TrangThai IN ('DaDat', 'DaHuy'))
            OR (OLD.TrangThai = 'DaDat'  AND NEW.TrangThai = 'ChoCoc' AND @allow_init_chococ = 1 AND NEW.Nguon = 'Website' AND OLD.GiuPhongDen IS NULL AND NEW.GiuPhongDen IS NOT NULL)
            OR (OLD.TrangThai = 'DaDat'  AND NEW.TrangThai IN ('DaNhan', 'DaHuy', 'NoShow'))
            OR (OLD.TrangThai = 'DaNhan' AND NEW.TrangThai = 'DaTra')
        ) THEN
            SET @msg = CONCAT('Không thể chuyển trạng thái phiếu từ ', OLD.TrangThai,
                              ' sang ', NEW.TrangThai, '.');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
        END IF;
    END IF;

    IF OLD.TrangThai <> 'DaDat' AND OLD.TrangThai <> 'ChoCoc' AND (NEW.NgayNhan <> OLD.NgayNhan) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không thể sửa ngày nhận của phiếu đã nhận phòng / kết thúc.';
    END IF;
END//

-- 3) Nhật ký tạo phiếu đặt (kèm MaKS)
CREATE TRIGGER trg_dp_after_insert
AFTER INSERT ON DAT_PHONG
FOR EACH ROW
BEGIN
    INSERT INTO NHAT_KY_HE_THONG (MaKS, BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien)
    VALUES (NEW.MaKS, 'DAT_PHONG', 'INSERT', NEW.MaDP,
            CONCAT('Tạo phiếu ', NEW.MaPhieu, ' KH#', NEW.MaKH, ' (', NEW.NgayNhan, ' → ', NEW.NgayTra, ', ', NEW.Nguon, ')'),
            IFNULL(@app_user, USER()));
END//

-- 4) Đồng bộ trạng thái PHONG, tự động tạo việc buồng phòng khi check-out & ghi nhật ký
CREATE TRIGGER trg_dp_after_update
AFTER UPDATE ON DAT_PHONG
FOR EACH ROW
BEGIN
    IF NEW.TrangThai <> OLD.TrangThai THEN
        IF NEW.TrangThai = 'DaNhan' THEN
            UPDATE PHONG SET TrangThai = 'DangO'
             WHERE PhongID IN (SELECT PhongID FROM CHI_TIET_DAT_PHONG WHERE MaDP = NEW.MaDP);
        ELSEIF NEW.TrangThai = 'DaTra' THEN
            UPDATE PHONG SET TrangThai = 'DonDep'
             WHERE PhongID IN (SELECT PhongID FROM CHI_TIET_DAT_PHONG WHERE MaDP = NEW.MaDP);
            -- N8: tự động tạo công việc dọn phòng cho từng phòng của phiếu
            INSERT INTO CONG_VIEC_BUONG_PHONG (MaKS, PhongID, MaDP, LoaiViec, TrangThai, GhiChu)
            SELECT NEW.MaKS, ct.PhongID, NEW.MaDP, 'DonTraPhong', 'ChoDon',
                   CONCAT('Tự động tạo sau check-out phiếu ', NEW.MaPhieu)
            FROM CHI_TIET_DAT_PHONG ct WHERE ct.MaDP = NEW.MaDP;
        END IF;

        INSERT INTO NHAT_KY_HE_THONG (MaKS, BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien)
        VALUES (NEW.MaKS, 'DAT_PHONG', 'UPDATE', NEW.MaDP,
                CONCAT('Phiếu ', NEW.MaPhieu, ': ', OLD.TrangThai, ' -> ', NEW.TrangThai),
                IFNULL(@app_user, USER()));
    END IF;
END//

-- 5) Chỉ ghi dịch vụ cho phiếu đang ở (Đã nhận phòng)
CREATE TRIGGER trg_sddv_before_insert
BEFORE INSERT ON SU_DUNG_DICH_VU
FOR EACH ROW
BEGIN
    DECLARE v_TrangThai VARCHAR(15);
    DECLARE v_MaKS INT;
    DECLARE v_DonGia DECIMAL(12,0);

    SELECT TrangThai, MaKS INTO v_TrangThai, v_MaKS FROM DAT_PHONG WHERE MaDP = NEW.MaDP;
    IF v_TrangThai IS NULL OR v_TrangThai <> 'DaNhan' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ ghi dịch vụ cho phiếu đang lưu trú (Đã nhận phòng).';
    END IF;

    IF NEW.DonGia IS NULL THEN
        SELECT DonGia INTO v_DonGia FROM KHACH_SAN_DICH_VU WHERE MaKS = v_MaKS AND MaDV = NEW.MaDV;
        IF v_DonGia IS NULL THEN
            SELECT DonGia INTO v_DonGia FROM DICH_VU WHERE MaDV = NEW.MaDV;
        END IF;
        SET NEW.DonGia = v_DonGia;
    END IF;
END//

-- 6) Lịch sử thay đổi giá cơ bản theo khách sạn
CREATE TRIGGER trg_kslp_after_update
AFTER UPDATE ON KHACH_SAN_LOAI_PHONG
FOR EACH ROW
BEGIN
    IF NEW.GiaCoBan <> OLD.GiaCoBan THEN
        INSERT INTO LICH_SU_GIA (MaKS, MaLoai, GiaCu, GiaMoi, NguoiSua)
        VALUES (NEW.MaKS, NEW.MaLoai, OLD.GiaCoBan, NEW.GiaCoBan, IFNULL(@app_user, USER()));
    END IF;
END//

-- 7) Lịch sử thay đổi giá mặc định toàn chuỗi
CREATE TRIGGER trg_lp_after_update
AFTER UPDATE ON LOAI_PHONG
FOR EACH ROW
BEGIN
    IF NEW.GiaNgay <> OLD.GiaNgay THEN
        INSERT INTO LICH_SU_GIA (MaKS, MaLoai, GiaCu, GiaMoi, NguoiSua)
        VALUES (NULL, NEW.MaLoai, OLD.GiaNgay, NEW.GiaNgay, IFNULL(@app_user, USER()));
    END IF;
END//

-- 8) Hóa đơn là chứng từ: không được xóa, không được sửa số tiền
CREATE TRIGGER trg_hd_before_delete
BEFORE DELETE ON HOA_DON
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không được phép xóa hóa đơn đã lập.';
END//

CREATE TRIGGER trg_hd_before_update
BEFORE UPDATE ON HOA_DON
FOR EACH ROW
BEGIN
    IF NEW.TienPhong <> OLD.TienPhong OR NEW.TienDichVu <> OLD.TienDichVu
       OR NEW.PhuThuNhanSom <> OLD.PhuThuNhanSom OR NEW.PhuThuTraMuon <> OLD.PhuThuTraMuon
       OR NEW.GiamGia <> OLD.GiamGia OR NEW.PhiDichVu <> OLD.PhiDichVu
       OR NEW.ThueVAT <> OLD.ThueVAT OR NEW.MaDP <> OLD.MaDP THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không được phép sửa số tiền của hóa đơn đã lập.';
    END IF;
END//

CREATE TRIGGER trg_hd_after_insert
AFTER INSERT ON HOA_DON
FOR EACH ROW
BEGIN
    INSERT INTO NHAT_KY_HE_THONG (MaKS, BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien)
    VALUES (NEW.MaKS, 'HOA_DON', 'INSERT', NEW.MaHD,
            CONCAT('Lập ', NEW.SoHoaDon, ' (phiếu #', NEW.MaDP, '), tổng ', NEW.TongTien),
            IFNULL(@app_user, USER()));
END//

-- 9) Sổ cái THANH_TOAN bất biến: không sửa, không xóa
CREATE TRIGGER trg_tt_before_update
BEFORE UPDATE ON THANH_TOAN
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Giao dịch thanh toán không được phép sửa; hãy ghi giao dịch đảo.';
END//

CREATE TRIGGER trg_tt_before_delete
BEFORE DELETE ON THANH_TOAN
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Giao dịch thanh toán không được phép xóa; hãy ghi giao dịch đảo.';
END//

CREATE TRIGGER trg_tt_after_insert
AFTER INSERT ON THANH_TOAN
FOR EACH ROW
BEGIN
    INSERT INTO NHAT_KY_HE_THONG (MaKS, BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien)
    VALUES (NEW.MaKS, 'THANH_TOAN', 'INSERT', NEW.MaTT,
            CONCAT(NEW.Loai, ' ', NEW.SoTien, ' đ (', NEW.PhuongThuc, ') phiếu #', NEW.MaDP),
            IFNULL(@app_user, USER()));
END//

-- 10) Không cho chuyển phòng đang có khách sang Trống/Bảo trì/Dọn dẹp bằng tay
CREATE TRIGGER trg_p_before_update
BEFORE UPDATE ON PHONG
FOR EACH ROW
BEGIN
    IF OLD.TrangThai = 'DangO' AND NEW.TrangThai IN ('Trong', 'BaoTri', 'DonDep')
       AND EXISTS (
           SELECT 1 FROM CHI_TIET_DAT_PHONG ct
           JOIN DAT_PHONG dp ON dp.MaDP = ct.MaDP
           WHERE ct.PhongID = NEW.PhongID AND dp.TrangThai = 'DaNhan'
       ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng đang có khách lưu trú, hãy check-out trước.';
    END IF;
END//

DELIMITER ;

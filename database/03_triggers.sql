-- =====================================================================
--  File 03_triggers.sql : TRIGGER đảm bảo toàn vẹn nghiệp vụ & nhật ký
--  Ghi chú: biến phiên @app_user do ứng dụng web gán = tên đăng nhập
--           của nhân viên, giúp nhật ký biết ai thao tác.
-- =====================================================================
USE hotel_db;

DROP TRIGGER IF EXISTS trg_ctdp_before_insert;
DROP TRIGGER IF EXISTS trg_dp_before_update;
DROP TRIGGER IF EXISTS trg_dp_after_insert;
DROP TRIGGER IF EXISTS trg_dp_after_update;
DROP TRIGGER IF EXISTS trg_sddv_before_insert;
DROP TRIGGER IF EXISTS trg_lp_after_update;
DROP TRIGGER IF EXISTS trg_hd_before_delete;
DROP TRIGGER IF EXISTS trg_hd_before_update;
DROP TRIGGER IF EXISTS trg_hd_after_insert;
DROP TRIGGER IF EXISTS trg_p_before_update;

DELIMITER //

-- 1) Thêm phòng vào phiếu đặt: phòng phải trống trong khoảng ngày,
--    không bảo trì, phiếu phải đang ở trạng thái Đã đặt.
CREATE TRIGGER trg_ctdp_before_insert
BEFORE INSERT ON CHI_TIET_DAT_PHONG
FOR EACH ROW
BEGIN
    DECLARE v_NgayNhan DATE;
    DECLARE v_NgayTra  DATE;
    DECLARE v_TrangThaiDP VARCHAR(10);
    DECLARE v_TrangThaiP  VARCHAR(10);

    SELECT NgayNhan, NgayTra, TrangThai INTO v_NgayNhan, v_NgayTra, v_TrangThaiDP
    FROM DAT_PHONG WHERE MaDP = NEW.MaDP;

    SELECT TrangThai INTO v_TrangThaiP FROM PHONG WHERE MaPhong = NEW.MaPhong;

    IF v_TrangThaiDP <> 'DaDat' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ thêm phòng vào phiếu ở trạng thái Đã đặt.';
    END IF;

    IF v_TrangThaiP = 'BaoTri' THEN
        SET @msg = CONCAT('Phòng ', NEW.MaPhong, ' đang bảo trì.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
    END IF;

    IF NOT fn_phong_trong(NEW.MaPhong, v_NgayNhan, v_NgayTra, NEW.MaDP) THEN
        SET @msg = CONCAT('Phòng ', NEW.MaPhong, ' đã có người đặt trong khoảng ',
                          DATE_FORMAT(v_NgayNhan, '%d/%m/%Y'), ' - ',
                          DATE_FORMAT(v_NgayTra, '%d/%m/%Y'), '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
    END IF;

    -- Nếu chưa có giá thì lấy giá niêm yết hiện tại
    IF NEW.DonGia IS NULL OR NEW.DonGia = 0 THEN
        SET NEW.DonGia = (SELECT lp.GiaNgay FROM PHONG p
                          JOIN LOAI_PHONG lp ON lp.MaLoai = p.MaLoai
                          WHERE p.MaPhong = NEW.MaPhong);
    END IF;
END//

-- 2) Kiểm soát luồng trạng thái phiếu đặt (máy trạng thái)
--    DaDat -> DaNhan | DaHuy ;  DaNhan -> DaTra ;  DaTra, DaHuy: kết thúc
CREATE TRIGGER trg_dp_before_update
BEFORE UPDATE ON DAT_PHONG
FOR EACH ROW
BEGIN
    IF NEW.TrangThai <> OLD.TrangThai THEN
        IF NOT ( (OLD.TrangThai = 'DaDat'  AND NEW.TrangThai IN ('DaNhan','DaHuy'))
              OR (OLD.TrangThai = 'DaNhan' AND NEW.TrangThai = 'DaTra') ) THEN
            SET @msg = CONCAT('Không thể chuyển trạng thái phiếu từ ', OLD.TrangThai,
                              ' sang ', NEW.TrangThai, '.');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @msg;
        END IF;
    END IF;

    -- Không cho sửa ngày khi đã nhận phòng / kết thúc
    IF OLD.TrangThai <> 'DaDat' AND (NEW.NgayNhan <> OLD.NgayNhan) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không thể sửa ngày nhận của phiếu đã nhận phòng.';
    END IF;
END//

-- 3) Nhật ký tạo phiếu đặt
CREATE TRIGGER trg_dp_after_insert
AFTER INSERT ON DAT_PHONG
FOR EACH ROW
BEGIN
    INSERT INTO NHAT_KY_HE_THONG (BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien)
    VALUES ('DAT_PHONG', 'INSERT', NEW.MaDP,
            CONCAT('Tạo phiếu đặt KH#', NEW.MaKH, ' từ ', NEW.NgayNhan, ' đến ', NEW.NgayTra),
            IFNULL(@app_user, USER()));
END//

-- 4) Đồng bộ trạng thái PHONG khi phiếu đặt đổi trạng thái + ghi nhật ký
CREATE TRIGGER trg_dp_after_update
AFTER UPDATE ON DAT_PHONG
FOR EACH ROW
BEGIN
    IF NEW.TrangThai <> OLD.TrangThai THEN
        IF NEW.TrangThai = 'DaNhan' THEN
            UPDATE PHONG SET TrangThai = 'DangO'
             WHERE MaPhong IN (SELECT MaPhong FROM CHI_TIET_DAT_PHONG WHERE MaDP = NEW.MaDP);
        ELSEIF NEW.TrangThai = 'DaTra' THEN
            UPDATE PHONG SET TrangThai = 'DonDep'
             WHERE MaPhong IN (SELECT MaPhong FROM CHI_TIET_DAT_PHONG WHERE MaDP = NEW.MaDP);
        END IF;

        INSERT INTO NHAT_KY_HE_THONG (BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien)
        VALUES ('DAT_PHONG', 'UPDATE', NEW.MaDP,
                CONCAT('Trạng thái: ', OLD.TrangThai, ' -> ', NEW.TrangThai),
                IFNULL(@app_user, USER()));
    END IF;
END//

-- 5) Chỉ ghi dịch vụ cho phiếu đang ở (Đã nhận phòng), dịch vụ phải còn cung cấp
CREATE TRIGGER trg_sddv_before_insert
BEFORE INSERT ON SU_DUNG_DICH_VU
FOR EACH ROW
BEGIN
    DECLARE v_TrangThai VARCHAR(10);
    DECLARE v_DVHoatDong TINYINT;

    SELECT TrangThai INTO v_TrangThai FROM DAT_PHONG WHERE MaDP = NEW.MaDP;
    IF v_TrangThai IS NULL OR v_TrangThai <> 'DaNhan' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ ghi dịch vụ cho phiếu đang lưu trú (Đã nhận phòng).';
    END IF;

    SELECT TrangThai INTO v_DVHoatDong FROM DICH_VU WHERE MaDV = NEW.MaDV;
    IF v_DVHoatDong = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dịch vụ này đã ngừng cung cấp.';
    END IF;

    IF NEW.DonGia IS NULL THEN
        SET NEW.DonGia = (SELECT DonGia FROM DICH_VU WHERE MaDV = NEW.MaDV);
    END IF;
END//

-- 6) Lưu lịch sử thay đổi giá loại phòng
CREATE TRIGGER trg_lp_after_update
AFTER UPDATE ON LOAI_PHONG
FOR EACH ROW
BEGIN
    IF NEW.GiaNgay <> OLD.GiaNgay THEN
        INSERT INTO LICH_SU_GIA (MaLoai, GiaCu, GiaMoi, NguoiSua)
        VALUES (NEW.MaLoai, OLD.GiaNgay, NEW.GiaNgay, IFNULL(@app_user, USER()));
    END IF;
END//

-- 7) Hóa đơn là chứng từ: không được xóa / sửa số tiền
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
       OR NEW.GiamGia <> OLD.GiamGia OR NEW.MaDP <> OLD.MaDP THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không được phép sửa số tiền của hóa đơn đã lập.';
    END IF;
END//

CREATE TRIGGER trg_hd_after_insert
AFTER INSERT ON HOA_DON
FOR EACH ROW
BEGIN
    INSERT INTO NHAT_KY_HE_THONG (BangDuLieu, HanhDong, KhoaChinh, NoiDung, NguoiThucHien)
    VALUES ('HOA_DON', 'INSERT', NEW.MaHD,
            CONCAT('Lập hóa đơn cho phiếu #', NEW.MaDP, ', tổng tiền ', NEW.TongTien),
            IFNULL(@app_user, USER()));
END//

-- 8) Không cho chuyển phòng đang có khách sang Trống/Bảo trì bằng tay
CREATE TRIGGER trg_p_before_update
BEFORE UPDATE ON PHONG
FOR EACH ROW
BEGIN
    IF OLD.TrangThai = 'DangO' AND NEW.TrangThai IN ('Trong','BaoTri','DonDep')
       AND EXISTS (SELECT 1 FROM CHI_TIET_DAT_PHONG ct
                   JOIN DAT_PHONG dp ON dp.MaDP = ct.MaDP
                   WHERE ct.MaPhong = NEW.MaPhong AND dp.TrangThai = 'DaNhan') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phòng đang có khách lưu trú, hãy check-out trước.';
    END IF;
END//

DELIMITER ;

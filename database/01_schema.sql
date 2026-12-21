-- =====================================================================
--  File 01_schema.sql : TẠO BẢNG, RÀNG BUỘC, CHỈ MỤC
--  Hệ thống Quản lý Khách sạn - MariaDB
-- =====================================================================
USE hotel_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS LICH_SU_GIA;
DROP TABLE IF EXISTS NHAT_KY_HE_THONG;
DROP TABLE IF EXISTS HOA_DON;
DROP TABLE IF EXISTS SU_DUNG_DICH_VU;
DROP TABLE IF EXISTS CHI_TIET_DAT_PHONG;
DROP TABLE IF EXISTS DAT_PHONG;
DROP TABLE IF EXISTS DICH_VU;
DROP TABLE IF EXISTS NHAN_VIEN;
DROP TABLE IF EXISTS KHACH_HANG;
DROP TABLE IF EXISTS PHONG;
DROP TABLE IF EXISTS LOAI_PHONG;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. LOAI_PHONG : loại phòng và giá niêm yết / đêm
-- ---------------------------------------------------------------------
CREATE TABLE LOAI_PHONG (
    MaLoai      VARCHAR(10)   PRIMARY KEY,
    TenLoai     VARCHAR(50)   NOT NULL UNIQUE,
    GiaNgay     DECIMAL(12,0) NOT NULL,
    SucChua     TINYINT UNSIGNED NOT NULL DEFAULT 2,
    DienTich    DECIMAL(5,1),
    MoTa        VARCHAR(255),
    CONSTRAINT chk_lp_gia     CHECK (GiaNgay > 0),
    CONSTRAINT chk_lp_succhua CHECK (SucChua BETWEEN 1 AND 10)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 2. PHONG : phòng vật lý
--    TrangThai: Trong | DangO | DonDep | BaoTri  (trạng thái hiện tại)
-- ---------------------------------------------------------------------
CREATE TABLE PHONG (
    MaPhong     VARCHAR(10)   PRIMARY KEY,
    Tang        TINYINT       NOT NULL,
    MaLoai      VARCHAR(10)   NOT NULL,
    TrangThai   ENUM('Trong','DangO','DonDep','BaoTri') NOT NULL DEFAULT 'Trong',
    GhiChu      VARCHAR(255),
    CONSTRAINT chk_p_tang CHECK (Tang BETWEEN 1 AND 50),
    CONSTRAINT fk_p_loai FOREIGN KEY (MaLoai) REFERENCES LOAI_PHONG(MaLoai)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 3. KHACH_HANG
-- ---------------------------------------------------------------------
CREATE TABLE KHACH_HANG (
    MaKH        INT AUTO_INCREMENT PRIMARY KEY,
    HoTen       VARCHAR(100)  NOT NULL,
    GioiTinh    ENUM('Nam','Nu','Khac') DEFAULT 'Nam',
    NgaySinh    DATE,
    CCCD        VARCHAR(20)   NOT NULL UNIQUE,       -- CCCD / Hộ chiếu
    SDT         VARCHAR(15)   NOT NULL,
    Email       VARCHAR(100),
    DiaChi      VARCHAR(255),
    QuocTich    VARCHAR(50)   NOT NULL DEFAULT 'Việt Nam',
    NgayTao     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_kh_sdt   CHECK (SDT REGEXP '^[0-9+ ]{9,15}$'),
    CONSTRAINT chk_kh_email CHECK (Email IS NULL OR Email LIKE '%_@_%._%')
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 4. NHAN_VIEN  (đồng thời là tài khoản đăng nhập web)
--    MatKhau lưu SHA2-256
-- ---------------------------------------------------------------------
CREATE TABLE NHAN_VIEN (
    MaNV        INT AUTO_INCREMENT PRIMARY KEY,
    HoTen       VARCHAR(100)  NOT NULL,
    GioiTinh    ENUM('Nam','Nu','Khac') DEFAULT 'Nam',
    NgaySinh    DATE,
    SDT         VARCHAR(15),
    Email       VARCHAR(100)  UNIQUE,
    ChucVu      VARCHAR(50)   NOT NULL,
    Luong       DECIMAL(12,0) NOT NULL DEFAULT 0,
    NgayVaoLam  DATE          NOT NULL DEFAULT (CURRENT_DATE),
    TenDangNhap VARCHAR(50)   NOT NULL UNIQUE,
    MatKhau     CHAR(64)      NOT NULL,
    VaiTro      ENUM('QuanLy','LeTan','KeToan') NOT NULL DEFAULT 'LeTan',
    TrangThai   TINYINT(1)    NOT NULL DEFAULT 1,      -- 1: đang làm, 0: nghỉ
    CONSTRAINT chk_nv_luong CHECK (Luong >= 0)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 5. DICH_VU
-- ---------------------------------------------------------------------
CREATE TABLE DICH_VU (
    MaDV        INT AUTO_INCREMENT PRIMARY KEY,
    TenDV       VARCHAR(100)  NOT NULL UNIQUE,
    DonGia      DECIMAL(12,0) NOT NULL,
    DonViTinh   VARCHAR(20)   NOT NULL DEFAULT 'lần',
    TrangThai   TINYINT(1)    NOT NULL DEFAULT 1,      -- 1: đang cung cấp
    CONSTRAINT chk_dv_gia CHECK (DonGia >= 0)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 6. DAT_PHONG : phiếu đặt phòng (1 phiếu có thể nhiều phòng)
--    TrangThai: DaDat -> DaNhan -> DaTra  |  DaDat -> DaHuy
-- ---------------------------------------------------------------------
CREATE TABLE DAT_PHONG (
    MaDP            INT AUTO_INCREMENT PRIMARY KEY,
    MaKH            INT           NOT NULL,
    MaNV            INT,
    NgayDat         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayNhan        DATE          NOT NULL,
    NgayTra         DATE          NOT NULL,
    SoNguoi         TINYINT UNSIGNED NOT NULL DEFAULT 1,
    TienCoc         DECIMAL(12,0) NOT NULL DEFAULT 0,
    TrangThai       ENUM('DaDat','DaNhan','DaTra','DaHuy') NOT NULL DEFAULT 'DaDat',
    ThoiGianCheckIn  DATETIME,
    ThoiGianCheckOut DATETIME,
    GhiChu          VARCHAR(255),
    CONSTRAINT chk_dp_ngay    CHECK (NgayTra > NgayNhan),
    CONSTRAINT chk_dp_coc     CHECK (TienCoc >= 0),
    CONSTRAINT chk_dp_songuoi CHECK (SoNguoi >= 1),
    CONSTRAINT chk_dp_checkout CHECK (ThoiGianCheckOut IS NULL OR ThoiGianCheckOut >= ThoiGianCheckIn),
    CONSTRAINT fk_dp_kh FOREIGN KEY (MaKH) REFERENCES KHACH_HANG(MaKH)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_dp_nv FOREIGN KEY (MaNV) REFERENCES NHAN_VIEN(MaNV)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 7. CHI_TIET_DAT_PHONG : phòng thuộc phiếu đặt (quan hệ N-N)
-- ---------------------------------------------------------------------
CREATE TABLE CHI_TIET_DAT_PHONG (
    MaDP        INT           NOT NULL,
    MaPhong     VARCHAR(10)   NOT NULL,
    DonGia      DECIMAL(12,0) NOT NULL,          -- giá chốt tại thời điểm đặt
    PRIMARY KEY (MaDP, MaPhong),
    CONSTRAINT chk_ct_gia CHECK (DonGia > 0),
    CONSTRAINT fk_ct_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ct_phong FOREIGN KEY (MaPhong) REFERENCES PHONG(MaPhong)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 8. SU_DUNG_DICH_VU
-- ---------------------------------------------------------------------
CREATE TABLE SU_DUNG_DICH_VU (
    MaSD        INT AUTO_INCREMENT PRIMARY KEY,
    MaDP        INT           NOT NULL,
    MaDV        INT           NOT NULL,
    SoLuong     INT           NOT NULL DEFAULT 1,
    DonGia      DECIMAL(12,0) NOT NULL,
    ThoiGian    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ThanhTien   DECIMAL(14,0) AS (SoLuong * DonGia) STORED,   -- cột tính toán
    CONSTRAINT chk_sd_sl CHECK (SoLuong > 0),
    CONSTRAINT fk_sd_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sd_dv FOREIGN KEY (MaDV) REFERENCES DICH_VU(MaDV)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 9. HOA_DON : mỗi phiếu đặt có tối đa 1 hóa đơn (lập khi check-out)
-- ---------------------------------------------------------------------
CREATE TABLE HOA_DON (
    MaHD         INT AUTO_INCREMENT PRIMARY KEY,
    MaDP         INT           NOT NULL UNIQUE,
    MaNV         INT,
    NgayLap      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    SoDem        INT           NOT NULL,
    TienPhong    DECIMAL(14,0) NOT NULL DEFAULT 0,
    TienDichVu   DECIMAL(14,0) NOT NULL DEFAULT 0,
    GiamGia      DECIMAL(14,0) NOT NULL DEFAULT 0,
    TongTien     DECIMAL(14,0) AS (TienPhong + TienDichVu - GiamGia) STORED,
    PhuongThucTT ENUM('TienMat','ChuyenKhoan','TheTinDung') NOT NULL DEFAULT 'TienMat',
    CONSTRAINT chk_hd_sodem  CHECK (SoDem >= 1),
    CONSTRAINT chk_hd_giam   CHECK (GiamGia >= 0 AND GiamGia <= TienPhong + TienDichVu),
    CONSTRAINT fk_hd_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_hd_nv FOREIGN KEY (MaNV) REFERENCES NHAN_VIEN(MaNV)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 10. NHAT_KY_HE_THONG : nhật ký (ghi bởi trigger)
-- ---------------------------------------------------------------------
CREATE TABLE NHAT_KY_HE_THONG (
    MaNK        BIGINT AUTO_INCREMENT PRIMARY KEY,
    BangDuLieu  VARCHAR(50)   NOT NULL,
    HanhDong    VARCHAR(20)   NOT NULL,
    KhoaChinh   VARCHAR(50),
    NoiDung     VARCHAR(500),
    NguoiThucHien VARCHAR(100),
    ThoiGian    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 11. LICH_SU_GIA : lịch sử thay đổi giá loại phòng (ghi bởi trigger)
-- ---------------------------------------------------------------------
CREATE TABLE LICH_SU_GIA (
    MaLS        INT AUTO_INCREMENT PRIMARY KEY,
    MaLoai      VARCHAR(10)   NOT NULL,
    GiaCu       DECIMAL(12,0) NOT NULL,
    GiaMoi      DECIMAL(12,0) NOT NULL,
    NguoiSua    VARCHAR(100),
    ThoiGian    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ls_loai FOREIGN KEY (MaLoai) REFERENCES LOAI_PHONG(MaLoai)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- CHỈ MỤC (INDEX) tối ưu truy vấn thường dùng
-- ---------------------------------------------------------------------
CREATE INDEX idx_kh_hoten      ON KHACH_HANG (HoTen);
CREATE INDEX idx_kh_sdt        ON KHACH_HANG (SDT);
CREATE INDEX idx_dp_ngay       ON DAT_PHONG (NgayNhan, NgayTra);
CREATE INDEX idx_dp_trangthai  ON DAT_PHONG (TrangThai);
CREATE INDEX idx_ct_phong      ON CHI_TIET_DAT_PHONG (MaPhong);
CREATE INDEX idx_hd_ngaylap    ON HOA_DON (NgayLap);
CREATE INDEX idx_p_trangthai   ON PHONG (TrangThai);
CREATE INDEX idx_nk_thoigian   ON NHAT_KY_HE_THONG (ThoiGian);

-- =====================================================================
--  File 01_schema.sql : LƯỢC ĐỒ CSDL CHUỖI KHÁCH SẠN (MariaDB 10.11+)
--  Tổng cộng: 23 bảng chuẩn hóa, InnoDB, utf8mb4_unicode_ci
-- =====================================================================
USE hotel_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS LICH_SU_DOI_PHONG;
DROP TABLE IF EXISTS LICH_SU_GIA;
DROP TABLE IF EXISTS NHAT_KY_HE_THONG;
DROP TABLE IF EXISTS LICH_BAO_TRI;
DROP TABLE IF EXISTS CONG_VIEC_BUONG_PHONG;
DROP TABLE IF EXISTS THANH_TOAN;
DROP TABLE IF EXISTS HOA_DON;
DROP TABLE IF EXISTS SU_DUNG_DICH_VU;
DROP TABLE IF EXISTS KHACH_LUU_TRU;
DROP TABLE IF EXISTS PHONG_DEM;
DROP TABLE IF EXISTS CHI_TIET_DAT_PHONG;
DROP TABLE IF EXISTS DAT_PHONG;
DROP TABLE IF EXISTS KHUYEN_MAI;
DROP TABLE IF EXISTS CHINH_SACH;
DROP TABLE IF EXISTS NGAY_LE;
DROP TABLE IF EXISTS GIA_CUOI_TUAN;
DROP TABLE IF EXISTS GIA_THEO_MUA;
DROP TABLE IF EXISTS KHACH_SAN_DICH_VU;
DROP TABLE IF EXISTS DICH_VU;
DROP TABLE IF EXISTS NHAN_VIEN_KHACH_SAN;
DROP TABLE IF EXISTS NHAN_VIEN;
DROP TABLE IF EXISTS KHACH_HANG;
DROP TABLE IF EXISTS PHONG;
DROP TABLE IF EXISTS KHACH_SAN_LOAI_PHONG;
DROP TABLE IF EXISTS LOAI_PHONG;
DROP TABLE IF EXISTS KHACH_SAN;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. KHACH_SAN : danh mục các khách sạn trong chuỗi
-- ---------------------------------------------------------------------
CREATE TABLE KHACH_SAN (
    MaKS          INT AUTO_INCREMENT PRIMARY KEY,
    MaCode        VARCHAR(10)  NOT NULL UNIQUE,       -- HN01, DN01, SG01
    TenKS         VARCHAR(150) NOT NULL,
    DiaChi        VARCHAR(255) NOT NULL,
    ThanhPho      VARCHAR(80)  NOT NULL,
    SDT           VARCHAR(15),
    Email         VARCHAR(100),
    HangSao       TINYINT,
    GioNhanPhong  TIME NOT NULL DEFAULT '14:00:00',
    GioTraPhong   TIME NOT NULL DEFAULT '12:00:00',
    TrangThai     ENUM('HoatDong','TamNgung') NOT NULL DEFAULT 'HoatDong',
    NgayTao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_ks_sao CHECK (HangSao IS NULL OR HangSao BETWEEN 1 AND 5)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 2. LOAI_PHONG : danh mục loại phòng dùng chung toàn chuỗi
-- ---------------------------------------------------------------------
CREATE TABLE LOAI_PHONG (
    MaLoai      VARCHAR(10)   PRIMARY KEY,
    TenLoai     VARCHAR(50)   NOT NULL UNIQUE,
    GiaNgay     DECIMAL(12,0) NOT NULL,               -- giá tham chiếu mặc định
    SucChua     TINYINT UNSIGNED NOT NULL DEFAULT 2,
    DienTich    DECIMAL(5,1),
    MoTa        VARCHAR(255),
    CONSTRAINT chk_lp_gia     CHECK (GiaNgay > 0),
    CONSTRAINT chk_lp_succhua CHECK (SucChua BETWEEN 1 AND 10)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 3. KHACH_SAN_LOAI_PHONG : khách sạn bán loại phòng nào & giá cơ bản
-- ---------------------------------------------------------------------
CREATE TABLE KHACH_SAN_LOAI_PHONG (
    MaKS      INT           NOT NULL,
    MaLoai    VARCHAR(10)   NOT NULL,
    GiaCoBan  DECIMAL(12,0) NOT NULL,
    TrangThai TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (MaKS, MaLoai),
    CONSTRAINT chk_kslp_gia CHECK (GiaCoBan > 0),
    CONSTRAINT fk_kslp_ks   FOREIGN KEY (MaKS)   REFERENCES KHACH_SAN(MaKS)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_kslp_loai FOREIGN KEY (MaLoai) REFERENCES LOAI_PHONG(MaLoai)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 4. PHONG : phòng vật lý (khóa chính PhongID, duy nhất (MaKS, SoPhong))
-- ---------------------------------------------------------------------
CREATE TABLE PHONG (
    PhongID     INT AUTO_INCREMENT PRIMARY KEY,
    MaKS        INT           NOT NULL,
    SoPhong     VARCHAR(10)   NOT NULL,
    Tang        TINYINT       NOT NULL,
    MaLoai      VARCHAR(10)   NOT NULL,
    TrangThai   ENUM('Trong','DangO','DonDep','BaoTri') NOT NULL DEFAULT 'Trong',
    GhiChu      VARCHAR(255),
    CONSTRAINT uq_p_ks_sophong UNIQUE (MaKS, SoPhong),
    CONSTRAINT chk_p_tang CHECK (Tang BETWEEN 1 AND 50),
    CONSTRAINT fk_p_kslp FOREIGN KEY (MaKS, MaLoai) REFERENCES KHACH_SAN_LOAI_PHONG(MaKS, MaLoai)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 5. KHACH_HANG : dùng chung toàn chuỗi
-- ---------------------------------------------------------------------
CREATE TABLE KHACH_HANG (
    MaKH        INT AUTO_INCREMENT PRIMARY KEY,
    HoTen       VARCHAR(100)  NOT NULL,
    GioiTinh    ENUM('Nam','Nu','Khac') DEFAULT 'Nam',
    NgaySinh    DATE,
    CCCD        VARCHAR(20)   NOT NULL UNIQUE,        -- CCCD / Hộ chiếu
    SDT         VARCHAR(15)   NOT NULL,
    Email       VARCHAR(100),
    DiaChi      VARCHAR(255),
    QuocTich    VARCHAR(50)   NOT NULL DEFAULT 'Việt Nam',
    NgayTao     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_kh_sdt   CHECK (SDT REGEXP '^[0-9+ ]{9,15}$'),
    CONSTRAINT chk_kh_email CHECK (Email IS NULL OR Email LIKE '%_@_%._%')
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 6. NHAN_VIEN : tài khoản nhân viên (MatKhau VARCHAR(255) hỗ trợ bcrypt)
--    Vai trò theo khách sạn nằm ở bảng NHAN_VIEN_KHACH_SAN
-- ---------------------------------------------------------------------
CREATE TABLE NHAN_VIEN (
    MaNV              INT AUTO_INCREMENT PRIMARY KEY,
    HoTen             VARCHAR(100)  NOT NULL,
    GioiTinh          ENUM('Nam','Nu','Khac') DEFAULT 'Nam',
    NgaySinh          DATE,
    SDT               VARCHAR(15),
    Email             VARCHAR(100)  UNIQUE,
    ChucVu            VARCHAR(50)   NOT NULL,
    Luong             DECIMAL(12,0) NOT NULL DEFAULT 0,
    NgayVaoLam        DATE          NOT NULL DEFAULT (CURRENT_DATE),
    TenDangNhap       VARCHAR(50)   NOT NULL UNIQUE,
    MatKhau           VARCHAR(255)  NOT NULL,         -- password_hash (bcrypt) hoặc SHA2 cũ (tự nâng cấp)
    LaQuanTriChuoi    TINYINT(1)    NOT NULL DEFAULT 0,
    TrangThai         TINYINT(1)    NOT NULL DEFAULT 1, -- 1: đang làm, 0: nghỉ
    SoLanDangNhapSai  INT           NOT NULL DEFAULT 0,
    KhoaDen           DATETIME      NULL,
    CONSTRAINT chk_nv_luong CHECK (Luong >= 0)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 7. NHAN_VIEN_KHACH_SAN : gán nhân viên vào 1 hoặc nhiều khách sạn
-- ---------------------------------------------------------------------
CREATE TABLE NHAN_VIEN_KHACH_SAN (
    MaNV    INT NOT NULL,
    MaKS    INT NOT NULL,
    VaiTro  ENUM('QuanLyKS','LeTan','KeToan','BuongPhong') NOT NULL,
    PRIMARY KEY (MaNV, MaKS),
    CONSTRAINT fk_nvks_nv FOREIGN KEY (MaNV) REFERENCES NHAN_VIEN(MaNV)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_nvks_ks FOREIGN KEY (MaKS) REFERENCES KHACH_SAN(MaKS)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 8. DICH_VU : danh mục dịch vụ toàn chuỗi
-- ---------------------------------------------------------------------
CREATE TABLE DICH_VU (
    MaDV        INT AUTO_INCREMENT PRIMARY KEY,
    TenDV       VARCHAR(100)  NOT NULL UNIQUE,
    DonGia      DECIMAL(12,0) NOT NULL,               -- giá tham chiếu mặc định
    DonViTinh   VARCHAR(20)   NOT NULL DEFAULT 'lần',
    TrangThai   TINYINT(1)    NOT NULL DEFAULT 1,
    CONSTRAINT chk_dv_gia CHECK (DonGia >= 0)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 9. KHACH_SAN_DICH_VU : giá & trạng thái dịch vụ riêng theo từng KS
-- ---------------------------------------------------------------------
CREATE TABLE KHACH_SAN_DICH_VU (
    MaKS      INT           NOT NULL,
    MaDV      INT           NOT NULL,
    DonGia    DECIMAL(12,0) NOT NULL,
    TrangThai TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (MaKS, MaDV),
    CONSTRAINT chk_ksdv_gia CHECK (DonGia >= 0),
    CONSTRAINT fk_ksdv_ks FOREIGN KEY (MaKS) REFERENCES KHACH_SAN(MaKS)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ksdv_dv FOREIGN KEY (MaDV) REFERENCES DICH_VU(MaDV)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 10. GIA_THEO_MUA : giá theo mùa / chiến dịch của từng khách sạn
-- ---------------------------------------------------------------------
CREATE TABLE GIA_THEO_MUA (
    MaGiaMua  INT AUTO_INCREMENT PRIMARY KEY,
    MaKS      INT           NOT NULL,
    MaLoai    VARCHAR(10)   NOT NULL,
    TenMua    VARCHAR(100)  NOT NULL,
    TuNgay    DATE          NOT NULL,
    DenNgay   DATE          NOT NULL,
    Gia       DECIMAL(12,0) NOT NULL,
    DoUuTien  INT           NOT NULL DEFAULT 1,
    CONSTRAINT chk_gtm_ngay CHECK (DenNgay >= TuNgay),
    CONSTRAINT chk_gtm_gia  CHECK (Gia > 0),
    CONSTRAINT fk_gtm_kslp FOREIGN KEY (MaKS, MaLoai) REFERENCES KHACH_SAN_LOAI_PHONG(MaKS, MaLoai)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 11. GIA_CUOI_TUAN : hệ số nhân giá theo thứ (DAYOFWEEK: 1=CN..7=T7)
-- ---------------------------------------------------------------------
CREATE TABLE GIA_CUOI_TUAN (
    MaKS          INT           NOT NULL,
    MaLoai        VARCHAR(10)   NOT NULL,
    ThuTrongTuan  TINYINT       NOT NULL,             -- 1=CN, 6=T6, 7=T7
    HeSo          DECIMAL(4,2)  NOT NULL DEFAULT 1.00,
    PRIMARY KEY (MaKS, MaLoai, ThuTrongTuan),
    CONSTRAINT chk_gct_thu  CHECK (ThuTrongTuan BETWEEN 1 AND 7),
    CONSTRAINT chk_gct_heso CHECK (HeSo > 0 AND HeSo <= 5.00),
    CONSTRAINT fk_gct_kslp FOREIGN KEY (MaKS, MaLoai) REFERENCES KHACH_SAN_LOAI_PHONG(MaKS, MaLoai)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 12. NGAY_LE : ngày lễ toàn chuỗi (ưu tiên hơn hệ số cuối tuần)
-- ---------------------------------------------------------------------
CREATE TABLE NGAY_LE (
    Ngay  DATE         PRIMARY KEY,
    Ten   VARCHAR(100) NOT NULL,
    HeSo  DECIMAL(4,2) NOT NULL DEFAULT 1.20,
    CONSTRAINT chk_nl_heso CHECK (HeSo > 0 AND HeSo <= 5.00)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 13. CHINH_SACH : cấu hình thuế, phí dịch vụ, hủy, no-show, nhận/trả
-- ---------------------------------------------------------------------
CREATE TABLE CHINH_SACH (
    MaKS                 INT PRIMARY KEY,
    HanHuyMienPhiGio     INT           NOT NULL DEFAULT 24,     -- giờ trước ngày nhận
    PhanTramCoc          DECIMAL(5,2)  NOT NULL DEFAULT 30.00,  -- % cọc mặc định
    PhanTramPhiHuyMuon   DECIMAL(5,2)  NOT NULL DEFAULT 50.00,  -- % trên tiền cọc / đêm đầu
    PhanTramPhiNoShow    DECIMAL(5,2)  NOT NULL DEFAULT 100.00, -- % giữ cọc khi no-show
    PhanTramPhiTraSom    DECIMAL(5,2)  NOT NULL DEFAULT 0.00,   -- % phí trên các đêm chưa ở
    PhuThuNhanSomPct     DECIMAL(5,2)  NOT NULL DEFAULT 30.00,  -- % giá đêm đầu nếu nhận sớm > 2h
    PhuThuTraMuonPct     DECIMAL(5,2)  NOT NULL DEFAULT 30.00,  -- % giá đêm cuối nếu trả muộn > 2h
    ThueVAT              DECIMAL(5,2)  NOT NULL DEFAULT 8.00,   -- % VAT cấu hình
    PhiDichVu            DECIMAL(5,2)  NOT NULL DEFAULT 5.00,   -- % phí dịch vụ cấu hình
    NguongGiamGiaLeTan   DECIMAL(5,2)  NOT NULL DEFAULT 10.00,  -- % giảm tối đa lễ tân tự quyết
    GiuPhongOnlinePhut   INT           NOT NULL DEFAULT 15,     -- giữ phòng online chờ cọc
    GhiChu               VARCHAR(255),
    CONSTRAINT fk_cs_ks FOREIGN KEY (MaKS) REFERENCES KHACH_SAN(MaKS)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 14. KHUYEN_MAI : mã giảm giá (toàn chuỗi nếu MaKS IS NULL)
-- ---------------------------------------------------------------------
CREATE TABLE KHUYEN_MAI (
    MaKM         VARCHAR(20)   PRIMARY KEY,
    TenKM        VARCHAR(120)  NOT NULL,
    LoaiGiam     ENUM('PhanTram','SoTien') NOT NULL DEFAULT 'PhanTram',
    GiaTriGiam   DECIMAL(12,2) NOT NULL,
    GiamToiDa    DECIMAL(12,0) NULL,
    DonToiThieu  DECIMAL(12,0) NOT NULL DEFAULT 0,
    TuNgay       DATE          NOT NULL,
    DenNgay      DATE          NOT NULL,
    MaKS         INT           NULL,
    SoLuotToiDa  INT           NOT NULL DEFAULT 100,
    DaSuDung     INT           NOT NULL DEFAULT 0,
    TrangThai    TINYINT(1)    NOT NULL DEFAULT 1,
    CONSTRAINT chk_km_gt   CHECK (GiaTriGiam > 0),
    CONSTRAINT chk_km_ngay CHECK (DenNgay >= TuNgay),
    CONSTRAINT chk_km_luot CHECK (SoLuotToiDa >= 0 AND DaSuDung >= 0),
    CONSTRAINT fk_km_ks FOREIGN KEY (MaKS) REFERENCES KHACH_SAN(MaKS)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 15. DAT_PHONG : phiếu đặt phòng (gắn chặt với 1 khách sạn MaKS)
--     ChoCoc (online giữ 15') -> DaDat -> DaNhan -> DaTra | DaHuy | NoShow
-- ---------------------------------------------------------------------
CREATE TABLE DAT_PHONG (
    MaDP             INT AUTO_INCREMENT PRIMARY KEY,
    MaPhieu          VARCHAR(24)   NOT NULL UNIQUE,    -- ví dụ: HN01-261224-0001
    MaKS             INT           NOT NULL,
    MaKH             INT           NOT NULL,
    MaNV             INT           NULL,
    Nguon            ENUM('TaiQuay','DienThoai','Website','OTA') NOT NULL DEFAULT 'TaiQuay',
    NgayDat          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayNhan         DATE          NOT NULL,
    NgayTra          DATE          NOT NULL,
    SoNguoi          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    TienCoc          DECIMAL(12,0) NOT NULL DEFAULT 0,
    MaKM             VARCHAR(20)   NULL,
    TienGiamKM       DECIMAL(12,0) NOT NULL DEFAULT 0,
    TrangThai        ENUM('ChoCoc','DaDat','DaNhan','DaTra','DaHuy','NoShow') NOT NULL DEFAULT 'DaDat',
    GiuPhongDen      DATETIME      NULL,
    MaXacMinh        VARCHAR(16)   NULL,
    ThoiGianCheckIn  DATETIME      NULL,
    ThoiGianCheckOut DATETIME      NULL,
    GhiChu           VARCHAR(500),
    CONSTRAINT chk_dp_ngay     CHECK (NgayTra > NgayNhan),
    CONSTRAINT chk_dp_coc      CHECK (TienCoc >= 0),
    CONSTRAINT chk_dp_songuoi  CHECK (SoNguoi >= 1),
    CONSTRAINT chk_dp_checkout CHECK (ThoiGianCheckOut IS NULL OR ThoiGianCheckIn IS NULL OR ThoiGianCheckOut >= ThoiGianCheckIn),
    CONSTRAINT fk_dp_ks FOREIGN KEY (MaKS) REFERENCES KHACH_SAN(MaKS)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_dp_kh FOREIGN KEY (MaKH) REFERENCES KHACH_HANG(MaKH)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_dp_nv FOREIGN KEY (MaNV) REFERENCES NHAN_VIEN(MaNV)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_dp_km FOREIGN KEY (MaKM) REFERENCES KHUYEN_MAI(MaKM)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 16. CHI_TIET_DAT_PHONG : phòng thuộc phiếu đặt (dùng PhongID)
-- ---------------------------------------------------------------------
CREATE TABLE CHI_TIET_DAT_PHONG (
    MaDP        INT           NOT NULL,
    PhongID     INT           NOT NULL,
    DonGia      DECIMAL(12,0) NOT NULL,                -- đơn giá TB/đêm chốt lúc đặt
    PRIMARY KEY (MaDP, PhongID),
    CONSTRAINT chk_ct_gia CHECK (DonGia > 0),
    CONSTRAINT fk_ct_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ct_phong FOREIGN KEY (PhongID) REFERENCES PHONG(PhongID)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 17. PHONG_DEM : tồn phòng theo từng đêm - chống đặt trùng tuyệt đối
--     PRIMARY KEY (PhongID, Ngay): 1 phòng, 1 đêm, đúng 1 phiếu đặt
-- ---------------------------------------------------------------------
CREATE TABLE PHONG_DEM (
    PhongID  INT           NOT NULL,
    Ngay     DATE          NOT NULL,                   -- đêm lưu trú trong [NgayNhan, NgayTra)
    MaDP     INT           NOT NULL,
    DonGia   DECIMAL(12,0) NOT NULL,                   -- giá chốt riêng của đêm đó
    PRIMARY KEY (PhongID, Ngay),
    CONSTRAINT chk_pd_gia CHECK (DonGia > 0),
    CONSTRAINT fk_pd_phong FOREIGN KEY (PhongID) REFERENCES PHONG(PhongID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pd_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 18. LICH_SU_DOI_PHONG : lưu vết đổi phòng & lý do
-- ---------------------------------------------------------------------
CREATE TABLE LICH_SU_DOI_PHONG (
    MaLSDP        INT AUTO_INCREMENT PRIMARY KEY,
    MaDP          INT           NOT NULL,
    PhongIDCu     INT           NOT NULL,
    PhongIDMoi    INT           NOT NULL,
    GiuGiaCu      TINYINT(1)    NOT NULL DEFAULT 1,
    LyDo          VARCHAR(255)  NOT NULL,
    MaNV          INT           NULL,
    ThoiGian      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lsdp_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP) ON DELETE CASCADE,
    CONSTRAINT fk_lsdp_pc FOREIGN KEY (PhongIDCu) REFERENCES PHONG(PhongID),
    CONSTRAINT fk_lsdp_pm FOREIGN KEY (PhongIDMoi) REFERENCES PHONG(PhongID),
    CONSTRAINT fk_lsdp_nv FOREIGN KEY (MaNV) REFERENCES NHAN_VIEN(MaNV) ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 19. KHACH_LUU_TRU : danh sách khách ở cùng theo từng phòng
-- ---------------------------------------------------------------------
CREATE TABLE KHACH_LUU_TRU (
    MaKLT     INT AUTO_INCREMENT PRIMARY KEY,
    MaDP      INT           NOT NULL,
    PhongID   INT           NOT NULL,
    HoTen     VARCHAR(100)  NOT NULL,
    GioiTinh  ENUM('Nam','Nu','Khac') DEFAULT 'Nam',
    NgaySinh  DATE          NULL,
    CCCD      VARCHAR(20)   NULL,
    SDT       VARCHAR(15)   NULL,
    QuocTich  VARCHAR(50)   NOT NULL DEFAULT 'Việt Nam',
    GhiChu    VARCHAR(200)  NULL,
    CONSTRAINT fk_klt_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP) ON DELETE CASCADE,
    CONSTRAINT fk_klt_phong FOREIGN KEY (PhongID) REFERENCES PHONG(PhongID) ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 20. SU_DUNG_DICH_VU
-- ---------------------------------------------------------------------
CREATE TABLE SU_DUNG_DICH_VU (
    MaSD        INT AUTO_INCREMENT PRIMARY KEY,
    MaDP        INT           NOT NULL,
    MaDV        INT           NOT NULL,
    SoLuong     INT           NOT NULL DEFAULT 1,
    DonGia      DECIMAL(12,0) NOT NULL,
    ThoiGian    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ThanhTien   DECIMAL(14,0) AS (SoLuong * DonGia) STORED,
    CONSTRAINT chk_sd_sl CHECK (SoLuong > 0),
    CONSTRAINT fk_sd_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sd_dv FOREIGN KEY (MaDV) REFERENCES DICH_VU(MaDV)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 21. HOA_DON : phiếu thanh toán nội bộ (hỗ trợ gộp / tách hóa đơn đoàn)
-- ---------------------------------------------------------------------
CREATE TABLE HOA_DON (
    MaHD           INT AUTO_INCREMENT PRIMARY KEY,
    MaKS           INT           NOT NULL,
    SoHoaDon       VARCHAR(30)   NOT NULL,
    MaDP           INT           NOT NULL,
    MaHDGoc        INT           NULL,                 -- dùng khi tách/gộp hóa đơn
    MaNV           INT           NULL,
    NgayLap        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    SoDem          INT           NOT NULL,
    TienPhong      DECIMAL(14,0) NOT NULL DEFAULT 0,
    TienDichVu     DECIMAL(14,0) NOT NULL DEFAULT 0,
    PhuThuNhanSom  DECIMAL(14,0) NOT NULL DEFAULT 0,
    PhuThuTraMuon  DECIMAL(14,0) NOT NULL DEFAULT 0,
    GiamGia        DECIMAL(14,0) NOT NULL DEFAULT 0,
    PhiDichVu      DECIMAL(14,0) NOT NULL DEFAULT 0,
    ThueVAT        DECIMAL(14,0) NOT NULL DEFAULT 0,
    TongTien       DECIMAL(14,0) AS (
        TienPhong + TienDichVu + PhuThuNhanSom + PhuThuTraMuon - GiamGia + PhiDichVu + ThueVAT
    ) STORED,
    PhuongThucTT   ENUM('TienMat','ChuyenKhoan','TheTinDung','ViDienTu') NOT NULL DEFAULT 'TienMat',
    TrangThai      ENUM('HoatDong','DaTach','DaGop','DaHuy') NOT NULL DEFAULT 'HoatDong',
    GhiChu         VARCHAR(255),
    CONSTRAINT uq_hd_ks_so UNIQUE (MaKS, SoHoaDon),
    CONSTRAINT chk_hd_sodem CHECK (SoDem >= 1),
    CONSTRAINT chk_hd_giam  CHECK (GiamGia >= 0 AND GiamGia <= TienPhong + TienDichVu + PhuThuNhanSom + PhuThuTraMuon),
    CONSTRAINT fk_hd_ks  FOREIGN KEY (MaKS)    REFERENCES KHACH_SAN(MaKS) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_hd_dp  FOREIGN KEY (MaDP)    REFERENCES DAT_PHONG(MaDP) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_hd_goc FOREIGN KEY (MaHDGoc) REFERENCES HOA_DON(MaHD)   ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_hd_nv  FOREIGN KEY (MaNV)    REFERENCES NHAN_VIEN(MaNV) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 22. THANH_TOAN : sổ cái giao dịch (bất biến: không sửa, không xóa)
-- ---------------------------------------------------------------------
CREATE TABLE THANH_TOAN (
    MaTT        BIGINT AUTO_INCREMENT PRIMARY KEY,
    MaKS        INT           NOT NULL,
    MaDP        INT           NOT NULL,
    MaHD        INT           NULL,
    Loai        ENUM('DatCoc','ThanhToan','HoanTien') NOT NULL,
    SoTien      DECIMAL(14,0) NOT NULL,
    PhuongThuc  ENUM('TienMat','ChuyenKhoan','TheTinDung','ViDienTu') NOT NULL,
    MaThamChieu VARCHAR(100)  NULL,
    GhiChu      VARCHAR(255)  NULL,
    MaNV        INT           NULL,
    ThoiGian    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_tt_sotien CHECK (SoTien > 0),
    CONSTRAINT fk_tt_ks FOREIGN KEY (MaKS) REFERENCES KHACH_SAN(MaKS) ON DELETE RESTRICT,
    CONSTRAINT fk_tt_dp FOREIGN KEY (MaDP) REFERENCES DAT_PHONG(MaDP) ON DELETE RESTRICT,
    CONSTRAINT fk_tt_hd FOREIGN KEY (MaHD) REFERENCES HOA_DON(MaHD)   ON DELETE SET NULL,
    CONSTRAINT fk_tt_nv FOREIGN KEY (MaNV) REFERENCES NHAN_VIEN(MaNV) ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 23. CONG_VIEC_BUONG_PHONG : quy trình dọn phòng tự động sau check-out
-- ---------------------------------------------------------------------
CREATE TABLE CONG_VIEC_BUONG_PHONG (
    MaCV              INT AUTO_INCREMENT PRIMARY KEY,
    MaKS              INT           NOT NULL,
    PhongID           INT           NOT NULL,
    MaDP              INT           NULL,
    LoaiViec          ENUM('DonTraPhong','DonHangNgay','SauBaoTri','YeuCauKhach') NOT NULL DEFAULT 'DonTraPhong',
    TrangThai         ENUM('ChoDon','DangDon','HoanThanh') NOT NULL DEFAULT 'ChoDon',
    MaNVGiao          INT           NULL,
    MaNVThucHien      INT           NULL,
    GhiChu            VARCHAR(255)  NULL,
    ThoiGianTao       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ThoiGianBatDau    DATETIME      NULL,
    ThoiGianHoanThanh DATETIME      NULL,
    CONSTRAINT fk_cv_ks   FOREIGN KEY (MaKS)    REFERENCES KHACH_SAN(MaKS) ON DELETE CASCADE,
    CONSTRAINT fk_cv_p    FOREIGN KEY (PhongID) REFERENCES PHONG(PhongID)  ON DELETE CASCADE,
    CONSTRAINT fk_cv_dp   FOREIGN KEY (MaDP)    REFERENCES DAT_PHONG(MaDP) ON DELETE SET NULL,
    CONSTRAINT fk_cv_nvg  FOREIGN KEY (MaNVGiao)     REFERENCES NHAN_VIEN(MaNV) ON DELETE SET NULL,
    CONSTRAINT fk_cv_nvth FOREIGN KEY (MaNVThucHien) REFERENCES NHAN_VIEN(MaNV) ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 24. LICH_BAO_TRI : lịch bảo trì theo khoảng ngày (chặn đặt phòng)
-- ---------------------------------------------------------------------
CREATE TABLE LICH_BAO_TRI (
    MaBT        INT AUTO_INCREMENT PRIMARY KEY,
    MaKS        INT           NOT NULL,
    PhongID     INT           NOT NULL,
    TuNgay      DATE          NOT NULL,
    DenNgay     DATE          NOT NULL,
    LyDo        VARCHAR(255)  NOT NULL,
    TrangThai   ENUM('DaLenLich','DangThucHien','HoanThanh','DaHuy') NOT NULL DEFAULT 'DaLenLich',
    MaNV        INT           NULL,
    ThoiGianTao DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_bt_ngay CHECK (DenNgay >= TuNgay),
    CONSTRAINT fk_bt_ks FOREIGN KEY (MaKS)    REFERENCES KHACH_SAN(MaKS) ON DELETE CASCADE,
    CONSTRAINT fk_bt_p  FOREIGN KEY (PhongID) REFERENCES PHONG(PhongID)  ON DELETE CASCADE,
    CONSTRAINT fk_bt_nv FOREIGN KEY (MaNV)    REFERENCES NHAN_VIEN(MaNV) ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 25. NHAT_KY_HE_THONG : nhật ký kiểm toán (ghi bởi trigger, có MaKS)
-- ---------------------------------------------------------------------
CREATE TABLE NHAT_KY_HE_THONG (
    MaNK          BIGINT AUTO_INCREMENT PRIMARY KEY,
    MaKS          INT           NULL,
    BangDuLieu    VARCHAR(50)   NOT NULL,
    HanhDong      VARCHAR(20)   NOT NULL,
    KhoaChinh     VARCHAR(50),
    NoiDung       VARCHAR(500),
    NguoiThucHien VARCHAR(100),
    ThoiGian      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_nk_ks FOREIGN KEY (MaKS) REFERENCES KHACH_SAN(MaKS) ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 26. LICH_SU_GIA : lịch sử thay đổi giá (toàn chuỗi & theo KS)
-- ---------------------------------------------------------------------
CREATE TABLE LICH_SU_GIA (
    MaLS        INT AUTO_INCREMENT PRIMARY KEY,
    MaKS        INT           NULL,
    MaLoai      VARCHAR(10)   NOT NULL,
    GiaCu       DECIMAL(12,0) NOT NULL,
    GiaMoi      DECIMAL(12,0) NOT NULL,
    NguoiSua    VARCHAR(100),
    ThoiGian    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ls_ks   FOREIGN KEY (MaKS)   REFERENCES KHACH_SAN(MaKS) ON DELETE SET NULL,
    CONSTRAINT fk_ls_loai FOREIGN KEY (MaLoai) REFERENCES LOAI_PHONG(MaLoai)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- CHỈ MỤC (INDEX) tối ưu truy vấn chuỗi khách sạn
-- ---------------------------------------------------------------------
CREATE INDEX idx_kh_hoten       ON KHACH_HANG (HoTen);
CREATE INDEX idx_kh_sdt         ON KHACH_HANG (SDT);
CREATE INDEX idx_p_ks_tt        ON PHONG (MaKS, TrangThai);
CREATE INDEX idx_dp_ks_ngay     ON DAT_PHONG (MaKS, NgayNhan, NgayTra);
CREATE INDEX idx_dp_ks_tt       ON DAT_PHONG (MaKS, TrangThai);
CREATE INDEX idx_dp_giuphong    ON DAT_PHONG (TrangThai, GiuPhongDen);
CREATE INDEX idx_pd_madp        ON PHONG_DEM (MaDP);
CREATE INDEX idx_pd_ngay        ON PHONG_DEM (Ngay);
CREATE INDEX idx_ct_phong       ON CHI_TIET_DAT_PHONG (PhongID);
CREATE INDEX idx_hd_ks_ngaylap  ON HOA_DON (MaKS, NgayLap);
CREATE INDEX idx_tt_dp          ON THANH_TOAN (MaDP, Loai);
CREATE INDEX idx_tt_ks_tg       ON THANH_TOAN (MaKS, ThoiGian);
CREATE INDEX idx_cv_ks_tt       ON CONG_VIEC_BUONG_PHONG (MaKS, TrangThai);
CREATE INDEX idx_bt_phong_ngay  ON LICH_BAO_TRI (PhongID, TuNgay, DenNgay);
CREATE INDEX idx_nk_ks_tg       ON NHAT_KY_HE_THONG (MaKS, ThoiGian);
CREATE INDEX idx_gtm_lookup     ON GIA_THEO_MUA (MaKS, MaLoai, TuNgay, DenNgay, DoUuTien);

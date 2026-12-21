# BÁO CÁO ĐỒ ÁN CUỐI KỲ
## MÔN: HỆ QUẢN TRỊ CƠ SỞ DỮ LIỆU
**Đề tài:** Xây dựng Hệ thống Quản lý Khách sạn sử dụng MariaDB và Web động PHP (PDO)

---

## 1. Giới thiệu bài toán
Hệ thống Quản lý Khách sạn giải quyết các nghiệp vụ cốt lõi tại khách sạn quy mô vừa và nhỏ:
- Quản lý danh mục **loại phòng**, **phòng vật lý** (trạng thái thực tế: Trống, Đang ở, Dọn dẹp, Bảo trì) và **lịch sử thay đổi giá**.
- Quản lý thông tin **khách hàng** (hạng khách hàng tự động theo tổng chi tiêu: Thường / Thân thiết / VIP) và **nhân viên** (phân quyền theo vai trò).
- Quy trình lưu trú khép kín: **Tìm phòng trống theo khoảng ngày → Đặt phòng (hỗ trợ đặt nhiều phòng/phiếu) → Check-in → Ghi nhận dịch vụ → Check-out & Lập hóa đơn** (hoặc Hủy đặt phòng).
- Thống kê **doanh thu 12 tháng**, **công suất sử dụng phòng theo loại**, **top khách hàng**, **doanh thu dịch vụ**.
- Ghi **nhật ký hệ thống (Audit Log)** và bảo vệ toàn vẹn dữ liệu ngay tại tầng Hệ quản trị CSDL (MariaDB).

---

## 2. Thiết kế Cơ sở dữ liệu

### 2.1. Sơ đồ quan hệ thực thể (ERD đầy đủ)
```mermaid
erDiagram
    LOAI_PHONG {
        VARCHAR MaLoai PK
        VARCHAR TenLoai UK
        DECIMAL GiaNgay
        TINYINT SucChua
        DECIMAL DienTich
        VARCHAR MoTa
    }

    PHONG {
        VARCHAR MaPhong PK
        TINYINT Tang
        VARCHAR MaLoai FK
        ENUM TrangThai
        VARCHAR GhiChu
    }

    LICH_SU_GIA {
        INT MaLS PK
        VARCHAR MaLoai FK
        DECIMAL GiaCu
        DECIMAL GiaMoi
        VARCHAR NguoiSua
        DATETIME ThoiGian
    }

    KHACH_HANG {
        INT MaKH PK
        VARCHAR HoTen
        ENUM GioiTinh
        DATE NgaySinh
        VARCHAR CCCD UK
        VARCHAR SDT
        VARCHAR Email
        VARCHAR DiaChi
        VARCHAR QuocTich
        DATETIME NgayTao
    }

    NHAN_VIEN {
        INT MaNV PK
        VARCHAR HoTen
        ENUM GioiTinh
        DATE NgaySinh
        VARCHAR SDT
        VARCHAR Email UK
        VARCHAR ChucVu
        DECIMAL Luong
        DATE NgayVaoLam
        VARCHAR TenDangNhap UK
        CHAR MatKhau
        ENUM VaiTro
        TINYINT TrangThai
    }

    DAT_PHONG {
        INT MaDP PK
        INT MaKH FK
        INT MaNV FK
        DATETIME NgayDat
        DATE NgayNhan
        DATE NgayTra
        TINYINT SoNguoi
        DECIMAL TienCoc
        ENUM TrangThai
        DATETIME ThoiGianCheckIn
        DATETIME ThoiGianCheckOut
        VARCHAR GhiChu
    }

    CHI_TIET_DAT_PHONG {
        INT MaDP PK,FK
        VARCHAR MaPhong PK,FK
        DECIMAL DonGia
    }

    DICH_VU {
        INT MaDV PK
        VARCHAR TenDV UK
        DECIMAL DonGia
        VARCHAR DonViTinh
        TINYINT TrangThai
    }

    SU_DUNG_DICH_VU {
        INT MaSD PK
        INT MaDP FK
        INT MaDV FK
        INT SoLuong
        DECIMAL DonGia
        DATETIME ThoiGian
        DECIMAL ThanhTien
    }

    HOA_DON {
        INT MaHD PK
        INT MaDP FK,UK
        INT MaNV FK
        DATETIME NgayLap
        INT SoDem
        DECIMAL TienPhong
        DECIMAL TienDichVu
        DECIMAL GiamGia
        DECIMAL TongTien
        ENUM PhuongThucTT
    }

    NHAT_KY_HE_THONG {
        BIGINT MaNK PK
        VARCHAR BangDuLieu
        VARCHAR HanhDong
        VARCHAR KhoaChinh
        VARCHAR NoiDung
        VARCHAR NguoiThucHien
        DATETIME ThoiGian
    }

    LOAI_PHONG ||--o{ PHONG : "co"
    LOAI_PHONG ||--o{ LICH_SU_GIA : "luu_lich_su_gia"
    KHACH_HANG ||--o{ DAT_PHONG : "dat_phong"
    NHAN_VIEN  |o--o{ DAT_PHONG : "lap_phieu"
    NHAN_VIEN  |o--o{ HOA_DON   : "thu_ngan"
    DAT_PHONG  ||--|{ CHI_TIET_DAT_PHONG : "gom_phong"
    PHONG      ||--o{ CHI_TIET_DAT_PHONG : "duoc_dat"
    DAT_PHONG  ||--o{ SU_DUNG_DICH_VU : "su_dung"
    DICH_VU    ||--o{ SU_DUNG_DICH_VU : "thuoc_dich_vu"
    DAT_PHONG  ||--o| HOA_DON : "thanh_toan"
```

### 2.2. Danh sách 11 bảng (đạt chuẩn 3NF)
| STT | Bảng | Mô tả | Ràng buộc nổi bật |
|---|---|---|---|
| 1 | `LOAI_PHONG` | Loại phòng, giá niêm yết/đêm, sức chứa | `GiaNgay > 0`, `SucChua BETWEEN 1 AND 10` |
| 2 | `PHONG` | Danh sách phòng vật lý | `ENUM('Trong','DangO','DonDep','BaoTri')`, FK `MaLoai` |
| 3 | `KHACH_HANG` | Thông tin khách hàng | `UNIQUE(CCCD)`, `CHECK(SDT REGEXP ...)`, `CHECK(Email)` |
| 4 | `NHAN_VIEN` | Nhân viên & tài khoản đăng nhập web | `MatKhau` lưu băm `SHA2-256`, `UNIQUE(TenDangNhap)` |
| 5 | `DICH_VU` | Danh mục dịch vụ khách sạn | `UNIQUE(TenDV)`, `DonGia >= 0` |
| 6 | `DAT_PHONG` | Phiếu đặt phòng | `NgayTra > NgayNhan`, `TienCoc >= 0`, `ThoiGianCheckOut >= ThoiGianCheckIn` |
| 7 | `CHI_TIET_DAT_PHONG` | Quan hệ N-N giữa phiếu đặt và phòng | PK `(MaDP, MaPhong)`, chốt `DonGia` tại thời điểm đặt |
| 8 | `SU_DUNG_DICH_VU` | Dịch vụ phát sinh trong quá trình ở | Cột tính toán `ThanhTien AS (SoLuong * DonGia) STORED` |
| 9 | `HOA_DON` | Hóa đơn thanh toán (1-1 với `DAT_PHONG`) | `UNIQUE(MaDP)`, cột tính toán `TongTien STORED`, `GiamGia <= TienPhong + TienDichVu` |
| 10 | `NHAT_KY_HE_THONG` | Audit log ghi tự động bởi trigger | Lưu bảng, hành động, khóa chính, nội dung, người thực hiện |
| 11 | `LICH_SU_GIA` | Lịch sử điều chỉnh giá loại phòng | Ghi tự động bởi trigger `trg_lp_after_update` |

### 2.3. Chỉ mục (Index) tối ưu truy vấn
Tạo 8 chỉ mục phụ trên các cột tìm kiếm/lọc thường xuyên: `idx_kh_hoten`, `idx_kh_sdt`, `idx_dp_ngay (NgayNhan, NgayTra)`, `idx_dp_trangthai`, `idx_ct_phong`, `idx_hd_ngaylap`, `idx_p_trangthai`, `idx_nk_thoigian`.

---

## 3. Các thành phần nâng cao của MariaDB

### 3.1. Stored Functions (6 hàm)
- `fn_phong_trong(MaPhong, TuNgay, DenNgay, BoQuaMaDP)`: kiểm tra phòng không bị trùng lịch đặt.
- `fn_so_dem(MaDP)`: tính số đêm lưu trú thực tế (tối thiểu 1 đêm).
- `fn_tien_phong(MaDP)` & `fn_tien_dich_vu(MaDP)`: tính tiền phòng và tổng tiền dịch vụ.
- `fn_tong_chi_tieu(MaKH)` & `fn_hang_khach_hang(MaKH)`: xếp hạng khách hàng (`VIP` ≥ 30tr, `Thân thiết` ≥ 10tr, còn lại `Thường`).

### 3.2. Stored Procedures (9 thủ tục)
- `sp_tim_phong_trong`: trả về danh sách phòng trống khả dụng theo khoảng ngày và loại phòng.
- `sp_tao_dat_phong`: dùng **TRANSACTION** + xử lý ngoại lệ `EXIT HANDLER FOR SQLEXCEPTION` (`ROLLBACK` + `RESIGNAL`), tách danh sách nhiều phòng, kiểm tra sức chứa.
- `sp_check_in`: dùng **TRANSACTION** + khóa dòng `SELECT ... FOR UPDATE` chống ghi đè đồng thời, kiểm tra ngày nhận và tình trạng phòng.
- `sp_them_dich_vu`: ghi nhận dịch vụ cho phiếu đang ở.
- `sp_check_out`: dùng **TRANSACTION** + `FOR UPDATE`, chuyển trạng thái phiếu sang `DaTra`, tính tiền và lập `HOA_DON`.
- `sp_huy_dat_phong`: hủy phiếu đặt kèm lý do.
- `sp_doanh_thu_theo_thang`: dùng **CTE đệ quy** (`WITH RECURSIVE`) sinh đủ 12 tháng kể cả tháng không có hóa đơn.
- `sp_cong_suat_phong`: tính tỷ lệ đêm đã bán / đêm khả dụng theo loại phòng.
- `sp_dieu_chinh_gia`: minh họa **CURSOR** duyệt qua từng loại phòng để tăng/giảm giá theo %.

### 3.3. Triggers (10 trigger)
- `trg_ctdp_before_insert`: chặn đặt trùng phòng trùng ngày, chặn phòng bảo trì, tự lấy giá niêm yết.
- `trg_dp_before_update`: kiểm soát máy trạng thái (`DaDat → DaNhan/DaHuy`, `DaNhan → DaTra`), cấm sửa ngày nhận khi đã check-in.
- `trg_dp_after_insert` & `trg_dp_after_update`: tự động đồng bộ trạng thái bảng `PHONG` (`DangO` khi check-in, `DonDep` khi check-out) và ghi `NHAT_KY_HE_THONG` theo biến phiên `@app_user`.
- `trg_sddv_before_insert`: chỉ cho thêm dịch vụ khi phiếu đang ở trạng thái `DaNhan` và dịch vụ còn hoạt động.
- `trg_lp_after_update`: ghi `LICH_SU_GIA` khi giá loại phòng thay đổi.
- `trg_hd_before_delete`, `trg_hd_before_update`, `trg_hd_after_insert`: bảo vệ chứng từ hóa đơn (không cho xóa hoặc sửa số tiền), ghi nhật ký lập hóa đơn.
- `trg_p_before_update`: ngăn đổi thủ công trạng thái phòng đang có khách ở.

### 3.4. Views (7 khung nhìn) & Event (1 sự kiện)
- **Views**: `v_phong_chi_tiet`, `v_dat_phong_tong_hop`, `v_hoa_don_chi_tiet`, `v_doanh_thu_thang`, `v_khach_hang_thong_ke`, `v_dich_vu_thong_ke`, `v_doanh_thu_loai_phong`.
- **Event**: `ev_huy_dat_phong_no_show` chạy định kỳ mỗi ngày để tự động hủy các phiếu khách không đến (No-show) quá 1 ngày.

### 3.5. Bảo mật, Phân quyền & Sao lưu
- Phân quyền ở tầng MariaDB bằng **ROLE** (`06_security.sql`): `role_quanly`, `role_letan`, `role_ketoan` gắn cho các tài khoản `ql_hotel`, `letan_hotel`, `ketoan_hotel`.
- Ứng dụng web sử dụng **PDO Prepared Statements (truy vấn tham số hóa)** trong `web/includes/db.php` chống SQL Injection, mật khẩu nhân viên băm `SHA2-256`.
- Script `database/backup.sh` sao lưu đầy đủ dữ liệu, routines, triggers, events bằng `mariadb-dump --single-transaction`.

---

## 4. Ứng dụng Web động (PHP PDO + MariaDB)
- **Kiến trúc**: PHP 8 (PDO MySQL/MariaDB thuần, không cần framework ngoài) + Bootstrap 5 + Chart.js.
- **Chức năng chính**:
  - Đăng nhập, đổi mật khẩu, phân quyền giao diện theo 3 vai trò (`QuanLy`, `LeTan`, `KeToan`).
  - **Tổng quan**: thống kê nhanh, danh sách chờ nhận/trả phòng hôm nay, sơ đồ phòng trực quan theo tầng, biểu đồ doanh thu năm.
  - **Phòng & Loại phòng**: CRUD, lọc theo tầng/loại/trạng thái, cập nhật trạng thái dọn phòng/bảo trì, điều chỉnh giá hàng loạt (gọi `sp_dieu_chinh_gia`), xem lịch sử giá.
  - **Đặt phòng**: tìm phòng trống (`sp_tim_phong_trong`), chọn nhiều phòng cùng lúc (`sp_tao_dat_phong`), check-in (`sp_check_in`), thêm/xóa dịch vụ (`sp_them_dich_vu`), check-out & lập hóa đơn (`sp_check_out`), hủy phiếu (`sp_huy_dat_phong`).
  - **Khách hàng, Dịch vụ, Hóa đơn** (hỗ trợ in hóa đơn), **Nhân viên**.
  - **Báo cáo thống kê**: doanh thu 12 tháng, doanh thu loại phòng, công suất phòng, top khách hàng, doanh thu dịch vụ.
  - **Quản trị CSDL**: xem trực tiếp **Nhật ký hệ thống** và danh sách toàn bộ **Bảng, View, Function, Procedure, Trigger, Event, Constraint** từ `information_schema`.

# BÁO CÁO NÂNG CẤP HỆ THỐNG QUẢN LÝ CHUỖI KHÁCH SẠN (HotelDB Chain)

## 1. Tổng quan nâng cấp

Dự án đã được nâng cấp toàn diện từ mô hình **1 khách sạn (11 bảng)** lên **hệ thống quản lý chuỗi khách sạn đa cơ sở (26 bảng chuẩn hóa)** theo đúng đặc tả trong `DAC_TA_NANG_CAP.md`.

### Thống kê đối tượng CSDL

| Thành phần | Trước nâng cấp | Sau nâng cấp |
|---|---|---|
| Bảng (InnoDB) | 11 | 26 |
| Stored Functions | 6 | 12 |
| Stored Procedures | 9 | 19 |
| Triggers | 10 | 14 |
| Views | 7 | 10 |
| Scheduled Events | 1 | 2 |
| Database Roles | 3 | 4 (+ `SET DEFAULT ROLE`) |

## 2. Khắc phục lỗi nền tảng (Giai đoạn 0: L1–L5)

- **L1 (CRLF → LF):** Chuyển toàn bộ file mã nguồn sang LF và thêm `.gitattributes`.
- **L2 (Chống đặt trùng đồng thời):** Thêm `SELECT ... FOR UPDATE` trên dòng `PHONG` ở đầu `trg_ctdp_before_insert`, kết hợp bảng `PHONG_DEM` (`PRIMARY KEY (PhongID, Ngay)`) và cơ chế retry deadlock tối đa 3 lần trong `sp_tao_dat_phong`.
- **L3 (Thay đổi ngày an toàn):** Mọi thao tác đổi ngày / gia hạn đi qua `sp_doi_ngay`, khóa transaction và kiểm tra trực tiếp `PHONG_DEM` + `LICH_BAO_TRI`.
- **L4 (Quyền `SHOW GRANTS`):** Tách kiểm tra quyền sang `database/07_admin_checks.sql` (chạy bằng root), giúp `07_test_queries.sql` chạy trọn vẹn bằng `hotel_app`.
- **L5 (`SET DEFAULT ROLE`):** Bổ sung `SET DEFAULT ROLE` cho `ql_hotel`, `letan_hotel`, `ketoan_hotel`, `buongphong_hotel`.

## 3. Sơ đồ ERD tổng quan (Mermaid)

```mermaid
erDiagram
    KHACH_SAN ||--o{ KHACH_SAN_LOAI_PHONG : "bán loại phòng"
    LOAI_PHONG ||--o{ KHACH_SAN_LOAI_PHONG : "áp dụng"
    KHACH_SAN_LOAI_PHONG ||--o{ PHONG : "sở hữu"
    KHACH_SAN ||--o{ NHAN_VIEN_KHACH_SAN : "phân công"
    NHAN_VIEN ||--o{ NHAN_VIEN_KHACH_SAN : "làm việc"
    KHACH_SAN ||--o{ CHINH_SACH : "cấu hình"
    KHACH_SAN ||--o{ DAT_PHONG : "tiếp nhận"
    KHACH_HANG ||--o{ DAT_PHONG : "đặt"
    DAT_PHONG ||--o{ CHI_TIET_DAT_PHONG : "gồm"
    PHONG ||--o{ CHI_TIET_DAT_PHONG : "được đặt"
    DAT_PHONG ||--o{ PHONG_DEM : "giữ đêm"
    PHONG ||--o{ PHONG_DEM : "tồn theo đêm"
    DAT_PHONG ||--o{ KHACH_LUU_TRU : "khách ở cùng"
    DAT_PHONG ||--o{ SU_DUNG_DICH_VU : "dùng dịch vụ"
    DAT_PHONG ||--o{ HOA_DON : "lập hóa đơn"
    DAT_PHONG ||--o{ THANH_TOAN : "giao dịch sổ cái"
    PHONG ||--o{ CONG_VIEC_BUONG_PHONG : "dọn phòng"
    PHONG ||--o{ LICH_BAO_TRI : "bảo trì"
```

## 4. Kiến trúc giá động & chống đặt trùng

- `fn_gia_dem(MaKS, MaLoai, Ngay)` tính giá theo thứ tự:
  1. `GIA_THEO_MUA` (ưu tiên `DoUuTien` cao nhất) → nếu không có, lấy `KHACH_SAN_LOAI_PHONG.GiaCoBan`.
  2. Nếu trùng `NGAY_LE`: nhân hệ số ngày lễ.
  3. Ngược lại: nhân hệ số `GIA_CUOI_TUAN` theo `DAYOFWEEK(Ngay)` (mặc định `1.00`).
- Giá từng đêm được **chốt cứng** trong `PHONG_DEM.DonGia`, do đó thay đổi bảng giá về sau không làm biến đổi tiền của các phiếu đặt cũ.

## 5. Nghiệp vụ & phân quyền

- **Nghiệp vụ N1–N9:** Đổi ngày/gia hạn, đổi phòng (lưu `LICH_SU_DOI_PHONG`), trả sớm giải phóng đêm chưa ở, phụ thu nhận sớm/trả muộn, hủy & hoàn cọc tự động theo `CHINH_SACH`, danh sách khách ở cùng (`KHACH_LUU_TRU`), tách/gộp hóa đơn bảo toàn tổng tiền, buồng phòng tự tạo task khi check-out, lịch bảo trì chặn đặt phòng.
- **Sổ cái `THANH_TOAN` bất biến:** Trigger `trg_tt_before_update` và `trg_tt_before_delete` chặn tuyệt đối sửa/xóa.
- **Phân quyền 2 lớp:**
  - Lớp CSDL: 4 DB Role với `SET DEFAULT ROLE`.
  - Lớp Web: Kiểm tra `MaKS` từ session ở server, hàm `require_record_hotel_access()` trả `HTTP 403` khi đổi `id` trên URL sang khách sạn khác.

## 6. Bảo mật, vận hành & kiểm thử

- Mật khẩu dùng `password_hash()` (bcrypt) với cơ chế tự động nâng cấp từ SHA2-256 ở lần đăng nhập thành công đầu tiên.
- CSRF token trên toàn bộ form POST, khóa tài khoản 15 phút sau 5 lần sai, session timeout 30 phút, cookie `HttpOnly` / `SameSite=Lax` / `Secure` (HTTPS), chống open redirect (`//`), che CCCD trên danh sách và ghi `NHAT_KY_HE_THONG` khi xem đầy đủ.
- Đóng gói `docker-compose.yml` (Nginx + PHP-FPM 8.2 + MariaDB 10.11 bật `event_scheduler=ON`).
- Script sao lưu (`database/backup.sh`) và kiểm thử khôi phục (`database/restore_test.sh`).
- Bộ kiểm thử tự động `tests/run_tests.py` phủ đủ 10 kịch bản bắt buộc ở Mục 11.

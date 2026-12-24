# Hệ thống Quản lý Chuỗi Khách sạn (HotelDB Chain)

Hệ thống quản lý chuỗi khách sạn đa cơ sở xây dựng bằng **MariaDB 10.11+ (InnoDB)**, **PHP 8 thuần + PDO**, **Bootstrap 5**, và **Chart.js** theo đúng đặc tả nâng cấp trong `DAC_TA_NANG_CAP.md`.

## Điểm nổi bật

- **Đa khách sạn (Multi-Hotel):** Quản lý nhiều cơ sở khách sạn (`HN01`, `DN01`, `SG01`...) trên một CSDL thống nhất; khách hàng dùng chung toàn chuỗi; phòng, giá, nhân viên, dịch vụ, tồn phòng, hóa đơn, nhật ký tách riêng theo `MaKS`.
- **Chống đặt trùng tuyệt đối:** Khóa dòng `PHONG ... FOR UPDATE` trong trigger + bảng tồn phòng theo đêm `PHONG_DEM` (`PRIMARY KEY (PhongID, Ngay)`) + retry deadlock 3 lần trong `sp_tao_dat_phong`.
- **Giá động theo đêm:** `fn_gia_dem(MaKS, MaLoai, Ngay)` ưu tiên giá theo mùa (`GIA_THEO_MUA`) → giá cơ bản KS (`KHACH_SAN_LOAI_PHONG`), sau đó nhân hệ số ngày lễ (`NGAY_LE`) hoặc cuối tuần (`GIA_CUOI_TUAN`). Giá chốt từng đêm lưu bất biến trong `PHONG_DEM`.
- **Sổ cái thanh toán bất biến:** `THANH_TOAN` cấm sửa/xóa bằng trigger; công nợ tính tự động `Tổng phải trả − (Cọc + Thanh toán − Hoàn)`.
- **Đầy đủ nghiệp vụ:** Đổi ngày/gia hạn (`sp_doi_ngay`), đổi phòng (`sp_doi_phong`), trả sớm/phụ thu nhận sớm & trả muộn (`sp_check_out`), hủy & hoàn cọc theo chính sách (`sp_huy_dat_phong`), khách ở cùng (`KHACH_LUU_TRU`), tách/gộp hóa đơn đoàn (`sp_tach_hoa_don`, `sp_gop_hoa_don`), buồng phòng tự động sau check-out (`CONG_VIEC_BUONG_PHONG`), lịch bảo trì chặn đặt (`LICH_BAO_TRI`).
- **Phân quyền 5 vai trò:** `QuanTriChuoi`, `QuanLyKS`, `LeTan`, `KeToan`, `BuongPhong` + kiểm tra quyền theo bản ghi ở server (trả HTTP 403 nếu truy cập dữ liệu KS khác).
- **Bảo mật:** `password_hash()` / `password_verify()` (tự nâng cấp SHA2 cũ lên bcrypt), CSRF token mọi form POST, khóa tạm sau 5 lần đăng nhập sai, timeout 30 phút, cookie `HttpOnly`/`SameSite`/`Secure`, validate redirect nội bộ (chặn `//`), che CCCD (ghi audit log khi xem đầy đủ), ẩn lỗi SQL thô và ghi ra `web/logs/app_error.log`.
- **Đặt phòng trực tuyến:** `web/online/` — tìm phòng theo thành phố/ngày/số người → giữ phòng 15 phút chờ cọc → tra cứu hoặc hủy bằng mã phiếu + mã xác minh.
- **Báo cáo KPI chuỗi:** Công suất, ADR, RevPAR, so sánh giữa các khách sạn, thực thu theo phương thức, tỷ lệ hủy/no-show, nguồn đặt phòng, xuất CSV (UTF-8 BOM).

## Cấu trúc thư mục

```text
dbsm_project/
├── .gitattributes                 # Ép xuống dòng LF
├── .env.example                   # Mẫu biến môi trường production
├── docker-compose.yml             # Nginx + PHP-FPM + MariaDB 10.11 (event_scheduler=ON)
├── docker/
│   ├── Dockerfile.php
│   └── nginx.conf
├── database/
│   ├── 00_setup_user.sql          # Tạo DB, user hotel_app & bật event_scheduler (chạy bằng root)
│   ├── 01_schema.sql              # 26 bảng chuẩn hóa, InnoDB, CHECK, INDEX
│   ├── 02_functions_procedures.sql# 12 Functions & 19 Stored Procedures
│   ├── 03_triggers.sql            # 14 Triggers (khóa dòng, bất biến, tự tạo việc buồng phòng, audit)
│   ├── 04_views_events.sql        # 10 Views & 2 Scheduled Events
│   ├── 05_seed.sql                # Dữ liệu mẫu 3 KS (54 phòng, 2600+ phiếu đặt, PHONG_DEM, THANH_TOAN)
│   ├── 06_security.sql            # 4 DB Role + SET DEFAULT ROLE
│   ├── 07_test_queries.sql        # Kiểm thử DBMS bằng hotel_app
│   ├── 07_admin_checks.sql        # Kiểm tra SHOW GRANTS bằng root
│   ├── migrate_001_multi_hotel.sql# Script nâng cấp từ DB 1 KS cũ sang đa KS (có đối chiếu checksum)
│   ├── generate_seed.py           # Sinh dữ liệu mẫu 3 khách sạn
│   ├── install.sh                 # Cài mới toàn bộ CSDL
│   ├── backup.sh                  # Sao lưu tự động (giữ 14 bản gần nhất)
│   └── restore_test.sh            # Kiểm thử khôi phục vào DB tạm
├── tests/
│   └── run_tests.py               # Bộ kiểm thử tự động 10 kịch bản bắt buộc (Mục 11)
├── web/
│   ├── includes/                  # config, db, auth (CSRF/RBAC/multi-hotel), helpers, header, footer
│   ├── assets/style.css           # Responsive mobile-friendly CSS
│   ├── online/                    # Cổng đặt phòng trực tuyến (index, book, lookup)
│   ├── index.php, login.php, logout.php, change_password.php, switch_hotel.php
│   ├── bookings.php, booking_create.php, booking_detail.php, booking_confirm.php
│   ├── rooms.php, room_calendar.php, price_history.php, pricing.php, promotions.php
│   ├── customers.php, customer_form.php, customer_detail.php
│   ├── services.php, invoices.php, invoice_detail.php, payments.php
│   ├── housekeeping.php, maintenance.php, policies.php
│   ├── reports.php, staff.php, audit_log.php, db_objects.php
├── run.sh
├── BAO_CAO.md
└── README.md
```

## Hướng dẫn cài đặt & chạy

### Cách 1: Chạy trực tiếp trên Linux / Ubuntu

```bash
# 1. Cài PHP + MariaDB (nếu chưa có)
sudo apt update && sudo apt install -y mariadb-server php-cli php-mysql

# 2. Tạo database, user & bật event_scheduler (chạy 1 lần bằng root)
sudo mariadb < database/00_setup_user.sql

# 3. Cài đặt toàn bộ schema, routine, trigger, view, seed 3 KS, phân quyền
bash database/install.sh

# 4. Kiểm thử DBMS
mariadb -u hotel_app -pHotel@123 hotel_db < database/07_test_queries.sql
sudo mariadb < database/07_admin_checks.sql

# 5. Khởi chạy web PHP
bash run.sh
```

Mở trình duyệt tại:
- Quản trị nội bộ: **http://127.0.0.1:8000**
- Đặt phòng trực tuyến: **http://127.0.0.1:8000/online/index.php**

### Cách 2: Chạy bằng Docker Compose

```bash
cp .env.example .env
# Sửa mật khẩu trong .env
docker compose up -d --build
```

## Kiểm thử tự động

```bash
python3 tests/run_tests.py
```

## Chuyển đổi từ dữ liệu cũ (1 khách sạn)

```bash
bash database/backup.sh
mariadb -u hotel_app -pHotel@123 hotel_db < database/migrate_001_multi_hotel.sql
```

## Sao lưu & kiểm thử khôi phục

```bash
bash database/backup.sh
sudo bash database/restore_test.sh
```

## Tài khoản dev mặc định (tự ẩn khi `APP_ENV=prod`)

| Vai trò | Tài khoản | Mật khẩu | Phạm vi |
|---|---|---|---|
| Quản trị chuỗi | `admin` | `admin123` | Toàn chuỗi (3 KS) |
| Quản lý KS HN | `ql_hn` | `123456` | `HN01` |
| Lễ tân HN | `letan1` | `123456` | `HN01` |
| Kế toán | `ketoan1` | `123456` | `HN01`, `DN01` |
| Buồng phòng HN | `buong1` | `123456` | `HN01` |
| Quản lý / Lễ tân ĐN | `ql_dn` / `letan2` | `123456` | `DN01` |
| Quản lý / Lễ tân SG | `ql_sg` / `letan3` | `123456` | `SG01` |

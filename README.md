# Hệ thống Quản lý Khách sạn (Hotel DBMS)

Đồ án cuối kỳ môn **Hệ quản trị Cơ sở dữ liệu** sử dụng **MariaDB** kết hợp ứng dụng web động **PHP (PDO)** + Bootstrap 5 + Chart.js.

## Cấu trúc thư mục

```text
hotel_management/
├── database/
│   ├── 00_setup_user.sql           # Tạo CSDL hotel_db & user hotel_app (chạy 1 lần bằng root)
│   ├── 01_schema.sql               # 11 bảng, khóa chính/ngoại, CHECK, cột tính toán, INDEX
│   ├── 02_functions_procedures.sql # 6 Functions & 9 Stored Procedures (Transaction, CTE, Cursor)
│   ├── 03_triggers.sql             # 10 Triggers kiểm soát nghiệp vụ & ghi nhật ký tự động
│   ├── 04_views_events.sql         # 7 Views & 1 Event tự động hủy phiếu No-show
│   ├── 05_seed.sql                 # Dữ liệu mẫu (sinh bởi generate_seed.py)
│   ├── 06_security.sql             # Phân quyền bằng ROLE (role_quanly, role_letan, role_ketoan)
│   ├── 07_test_queries.sql         # Truy vấn mẫu & kiểm thử DBMS
│   ├── generate_seed.py            # Script sinh dữ liệu mẫu không trùng lịch theo ngày hiện tại
│   ├── install.sh                  # Cài đặt / reset toàn bộ CSDL bằng 1 lệnh
│   └── backup.sh                   # Sao lưu CSDL bằng mariadb-dump
├── web/                            # Ứng dụng web động PHP (không cần framework ngoài)
│   ├── includes/
│   │   ├── config.php              # Cấu hình kết nối MariaDB
│   │   ├── db.php                  # Lớp PDO (Prepared Statements chống SQL Injection, gọi SP)
│   │   ├── auth.php                # Session & phân quyền theo vai trò
│   │   ├── helpers.php             # Định dạng tiền tệ, ngày tháng, badge, phân trang
│   │   ├── header.php              # Giao diện khung (sidebar, topbar, flash)
│   │   └── footer.php
│   ├── assets/style.css            # Giao diện tùy chỉnh
│   ├── index.php                   # Tổng quan + sơ đồ phòng + biểu đồ doanh thu
│   ├── login.php, logout.php, change_password.php
│   ├── rooms.php, price_history.php
│   ├── customers.php, customer_form.php, customer_detail.php
│   ├── bookings.php, booking_create.php, booking_detail.php
│   ├── services.php, invoices.php, invoice_detail.php
│   ├── reports.php, staff.php, audit_log.php, db_objects.php
├── run.sh                          # Script khởi chạy web PHP (php -S)
├── BAO_CAO.md                      # Báo cáo chi tiết đồ án cuối kỳ (kèm sơ đồ ERD Mermaid)
└── README.md                       # File hướng dẫn này
```

## Hướng dẫn cài đặt & chạy trên máy

### Bước 1: Cài PHP + driver MariaDB (nếu máy chưa có)

```bash
sudo apt update && sudo apt install -y php-cli php-mysql
```

### Bước 2: Tạo database và user MariaDB (chỉ chạy 1 lần bằng quyền `root`)

```bash
cd hotel_management
sudo mariadb < database/00_setup_user.sql
```

*(Tùy chọn: bật Event Scheduler để event tự động hủy phiếu No-show hoạt động)*
```bash
sudo mariadb -e "SET GLOBAL event_scheduler = ON;"
```

### Bước 3: Khởi tạo schema, routine, trigger, view, dữ liệu mẫu và phân quyền

```bash
bash database/install.sh
```

Kiểm thử các truy vấn, thủ tục, view và phân quyền:
```bash
mariadb -u hotel_app -pHotel@123 hotel_db < database/07_test_queries.sql
```

### Bước 4: Chạy ứng dụng web PHP

```bash
bash run.sh
```

Mở trình duyệt tại: **http://127.0.0.1:8000**

*(Hoặc copy thư mục `web/` vào `/var/www/html/hotel` nếu chạy bằng Apache/XAMPP — không cần cấu hình `.htaccess`.)*

## Tài khoản đăng nhập demo

| Vai trò | Tên đăng nhập | Mật khẩu | Phạm vi quyền |
|---|---|---|---|
| **Quản lý** | `admin` | `admin123` | Toàn bộ chức năng + Nhân viên, Nhật ký, Đối tượng CSDL, điều chỉnh giá |
| **Lễ tân** | `letan1` / `letan2` / `letan3` | `123456` | Đặt phòng, Check-in/out, Khách hàng, Dịch vụ, Hóa đơn |
| **Kế toán** | `ketoan1` | `123456` | Xem phòng, Khách hàng, Hóa đơn, Báo cáo doanh thu & công suất |

## Sao lưu & khôi phục CSDL

- **Sao lưu:** `bash database/backup.sh` (lưu trong `database/backups/`)
- **Khôi phục:** `mariadb -u hotel_app -pHotel@123 hotel_db < database/backups/<ten_file>.sql`

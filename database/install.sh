#!/usr/bin/env bash
# =====================================================================
#  Cài đặt / cài lại toàn bộ CSDL hotel_db bằng user hotel_app
#  (yêu cầu đã chạy 00_setup_user.sql bằng root trước đó 1 lần)
#  Dùng:  bash database/install.sh
# =====================================================================
set -euo pipefail
cd "$(dirname "$0")"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-hotel_app}"
DB_PASS="${DB_PASSWORD:-Hotel@123}"
MYSQL=(mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" --default-character-set=utf8mb4)

echo ">> Sinh dữ liệu mẫu 3 khách sạn (HN01, DN01, SG01) theo ngày hôm nay..."
python3 generate_seed.py

for f in 01_schema.sql 02_functions_procedures.sql 03_triggers.sql 04_views_events.sql 05_seed.sql 06_security.sql; do
    echo ">> Chạy $f"
    "${MYSQL[@]}" < "$f"
done

echo ">> Đặt DEFAULT ROLE cho từng tài khoản CSDL minh họa..."
mariadb -h "$DB_HOST" -P "$DB_PORT" -u ql_hotel         -p'QuanLy@123'     -e "SET DEFAULT ROLE role_quanly;"
mariadb -h "$DB_HOST" -P "$DB_PORT" -u letan_hotel      -p'LeTan@123'      -e "SET DEFAULT ROLE role_letan;"
mariadb -h "$DB_HOST" -P "$DB_PORT" -u ketoan_hotel     -p'KeToan@123'     -e "SET DEFAULT ROLE role_ketoan;"
mariadb -h "$DB_HOST" -P "$DB_PORT" -u buongphong_hotel -p'BuongPhong@123' -e "SET DEFAULT ROLE role_buongphong;"

echo ">> Hoàn tất. Thống kê:"
"${MYSQL[@]}" hotel_db -e "
SELECT (SELECT COUNT(*) FROM KHACH_SAN) AS KhachSan,
       (SELECT COUNT(*) FROM PHONG) AS Phong,
       (SELECT COUNT(*) FROM KHACH_HANG) AS KhachHang,
       (SELECT COUNT(*) FROM DAT_PHONG) AS DatPhong,
       (SELECT COUNT(*) FROM PHONG_DEM) AS PhongDem,
       (SELECT COUNT(*) FROM HOA_DON) AS HoaDon,
       (SELECT COUNT(*) FROM THANH_TOAN) AS ThanhToan;"

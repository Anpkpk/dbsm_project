#!/usr/bin/env bash
# Kiểm thử khôi phục từ bản sao lưu mới nhất vào CSDL tạm hotel_db_restore_test
# Chạy: bash database/restore_test.sh [duong_dan_file_backup.sql]
set -euo pipefail
cd "$(dirname "$0")"

FILE="${1:-$(ls -1t backups/*.sql 2>/dev/null | head -n 1)}"
if [[ -z "${FILE:-}" || ! -f "$FILE" ]]; then
    echo "Lỗi: Không tìm thấy file sao lưu. Hãy chạy bash database/backup.sh trước."
    exit 1
fi

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-root}"
TEST_DB="hotel_db_restore_test"

echo ">> Tạo DB tạm ${TEST_DB} và khôi phục từ ${FILE}..."
mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -e "DROP DATABASE IF EXISTS \`${TEST_DB}\`; CREATE DATABASE \`${TEST_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" --default-character-set=utf8mb4 "$TEST_DB" < "$FILE"

echo ">> Đối chiếu số lượng bản ghi sau khi khôi phục:"
mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$TEST_DB" -e "
SELECT 'KHACH_SAN' AS Bang, COUNT(*) AS SoDong FROM KHACH_SAN
UNION ALL SELECT 'PHONG', COUNT(*) FROM PHONG
UNION ALL SELECT 'DAT_PHONG', COUNT(*) FROM DAT_PHONG
UNION ALL SELECT 'PHONG_DEM', COUNT(*) FROM PHONG_DEM
UNION ALL SELECT 'HOA_DON', COUNT(*) FROM HOA_DON
UNION ALL SELECT 'THANH_TOAN', COUNT(*) FROM THANH_TOAN;"

echo ">> Xóa DB tạm ${TEST_DB}..."
mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -e "DROP DATABASE \`${TEST_DB}\`;"
echo ">> KHÔI PHỤC THÀNH CÔNG!"


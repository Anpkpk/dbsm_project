#!/usr/bin/env bash
# Sao lưu CSDL hotel_db (cấu trúc + dữ liệu + routine + trigger + event)
# Gợi ý cron chạy 02:00 hằng ngày:
#   0 2 * * * /path/to/dbsm_project/database/backup.sh
set -euo pipefail
cd "$(dirname "$0")"
mkdir -p backups

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-hotel_db}"
DB_USER="${DB_USER:-hotel_app}"
DB_PASS="${DB_PASSWORD:-Hotel@123}"

FILE="backups/${DB_NAME}_$(date +%Y%m%d_%H%M%S).sql"
mariadb-dump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" \
    --single-transaction --routines --triggers --events \
    --default-character-set=utf8mb4 "$DB_NAME" > "$FILE"

echo "Đã sao lưu: $FILE ($(du -h "$FILE" | cut -f1))"

# Giữ tối đa 14 bản sao lưu gần nhất
ls -1t backups/${DB_NAME}_*.sql 2>/dev/null | tail -n +15 | xargs -r rm -f

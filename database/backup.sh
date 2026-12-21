#!/usr/bin/env bash
# Sao lưu CSDL hotel_db (cấu trúc + dữ liệu + routine + trigger + event)
# Dùng:   bash database/backup.sh
# Khôi phục: mariadb -u hotel_app -p hotel_db < backups/hotel_db_xxx.sql
set -e
cd "$(dirname "$0")"
mkdir -p backups
FILE="backups/hotel_db_$(date +%Y%m%d_%H%M%S).sql"
mariadb-dump -u "${DB_USER:-hotel_app}" -p"${DB_PASSWORD:-Hotel@123}" \
    --single-transaction --routines --triggers --events \
    --default-character-set=utf8mb4 hotel_db > "$FILE"
echo "Đã sao lưu: $FILE ($(du -h "$FILE" | cut -f1))"

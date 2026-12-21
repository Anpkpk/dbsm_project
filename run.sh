#!/usr/bin/env bash
# Chạy web động PHP Quản lý Khách sạn (PHP built-in server)
# Dùng:  bash run.sh
set -e
cd "$(dirname "$0")/web"

if ! command -v php >/dev/null 2>&1; then
    echo "Lỗi: Chưa cài PHP trên máy."
    echo "Cài trên Ubuntu/Debian bằng lệnh:"
    echo "  sudo apt update && sudo apt install -y php-cli php-mysql"
    exit 1
fi

if ! php -m | grep -qi pdo_mysql; then
    echo "Lỗi: Thiếu extension pdo_mysql cho PHP."
    echo "Cài bằng lệnh:  sudo apt install -y php-mysql"
    exit 1
fi

PORT="${PORT:-8000}"
echo ">> Khởi động web PHP tại http://127.0.0.1:${PORT}"
php -S "127.0.0.1:${PORT}"

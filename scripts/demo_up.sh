#!/usr/bin/env bash
# Khởi động web PHP + mở Cloudflare Quick Tunnel (link HTTPS công khai cho thầy truy cập)
# Dùng: bash scripts/demo_up.sh
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
PORT="${PORT:-8000}"
CLOUDFLARED="$(command -v cloudflared || echo "$HOME/.local/bin/cloudflared")"

if [[ ! -x "$CLOUDFLARED" ]]; then
    echo "Lỗi: Chưa tìm thấy cloudflared tại $CLOUDFLARED"
    exit 1
fi

PHP_PID=""
cleanup() {
    if [[ -n "$PHP_PID" ]]; then
        kill "$PHP_PID" >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT INT TERM

if ! ss -tln 2>/dev/null | grep -q ":${PORT} "; then
    echo ">> Khởi động PHP server tại http://0.0.0.0:${PORT} ..."
    php -S "0.0.0.0:${PORT}" -t "${ROOT_DIR}/web" >/tmp/hotel_php.log 2>&1 &
    PHP_PID=$!
    sleep 1
else
    echo ">> Port ${PORT} đã có server đang chạy."
fi

echo ">> Mở Cloudflare Tunnel tới http://127.0.0.1:${PORT} (nhấn Ctrl+C để đóng)..."
exec "$CLOUDFLARED" tunnel --url "http://127.0.0.1:${PORT}"

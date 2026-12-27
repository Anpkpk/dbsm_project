#!/usr/bin/env bash
# Xem trực tiếp toàn bộ câu lệnh SQL chạy vào MariaDB (general_log)
# hoặc theo dõi Audit Log (NHAT_KY_HE_THONG) khi demo cho thầy.
#
# Cách dùng:
#   bash scripts/watch_sql_log.sh           # Bật MariaDB general_log (tô màu, highlight INSERT/UPDATE/DELETE/CALL)
#   bash scripts/watch_sql_log.sh --writes  # Chỉ hiện các lệnh ghi dữ liệu (INSERT/UPDATE/DELETE/CALL/COMMIT)
#   bash scripts/watch_sql_log.sh --audit   # Không cần sudo: theo dõi bảng NHAT_KY_HE_THONG & DAT_PHONG mỗi 1 giây
set -euo pipefail

MODE="all"
if [[ "${1:-}" == "--writes" ]]; then
    MODE="writes"
elif [[ "${1:-}" == "--audit" ]]; then
    MODE="audit"
fi

if [[ "$MODE" == "audit" ]]; then
    echo ">> Đang theo dõi NHAT_KY_HE_THONG + DAT_PHONG (nhấn Ctrl+C để dừng)..."
    while true; do
        clear
        echo "=== LIVE DATABASE MONITOR ($(date '+%H:%M:%S')) ==="
        mariadb -u hotel_app -p'Hotel@123' hotel_db -e "
            SELECT MaNK, ThoiGian, BangDuLieu, HanhDong, KhoaChinh, LEFT(NoiDung, 70) AS NoiDung
            FROM NHAT_KY_HE_THONG
            ORDER BY MaNK DESC
            LIMIT 12;
            SELECT dp.MaDP, dp.MaCode, kh.HoTen, dp.NgayNhanDuKien, dp.NgayTraDuKien, dp.TrangThai, dp.TongTien
            FROM DAT_PHONG dp
            JOIN KHACH_HANG kh ON kh.MaKH = dp.MaKH
            ORDER BY dp.MaDP DESC
            LIMIT 6;
        " 2>/dev/null || echo "(Đang chờ kết nối MariaDB...)"
        sleep 1
    done
    exit 0
fi

# Chế độ MariaDB general_log thật (cần quyền sudo để đọc file log + quyền MariaDB root để bật/tắt biến GLOBAL)
echo ">> Đang bật MariaDB general_log..."
sudo -v

ROOT_MYSQL=(sudo mariadb)
if ! "${ROOT_MYSQL[@]}" -e "SELECT 1;" >/dev/null 2>&1; then
    DB_ROOT_PASS="${DB_ROOT_PASSWORD:-}"
    if [[ -z "$DB_ROOT_PASS" ]]; then
        read -r -s -p "Nhập mật khẩu MariaDB user 'root': " DB_ROOT_PASS
        echo ""
    fi
    ROOT_MYSQL=(mariadb -u root "-p${DB_ROOT_PASS}")
    if ! "${ROOT_MYSQL[@]}" -e "SELECT 1;" >/dev/null 2>&1; then
        echo "Lỗi: Không đăng nhập được MariaDB bằng user 'root' (sai mật khẩu)."
        echo "Mẹo: Nếu không nhớ mật khẩu root, dùng chế độ không cần root:"
        echo "  bash scripts/watch_sql_log.sh --audit"
        exit 1
    fi
fi

DATADIR=$("${ROOT_MYSQL[@]}" -N -s -e "SELECT @@datadir;")
LOG_NAME=$("${ROOT_MYSQL[@]}" -N -s -e "SELECT @@general_log_file;")
if [[ "$LOG_NAME" == /* ]]; then
    LOG_FILE="$LOG_NAME"
else
    LOG_FILE="${DATADIR%/}/${LOG_NAME}"
fi

cleanup() {
    echo ""
    echo ">> Đang tắt MariaDB general_log..."
    "${ROOT_MYSQL[@]}" -e "SET GLOBAL general_log = 'OFF';" >/dev/null 2>&1 || true
    echo ">> Đã tắt general_log an toàn."
}
trap cleanup EXIT INT TERM

"${ROOT_MYSQL[@]}" -e "SET GLOBAL log_output = 'FILE'; SET GLOBAL general_log = 'ON';"
echo ">> Đã bật general_log tại: $LOG_FILE"
if [[ "$MODE" == "writes" ]]; then
    echo ">> Chế độ: CHỈ HIỆN LỆNH THAY ĐỔI DỮ LIỆU (INSERT/UPDATE/DELETE/CALL/BEGIN/COMMIT)"
else
    echo ">> Chế độ: HIỆN TOÀN BỘ SQL (tô màu nổi bật lệnh INSERT/UPDATE/DELETE/CALL)"
fi
echo ">> Nhấn Ctrl+C để dừng và tự động tắt general_log."
echo "--------------------------------------------------------------------------------"

sudo tail -n 0 -f "$LOG_FILE" | awk -v mode="$MODE" '
{
    # Bỏ qua các dòng noise không cần thiết khi demo
    if ($0 ~ /Connect\t|Quit\t|Init DB\t|SET NAMES|SET SESSION/) next;

    upper = toupper($0);
    is_write = (upper ~ /(INSERT |UPDATE |DELETE |CALL |REPLACE |BEGIN|START TRANSACTION|COMMIT|ROLLBACK)/);

    if (mode == "writes" && !is_write) next;

    if (upper ~ /CALL /) {
        printf "\033[1;35m%s\033[0m\n", $0;  # Tím đậm: Stored Procedure
    } else if (upper ~ /INSERT /) {
        printf "\033[1;32m%s\033[0m\n", $0;  # Xanh lá đậm: INSERT
    } else if (upper ~ /UPDATE /) {
        printf "\033[1;33m%s\033[0m\n", $0;  # Vàng đậm: UPDATE
    } else if (upper ~ /DELETE /) {
        printf "\033[1;31m%s\033[0m\n", $0;  # Đỏ đậm: DELETE
    } else if (upper ~ /(BEGIN|START TRANSACTION|COMMIT|ROLLBACK)/) {
        printf "\033[1;36m%s\033[0m\n", $0;  # Cyan đậm: Transaction
    } else {
        printf "\033[0;90m%s\033[0m\n", $0;  # Xám nhạt: SELECT
    }
    fflush();
}
'

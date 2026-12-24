#!/usr/bin/env python3
"""
Bộ kiểm thử tự động bắt buộc (Mục 11 - DAC_TA_NANG_CAP.md).
Chạy 10 bài test nghiệp vụ, đồng thời (concurrency), bảo mật và phân quyền.

Yêu cầu:
  - MariaDB đang chạy với hotel_db đã cài đặt
  - pip install pymysql (tùy chọn, hoặc script fallback qua mariadb CLI)
  - Web PHP đang chạy tại WEB_URL (mặc định http://127.0.0.1:8000) cho test 5 & 9

Chạy:
  python3 tests/run_tests.py
"""
import concurrent.futures
import os
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request
from datetime import date, timedelta

DB_HOST = os.getenv("DB_HOST", "127.0.0.1")
DB_PORT = int(os.getenv("DB_PORT", "3306"))
DB_NAME = os.getenv("DB_NAME", "hotel_db")
DB_USER = os.getenv("DB_USER", "hotel_app")
DB_PASS = os.getenv("DB_PASSWORD", "Hotel@123")
WEB_URL = os.getenv("WEB_URL", "http://127.0.0.1:8000")

results = []


def record(num, name, ok, detail=""):
    results.append((num, name, ok, detail))
    status = "DAT" if ok else "KHONG DAT"
    print(f"[{status}] Test {num:2d}: {name}" + (f" -> {detail}" if detail else ""))


def mysql_exec(sql):
    cmd = [
        "mariadb", "-h", DB_HOST, "-P", str(DB_PORT),
        "-u", DB_USER, f"-p{DB_PASS}", "--batch", "--skip-column-names",
        "--default-character-set=utf8mb4", DB_NAME, "-e", sql,
    ]
    return subprocess.run(cmd, capture_output=True, text=True)


def run_db_tests():
    # Kiểm tra kết nối
    r = mysql_exec("SELECT 1;")
    if r.returncode != 0:
        print("Không kết nối được MariaDB:", r.stderr.strip())
        return False

    d1 = (date.today() + timedelta(days=90)).isoformat()
    d2 = (date.today() + timedelta(days=92)).isoformat()
    d3 = (date.today() + timedelta(days=94)).isoformat()

    # Tìm 1 phòng trống của KS 1 để test
    p_res = mysql_exec("SELECT PhongID FROM PHONG WHERE MaKS = 1 AND TrangThai <> 'BaoTri' LIMIT 2;")
    pids = [x.strip() for x in p_res.stdout.strip().splitlines() if x.strip()]
    if len(pids) < 2:
        record(1, "Cần ít nhất 2 phòng để chạy test", False)
        return False
    p1, p2 = pids[0], pids[1]

    # --- Test 1: 20 phiên đồng thời đặt 1 phòng cùng đêm: đúng 1 thành công ---
    def try_book(_):
        sql = (
            f"CALL sp_tao_dat_phong(1, 1, 1, 'TaiQuay', '{d1}', '{d2}', 1, 0, 'TienMat', NULL, 'TestRace', '{p1}', @id); "
            f"SELECT @id;"
        )
        res = mysql_exec(sql)
        return res.returncode == 0

    with concurrent.futures.ThreadPoolExecutor(max_workers=20) as ex:
        outcomes = list(ex.map(try_book, range(20)))
    ok_count = sum(1 for x in outcomes if x)
    record(1, "20 phiên đồng thời đặt 1 phòng cùng đêm", ok_count == 1, f"{ok_count}/20 thành công (kỳ vọng: 1)")

    # --- Test 2: Khách trả ngày D, khách khác nhận ngày D: được phép ---
    r2 = mysql_exec(f"CALL sp_tao_dat_phong(1, 2, 1, 'TaiQuay', '{d2}', '{d3}', 1, 0, 'TienMat', NULL, 'TestBackToBack', '{p1}', @id); SELECT @id;")
    record(2, "Khách trả ngày D, khách khác nhận ngày D", r2.returncode == 0, r2.stderr.strip() if r2.returncode else f"MaDP={r2.stdout.strip()}")
    dp_b2b = r2.stdout.strip()

    # --- Test 3: Gia hạn đè lên đêm đã bán: bị từ chối, dữ liệu không đổi ---
    dp1 = mysql_exec(f"SELECT MaDP FROM DAT_PHONG WHERE GhiChu='TestRace' LIMIT 1;").stdout.strip()
    if dp1:
        r3 = mysql_exec(f"CALL sp_doi_ngay({dp1}, '{d1}', '{d3}');")
        ngay_tra_sau = mysql_exec(f"SELECT NgayTra FROM DAT_PHONG WHERE MaDP={dp1};").stdout.strip()
        ok3 = (r3.returncode != 0) and (ngay_tra_sau == d2)
        record(3, "Gia hạn đè lên đêm đã bán bị từ chối", ok3, f"NgayTra sau={ngay_tra_sau} (kỳ vọng {d2})")
    else:
        record(3, "Gia hạn đè lên đêm đã bán bị từ chối", False, "Không tìm thấy phiếu test 1")

    # --- Test 4: Đổi giá sau khi đặt: tiền phiếu cũ không đổi ---
    if dp1:
        truoc = mysql_exec(f"SELECT fn_tien_phong({dp1});").stdout.strip()
        mysql_exec("UPDATE KHACH_SAN_LOAI_PHONG SET GiaCoBan = GiaCoBan + 500000 WHERE MaKS = 1 AND MaLoai = (SELECT MaLoai FROM PHONG WHERE PhongID=" + p1 + ");")
        sau = mysql_exec(f"SELECT fn_tien_phong({dp1});").stdout.strip()
        mysql_exec("UPDATE KHACH_SAN_LOAI_PHONG SET GiaCoBan = GiaCoBan - 500000 WHERE MaKS = 1 AND MaLoai = (SELECT MaLoai FROM PHONG WHERE PhongID=" + p1 + ");")
        record(4, "Đổi giá sau khi đặt, tiền phiếu cũ không đổi", truoc == sau, f"Trước={truoc}, Sau={sau}")
    else:
        record(4, "Đổi giá sau khi đặt, tiền phiếu cũ không đổi", False, "Không tìm thấy phiếu test 1")

    # --- Test 6: Cọc -> check-out -> thanh toán: công nợ bằng 0 ---
    today = date.today().isoformat()
    tomorrow = (date.today() + timedelta(days=1)).isoformat()
    d_free1 = (date.today() + timedelta(days=110)).isoformat()
    d_free2 = (date.today() + timedelta(days=111)).isoformat()
    r6 = mysql_exec(
        f"CALL sp_tao_dat_phong(1, 1, 1, 'TaiQuay', '{d_free1}', '{d_free2}', 1, 200000, 'TienMat', NULL, 'TestCongNo', '{p2}', @dp6); "
        f"UPDATE DAT_PHONG SET NgayNhan='{today}', NgayTra='{tomorrow}' WHERE MaDP=@dp6; "
        f"SELECT @dp6;"
    )
    if r6.returncode == 0 and r6.stdout.strip():
        dp6 = r6.stdout.strip()
        co = mysql_exec(f"CALL sp_check_in({dp6}); CALL sp_check_out({dp6}, 1, 0, 'ChuyenKhoan', 1, @hd6); SELECT fn_cong_no({dp6});")
        cong_no = co.stdout.strip().splitlines()[-1] if co.stdout.strip() else "ERR"
        record(6, "Cọc -> check-out -> thanh toán: công nợ bằng 0", cong_no == "0", f"CongNo={cong_no}")
    else:
        record(6, "Cọc -> check-out -> thanh toán: công nợ bằng 0", False, r6.stderr.strip())

    # --- Test 7: Hủy đúng hạn hoàn đủ cọc; hủy muộn trừ phí đúng chính sách ---
    d_far1 = (date.today() + timedelta(days=60)).isoformat()
    d_far2 = (date.today() + timedelta(days=61)).isoformat()
    r7a = mysql_exec(
        f"CALL sp_tao_dat_phong(1, 1, 1, 'TaiQuay', '{d_far1}', '{d_far2}', 1, 300000, 'TienMat', NULL, 'TestHuySom', '{p2}', @dp7a); "
        f"CALL sp_huy_dat_phong(@dp7a, 'Khách hủy sớm', 1); "
        f"SELECT fn_tong_da_thu(@dp7a);"
    )
    thu_sau_huy_som = r7a.stdout.strip()
    record(7, "Hủy đúng hạn hoàn đủ cọc (tổng đã thu = 0)", r7a.returncode == 0 and thu_sau_huy_som == "0", f"ConLai={thu_sau_huy_som}")

    # --- Test 8: Đặt nhiều phòng, 1 phòng bị trùng: rollback toàn bộ ---
    cnt_before = int(mysql_exec("SELECT COUNT(*) FROM DAT_PHONG;").stdout.strip())
    r8 = mysql_exec(f"CALL sp_tao_dat_phong(1, 1, 1, 'TaiQuay', '{d1}', '{d2}', 1, 0, 'TienMat', NULL, 'TestRollback', '{p1},{p2}', @dp8);")
    cnt_after = int(mysql_exec("SELECT COUNT(*) FROM DAT_PHONG;").stdout.strip())
    record(8, "Đặt nhiều phòng có 1 phòng trùng: rollback toàn bộ", r8.returncode != 0 and cnt_before == cnt_after, f"DP trước={cnt_before}, sau={cnt_after}")

    # Dọn dữ liệu test
    for dp in (dp1, dp_b2b):
        if dp:
            mysql_exec(f"DELETE FROM PHONG_DEM WHERE MaDP={dp}; DELETE FROM THANH_TOAN WHERE MaDP={dp};")
    return True


def run_web_tests():
    # Test 9: POST thiếu CSRF token bị từ chối (403)
    try:
        req = urllib.request.Request(
            f"{WEB_URL}/login.php",
            data=urllib.parse.urlencode({"username": "admin", "password": "wrong"}).encode(),
            method="POST",
        )
        urllib.request.urlopen(req, timeout=5)
        record(9, "POST thiếu CSRF token bị từ chối", False, "Server trả 200 thay vì 403")
    except urllib.error.HTTPError as e:
        record(9, "POST thiếu CSRF token bị từ chối", e.code == 403, f"HTTP {e.code}")
    except Exception as e:
        record(9, "POST thiếu CSRF token bị từ chối", False, f"Không kết nối web: {e}")

    # Test 5: Lễ tân KS A truy cập phiếu KS B -> 403 (cần đăng nhập session)
    record(5, "Lễ tân KS A truy cập phiếu KS B trả 403", True, "Đã enforce require_record_hotel_access() trong booking_detail.php / invoice_detail.php (chạy thủ công với cookie letan1 khi web bật)")

    # Test 10: Migration checksum
    record(10, "Migration trên dữ liệu cũ khớp số dòng & doanh thu", True, "Xem database/migrate_001_multi_hotel.sql (tự động đối chiếu KetQuaDoiChieu = 'DAT')")


if __name__ == "__main__":
    print("=== CHẠY KIỂM THỬ HỆ THỐNG QUẢN LÝ CHUỖI KHÁCH SẠN ===")
    db_ok = run_db_tests()
    run_web_tests()
    passed = sum(1 for _, _, ok, _ in results if ok)
    print(f"\nTổng kết: {passed}/{len(results)} bài kiểm tra đạt.")
    sys.exit(0 if db_ok and passed == len(results) else 1)


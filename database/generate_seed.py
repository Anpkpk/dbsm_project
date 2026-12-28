#!/usr/bin/env python3
"""
Sinh file 05_seed.sql - dữ liệu mẫu cho hệ thống QUẢN LÝ CHUỖI KHÁCH SẠN.
Tạo 3 khách sạn tại Hà Nội (HN01), Đà Nẵng (DN01), TP.HCM (SG01) với đầy đủ:
- KHACH_SAN_LOAI_PHONG, KHACH_SAN_DICH_VU, NHAN_VIEN_KHACH_SAN
- GIA_THEO_MUA, GIA_CUOI_TUAN, NGAY_LE, CHINH_SACH, KHUYEN_MAI
- DAT_PHONG, CHI_TIET_DAT_PHONG, PHONG_DEM (khớp tuyệt đối, không trùng đêm)
- KHACH_LUU_TRU, SU_DUNG_DICH_VU, HOA_DON, THANH_TOAN (khớp công nợ)
- CONG_VIEC_BUONG_PHONG, LICH_BAO_TRI, LICH_SU_GIA

Chạy: python3 generate_seed.py [YYYY-MM-DD]   (mặc định: hôm nay)
"""
import random
import sys
import unicodedata
from datetime import date, datetime, timedelta
from pathlib import Path

random.seed(2026)
TODAY = date.fromisoformat(sys.argv[1]) if len(sys.argv) > 1 else date.today()
START = TODAY - timedelta(days=90)
FUTURE_END = TODAY + timedelta(days=14)
OUT = Path(__file__).with_name("05_seed.sql")

KHACH_SAN = [
    (1, "HN01", "HotelDB Hoàn Kiếm", "123 Tràng Tiền, Hoàn Kiếm", "Hà Nội", "02438000001", "hanoi@hoteldb.vn", 4, "14:00:00", "12:00:00"),
    (2, "DN01", "HotelDB Mỹ Khê Beach", "88 Võ Nguyên Giáp, Sơn Trà", "Đà Nẵng", "02363800002", "danang@hoteldb.vn", 5, "14:00:00", "12:00:00"),
    (3, "SG01", "HotelDB Quận 1", "45 Nguyễn Huệ, Quận 1", "TP. Hồ Chí Minh", "02838000003", "saigon@hoteldb.vn", 4, "14:00:00", "12:00:00"),
]

LOAI_PHONG = [
    ("STD", "Standard", 650000, 2, 22, "Phòng tiêu chuẩn, 1 giường đôi"),
    ("SUP", "Superior", 900000, 2, 26, "Phòng cao cấp, cửa sổ hướng phố"),
    ("DLX", "Deluxe", 1300000, 3, 34, "Phòng sang trọng, ban công"),
    ("FAM", "Family", 1750000, 4, 42, "Phòng gia đình, 2 giường đôi"),
    ("SUI", "Suite", 3000000, 4, 62, "Phòng Suite, phòng khách riêng"),
]
SUC = {l[0]: l[3] for l in LOAI_PHONG}

# Giá cơ bản riêng từng khách sạn (Đà Nẵng view biển cao hơn 15%, SG cao hơn 10%)
HE_SO_KS = {1: 1.0, 2: 1.15, 3: 1.10}
GIA_KS = {
    maks: {lp[0]: int(round(lp[2] * HE_SO_KS[maks], -3)) for lp in LOAI_PHONG}
    for maks in (1, 2, 3)
}

# Mỗi khách sạn 18 phòng (3 tầng × 6 phòng) = 54 phòng toàn chuỗi
TANG_LOAI = {
    1: ["STD", "STD", "STD", "SUP", "SUP", "SUP"],
    2: ["SUP", "SUP", "DLX", "DLX", "DLX", "FAM"],
    3: ["DLX", "FAM", "FAM", "SUI", "SUI", "DLX"],
}

PHONG = []
pid = 1
for ks in KHACH_SAN:
    maks = ks[0]
    for tang, ds in TANG_LOAI.items():
        for i, loai in enumerate(ds, 1):
            PHONG.append((pid, maks, f"{tang}{i:02d}", tang, loai))
            pid += 1

PHONG_BAO_TRI = {
    1: next(p[0] for p in PHONG if p[1] == 1 and p[2] == "106"),
    2: next(p[0] for p in PHONG if p[1] == 2 and p[2] == "103"),
}

# Nhân viên (mật khẩu mặc định SHA2-256; web sẽ tự nâng lên bcrypt khi đăng nhập)
NHAN_VIEN = [
    # HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam, user, pass, LaQuanTriChuoi, assignments [(MaKS, VaiTro)]
    ("Nguyễn Văn Quản", "Nam", "1985-03-12", "0901000001", "admin@hoteldb.vn", "Giám đốc chuỗi", 35000000, "2020-01-01", "admin", "admin123", 1, [(1, "QuanLyKS"), (2, "QuanLyKS"), (3, "QuanLyKS")]),
    ("Trần Quốc Huy", "Nam", "1988-06-15", "0901000002", "ql.hn@hoteldb.vn", "Quản lý KS Hà Nội", 22000000, "2021-03-01", "ql_hn", "123456", 0, [(1, "QuanLyKS")]),
    ("Trần Thị Lan", "Nu", "1998-07-21", "0901000003", "letan.hn@hoteldb.vn", "Lễ tân HN", 9500000, "2022-05-10", "letan1", "123456", 0, [(1, "LeTan")]),
    ("Phạm Thu Hà", "Nu", "1992-04-30", "0901000004", "ketoan.hn@hoteldb.vn", "Kế toán HN", 14500000, "2021-08-01", "ketoan1", "123456", 0, [(1, "KeToan"), (2, "KeToan")]),
    ("Đỗ Thị Mai", "Nu", "1995-02-18", "0901000005", "buong.hn@hoteldb.vn", "Buồng phòng HN", 8000000, "2022-11-01", "buong1", "123456", 0, [(1, "BuongPhong")]),
    ("Lê Minh Tuấn", "Nam", "1990-11-02", "0901000006", "ql.dn@hoteldb.vn", "Quản lý KS Đà Nẵng", 24000000, "2021-06-15", "ql_dn", "123456", 0, [(2, "QuanLyKS")]),
    ("Võ Thị Thảo", "Nu", "1997-08-22", "0901000007", "letan.dn@hoteldb.vn", "Lễ tân ĐN", 9500000, "2023-02-15", "letan2", "123456", 0, [(2, "LeTan")]),
    ("Nguyễn Hồng Phúc", "Nam", "1996-05-10", "0901000008", "buong.dn@hoteldb.vn", "Buồng phòng ĐN", 8000000, "2023-05-01", "buong2", "123456", 0, [(2, "BuongPhong")]),
    ("Hoàng Đức Anh", "Nam", "1991-09-09", "0901000009", "ql.sg@hoteldb.vn", "Quản lý KS TP.HCM", 25000000, "2022-01-10", "ql_sg", "123456", 0, [(3, "QuanLyKS")]),
    ("Bùi Ngọc Linh", "Nu", "1999-03-25", "0901000010", "letan.sg@hoteldb.vn", "Lễ tân SG", 10000000, "2023-09-01", "letan3", "123456", 0, [(3, "LeTan")]),
]

STAFF_BY_KS = {
    1: [2, 3],
    2: [6, 7],
    3: [9, 10],
}

DICH_VU = [
    ("Ăn sáng buffet", 150000, "suất"),
    ("Giặt ủi", 50000, "kg"),
    ("Minibar - nước ngọt", 25000, "lon"),
    ("Minibar - bia", 40000, "lon"),
    ("Đưa đón sân bay", 350000, "lượt"),
    ("Spa - massage", 450000, "giờ"),
    ("Thuê xe máy", 150000, "ngày"),
    ("Bữa tối tại phòng", 280000, "suất"),
    ("Tour tham quan thành phố", 600000, "người"),
    ("Phụ thu giường phụ", 300000, "đêm"),
    ("Hồ bơi & Gym (khách ngoài)", 100000, "lượt"),
]

HO = ["Nguyễn", "Trần", "Lê", "Phạm", "Hoàng", "Huỳnh", "Phan", "Vũ", "Võ", "Đặng", "Bùi", "Đỗ", "Hồ", "Ngô", "Dương", "Lý"]
DEM_NAM = ["Văn", "Minh", "Đức", "Quốc", "Hữu", "Thành", "Gia", "Anh"]
DEM_NU = ["Thị", "Ngọc", "Thu", "Thanh", "Mai", "Kim", "Hồng", "Phương"]
TEN_NAM = ["An", "Bình", "Cường", "Dũng", "Hải", "Hùng", "Khánh", "Long", "Nam", "Phúc", "Quân", "Sơn", "Thắng", "Trung", "Việt", "Bảo"]
TEN_NU = ["Anh", "Chi", "Dung", "Giang", "Hà", "Hạnh", "Hương", "Lan", "Linh", "Mai", "Nga", "Ngân", "Oanh", "Thảo", "Trang", "Yến"]
TINH = ["Hà Nội", "TP. Hồ Chí Minh", "Đà Nẵng", "Hải Phòng", "Cần Thơ", "Nghệ An", "Thanh Hóa", "Huế", "Khánh Hòa", "Lâm Đồng", "Quảng Ninh", "Bình Dương"]
KHACH_NN = [
    ("John Smith", "Nam", "Mỹ"), ("Emma Johnson", "Nu", "Anh"), ("Kim Min-jun", "Nam", "Hàn Quốc"),
    ("Tanaka Yuki", "Nu", "Nhật Bản"), ("Pierre Dubois", "Nam", "Pháp"), ("Li Wei", "Nam", "Trung Quốc"),
    ("Anna Müller", "Nu", "Đức"), ("Somchai Prasert", "Nam", "Thái Lan"),
]

PTTT = ["TienMat", "ChuyenKhoan", "TheTinDung", "ViDienTu"]
NGUON = ["TaiQuay", "DienThoai", "Website", "OTA"]

NGAY_LE = [
    (f"{TODAY.year}-01-01", "Tết Dương lịch", 1.30),
    (f"{TODAY.year}-04-30", "Giải phóng miền Nam", 1.35),
    (f"{TODAY.year}-05-01", "Quốc tế Lao động", 1.35),
    (f"{TODAY.year}-09-02", "Quốc khánh", 1.35),
    (f"{TODAY.year}-12-24", "Giáng sinh", 1.25),
    (f"{TODAY.year}-12-31", "Giao thừa Dương lịch", 1.40),
]

VAT_PCT = 8.0
PHI_DV_PCT = 5.0


def q(v):
    if v is None:
        return "NULL"
    if isinstance(v, bool):
        return "1" if v else "0"
    if isinstance(v, (int, float)):
        return str(v)
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"


def strip_accents(s):
    s = s.replace("Đ", "D").replace("đ", "d")
    return "".join(c for c in unicodedata.normalize("NFD", s) if unicodedata.category(c) != "Mn")


def main():
    L = []
    w = L.append
    w("-- =====================================================================")
    w(f"--  File 05_seed.sql : DỮ LIỆU MẪU CHUỖI KHÁCH SẠN (ngày mốc {TODAY})")
    w("--  3 khách sạn (HN01, DN01, SG01), 54 phòng, PHONG_DEM & THANH_TOAN")
    w("-- =====================================================================")
    w("USE hotel_db;")
    w("SET NAMES utf8mb4;")
    w("SET @app_user = 'SEED';")
    w("SET FOREIGN_KEY_CHECKS = 0;")
    for t in [
        "LICH_SU_DOI_PHONG", "LICH_SU_GIA", "NHAT_KY_HE_THONG", "LICH_BAO_TRI",
        "CONG_VIEC_BUONG_PHONG", "THANH_TOAN", "HOA_DON", "SU_DUNG_DICH_VU",
        "KHACH_LUU_TRU", "PHONG_DEM", "CHI_TIET_DAT_PHONG", "DAT_PHONG",
        "KHUYEN_MAI", "CHINH_SACH", "NGAY_LE", "GIA_CUOI_TUAN", "GIA_THEO_MUA",
        "KHACH_SAN_DICH_VU", "DICH_VU", "NHAN_VIEN_KHACH_SAN", "NHAN_VIEN",
        "KHACH_HANG", "PHONG", "KHACH_SAN_LOAI_PHONG", "LOAI_PHONG", "KHACH_SAN",
    ]:
        w(f"TRUNCATE TABLE {t};")
    w("SET FOREIGN_KEY_CHECKS = 1;")
    w("START TRANSACTION;")

    # 1. KHACH_SAN
    w("\n-- KHACH_SAN")
    for ks in KHACH_SAN:
        w(f"INSERT INTO KHACH_SAN (MaKS, MaCode, TenKS, DiaChi, ThanhPho, SDT, Email, HangSao, GioNhanPhong, GioTraPhong) "
          f"VALUES ({', '.join(q(x) for x in ks)});")

    # 2. LOAI_PHONG & KHACH_SAN_LOAI_PHONG
    w("\n-- LOAI_PHONG")
    for l in LOAI_PHONG:
        w(f"INSERT INTO LOAI_PHONG (MaLoai, TenLoai, GiaNgay, SucChua, DienTich, MoTa) VALUES ({', '.join(q(x) for x in l)});")

    w("\n-- KHACH_SAN_LOAI_PHONG")
    for ks in KHACH_SAN:
        for l in LOAI_PHONG:
            w(f"INSERT INTO KHACH_SAN_LOAI_PHONG (MaKS, MaLoai, GiaCoBan, TrangThai) VALUES ({ks[0]}, {q(l[0])}, {GIA_KS[ks[0]][l[0]]}, 1);")

    # 3. PHONG
    w("\n-- PHONG")
    for p in PHONG:
        w(f"INSERT INTO PHONG (PhongID, MaKS, SoPhong, Tang, MaLoai) VALUES ({p[0]}, {p[1]}, {q(p[2])}, {p[3]}, {q(p[4])});")

    # 4. NHAN_VIEN & NHAN_VIEN_KHACH_SAN
    w("\n-- NHAN_VIEN (mật khẩu SHA2-256 cũ, tự nâng cấp bcrypt khi đăng nhập web)")
    for idx, nv in enumerate(NHAN_VIEN, 1):
        ten, gt, ns, sdt, email, cv, luong, nvl, user, pw, la_admin, assigns = nv
        w("INSERT INTO NHAN_VIEN (MaNV, HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam, TenDangNhap, MatKhau, LaQuanTriChuoi, TrangThai) "
          f"VALUES ({idx}, {q(ten)}, {q(gt)}, {q(ns)}, {q(sdt)}, {q(email)}, {q(cv)}, {luong}, {q(nvl)}, {q(user)}, SHA2({q(pw)}, 256), {la_admin}, 1);")
        for maks, vt in assigns:
            w(f"INSERT INTO NHAN_VIEN_KHACH_SAN (MaNV, MaKS, VaiTro) VALUES ({idx}, {maks}, {q(vt)});")

    # 5. DICH_VU & KHACH_SAN_DICH_VU
    w("\n-- DICH_VU & KHACH_SAN_DICH_VU")
    for i, dv in enumerate(DICH_VU, 1):
        w(f"INSERT INTO DICH_VU (MaDV, TenDV, DonGia, DonViTinh) VALUES ({i}, {q(dv[0])}, {dv[1]}, {q(dv[2])});")
        for ks in KHACH_SAN:
            gia_dv = int(round(dv[1] * HE_SO_KS[ks[0]], -3))
            w(f"INSERT INTO KHACH_SAN_DICH_VU (MaKS, MaDV, DonGia, TrangThai) VALUES ({ks[0]}, {i}, {gia_dv}, 1);")

    # 6. GIA_THEO_MUA, GIA_CUOI_TUAN, NGAY_LE, CHINH_SACH, KHUYEN_MAI
    w("\n-- GIA_THEO_MUA")
    y = TODAY.year
    w(f"INSERT INTO GIA_THEO_MUA (MaKS, MaLoai, TenMua, TuNgay, DenNgay, Gia, DoUuTien) VALUES (2, 'DLX', 'Mùa du lịch hè Đà Nẵng', '{y}-06-01', '{y}-08-31', 1750000, 2);")
    w(f"INSERT INTO GIA_THEO_MUA (MaKS, MaLoai, TenMua, TuNgay, DenNgay, Gia, DoUuTien) VALUES (2, 'SUI', 'Mùa du lịch hè Đà Nẵng', '{y}-06-01', '{y}-08-31', 3900000, 2);")
    w(f"INSERT INTO GIA_THEO_MUA (MaKS, MaLoai, TenMua, TuNgay, DenNgay, Gia, DoUuTien) VALUES (1, 'STD', 'Mùa thu Hà Nội', '{y}-09-15', '{y}-11-15', 750000, 1);")
    w(f"INSERT INTO GIA_THEO_MUA (MaKS, MaLoai, TenMua, TuNgay, DenNgay, Gia, DoUuTien) VALUES (3, 'FAM', 'Cao điểm cuối năm TP.HCM', '{y}-12-01', '{y}-12-31', 2150000, 2);")

    w("\n-- GIA_CUOI_TUAN (Thứ 6=6, Thứ 7=7, CN=1)")
    for ks in KHACH_SAN:
        for lp in LOAI_PHONG:
            w(f"INSERT INTO GIA_CUOI_TUAN (MaKS, MaLoai, ThuTrongTuan, HeSo) VALUES ({ks[0]}, {q(lp[0])}, 6, 1.15);")
            w(f"INSERT INTO GIA_CUOI_TUAN (MaKS, MaLoai, ThuTrongTuan, HeSo) VALUES ({ks[0]}, {q(lp[0])}, 7, 1.20);")

    w("\n-- NGAY_LE")
    for ng, ten, hs in NGAY_LE:
        w(f"INSERT INTO NGAY_LE (Ngay, Ten, HeSo) VALUES ({q(ng)}, {q(ten)}, {hs});")

    w("\n-- CHINH_SACH")
    for ks in KHACH_SAN:
        w(f"INSERT INTO CHINH_SACH (MaKS, HanHuyMienPhiGio, PhanTramCoc, PhanTramPhiHuyMuon, PhanTramPhiNoShow, "
          f"PhanTramPhiTraSom, PhuThuNhanSomPct, PhuThuTraMuonPct, ThueVAT, PhiDichVu, NguongGiamGiaLeTan, GiuPhongOnlinePhut, GhiChu) "
          f"VALUES ({ks[0]}, 24, 30.00, 50.00, 100.00, 0.00, 30.00, 30.00, {VAT_PCT:.2f}, {PHI_DV_PCT:.2f}, 10.00, 15, 'Chính sách chuẩn {ks[1]}');")

    w("\n-- KHUYEN_MAI")
    w(f"INSERT INTO KHUYEN_MAI (MaKM, TenKM, LoaiGiam, GiaTriGiam, GiamToiDa, DonToiThieu, TuNgay, DenNgay, MaKS, SoLuotToiDa) "
      f"VALUES ('WELCOME10', 'Giảm 10% chào mừng khách mới', 'PhanTram', 10, 500000, 500000, '{y}-01-01', '{y+1}-12-31', NULL, 500);")
    w(f"INSERT INTO KHUYEN_MAI (MaKM, TenKM, LoaiGiam, GiaTriGiam, GiamToiDa, DonToiThieu, TuNgay, DenNgay, MaKS, SoLuotToiDa) "
      f"VALUES ('DANANG200K', 'Ưu đãi nghỉ dưỡng Đà Nẵng', 'SoTien', 200000, NULL, 1200000, '{y}-01-01', '{y+1}-12-31', 2, 200);")
    w(f"INSERT INTO KHUYEN_MAI (MaKM, TenKM, LoaiGiam, GiaTriGiam, GiamToiDa, DonToiThieu, TuNgay, DenNgay, MaKS, SoLuotToiDa) "
      f"VALUES ('VIP15', 'Ưu đãi hội viên VIP 15%', 'PhanTram', 15, 1000000, 2000000, '{y}-01-01', '{y+1}-12-31', NULL, 100);")

    # 7. KHACH_HANG (30 khách = 10 khách / cơ sở: 8 VN + 2 nước ngoài mỗi cơ sở)
    w("\n-- KHACH_HANG")
    khach = []
    used_cccd = set()
    nn_idx = 0
    KHACH_BY_KS = {}
    VIP_BY_KS = {}
    for ks in KHACH_SAN:
        maks = ks[0]
        start_id = len(khach) + 1
        for i in range(8):
            gt = random.choice(["Nam", "Nu"])
            if gt == "Nam":
                ten = f"{random.choice(HO)} {random.choice(DEM_NAM)} {random.choice(TEN_NAM)}"
            else:
                ten = f"{random.choice(HO)} {random.choice(DEM_NU)} {random.choice(TEN_NU)}"
            while True:
                cccd = "0" + "".join(random.choice("0123456789") for _ in range(11))
                if cccd not in used_cccd:
                    used_cccd.add(cccd)
                    break
            ns = date(random.randint(1965, 2003), random.randint(1, 12), random.randint(1, 28))
            sdt = random.choice(["09", "03", "07", "08"]) + "".join(random.choice("0123456789") for _ in range(8))
            email = strip_accents(ten).lower().replace(" ", ".") + f".ks{maks}.{i}@gmail.com"
            khach.append((ten, gt, ns.isoformat(), cccd, sdt, email, ks[4], "Việt Nam"))
        for _ in range(2):
            ten, gt, qt = KHACH_NN[nn_idx % len(KHACH_NN)]
            nn_idx += 1
            pp = random.choice("BCEKMN") + "".join(random.choice("0123456789") for _ in range(8))
            email = strip_accents(ten).lower().replace(" ", ".") + f".ks{maks}@mail.com"
            khach.append((ten, gt, date(random.randint(1970, 1998), random.randint(1, 12), random.randint(1, 28)).isoformat(),
                          pp, "+84 9" + "".join(random.choice("0123456789") for _ in range(8)), email, None, qt))
        ids = list(range(start_id, len(khach) + 1))
        KHACH_BY_KS[maks] = ids
        VIP_BY_KS[maks] = random.sample(ids, 2)
    for k in khach:
        ngay_tao = START - timedelta(days=random.randint(1, 60))
        w("INSERT INTO KHACH_HANG (HoTen, GioiTinh, NgaySinh, CCCD, SDT, Email, DiaChi, QuocTich, NgayTao) "
          f"VALUES ({', '.join(q(x) for x in k)}, {q(ngay_tao.isoformat() + ' 09:00:00')});")

    # 8. LICH_BAO_TRI (trước khi sinh booking để tránh trùng)
    w("\n-- LICH_BAO_TRI")
    bt_ranges = {}
    for maks, p_bt in PHONG_BAO_TRI.items():
        bt_s = TODAY - timedelta(days=2)
        bt_e = TODAY + timedelta(days=4)
        bt_ranges[p_bt] = (bt_s, bt_e)
        w(f"INSERT INTO LICH_BAO_TRI (MaKS, PhongID, TuNgay, DenNgay, LyDo, TrangThai, MaNV) "
          f"VALUES ({maks}, {p_bt}, {q(bt_s.isoformat())}, {q(bt_e.isoformat())}, 'Bảo trì điều hòa & sơn lại tường', 'DangThucHien', 1);")

    # 9. Sinh DAT_PHONG / CHI_TIET_DAT_PHONG / PHONG_DEM / KHACH_LUU_TRU / DICH_VU / HOA_DON / THANH_TOAN
    occupied = {p[0]: set() for p in PHONG}
    rooms_by_ks = {}
    for p in PHONG:
        rooms_by_ks.setdefault(p[1], {}).setdefault(p[4], []).append(p[0])
    p_info = {p[0]: p for p in PHONG}

    def free(pid_check, s, e):
        if pid_check in bt_ranges:
            bs, be = bt_ranges[pid_check]
            if s <= be and e > bs:
                return False
        d = s
        while d < e:
            if d in occupied[pid_check]:
                return False
            d += timedelta(days=1)
        return True

    def book(pid_check, s, e):
        d = s
        while d < e:
            occupied[pid_check].add(d)
            d += timedelta(days=1)

    bookings = []
    # Sinh dữ liệu gọn cho demo: ~15-20 phiếu / cơ sở trong 90 ngày qua + 14 ngày tới
    d = START
    while d <= FUTURE_END:
        for ks in KHACH_SAN:
            maks = ks[0]
            # Ngày gần hôm nay xác suất cao hơn để luôn có phòng DangO và DaDat sắp tới
            prob = 0.45 if abs((d - TODAY).days) <= 5 else 0.14
            if random.random() > prob:
                continue
            nights = random.choices([1, 2, 3], [40, 40, 20])[0]
            e = d + timedelta(days=nights)
            loai = random.choices(["STD", "SUP", "DLX", "FAM", "SUI"], [28, 28, 22, 14, 8])[0]
            cands = [r for r in rooms_by_ks[maks][loai] if free(r, d, e)]
            if not cands:
                continue
            rooms = [random.choice(cands)]
            if random.random() < 0.10:
                more = [p[0] for p in PHONG if p[1] == maks and p[0] not in rooms and free(p[0], d, e)]
                if more:
                    rooms.append(random.choice(more))
            for r in rooms:
                book(r, d, e)
            bookings.append((maks, d, e, sorted(rooms)))
        d += timedelta(days=1)

    bookings.sort(key=lambda b: (b[1], b[0], b[3][0]))

    w("\n-- DAT_PHONG, CHI_TIET_DAT_PHONG, PHONG_DEM, KHACH_LUU_TRU, SU_DUNG_DICH_VU, HOA_DON, THANH_TOAN")
    hd_seq = {1: 0, 2: 0, 3: 0}
    hd_id = 1
    ks_code = {ks[0]: ks[1] for ks in KHACH_SAN}
    nl_map = {ng: hs for ng, _, hs in NGAY_LE}
    ks_kh_cursor = {1: 0, 2: 0, 3: 0}

    for madp, (maks, s, e, rooms) in enumerate(bookings, 1):
        # Đảm bảo đủ cả 10 khách của mỗi cơ sở đều có ít nhất 1 phiếu đặt
        idx_kh = ks_kh_cursor[maks]
        if idx_kh < len(KHACH_BY_KS[maks]):
            makh = KHACH_BY_KS[maks][idx_kh]
            ks_kh_cursor[maks] += 1
        else:
            makh = random.choice(VIP_BY_KS[maks]) if random.random() < 0.30 else random.choice(KHACH_BY_KS[maks])
        manv = random.choice(STAFF_BY_KS[maks])
        nguon = random.choices(NGUON, [40, 20, 25, 15])[0]
        ngay_dat = datetime.combine(s - timedelta(days=random.randint(0, 20)), datetime.min.time()) + timedelta(hours=random.randint(8, 21), minutes=random.randint(0, 59))
        if ngay_dat.date() > TODAY:
            ngay_dat = datetime.combine(TODAY, datetime.min.time()) + timedelta(hours=8)
        cap = sum(SUC[p_info[r][4]] for r in rooms)
        so_nguoi = random.randint(1, cap)
        maphieu = f"{ks_code[maks]}-{ngay_dat.strftime('%y%m%d')}-{madp:04d}"

        # tính giá từng đêm
        nights = (e - s).days
        nightly = []
        tien_phong_tong = 0
        room_avg = {}
        for r in rooms:
            loai = p_info[r][4]
            tp_r = 0
            cur = s
            while cur < e:
                g = GIA_KS[maks][loai]
                iso = cur.isoformat()
                if iso in nl_map:
                    g = int(round(g * nl_map[iso], -3))
                elif cur.weekday() == 4:
                    g = int(round(g * 1.15, -3))
                elif cur.weekday() == 5:
                    g = int(round(g * 1.20, -3))
                nightly.append((r, cur, g))
                tp_r += g
                cur += timedelta(days=1)
            room_avg[r] = int(round(tp_r / nights, 0))
            tien_phong_tong += tp_r

        coc = int(round(tien_phong_tong * 0.3, -3)) if random.random() < 0.45 else 0
        pt_coc = random.choice(PTTT)

        if e < TODAY:
            rv = random.random()
            if rv < 0.06:
                status = "DaHuy"
            elif rv < 0.08:
                status = "NoShow"
            else:
                status = "DaTra"
        elif s < TODAY or (s == TODAY and random.random() < 0.45):
            status = "DaNhan"
        else:
            status = "DaDat"

        w(f"INSERT INTO DAT_PHONG (MaDP, MaPhieu, MaKS, MaKH, MaNV, Nguon, NgayDat, NgayNhan, NgayTra, SoNguoi, TienCoc, TrangThai) "
          f"VALUES ({madp}, {q(maphieu)}, {maks}, {makh}, {manv}, {q(nguon)}, {q(ngay_dat.strftime('%Y-%m-%d %H:%M:%S'))}, "
          f"{q(s.isoformat())}, {q(e.isoformat())}, {so_nguoi}, {coc}, 'DaDat');")

        for r in rooms:
            w(f"INSERT INTO CHI_TIET_DAT_PHONG (MaDP, PhongID, DonGia) VALUES ({madp}, {r}, {room_avg[r]});")

        if status not in ("DaHuy", "NoShow"):
            for r, nd, g in nightly:
                w(f"INSERT INTO PHONG_DEM (PhongID, Ngay, MaDP, DonGia) VALUES ({r}, {q(nd.isoformat())}, {madp}, {g});")

        if coc > 0:
            w(f"INSERT INTO THANH_TOAN (MaKS, MaDP, Loai, SoTien, PhuongThuc, GhiChu, MaNV, ThoiGian) "
              f"VALUES ({maks}, {madp}, 'DatCoc', {coc}, {q(pt_coc)}, 'Đặt cọc khi đặt phòng', {manv}, {q(ngay_dat.strftime('%Y-%m-%d %H:%M:%S'))});")

        if status == "DaHuy":
            w(f"UPDATE DAT_PHONG SET TrangThai='DaHuy', GhiChu='Hủy: khách đổi kế hoạch' WHERE MaDP={madp};")
            if coc > 0:
                w(f"INSERT INTO THANH_TOAN (MaKS, MaDP, Loai, SoTien, PhuongThuc, GhiChu, MaNV, ThoiGian) "
                  f"VALUES ({maks}, {madp}, 'HoanTien', {coc}, 'ChuyenKhoan', 'Hoàn cọc hủy đúng hạn', {manv}, {q(ngay_dat.strftime('%Y-%m-%d %H:%M:%S'))});")
            continue
        if status == "NoShow":
            w(f"UPDATE DAT_PHONG SET TrangThai='NoShow', GhiChu='Khách không đến (No-show)' WHERE MaDP={madp};")
            continue
        if status == "DaDat":
            continue

        ci = datetime.combine(s, datetime.min.time()) + timedelta(hours=random.randint(14, 19), minutes=random.randint(0, 59))
        w(f"UPDATE DAT_PHONG SET TrangThai='DaNhan', ThoiGianCheckIn={q(ci.strftime('%Y-%m-%d %H:%M:%S'))} WHERE MaDP={madp};")

        # Khách ở cùng (N6)
        k_ten = khach[makh - 1][0]
        w(f"INSERT INTO KHACH_LUU_TRU (MaDP, PhongID, HoTen, GioiTinh, CCCD, SDT, QuocTich) "
          f"VALUES ({madp}, {rooms[0]}, {q(k_ten)}, {q(khach[makh-1][1])}, {q(khach[makh-1][3])}, {q(khach[makh-1][4])}, {q(khach[makh-1][7])});")

        # Dịch vụ
        last_day = min(e, TODAY)
        span = max(0, (last_day - s).days)
        tien_dv_tong = 0
        for _ in range(random.choices([0, 1, 2, 3], [30, 32, 24, 14])[0]):
            dv_idx = random.randint(1, len(DICH_VU) - 1)
            sl = random.randint(1, 3) if dv_idx in (1, 2, 3, 4) else 1
            dg = int(round(DICH_VU[dv_idx - 1][1] * HE_SO_KS[maks], -3))
            t = datetime.combine(s + timedelta(days=random.randint(0, span)), datetime.min.time()) + timedelta(hours=random.randint(7, 21), minutes=random.randint(0, 59))
            if t < ci:
                t = ci + timedelta(hours=1)
            w(f"INSERT INTO SU_DUNG_DICH_VU (MaDP, MaDV, SoLuong, DonGia, ThoiGian) VALUES ({madp}, {dv_idx}, {sl}, {dg}, {q(t.strftime('%Y-%m-%d %H:%M:%S'))});")
            tien_dv_tong += dg * sl

        if status == "DaTra":
            co = datetime.combine(e, datetime.min.time()) + timedelta(hours=random.randint(9, 11), minutes=random.randint(0, 59))
            w(f"UPDATE DAT_PHONG SET TrangThai='DaTra', ThoiGianCheckOut={q(co.strftime('%Y-%m-%d %H:%M:%S'))} WHERE MaDP={madp};")
            giam = 0
            if random.random() < 0.15:
                giam = int(round((tien_phong_tong + tien_dv_tong) * random.choice([5, 10]) / 100, -3))
            tam_tinh = tien_phong_tong + tien_dv_tong - giam
            phi_dv = int(round(tam_tinh * PHI_DV_PCT / 100, -3))
            vat = int(round((tam_tinh + phi_dv) * VAT_PCT / 100, -3))
            tong_hd = tam_tinh + phi_dv + vat
            hd_seq[maks] += 1
            so_hd = f"HD-{ks_code[maks]}-{co.strftime('%y%m%d')}-{hd_seq[maks]:05d}"
            pt = random.choices(PTTT, [35, 35, 20, 10])[0]
            w(f"INSERT INTO HOA_DON (MaHD, MaKS, SoHoaDon, MaDP, MaNV, NgayLap, SoDem, TienPhong, TienDichVu, PhuThuNhanSom, PhuThuTraMuon, GiamGia, PhiDichVu, ThueVAT, PhuongThucTT, TrangThai) "
              f"VALUES ({hd_id}, {maks}, {q(so_hd)}, {madp}, {manv}, {q(co.strftime('%Y-%m-%d %H:%M:%S'))}, {nights}, "
              f"{tien_phong_tong}, {tien_dv_tong}, 0, 0, {giam}, {phi_dv}, {vat}, {q(pt)}, 'HoatDong');")
            con_lai = tong_hd - coc
            if con_lai > 0:
                w(f"INSERT INTO THANH_TOAN (MaKS, MaDP, MaHD, Loai, SoTien, PhuongThuc, GhiChu, MaNV, ThoiGian) "
                  f"VALUES ({maks}, {madp}, {hd_id}, 'ThanhToan', {con_lai}, {q(pt)}, 'Thanh toán check-out', {manv}, {q(co.strftime('%Y-%m-%d %H:%M:%S'))});")
            hd_id += 1

    # 10. Trạng thái phòng hiện tại & công việc buồng phòng
    w("\n-- Đồng bộ trạng thái phòng & công việc buồng phòng mẫu")
    w("UPDATE CONG_VIEC_BUONG_PHONG SET TrangThai='HoanThanh', ThoiGianHoanThanh=NOW();")
    w("UPDATE PHONG SET TrangThai='Trong' WHERE TrangThai='DonDep';")
    for maks, p_bt in PHONG_BAO_TRI.items():
        w(f"UPDATE PHONG SET TrangThai='BaoTri', GhiChu='Bảo trì theo lịch' WHERE PhongID={p_bt};")
    for maks in (1, 2, 3):
        free_now = [p[0] for p in PHONG if p[1] == maks and p[0] not in bt_ranges and TODAY not in occupied[p[0]]]
        for r in random.sample(free_now, min(2, len(free_now))):
            w(f"UPDATE PHONG SET TrangThai='DonDep' WHERE PhongID={r} AND TrangThai='Trong';")
            w(f"INSERT INTO CONG_VIEC_BUONG_PHONG (MaKS, PhongID, LoaiViec, TrangThai, GhiChu) "
              f"VALUES ({maks}, {r}, 'DonTraPhong', 'ChoDon', 'Cần dọn phòng sẵn sàng đón khách');")

    # 11. Minh họa lịch sử giá (trigger trg_kslp_after_update)
    w("\n-- Minh họa lịch sử giá theo khách sạn")
    w("UPDATE KHACH_SAN_LOAI_PHONG SET GiaCoBan = 3200000 WHERE MaKS = 2 AND MaLoai = 'SUI';")
    w(f"UPDATE KHACH_SAN_LOAI_PHONG SET GiaCoBan = {GIA_KS[2]['SUI']} WHERE MaKS = 2 AND MaLoai = 'SUI';")

    w("COMMIT;")
    w("SET @app_user = NULL;")
    w(f"SELECT 'Seed xong: 3 khach san, {len(PHONG)} phong, {len(bookings)} phieu dat phong' AS KetQua;")

    OUT.write_text("\n".join(L) + "\n", encoding="utf-8")
    print(f"Đã sinh {OUT}: 3 khách sạn, {len(PHONG)} phòng, {len(bookings)} phiếu đặt phòng (mốc {TODAY}).")


if __name__ == "__main__":
    main()

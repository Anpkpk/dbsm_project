#!/usr/bin/env python3
"""
Sinh file 05_seed.sql - dữ liệu mẫu cho hệ thống quản lý khách sạn.
Dữ liệu được sinh "đi qua" các trigger (DaDat -> DaNhan -> DaTra) giống
nghiệp vụ thật, đảm bảo không có 2 phiếu trùng phòng trùng ngày.

Chạy:  python3 generate_seed.py [YYYY-MM-DD]   (mặc định: hôm nay)
"""
import random
import sys
from datetime import date, datetime, timedelta
from pathlib import Path

random.seed(2026)
TODAY = date.fromisoformat(sys.argv[1]) if len(sys.argv) > 1 else date.today()
START = date(TODAY.year, 1, 1) if TODAY.month > 3 else date(TODAY.year - 1, 1, 1)
FUTURE_END = TODAY + timedelta(days=30)
OUT = Path(__file__).with_name("05_seed.sql")

LOAI_PHONG = [
    ("STD", "Standard", 600000, 2, 20, "Phòng tiêu chuẩn, 1 giường đôi"),
    ("SUP", "Superior", 850000, 2, 26, "Phòng cao cấp, cửa sổ hướng phố"),
    ("DLX", "Deluxe", 1200000, 3, 32, "Phòng sang trọng, ban công"),
    ("FAM", "Family", 1600000, 4, 40, "Phòng gia đình, 2 giường đôi"),
    ("SUI", "Suite", 2800000, 4, 60, "Phòng Suite, phòng khách riêng, view biển"),
]
GIA = {l[0]: l[2] for l in LOAI_PHONG}
SUC = {l[0]: l[3] for l in LOAI_PHONG}

TANG_LOAI = {
    1: ["STD"] * 6,
    2: ["STD", "STD", "SUP", "SUP", "SUP", "SUP"],
    3: ["SUP", "SUP", "DLX", "DLX", "DLX", "DLX"],
    4: ["DLX", "DLX", "FAM", "FAM", "FAM", "FAM"],
    5: ["FAM", "FAM", "SUI", "SUI", "DLX", "DLX"],
}
PHONG = []
for tang, ds in TANG_LOAI.items():
    for i, loai in enumerate(ds, 1):
        PHONG.append((f"{tang}{i:02d}", tang, loai))
PHONG_BAO_TRI = "106"

NHAN_VIEN = [  # HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam, user, pass, VaiTro
    ("Nguyễn Văn Quản", "Nam", "1985-03-12", "0901000001", "admin@hotel.vn", "Quản lý khách sạn", 25000000, "2020-01-01", "admin", "admin123", "QuanLy"),
    ("Trần Thị Lan", "Nu", "1998-07-21", "0901000002", "lan.tt@hotel.vn", "Lễ tân", 9000000, "2022-05-10", "letan1", "123456", "LeTan"),
    ("Lê Minh Tuấn", "Nam", "1999-11-02", "0901000003", "tuan.lm@hotel.vn", "Lễ tân", 9000000, "2023-02-15", "letan2", "123456", "LeTan"),
    ("Phạm Thu Hà", "Nu", "1992-04-30", "0901000004", "ha.pt@hotel.vn", "Kế toán", 14000000, "2021-08-01", "ketoan1", "123456", "KeToan"),
    ("Hoàng Đức Anh", "Nam", "1996-09-09", "0901000005", "anh.hd@hotel.vn", "Lễ tân ca đêm", 9500000, "2023-09-01", "letan3", "123456", "LeTan"),
]
LE_TAN_IDS = [1, 2, 3, 5]

DICH_VU = [
    ("Ăn sáng buffet", 150000, "suất"), ("Giặt ủi", 50000, "kg"),
    ("Minibar - nước ngọt", 25000, "lon"), ("Minibar - bia", 40000, "lon"),
    ("Đưa đón sân bay", 350000, "lượt"), ("Spa - massage", 450000, "giờ"),
    ("Thuê xe máy", 150000, "ngày"), ("Bữa tối tại phòng", 280000, "suất"),
    ("Tour tham quan thành phố", 600000, "người"), ("Phụ thu giường phụ", 300000, "đêm"),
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

PTTT = ["TienMat", "ChuyenKhoan", "TheTinDung"]


def q(v):
    if v is None:
        return "NULL"
    if isinstance(v, (int, float)):
        return str(v)
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"


def strip_accents(s):
    import unicodedata
    s = s.replace("Đ", "D").replace("đ", "d")
    return "".join(c for c in unicodedata.normalize("NFD", s) if unicodedata.category(c) != "Mn")


def main():
    L = []
    w = L.append
    w("-- =====================================================================")
    w(f"--  File 05_seed.sql : DỮ LIỆU MẪU (sinh tự động bởi generate_seed.py, ngày mốc {TODAY})")
    w("-- =====================================================================")
    w("USE hotel_db;")
    w("SET NAMES utf8mb4;")
    w("SET @app_user = 'SEED';")
    w("SET FOREIGN_KEY_CHECKS = 0;")
    for t in ["LICH_SU_GIA", "NHAT_KY_HE_THONG", "HOA_DON", "SU_DUNG_DICH_VU", "CHI_TIET_DAT_PHONG",
              "DAT_PHONG", "DICH_VU", "NHAN_VIEN", "KHACH_HANG", "PHONG", "LOAI_PHONG"]:
        w(f"TRUNCATE TABLE {t};")
    w("SET FOREIGN_KEY_CHECKS = 1;")
    w("START TRANSACTION;")

    w("\n-- LOAI_PHONG")
    for l in LOAI_PHONG:
        w(f"INSERT INTO LOAI_PHONG (MaLoai, TenLoai, GiaNgay, SucChua, DienTich, MoTa) VALUES ({', '.join(q(x) for x in l)});")

    w("\n-- PHONG")
    for p in PHONG:
        w(f"INSERT INTO PHONG (MaPhong, Tang, MaLoai) VALUES ({q(p[0])}, {p[1]}, {q(p[2])});")

    w("\n-- NHAN_VIEN (mật khẩu lưu SHA2-256)")
    for nv in NHAN_VIEN:
        vals = list(nv)
        pw = vals.pop(9)
        w("INSERT INTO NHAN_VIEN (HoTen, GioiTinh, NgaySinh, SDT, Email, ChucVu, Luong, NgayVaoLam, TenDangNhap, VaiTro, MatKhau) "
          f"VALUES ({', '.join(q(x) for x in vals)}, SHA2({q(pw)}, 256));")

    w("\n-- DICH_VU")
    for dv in DICH_VU:
        w(f"INSERT INTO DICH_VU (TenDV, DonGia, DonViTinh) VALUES ({q(dv[0])}, {dv[1]}, {q(dv[2])});")

    w("\n-- KHACH_HANG")
    khach = []
    used_cccd = set()
    for i in range(60):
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
        email = strip_accents(ten).lower().replace(" ", ".") + f"{i}@gmail.com"
        khach.append((ten, gt, ns.isoformat(), cccd, sdt, email, random.choice(TINH), "Việt Nam"))
    for j, (ten, gt, qt) in enumerate(KHACH_NN):
        pp = random.choice("BCEKMN") + "".join(random.choice("0123456789") for _ in range(8))
        email = strip_accents(ten).lower().replace(" ", ".") + "@mail.com"
        khach.append((ten, gt, date(random.randint(1970, 1998), random.randint(1, 12), random.randint(1, 28)).isoformat(),
                      pp, "+84 9" + "".join(random.choice("0123456789") for _ in range(8)), email, None, qt))
    for k in khach:
        ngay_tao = START - timedelta(days=random.randint(1, 60))
        w("INSERT INTO KHACH_HANG (HoTen, GioiTinh, NgaySinh, CCCD, SDT, Email, DiaChi, QuocTich, NgayTao) "
          f"VALUES ({', '.join(q(x) for x in k)}, {q(ngay_tao.isoformat() + ' 09:00:00')});")
    n_khach = len(khach)
    vip = random.sample(range(1, n_khach + 1), 8)   # khách quen hay quay lại

    # ---------------- Sinh phiếu đặt ----------------
    occupied = {p[0]: set() for p in PHONG}
    rooms_by_type = {}
    for p in PHONG:
        rooms_by_type.setdefault(p[2], []).append(p[0])

    def free(room, s, e):
        if room == PHONG_BAO_TRI and e > TODAY - timedelta(days=3):
            return False
        d = s
        while d < e:
            if d in occupied[room]:
                return False
            d += timedelta(days=1)
        return True

    def book(room, s, e):
        d = s
        while d < e:
            occupied[room].add(d)
            d += timedelta(days=1)

    bookings = []
    d = START
    while d <= FUTURE_END:
        month = d.month
        base = 7 if month in (6, 7, 8, 12, 1) else 5   # mùa cao điểm
        if d > TODAY:
            base = max(1, int(base * (1 - (d - TODAY).days / 35)))
        for _ in range(random.randint(base - 2, base + 2)):
            nights = random.choices([1, 2, 3, 4, 5, 7], [25, 30, 20, 12, 8, 5])[0]
            e = d + timedelta(days=nights)
            loai = random.choices(["STD", "SUP", "DLX", "FAM", "SUI"], [30, 28, 22, 14, 6])[0]
            cands = [r for r in rooms_by_type[loai] if free(r, d, e)]
            if not cands:
                continue
            rooms = [random.choice(cands)]
            if random.random() < 0.12:     # đoàn / gia đình đặt 2 phòng
                more = [r for p in PHONG for r in [p[0]] if r not in rooms and free(r, d, e)]
                if more:
                    rooms.append(random.choice(more))
            for r in rooms:
                book(r, d, e)
            bookings.append((d, e, rooms))
        d += timedelta(days=1)

    bookings.sort(key=lambda b: (b[0], b[2][0]))

    w("\n-- DAT_PHONG / CHI_TIET / DICH VU / HOA_DON (đi qua trigger như nghiệp vụ thật)")
    for madp, (s, e, rooms) in enumerate(bookings, 1):
        makh = random.choice(vip) if random.random() < 0.3 else random.randint(1, n_khach)
        manv = random.choice(LE_TAN_IDS)
        ngay_dat = datetime.combine(s - timedelta(days=random.randint(0, 25)), datetime.min.time()) + timedelta(hours=random.randint(8, 21), minutes=random.randint(0, 59))
        if ngay_dat.date() > TODAY:
            ngay_dat = datetime.combine(TODAY, datetime.min.time()) + timedelta(hours=8)
        cap = sum(SUC[next(p[2] for p in PHONG if p[0] == r)] for r in rooms)
        so_nguoi = random.randint(1, cap)
        tong_du_kien = sum(GIA[next(p[2] for p in PHONG if p[0] == r)] for r in rooms) * (e - s).days
        coc = int(round(tong_du_kien * 0.3, -3)) if random.random() < 0.4 else 0

        if e < TODAY:
            status = "DaHuy" if random.random() < 0.06 else "DaTra"
        elif s < TODAY or (s == TODAY and random.random() < 0.4):
            status = "DaNhan"
        else:
            status = "DaDat"

        w(f"INSERT INTO DAT_PHONG (MaDP, MaKH, MaNV, NgayDat, NgayNhan, NgayTra, SoNguoi, TienCoc) VALUES "
          f"({madp}, {makh}, {manv}, {q(ngay_dat.strftime('%Y-%m-%d %H:%M:%S'))}, {q(s.isoformat())}, {q(e.isoformat())}, {so_nguoi}, {coc});")
        for r in rooms:
            loai = next(p[2] for p in PHONG if p[0] == r)
            w(f"INSERT INTO CHI_TIET_DAT_PHONG (MaDP, MaPhong, DonGia) VALUES ({madp}, {q(r)}, {GIA[loai]});")

        if status == "DaHuy":
            w(f"UPDATE DAT_PHONG SET TrangThai='DaHuy', GhiChu='Hủy: khách đổi kế hoạch' WHERE MaDP={madp};")
            continue
        if status == "DaDat":
            continue

        ci = datetime.combine(s, datetime.min.time()) + timedelta(hours=random.randint(13, 20), minutes=random.randint(0, 59))
        w(f"UPDATE DAT_PHONG SET TrangThai='DaNhan', ThoiGianCheckIn={q(ci.strftime('%Y-%m-%d %H:%M:%S'))} WHERE MaDP={madp};")

        # dịch vụ trong thời gian lưu trú (đến hôm nay nếu đang ở)
        last_day = min(e, TODAY)
        span = max(0, (last_day - s).days)
        for _ in range(random.choices([0, 1, 2, 3, 4], [25, 30, 25, 12, 8])[0]):
            dv = random.randint(1, len(DICH_VU) - 1)
            sl = random.randint(1, 4) if dv in (1, 2, 3, 4) else 1
            t = datetime.combine(s + timedelta(days=random.randint(0, span)), datetime.min.time()) + timedelta(hours=random.randint(7, 22), minutes=random.randint(0, 59))
            if t < ci:
                t = ci + timedelta(hours=1)
            w(f"INSERT INTO SU_DUNG_DICH_VU (MaDP, MaDV, SoLuong, DonGia, ThoiGian) VALUES ({madp}, {dv}, {sl}, {DICH_VU[dv-1][1]}, {q(t.strftime('%Y-%m-%d %H:%M:%S'))});")

        if status == "DaTra":
            co = datetime.combine(e, datetime.min.time()) + timedelta(hours=random.randint(9, 11), minutes=random.randint(0, 59))
            w(f"UPDATE DAT_PHONG SET TrangThai='DaTra', ThoiGianCheckOut={q(co.strftime('%Y-%m-%d %H:%M:%S'))} WHERE MaDP={madp};")
            giam = "0"
            if random.random() < 0.15:
                giam = f"ROUND((fn_tien_phong({madp}) + fn_tien_dich_vu({madp})) * {random.choice([5, 10])} / 100, -3)"
            w("INSERT INTO HOA_DON (MaDP, MaNV, NgayLap, SoDem, TienPhong, TienDichVu, GiamGia, PhuongThucTT) VALUES "
              f"({madp}, {manv}, {q(co.strftime('%Y-%m-%d %H:%M:%S'))}, fn_so_dem({madp}), fn_tien_phong({madp}), "
              f"fn_tien_dich_vu({madp}), {giam}, {q(random.choices(PTTT, [45, 40, 15])[0])});")

    w("\n-- Trạng thái phòng hiện tại")
    w("UPDATE PHONG SET TrangThai = 'Trong' WHERE TrangThai = 'DonDep';")
    w(f"UPDATE PHONG SET TrangThai = 'BaoTri', GhiChu = 'Sửa điều hòa' WHERE MaPhong = {q(PHONG_BAO_TRI)};")
    # 2 phòng vừa trả cần dọn
    free_now = [p[0] for p in PHONG if p[0] != PHONG_BAO_TRI and TODAY not in occupied[p[0]]]
    for r in random.sample(free_now, min(2, len(free_now))):
        w(f"UPDATE PHONG SET TrangThai = 'DonDep' WHERE MaPhong = {q(r)} AND TrangThai = 'Trong';")

    w("\n-- Minh họa lịch sử giá (trigger trg_lp_after_update)")
    w("UPDATE LOAI_PHONG SET GiaNgay = 2500000 WHERE MaLoai = 'SUI';")
    w("UPDATE LOAI_PHONG SET GiaNgay = 2800000 WHERE MaLoai = 'SUI';")

    w("COMMIT;")
    w("SET @app_user = NULL;")
    w(f"SELECT 'Seed xong: {len(bookings)} phieu dat phong' AS KetQua;")

    OUT.write_text("\n".join(L) + "\n", encoding="utf-8")
    print(f"Đã sinh {OUT} với {len(bookings)} phiếu đặt phòng (mốc {TODAY}).")


if __name__ == "__main__":
    main()

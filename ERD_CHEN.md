# Sơ đồ Thực thể – Liên kết (E-R) theo ký pháp Chen

Tài liệu này mô tả mô hình **E-R theo chuẩn Peter Chen** được trích xuất trực tiếp từ [database/01_schema.sql](database/01_schema.sql) của **Hệ thống Quản lý Chuỗi Khách sạn (27 bảng InnoDB)**.

## Quy ước ký hiệu Chen trong Mermaid

| Thành phần E-R (Chen) | Ký hiệu trong sơ đồ | Màu sắc |
|---|---|---|
| **Thực thể mạnh** (Strong Entity) | Hình chữ nhật `[TEN_THUC_THE]` | Xanh dương đậm |
| **Thực thể yếu** (Weak Entity) | Hình chữ nhật viền đôi `[[TEN_THUC_THE]]` | Xanh lam nhạt |
| **Mối quan hệ** (Relationship) | Hình thoi `{"tên_quan_hệ"}` | Vàng cam |
| **Thuộc tính khóa chính** (Key Attribute) | Hình bầu dục `(["PK: TenCot"])` | Đỏ nhạt / viền đậm |
| **Thuộc tính thường / suy diễn** | Hình bầu dục `(["TenCot"])` / `(["/TenCot"])` | Trắng / nét đứt |
| **Bản số** (Cardinality) | Nhãn `1`, `N`, `M` trên cạnh nối | — |

---

## 1. Sơ đồ E-R tổng quan toàn hệ thống (Chuẩn Chen)

> Các bảng quan hệ N-N trong SQL (`NHAN_VIEN_KHACH_SAN`, `KHACH_SAN_LOAI_PHONG`, `KHACH_SAN_DICH_VU`, `CHI_TIET_DAT_PHONG`, `SU_DUNG_DICH_VU`) được biểu diễn đúng chuẩn Chen là **mối quan hệ hình thoi** giữa các thực thể kèm thuộc tính riêng của quan hệ.

```mermaid
flowchart TB
    classDef entity fill:#dbeafe,stroke:#1d4ed8,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef weak fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef rel fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f
    classDef note fill:#f8fafc,stroke:#94a3b8,stroke-dasharray:4 4,color:#334155

    %% Thực thể chính
    KS["KHACH_SAN"]:::entity
    LP["LOAI_PHONG"]:::entity
    P["PHONG"]:::entity
    NV["NHAN_VIEN"]:::entity
    KH["KHACH_HANG"]:::entity
    DV["DICH_VU"]:::entity
    DP["DAT_PHONG"]:::entity
    HD["HOA_DON"]:::entity
    TT["THANH_TOAN"]:::entity
    KM["KHUYEN_MAI"]:::entity
    NL["NGAY_LE"]:::entity

    %% Thực thể yếu / phụ thuộc
    CS[["CHINH_SACH"]]:::weak
    PD[["PHONG_DEM"]]:::weak
    KLT[["KHACH_LUU_TRU"]]:::weak
    TACH[["PHIEU_TACH_HOA_DON"]]:::weak
    GTM[["GIA_THEO_MUA"]]:::weak
    GCT[["GIA_CUOI_TUAN"]]:::weak
    LSG[["LICH_SU_GIA"]]:::weak
    LSDP[["LICH_SU_DOI_PHONG"]]:::weak
    CVBP[["CONG_VIEC_BUONG_PHONG"]]:::weak
    LBT[["LICH_BAO_TRI"]]:::weak
    NK[["NHAT_KY_HE_THONG"]]:::weak

    %% Các mối quan hệ (hình thoi)
    R_NVKS{"lam_viec_tai\n(NHAN_VIEN_KHACH_SAN)"}:::rel
    R_KSLP{"kinh_doanh_loai\n(KHACH_SAN_LOAI_PHONG)"}:::rel
    R_KSDV{"cung_cap_dv\n(KHACH_SAN_DICH_VU)"}:::rel
    R_KSP{"so_huu"}:::rel
    R_LPP{"thuoc_loai"}:::rel
    R_KSCS{"co_chinh_sach"}:::rel
    R_KSKM{"ap_dung_km"}:::rel
    R_KSDP{"tiep_nhan"}:::rel
    R_KHDP{"thuc_hien_dat"}:::rel
    R_NVDP{"lap_phieu"}:::rel
    R_CTDP{"dat_phong\n(CHI_TIET_DAT_PHONG)"}:::rel
    R_SDDV{"su_dung_dv\n(SU_DUNG_DICH_VU)"}:::rel
    R_DPHD{"xuat_hoa_don"}:::rel
    R_KSHD{"thuoc_ks"}:::rel
    R_NVHD{"thu_ngan"}:::rel
    R_HDTACH{"tach_thanh"}:::rel
    R_DPTT{"phat_sinh_tt"}:::rel
    R_NVTT{"ghi_nhan_tt"}:::rel
    R_PDP{"giu_dem"}:::rel
    R_DPPD{"gom_dem"}:::rel
    R_KLT{"o_cung"}:::rel
    R_LSDP{"doi_phong"}:::rel
    R_CVBP{"don_phong"}:::rel
    R_LBT{"bao_tri"}:::rel
    R_GTM{"dinh_gia_mua"}:::rel
    R_GCT{"he_so_cuoi_tuan"}:::rel
    R_LSG{"luu_lich_su_gia"}:::rel
    R_NK{"ghi_nhat_ky"}:::rel

    %% Kết nối & Bản số (1, N, M)
    NV ---|"M"| R_NVKS ---|"N"| KS
    KS ---|"M"| R_KSLP ---|"N"| LP
    KS ---|"M"| R_KSDV ---|"N"| DV

    KS ---|"1"| R_KSP ---|"N"| P
    LP ---|"1"| R_LPP ---|"N"| P
    KS ---|"1"| R_KSCS ---|"1"| CS
    KS ---|"1"| R_KSKM ---|"N"| KM
    KS ---|"1"| R_NK ---|"N"| NK

    KS ---|"1"| R_KSDP ---|"N"| DP
    KH ---|"1"| R_KHDP ---|"N"| DP
    NV ---|"1"| R_NVDP ---|"N"| DP

    DP ---|"M"| R_CTDP ---|"N"| P
    DP ---|"M"| R_SDDV ---|"N"| DV

    DP ---|"1"| R_DPHD ---|"1"| HD
    KS ---|"1"| R_KSHD ---|"N"| HD
    NV ---|"1"| R_NVHD ---|"N"| HD
    HD ---|"1"| R_HDTACH ---|"N"| TACH

    DP ---|"1"| R_DPTT ---|"N"| TT
    NV ---|"1"| R_NVTT ---|"N"| TT

    P ---|"1"| R_PDP ---|"N"| PD
    DP ---|"1"| R_DPPD ---|"N"| PD

    DP ---|"1"| R_KLT ---|"N"| KLT
    P ---|"1"| R_KLT

    DP ---|"1"| R_LSDP ---|"N"| LSDP
    P ---|"2 (cu, moi)"| R_LSDP

    P ---|"1"| R_CVBP ---|"N"| CVBP
    NV ---|"1"| R_CVBP

    P ---|"1"| R_LBT ---|"N"| LBT
    NV ---|"1"| R_LBT

    KS ---|"1"| R_GTM ---|"N"| GTM
    LP ---|"1"| R_GTM
    KS ---|"1"| R_GCT ---|"N"| GCT
    LP ---|"1"| R_GCT
    KS ---|"1"| R_LSG ---|"N"| LSG
    LP ---|"1"| R_LSG
```

> *Ghi chú:* `NGAY_LE` là thực thể độc lập dùng chung toàn chuỗi, được hàm `fn_gia_dem(MaKS, MaLoai, Ngay)` tra cứu theo ngày để nhân hệ số ngày lễ.

---

## 2. Chi tiết Phân hệ 1: Chuỗi Khách sạn, Phòng, Nhân viên & Chính sách

```mermaid
flowchart LR
    classDef entity fill:#dbeafe,stroke:#1d4ed8,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef weak fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef rel fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f
    classDef pk fill:#fee2e2,stroke:#dc2626,stroke-width:2px,color:#7f1d1d,font-weight:bold
    classDef attr fill:#ffffff,stroke:#64748b,color:#1e293b

    KS["KHACH_SAN"]:::entity
    KS_PK(["PK: MaKS"]):::pk
    KS_A1(["MaCode (UK)"]):::attr
    KS_A2(["TenKS"]):::attr
    KS_A3(["DiaChi, ThanhPho"]):::attr
    KS_A4(["HangSao, TrangThai"]):::attr
    KS_A5(["GioNhanPhong, GioTraPhong"]):::attr
    KS --- KS_PK
    KS --- KS_A1
    KS --- KS_A2
    KS --- KS_A3
    KS --- KS_A4
    KS --- KS_A5

    LP["LOAI_PHONG"]:::entity
    LP_PK(["PK: MaLoai"]):::pk
    LP_A1(["TenLoai (UK)"]):::attr
    LP_A2(["GiaNgay, SucChua"]):::attr
    LP_A3(["DienTich, MoTa"]):::attr
    LP --- LP_PK
    LP --- LP_A1
    LP --- LP_A2
    LP --- LP_A3

    R_KSLP{"kinh_doanh_loai\n(KHACH_SAN_LOAI_PHONG)"}:::rel
    R_KSLP_A1(["GiaCoBan"]):::attr
    R_KSLP --- R_KSLP_A1
    KS ---|"M"| R_KSLP ---|"N"| LP

    P["PHONG"]:::entity
    P_PK(["PK: PhongID"]):::pk
    P_A1(["SoPhong, Tang"]):::attr
    P_A2(["TrangThai, GhiChu"]):::attr
    P --- P_PK
    P --- P_A1
    P --- P_A2

    R_KSP{"co_phong"}:::rel
    R_LPP{"thuoc_loai"}:::rel
    KS ---|"1"| R_KSP ---|"N"| P
    LP ---|"1"| R_LPP ---|"N"| P

    NV["NHAN_VIEN"]:::entity
    NV_PK(["PK: MaNV"]):::pk
    NV_A1(["HoTen, SDT, Email"]):::attr
    NV_A2(["TenDangNhap (UK), MatKhau"]):::attr
    NV_A3(["LaQuanTriChuoi, TrangThai"]):::attr
    NV_A4(["SoLanDangNhapSai, KhoaDen"]):::attr
    NV --- NV_PK
    NV --- NV_A1
    NV --- NV_A2
    NV --- NV_A3
    NV --- NV_A4

    R_NVKS{"phan_cong\n(NHAN_VIEN_KHACH_SAN)"}:::rel
    R_NVKS_A1(["VaiTro"]):::attr
    R_NVKS --- R_NVKS_A1
    NV ---|"M"| R_NVKS ---|"N"| KS

    CS[["CHINH_SACH"]]:::weak
    CS_PK(["PK/FK: MaKS"]):::pk
    CS_A1(["HanHuyMienPhiGio, PhanTramCoc"]):::attr
    CS_A2(["PhiHuyMuonPT, PhiNoShowPT"]):::attr
    CS_A3(["PhuThuNhanSomGio, PhuThuTraMuonGio"]):::attr
    CS_A4(["TyLeThueVAT, TyLePhiDichVu"]):::attr
    CS --- CS_PK
    CS --- CS_A1
    CS --- CS_A2
    CS --- CS_A3
    CS --- CS_A4

    R_CS{"quy_dinh"}:::rel
    KS ---|"1"| R_CS ---|"1"| CS
```

---

## 3. Chi tiết Phân hệ 2: Đặt phòng, Tồn phòng (`PHONG_DEM`), Khách ở cùng & Dịch vụ

```mermaid
flowchart LR
    classDef entity fill:#dbeafe,stroke:#1d4ed8,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef weak fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef rel fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f
    classDef pk fill:#fee2e2,stroke:#dc2626,stroke-width:2px,color:#7f1d1d,font-weight:bold
    classDef attr fill:#ffffff,stroke:#64748b,color:#1e293b
    classDef derived fill:#f8fafc,stroke:#64748b,stroke-dasharray:4 4,color:#334155

    KH["KHACH_HANG"]:::entity
    KH_PK(["PK: MaKH"]):::pk
    KH_A1(["HoTen, GioiTinh, NgaySinh"]):::attr
    KH_A2(["CCCD (UK), SDT, Email"]):::attr
    KH_A3(["DiaChi, QuocTich"]):::attr
    KH --- KH_PK
    KH --- KH_A1
    KH --- KH_A2
    KH --- KH_A3

    DP["DAT_PHONG"]:::entity
    DP_PK(["PK: MaDP"]):::pk
    DP_A1(["MaPhieu (UK), Nguon"]):::attr
    DP_A2(["NgayDat, NgayNhan, NgayTra"]):::attr
    DP_A3(["SoNguoi, TienCoc, TrangThai"]):::attr
    DP_A4(["ThoiGianCheckIn, ThoiGianCheckOut"]):::attr
    DP_A5(["HanGiuPhong, MaXacMinh"]):::attr
    DP --- DP_PK
    DP --- DP_A1
    DP --- DP_A2
    DP --- DP_A3
    DP --- DP_A4
    DP --- DP_A5

    P["PHONG"]:::entity
    DV["DICH_VU"]:::entity
    DV_PK(["PK: MaDV"]):::pk
    DV_A1(["TenDV (UK), DonGia, DonViTinh"]):::attr
    DV --- DV_PK
    DV --- DV_A1

    R_KHDP{"dat_truoc"}:::rel
    KH ---|"1"| R_KHDP ---|"N"| DP

    R_CTDP{"gom_phong\n(CHI_TIET_DAT_PHONG)"}:::rel
    R_CTDP_A1(["DonGia"]):::attr
    R_CTDP --- R_CTDP_A1
    DP ---|"M"| R_CTDP ---|"N"| P

    PD[["PHONG_DEM"]]:::weak
    PD_PK(["PK: PhongID, Ngay"]):::pk
    PD_A1(["DonGia"]):::attr
    PD --- PD_PK
    PD --- PD_A1
    R_PD{"chot_ton_dem"}:::rel
    DP ---|"1"| R_PD ---|"N"| PD
    P ---|"1"| R_PD

    KLT[["KHACH_LUU_TRU"]]:::weak
    KLT_PK(["PK: MaKLT"]):::pk
    KLT_A1(["HoTen, CCCD, SDT, LaKhachChinh"]):::attr
    KLT --- KLT_PK
    KLT --- KLT_A1
    R_KLT{"khach_o_cung"}:::rel
    DP ---|"1"| R_KLT ---|"N"| KLT
    P ---|"1"| R_KLT

    R_SDDV{"su_dung\n(SU_DUNG_DICH_VU)"}:::rel
    R_SDDV_A1(["SoLuong, DonGia, ThoiGian"]):::attr
    R_SDDV_A2(["/ThanhTien (suy diễn)"]):::derived
    R_SDDV --- R_SDDV_A1
    R_SDDV --- R_SDDV_A2
    DP ---|"M"| R_SDDV ---|"N"| DV
```

---

## 4. Chi tiết Phân hệ 3: Giá động, Khuyến mãi & Lịch sử giá

```mermaid
flowchart LR
    classDef entity fill:#dbeafe,stroke:#1d4ed8,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef weak fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef rel fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f
    classDef pk fill:#fee2e2,stroke:#dc2626,stroke-width:2px,color:#7f1d1d,font-weight:bold
    classDef attr fill:#ffffff,stroke:#64748b,color:#1e293b

    KS["KHACH_SAN"]:::entity
    LP["LOAI_PHONG"]:::entity

    GTM[["GIA_THEO_MUA"]]:::weak
    GTM_PK(["PK: MaGiaMua"]):::pk
    GTM_A1(["TenMua, TuNgay, DenNgay"]):::attr
    GTM_A2(["Gia, DoUuTien"]):::attr
    GTM --- GTM_PK
    GTM --- GTM_A1
    GTM --- GTM_A2

    GCT[["GIA_CUOI_TUAN"]]:::weak
    GCT_PK(["PK: MaKS, MaLoai, ThuTrongTuan"]):::pk
    GCT_A1(["HeSo"]):::attr
    GCT --- GCT_PK
    GCT --- GCT_A1

    LSG[["LICH_SU_GIA"]]:::weak
    LSG_PK(["PK: MaLS"]):::pk
    LSG_A1(["GiaCu, GiaMoi, NguoiSua, ThoiGian"]):::attr
    LSG --- LSG_PK
    LSG --- LSG_A1

    NL["NGAY_LE"]:::entity
    NL_PK(["PK: Ngay"]):::pk
    NL_A1(["Ten, HeSo"]):::attr
    NL --- NL_PK
    NL --- NL_A1

    KM["KHUYEN_MAI"]:::entity
    KM_PK(["PK: MaKM"]):::pk
    KM_A1(["MaCode (UK), TenKM"]):::attr
    KM_A2(["LoaiGiam, GiaTri, GiamToiDa"]):::attr
    KM_A3(["TuNgay, DenNgay, SoLuotToiDa, SoLuotDaDung"]):::attr
    KM --- KM_PK
    KM --- KM_A1
    KM --- KM_A2
    KM --- KM_A3

    R_GTM{"co_gia_mua"}:::rel
    R_GCT{"co_he_so_cuoi_tuan"}:::rel
    R_LSG{"ghi_nhan_doi_gia"}:::rel
    R_KM{"ap_dung_tai"}:::rel

    KS ---|"1"| R_GTM ---|"N"| GTM
    LP ---|"1"| R_GTM
    KS ---|"1"| R_GCT ---|"N"| GCT
    LP ---|"1"| R_GCT
    KS ---|"1"| R_LSG ---|"N"| LSG
    LP ---|"1"| R_LSG
    KS ---|"0..1"| R_KM ---|"N"| KM
```

---

## 5. Chi tiết Phân hệ 4: Hóa đơn, Sổ thanh toán, Buồng phòng & Bảo trì

```mermaid
flowchart LR
    classDef entity fill:#dbeafe,stroke:#1d4ed8,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef weak fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0f172a,font-weight:bold
    classDef rel fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f
    classDef pk fill:#fee2e2,stroke:#dc2626,stroke-width:2px,color:#7f1d1d,font-weight:bold
    classDef attr fill:#ffffff,stroke:#64748b,color:#1e293b
    classDef derived fill:#f8fafc,stroke:#64748b,stroke-dasharray:4 4,color:#334155

    DP["DAT_PHONG"]:::entity
    P["PHONG"]:::entity
    NV["NHAN_VIEN"]:::entity

    HD["HOA_DON"]:::entity
    HD_PK(["PK: MaHD"]):::pk
    HD_A1(["SoHoaDon (UK/KS), NgayLap, SoDem"]):::attr
    HD_A2(["TienPhong, TienDichVu, PhuThu"]):::attr
    HD_A3(["PhiDichVu, ThueVAT, GiamGia, PhuongThucTT"]):::attr
    HD_A4(["/TongTien (suy diễn)"]):::derived
    HD --- HD_PK
    HD --- HD_A1
    HD --- HD_A2
    HD --- HD_A3
    HD --- HD_A4

    TACH[["PHIEU_TACH_HOA_DON"]]:::weak
    TACH_PK(["PK: MaTach"]):::pk
    TACH_A1(["TenNguoiTra, SoTien, PhuongThucTT"]):::attr
    TACH --- TACH_PK
    TACH --- TACH_A1

    TT["THANH_TOAN"]:::entity
    TT_PK(["PK: MaTT"]):::pk
    TT_A1(["Loai, SoTien, PhuongThuc"]):::attr
    TT_A2(["MaThamChieu, GhiChu, ThoiGian"]):::attr
    TT --- TT_PK
    TT --- TT_A1
    TT --- TT_A2

    CVBP[["CONG_VIEC_BUONG_PHONG"]]:::weak
    CVBP_PK(["PK: MaCV"]):::pk
    CVBP_A1(["Loai, TrangThai, ThoiGianTao, ThoiGianXong"]):::attr
    CVBP --- CVBP_PK
    CVBP --- CVBP_A1

    LBT[["LICH_BAO_TRI"]]:::weak
    LBT_PK(["PK: MaBT"]):::pk
    LBT_A1(["TuNgay, DenNgay, LyDo, TrangThai"]):::attr
    LBT --- LBT_PK
    LBT --- LBT_A1

    R_DPHD{"lap_hoa_don"}:::rel
    R_TACH{"tach_hoa_don"}:::rel
    R_DPTT{"giao_dich_tien"}:::rel
    R_CVBP{"can_don_dep"}:::rel
    R_LBT{"len_lich_bao_tri"}:::rel
    R_NVXL{"phu_trach"}:::rel

    DP ---|"1"| R_DPHD ---|"1"| HD
    HD ---|"1"| R_TACH ---|"N"| TACH
    DP ---|"1"| R_DPTT ---|"N"| TT
    P ---|"1"| R_CVBP ---|"N"| CVBP
    P ---|"1"| R_LBT ---|"N"| LBT
    NV ---|"1"| R_NVXL ---|"N"| CVBP
    R_NVXL ---|"N"| LBT
    R_NVXL ---|"N"| TT
    R_NVXL ---|"N"| HD
```

---

## 6. Bảng ánh xạ từ Mô hình E-R (Chen) sang 27 bảng SQL

| STT | Bảng SQL | Vai trò trong mô hình Chen | Khóa chính (PK) | Khóa ngoại (FK) chính |
|---|---|---|---|---|
| 1 | `KHACH_SAN` | Thực thể mạnh | `MaKS` | — |
| 2 | `LOAI_PHONG` | Thực thể mạnh | `MaLoai` | — |
| 3 | `KHACH_SAN_LOAI_PHONG` | Quan hệ M:N (`KHACH_SAN` – `LOAI_PHONG`) | `(MaKS, MaLoai)` | `MaKS`, `MaLoai` |
| 4 | `PHONG` | Thực thể mạnh | `PhongID` | `MaKS`, `(MaKS, MaLoai)` |
| 5 | `KHACH_HANG` | Thực thể mạnh (toàn chuỗi) | `MaKH` | — |
| 6 | `NHAN_VIEN` | Thực thể mạnh | `MaNV` | — |
| 7 | `NHAN_VIEN_KHACH_SAN` | Quan hệ M:N (`NHAN_VIEN` – `KHACH_SAN`) | `(MaNV, MaKS)` | `MaNV`, `MaKS` |
| 8 | `DICH_VU` | Thực thể mạnh | `MaDV` | — |
| 9 | `KHACH_SAN_DICH_VU` | Quan hệ M:N (`KHACH_SAN` – `DICH_VU`) | `(MaKS, MaDV)` | `MaKS`, `MaDV` |
| 10 | `DAT_PHONG` | Thực thể mạnh | `MaDP` | `MaKS`, `MaKH`, `MaNV` |
| 11 | `CHI_TIET_DAT_PHONG` | Quan hệ M:N (`DAT_PHONG` – `PHONG`) | `(MaDP, PhongID)` | `MaDP`, `PhongID` |
| 12 | `SU_DUNG_DICH_VU` | Quan hệ M:N có lặp (`DAT_PHONG` – `DICH_VU`) | `MaSD` | `MaDP`, `MaDV` |
| 13 | `HOA_DON` | Thực thể mạnh (1:1 với `DAT_PHONG`) | `MaHD` | `MaKS`, `MaDP` (UK), `MaNV` |
| 14 | `NHAT_KY_HE_THONG` | Thực thể yếu (Audit Log) | `MaNK` | `MaKS` |
| 15 | `LICH_SU_GIA` | Thực thể yếu | `MaLS` | `MaKS`, `MaLoai` |
| 16 | `PHONG_DEM` | Thực thể yếu (tồn phòng theo đêm) | `(PhongID, Ngay)` | `PhongID`, `MaDP` |
| 17 | `GIA_THEO_MUA` | Thực thể yếu | `MaGiaMua` | `(MaKS, MaLoai)` |
| 18 | `GIA_CUOI_TUAN` | Thực thể yếu | `(MaKS, MaLoai, ThuTrongTuan)` | `(MaKS, MaLoai)` |
| 19 | `NGAY_LE` | Thực thể mạnh (toàn chuỗi) | `Ngay` | — |
| 20 | `CHINH_SACH` | Thực thể yếu (1:1 với `KHACH_SAN`) | `MaKS` | `MaKS` |
| 21 | `KHUYEN_MAI` | Thực thể mạnh | `MaKM` | `MaKS` (nullable) |
| 22 | `THANH_TOAN` | Thực thể mạnh (sổ cái bất biến) | `MaTT` | `MaDP`, `MaNV` |
| 23 | `KHACH_LUU_TRU` | Thực thể yếu | `MaKLT` | `(MaDP, PhongID)` |
| 24 | `LICH_SU_DOI_PHONG` | Thực thể yếu | `MaLS` | `MaDP`, `PhongCuID`, `PhongMoiID` |
| 25 | `PHIEU_TACH_HOA_DON` | Thực thể yếu | `MaTach` | `MaHD` |
| 26 | `CONG_VIEC_BUONG_PHONG` | Thực thể yếu | `MaCV` | `MaKS`, `PhongID`, `MaNV` |
| 27 | `LICH_BAO_TRI` | Thực thể yếu | `MaBT` | `MaKS`, `PhongID`, `MaNV` |

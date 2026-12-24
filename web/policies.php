<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS']);

$ksId = active_hotel_id();
$hotels = user_hotels();
$editKS = $ksId > 0 ? $ksId : (int)($hotels[0]['MaKS'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $targetKS = post_int('MaKS', $editKS);
    require_record_hotel_access($targetKS);
    try {
        db_exec(
            'INSERT INTO CHINH_SACH (MaKS, HanHuyMienPhiGio, PhanTramCoc, PhanTramPhiHuyMuon, PhanTramPhiNoShow,
             PhanTramPhiTraSom, PhuThuNhanSomPct, PhuThuTraMuonPct, ThueVAT, PhiDichVu, NguongGiamGiaLeTan, GiuPhongOnlinePhut, GhiChu)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE HanHuyMienPhiGio=VALUES(HanHuyMienPhiGio), PhanTramCoc=VALUES(PhanTramCoc),
             PhanTramPhiHuyMuon=VALUES(PhanTramPhiHuyMuon), PhanTramPhiNoShow=VALUES(PhanTramPhiNoShow),
             PhanTramPhiTraSom=VALUES(PhanTramPhiTraSom), PhuThuNhanSomPct=VALUES(PhuThuNhanSomPct),
             PhuThuTraMuonPct=VALUES(PhuThuTraMuonPct), ThueVAT=VALUES(ThueVAT), PhiDichVu=VALUES(PhiDichVu),
             NguongGiamGiaLeTan=VALUES(NguongGiamGiaLeTan), GiuPhongOnlinePhut=VALUES(GiuPhongOnlinePhut), GhiChu=VALUES(GhiChu)',
            [
                $targetKS, post_int('HanHuyMienPhiGio', 24), (float)post_str('PhanTramCoc', '30'),
                (float)post_str('PhanTramPhiHuyMuon', '50'), (float)post_str('PhanTramPhiNoShow', '100'),
                (float)post_str('PhanTramPhiTraSom', '0'), (float)post_str('PhuThuNhanSomPct', '30'),
                (float)post_str('PhuThuTraMuonPct', '30'), (float)post_str('ThueVAT', '8'),
                (float)post_str('PhiDichVu', '5'), (float)post_str('NguongGiamGiaLeTan', '10'),
                post_int('GiuPhongOnlinePhut', 15), post_str('GhiChu'),
            ]
        );
        flash('Đã cập nhật chính sách khách sạn.', 'success');
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('policies.php');
}

$cs = db_query('SELECT * FROM CHINH_SACH WHERE MaKS = ?', [$editKS], true) ?: [];
$hotel = db_query('SELECT * FROM KHACH_SAN WHERE MaKS = ?', [$editKS], true);

$pageTitle = 'Chính sách';
$pageHeading = 'Cấu hình chính sách · ' . ($hotel['MaCode'] ?? '');
$activeNav = 'policies';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width: 820px;">
  <div class="card-header"><i class="bi bi-sliders"></i> Chính sách hủy, phụ thu, thuế & phí dịch vụ (<?= e($hotel['TenKS'] ?? '') ?>)</div>
  <div class="card-body">
    <form method="post" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="MaKS" value="<?= $editKS ?>">
      <div class="col-md-4"><label class="form-label">Hạn hủy miễn phí (giờ trước CI)</label><input name="HanHuyMienPhiGio" type="number" value="<?= e($cs['HanHuyMienPhiGio'] ?? 24) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">% đặt cọc mặc định</label><input name="PhanTramCoc" type="number" step="0.5" value="<?= e($cs['PhanTramCoc'] ?? 30) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">% phí hủy muộn</label><input name="PhanTramPhiHuyMuon" type="number" step="0.5" value="<?= e($cs['PhanTramPhiHuyMuon'] ?? 50) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">% phí No-show</label><input name="PhanTramPhiNoShow" type="number" step="0.5" value="<?= e($cs['PhanTramPhiNoShow'] ?? 100) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">% phí trả sớm</label><input name="PhanTramPhiTraSom" type="number" step="0.5" value="<?= e($cs['PhanTramPhiTraSom'] ?? 0) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">Giữ phòng online (phút)</label><input name="GiuPhongOnlinePhut" type="number" value="<?= e($cs['GiuPhongOnlinePhut'] ?? 15) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">% phụ thu nhận sớm</label><input name="PhuThuNhanSomPct" type="number" step="0.5" value="<?= e($cs['PhuThuNhanSomPct'] ?? 30) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">% phụ thu trả muộn</label><input name="PhuThuTraMuonPct" type="number" step="0.5" value="<?= e($cs['PhuThuTraMuonPct'] ?? 30) ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">% giảm tối đa lễ tân</label><input name="NguongGiamGiaLeTan" type="number" step="0.5" value="<?= e($cs['NguongGiamGiaLeTan'] ?? 10) ?>" class="form-control"></div>
      <div class="col-md-6"><label class="form-label">Thuế VAT (%)</label><input name="ThueVAT" type="number" step="0.5" value="<?= e($cs['ThueVAT'] ?? 8) ?>" class="form-control"></div>
      <div class="col-md-6"><label class="form-label">Phí dịch vụ (%)</label><input name="PhiDichVu" type="number" step="0.5" value="<?= e($cs['PhiDichVu'] ?? 5) ?>" class="form-control"></div>
      <div class="col-12"><label class="form-label">Ghi chú chính sách</label><input name="GhiChu" value="<?= e($cs['GhiChu'] ?? '') ?>" class="form-control"></div>
      <div class="col-12"><button class="btn btn-dark">Lưu chính sách</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>


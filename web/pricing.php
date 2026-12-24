<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_roles(['QuanTriChuoi', 'QuanLyKS']);

$ksId = active_hotel_id();
$hotels = user_hotels();
$editKS = $ksId > 0 ? $ksId : (int)($hotels[0]['MaKS'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_str('action', '');
    try {
        if ($action === 'season_add') {
            $tKS = post_int('MaKS', $editKS);
            require_record_hotel_access($tKS);
            db_exec(
                'INSERT INTO GIA_THEO_MUA (MaKS, MaLoai, TenMua, TuNgay, DenNgay, Gia, DoUuTien) VALUES (?,?,?,?,?,?,?)',
                [$tKS, post_str('MaLoai'), post_str('TenMua'), post_str('TuNgay'), post_str('DenNgay'), (float)post_str('Gia', '0'), post_int('DoUuTien', 1)]
            );
            flash('Đã thêm giá theo mùa.', 'success');
        } elseif ($action === 'season_del') {
            db_exec('DELETE FROM GIA_THEO_MUA WHERE MaGiaMua = ?', [post_int('MaGiaMua')]);
            flash('Đã xóa giá theo mùa.', 'success');
        } elseif ($action === 'weekend_save') {
            $tKS = post_int('MaKS', $editKS);
            require_record_hotel_access($tKS);
            db_exec(
                'INSERT INTO GIA_CUOI_TUAN (MaKS, MaLoai, ThuTrongTuan, HeSo) VALUES (?,?,?,?)
                 ON DUPLICATE KEY UPDATE HeSo=VALUES(HeSo)',
                [$tKS, post_str('MaLoai'), post_int('ThuTrongTuan'), (float)post_str('HeSo', '1.0')]
            );
            flash('Đã cập nhật hệ số cuối tuần.', 'success');
        } elseif ($action === 'holiday_save' && is_chain_admin()) {
            db_exec(
                'INSERT INTO NGAY_LE (Ngay, Ten, HeSo) VALUES (?,?,?) ON DUPLICATE KEY UPDATE Ten=VALUES(Ten), HeSo=VALUES(HeSo)',
                [post_str('Ngay'), post_str('Ten'), (float)post_str('HeSo', '1.2')]
            );
            flash('Đã lưu ngày lễ.', 'success');
        }
    } catch (DBException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('pricing.php');
}

$types = db_query('SELECT * FROM LOAI_PHONG ORDER BY GiaNgay');
$seasons = db_query('SELECT g.*, ks.MaCode, lp.TenLoai FROM GIA_THEO_MUA g JOIN KHACH_SAN ks ON ks.MaKS=g.MaKS JOIN LOAI_PHONG lp ON lp.MaLoai=g.MaLoai ' . ($ksId > 0 ? 'WHERE g.MaKS=?' : '') . ' ORDER BY g.TuNgay DESC', $ksId > 0 ? [$ksId] : []);
$weekends = db_query('SELECT g.*, ks.MaCode, lp.TenLoai FROM GIA_CUOI_TUAN g JOIN KHACH_SAN ks ON ks.MaKS=g.MaKS JOIN LOAI_PHONG lp ON lp.MaLoai=g.MaLoai ' . ($ksId > 0 ? 'WHERE g.MaKS=?' : '') . ' ORDER BY g.MaKS, g.MaLoai, g.ThuTrongTuan', $ksId > 0 ? [$ksId] : []);
$holidays = db_query('SELECT * FROM NGAY_LE ORDER BY Ngay DESC');
$thuLabel = [1 => 'Chủ nhật', 2 => 'Thứ 2', 3 => 'Thứ 3', 4 => 'Thứ 4', 5 => 'Thứ 5', 6 => 'Thứ 6', 7 => 'Thứ 7'];

$pageTitle = 'Bảng giá động';
$pageHeading = 'Cấu hình giá theo mùa, cuối tuần & ngày lễ';
$activeNav = 'pricing';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-sun"></i> Giá theo mùa (ưu tiên theo DoUuTien cao nhất)</div>
      <div class="card-body border-bottom bg-light py-2">
        <form method="post" class="row g-2 align-items-end">
          <?= csrf_field() ?><input type="hidden" name="action" value="season_add"><input type="hidden" name="MaKS" value="<?= $editKS ?>">
          <div class="col-md-3"><label class="form-label small mb-0">Loại phòng</label><select name="MaLoai" class="form-select form-select-sm"><?php foreach ($types as $t): ?><option value="<?= e($t['MaLoai']) ?>"><?= e($t['TenLoai']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label small mb-0">Tên mùa</label><input name="TenMua" class="form-control form-control-sm" required placeholder="Hè 2026..."></div>
          <div class="col-md-3"><label class="form-label small mb-0">Giá/đêm</label><input name="Gia" type="number" step="1000" class="form-control form-control-sm" required></div>
          <div class="col-md-2"><label class="form-label small mb-0">Ưu tiên</label><input name="DoUuTien" type="number" value="2" class="form-control form-control-sm"></div>
          <div class="col-md-4"><label class="form-label small mb-0">Từ ngày</label><input name="TuNgay" type="date" class="form-control form-control-sm" required></div>
          <div class="col-md-4"><label class="form-label small mb-0">Đến ngày</label><input name="DenNgay" type="date" class="form-control form-control-sm" required></div>
          <div class="col-md-4"><button class="btn btn-sm btn-dark w-100">+ Thêm giá mùa</button></div>
        </form>
      </div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>KS</th><th>Loại</th><th>Tên mùa</th><th>Khoảng ngày</th><th class="text-end">Giá</th><th class="text-center">ƯT</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($seasons as $s): ?>
          <tr>
            <td><span class="badge text-bg-light border"><?= e($s['MaCode']) ?></span></td>
            <td><?= e($s['TenLoai']) ?></td><td class="small"><?= e($s['TenMua']) ?></td>
            <td class="small"><?= fmt_date($s['TuNgay']) ?> - <?= fmt_date($s['DenNgay']) ?></td>
            <td class="text-end fw-semibold"><?= vnd($s['Gia']) ?></td>
            <td class="text-center"><?= e($s['DoUuTien']) ?></td>
            <td class="text-end"><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="season_del"><input type="hidden" name="MaGiaMua" value="<?= (int)$s['MaGiaMua'] ?>"><button class="btn btn-sm btn-outline-danger">Xóa</button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-calendar-week"></i> Hệ số cuối tuần</div>
      <div class="card-body border-bottom bg-light py-2">
        <form method="post" class="row g-2 align-items-end">
          <?= csrf_field() ?><input type="hidden" name="action" value="weekend_save"><input type="hidden" name="MaKS" value="<?= $editKS ?>">
          <div class="col-4"><select name="MaLoai" class="form-select form-select-sm"><?php foreach ($types as $t): ?><option value="<?= e($t['MaLoai']) ?>"><?= e($t['MaLoai']) ?></option><?php endforeach; ?></select></div>
          <div class="col-4"><select name="ThuTrongTuan" class="form-select form-select-sm"><?php foreach ($thuLabel as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
          <div class="col-2"><input name="HeSo" type="number" step="0.05" value="1.20" class="form-control form-control-sm"></div>
          <div class="col-2"><button class="btn btn-sm btn-dark w-100">Lưu</button></div>
        </form>
      </div>
      <div class="table-responsive" style="max-height:240px"><table class="table table-sm mb-0">
        <thead><tr><th>KS</th><th>Loại</th><th>Thứ</th><th class="text-end">Hệ số</th></tr></thead>
        <tbody>
        <?php foreach ($weekends as $w): ?>
          <tr><td><?= e($w['MaCode']) ?></td><td><?= e($w['MaLoai']) ?></td><td><?= e($thuLabel[(int)$w['ThuTrongTuan']] ?? $w['ThuTrongTuan']) ?></td><td class="text-end fw-semibold">×<?= e($w['HeSo']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-balloon"></i> Ngày lễ toàn chuỗi</div>
      <?php if (is_chain_admin()): ?>
      <div class="card-body border-bottom bg-light py-2">
        <form method="post" class="row g-2">
          <?= csrf_field() ?><input type="hidden" name="action" value="holiday_save">
          <div class="col-4"><input name="Ngay" type="date" class="form-control form-control-sm" required></div>
          <div class="col-4"><input name="Ten" class="form-control form-control-sm" placeholder="Tên lễ" required></div>
          <div class="col-2"><input name="HeSo" type="number" step="0.05" value="1.30" class="form-control form-control-sm"></div>
          <div class="col-2"><button class="btn btn-sm btn-dark w-100">Lưu</button></div>
        </form>
      </div>
      <?php endif; ?>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Ngày</th><th>Tên ngày lễ</th><th class="text-end">Hệ số</th></tr></thead>
        <tbody>
        <?php foreach ($holidays as $h): ?>
          <tr><td><?= fmt_date($h['Ngay']) ?></td><td><?= e($h['Ten']) ?></td><td class="text-end fw-semibold">×<?= e($h['HeSo']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>


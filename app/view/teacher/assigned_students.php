<?php
declare(strict_types=1);
$filters = $filters ?? [];
$listing = $listing ?? ['rows'=>[],'total'=>0,'page'=>1,'per_page'=>10,'pages'=>1];
$rows = $listing['rows']; $query = $filters;
$statusLabels = ['CHO_DUYET'=>'Chờ duyệt','DA_DUYET'=>'Đã duyệt','TU_CHOI'=>'Từ chối','DA_PHONG_VAN'=>'Đã phỏng vấn','DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Hoàn thành'];
$statusClass = static fn($s)=>match($s){'HOAN_THANH'=>'success','DANG_THUC_TAP'=>'primary','TU_CHOI'=>'danger','CHO_DUYET'=>'warning',default=>'muted'};
$qs = static function(array $overrides=[]): string { return http_build_query(array_merge($_GET,$overrides)); };
?>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-student-pages.css')) ?>">
<section class="teacher-page">
  <div class="teacher-page-heading">
    <div><span class="teacher-eyebrow">QUẢN LÝ SINH VIÊN</span><h2>Sinh viên được phân công</h2><p>Danh sách sinh viên có hồ sơ thực tập được phân công cho bạn hướng dẫn.</p></div>
    <div class="teacher-heading-stat"><strong><?= number_format((int)$listing['total']) ?></strong><span>Sinh viên</span></div>
  </div>
  <form class="teacher-filter-card" method="get" action="">
    <input type="hidden" name="page" value="gv-sinh-vien">
    <label class="teacher-search-field"><span class="material-symbols-outlined">search</span><input type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Tìm mã SV, họ tên, lớp, email, doanh nghiệp..."></label>
    <label><span>Đợt thực tập</span><select name="period"><option value="">Tất cả đợt</option><?php foreach($filterOptions['periods'] as $o): ?><option value="<?= e($o['MA_DOT']) ?>" <?= ($filters['period']??'')===$o['MA_DOT']?'selected':'' ?>><?= e($o['TEN_DOT']) ?></option><?php endforeach; ?></select></label>
    <label><span>Năm học</span><select name="year"><option value="">Tất cả năm học</option><?php foreach($filterOptions['years'] as $o): ?><option value="<?= e($o['MA_NAM_HOC']) ?>" <?= ($filters['year']??'')===$o['MA_NAM_HOC']?'selected':'' ?>><?= e($o['TEN_NAM_HOC']) ?></option><?php endforeach; ?></select></label>
    <label><span>Ngành</span><select name="major"><option value="">Tất cả ngành</option><?php foreach($filterOptions['majors'] as $o): ?><option value="<?= e($o['MA_NGANH']) ?>" <?= ($filters['major']??'')===$o['MA_NGANH']?'selected':'' ?>><?= e($o['TEN_NGANH']) ?></option><?php endforeach; ?></select></label>
    <label><span>Trạng thái</span><select name="status"><option value="">Tất cả trạng thái</option><?php foreach($statusLabels as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($filters['status']??'')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label><span>Số dòng</span><select name="per_page"><?php foreach([10,20,50] as $n): ?><option value="<?= $n ?>" <?= $listing['per_page']===$n?'selected':'' ?>><?= $n ?>/trang</option><?php endforeach; ?></select></label>
    <div class="teacher-filter-actions"><button class="teacher-btn primary" type="submit"><span class="material-symbols-outlined">filter_alt</span>Lọc dữ liệu</button><a class="teacher-btn secondary" href="<?= e(route_url('gv-sinh-vien')) ?>">Đặt lại</a></div>
  </form>
  <div class="teacher-table-card">
    <div class="teacher-card-heading"><div><h3>Danh sách sinh viên hướng dẫn</h3><p>Mỗi sinh viên hiển thị một hồ sơ đại diện; toàn bộ hồ sơ được xem trong trang chi tiết.</p></div><span class="teacher-count"><?= number_format((int)$listing['total']) ?> kết quả</span></div>
    <?php if(!$rows): ?>
      <div class="teacher-empty"><span class="material-symbols-outlined">person_search</span><strong>Không tìm thấy sinh viên</strong><p>Chưa có sinh viên phù hợp với điều kiện tìm kiếm hoặc bộ lọc hiện tại.</p></div>
    <?php else: ?>
    <div class="teacher-table-wrap"><table class="teacher-data-table"><thead><tr><th>STT</th><th>SINH VIÊN</th><th>LỚP / NGÀNH</th><th>DOANH NGHIỆP / VỊ TRÍ</th><th>ĐỢT THỰC TẬP</th><th>NGÀY ĐĂNG KÝ</th><th>TRẠNG THÁI</th><th>THAO TÁC</th></tr></thead><tbody>
    <?php foreach($rows as $i=>$r): ?><tr>
      <td><?= (int)(($listing['page']-1)*$listing['per_page']+$i+1) ?></td>
      <td><div class="teacher-student-cell"><span class="teacher-student-avatar"><?= e((function_exists('mb_substr') ? mb_substr((string)$r['HO_TEN'],0,1,'UTF-8') : substr((string)$r['HO_TEN'],0,1))) ?></span><div><strong><?= e($r['HO_TEN']) ?></strong><small><?= e($r['MA_SV']) ?></small></div></div></td>
      <td><strong><?= e($r['LOP']) ?></strong><small class="teacher-subline"><?= e($r['TEN_NGANH'] ?? 'Chưa cập nhật ngành') ?></small></td>
      <td><strong><?= e($r['TEN_DN'] ?? 'Chưa có doanh nghiệp') ?></strong><small class="teacher-subline"><?= e($r['TEN_VI_TRI'] ?? 'Chưa xác định vị trí') ?></small></td>
      <td><?= e($r['TEN_DOT']) ?><small class="teacher-subline"><?= e($r['TEN_NAM_HOC'] ?? '') ?></small></td>
      <td><?= !empty($r['NGAY_DANG_KY']) ? e(date('d/m/Y',strtotime($r['NGAY_DANG_KY']))) : '—' ?></td>
      <td><span class="teacher-status <?= e($statusClass($r['TRANG_THAI'])) ?>"><?= e($statusLabels[$r['TRANG_THAI']] ?? $r['TRANG_THAI']) ?></span></td>
      <td><div class="teacher-row-actions"><a title="Chi tiết sinh viên" href="<?= e(route_url('gv-chi-tiet-sinh-vien')) ?>&amp;id=<?= rawurlencode($r['MA_SV']) ?>"><span class="material-symbols-outlined">visibility</span></a><a title="Theo dõi tiến độ" href="<?= e(route_url('gv-tien-do')) ?>&amp;ma_sv=<?= rawurlencode($r['MA_SV']) ?>&amp;ma_dang_ky=<?= rawurlencode($r['MA_DANG_KY']) ?>"><span class="material-symbols-outlined">timeline</span></a></div></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="teacher-pagination"><span>Hiển thị <?= count($rows) ?> / <?= number_format((int)$listing['total']) ?> sinh viên</span><div><?php if($listing['page']>1): ?><a href="?<?= e($qs(['p'=>$listing['page']-1])) ?>">‹ Trước</a><?php endif; ?><span>Trang <?= (int)$listing['page'] ?> / <?= (int)$listing['pages'] ?></span><?php if($listing['page']<$listing['pages']): ?><a href="?<?= e($qs(['p'=>$listing['page']+1])) ?>">Tiếp ›</a><?php endif; ?></div></div>
    <?php endif; ?>
  </div>
</section>

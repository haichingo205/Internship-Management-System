<?php
declare(strict_types=1);
$p=$progress; if (!$p): ?>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-student-pages.css')) ?>"><section class="teacher-page"><div class="teacher-empty"><span class="material-symbols-outlined">groups</span><strong>Chưa có sinh viên được phân công</strong><p>Hiện tại chưa có hồ sơ thực tập nào thuộc phạm vi hướng dẫn của bạn.</p><a class="teacher-btn secondary" href="<?= e(route_url('gv-sinh-vien')) ?>">Quay lại danh sách</a></div></section>
<?php return; endif; $a=$p['selected']; $labels=['CHO_DUYET'=>'Chờ duyệt','DA_DUYET'=>'Đã duyệt','TU_CHOI'=>'Từ chối','DA_PHONG_VAN'=>'Đã phỏng vấn','DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Hoàn thành'];
$logCounts=[]; foreach($p['logs'] as $l){$k=(string)$l['TRANG_THAI_DUYET'];$logCounts[$k]=($logCounts[$k]??0)+1;}
?>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-student-pages.css')) ?>">
<section class="teacher-page">
  <div class="teacher-page-heading"><div><span class="teacher-eyebrow">QUẢN LÝ SINH VIÊN</span><h2>Theo dõi tiến trình thực tập</h2><p>Theo dõi các sự kiện thực tế đã được ghi nhận trong hệ thống.</p></div><a class="teacher-btn secondary" href="<?= e(route_url('gv-sinh-vien')) ?>"><span class="material-symbols-outlined">groups</span>Danh sách sinh viên</a></div>
  <form class="teacher-filter-card progress-filter" method="get"><input type="hidden" name="page" value="gv-tien-do">
    <label><span>Sinh viên</span><select name="ma_sv" required onchange="this.form.elements['ma_dang_ky'].value='';this.form.submit()"><?php foreach($studentOptions as $o): ?><option value="<?= e($o['MA_SV']) ?>" <?= $o['MA_SV']===$a['MA_SV']?'selected':'' ?>><?= e($o['HO_TEN'].' ('.$o['MA_SV'].')') ?></option><?php endforeach; ?></select></label>
    <label><span>Hồ sơ / đợt thực tập</span><select name="ma_dang_ky"><?php foreach($p['assignments'] as $o): ?><option value="<?= e($o['MA_DANG_KY']) ?>" <?= $o['MA_DANG_KY']===$a['MA_DANG_KY']?'selected':'' ?>><?= e($o['TEN_DOT'].' · '.$o['MA_DANG_KY']) ?></option><?php endforeach; ?></select></label>
    <button class="teacher-btn primary" type="submit">Xem tiến trình</button>
  </form>
  <div class="teacher-progress-hero"><div><span class="teacher-eyebrow">SINH VIÊN ĐANG THEO DÕI</span><h2><?= e($a['HO_TEN']) ?></h2><p><?= e($a['MA_SV']) ?> · <?= e($a['LOP']) ?> · <?= e($a['TEN_NGANH'] ?? '—') ?></p></div><span class="teacher-status primary"><?= e($labels[$a['TRANG_THAI']] ?? $a['TRANG_THAI']) ?></span></div>
  <div class="teacher-progress-cards">
    <article><span>Doanh nghiệp</span><strong><?= e($a['TEN_DN'] ?? 'Chưa có') ?></strong><small><?= e($a['TEN_VI_TRI'] ?? 'Chưa xác định vị trí') ?></small></article>
    <article><span>Đợt thực tập</span><strong><?= e($a['TEN_DOT']) ?></strong><small><?= e($a['HOC_KY']) ?></small></article>
    <article><span>Thời gian theo lịch</span><strong><?= e(date('d/m/Y',strtotime($a['NGAY_BAT_DAU']))) ?> – <?= e(date('d/m/Y',strtotime($a['NGAY_KET_THUC']))) ?></strong><small>Khoảng thời gian kế hoạch, không phải phần trăm hoàn thành</small></article>
    <article><span>Hoạt động ghi nhận</span><strong><?= count($p['logs']) ?> nhật ký · <?= count($p['reports']) ?> báo cáo</strong><small><?= count($p['evaluations']) ?> đánh giá</small></article>
  </div>
  <div class="teacher-detail-grid progress-grid">
    <article class="teacher-section-card"><div class="teacher-card-heading"><div><h3>Dòng thời gian thực tế</h3><p>Các sự kiện lấy trực tiếp từ dữ liệu nghiệp vụ. Nhật ký gắn với mã sinh viên nên không thể quy riêng vào một đợt.</p></div></div>
      <?php if(!$p['timeline']): ?><div class="teacher-empty compact"><span class="material-symbols-outlined">event_busy</span><strong>Chưa có sự kiện</strong><p>Chưa có đăng ký, nhật ký, báo cáo hoặc đánh giá để hiển thị.</p></div><?php else: ?><div class="teacher-timeline"><?php foreach($p['timeline'] as $event): ?><div class="teacher-timeline-item"><span class="teacher-timeline-dot"></span><time><?= e(date('d/m/Y',strtotime($event['date']))) ?></time><div><strong><?= e($event['title']) ?></strong><p><?= nl2br(e($event['description'])) ?></p><small>Nguồn: <?= e($event['source']) ?><?= !empty($event['status'])?' · '.e($event['status']):'' ?></small></div></div><?php endforeach; ?></div><?php endif; ?>
    </article>
    <article class="teacher-section-card"><div class="teacher-card-heading"><div><h3>Tình trạng hoạt động</h3><p>Số lượng thực tế, không quy đổi thành % tiến độ</p></div></div>
      <div class="teacher-metric-line"><span>Nhật ký đã ghi nhận</span><strong><?= count($p['logs']) ?></strong></div>
      <?php foreach($logCounts as $k=>$v): ?><div class="teacher-metric-line sub"><span><?= e($k) ?></span><strong><?= $v ?></strong></div><?php endforeach; ?>
      <div class="teacher-metric-line"><span>Báo cáo đã nộp</span><strong><?= count($p['reports']) ?></strong></div>
      <?php foreach($p['reports'] as $r): ?><div class="teacher-metric-line sub"><span><?= e($r['TIEU_DE']) ?></span><strong><?= e($r['TRANG_THAI']) ?></strong></div><?php endforeach; ?>
      <div class="teacher-metric-line"><span>Đánh giá</span><strong><?= count($p['evaluations']) ?></strong></div>
    </article>
    <article class="teacher-section-card full"><div class="teacher-card-heading"><div><h3>Cập nhật mới nhất</h3><p>Nội dung nhật ký và báo cáo mới được lưu</p></div></div>
      <?php if(!$p['latest']): ?><p class="teacher-muted">Chưa có cập nhật mới.</p><?php else: foreach($p['latest'] as $item): ?><div class="teacher-activity-row"><time><?= e(date('d/m/Y H:i',strtotime($item['date']))) ?></time><div><strong><?= e($item['title']) ?> · <?= e($item['status']) ?></strong><p><?= nl2br(e($item['content'])) ?></p></div></div><?php endforeach; endif; ?>
    </article>
  </div>
  <div class="teacher-bottom-actions"><a class="teacher-btn secondary" href="<?= e(route_url('gv-chi-tiet-sinh-vien')) ?>&amp;id=<?= rawurlencode($a['MA_SV']) ?>">Xem hồ sơ sinh viên</a><a class="teacher-btn secondary" href="<?= e(route_url('gv-sinh-vien')) ?>">Quay lại danh sách</a></div>
</section>

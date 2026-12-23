<?php
declare(strict_types=1);
$assignment = is_array($assignment ?? null) ? $assignment : [];
$reports = is_array($assignment['BAO_CAO'] ?? null) ? $assignment['BAO_CAO'] : [];
$timeline = is_array($timeline ?? null) ? $timeline : [];
$statusLabels = ['DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Đã hoàn thành'];
$reportLabels = ['DA_NOP'=>'Đã nộp','DANG_CHAM'=>'Đang chấm','DA_CHAM'=>'Đã chấm','YEU_CAU_NOP_LAI'=>'Yêu cầu nộp lại'];
$fmt = static function($v, bool $time=false): string { if (!$v) return '—'; try { return (new DateTimeImmutable((string)$v))->format($time?'d/m/Y H:i':'d/m/Y'); } catch(Throwable) { return '—'; } };
$backUrl = route_url('dn-ho-so-ung-tuyen') . '&status=' . rawurlencode((string)$assignment['TRANG_THAI_DANG_KY']);
$start = $fmt($assignment['NGAY_BAT_DAU']); $end = $fmt($assignment['NGAY_KET_THUC']);
?>
<section class="ein-page">
  <div class="ein-breadcrumb"><a href="<?=e($backUrl)?>">Hồ sơ thực tập sinh</a><span>›</span><a href="<?=e(route_url('dn-chi-tiet-thuc-tap-sinh').'&ma_dang_ky='.rawurlencode($assignment['MA_DANG_KY']))?>">Chi tiết thực tập sinh</a><span>›</span><b>Theo dõi thực tập</b></div>
  <header class="ein-heading">
    <div>
      <a class="ein-back" href="<?=e($backUrl)?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại danh sách thực tập sinh</a>
      <div class="ein-title-row"><h2>Theo dõi thực tập sinh</h2><span class="ein-badge"><?=e($statusLabels[$assignment['TRANG_THAI_DANG_KY']] ?? $assignment['TRANG_THAI_DANG_KY'])?></span></div>
      <p class="ein-subtitle"><?=e($assignment['HO_TEN'])?> (<?=e($assignment['MA_SV'])?>) · <?=e($assignment['TEN_DOT'] ?? 'Chưa xác định đợt')?> · <?=$start?> – <?=$end?></p>
    </div>
    <a class="er-btn" href="<?=e(route_url('dn-chi-tiet-thuc-tap-sinh').'&ma_dang_ky='.rawurlencode($assignment['MA_DANG_KY']).'#ein-tab-reports')?>"><span class="material-symbols-outlined">description</span> Xem báo cáo thực tập</a>
  </header>

  <section class="ein-summary-grid" aria-label="Tổng quan thực tập">
    <article class="ein-summary"><span>Đợt thực tập</span><b><?=e($assignment['TEN_DOT'] ?? '—')?></b><small><?=e($start)?> – <?=e($end)?></small></article>
    <article class="ein-summary"><span>Trạng thái hồ sơ</span><b><?=e($statusLabels[$assignment['TRANG_THAI_DANG_KY']] ?? $assignment['TRANG_THAI_DANG_KY'])?></b><small>Trạng thái trong DANG_KY_THUC_TAP</small></article>
    <article class="ein-summary"><span>Báo cáo đã ghi nhận</span><strong><?=count($reports)?></strong><small>Bản ghi thuộc đăng ký này</small></article>
    <article class="ein-summary"><span>Báo cáo chưa nộp</span><strong>Chưa xác định</strong><small>Database không có danh mục báo cáo bắt buộc</small></article>
  </section>

  <div class="ein-progress-layout">
    <section class="ein-card">
      <div class="ein-card-title"><span class="material-symbols-outlined">monitoring</span><div><h3>Tổng quan báo cáo</h3><p>Thống kê các báo cáo thực tế đã được lưu.</p></div></div>
      <div class="ein-report-count"><strong><?=count($reports)?></strong><span>báo cáo đã ghi nhận</span></div>
      <div class="ein-progress-track" aria-label="Không thể tính phần trăm hoàn thành"><div style="width:0%"></div></div>
      <p class="ein-note">Không hiển thị phần trăm hoàn thành vì database chưa có số lượng hoặc danh mục báo cáo cần nộp. Mẫu số không thể suy ra từ số báo cáo đã nộp.</p>
      <?php if (!$reports): ?><div class="ein-empty compact"><span class="material-symbols-outlined">folder_open</span><b>Chưa có báo cáo</b><p>Chưa có bản ghi báo cáo cho đăng ký thực tập này.</p></div>
      <?php else: ?><div class="ein-progress-reports"><?php foreach($reports as $report): ?><article class="ein-progress-report"><div><b><?=e($report['TIEU_DE'])?></b><small><?=e($fmt($report['NGAY_NOP'],true))?></small></div><span class="ein-badge"><?=e($reportLabels[$report['TRANG_THAI']] ?? $report['TRANG_THAI'])?></span><a href="<?=e(route_url('dn-chi-tiet-thuc-tap-sinh').'&ma_dang_ky='.rawurlencode($assignment['MA_DANG_KY']).'&tab=reports')?>">Chi tiết</a></article><?php endforeach; ?></div><?php endif; ?>
    </section>

    <section class="ein-card">
      <div class="ein-card-title"><span class="material-symbols-outlined">timeline</span><div><h3>Dòng thời gian thực tập</h3><p>Các mốc có thể xác minh từ hồ sơ và dữ liệu liên quan.</p></div></div>
      <?php if (!$timeline): ?><div class="ein-empty"><span class="material-symbols-outlined">event_busy</span><b>Chưa có mốc thời gian</b><p>Chưa có dữ liệu ngày tháng phù hợp để hiển thị.</p></div>
      <?php else: ?><ol class="ein-timeline"><?php foreach($timeline as $event): $isFuture = strtotime((string)$event['date']) > strtotime(date('Y-m-d 23:59:59')); ?><li class="<?= $isFuture?'is-planned':'' ?>"><span class="ein-timeline-dot"><span class="material-symbols-outlined"><?= $isFuture?'schedule':($event['type']==='evaluation'?'grading':($event['type']==='report'?'description':'check_circle')) ?></span></span><div><b><?=e($event['title'])?></b><p><?=e($event['description'])?></p><small><?=e($fmt($event['date'],strlen((string)$event['date'])>10))?><?=$isFuture?' · Dự kiến theo dữ liệu đợt':''?></small></div></li><?php endforeach; ?></ol><?php endif; ?>
      <p class="ein-note">Nhật ký thực tập không được đưa vào dòng thời gian này vì NHAT_KY_THUC_TAP chỉ gắn MA_SV, không gắn MA_DANG_KY; không thể xác định chắc chắn nhật ký thuộc đợt thực tập đang xem.</p>
    </section>
  </div>
</section>

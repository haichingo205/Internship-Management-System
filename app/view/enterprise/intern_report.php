<?php
declare(strict_types=1);
$report = is_array($report ?? null) ? $report : [];
$evaluations = is_array($evaluations ?? null) ? $evaluations : [];
$fmt = static function($v, bool $time=false): string { if (!$v) return '—'; try { return (new DateTimeImmutable((string)$v))->format($time?'d/m/Y H:i':'d/m/Y'); } catch(Throwable) { return '—'; } };
$statusLabels = ['DA_NOP'=>'Đã nộp','DANG_CHAM'=>'Đang chấm','DA_CHAM'=>'Đã chấm','YEU_CAU_NOP_LAI'=>'Yêu cầu nộp lại'];
$internLabels = ['DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Đã hoàn thành'];
$backUrl = route_url('dn-chi-tiet-thuc-tap-sinh').'&ma_dang_ky='.rawurlencode((string)$report['MA_DANG_KY']).'&tab=reports';
$viewFileUrl = route_url('dn-xem-bao-cao-thuc-tap').'&ma_bc='.rawurlencode((string)$report['MA_BC']);
$downloadUrl = $viewFileUrl.'&download=1';
?>
<section class="ein-page ere-page">
  <div class="ein-breadcrumb"><a href="<?=e($backUrl)?>">Chi tiết thực tập sinh</a><span>›</span><b>Báo cáo thực tập</b></div>
  <header class="ein-heading">
    <div>
      <a class="ein-back" href="<?=e($backUrl)?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại hồ sơ thực tập sinh</a>
      <div class="ein-title-row"><h2>Báo cáo thực tập sinh</h2><span class="ein-badge"><?=e($statusLabels[$report['TRANG_THAI']] ?? $report['TRANG_THAI'])?></span></div>
      <p class="ein-subtitle"><?=e($report['HO_TEN'])?> · <?=e($report['MA_SV'])?> · <?=e($internLabels[$report['TRANG_THAI_THUC_TAP']] ?? $report['TRANG_THAI_THUC_TAP'])?></p>
    </div>
    <div class="ein-actions">
      <?php if (!empty($report['FILE_AVAILABLE'])): ?>
        <a class="er-btn secondary" href="<?=e($viewFileUrl)?>" target="_blank" rel="noopener"><span class="material-symbols-outlined">visibility</span> Xem tệp</a>
        <a class="er-btn" href="<?=e($downloadUrl)?>"><span class="material-symbols-outlined">download</span> Tải tệp</a>
      <?php endif; ?>
      <a class="er-btn secondary" href="<?=e(route_url('dn-danh-gia-thuc-tap').'&ma_bc='.rawurlencode((string)$report['MA_BC']))?>"><span class="material-symbols-outlined">fact_check</span> Xem đánh giá</a>
    </div>
  </header>

  <div class="ere-grid">
    <main class="ere-main">
      <section class="ein-panel">
        <div class="ein-panel-heading"><div><h3>Thông tin báo cáo</h3><p>Thông tin được ghi nhận từ hệ thống.</p></div></div>
        <div class="ere-info-grid">
          <div><span>Mã báo cáo</span><b><?=e($report['MA_BC'])?></b></div>
          <div><span>Ngày nộp</span><b><?=e($fmt($report['NGAY_NOP'],true))?></b></div>
          <div><span>Loại / tiêu đề</span><b><?=e($report['TIEU_DE'])?></b></div>
          <div><span>Trạng thái báo cáo</span><b><?=e($statusLabels[$report['TRANG_THAI']] ?? $report['TRANG_THAI'])?></b></div>
          <div><span>Đợt thực tập</span><b><?=e($report['TEN_DOT'] ?? '—')?></b></div>
          <div><span>Thời gian thực tập</span><b><?=e($fmt($report['NGAY_BAT_DAU']))?> – <?=e($fmt($report['NGAY_KET_THUC']))?></b></div>
        </div>
      </section>
      <section class="ein-panel">
        <div class="ein-panel-heading"><div><h3>Nội dung báo cáo</h3><p><?=e($report['TIEU_DE'])?></p></div></div>
        <div class="ere-report-content"><?=nl2br(e($report['NOI_DUNG']))?></div>
      </section>
      <section class="ein-panel">
        <div class="ein-panel-heading"><div><h3>Tệp đính kèm</h3><p><?=e($report['FILE_DINH_KEM'] ? basename(str_replace('\\','/',$report['FILE_DINH_KEM'])) : 'Không có tệp đính kèm')?></p></div></div>
        <?php if (!empty($report['FILE_AVAILABLE'])): ?>
          <?php if (strtolower(pathinfo((string)$report['FILE_DINH_KEM'], PATHINFO_EXTENSION)) === 'pdf'): ?>
            <div class="ere-pdf-wrap"><iframe title="Xem trước báo cáo PDF" src="<?=e($viewFileUrl)?>"></iframe></div>
          <?php else: ?>
            <div class="ere-file-empty"><span class="material-symbols-outlined">description</span><b>Tệp DOCX sẵn sàng</b><span>Định dạng Word không hỗ trợ xem trước trực tiếp. Sử dụng nút Tải tệp để mở tài liệu.</span><a class="er-btn" href="<?=e($downloadUrl)?>">Tải tài liệu</a></div>
          <?php endif; ?>
        <?php elseif (!empty($report['FILE_DINH_KEM'])): ?>
          <div class="ere-file-empty"><span class="material-symbols-outlined">warning</span><b>Không thể truy cập tệp đính kèm</b><span>Tệp không tồn tại hoặc đường dẫn không nằm trong vùng lưu trữ được phép.</span></div>
        <?php else: ?>
          <div class="ere-file-empty"><span class="material-symbols-outlined">attach_file</span><b>Báo cáo không có tệp đính kèm</b></div>
        <?php endif; ?>
      </section>
    </main>
    <aside class="ere-side">
      <section class="ein-panel"><div class="ein-panel-heading"><div><h3>Thông tin sinh viên</h3></div></div>
        <div class="ere-student"><div class="ere-avatar"><span class="material-symbols-outlined">person</span></div><div><b><?=e($report['HO_TEN'])?></b><span><?=e($report['MA_SV'])?></span></div></div>
        <div class="ere-side-lines"><div><span>Lớp</span><b><?=e($report['LOP'])?></b></div><div><span>Khóa</span><b><?=e($report['KHOA_HOC'])?></b></div><div><span>Email</span><b><?=e($report['EMAIL'])?></b></div><div><span>Trạng thái thực tập</span><b><?=e($internLabels[$report['TRANG_THAI_THUC_TAP']] ?? $report['TRANG_THAI_THUC_TAP'])?></b></div></div>
      </section>
      <section class="ein-panel"><div class="ein-panel-heading"><div><h3>Đánh giá liên quan</h3><p><?=count($evaluations)?> đánh giá được ghi nhận</p></div></div>
        <?php if ($evaluations): foreach ($evaluations as $ev): ?>
          <div class="ere-evaluation-mini"><div><b><?=e($ev['MA_DG'])?></b><span><?=e($fmt($ev['NGAY_DANH_GIA']))?></span></div><strong><?=e(number_format((float)$ev['DIEM'],2))?>/10</strong><small><?=e($ev['TRANG_THAI'])?></small></div>
        <?php endforeach; else: ?><p class="ere-muted">Chưa có đánh giá nào được ghi nhận cho báo cáo này.</p><?php endif; ?>
        <a class="ere-text-link" href="<?=e(route_url('dn-danh-gia-thuc-tap').'&ma_bc='.rawurlencode((string)$report['MA_BC']))?>">Mở trang đánh giá <span>→</span></a>
      </section>
    </aside>
  </div>
</section>

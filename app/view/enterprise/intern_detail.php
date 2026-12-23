<?php
declare(strict_types=1);
$assignment = is_array($assignment ?? null) ? $assignment : [];
$reports = is_array($assignment['BAO_CAO'] ?? null) ? $assignment['BAO_CAO'] : [];
$evaluations = is_array($assignment['DANH_GIA'] ?? null) ? $assignment['DANH_GIA'] : [];
$statusLabels = ['DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Đã hoàn thành'];
$reportLabels = ['DA_NOP'=>'Đã nộp','DANG_CHAM'=>'Đang chấm','DA_CHAM'=>'Đã chấm','YEU_CAU_NOP_LAI'=>'Yêu cầu nộp lại'];
$evaluationLabels = ['DA_CONG_BO'=>'Đã công bố','CHO_DUYET'=>'Chờ duyệt'];
$fmt = static function($v, bool $time=false): string { if (!$v) return '—'; try { return (new DateTimeImmutable((string)$v))->format($time?'d/m/Y H:i':'d/m/Y'); } catch(Throwable) { return '—'; } };
$backUrl = route_url('dn-ho-so-ung-tuyen') . '&status=' . rawurlencode((string)$assignment['TRANG_THAI_DANG_KY']);
?>
<script defer src="<?=e(asset('js/enterprise-internship.js'))?>"></script>
<section class="ein-page">
  <div class="ein-breadcrumb"><a href="<?=e($backUrl)?>">Hồ sơ thực tập sinh</a><span>›</span><b>Chi tiết thực tập sinh</b></div>
  <header class="ein-heading">
    <div>
      <a class="ein-back" href="<?=e($backUrl)?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại danh sách thực tập sinh</a>
      <div class="ein-title-row"><h2><?=e($assignment['HO_TEN'])?></h2><span class="ein-badge <?=e('status-'.strtolower($assignment['TRANG_THAI_DANG_KY']))?>"><?=e($statusLabels[$assignment['TRANG_THAI_DANG_KY']] ?? $assignment['TRANG_THAI_DANG_KY'])?></span></div>
      <p class="ein-subtitle"><?=e($assignment['MA_SV'])?> · <?=e($assignment['LOP'])?> · <?=e($assignment['TEN_NGANH'] ?? 'Chưa có thông tin ngành')?> · <?=e($assignment['TEN_DOT'] ?? 'Chưa xác định đợt')?></p>
    </div>
    <div class="ein-actions">
      <a class="er-btn" href="<?=e(route_url('dn-theo-doi-thuc-tap').'&ma_dang_ky='.rawurlencode($assignment['MA_DANG_KY']))?>"><span class="material-symbols-outlined">track_changes</span> Theo dõi thực tập</a>
      <a class="er-btn secondary" href="#ein-tab-reports" data-open-tab="reports"><span class="material-symbols-outlined">description</span> Xem báo cáo</a>
    </div>
  </header>

  <nav class="ein-tabs" role="tablist" aria-label="Thông tin thực tập sinh">
    <button type="button" class="is-active" role="tab" aria-selected="true" data-intern-tab="student">Thông tin sinh viên</button>
    <button type="button" role="tab" aria-selected="false" data-intern-tab="internship">Thông tin thực tập</button>
    <button type="button" role="tab" aria-selected="false" data-intern-tab="reports">Báo cáo thực tập <span><?=count($reports)?></span></button>
    <button type="button" role="tab" aria-selected="false" data-intern-tab="evaluations">Kết quả đánh giá <span><?=count($evaluations)?></span></button>
  </nav>

  <section class="ein-tab-panel is-active" role="tabpanel" data-intern-panel="student">
    <div class="ein-card"><div class="ein-card-title"><span class="material-symbols-outlined">person</span><div><h3>Thông tin sinh viên</h3><p>Thông tin hồ sơ được lưu trong hệ thống.</p></div></div>
      <dl class="ein-info-grid">
        <div><dt>Mã sinh viên</dt><dd><?=e($assignment['MA_SV'])?></dd></div>
        <div><dt>Họ và tên</dt><dd><?=e($assignment['HO_TEN'])?></dd></div>
        <div><dt>Lớp</dt><dd><?=e($assignment['LOP'])?></dd></div>
        <div><dt>Ngành</dt><dd><?=e($assignment['TEN_NGANH'] ?? '—')?></dd></div>
        <div><dt>Email</dt><dd><?=e($assignment['EMAIL'])?></dd></div>
        <div><dt>Số điện thoại</dt><dd><?=e($assignment['SDT'])?></dd></div>
        <div><dt>Khóa học</dt><dd><?=e($assignment['KHOA_HOC'])?></dd></div>
        <div><dt>Ngày sinh</dt><dd><?=e($fmt($assignment['NGAY_SINH']))?></dd></div>
      </dl>
    </div>
  </section>

  <section class="ein-tab-panel" role="tabpanel" data-intern-panel="internship" hidden>
    <div class="ein-card"><div class="ein-card-title"><span class="material-symbols-outlined">work_history</span><div><h3>Thông tin đăng ký thực tập</h3><p>Quan hệ được xác minh từ đăng ký, tin tuyển dụng và doanh nghiệp.</p></div></div>
      <dl class="ein-info-grid">
        <div><dt>Mã đăng ký</dt><dd><?=e($assignment['MA_DANG_KY'])?></dd></div>
        <div><dt>Đợt thực tập</dt><dd><?=e($assignment['TEN_DOT'] ?? '—')?></dd></div>
        <div><dt>Học kỳ</dt><dd><?=e($assignment['HOC_KY'] ?? '—')?></dd></div>
        <div><dt>Doanh nghiệp</dt><dd><?=e($assignment['TEN_DN'])?></dd></div>
        <div><dt>Tin tuyển dụng</dt><dd><?=e($assignment['TEN_TIN'])?></dd></div>
        <div><dt>Vị trí</dt><dd><?=e($assignment['TEN_VI_TRI'] ?? '—')?></dd></div>
        <div><dt>Ngày đăng ký</dt><dd><?=e($fmt($assignment['NGAY_DANG_KY'],true))?></dd></div>
        <div><dt>Ngày duyệt tiếp nhận</dt><dd><?=e($fmt($assignment['NGAY_DUYET'],true))?></dd></div>
        <div><dt>Thời gian đợt thực tập</dt><dd><?=e($fmt($assignment['NGAY_BAT_DAU']))?> – <?=e($fmt($assignment['NGAY_KET_THUC']))?></dd></div>
        <div><dt>Trạng thái đăng ký / thực tập</dt><dd><span class="ein-badge"><?=e($statusLabels[$assignment['TRANG_THAI_DANG_KY']] ?? $assignment['TRANG_THAI_DANG_KY'])?></span></dd></div>
      </dl>
      <p class="ein-note">Trạng thái hiển thị là trạng thái của hồ sơ đăng ký thực tập theo database. Hệ thống hiện không có cột trạng thái thực tập độc lập.</p>
    </div>
  </section>

  <section class="ein-tab-panel" role="tabpanel" data-intern-panel="reports" id="ein-tab-reports" hidden>
    <div class="ein-card"><div class="ein-card-title"><span class="material-symbols-outlined">description</span><div><h3>Danh sách báo cáo thực tập</h3><p><?=count($reports)?> báo cáo đã được ghi nhận trong hồ sơ này.</p></div></div>
      <?php if (!$reports): ?><div class="ein-empty"><span class="material-symbols-outlined">folder_open</span><b>Chưa có báo cáo thực tập</b><p>Chưa tìm thấy bản ghi trong BAO_CAO_THUC_TAP cho đăng ký này.</p></div>
      <?php else: ?><div class="ein-report-list"><?php foreach($reports as $report): ?><article class="ein-report">
        <div class="ein-report-main"><span class="material-symbols-outlined">article</span><div><b><?=e($report['TIEU_DE'])?></b><p>Nộp lúc <?=e($fmt($report['NGAY_NOP'],true))?> · Mã báo cáo <?=e($report['MA_BC'])?></p></div></div>
        <div class="ein-report-actions"><span class="ein-badge"><?=e($reportLabels[$report['TRANG_THAI']] ?? $report['TRANG_THAI'])?></span>
          <a class="er-link" href="<?=e(route_url('dn-bao-cao-thuc-tap').'&ma_bc='.rawurlencode($report['MA_BC']))?>">Chi tiết báo cáo</a>
          <a class="er-link" href="<?=e(route_url('dn-danh-gia-thuc-tap').'&ma_bc='.rawurlencode($report['MA_BC']))?>">Xem đánh giá</a>
          <?php if (!empty($report['FILE_AVAILABLE'])): ?><a class="er-link" href="<?=e(route_url('dn-xem-bao-cao-thuc-tap').'&ma_bc='.rawurlencode($report['MA_BC']))?>">Xem / tải tệp</a><?php elseif (!empty($report['FILE_DINH_KEM'])): ?><span class="ein-muted">Tệp không tồn tại hoặc đường dẫn không được phép truy cập</span><?php else: ?><span class="ein-muted">Không có tệp đính kèm</span><?php endif; ?>
        </div>
      </article><?php endforeach; ?></div><?php endif; ?>
      <p class="ein-note">Database không lưu danh mục báo cáo bắt buộc hoặc hạn nộp riêng, nên trang chỉ liệt kê báo cáo đã được nộp; không suy diễn báo cáo chưa nộp.</p>
    </div>
  </section>

  <section class="ein-tab-panel" role="tabpanel" data-intern-panel="evaluations" hidden>
    <div class="ein-card"><div class="ein-card-title"><span class="material-symbols-outlined">grading</span><div><h3>Kết quả đánh giá</h3><p>Đánh giá liên kết với báo cáo thông qua MA_BC.</p></div></div>
      <?php if (!$evaluations): ?><div class="ein-empty"><span class="material-symbols-outlined">rate_review</span><b>Chưa có kết quả đánh giá</b><p>Thực tập sinh chưa có bản ghi đánh giá trong phạm vi hồ sơ này.</p></div>
      <?php else: ?><div class="ein-evaluation-list"><?php foreach($evaluations as $evaluation): ?><article class="ein-evaluation">
        <div class="ein-evaluation-head"><div><b><?=e($evaluation['TEN_BAO_CAO'])?></b><p><?=e($evaluation['TEN_GIANG_VIEN'] ?? $evaluation['MA_GV'])?> · <?=e($fmt($evaluation['NGAY_DANH_GIA']))?></p></div><span class="ein-score"><?=e(number_format((float)$evaluation['DIEM'],2))?>/10</span></div>
        <p><?=nl2br(e($evaluation['NHAN_XET']))?></p><span class="ein-badge"><?=e($evaluationLabels[$evaluation['TRANG_THAI']] ?? $evaluation['TRANG_THAI'])?></span>
      </article><?php endforeach; ?></div><?php endif; ?>
    </div>
  </section>
</section>

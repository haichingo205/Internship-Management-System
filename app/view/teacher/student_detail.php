<?php
declare(strict_types=1);
$d=$detail; $s=$d['student'];
$statusLabels=['CHO_DUYET'=>'Chờ duyệt','DA_DUYET'=>'Đã duyệt','TU_CHOI'=>'Từ chối','DA_PHONG_VAN'=>'Đã phỏng vấn','DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Hoàn thành','DA_NOP'=>'Đã nộp','CHO_CHAM_DIEM'=>'Chờ chấm điểm','DA_CONG_BO'=>'Đã công bố','DANG_CHAM'=>'Đang chấm','DA_CHAM'=>'Đã chấm','YEU_CAU_NOP_LAI'=>'Yêu cầu nộp lại'];
$statusClass=static fn($v)=>match($v){'HOAN_THANH','DA_DUYET','DA_CONG_BO'=>'success','DANG_THUC_TAP','DA_TIEP_NHAN'=>'primary','CHO_DUYET','CHO_CHAM_DIEM','DA_NOP'=>'warning','TU_CHOI'=>'danger',default=>'muted'};
$fmtDate=static fn($v)=>$v ? date('d/m/Y',strtotime((string)$v)) : '—';
$fmtDateTime=static fn($v)=>$v ? date('d/m/Y H:i',strtotime((string)$v)) : '—';
$latest=$d['assignments'][0] ?? null;
$logPg=$d['log_pagination']; $reportPg=$d['report_pagination'];
$makePageUrl=static function(string $param,int $page) use($s):string {
    return route_url('gv-chi-tiet-sinh-vien').'&id='.rawurlencode((string)$s['MA_SV']).'&'.$param.'='.$page;
};
$initial=static function(string $name):string {
    return function_exists('mb_substr') ? mb_substr($name,0,1,'UTF-8') : substr($name,0,1);
};
?>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-student-pages.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/lecturer-student-detail.css')) ?>">
<section class="teacher-page teacher-detail-page">
  <div class="teacher-backline"><a href="<?= e(route_url('gv-sinh-vien')) ?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại danh sách sinh viên</a></div>

  <header class="student-detail-hero">
    <div class="student-detail-avatar"><?= e($initial((string)$s['HO_TEN'])) ?></div>
    <div class="student-detail-identity">
      <span class="teacher-eyebrow">HỒ SƠ SINH VIÊN</span>
      <h2><?= e($s['HO_TEN']) ?></h2>
      <div class="student-detail-meta"><span>Mã SV: <?= e($s['MA_SV']) ?></span><span><?= e($s['LOP']) ?></span><span><?= e($s['TEN_NGANH'] ?? 'Chưa cập nhật ngành') ?></span></div>
      <?php if($latest): ?><span class="teacher-status <?= e($statusClass($latest['TRANG_THAI'])) ?>"><?= e($statusLabels[$latest['TRANG_THAI']] ?? $latest['TRANG_THAI']) ?></span><?php else: ?><span class="teacher-status muted">Chưa có trạng thái thực tập</span><?php endif; ?>
    </div>
    <div class="student-detail-actions">
      <?php if($latest): ?><a class="teacher-btn primary" href="<?= e(route_url('gv-tien-do')) ?>&amp;ma_sv=<?= rawurlencode($s['MA_SV']) ?>&amp;ma_dang_ky=<?= rawurlencode($latest['MA_DANG_KY']) ?>"><span class="material-symbols-outlined">timeline</span>Theo dõi tiến trình</a><?php endif; ?>
      <a class="teacher-btn secondary" href="#diary" data-detail-tab-link="diary"><span class="material-symbols-outlined">book</span>Xem nhật ký</a>
    </div>
  </header>

  <nav class="student-detail-tabs" aria-label="Các mục hồ sơ" role="tablist">
    <button type="button" class="student-detail-tab is-active" id="tab-personal" role="tab" aria-selected="true" aria-controls="panel-personal" data-detail-tab="personal">Thông tin cá nhân</button>
    <button type="button" class="student-detail-tab" id="tab-internship" role="tab" aria-selected="false" aria-controls="panel-internship" data-detail-tab="internship">Hồ sơ thực tập</button>
    <button type="button" class="student-detail-tab" id="tab-cv" role="tab" aria-selected="false" aria-controls="panel-cv" data-detail-tab="cv">CV & hồ sơ</button>
    <button type="button" class="student-detail-tab" id="tab-progress" role="tab" aria-selected="false" aria-controls="panel-progress" data-detail-tab="progress">Tiến độ</button>
    <button type="button" class="student-detail-tab" id="tab-diary" role="tab" aria-selected="false" aria-controls="panel-diary" data-detail-tab="diary">Nhật ký</button>
    <button type="button" class="student-detail-tab" id="tab-reports" role="tab" aria-selected="false" aria-controls="panel-reports" data-detail-tab="reports">Báo cáo</button>
    <button type="button" class="student-detail-tab" id="tab-eval" role="tab" aria-selected="false" aria-controls="panel-evaluations" data-detail-tab="evaluations">Đánh giá</button>
  </nav>

  <div class="student-detail-panels">
    <section class="student-detail-panel is-active" id="panel-personal" role="tabpanel" aria-labelledby="tab-personal" data-detail-panel="personal">
      <article class="teacher-section-card">
        <div class="teacher-card-heading"><div><h3>Thông tin sinh viên</h3><p>Thông tin cá nhân được lưu trong hồ sơ sinh viên</p></div><span class="material-symbols-outlined student-section-icon">badge</span></div>
        <dl class="student-personal-grid">
          <?php foreach(['MA_SV'=>'Mã sinh viên','HO_TEN'=>'Họ và tên','NGAY_SINH'=>'Ngày sinh','GIOI_TINH'=>'Giới tính','LOP'=>'Lớp','KHOA_HOC'=>'Khóa học','EMAIL'=>'Email','SDT'=>'Số điện thoại','DIA_CHI'=>'Địa chỉ','TEN_NGANH'=>'Ngành học'] as $key=>$label): ?>
          <div class="student-personal-item"><dt><?= e($label) ?></dt><dd><?= e($key==='NGAY_SINH'?$fmtDate($s[$key]??null):(($s[$key]??'')!==''?$s[$key]:'—')) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </article>
      <article class="teacher-section-card student-related-summary">
        <div class="teacher-card-heading"><div><h3>Thông tin thực tập liên quan</h3><p><?= count($d['assignments']) ?> hồ sơ đăng ký thuộc phạm vi hướng dẫn của giảng viên</p></div></div>
        <?php if(!$d['assignments']): ?><p class="teacher-muted">Chưa có hồ sơ thực tập được phân công.</p><?php else: $a=$latest; ?>
        <div class="student-summary-grid">
          <div><span>Đợt thực tập gần nhất</span><strong><?= e($a['TEN_DOT']) ?></strong></div>
          <div><span>Mã đăng ký</span><strong class="text-link"><?= e($a['MA_DANG_KY']) ?></strong></div>
          <div><span>Giảng viên hướng dẫn</span><strong><?= e($a['TEN_GIANG_VIEN'] ?? '—') ?></strong></div>
          <div><span>Doanh nghiệp</span><strong><?= e($a['TEN_DN'] ?? '—') ?></strong></div>
          <div><span>Vị trí thực tập</span><strong><?= e($a['TEN_VI_TRI'] ?? '—') ?></strong></div>
          <div><span>CV đính kèm</span><strong><?= $d['cvs'] ? e($d['cvs'][0]['TEN_FILE_GOC']) : (!empty($d['resume']['FILE_CV'])?e(basename((string)$d['resume']['FILE_CV'])):'Chưa cập nhật') ?></strong></div>
        </div>
        <?php endif; ?>
      </article>
    </section>

    <section class="student-detail-panel" id="panel-internship" role="tabpanel" aria-labelledby="tab-internship" data-detail-panel="internship" hidden>
      <article class="teacher-section-card">
        <div class="teacher-card-heading"><div><h3>Danh sách hồ sơ thực tập</h3><p>Hiển thị riêng từng đăng ký, không gộp dữ liệu giữa các đợt</p></div><span class="teacher-count"><?= count($d['assignments']) ?> hồ sơ</span></div>
        <?php if(!$d['assignments']): ?><div class="teacher-empty compact"><span class="material-symbols-outlined">assignment_late</span><strong>Chưa có hồ sơ được phân công</strong><p>Sinh viên hiện chưa có đăng ký thuộc phạm vi quản lý của bạn.</p></div><?php else: foreach($d['assignments'] as $a): ?>
        <div class="student-assignment-detail">
          <div class="student-assignment-title"><div><span class="teacher-eyebrow"><?= e($a['MA_DANG_KY']) ?></span><h4><?= e($a['TEN_DOT']) ?></h4></div><span class="teacher-status <?= e($statusClass($a['TRANG_THAI'])) ?>"><?= e($statusLabels[$a['TRANG_THAI']] ?? $a['TRANG_THAI']) ?></span></div>
          <dl class="student-assignment-grid">
            <div><dt>Năm học</dt><dd><?= e($a['TEN_NAM_HOC'] ?? '—') ?></dd></div><div><dt>Học kỳ</dt><dd><?= e($a['HOC_KY'] ?? '—') ?></dd></div>
            <div><dt>Ngày bắt đầu</dt><dd><?= e($fmtDate($a['NGAY_BAT_DAU'] ?? null)) ?></dd></div><div><dt>Ngày kết thúc</dt><dd><?= e($fmtDate($a['NGAY_KET_THUC'] ?? null)) ?></dd></div>
            <div><dt>Doanh nghiệp</dt><dd><?= e($a['TEN_DN'] ?? '—') ?></dd></div><div><dt>Vị trí</dt><dd><?= e($a['TEN_VI_TRI'] ?? '—') ?></dd></div>
            <div><dt>Ngày đăng ký</dt><dd><?= e($fmtDateTime($a['NGAY_DANG_KY'] ?? null)) ?></dd></div><div><dt>Ngày duyệt</dt><dd><?= e($fmtDateTime($a['NGAY_DUYET'] ?? null)) ?></dd></div>
            <div><dt>Giảng viên hướng dẫn</dt><dd><?= e($a['TEN_GIANG_VIEN'] ?? '—') ?></dd></div><div><dt>Ghi chú</dt><dd><?= e($a['GHI_CHU'] ?: '—') ?></dd></div>
          </dl>
          <a class="teacher-inline-link" href="<?= e(route_url('gv-tien-do')) ?>&amp;ma_sv=<?= rawurlencode($s['MA_SV']) ?>&amp;ma_dang_ky=<?= rawurlencode($a['MA_DANG_KY']) ?>">Theo dõi tiến trình của đăng ký này <span aria-hidden="true">→</span></a>
        </div>
        <?php endforeach; endif; ?>
      </article>
    </section>

    <section class="student-detail-panel" id="panel-cv" role="tabpanel" aria-labelledby="tab-cv" data-detail-panel="cv" hidden>
      <article class="teacher-section-card">
        <div class="teacher-card-heading"><div><h3>Hồ sơ đăng ký & CV sinh viên</h3><p>Thông tin lấy từ bảng SO_YEU_LY_LICH và danh sách CV nếu bảng CV_SINH_VIEN tồn tại</p></div></div>
        <?php if(!empty($d['resume'])): ?>
        <div class="student-resume-grid">
          <?php foreach(['MUC_TIEU'=>'Mục tiêu nghề nghiệp','HOC_VAN'=>'Học vấn','KY_NANG'=>'Kỹ năng','KINH_NGHIEM'=>'Kinh nghiệm','SO_THICH'=>'Sở thích'] as $key=>$label): ?>
          <div class="student-resume-field"><h4><?= e($label) ?></h4><p><?= ($d['resume'][$key]??'')!=='' ? nl2br(e($d['resume'][$key])) : 'Chưa cập nhật thông tin.' ?></p></div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><p class="teacher-muted">Sinh viên chưa tạo hồ sơ sơ yếu lý lịch.</p><?php endif; ?>
        <div class="student-file-section">
          <h4>File CV</h4>
          <?php if($d['cvs']): foreach($d['cvs'] as $cv): ?>
          <div class="teacher-file-row"><span class="material-symbols-outlined">picture_as_pdf</span><div><strong><?= e($cv['TEN_FILE_GOC']) ?></strong><small><?= e($cv['LOAI_CV']) ?> · <?= number_format(((int)$cv['DUNG_LUONG'])/1048576,2) ?> MB · <?= e($fmtDate($cv['CREATED_AT']??null)) ?><?= $cv['LA_MAC_DINH']?' · CV mặc định':'' ?></small></div><a href="<?= e(route_url('gv-tai-tep')) ?>&amp;type=cv&amp;id=<?= rawurlencode($cv['MA_CV']) ?>" target="_blank" rel="noopener">Xem / tải CV</a></div>
          <?php endforeach; elseif(!empty($d['resume']['FILE_CV'])): ?>
          <div class="student-legacy-file"><span class="material-symbols-outlined">info</span><p>Hồ sơ có lưu tham chiếu CV cũ: <strong><?= e(basename((string)$d['resume']['FILE_CV'])) ?></strong>. Hệ thống chưa xác minh được vị trí lưu file này nên không cung cấp liên kết tải.</p></div>
          <?php else: ?><p class="teacher-muted">Sinh viên chưa cập nhật CV.</p><?php endif; ?>
        </div>
      </article>
    </section>

    <section class="student-detail-panel" id="panel-progress" role="tabpanel" aria-labelledby="tab-progress" data-detail-panel="progress" hidden>
      <div class="student-progress-stat-grid">
        <article><span class="material-symbols-outlined">assignment</span><small>Hồ sơ được phân công</small><strong><?= count($d['assignments']) ?></strong></article>
        <article><span class="material-symbols-outlined">menu_book</span><small>Nhật ký đã ghi nhận</small><strong><?= (int)$d['counts']['logs'] ?></strong></article>
        <article><span class="material-symbols-outlined">description</span><small>Báo cáo đã nộp</small><strong><?= (int)$d['counts']['reports'] ?></strong></article>
        <article><span class="material-symbols-outlined">grading</span><small>Đánh giá của bạn</small><strong><?= (int)$d['counts']['evaluations'] ?></strong></article>
      </div>
      <article class="teacher-section-card">
        <div class="teacher-card-heading"><div><h3>Tình trạng thực tập theo dữ liệu hiện có</h3><p>Thống kê số lượng bản ghi, không quy đổi thành phần trăm hoàn thành</p></div></div>
        <?php if(!$d['assignments']): ?><p class="teacher-muted">Chưa có dữ liệu đăng ký thực tập.</p><?php else: foreach($d['assignments'] as $a): ?>
        <div class="student-progress-assignment"><div><strong><?= e($a['TEN_DOT']) ?></strong><span><?= e($a['MA_DANG_KY']) ?> · <?= e($a['TEN_DN']??'Chưa có doanh nghiệp') ?></span></div><span class="teacher-status <?= e($statusClass($a['TRANG_THAI'])) ?>"><?= e($statusLabels[$a['TRANG_THAI']]??$a['TRANG_THAI']) ?></span><small>Thời gian theo lịch: <?= e($fmtDate($a['NGAY_BAT_DAU'])) ?> – <?= e($fmtDate($a['NGAY_KET_THUC'])) ?></small></div>
        <?php endforeach; endif; ?>
        <div class="student-progress-link"><a class="teacher-inline-link" href="<?= e(route_url('gv-tien-do')) ?>&amp;ma_sv=<?= rawurlencode($s['MA_SV']) ?>">Mở trang Theo dõi tiến trình thực tập →</a></div>
      </article>
    </section>

    <section class="student-detail-panel" id="panel-diary" role="tabpanel" aria-labelledby="tab-diary" data-detail-panel="diary" hidden>
      <article class="teacher-section-card">
        <div class="teacher-card-heading"><div><h3>Nhật ký thực tập đã ghi nhận</h3><p><?= (int)$logPg['total'] ?> bản ghi · Nhật ký liên kết theo mã sinh viên, không xác định riêng theo đợt thực tập trong database hiện tại</p></div><span class="teacher-count"><?= (int)$logPg['total'] ?> nhật ký</span></div>
        <?php if(!$d['logs']): ?><div class="teacher-empty compact"><span class="material-symbols-outlined">menu_book</span><strong>Chưa có nhật ký thực tập</strong><p>Chưa có bản ghi nhật ký của sinh viên này.</p></div><?php else: foreach($d['logs'] as $log): ?>
        <article class="student-diary-entry"><div class="student-diary-date"><strong><?= e(date('d',strtotime($log['NGAY']))) ?></strong><span><?= e(date('m/Y',strtotime($log['NGAY']))) ?></span></div><div class="student-diary-content"><div class="student-diary-heading"><strong><?= e($log['TIEN_DO']) ?></strong><span class="teacher-status <?= e($statusClass($log['TRANG_THAI_DUYET'])) ?>"><?= e($statusLabels[$log['TRANG_THAI_DUYET']]??$log['TRANG_THAI_DUYET']) ?></span></div><p><?= nl2br(e($log['NOI_DUNG'])) ?></p><small>Cập nhật: <?= e($fmtDateTime($log['UPDATED_AT']??$log['CREATED_AT'])) ?></small></div></article>
        <?php endforeach; ?>
        <?php if($logPg['pages']>1): ?><div class="teacher-pagination"><span>Trang <?= (int)$logPg['page'] ?>/<?= (int)$logPg['pages'] ?></span><div><?php if($logPg['page']>1): ?><a href="<?= e($makePageUrl('p_nk',$logPg['page']-1)) ?>#diary" data-detail-page-link="diary">‹ Trước</a><?php endif; ?><?php if($logPg['page']<$logPg['pages']): ?><a href="<?= e($makePageUrl('p_nk',$logPg['page']+1)) ?>#diary" data-detail-page-link="diary">Tiếp ›</a><?php endif; ?></div></div><?php endif; endif; ?>
      </article>
    </section>

    <section class="student-detail-panel" id="panel-reports" role="tabpanel" aria-labelledby="tab-reports" data-detail-panel="reports" hidden>
      <article class="teacher-section-card">
        <div class="teacher-card-heading"><div><h3>Báo cáo thực tập đã nộp</h3><p><?= (int)$reportPg['total'] ?> báo cáo thuộc các đăng ký được phân công</p></div><span class="teacher-count"><?= (int)$reportPg['total'] ?> báo cáo</span></div>
        <?php if(!$d['reports']): ?><div class="teacher-empty compact"><span class="material-symbols-outlined">description</span><strong>Chưa có báo cáo</strong><p>Sinh viên chưa nộp báo cáo thuộc các hồ sơ bạn hướng dẫn.</p></div><?php else: foreach($d['reports'] as $r): ?>
        <article class="student-report-entry"><div class="student-report-icon"><span class="material-symbols-outlined">description</span></div><div class="student-report-content"><div class="student-report-heading"><strong><?= e($r['TIEU_DE']) ?></strong><span class="teacher-status <?= e($statusClass($r['TRANG_THAI'])) ?>"><?= e($statusLabels[$r['TRANG_THAI']]??$r['TRANG_THAI']) ?></span></div><p><?= e($r['MA_BC']) ?> · <?= e($r['MA_DANG_KY']) ?> · <?= e($r['TEN_DOT']) ?> · Nộp <?= e($fmtDateTime($r['NGAY_NOP'])) ?></p><details><summary>Xem nội dung báo cáo</summary><div><?= nl2br(e($r['NOI_DUNG'])) ?></div></details></div>
          <?php if(!empty($r['FILE_DINH_KEM'])): ?><a class="student-file-link" href="<?= e(route_url('gv-tai-tep')) ?>&amp;type=report&amp;id=<?= rawurlencode($r['MA_BC']) ?>" target="_blank" rel="noopener">Xem file</a><?php endif; ?>
        </article>
        <?php endforeach; ?>
        <?php if($reportPg['pages']>1): ?><div class="teacher-pagination"><span>Trang <?= (int)$reportPg['page'] ?>/<?= (int)$reportPg['pages'] ?></span><div><?php if($reportPg['page']>1): ?><a href="<?= e($makePageUrl('p_bc',$reportPg['page']-1)) ?>#reports" data-detail-page-link="reports">‹ Trước</a><?php endif; ?><?php if($reportPg['page']<$reportPg['pages']): ?><a href="<?= e($makePageUrl('p_bc',$reportPg['page']+1)) ?>#reports" data-detail-page-link="reports">Tiếp ›</a><?php endif; ?></div></div><?php endif; endif; ?>
      </article>
    </section>

    <section class="student-detail-panel" id="panel-evaluations" role="tabpanel" aria-labelledby="tab-eval" data-detail-panel="evaluations" hidden>
      <article class="teacher-section-card">
        <div class="teacher-card-heading"><div><h3>Kết quả đánh giá thực tập</h3><p>Chỉ hiển thị đánh giá do giảng viên hiện tại ghi nhận trên báo cáo thuộc đăng ký được phân công</p></div><span class="teacher-count"><?= count($d['evaluations']) ?> đánh giá</span></div>
        <?php if(!$d['evaluations']): ?><div class="teacher-empty compact"><span class="material-symbols-outlined">grading</span><strong>Chưa có kết quả đánh giá</strong><p>Chưa có đánh giá phù hợp hoặc điểm chưa được lưu trong hệ thống.</p></div><?php else: foreach($d['evaluations'] as $ev): ?>
        <article class="student-evaluation-entry"><div class="student-evaluation-top"><div><strong><?= e($ev['TIEU_DE']) ?></strong><small><?= e($ev['MA_DG']) ?> · <?= e($ev['MA_BC']) ?> · <?= e($fmtDate($ev['NGAY_DANH_GIA'])) ?></small></div><strong class="student-evaluation-score"><?= e(number_format((float)$ev['DIEM'],2)) ?><small>/ 10</small></strong></div><span class="teacher-status <?= e($statusClass($ev['TRANG_THAI'])) ?>"><?= e($statusLabels[$ev['TRANG_THAI']]??$ev['TRANG_THAI']) ?></span><p><?= nl2br(e($ev['NHAN_XET'])) ?></p></article>
        <?php endforeach; endif; ?>
      </article>
    </section>
  </div>
</section>
<script src="<?= e(asset('js/lecturer-student-detail.js')) ?>" defer></script>

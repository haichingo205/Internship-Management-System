<?php
declare(strict_types=1);

/** @var array $assignments */
/** @var array $demo */
$student = $demo['student'] ?? [];
$formatDate = static function ($value): string {
    if ($value === null || $value === '') {
        return 'Chưa cập nhật';
    }
    try {
        return (new DateTimeImmutable((string) $value))->format('d/m/Y');
    } catch (Throwable) {
        return 'Chưa cập nhật';
    }
};
$display = static fn ($value): string => ($value === null || trim((string) $value) === '')
    ? 'Chưa cập nhật'
    : (string) $value;
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-information.css')) ?>">

<section class="internship-info-page">
  <header class="ii-page-heading">
    <div>
      <div class="ii-eyebrow">THỰC TẬP / HỒ SƠ CỦA BẠN</div>
      <h1>Thông tin thực tập</h1>
      <p>Thông tin đợt thực tập đã được nhà trường ghi nhận tiếp nhận chính thức.</p>
    </div>
    <div class="ii-student-chip">
      <span class="material-symbols-outlined" aria-hidden="true">school</span>
      <span><strong><?= e($student['name'] ?? 'Sinh viên') ?></strong><small><?= e($student['code'] ?? '') ?></small></span>
    </div>
  </header>

  <?php if ($assignments === []): ?>
    <section class="ii-empty-state">
      <div class="ii-empty-icon"><span class="material-symbols-outlined" aria-hidden="true">assignment_late</span></div>
      <h2>Bạn chưa có thông tin thực tập được xác nhận</h2>
      <p>Trang này chỉ hiển thị hồ sơ có trạng thái <strong>Đã tiếp nhận</strong>, <strong>Đang thực tập</strong> hoặc <strong>Hoàn thành</strong>. Đăng ký mới, đã duyệt hoặc đã phỏng vấn chưa được xem là tiếp nhận chính thức.</p>
      <a class="ii-button ii-button-secondary" href="<?= e(route_url('theo-doi-dang-ky')) ?>">Xem trạng thái đăng ký <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
    </section>
  <?php else: ?>
    <?php foreach ($assignments as $index => $assignment): ?>
      <?php
        $status = (string) ($assignment['TRANG_THAI'] ?? '');
        $statusLabel = StudentInternshipInformation::statusLabel($status);
        $statusClass = StudentInternshipInformation::statusClass($status);
      ?>
      <article class="ii-assignment">
        <div class="ii-hero">
          <div class="ii-hero-main">
            <div class="ii-status <?= e($statusClass) ?>">
              <span class="material-symbols-outlined" aria-hidden="true"><?= $status === 'HOAN_THANH' ? 'task_alt' : 'verified' ?></span>
              <?= e($statusLabel) ?>
            </div>
            <h2><?= e($display($assignment['TEN_DOT'] ?? null)) ?></h2>
            <p><?= e($display($assignment['TEN_DN'] ?? null)) ?> <span class="ii-dot">•</span> <?= e($display($assignment['TEN_VI_TRI'] ?? null)) ?></p>
            <div class="ii-period-line">
              <span class="material-symbols-outlined" aria-hidden="true">calendar_month</span>
              <?= e($formatDate($assignment['NGAY_BAT_DAU'] ?? null)) ?> – <?= e($formatDate($assignment['NGAY_KET_THUC'] ?? null)) ?>
              <?php if (!empty($assignment['HOC_KY']) || !empty($assignment['TEN_NAM_HOC'])): ?>
                <span class="ii-dot">•</span><?= e(trim((string) ($assignment['HOC_KY'] ?? '') . ' ' . (string) ($assignment['TEN_NAM_HOC'] ?? ''))) ?>
              <?php endif; ?>
            </div>
          </div>
          <a class="ii-button ii-button-primary" href="<?= e(route_url('tien-do-thuc-tap')) ?>">
            Xem tiến độ thực tập <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
          </a>
        </div>

        <div class="ii-grid">
          <section class="ii-card ii-assignment-details">
            <div class="ii-card-heading"><span class="ii-card-icon"><span class="material-symbols-outlined" aria-hidden="true">business_center</span></span><div><h3>Thông tin phân công chi tiết</h3><p>Thông tin được lấy từ hồ sơ đăng ký và đợt thực tập.</p></div></div>
            <dl class="ii-detail-grid">
              <div><dt>Đợt thực tập</dt><dd><?= e($display($assignment['TEN_DOT'] ?? null)) ?></dd></div>
              <div><dt>Đơn vị tiếp nhận</dt><dd><?= e($display($assignment['TEN_DN'] ?? null)) ?></dd></div>
              <div><dt>Vị trí thực tập</dt><dd><?= e($display($assignment['TEN_VI_TRI'] ?? null)) ?></dd></div>
              <div><dt>Mã hồ sơ đăng ký</dt><dd class="ii-mono"><?= e($display($assignment['MA_DANG_KY'] ?? null)) ?></dd></div>
              <div><dt>Ngày bắt đầu</dt><dd><?= e($formatDate($assignment['NGAY_BAT_DAU'] ?? null)) ?></dd></div>
              <div><dt>Ngày kết thúc</dt><dd><?= e($formatDate($assignment['NGAY_KET_THUC'] ?? null)) ?></dd></div>
              <div class="ii-detail-wide"><dt>Địa chỉ doanh nghiệp trong hồ sơ</dt><dd><?= e($display($assignment['DIA_CHI_DOANH_NGHIEP'] ?? null)) ?></dd><small>Database hiện lưu địa chỉ doanh nghiệp, chưa có trường địa điểm làm việc riêng cho từng sinh viên.</small></div>
            </dl>
          </section>

          <section class="ii-card">
            <div class="ii-card-heading"><span class="ii-card-icon ii-icon-purple"><span class="material-symbols-outlined" aria-hidden="true">rule</span></span><div><h3>Yêu cầu thực tập</h3><p>Yêu cầu được lưu theo tin tuyển dụng của hồ sơ này.</p></div></div>
            <?php if (!empty($assignment['YEU_CAU'])): ?>
              <ul class="ii-requirements">
                <?php foreach ($assignment['YEU_CAU'] as $requirement): ?>
                  <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span><span><?= e($requirement) ?></span></li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="ii-muted-box">Tin tuyển dụng này chưa có yêu cầu thực tập được lưu trong database.</p>
            <?php endif; ?>
            <p class="ii-note">Hệ thống hiện chưa có bảng quy định chung của nhà trường hoặc quy định riêng theo từng sinh viên; không hiển thị thời lượng, số giờ hay hạn nộp báo cáo khi chưa có nguồn dữ liệu.</p>
          </section>

          <section class="ii-card">
            <div class="ii-card-heading"><span class="ii-card-icon ii-icon-blue"><span class="material-symbols-outlined" aria-hidden="true">school</span></span><div><h3>Giảng viên hướng dẫn</h3><p>Thông tin theo mã giảng viên được lưu trong hồ sơ đăng ký.</p></div></div>
            <?php if (!empty($assignment['TEN_GIANG_VIEN'])): ?>
              <div class="ii-contact-name"><?= e($assignment['TEN_GIANG_VIEN']) ?></div>
              <div class="ii-contact-subtitle"><?= e($display($assignment['HOC_VI_GIANG_VIEN'] ?? null)) ?> <span class="ii-dot">•</span> <?= e($display($assignment['TEN_NGANH'] ?? null)) ?></div>
              <?php if (!empty($assignment['EMAIL_GIANG_VIEN'])): ?><a class="ii-contact-link" href="mailto:<?= e($assignment['EMAIL_GIANG_VIEN']) ?>"><span class="material-symbols-outlined" aria-hidden="true">mail</span><?= e($assignment['EMAIL_GIANG_VIEN']) ?></a><?php endif; ?>
              <?php if (!empty($assignment['SDT_GIANG_VIEN'])): ?><a class="ii-contact-link" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $assignment['SDT_GIANG_VIEN'])) ?>"><span class="material-symbols-outlined" aria-hidden="true">call</span><?= e($assignment['SDT_GIANG_VIEN']) ?></a><?php endif; ?>
            <?php else: ?>
              <p class="ii-muted-box">Hồ sơ này chưa được gán giảng viên hướng dẫn.</p>
            <?php endif; ?>
          </section>

          <section class="ii-card">
            <div class="ii-card-heading"><span class="ii-card-icon ii-icon-orange"><span class="material-symbols-outlined" aria-hidden="true">support_agent</span></span><div><h3>Đầu mối liên hệ doanh nghiệp</h3><p>Thông tin liên hệ chung theo hồ sơ doanh nghiệp.</p></div></div>
            <?php if (!empty($assignment['TEN_DN'])): ?>
              <div class="ii-contact-name"><?= e($display($assignment['TEN_DN'])) ?></div>
              <?php if (!empty($assignment['NGUOI_LIEN_HE'])): ?><div class="ii-contact-subtitle">Người liên hệ ghi trong hồ sơ: <?= e($assignment['NGUOI_LIEN_HE']) ?></div><?php endif; ?>
              <?php if (!empty($assignment['EMAIL_DOANH_NGHIEP'])): ?><a class="ii-contact-link" href="mailto:<?= e($assignment['EMAIL_DOANH_NGHIEP']) ?>"><span class="material-symbols-outlined" aria-hidden="true">mail</span><?= e($assignment['EMAIL_DOANH_NGHIEP']) ?></a><?php endif; ?>
              <?php if (!empty($assignment['SDT_DOANH_NGHIEP'])): ?><a class="ii-contact-link" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $assignment['SDT_DOANH_NGHIEP'])) ?>"><span class="material-symbols-outlined" aria-hidden="true">call</span><?= e($assignment['SDT_DOANH_NGHIEP']) ?></a><?php endif; ?>
              <p class="ii-note">Database chưa lưu chức vụ, email hoặc số điện thoại riêng của người liên hệ; email và số điện thoại trên là thông tin chung của doanh nghiệp.</p>
            <?php else: ?>
              <p class="ii-muted-box">Thông tin doanh nghiệp chưa được cập nhật.</p>
            <?php endif; ?>
          </section>
        </div>
        <div class="ii-footer-meta">Mã hồ sơ: <strong><?= e($assignment['MA_DANG_KY']) ?></strong><span>•</span> Thông tin được truy xuất từ hồ sơ của sinh viên đang đăng nhập.</div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>

  <section class="ii-support-notice">
    <span class="material-symbols-outlined" aria-hidden="true">info</span>
    <div><strong>Thông tin hỗ trợ của khoa</strong><p>Database hiện tại chưa có bảng lưu văn phòng khoa/đơn vị hỗ trợ, địa chỉ phòng làm việc hoặc email hỗ trợ riêng. Vui lòng xem thông báo chính thức của nhà trường để sử dụng đúng thông tin liên hệ.</p></div>
  </section>
</section>

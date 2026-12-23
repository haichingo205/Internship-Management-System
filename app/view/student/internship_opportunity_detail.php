<?php
declare(strict_types=1);

require_once APP_PATH . '/data/student_internship_opportunities.php';

$item = is_array($opportunity ?? null) ? $opportunity : [];
$companyName = trim((string) ($item['TEN_DN'] ?? ''));
$initials = 'DN';
if ($companyName !== '') {
    $words = preg_split('/\s+/u', $companyName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $first = array_slice($words, 0, 2);
    $initials = function_exists('mb_strtoupper')
        ? mb_strtoupper(implode('', array_map(static fn(string $word): string => mb_substr($word, 0, 1, 'UTF-8'), $first)), 'UTF-8')
        : strtoupper(implode('', array_map(static fn(string $word): string => substr($word, 0, 1), $first)));
}
$websiteUrl = '';
if (!empty($item['WEBSITE']) && filter_var((string) $item['WEBSITE'], FILTER_VALIDATE_URL)) {
    $scheme = strtolower((string) parse_url((string) $item['WEBSITE'], PHP_URL_SCHEME));
    if (in_array($scheme, ['http', 'https'], true)) {
        $websiteUrl = (string) $item['WEBSITE'];
    }
}
$email = trim((string) ($item['EMAIL_DN'] ?? ''));
$emailIsValid = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL);
$phone = trim((string) ($item['SDT_DN'] ?? ''));
$phoneIsValid = $phone !== '' && preg_match('/^[0-9+().\-\s]{6,20}$/', $phone) === 1;
$fmtDate = static fn($value): string => !empty($value) ? date('d/m/Y', strtotime((string) $value)) : 'Chưa cập nhật';
$applyUrl = route_url('dang-ky-thuc-tap')
    . '&ma_dot=' . rawurlencode((string) ($item['MA_DOT'] ?? ''))
    . '&ma_tin=' . rawurlencode((string) ($item['MA_TIN'] ?? ''));
$isRegistered = !empty($item['MA_DANG_KY']);
$canApply = !empty($item['CO_THE_UNG_TUYEN']);
$badgeClass = $isRegistered
    ? 'bg-info-container text-on-info-container'
    : ($canApply ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container');
$registrationStatus = $isRegistered
    ? StudentInternshipOpportunities::registrationStatusLabel((string) ($item['TRANG_THAI_DANG_KY'] ?? ''))
    : (string) ($item['TRANG_THAI_HIEN_THI'] ?? 'Chưa xác định');
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-opportunity-detail.css')) ?>">

<div class="opportunity-detail-page flex flex-col gap-lg">
  <div class="flex flex-wrap items-center justify-between gap-sm">
    <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>" class="inline-flex items-center gap-xs text-primary font-label text-label-md hover:underline">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      Quay lại danh sách cơ hội
    </a>
    <div class="inline-flex items-center gap-xs text-label-sm text-text-muted">
      <span>Mã tin: <strong class="font-semibold text-on-surface"><?= e($item['MA_TIN'] ?? '') ?></strong></span>
      <button type="button" class="opportunity-detail-copy inline-flex items-center gap-xxs text-primary hover:underline" data-copy-job-code="<?= e($item['MA_TIN'] ?? '') ?>" aria-label="Sao chép mã tin tuyển dụng">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">content_copy</span>
        <span data-copy-label>Sao chép</span>
      </button>
    </div>
  </div>

  <section class="opportunity-detail-hero bg-surface border border-border rounded-lg p-lg lg:p-xl flex flex-col gap-lg">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-lg">
      <div class="flex items-start gap-md min-w-0">
        <div class="opportunity-detail-avatar w-14 h-14 rounded-lg bg-primary-container text-on-primary-container flex items-center justify-center font-headline text-headline-md shrink-0" aria-hidden="true"><?= e($initials) ?></div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-xs mb-xs">
            <span class="inline-flex items-center rounded-pill px-sm py-xxs font-label text-label-sm <?= e($badgeClass) ?>"><?= e($registrationStatus) ?></span>
            <span class="font-label text-label-sm text-text-muted">Mã tin: <?= e($item['MA_TIN'] ?? '') ?></span>
          </div>
          <h2 class="font-headline text-headline-lg text-on-surface"><?= e($item['TIEU_DE'] ?? '') ?></h2>
          <p class="font-body text-body-md text-text-muted mt-xs">
            <strong class="font-semibold text-on-surface"><?= e($companyName !== '' ? $companyName : 'Doanh nghiệp') ?></strong>
            <?php if (!empty($item['DIA_CHI'])): ?> <span aria-hidden="true">·</span> <?= e($item['DIA_CHI']) ?><?php endif; ?>
          </p>
        </div>
      </div>
      <div class="opportunity-detail-hero-stats grid grid-cols-2 sm:grid-cols-3 gap-sm p-md rounded-md bg-surface-secondary border border-divider shrink-0">
        <div>
          <p class="font-label text-label-sm text-text-muted">Số lượng</p>
          <p class="font-body text-body-strong text-on-surface mt-xxs"><?= e($item['SO_LUONG'] ?? '—') ?> vị trí</p>
        </div>
        <div>
          <p class="font-label text-label-sm text-text-muted">Hạn nộp</p>
          <p class="font-body text-body-strong <?= $canApply ? 'text-on-surface' : 'text-error' ?> mt-xxs"><?= e($fmtDate($item['HAN_NOP'] ?? null)) ?></p>
        </div>
        <div class="col-span-2 sm:col-span-1">
          <p class="font-label text-label-sm text-text-muted">Ngày đăng</p>
          <p class="font-body text-body-strong text-on-surface mt-xxs"><?= e($fmtDate($item['NGAY_DANG'] ?? null)) ?></p>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-sm border-t border-divider pt-lg">
      <div class="flex items-start gap-sm">
        <span class="material-symbols-outlined text-primary text-[20px]" aria-hidden="true">work_outline</span>
        <div><p class="font-label text-label-sm text-text-muted">Vị trí thực tập</p><p class="font-body text-body-strong mt-xxs"><?= e($item['TEN_VI_TRI'] ?? 'Chưa cập nhật') ?></p></div>
      </div>
      <div class="flex items-start gap-sm">
        <span class="material-symbols-outlined text-primary text-[20px]" aria-hidden="true">school</span>
        <div><p class="font-label text-label-sm text-text-muted">Ngành</p><p class="font-body text-body-strong mt-xxs"><?= e($item['TEN_NGANH'] ?? 'Chưa cập nhật') ?></p></div>
      </div>
      <div class="flex items-start gap-sm">
        <span class="material-symbols-outlined text-primary text-[20px]" aria-hidden="true">business</span>
        <div><p class="font-label text-label-sm text-text-muted">Lĩnh vực</p><p class="font-body text-body-strong mt-xxs"><?= e($item['LINH_VUC'] ?? 'Chưa cập nhật') ?></p></div>
      </div>
    </div>
  </section>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-start">
    <div class="lg:col-span-8 flex flex-col gap-lg min-w-0">
      <section class="opportunity-detail-card bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
        <div class="flex items-center gap-sm">
          <span class="material-symbols-outlined text-primary text-[22px]" aria-hidden="true">description</span>
          <h3 class="font-headline text-headline-sm text-on-surface">Mô tả công việc &amp; Trách nhiệm</h3>
        </div>
        <?php if (trim((string) ($item['MO_TA'] ?? '')) !== ''): ?>
          <div class="opportunity-detail-prose font-body text-body-md text-on-surface whitespace-pre-line"><?= e($item['MO_TA']) ?></div>
        <?php else: ?>
          <p class="font-body text-body-md text-text-muted">Doanh nghiệp chưa cập nhật mô tả cho cơ hội này.</p>
        <?php endif; ?>
        <?php if (trim((string) ($item['MO_TA_CONG_VIEC'] ?? '')) !== ''): ?>
          <div class="pt-md border-t border-divider">
            <h4 class="font-label text-label-md text-on-surface mb-xs">Nội dung công việc của vị trí</h4>
            <div class="opportunity-detail-prose font-body text-body-md text-text-muted whitespace-pre-line"><?= e($item['MO_TA_CONG_VIEC']) ?></div>
          </div>
        <?php endif; ?>
      </section>

      <section class="opportunity-detail-card bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
        <div class="flex items-center gap-sm">
          <span class="material-symbols-outlined text-primary text-[22px]" aria-hidden="true">fact_check</span>
          <h3 class="font-headline text-headline-sm text-on-surface">Yêu cầu ứng viên</h3>
        </div>
        <?php if (!empty($item['requirements'])): ?>
          <ul class="opportunity-detail-list flex flex-col gap-sm">
            <?php foreach ($item['requirements'] as $requirement): ?>
              <li class="flex items-start gap-sm">
                <span class="material-symbols-outlined text-primary text-[18px] shrink-0 mt-0.5" aria-hidden="true">verified</span>
                <span class="font-body text-body-md text-on-surface"><?= e($requirement['NOI_DUNG_YEU_CAU'] ?? '') ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="font-body text-body-md text-text-muted">Hiện chưa có thông tin yêu cầu ứng viên.</p>
        <?php endif; ?>
      </section>
    </div>

    <aside class="lg:col-span-4 flex flex-col gap-lg min-w-0">
      <section class="opportunity-detail-card bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
        <h3 class="font-headline text-headline-sm text-on-surface">Hồ sơ doanh nghiệp</h3>
        <div class="flex items-center gap-sm">
          <div class="w-11 h-11 rounded-md bg-primary-container text-on-primary-container flex items-center justify-center font-label text-label-lg shrink-0" aria-hidden="true"><?= e($initials) ?></div>
          <p class="font-body text-body-strong text-on-surface"><?= e($companyName !== '' ? $companyName : 'Chưa cập nhật tên doanh nghiệp') ?></p>
        </div>
        <?php if (trim((string) ($item['MO_TA_DN'] ?? '')) !== ''): ?>
          <p class="font-body text-body-md text-text-muted whitespace-pre-line"><?= e($item['MO_TA_DN']) ?></p>
        <?php else: ?>
          <p class="font-caption text-caption-md text-text-muted">Doanh nghiệp chưa cập nhật phần giới thiệu.</p>
        <?php endif; ?>
        <div class="divide-y divide-divider border border-border rounded-md">
          <div class="p-md">
            <p class="font-label text-label-sm text-text-muted">Lĩnh vực</p>
            <p class="font-body text-body-strong mt-xxs"><?= e($item['LINH_VUC'] ?? 'Chưa cập nhật') ?></p>
          </div>
          <div class="p-md">
            <p class="font-label text-label-sm text-text-muted">Địa chỉ</p>
            <p class="font-body text-body-md mt-xxs"><?= e($item['DIA_CHI'] ?? 'Chưa cập nhật') ?></p>
          </div>
          <?php if ($emailIsValid): ?>
            <div class="p-md">
              <p class="font-label text-label-sm text-text-muted">Email</p>
              <a class="opportunity-detail-contact font-body text-body-md text-primary mt-xxs" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
            </div>
          <?php endif; ?>
          <?php if ($phoneIsValid): ?>
            <div class="p-md">
              <p class="font-label text-label-sm text-text-muted">Điện thoại</p>
              <a class="opportunity-detail-contact font-body text-body-md text-primary mt-xxs" href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone) ?? '') ?>"><?= e($phone) ?></a>
            </div>
          <?php endif; ?>
          <?php if ($websiteUrl !== ''): ?>
            <div class="p-md">
              <p class="font-label text-label-sm text-text-muted">Website</p>
              <a class="opportunity-detail-contact font-body text-body-md text-primary mt-xxs" href="<?= e($websiteUrl) ?>" target="_blank" rel="noopener noreferrer">Truy cập website doanh nghiệp</a>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <section class="opportunity-detail-card bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
        <div class="flex items-center gap-sm">
          <span class="material-symbols-outlined text-primary text-[22px]" aria-hidden="true">calendar_month</span>
          <h3 class="font-headline text-headline-sm text-on-surface">Thông tin đợt thực tập</h3>
        </div>
        <?php if (!empty($item['TEN_DOT'])): ?>
          <p class="font-body text-body-strong text-on-surface"><?= e($item['TEN_DOT']) ?></p>
          <div class="grid grid-cols-2 gap-sm">
            <div><p class="font-label text-label-sm text-text-muted">Học kỳ</p><p class="font-body text-body-md mt-xxs"><?= e($item['HOC_KY'] ?? '—') ?></p></div>
            <div><p class="font-label text-label-sm text-text-muted">Trạng thái</p><p class="font-body text-body-md mt-xxs"><?= e($item['TRANG_THAI_DOT'] ?? '—') ?></p></div>
            <div><p class="font-label text-label-sm text-text-muted">Bắt đầu</p><p class="font-body text-body-md mt-xxs"><?= e($fmtDate($item['NGAY_BAT_DAU'] ?? null)) ?></p></div>
            <div><p class="font-label text-label-sm text-text-muted">Kết thúc</p><p class="font-body text-body-md mt-xxs"><?= e($fmtDate($item['NGAY_KET_THUC'] ?? null)) ?></p></div>
          </div>
        <?php else: ?>
          <p class="font-body text-body-md text-text-muted">Tin tuyển dụng chưa được liên kết với đợt thực tập.</p>
        <?php endif; ?>
      </section>

      <section class="opportunity-detail-action bg-surface border border-border rounded-lg p-lg flex flex-col gap-sm">
        <h3 class="font-headline text-headline-sm text-on-surface">Đăng ký thực tập</h3>
        <?php if ($isRegistered): ?>
          <div class="rounded-md bg-info-container text-on-info-container p-md">
            <p class="font-label text-label-md">Bạn đã đăng ký cơ hội này</p>
            <p class="font-caption text-caption-md mt-xs">Mã đơn: <?= e($item['MA_DANG_KY'] ?? '') ?> · <?= e($registrationStatus) ?></p>
          </div>
          <a href="<?= e(route_url('theo-doi-dang-ky') . '&ma_dang_ky=' . rawurlencode((string) $item['MA_DANG_KY'])) ?>" class="inline-flex items-center justify-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md hover:bg-primary-focus">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span> Theo dõi đăng ký
          </a>
        <?php elseif ($canApply): ?>
          <p class="font-body text-body-md text-text-muted">Đăng ký cơ hội này trong đợt thực tập của Khoa. Hệ thống sẽ kiểm tra điều kiện ở bước tiếp theo.</p>
          <a href="<?= e($applyUrl) ?>" class="inline-flex items-center justify-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md hover:bg-primary-focus">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">how_to_reg</span> Đăng ký đợt thực tập
          </a>
        <?php else: ?>
          <div class="rounded-md bg-warning-container text-on-warning-container p-md">
            <p class="font-label text-label-md"><?= e($registrationStatus) ?></p>
            <p class="font-caption text-caption-md mt-xs"><?= e(StudentInternshipOpportunities::applyUnavailableMessage($item)) ?></p>
          </div>
          <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>" class="inline-flex items-center justify-center rounded-pill border border-border bg-surface-secondary text-on-surface px-lg py-sm font-label text-label-md hover:bg-divider">Xem cơ hội khác</a>
        <?php endif; ?>
        <p class="font-caption text-label-sm text-text-muted">Đăng ký đợt thực tập của Khoa không phải là đơn ứng tuyển trực tiếp vào doanh nghiệp.</p>
      </section>
    </aside>
  </div>
</div>

<script src="<?= e(asset('js/student-internship-opportunity-detail.js')) ?>" defer></script>

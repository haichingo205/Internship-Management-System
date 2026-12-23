<?php
declare(strict_types=1);

require_once APP_PATH . '/data/student_internship_periods.php';

$periodStatus = (string) ($period['TRANG_THAI'] ?? '');
$today = (string) ($period['NGAY_HIEN_TAI'] ?? date('Y-m-d'));
$startDate = (string) ($period['NGAY_BAT_DAU'] ?? '');
$endDate = (string) ($period['NGAY_KET_THUC'] ?? '');
$fmt = static function (?string $date): string {
    if (!$date || $date === '0000-00-00') return '—';
    $timestamp = strtotime($date);
    return $timestamp === false ? '—' : date('d/m/Y', $timestamp);
};

$phaseStatus = 'upcoming';
$phaseLabel = 'Sắp diễn ra';
if ($startDate !== '' && $endDate !== '') {
    if ($today > $endDate || $periodStatus === 'DA_KET_THUC') {
        $phaseStatus = 'completed';
        $phaseLabel = 'Đã kết thúc';
    } elseif ($today >= $startDate) {
        $phaseStatus = 'current';
        $phaseLabel = 'Đang diễn ra';
    }
}

$registrationLabels = [];
foreach (($period['registrations'] ?? []) as $row) {
    $registrationLabels[] = StudentInternshipPeriods::registrationStatusLabel((string) $row['TRANG_THAI'])
        . ' (' . (int) $row['SO_LUONG_TIN'] . ')';
}
$academic = $period['academic'] ?? [];
$totalCredits = (int) ($academic['TONG_TIN_CHI'] ?? 0);
$gpa = $academic['GPA_TICH_LUY'] ?? null;
$jobs = is_array($period['jobs'] ?? null) ? $period['jobs'] : [];
$activeJobs = array_values(array_filter($jobs, static function (array $job) use ($today, $periodStatus): bool {
    return $periodStatus === 'DANG_MO'
        && ($job['TRANG_THAI_TIN'] ?? '') === 'DANG_TUYEN'
        && !empty($job['HAN_NOP'])
        && (string) $job['HAN_NOP'] >= $today
        && $endDate >= $today;
}));
$canOpenRegistration = $periodStatus === 'DANG_MO' && $activeJobs !== [];
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-periods.css')) ?>">

<div class="flex flex-wrap items-center justify-between gap-md">
  <a href="<?= e(route_url('dot-thuc-tap')) ?>" class="inline-flex items-center gap-xs text-primary font-label text-label-md hover:underline">
    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
    Quay lại danh sách đợt thực tập
  </a>
  <span class="inline-flex items-center rounded-pill px-sm py-xxs font-label text-label-sm <?= e(StudentInternshipPeriods::statusClass($periodStatus)) ?>">
    <?= e(StudentInternshipPeriods::statusLabel($periodStatus)) ?>
  </span>
</div>

<!-- A. Period header -->
<section class="bg-surface border border-border rounded-lg p-lg sm:p-xl flex flex-col lg:flex-row lg:items-center lg:justify-between gap-lg">
  <div class="min-w-0 flex flex-col gap-xs">
    <p class="font-label text-label-sm text-primary uppercase tracking-wider break-words">
      <?= e($period['MA_DOT'] ?? '') ?> · <?= e($period['TEN_NAM_HOC'] ?? '') ?>
    </p>
    <h2 class="font-display text-headline-lg text-on-surface"><?= e($period['TEN_DOT'] ?? 'Chi tiết đợt thực tập') ?></h2>
    <p class="font-body text-body-md text-text-muted">
      <?= e($period['HOC_KY'] ?? 'Chưa có thông tin học kỳ') ?> ·
      <?= e($fmt($startDate)) ?> – <?= e($fmt($endDate)) ?>
    </p>
    <p class="font-caption text-caption-md text-text-muted">
      Mô tả riêng của đợt thực tập chưa được lưu trong cấu trúc database hiện tại.
    </p>
  </div>
  <div class="flex flex-col gap-xs shrink-0">
    <?php if ($canOpenRegistration): ?>
      <a href="<?= e(route_url('dang-ky-thuc-tap')) ?>&amp;ma_dot=<?= rawurlencode((string) $period['MA_DOT']) ?>"
         class="inline-flex items-center justify-center gap-xs rounded-pill bg-primary text-on-primary px-xl py-sm font-label text-label-lg hover:bg-primary-focus">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">how_to_reg</span>
        Đến trang đăng ký đợt này
      </a>
      <p class="font-caption text-label-sm text-text-muted">Có <?= count($activeJobs) ?> tin tuyển dụng còn nhận hồ sơ.</p>
    <?php else: ?>
      <span class="inline-flex items-center justify-center rounded-pill bg-surface-secondary border border-border px-xl py-sm font-label text-label-md text-text-muted">
        <?= $periodStatus === 'SAP_MO' ? 'Chưa mở đăng ký' : ($periodStatus === 'DANG_MO' ? 'Chưa có vị trí nhận hồ sơ' : 'Không nhận đăng ký') ?>
      </span>
    <?php endif; ?>
  </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-start">
  <div class="lg:col-span-8 flex flex-col gap-lg min-w-0">
    <!-- B. Timeline: only the official internship dates exist in current schema. -->
    <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
      <div>
        <h3 class="font-headline text-headline-sm text-on-surface">Lộ trình tổ chức đợt thực tập</h3>
        <p class="font-caption text-caption-md text-text-muted mt-xxs">Các mốc được hiển thị theo dữ liệu hiện có của đợt thực tập.</p>
      </div>
      <ol class="space-y-md">
        <li class="relative pl-xl border-l-2 <?= $phaseStatus === 'completed' ? 'border-success' : ($phaseStatus === 'current' ? 'border-primary' : 'border-border') ?> pb-sm">
          <span class="absolute -left-[9px] top-0.5 w-4 h-4 rounded-full <?= $phaseStatus === 'completed' ? 'bg-success text-white' : ($phaseStatus === 'current' ? 'bg-primary' : 'bg-surface border-2 border-border') ?> flex items-center justify-center">
            <?php if ($phaseStatus === 'completed'): ?><span class="material-symbols-outlined text-[12px]" aria-hidden="true">check</span><?php endif; ?>
          </span>
          <p class="font-label text-label-sm <?= $phaseStatus === 'current' ? 'text-primary' : 'text-text-muted' ?> tabular-nums"><?= e($fmt($startDate)) ?> – <?= e($fmt($endDate)) ?></p>
          <h4 class="font-body text-body-strong text-on-surface mt-xxs">Thời gian thực tập chính thức</h4>
          <p class="font-caption text-caption-md text-text-muted mt-xxs">Khoảng thời gian thực tập được khai báo trong hồ sơ đợt thực tập.</p>
          <span class="inline-flex mt-xs rounded-pill px-sm py-xxs font-label text-label-sm <?= $phaseStatus === 'completed' ? 'bg-success-container text-on-success-container' : ($phaseStatus === 'current' ? 'bg-info-container text-on-info-container' : 'bg-surface-secondary text-text-muted') ?>"><?= e($phaseLabel) ?></span>
        </li>
      </ol>
      <p class="rounded-md bg-surface-secondary border border-divider p-md font-caption text-caption-md text-text-muted">
        Database hiện chưa có ngày mở đăng ký, ngày xét duyệt hồ sơ hoặc ngày phân công giảng viên/doanh nghiệp; các giai đoạn này không được tự tạo từ dữ liệu mẫu.
      </p>
    </section>

    <!-- C. Eligibility -->
    <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
      <div>
        <h3 class="font-headline text-headline-sm text-on-surface">Điều kiện tham gia</h3>
        <p class="font-caption text-caption-md text-text-muted mt-xxs">Thông tin học tập của bạn được tổng hợp từ kết quả học tập đã lưu.</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-sm">
        <div class="rounded-md bg-surface-secondary p-md">
          <p class="font-label text-label-sm text-text-muted">Tín chỉ đã tích lũy</p>
          <p class="font-headline text-headline-md text-on-surface mt-xs tabular-nums"><?= number_format($totalCredits) ?></p>
        </div>
        <div class="rounded-md bg-surface-secondary p-md">
          <p class="font-label text-label-sm text-text-muted">GPA tích lũy (thang 4)</p>
          <p class="font-headline text-headline-md text-on-surface mt-xs tabular-nums"><?= $gpa !== null ? e(number_format((float) $gpa, 2)) : 'Chưa có dữ liệu' ?></p>
        </div>
      </div>
      <div class="rounded-md border border-warning-container bg-warning-container/40 p-md">
        <p class="font-label text-label-md text-on-warning-container">Chưa thể kết luận đủ điều kiện đăng ký</p>
        <p class="font-caption text-caption-md text-on-warning-container mt-xxs">Schema hiện tại chưa lưu ngưỡng tín chỉ/GPA tối thiểu và danh sách học phần bắt buộc của từng đợt. Hệ thống chỉ có thể hiển thị kết quả học tập, chưa thể đối chiếu điều kiện chính thức.</p>
      </div>
    </section>

    <!-- D. Required documents -->
    <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
      <h3 class="font-headline text-headline-sm text-on-surface">Hồ sơ cần chuẩn bị</h3>
      <div class="flex items-start gap-sm rounded-md bg-surface-secondary p-md">
        <span class="material-symbols-outlined text-[22px] text-text-muted" aria-hidden="true">info</span>
        <div class="min-w-0">
          <p class="font-label text-label-md text-on-surface">Chưa có danh mục hồ sơ được cấu hình</p>
          <p class="font-caption text-caption-md text-text-muted mt-xxs">Database hiện tại chưa có bảng lưu tên tài liệu, mô tả, mức độ bắt buộc hoặc hướng dẫn nộp theo từng đợt.</p>
          <a href="<?= e(route_url('quan-ly-cv')) ?>" class="inline-flex mt-sm text-primary font-label text-label-md hover:underline">Mở trang Quản lý CV <span class="material-symbols-outlined text-[16px] ml-xxs" aria-hidden="true">arrow_forward</span></a>
        </div>
      </div>
    </section>

    <!-- Job opportunities belong to the period and provide real application deadlines. -->
    <section class="flex flex-col gap-md">
      <div>
        <h3 class="font-headline text-headline-md text-on-surface">Tin tuyển dụng thuộc đợt</h3>
        <p class="font-caption text-caption-md text-text-muted mt-xxs">Mỗi tin tuyển dụng có trạng thái, hạn nộp và yêu cầu riêng.</p>
      </div>
      <?php if ($jobs === []): ?>
        <div class="bg-surface border border-border rounded-lg p-xl text-center">
          <span class="material-symbols-outlined text-[36px] text-text-muted" aria-hidden="true">work_off</span>
          <p class="font-label text-label-md mt-sm">Chưa có tin tuyển dụng thuộc đợt này</p>
        </div>
      <?php else: foreach ($jobs as $job): ?>
        <?php
          $jobStatus = (string) ($job['TRANG_THAI_TIN'] ?? '');
          $jobOpen = $periodStatus === 'DANG_MO' && $jobStatus === 'DANG_TUYEN'
              && !empty($job['HAN_NOP']) && (string) $job['HAN_NOP'] >= $today;
          $alreadyApplied = !empty($job['TRANG_THAI_CA_NHAN']);
        ?>
        <article class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
          <header class="flex flex-col sm:flex-row sm:items-start justify-between gap-sm">
            <div class="min-w-0">
              <p class="font-label text-label-sm text-text-muted"><?= e($job['TEN_DN'] ?? '') ?> · <?= e($job['TEN_NGANH'] ?? '') ?></p>
              <h4 class="font-headline text-headline-sm text-on-surface mt-xxs"><?= e($job['TIEU_DE'] ?? '') ?></h4>
              <p class="font-caption text-caption-md text-text-muted mt-xs"><?= e($job['TEN_VI_TRI'] ?? '') ?></p>
            </div>
            <span class="inline-flex self-start rounded-pill px-sm py-xxs text-label-sm font-label <?= $jobOpen ? 'bg-success-container text-on-success-container' : 'bg-surface-secondary text-text-muted border border-border' ?>"><?= e(StudentInternshipPeriods::jobStatusLabel($jobStatus)) ?></span>
          </header>
          <p class="font-body text-caption-md text-on-surface whitespace-pre-line"><?= e($job['MO_TA'] ?? '') ?></p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-sm rounded-md bg-surface-secondary p-md">
            <p class="font-caption text-caption-md text-text-muted">Ngày đăng: <strong class="text-on-surface"><?= e($fmt($job['NGAY_DANG'] ?? null)) ?></strong></p>
            <p class="font-caption text-caption-md text-text-muted">Hạn nộp hồ sơ: <strong class="text-on-surface"><?= e($fmt($job['HAN_NOP'] ?? null)) ?></strong></p>
          </div>
          <div>
            <h5 class="font-label text-label-md text-on-surface">Yêu cầu từ doanh nghiệp</h5>
            <?php if (trim((string) ($job['CAC_YEU_CAU'] ?? '')) !== ''): ?>
              <ul class="list-disc pl-lg mt-xs space-y-xxs font-caption text-caption-md text-on-surface">
                <?php foreach (preg_split('/\r\n|\r|\n/', (string) $job['CAC_YEU_CAU']) as $requirement): ?>
                  <?php if (trim($requirement) !== ''): ?><li><?= e($requirement) ?></li><?php endif; ?>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="font-caption text-caption-md text-text-muted mt-xs">Tin tuyển dụng chưa có yêu cầu chi tiết.</p>
            <?php endif; ?>
          </div>
          <?php if ($alreadyApplied): ?>
            <p class="rounded-md bg-info-container text-on-info-container p-sm font-caption text-caption-md">Bạn đã đăng ký vị trí này: <strong><?= e(StudentInternshipPeriods::registrationStatusLabel((string) $job['TRANG_THAI_CA_NHAN'])) ?></strong>. Hệ thống không hiển thị nút tạo đăng ký trùng.</p>
          <?php elseif ($jobOpen): ?>
            <a href="<?= e(route_url('dang-ky-thuc-tap')) ?>&amp;ma_dot=<?= rawurlencode((string) $period['MA_DOT']) ?>&amp;ma_tin=<?= rawurlencode((string) $job['MA_TIN']) ?>" class="self-start inline-flex items-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md hover:bg-primary-focus">Tiếp tục đăng ký vị trí này</a>
          <?php else: ?>
            <p class="font-caption text-caption-md text-text-muted">Vị trí hiện không nhận đăng ký mới.</p>
          <?php endif; ?>
        </article>
      <?php endforeach; endif; ?>
    </section>
  </div>

  <!-- E. Important deadlines -->
  <aside class="lg:col-span-4 flex flex-col gap-lg">
    <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
      <h3 class="font-headline text-headline-sm text-on-surface">Mốc thời hạn quan trọng</h3>
      <div class="rounded-md border border-border divide-y divide-divider">
        <div class="p-md">
          <p class="font-label text-label-md text-text-muted">Bắt đầu thực tập</p>
          <p class="font-body text-body-strong text-on-surface tabular-nums mt-xxs"><?= e($fmt($startDate)) ?></p>
        </div>
        <div class="p-md">
          <p class="font-label text-label-md text-text-muted">Kết thúc thực tập</p>
          <p class="font-body text-body-strong text-on-surface tabular-nums mt-xxs"><?= e($fmt($endDate)) ?></p>
        </div>
        <?php if ($jobs !== []): foreach ($jobs as $job): ?>
          <div class="p-md">
            <p class="font-label text-label-md text-text-muted">Hạn nộp · <?= e($job['TIEU_DE'] ?? '') ?></p>
            <p class="font-body text-body-strong <?= !empty($job['HAN_NOP']) && (string) $job['HAN_NOP'] < $today ? 'text-error' : 'text-on-surface' ?> tabular-nums mt-xxs"><?= e($fmt($job['HAN_NOP'] ?? null)) ?></p>
          </div>
        <?php endforeach; endif; ?>
      </div>
      <p class="font-caption text-caption-md text-text-muted">Hạn nộp giấy tiếp nhận và hạn nộp báo cáo cuối kỳ chưa có trường dữ liệu trong schema hiện tại.</p>
      <?php if ($canOpenRegistration): ?>
        <a href="<?= e(route_url('dang-ky-thuc-tap')) ?>&amp;ma_dot=<?= rawurlencode((string) $period['MA_DOT']) ?>" class="w-full inline-flex items-center justify-center rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-lg hover:bg-primary-focus">Đến trang đăng ký</a>
      <?php endif; ?>
    </section>
    <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-sm">
      <h3 class="font-headline text-headline-sm text-on-surface">Tình trạng đăng ký của bạn</h3>
      <p class="font-caption text-caption-md text-text-muted"><?= $registrationLabels ? e(implode(' · ', $registrationLabels)) : 'Bạn chưa có đăng ký nào trong đợt thực tập này.' ?></p>
      <a href="<?= e(route_url('theo-doi-dang-ky')) ?>" class="inline-flex items-center gap-xxs text-primary font-label text-label-md hover:underline">Theo dõi hồ sơ đăng ký <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span></a>
    </section>
  </aside>
</div>

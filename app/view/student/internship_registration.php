<?php
declare(strict_types=1);

$student = is_array($formData['student'] ?? null) ? $formData['student'] : [];
$academic = is_array($formData['academic'] ?? null) ? $formData['academic'] : [];
$cv = is_array($formData['cv'] ?? null) ? $formData['cv'] : ['available' => false];
$periods = is_array($formData['periods'] ?? null) ? $formData['periods'] : [];
$jobsByPeriod = is_array($formData['jobsByPeriod'] ?? null) ? $formData['jobsByPeriod'] : [];
$missingFields = is_array($formData['missingStudentFields'] ?? null) ? $formData['missingStudentFields'] : [];
$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$selectedPeriod = (string) ($oldInput['ma_dot'] ?? $requestedPeriod ?? '');
$selectedJob = (string) ($oldInput['ma_tin'] ?? $requestedJob ?? '');
$noteValue = (string) ($oldInput['ghi_chu'] ?? '');
$today = (string) ($periods[0]['NGAY_HIEN_TAI'] ?? date('Y-m-d'));
$fmtDate = static function (?string $date): string {
    if (!$date || $date === '0000-00-00') return '—';
    $time = strtotime($date);
    return $time === false ? '—' : date('d/m/Y', $time);
};
$periodLabel = static function (array $period): string {
    return trim((string) ($period['HOC_KY'] ?? '') . ' · ' . (string) ($period['TEN_NAM_HOC'] ?? ''), ' ·');
};
$periodOpen = static fn(array $period): bool => ($period['TRANG_THAI'] ?? '') === 'DANG_MO'
    && (string) ($period['NGAY_KET_THUC'] ?? '') >= $today;
$jobAvailable = static function (array $job, array $period) use ($today): bool {
    return ($period['TRANG_THAI'] ?? '') === 'DANG_MO'
        && ($job['TRANG_THAI_TIN'] ?? '') === 'DANG_TUYEN'
        && !empty($job['HAN_NOP'])
        && (string) $job['HAN_NOP'] >= $today
        && empty($job['MA_DANG_KY_DA_CO']);
};
if ($selectedPeriod === '' || !isset($jobsByPeriod[$selectedPeriod])) {
    foreach ($periods as $periodCandidate) {
        $code = (string) ($periodCandidate['MA_DOT'] ?? '');
        if (!empty($jobsByPeriod[$code]) && $periodOpen($periodCandidate)) {
            foreach ($jobsByPeriod[$code] as $candidateJob) {
                if ($jobAvailable($candidateJob, $periodCandidate)) {
                    $selectedPeriod = $code;
                    break 2;
                }
            }
        }
    }
}
if ($selectedJob === '' && isset($jobsByPeriod[$selectedPeriod])) {
    foreach ($jobsByPeriod[$selectedPeriod] as $candidateJob) {
        $candidatePeriod = null;
        foreach ($periods as $p) if ((string) $p['MA_DOT'] === $selectedPeriod) { $candidatePeriod = $p; break; }
        if ($candidatePeriod && $jobAvailable($candidateJob, $candidatePeriod)) {
            $selectedJob = (string) $candidateJob['MA_TIN'];
            break;
        }
    }
}
$success = is_array($registrationSuccess ?? null) ? $registrationSuccess : null;
$profileComplete = $missingFields === [];
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-registration.css')) ?>">
<script defer src="<?= e(asset('js/student-internship-registration.js')) ?>"></script>

<div class="flex flex-wrap items-center justify-between gap-sm">
  <div>
    <p class="font-caption text-label-sm text-text-muted">Thực tập <span class="mx-1">/</span> Đăng ký thực tập</p>
    <h2 class="font-display text-headline-md text-on-surface mt-1">Đăng ký tham gia đợt thực tập</h2>
    <p class="font-caption text-caption-md text-text-muted mt-1">Hoàn thành các bước để gửi đơn đăng ký vị trí thực tập lên hệ thống.</p>
  </div>
  <a href="<?= e(route_url('dot-thuc-tap')) ?>" class="inline-flex items-center gap-xs text-primary font-label text-label-md hover:underline">
    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span> Danh sách đợt thực tập
  </a>
</div>

<?php if ($flashMessage !== ''): ?>
  <div class="rounded-md border p-md <?= ($flashType ?? '') === 'success' ? 'border-success bg-success-container/40 text-on-success-container' : 'border-error bg-error-container/50 text-on-error-container' ?>" role="alert">
    <div class="flex items-start gap-sm">
      <span class="material-symbols-outlined" aria-hidden="true"><?= ($flashType ?? '') === 'success' ? 'check_circle' : 'error' ?></span>
      <p class="font-body text-body-md"><?= e($flashMessage) ?></p>
    </div>
  </div>
<?php endif; ?>

<?php if ($success): ?>
  <section class="bg-surface border border-border rounded-lg p-xl flex flex-col items-center text-center gap-md">
    <div class="w-16 h-16 rounded-full bg-success-container text-on-success-container flex items-center justify-center">
      <span class="material-symbols-outlined text-[34px]" aria-hidden="true">task_alt</span>
    </div>
    <div>
      <h3 class="font-display text-headline-md text-on-surface">Gửi đơn đăng ký thành công!</h3>
      <p class="font-body text-body-md text-text-muted mt-xs">Đơn đăng ký đã được lưu vào hệ thống và đang chờ xét duyệt.</p>
    </div>
    <div class="w-full max-w-xl rounded-md border border-border bg-surface-secondary p-md grid grid-cols-1 sm:grid-cols-3 gap-md text-left">
      <div><p class="font-label text-label-sm text-text-muted">Mã hồ sơ</p><p class="font-body text-body-strong text-primary mt-1 break-all"><?= e($success['MA_DANG_KY'] ?? '') ?></p></div>
      <div><p class="font-label text-label-sm text-text-muted">Ngày đăng ký</p><p class="font-body text-body-strong mt-1"><?= e($fmtDate(substr((string) ($success['NGAY_DANG_KY'] ?? ''), 0, 10))) ?></p></div>
      <div><p class="font-label text-label-sm text-text-muted">Trạng thái</p><p class="font-body text-body-strong mt-1">Chờ duyệt</p></div>
    </div>
    <div class="flex flex-wrap justify-center gap-sm">
      <a href="<?= e(route_url('dot-thuc-tap')) ?>" class="inline-flex items-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md hover:bg-primary-focus">Xem các đợt thực tập</a>
      <a href="<?= e(route_url('dashboard')) ?>" class="inline-flex items-center gap-xs rounded-pill border border-border bg-surface px-lg py-sm font-label text-label-md">Về Dashboard</a>
    </div>
    <p class="max-w-xl font-caption text-caption-md text-text-muted">Mục Theo dõi đăng ký hiện chưa có trang xử lý dữ liệu hoàn chỉnh trong source code, vì vậy hệ thống không điều hướng đến một trang placeholder.</p>
  </section>
<?php else: ?>

<section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
  <div class="flex flex-wrap items-center justify-between gap-sm">
    <div>
      <h3 class="font-headline text-headline-sm text-on-surface">Quy trình đăng ký</h3>
      <p class="font-caption text-caption-md text-text-muted mt-1">Bạn có thể quay lại các bước trước để thay đổi lựa chọn.</p>
    </div>
    <span id="step-progress-label" class="font-label text-label-md text-primary tabular-nums">Bước 1 / 6</span>
  </div>
  <div class="w-full h-2 rounded-pill bg-surface-secondary overflow-hidden" role="progressbar" aria-label="Tiến trình đăng ký" aria-valuemin="0" aria-valuemax="100" aria-valuenow="17">
    <div id="step-progress-bar" class="h-full rounded-pill bg-primary transition-all" style="width:17%"></div>
  </div>
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-xs" role="tablist" aria-label="Các bước đăng ký">
    <?php foreach (['Chọn đợt','Thông tin SV','Điều kiện','Nguyện vọng','Xem lại','Gửi đơn'] as $index => $label): ?>
      <button type="button" class="reg-step-btn p-xs rounded-sm border text-left font-label text-label-sm" data-reg-step="<?= $index + 1 ?>" aria-selected="<?= $index === 0 ? 'true' : 'false' ?>">
        <?= $index + 1 ?>. <?= e($label) ?>
      </button>
    <?php endforeach; ?>
  </div>
</section>

<form id="registration-form" method="post" action="<?= e(route_url('dang-ky-thuc-tap')) ?>" class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-lg" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

  <section id="reg-panel-1" class="reg-panel flex flex-col gap-md" data-profile-complete="<?= $profileComplete ? '1' : '0' ?>">
    <div>
      <h3 class="font-headline text-headline-sm">Bước 1: Chọn đợt và vị trí thực tập</h3>
      <p class="font-caption text-caption-md text-text-muted mt-1">Chỉ có thể gửi đơn vào đợt đang mở và tin tuyển dụng còn hạn nhận hồ sơ.</p>
    </div>

    <?php if (!$periods): ?>
      <div class="rounded-md border border-dashed border-border bg-surface-secondary p-lg text-center">
        <span class="material-symbols-outlined text-3xl text-text-muted">event_busy</span>
        <p class="font-body text-body-strong mt-sm">Hiện chưa có đợt thực tập nào trong hệ thống.</p>
      </div>
    <?php else: ?>
      <div class="flex flex-col gap-sm">
        <h4 class="font-label text-label-md">Chọn đợt thực tập</h4>
        <?php foreach ($periods as $period): ?>
          <?php
            $periodCode = (string) $period['MA_DOT'];
            $isOpen = $periodOpen($period);
            $periodHasJob = false;
            foreach (($jobsByPeriod[$periodCode] ?? []) as $j) if ($jobAvailable($j, $period)) { $periodHasJob = true; break; }
            $periodSelectable = $isOpen && $periodHasJob;
          ?>
          <label class="registration-period-card flex items-start gap-sm rounded-md border p-md <?= $periodCode === $selectedPeriod ? 'border-primary bg-primary-container/20' : 'border-border' ?> <?= $periodSelectable ? 'cursor-pointer' : 'opacity-75' ?>" data-period-card="<?= e($periodCode) ?>">
            <input type="radio" name="ma_dot" value="<?= e($periodCode) ?>" class="mt-1 text-primary focus:ring-primary" <?= $periodCode === $selectedPeriod ? 'checked' : '' ?> <?= !$periodSelectable ? 'disabled' : '' ?>>
            <span class="min-w-0 flex-1">
              <span class="flex flex-wrap items-center justify-between gap-xs">
                <strong class="font-body text-body-strong"><?= e($period['TEN_DOT']) ?></strong>
                <span class="rounded-pill px-sm py-xxs font-label text-label-sm <?= $isOpen ? 'bg-success-container text-on-success-container' : 'bg-surface-secondary text-text-muted' ?>"><?= e(StudentInternshipPeriods::statusLabel((string) $period['TRANG_THAI'])) ?></span>
              </span>
              <span class="block font-caption text-caption-md text-text-muted mt-1"><?= e($periodCode) ?> · <?= e($periodLabel($period)) ?></span>
              <span class="block font-caption text-caption-md text-text-muted">Thực tập: <?= e($fmtDate($period['NGAY_BAT_DAU'] ?? null)) ?> – <?= e($fmtDate($period['NGAY_KET_THUC'] ?? null)) ?></span>
              <?php if (!$periodSelectable): ?><span class="block font-caption text-label-sm text-warning mt-1"><?= $isOpen ? 'Chưa có tin tuyển dụng còn hạn trong đợt này.' : 'Đợt này không nhận đăng ký.' ?></span><?php endif; ?>
            </span>
          </label>
        <?php endforeach; ?>
      </div>

      <div class="flex flex-col gap-sm">
        <h4 class="font-label text-label-md">Chọn tin tuyển dụng / vị trí</h4>
        <p class="font-caption text-caption-md text-text-muted">Mỗi đơn đăng ký gắn với một tin tuyển dụng cụ thể.</p>
        <?php foreach ($periods as $period): ?>
          <?php $periodCode = (string) $period['MA_DOT']; ?>
          <div class="registration-job-group flex flex-col gap-sm" data-job-group="<?= e($periodCode) ?>" <?= $periodCode !== $selectedPeriod ? 'hidden' : '' ?>>
            <?php $jobs = $jobsByPeriod[$periodCode] ?? []; ?>
            <?php if (!$jobs): ?>
              <p class="rounded-md bg-surface-secondary p-md font-caption text-caption-md text-text-muted">Đợt này chưa có tin tuyển dụng.</p>
            <?php else: foreach ($jobs as $job): ?>
              <?php
                $available = $jobAvailable($job, $period);
                $already = !empty($job['MA_DANG_KY_DA_CO']);
                $jobCode = (string) $job['MA_TIN'];
              ?>
              <label class="registration-job-card flex items-start gap-sm rounded-md border p-md <?= ($jobCode === $selectedJob && $available) ? 'border-primary bg-primary-container/20' : 'border-border' ?> <?= $available ? 'cursor-pointer' : 'opacity-75' ?>">
                <input type="radio" name="ma_tin" value="<?= e($jobCode) ?>" data-job-period="<?= e($periodCode) ?>" class="mt-1 text-primary focus:ring-primary" <?= ($jobCode === $selectedJob && $available) ? 'checked' : '' ?> <?= !$available ? 'disabled' : '' ?>>
                <span class="min-w-0 flex-1">
                  <span class="block font-body text-body-strong"><?= e($job['TIEU_DE']) ?></span>
                  <span class="block font-caption text-caption-md text-text-muted mt-1"><?= e($job['TEN_DN']) ?> · <?= e($job['TEN_VI_TRI']) ?></span>
                  <span class="block font-caption text-caption-md text-text-muted">Ngành: <?= e($job['TEN_NGANH']) ?> · Hạn nộp: <?= e($fmtDate($job['HAN_NOP'] ?? null)) ?></span>
                  <?php if ($already): ?>
                    <span class="inline-flex mt-xs rounded-pill bg-info-container text-on-info-container px-sm py-xxs font-label text-label-sm">Đã đăng ký · <?= e(StudentInternshipPeriods::registrationStatusLabel((string) $job['TRANG_THAI_DA_CO'])) ?> · <?= e($job['MA_DANG_KY_DA_CO']) ?></span>
                  <?php elseif (!$available): ?>
                    <span class="inline-flex mt-xs rounded-pill bg-surface-secondary text-text-muted px-sm py-xxs font-label text-label-sm"><?= ($job['TRANG_THAI_TIN'] ?? '') !== 'DANG_TUYEN' ? e(StudentInternshipPeriods::jobStatusLabel((string) $job['TRANG_THAI_TIN'])) : 'Đã hết hạn / đợt không mở' ?></span>
                  <?php else: ?>
                    <span class="inline-flex mt-xs rounded-pill bg-success-container text-on-success-container px-sm py-xxs font-label text-label-sm">Đang nhận hồ sơ</span>
                  <?php endif; ?>
                </span>
              </label>
            <?php endforeach; endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <p id="step-1-error" class="hidden text-error font-caption text-caption-md" role="alert">Vui lòng chọn một đợt đang mở và một tin tuyển dụng còn hạn.</p>
    <?php endif; ?>
  </section>

  <section id="reg-panel-2" class="reg-panel flex flex-col gap-md" data-profile-complete="<?= $profileComplete ? '1' : '0' ?>" hidden>
    <div><h3 class="font-headline text-headline-sm">Bước 2: Kiểm tra thông tin sinh viên</h3><p class="font-caption text-caption-md text-text-muted mt-1">Thông tin được lấy từ tài khoản đang đăng nhập, không thể thay đổi tại biểu mẫu này.</p></div>
    <?php if (!$profileComplete): ?>
      <div class="rounded-md border border-warning bg-warning-container/40 p-md text-on-warning-container">
        <p class="font-body text-body-strong">Hồ sơ còn thiếu thông tin</p>
        <p class="font-caption text-caption-md mt-1">Vui lòng cập nhật: <?= e(implode(', ', $missingFields)) ?>.</p>
        <a href="<?= e(route_url('ho-so-ca-nhan')) ?>" class="inline-flex mt-sm text-primary font-label text-label-md underline">Cập nhật hồ sơ cá nhân</a>
      </div>
    <?php endif; ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-md rounded-md border border-border bg-surface-secondary p-md">
      <?php foreach ([
        'Họ và tên' => $student['HO_TEN'] ?? '',
        'Mã sinh viên' => $student['MA_SV'] ?? '',
        'Ngành học' => $student['TEN_NGANH'] ?? '',
        'Lớp' => $student['LOP'] ?? '',
        'Khóa học' => $student['KHOA_HOC'] ?? '',
        'Email' => $student['EMAIL'] ?? '',
        'Số điện thoại' => $student['SDT'] ?? '',
      ] as $label => $value): ?>
        <div><p class="font-label text-label-sm text-text-muted"><?= e($label) ?></p><p class="font-body text-body-strong mt-1 break-words"><?= e($value !== '' ? $value : 'Chưa cập nhật') ?></p></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section id="reg-panel-3" class="reg-panel flex flex-col gap-md" hidden>
    <div><h3 class="font-headline text-headline-sm">Bước 3: Thông tin học tập và hồ sơ</h3><p class="font-caption text-caption-md text-text-muted mt-1">Các số liệu dưới đây chỉ mang tính tham khảo; schema chưa lưu tiêu chí tín chỉ/GPA tối thiểu để kết luận đạt hay không đạt.</p></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
      <div class="rounded-md border border-border p-md"><p class="font-label text-label-sm text-text-muted">Tín chỉ tích lũy từ kết quả đã lưu</p><p class="font-display text-headline-md mt-1"><?= (int) ($academic['TONG_TIN_CHI'] ?? 0) ?></p></div>
      <div class="rounded-md border border-border p-md"><p class="font-label text-label-sm text-text-muted">GPA có trọng số theo tín chỉ</p><p class="font-display text-headline-md mt-1"><?= $academic['GPA_TICH_LUY'] !== null ? e(number_format((float) $academic['GPA_TICH_LUY'], 2)) . ' / 4.00' : 'Chưa có dữ liệu' ?></p></div>
    </div>
    <div class="rounded-md border border-border p-md flex items-start gap-sm">
      <span class="material-symbols-outlined text-primary">description</span>
      <div class="min-w-0 flex-1">
        <p class="font-body text-body-strong">CV mặc định</p>
        <?php if (!empty($cv['available'])): ?>
          <p class="font-caption text-caption-md text-text-muted mt-1"><?= e($cv['file']['TEN_FILE_GOC'] ?? basename((string) ($cv['file']['DUONG_DAN'] ?? 'CV đã lưu'))) ?> · Có hồ sơ CV trong database.</p>
        <?php else: ?>
          <p class="font-caption text-caption-md text-warning mt-1">Chưa tìm thấy CV mặc định hoặc FILE_CV cũ trong hồ sơ.</p>
          <a href="<?= e(route_url('quan-ly-cv')) ?>" class="inline-flex mt-xs text-primary font-label text-label-md underline">Mở trang Quản lý CV</a>
        <?php endif; ?>
      </div>
    </div>
    <p class="rounded-md bg-info-container/50 text-on-info-container p-md font-caption text-caption-md">Hệ thống không tự áp ngưỡng GPA/tín chỉ hoặc bắt buộc CV khi database chưa có quy tắc xét duyệt tương ứng. Khoa sẽ xét duyệt theo quy trình nghiệp vụ.</p>
  </section>

  <section id="reg-panel-4" class="reg-panel flex flex-col gap-md" hidden>
    <div><h3 class="font-headline text-headline-sm">Bước 4: Ghi chú nguyện vọng</h3><p class="font-caption text-caption-md text-text-muted mt-1">Thông tin ghi chú được lưu vào cột GHI_CHU của đơn đăng ký.</p></div>
    <label class="flex flex-col gap-xs">
      <span class="font-label text-label-md">Ghi chú gửi Khoa (không bắt buộc)</span>
      <textarea name="ghi_chu" id="registration-note" rows="4" maxlength="5000" class="w-full rounded-sm border border-border bg-surface px-md py-sm text-body-md focus:border-primary focus:ring-primary" placeholder="Nhập mong muốn hoặc thông tin bổ sung liên quan đến đơn đăng ký..."><?= e($noteValue) ?></textarea>
      <span class="font-caption text-label-sm text-text-muted">Tối đa 5.000 ký tự.</span>
    </label>
    <div class="rounded-md border border-info/30 bg-info-container/40 p-md text-on-info-container">
      <p class="font-body text-body-strong">Ghi chú sẽ được lưu cùng đơn đăng ký</p>
      <p class="font-caption text-caption-md mt-1">Nội dung ghi chú của bạn được lưu vào trường GHI_CHU và sẽ hiển thị khi xem lại hoặc theo dõi đơn đăng ký.</p>
    </div>
  </section>

  <section id="reg-panel-5" class="reg-panel flex flex-col gap-md" hidden>
    <div><h3 class="font-headline text-headline-sm">Bước 5: Xem lại thông tin đăng ký</h3><p class="font-caption text-caption-md text-text-muted mt-1">Kiểm tra thông tin trước khi chuyển đến bước xác nhận.</p></div>
    <div class="divide-y divide-divider border border-border rounded-md bg-surface-pearl">
      <div class="registration-review-row"><span>Đợt thực tập</span><strong id="review-period">Chưa chọn</strong></div>
      <div class="registration-review-row"><span>Tin tuyển dụng</span><strong id="review-job">Chưa chọn</strong></div>
      <div class="registration-review-row"><span>Sinh viên</span><strong><?= e(($student['HO_TEN'] ?? '') . ' (' . ($student['MA_SV'] ?? '') . ')') ?></strong></div>
      <div class="registration-review-row"><span>Ngành / Lớp</span><strong><?= e(($student['TEN_NGANH'] ?? '') . ' / ' . ($student['LOP'] ?? '')) ?></strong></div>
      <div class="registration-review-row"><span>Tín chỉ / GPA</span><strong><?= (int) ($academic['TONG_TIN_CHI'] ?? 0) ?> TC · <?= $academic['GPA_TICH_LUY'] !== null ? e(number_format((float) $academic['GPA_TICH_LUY'], 2)) : 'Chưa có GPA' ?></strong></div>
      <div class="registration-review-row"><span>CV</span><strong><?= !empty($cv['available']) ? 'Đã có CV' : 'Chưa tìm thấy CV' ?></strong></div>
      <div class="registration-review-row"><span>Ghi chú</span><strong id="review-note"><?= $noteValue !== '' ? e($noteValue) : 'Không có' ?></strong></div>
    </div>
    <p class="font-caption text-caption-md text-text-muted">Dữ liệu sẽ được kiểm tra lại ở backend trước khi INSERT. Việc xem trước không đảm bảo đơn sẽ được chấp nhận nếu trạng thái đợt/tin tuyển dụng thay đổi.</p>
  </section>

  <section id="reg-panel-6" class="reg-panel flex flex-col items-center text-center gap-md py-lg" hidden>
    <div class="w-14 h-14 rounded-full bg-primary-container text-primary flex items-center justify-center"><span class="material-symbols-outlined text-3xl">outgoing_mail</span></div>
    <div><h3 class="font-headline text-headline-sm">Bước 6: Xác nhận và gửi đơn</h3><p class="font-caption text-caption-md text-text-muted mt-1">Khi xác nhận, hệ thống sẽ kiểm tra lại đợt, tin tuyển dụng, hạn nộp và đăng ký trùng ở phía máy chủ.</p></div>
    <label class="flex items-start gap-sm text-left rounded-md border border-border p-md max-w-2xl">
      <input type="checkbox" id="confirm-information" name="confirm_information" value="1" class="mt-1 rounded text-primary focus:ring-primary">
      <span class="font-body text-body-md">Tôi xác nhận thông tin đăng ký trên là chính xác.</span>
    </label>
    <p id="step-6-error" class="hidden text-error font-caption text-caption-md">Vui lòng xác nhận trước khi gửi đơn.</p>
    <button type="button" id="open-confirm-dialog" class="inline-flex items-center gap-xs rounded-pill bg-primary text-on-primary px-xl py-sm font-label text-label-md hover:bg-primary-focus">
      <span class="material-symbols-outlined text-[18px]">send</span> Gửi đơn đăng ký
    </button>
  </section>

  <div id="reg-footer-actions" class="pt-md border-t border-divider flex items-center justify-between gap-md">
    <button id="prev-step-btn" type="button" disabled class="inline-flex items-center gap-xxs rounded-sm border border-border bg-surface-secondary px-md py-xs font-label text-label-md disabled:opacity-50">
      <span class="material-symbols-outlined text-[18px]">arrow_back</span> Quay lại
    </button>
    <button id="next-step-btn" type="button" class="inline-flex items-center gap-xxs rounded-pill bg-primary text-on-primary px-xl py-xs font-label text-label-md hover:bg-primary-focus">
      <span id="next-step-label">Tiếp tục</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span>
    </button>
  </div>
</form>

<dialog id="confirm-submit-dialog" class="rounded-lg border border-border bg-surface p-lg max-w-md w-[calc(100%-2rem)] shadow-xl backdrop:bg-black/40">
  <h3 class="font-headline text-headline-sm">Xác nhận gửi đơn đăng ký?</h3>
  <p class="font-caption text-caption-md text-text-muted py-md">Đơn đăng ký sẽ được lưu với trạng thái ban đầu là Chờ duyệt. Bạn cần kiểm tra kỹ lựa chọn trước khi xác nhận.</p>
  <div class="flex justify-end gap-sm">
    <button type="button" id="cancel-submit-btn" class="rounded-sm border border-border px-md py-sm font-label text-label-md">Kiểm tra lại</button>
    <button type="submit" form="registration-form" id="confirm-submit-btn" class="rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md">Xác nhận gửi đơn</button>
  </div>
</dialog>
<?php endif; ?>

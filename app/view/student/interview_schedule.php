<?php
declare(strict_types=1);

/** @var array $listData */
/** @var array $calendarSchedules */
/** @var array|null $selectedSchedule */
$viewMode = ($viewMode ?? 'list') === 'calendar' ? 'calendar' : 'list';
$listData = is_array($listData ?? null) ? $listData : ['items' => [], 'total' => 0, 'page' => 1, 'totalPages' => 1];
$listItems = is_array($listData['items'] ?? null) ? $listData['items'] : [];
$calendarSchedules = is_array($calendarSchedules ?? null) ? $calendarSchedules : [];
$selectedSchedule = is_array($selectedSchedule ?? null) ? $selectedSchedule : null;
$invalidRequestedSchedule = !empty($invalidRequestedSchedule);
$month = (int) ($month ?? (int) date('n'));
$year = (int) ($year ?? (int) date('Y'));
$monthDate = $monthDate instanceof DateTimeImmutable ? $monthDate : new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
$calendarDays = is_array($calendarDays ?? null) ? $calendarDays : [];

$monthNames = [
    1 => 'Tháng 1', 2 => 'Tháng 2', 3 => 'Tháng 3', 4 => 'Tháng 4',
    5 => 'Tháng 5', 6 => 'Tháng 6', 7 => 'Tháng 7', 8 => 'Tháng 8',
    9 => 'Tháng 9', 10 => 'Tháng 10', 11 => 'Tháng 11', 12 => 'Tháng 12',
];
$weekdayNames = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ Nhật'];
$weekdayShort = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];

$formatDateTime = static function ($value, string $format): string {
    if (!is_string($value) || trim($value) === '' || $value === '0000-00-00 00:00:00') {
        return 'Chưa cập nhật';
    }
    try {
        return (new DateTimeImmutable($value))->format($format);
    } catch (Throwable $error) {
        return 'Chưa cập nhật';
    }
};
$formatDate = static function (array $schedule) use ($formatDateTime): string {
    return $formatDateTime($schedule['THOI_GIAN'] ?? null, 'd/m/Y');
};
$formatTime = static function (array $schedule) use ($formatDateTime): string {
    return $formatDateTime($schedule['THOI_GIAN'] ?? null, 'H:i');
};
$formatWeekday = static function (array $schedule) use ($formatDateTime, $weekdayNames): string {
    $date = $schedule['THOI_GIAN'] ?? null;
    if (!is_string($date) || trim($date) === '') return '';
    try {
        $number = (int) (new DateTimeImmutable($date))->format('N');
        return $weekdayNames[$number] ?? '';
    } catch (Throwable $error) {
        return '';
    }
};
$statusLabel = static fn(array $schedule): string => StudentInterviewSchedule::statusLabel((string) ($schedule['TRANG_THAI'] ?? ''));
$statusClass = static fn(array $schedule): string => StudentInterviewSchedule::statusClass((string) ($schedule['TRANG_THAI'] ?? ''));
$formatLabel = static fn(array $schedule): string => StudentInterviewSchedule::formatLabel((string) ($schedule['HINH_THUC'] ?? ''));
$bucket = static fn(array $schedule): string => StudentInterviewSchedule::bucket($schedule);

$upcomingItems = [];
$completedItems = [];
$pastPendingItems = [];
foreach ($listItems as $schedule) {
    $group = $bucket($schedule);
    if ($group === 'upcoming') $upcomingItems[] = $schedule;
    elseif ($group === 'completed') $completedItems[] = $schedule;
    else $pastPendingItems[] = $schedule;
}

$calendarByDay = [];
foreach ($calendarSchedules as $schedule) {
    try {
        $key = (new DateTimeImmutable((string) $schedule['THOI_GIAN']))->format('Y-m-d');
        $calendarByDay[$key][] = $schedule;
    } catch (Throwable $error) {
        // Bỏ qua dữ liệu ngày không hợp lệ thay vì làm hỏng toàn bộ lịch.
    }
}

$monthUrl = static function (int $targetMonth, int $targetYear): string {
    return route_url('lich-phong-van') . '&view=calendar&month=' . $targetMonth . '&year=' . $targetYear;
};
$previousMonth = $monthDate->modify('-1 month');
$nextMonth = $monthDate->modify('+1 month');
$listUrl = static function (int $pageNumber): string {
    return route_url('lich-phong-van') . '&view=list&p=' . max(1, $pageNumber);
};
$renderScheduleCard = static function (array $schedule) use (
    $formatDate, $formatTime, $formatWeekday, $statusLabel, $statusClass, $formatLabel
): void {
    $time = (string) ($schedule['THOI_GIAN'] ?? '');
    $dateObject = null;
    try { $dateObject = new DateTimeImmutable($time); } catch (Throwable $error) {}
    $monthLabel = $dateObject ? ['01'=>'Thg 1','02'=>'Thg 2','03'=>'Thg 3','04'=>'Thg 4','05'=>'Thg 5','06'=>'Thg 6','07'=>'Thg 7','08'=>'Thg 8','09'=>'Thg 9','10'=>'Thg 10','11'=>'Thg 11','12'=>'Thg 12'][$dateObject->format('m')] : '';
    $dayLabel = $dateObject ? $dateObject->format('d') : '--';
    $company = (string) ($schedule['TEN_DN'] ?? 'Doanh nghiệp chưa cập nhật');
    $location = (string) ($schedule['DIA_DIEM'] ?? '');
    $scheduleId = (string) ($schedule['MA_LICH'] ?? '');
    $status = (string) ($schedule['TRANG_THAI'] ?? '');
    ?>
    <article class="interview-card">
      <div class="interview-date-tile" aria-hidden="true">
        <span><?= e($monthLabel) ?></span>
        <strong><?= e($dayLabel) ?></strong>
      </div>
      <div class="interview-card-main">
        <div class="interview-badges">
          <span class="interview-status <?= e($statusClass($schedule)) ?>"><?= e($statusLabel($schedule)) ?></span>
          <span class="interview-format"><?= e($formatLabel($schedule)) ?></span>
        </div>
        <h3><?= e($company) ?></h3>
        <p class="interview-meta">
          <span class="material-symbols-outlined" aria-hidden="true">calendar_today</span>
          <?= e($formatWeekday($schedule)) ?>, <?= e($formatDate($schedule)) ?>
          <span aria-hidden="true">·</span>
          <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
          <?= e($formatTime($schedule)) ?>
        </p>
        <p class="interview-location">
          <span class="material-symbols-outlined" aria-hidden="true"><?= ($schedule['HINH_THUC'] ?? '') === 'TRUC_TUYEN' ? 'videocam' : 'location_on' ?></span>
          <?= e($location !== '' ? $location : 'Chưa có thông tin địa điểm') ?>
        </p>
      </div>
      <button type="button"
        class="interview-detail-button js-interview-detail"
        data-interview-id="<?= e($scheduleId) ?>"
        data-company="<?= e($company) ?>"
        data-date="<?= e($formatDate($schedule)) ?>"
        data-time="<?= e($formatTime($schedule)) ?>"
        data-weekday="<?= e($formatWeekday($schedule)) ?>"
        data-format="<?= e($formatLabel($schedule)) ?>"
        data-place="<?= e($location !== '' ? $location : 'Chưa có thông tin địa điểm') ?>"
        data-status="<?= e($statusLabel($schedule)) ?>">
        <span>Chi tiết lịch hẹn</span>
        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
      </button>
    </article>
    <?php
};
?>
<link rel="stylesheet" href="<?= e(asset('css/student-interview-schedule.css')) ?>">

<section class="interview-page-heading">
  <div>
    <p class="interview-eyebrow">THỰC TẬP / LỊCH HẸN DOANH NGHIỆP</p>
    <h2 class="font-display text-headline-lg text-on-surface">Lịch phỏng vấn</h2>
    <p class="font-body text-body-md text-text-muted mt-xxs max-w-3xl">
      Hiển thị các lịch đã được ghi nhận trong hệ thống; lịch đã hủy không xuất hiện trong danh sách.
    </p>
  </div>
  <div class="interview-view-switch" role="tablist" aria-label="Chế độ hiển thị lịch">
    <a href="<?= e(route_url('lich-phong-van')) ?>&view=list"
       role="tab" aria-selected="<?= $viewMode === 'list' ? 'true' : 'false' ?>"
       class="<?= $viewMode === 'list' ? 'is-active' : '' ?>">
      <span class="material-symbols-outlined" aria-hidden="true">view_list</span> Danh sách
    </a>
    <a href="<?= e($monthUrl($month, $year)) ?>"
       role="tab" aria-selected="<?= $viewMode === 'calendar' ? 'true' : 'false' ?>"
       class="<?= $viewMode === 'calendar' ? 'is-active' : '' ?>">
      <span class="material-symbols-outlined" aria-hidden="true">calendar_view_month</span> Lịch tháng
    </a>
  </div>
</section>

<?php if ($invalidRequestedSchedule): ?>
  <section class="interview-notice interview-notice-error" role="alert">
    <span class="material-symbols-outlined" aria-hidden="true">lock</span>
    <div>
      <strong>Không tìm thấy lịch phỏng vấn</strong>
      <p>Mã lịch không tồn tại, không còn hiệu lực hoặc không thuộc tài khoản sinh viên hiện tại.</p>
    </div>
  </section>
<?php endif; ?>

<section class="interview-notice" aria-label="Phạm vi dữ liệu lịch phỏng vấn">
  <span class="material-symbols-outlined" aria-hidden="true">info</span>
  <div>
    <strong>Thông tin được lấy trực tiếp từ bảng lịch phỏng vấn của sinh viên đang đăng nhập.</strong>
    <p>Schema chưa có cột xác nhận riêng; trang hiển thị lịch có trạng thái chờ phỏng vấn hoặc đã có kết quả, đồng thời loại trừ lịch đã hủy. Database chưa lưu giờ kết thúc, vị trí ứng tuyển, mã tin tuyển dụng hoặc ghi chú cho lịch nên trang không tự tạo các thông tin này.</p>
  </div>
</section>

<?php if ($viewMode === 'list'): ?>
  <?php if (!$listItems): ?>
    <section class="interview-empty-state">
      <div class="interview-empty-icon"><span class="material-symbols-outlined" aria-hidden="true">event_busy</span></div>
      <h3>Bạn chưa có lịch phỏng vấn được ghi nhận</h3>
      <p>Khi lịch được ghi nhận trong hệ thống, thông tin sẽ xuất hiện tại đây. Lịch đã hủy không được hiển thị.</p>
      <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>">Khám phá cơ hội thực tập <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
    </section>
  <?php else: ?>
    <?php
      $sections = [
          ['title' => 'Sắp diễn ra', 'description' => 'Các lịch đang ở trạng thái chờ phỏng vấn và chưa đến thời điểm hẹn.', 'items' => $upcomingItems, 'icon' => 'upcoming'],
          ['title' => 'Đã hoàn thành', 'description' => 'Các buổi đã có trạng thái phỏng vấn hoặc kết quả trong database.', 'items' => $completedItems, 'icon' => 'task_alt'],
          ['title' => 'Đã qua thời gian – chờ cập nhật', 'description' => 'Thời điểm hẹn đã qua nhưng trạng thái vẫn là đã xác nhận lịch; hệ thống không tự kết luận bạn đã tham gia.', 'items' => $pastPendingItems, 'icon' => 'schedule'],
      ];
    ?>
    <?php foreach ($sections as $section): ?>
      <?php if ($section['items']): ?>
        <section class="interview-list-section">
          <div class="interview-section-heading">
            <div>
              <h3><?= e($section['title']) ?></h3>
              <p><?= e($section['description']) ?></p>
            </div>
            <span class="interview-count"><?= count($section['items']) ?></span>
          </div>
          <div class="interview-card-list">
            <?php foreach ($section['items'] as $schedule) $renderScheduleCard($schedule); ?>
          </div>
        </section>
      <?php endif; ?>
    <?php endforeach; ?>

    <?php if (($listData['totalPages'] ?? 1) > 1): ?>
      <nav class="interview-pagination" aria-label="Phân trang lịch phỏng vấn">
        <span>Hiển thị <?= count($listItems) ?> / <?= (int) $listData['total'] ?> lịch</span>
        <div>
          <?php if ((int) $listData['page'] > 1): ?>
            <a href="<?= e($listUrl((int) $listData['page'] - 1)) ?>" aria-label="Trang trước"><span class="material-symbols-outlined" aria-hidden="true">chevron_left</span></a>
          <?php endif; ?>
          <span>Trang <?= (int) $listData['page'] ?> / <?= (int) $listData['totalPages'] ?></span>
          <?php if ((int) $listData['page'] < (int) $listData['totalPages']): ?>
            <a href="<?= e($listUrl((int) $listData['page'] + 1)) ?>" aria-label="Trang sau"><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
          <?php endif; ?>
        </div>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
<?php else: ?>
  <section class="interview-calendar-card">
    <header class="interview-calendar-header">
      <div>
        <h3><?= e(($monthNames[$month] ?? 'Tháng') . ' / ' . $year) ?></h3>
        <p><?= count($calendarSchedules) ?> lịch phỏng vấn được xác nhận trong tháng</p>
      </div>
      <div class="interview-calendar-controls">
        <a href="<?= e($monthUrl((int) $previousMonth->format('n'), (int) $previousMonth->format('Y'))) ?>" aria-label="Tháng trước"><span class="material-symbols-outlined" aria-hidden="true">chevron_left</span></a>
        <a href="<?= e($monthUrl((int) $nextMonth->format('n'), (int) $nextMonth->format('Y'))) ?>" aria-label="Tháng sau"><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
      </div>
    </header>
    <div class="interview-calendar-weekdays">
      <?php foreach ($weekdayShort as $weekday): ?><div><?= e($weekday) ?></div><?php endforeach; ?>
    </div>
    <div class="interview-calendar-grid">
      <?php foreach ($calendarDays as $day): ?>
        <?php
          $dayKey = $day->format('Y-m-d');
          $inMonth = $day->format('n') === (string) $month;
          $daySchedules = $calendarByDay[$dayKey] ?? [];
        ?>
        <div class="interview-calendar-day <?= $inMonth ? '' : 'is-outside' ?> <?= $daySchedules ? 'has-events' : '' ?>">
          <span class="interview-calendar-day-number"><?= e($day->format('j')) ?></span>
          <?php foreach ($daySchedules as $schedule): ?>
            <?php
              $company = (string) ($schedule['TEN_DN'] ?? 'Doanh nghiệp');
              $location = (string) ($schedule['DIA_DIEM'] ?? '');
            ?>
            <button type="button" class="interview-calendar-event js-interview-detail"
              data-interview-id="<?= e($schedule['MA_LICH'] ?? '') ?>"
              data-company="<?= e($company) ?>"
              data-date="<?= e($formatDate($schedule)) ?>"
              data-time="<?= e($formatTime($schedule)) ?>"
              data-weekday="<?= e($formatWeekday($schedule)) ?>"
              data-format="<?= e($formatLabel($schedule)) ?>"
              data-place="<?= e($location !== '' ? $location : 'Chưa có thông tin địa điểm') ?>"
              data-status="<?= e($statusLabel($schedule)) ?>">
              <span><?= e($formatTime($schedule)) ?></span>
              <?= e($company) ?>
            </button>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if (!$calendarSchedules): ?>
      <p class="interview-calendar-empty">Không có lịch phỏng vấn được ghi nhận trong tháng này.</p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<dialog id="interview-detail-modal" class="interview-modal" aria-labelledby="interview-modal-title"
  data-auto-open="<?= $selectedSchedule ? 'true' : 'false' ?>"
  data-company="<?= e($selectedSchedule['TEN_DN'] ?? '') ?>"
  data-date="<?= $selectedSchedule ? e($formatDate($selectedSchedule)) : '' ?>"
  data-time="<?= $selectedSchedule ? e($formatTime($selectedSchedule)) : '' ?>"
  data-weekday="<?= $selectedSchedule ? e($formatWeekday($selectedSchedule)) : '' ?>"
  data-format="<?= $selectedSchedule ? e($formatLabel($selectedSchedule)) : '' ?>"
  data-place="<?= $selectedSchedule ? e($selectedSchedule['DIA_DIEM'] ?? '') : '' ?>"
  data-status="<?= $selectedSchedule ? e($statusLabel($selectedSchedule)) : '' ?>"
  data-interview-id="<?= e($selectedSchedule['MA_LICH'] ?? '') ?>">
  <div class="interview-modal-header">
    <div>
      <p class="interview-eyebrow">CHI TIẾT LỊCH HẸN</p>
      <h2 id="interview-modal-title">Chi tiết lịch phỏng vấn</h2>
      <p id="interview-modal-company" class="interview-modal-company"></p>
    </div>
    <button type="button" class="interview-modal-close js-close-interview-modal" aria-label="Đóng hộp thoại">
      <span class="material-symbols-outlined" aria-hidden="true">close</span>
    </button>
  </div>
  <dl class="interview-modal-details">
    <div><dt>Mã lịch</dt><dd id="interview-modal-id"></dd></div>
    <div><dt>Vị trí ứng tuyển</dt><dd>Chưa có liên kết vị trí/tin tuyển dụng trong cấu trúc lịch hiện tại.</dd></div>
    <div><dt>Ngày phỏng vấn</dt><dd id="interview-modal-date"></dd></div>
    <div><dt>Giờ bắt đầu</dt><dd id="interview-modal-time"></dd></div>
    <div><dt>Giờ kết thúc</dt><dd>Chưa được lưu trong database.</dd></div>
    <div><dt>Hình thức</dt><dd id="interview-modal-format"></dd></div>
    <div><dt>Địa điểm / Liên kết</dt><dd id="interview-modal-place" class="break-all"></dd></div>
    <div><dt>Trạng thái</dt><dd id="interview-modal-status"></dd></div>
    <div><dt>Ghi chú</dt><dd>Database hiện chưa có trường ghi chú cho lịch phỏng vấn.</dd></div>
  </dl>
  <footer class="interview-modal-footer">
    <button type="button" class="interview-modal-done js-close-interview-modal">Đóng</button>
  </footer>
</dialog>

<script src="<?= e(asset('js/student-interview-schedule.js')) ?>" defer></script>

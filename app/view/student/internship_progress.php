<?php
declare(strict_types=1);

/** @var array $progressData */
$assignments = $progressData['assignments'] ?? [];
$journals = $progressData['journals'] ?? [];
$journalCounts = $progressData['journalCounts'] ?? [];

$display = static fn (mixed $value): string => ($value === null || trim((string) $value) === '')
    ? 'Chưa cập nhật'
    : (string) $value;
$formatDate = static function (mixed $value, bool $withTime = false): string {
    if (!is_string($value) || $value === '') return 'Chưa cập nhật';
    try {
        return (new DateTimeImmutable($value))->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    } catch (Throwable) {
        return 'Chưa cập nhật';
    }
};
$reportStatusClass = static fn (string $status): string => match ($status) {
    'DA_CHAM' => 'ip-status-success',
    'DA_NOP' => 'ip-status-info',
    default => 'ip-status-muted',
};
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-progress.css')) ?>">

<section class="ip-page">
  <header class="ip-heading">
    <div>
      <div class="ip-eyebrow">QUÁ TRÌNH THỰC TẬP / THEO DÕI</div>
      <h1>Tiến độ thực tập</h1>
      <p>Theo dõi thời gian, nhật ký, báo cáo và kết quả đánh giá được ghi nhận trong hệ thống.</p>
    </div>
    <div class="ip-heading-actions">
      <a class="ip-button ip-button-light" href="<?= e(route_url('thong-tin-thuc-tap')) ?>"><span class="material-symbols-outlined" aria-hidden="true">apartment</span> Thông tin thực tập</a>
      <a class="ip-button ip-button-primary" href="<?= e(route_url('nhat-ky-thuc-tap')) ?>"><span class="material-symbols-outlined" aria-hidden="true">edit_note</span> Nhật ký thực tập</a>
    </div>
  </header>

  <?php if ($assignments === []): ?>
    <section class="ip-empty">
      <span class="material-symbols-outlined" aria-hidden="true">hourglass_empty</span>
      <h2>Chưa có đợt thực tập được tiếp nhận</h2>
      <p>Tiến độ chỉ được tổng hợp khi hồ sơ có trạng thái Đã tiếp nhận, Đang thực tập hoặc Hoàn thành. Hồ sơ chờ duyệt, đã duyệt hoặc đã phỏng vấn chưa được xem là phân công chính thức.</p>
      <a class="ip-button ip-button-light" href="<?= e(route_url('theo-doi-dang-ky')) ?>">Theo dõi đăng ký <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
    </section>
  <?php else: ?>
    <?php foreach ($assignments as $assignment): ?>
      <?php
        $status = (string) ($assignment['TRANG_THAI'] ?? '');
        $period = $assignment['THOI_GIAN'] ?? [];
        $reports = $assignment['BAO_CAO'] ?? [];
        $publishedEvaluations = [];
        $pendingEvaluationCount = 0;
        foreach ($reports as $report) {
            foreach (($report['DANH_GIA'] ?? []) as $evaluation) {
                if (($evaluation['TRANG_THAI'] ?? '') === 'DA_CONG_BO') {
                    $publishedEvaluations[] = $evaluation;
                } else {
                    $pendingEvaluationCount++;
                }
            }
        }
      ?>
      <article class="ip-assignment">
        <section class="ip-overview-card">
          <div class="ip-overview-top">
            <div>
              <div class="ip-section-kicker">TỔNG QUAN ĐỢT THỰC TẬP</div>
              <h2><?= e($display($assignment['TEN_DOT'] ?? null)) ?></h2>
              <p class="ip-company"><span class="material-symbols-outlined" aria-hidden="true">business</span><?= e($display($assignment['TEN_DN'] ?? null)) ?> <span class="ip-separator">·</span> <?= e($display($assignment['TEN_VI_TRI'] ?? null)) ?></p>
            </div>
            <span class="ip-status <?= e(match ($status) {
                'DANG_THUC_TAP' => 'ip-status-info',
                'DA_TIEP_NHAN' => 'ip-status-success',
                'HOAN_THANH' => 'ip-status-complete',
                default => 'ip-status-muted',
            }) ?>"><?= e(StudentInternshipInformation::statusLabel($status)) ?></span>
          </div>

          <div class="ip-overview-grid">
            <div class="ip-progress-metric">
              <span class="ip-metric-label">Tiến độ tổng thể</span>
              <strong class="ip-not-calculated">Chưa đủ dữ liệu</strong>
              <p>Chưa có bảng nhiệm vụ hoặc cột mốc để tính tỷ lệ hoàn thành đáng tin cậy.</p>
            </div>
            <div class="ip-metric">
              <span class="ip-metric-icon"><span class="material-symbols-outlined" aria-hidden="true">calendar_view_week</span></span>
              <div><span class="ip-metric-label">Tuần thực tập</span>
                <?php if (!empty($period['valid'])): ?>
                  <strong><?= e((string) $period['currentWeek']) ?><small> / <?= e((string) $period['totalWeeks']) ?> tuần</small></strong>
                  <p><?= e($period['label']) ?></p>
                <?php else: ?>
                  <strong>Chưa xác định</strong><p>Thiếu hoặc sai ngày bắt đầu/kết thúc.</p>
                <?php endif; ?>
              </div>
            </div>
            <div class="ip-metric">
              <span class="ip-metric-icon"><span class="material-symbols-outlined" aria-hidden="true">event_available</span></span>
              <div><span class="ip-metric-label">Thời gian thực tập</span>
                <strong class="ip-date-value"><?= e($formatDate($assignment['NGAY_BAT_DAU'] ?? null)) ?></strong>
                <p>Đến <?= e($formatDate($assignment['NGAY_KET_THUC'] ?? null)) ?></p>
              </div>
            </div>
            <div class="ip-metric">
              <span class="ip-metric-icon"><span class="material-symbols-outlined" aria-hidden="true">description</span></span>
              <div><span class="ip-metric-label">Báo cáo đã ghi nhận</span>
                <strong><?= e((string) count($reports)) ?></strong>
                <p><?= count($publishedEvaluations) ?> đánh giá đã công bố</p>
              </div>
            </div>
          </div>
        </section>

        <div class="ip-main-grid">
          <section class="ip-card ip-roadmap">
            <div class="ip-card-heading">
              <span class="ip-card-icon ip-icon-blue"><span class="material-symbols-outlined" aria-hidden="true">route</span></span>
              <div><h3>Lộ trình thực tập &amp; cột mốc chính</h3><p>Các giai đoạn được quản lý chính thức trong hệ thống.</p></div>
            </div>
            <div class="ip-unavailable">
              <span class="material-symbols-outlined" aria-hidden="true">info</span>
              <div><strong>Chưa có dữ liệu lộ trình</strong><p>Database hiện chưa có bảng lưu giai đoạn, cột mốc hoặc nhiệm vụ theo từng đợt thực tập. Nhật ký bên dưới được hiển thị riêng, không tự chuyển thành cột mốc.</p></div>
            </div>
          </section>

          <section class="ip-card ip-tasks">
            <div class="ip-card-heading">
              <span class="ip-card-icon ip-icon-green"><span class="material-symbols-outlined" aria-hidden="true">task_alt</span></span>
              <div><h3>Nhiệm vụ đã hoàn thành</h3><p>Chỉ ghi nhận khi có bảng nhiệm vụ xác nhận.</p></div>
            </div>
            <div class="ip-compact-empty">Database chưa có bảng nhiệm vụ thực tập; không thể xác định nhiệm vụ hoàn thành.</div>
          </section>

          <section class="ip-card ip-tasks">
            <div class="ip-card-heading">
              <span class="ip-card-icon ip-icon-orange"><span class="material-symbols-outlined" aria-hidden="true">pending_actions</span></span>
              <div><h3>Nhiệm vụ cần thực hiện</h3><p>Không suy diễn từ trạng thái duyệt nhật ký.</p></div>
            </div>
            <div class="ip-compact-empty">Chưa có danh sách nhiệm vụ và hạn hoàn thành được lưu trong database.</div>
          </section>

          <section class="ip-card ip-evaluations">
            <div class="ip-card-heading">
              <span class="ip-card-icon ip-icon-purple"><span class="material-symbols-outlined" aria-hidden="true">grading</span></span>
              <div><h3>Trạng thái đánh giá</h3><p>Đánh giá được truy xuất qua báo cáo thuộc hồ sơ này.</p></div>
            </div>
            <?php if ($reports === []): ?>
              <div class="ip-compact-empty">Chưa có báo cáo thực tập được ghi nhận cho hồ sơ này, nên chưa có dữ liệu đánh giá liên quan.</div>
            <?php else: ?>
              <?php if ($publishedEvaluations !== []): ?>
                <div class="ip-evaluation-list">
                  <?php foreach ($publishedEvaluations as $evaluation): ?>
                    <div class="ip-evaluation-item">
                      <div class="ip-evaluation-top"><strong><?= e($display($evaluation['TEN_GIANG_VIEN'] ?? null)) ?></strong><span class="ip-status ip-status-success">Đã công bố</span></div>
                      <div class="ip-score-row"><span>Điểm đánh giá</span><strong><?= e(number_format((float) $evaluation['DIEM'], 2, ',', '.')) ?>/10</strong></div>
                      <p><?= e($display($evaluation['NHAN_XET'] ?? null)) ?></p>
                      <small>Ngày đánh giá: <?= e($formatDate($evaluation['NGAY_DANH_GIA'] ?? null)) ?></small>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if ($pendingEvaluationCount > 0): ?>
                <div class="ip-unavailable ip-evaluation-pending"><span class="material-symbols-outlined" aria-hidden="true">schedule</span><div><strong><?= e((string) $pendingEvaluationCount) ?> đánh giá chưa công bố</strong><p>Điểm và nhận xét chưa được hiển thị.</p></div></div>
              <?php endif; ?>
              <?php if ($publishedEvaluations === [] && $pendingEvaluationCount === 0): ?>
                <div class="ip-compact-empty">Báo cáo đã được ghi nhận nhưng chưa có bản ghi đánh giá.</div>
              <?php endif; ?>
            <?php endif; ?>
          </section>
        </div>

        <section class="ip-card ip-reports">
          <div class="ip-card-heading">
            <span class="ip-card-icon ip-icon-blue"><span class="material-symbols-outlined" aria-hidden="true">folder_open</span></span>
            <div><h3>Báo cáo thực tập</h3><p>Báo cáo gắn trực tiếp với mã đăng ký thực tập.</p></div>
          </div>
          <?php if ($reports === []): ?>
            <div class="ip-compact-empty">Chưa có báo cáo nào được nộp cho hồ sơ này.</div>
          <?php else: ?>
            <div class="ip-report-list">
              <?php foreach ($reports as $report): ?>
                <div class="ip-report-row">
                  <span class="ip-report-icon"><span class="material-symbols-outlined" aria-hidden="true">description</span></span>
                  <div class="ip-report-info"><strong><?= e($report['TIEU_DE']) ?></strong><small>Mã báo cáo: <?= e($report['MA_BC']) ?> · Nộp ngày <?= e($formatDate($report['NGAY_NOP'], true)) ?></small></div>
                  <span class="ip-status <?= e($reportStatusClass((string) $report['TRANG_THAI'])) ?>"><?= e(StudentInternshipProgress::reportStatusLabel((string) $report['TRANG_THAI'])) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="ip-card-actions"><a href="<?= e(route_url('bao-cao-thuc-tap')) ?>">Đi tới mục Báo cáo thực tập <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a></div><p class="ip-route-note">Mục Báo cáo thực tập hiện đang là trang chờ triển khai trong hệ thống.</p>
        </section>
      </article>
    <?php endforeach; ?>

    <section class="ip-card ip-journals">
      <div class="ip-card-heading">
        <span class="ip-card-icon ip-icon-teal"><span class="material-symbols-outlined" aria-hidden="true">edit_note</span></span>
        <div><h3>Nhật ký thực tập đã ghi nhận</h3><p>Dữ liệu theo mã sinh viên; schema chưa liên kết nhật ký với mã hồ sơ thực tập cụ thể.</p></div>
        <a class="ip-heading-link" href="<?= e(route_url('nhat-ky-thuc-tap')) ?>">Đi tới mục Nhật ký <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
      </div>
      <?php if ($journals === []): ?>
        <div class="ip-compact-empty">Chưa có nhật ký thực tập nào được lưu cho tài khoản này.</div>
      <?php else: ?>
        <p class="ip-route-note">Mục Nhật ký thực tập hiện đang là trang chờ triển khai; danh sách dưới đây chỉ đọc các bản ghi nhật ký đã có trong database.</p><div class="ip-journal-summary">
          <?php foreach (['DA_DUYET' => 'Đã duyệt', 'CHO_DUYET' => 'Chờ duyệt', 'CAN_CHINH_SUA' => 'Cần chỉnh sửa'] as $key => $label): ?>
            <?php if ((int) ($journalCounts[$key] ?? 0) > 0): ?>
              <span><strong><?= e((string) $journalCounts[$key]) ?></strong> <?= e($label) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <div class="ip-journal-list">
          <?php foreach ($journals as $journal): ?>
            <article class="ip-journal-row">
              <div class="ip-journal-date"><strong><?= e((new DateTimeImmutable($journal['NGAY']))->format('d')) ?></strong><small><?= e((new DateTimeImmutable($journal['NGAY']))->format('m/Y')) ?></small></div>
              <div class="ip-journal-content"><p><?= e($journal['NOI_DUNG']) ?></p><small>Tiến độ ghi trong nhật ký: <?= e($display($journal['TIEN_DO'])) ?></small></div>
              <span class="ip-status <?= e(match ((string) $journal['TRANG_THAI_DUYET']) {
                  'DA_DUYET' => 'ip-status-success',
                  'CAN_CHINH_SUA' => 'ip-status-warning',
                  'CHO_DUYET' => 'ip-status-info',
                  default => 'ip-status-muted',
              }) ?>"><?= e(StudentInternshipProgress::journalStatusLabel((string) $journal['TRANG_THAI_DUYET'])) ?></span>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <div class="ip-bottom-grid">
    <section class="ip-card ip-deadlines">
      <div class="ip-card-heading"><span class="ip-card-icon ip-icon-orange"><span class="material-symbols-outlined" aria-hidden="true">event_upcoming</span></span><div><h3>Thời hạn sắp tới</h3><p>Các deadline chưa hoàn thành.</p></div></div>
      <div class="ip-compact-empty">Database hiện chưa có trường deadline cho nhật ký hoặc báo cáo, cũng chưa có bảng mốc thời hạn. Không có cơ sở để hiển thị ngày hạn hoặc số ngày còn lại.</div>
    </section>
    <section class="ip-card ip-data-note">
      <div class="ip-card-heading"><span class="ip-card-icon ip-icon-blue"><span class="material-symbols-outlined" aria-hidden="true">database</span></span><div><h3>Phạm vi dữ liệu hiện có</h3><p>Những gì hệ thống có thể xác nhận.</p></div></div>
      <ul>
        <li>Tuần thực tập được tính từ ngày bắt đầu và kết thúc trong đợt thực tập.</li>
        <li>Điểm và nhận xét chỉ hiển thị khi đánh giá có trạng thái <code>DA_CONG_BO</code>.</li>
        <li>Nhật ký là bản ghi của sinh viên, không tự gán vào một hồ sơ khi database chưa có khóa liên kết.</li>
        <li>Phần trăm tiến độ, giai đoạn, nhiệm vụ và deadline chưa thể tính do thiếu bảng/thuộc tính nghiệp vụ.</li>
      </ul>
    </section>
  </div>
</section>

<?php
declare(strict_types=1);
$statusLabels = [
    'CHO_DUYET' => 'Chờ xét duyệt', 'DA_DUYET' => 'Đã duyệt', 'TU_CHOI' => 'Từ chối',
    'DA_PHONG_VAN' => 'Đã phỏng vấn', 'DA_TIEP_NHAN' => 'Đã tiếp nhận',
    'DANG_THUC_TAP' => 'Đang thực tập', 'HOAN_THANH' => 'Hoàn thành',
];
$registrations = [];
$evaluations = [];
$pendingReports = 0;
foreach ($resultRows as $row) {
    $key = (string) $row['MA_DANG_KY'];
    if (!isset($registrations[$key])) {
        $registrations[$key] = [
            'code' => $key, 'period' => $row['TEN_DOT'], 'semester' => $row['HOC_KY'],
            'company' => $row['TEN_DN'], 'status' => $row['TRANG_THAI_THUC_TAP'],
            'start' => $row['NGAY_BAT_DAU'], 'end' => $row['NGAY_KET_THUC'],
        ];
    }
    if (!empty($row['MA_BC'])) {
        if (!empty($row['MA_DG'])) $evaluations[(string) $row['MA_DG']] = $row;
        else $pendingReports++;
    }
}
$scoreValues = array_map(static fn($r) => (float) $r['DIEM'], array_values($evaluations));
$averageScore = $scoreValues ? array_sum($scoreValues) / count($scoreValues) : null;
?>
<link rel="stylesheet" href="<?= e(asset('css/student-results-evaluation.css')) ?>">
<section class="results-page">
  <header class="results-heading">
    <div><p class="results-eyebrow">QUÁ TRÌNH THỰC TẬP / ĐÁNH GIÁ</p><h1>Kết quả và đánh giá</h1><p>Theo dõi các đánh giá báo cáo đã được giảng viên công bố.</p></div>
    <span class="results-heading-icon material-symbols-outlined">workspace_premium</span>
  </header>

  <div class="results-summary-grid">
    <article class="results-summary-card"><span class="material-symbols-outlined">fact_check</span><div><small>Đợt thực tập</small><strong><?= count($registrations) ?></strong><p>Hồ sơ thực tập của bạn</p></div></article>
    <article class="results-summary-card"><span class="material-symbols-outlined">grading</span><div><small>Báo cáo đã đánh giá</small><strong><?= count($evaluations) ?></strong><p>Đánh giá đã công bố</p></div></article>
    <article class="results-summary-card"><span class="material-symbols-outlined">hourglass_top</span><div><small>Báo cáo chưa có kết quả công bố</small><strong><?= $pendingReports ?></strong><p>Chưa có đánh giá công khai</p></div></article>
    <article class="results-summary-card is-score"><span class="material-symbols-outlined">star</span><div><small>Điểm trung bình báo cáo đã công bố</small><strong><?= $averageScore === null ? '—' : e(number_format($averageScore, 2)) ?></strong><p><?= $averageScore === null ? 'Chưa có dữ liệu đánh giá' : 'Trung bình các báo cáo được công bố, không phải điểm tổng kết toàn kỳ' ?></p></div></article>
  </div>

  <section class="results-section">
    <div class="results-section-heading"><div><h2>Tình trạng thực tập</h2><p>Thông tin theo từng hồ sơ đăng ký thực tập.</p></div></div>
    <?php if ($registrations === []): ?>
      <div class="results-empty"><span class="material-symbols-outlined">school</span><strong>Chưa có hồ sơ thực tập</strong><p>Thông tin đợt thực tập sẽ xuất hiện tại đây khi bạn có hồ sơ đăng ký.</p></div>
    <?php else: ?>
      <div class="results-registration-list">
        <?php foreach ($registrations as $reg): ?>
          <article class="results-registration">
            <div><strong><?= e($reg['period']) ?></strong><p><?= e($reg['semester']) ?> · <?= e($reg['company']) ?></p><small><?= e($reg['code']) ?></small></div>
            <span class="results-status <?= $reg['status'] === 'HOAN_THANH' ? 'is-success' : 'is-info' ?>"><?= e($statusLabels[$reg['status']] ?? $reg['status']) ?></span>
            <small class="results-period-date"><?= e(date('d/m/Y', strtotime($reg['start']))) ?> – <?= e(date('d/m/Y', strtotime($reg['end']))) ?></small>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="results-section">
    <div class="results-section-heading"><div><h2>Đánh giá báo cáo đã công bố</h2><p>Chỉ hiển thị dữ liệu có trạng thái <code>DA_CONG_BO</code>.</p></div><span class="results-count"><?= count($evaluations) ?> kết quả</span></div>
    <?php if ($evaluations === []): ?>
      <div class="results-empty"><span class="material-symbols-outlined">rate_review</span><strong>Chưa có kết quả đánh giá được công bố</strong><p>Điểm và nhận xét sẽ hiển thị sau khi giảng viên công bố đánh giá.</p></div>
    <?php else: ?>
      <div class="results-evaluation-list">
        <?php foreach ($evaluations as $evaluation): ?>
          <article class="results-evaluation-card">
            <div class="results-evaluation-top">
              <div><span class="results-published-tag"><span></span>Đã công bố</span><h3><?= e($evaluation['TIEU_DE']) ?></h3><p><?= e($evaluation['TEN_DOT']) ?> · <?= e($evaluation['TEN_DN']) ?></p></div>
              <div class="results-score"><strong><?= e(number_format((float) $evaluation['DIEM'], 2)) ?></strong><small>/ 10</small></div>
            </div>
            <div class="results-evaluation-meta">
              <span><span class="material-symbols-outlined">person</span><?= e($evaluation['TEN_GIANG_VIEN'] ?: 'Giảng viên') ?></span>
              <span><span class="material-symbols-outlined">calendar_today</span><?= e(date('d/m/Y', strtotime($evaluation['NGAY_DANH_GIA']))) ?></span>
              <span><span class="material-symbols-outlined">upload_file</span>Nộp ngày <?= e(date('d/m/Y', strtotime($evaluation['NGAY_NOP']))) ?></span>
            </div>
            <div class="results-comment"><strong>Nhận xét của giảng viên</strong><p><?= nl2br(e($evaluation['NHAN_XET'])) ?></p></div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <p class="results-disclaimer"><span class="material-symbols-outlined">info</span>Database hiện lưu điểm và nhận xét theo từng báo cáo. Chưa có bảng tiêu chí, trọng số, điểm tổng kết toàn kỳ, đánh giá riêng của doanh nghiệp hoặc lịch sử sự kiện đánh giá; vì vậy trang không tự tính hay hiển thị các thông tin đó.</p>
</section>

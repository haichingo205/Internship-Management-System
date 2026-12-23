<?php
declare(strict_types=1);

$reports = is_array($reports ?? null) ? $reports : [];
$assignments = is_array($assignments ?? null) ? $assignments : [];
$latestFeedback = is_array($latestFeedback ?? null) ? $latestFeedback : null;
$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$selectedReport = is_array($selectedReport ?? null) ? $selectedReport : null;
$formMode = (string) ($formMode ?? '');
$filterType = (string) ($filterType ?? 'all');
$searchQuery = (string) ($searchQuery ?? '');
$formatDate = static function (mixed $value, bool $withTime = false): string {
    if (!is_string($value) || $value === '') return 'Chưa cập nhật';
    try { return (new DateTimeImmutable($value))->format($withTime ? 'd/m/Y H:i' : 'd/m/Y'); }
    catch (Throwable) { return 'Chưa cập nhật'; }
};
$display = static fn (mixed $value): string => trim((string) ($value ?? '')) !== '' ? (string) $value : 'Chưa cập nhật';
$isEditing = $formMode === 'edit' && $selectedReport !== null;
$formTitle = (string) ($oldInput['title'] ?? ($isEditing ? $selectedReport['TIEU_DE'] : ''));
$formContent = (string) ($oldInput['content'] ?? ($isEditing ? $selectedReport['NOI_DUNG'] : ''));
$formAssignment = (string) ($oldInput['ma_dang_ky'] ?? ($isEditing ? $selectedReport['MA_DANG_KY'] : ($assignments[0]['MA_DANG_KY'] ?? '')));
$canCreate = $assignments !== [];
$typeOptions = [
    'all' => 'Tất cả loại báo cáo',
    'weekly' => 'Báo cáo tuần',
    'periodic' => 'Báo cáo định kỳ',
    'final' => 'Báo cáo tổng kết',
    'other' => 'Báo cáo khác',
];
?>
<link rel="stylesheet" href="<?= e(asset('css/student-report-management.css')) ?>">
<script defer src="<?= e(asset('js/student-report-management.js')) ?>"></script>

<section class="sr-page">
  <header class="sr-heading">
    <div>
      <p class="sr-eyebrow">QUÁ TRÌNH THỰC TẬP <span>/</span> HỒ SƠ &amp; ĐÁNH GIÁ</p>
      <h1>Quản lý báo cáo thực tập</h1>
      <p class="sr-subtitle">Nộp báo cáo gắn với hồ sơ thực tập đã được tiếp nhận, theo dõi trạng thái và xem đánh giá đã công bố từ giảng viên.</p>
    </div>
    <button type="button" class="sr-button sr-button-primary" data-open-report-modal <?= $canCreate ? '' : 'disabled' ?>>
      <span class="material-symbols-outlined" aria-hidden="true">upload_file</span> Nộp báo cáo mới
    </button>
  </header>

  <?php if (($flashMessage ?? '') !== ''): ?>
    <div class="sr-alert <?= ($flashType ?? '') === 'success' ? 'is-success' : 'is-error' ?>" role="status">
      <span class="material-symbols-outlined" aria-hidden="true"><?= ($flashType ?? '') === 'success' ? 'check_circle' : 'error' ?></span>
      <p><?= e($flashMessage) ?></p>
    </div>
  <?php endif; ?>

  <section class="sr-guidance">
    <div class="sr-guidance-icon"><span class="material-symbols-outlined" aria-hidden="true">info</span></div>
    <div>
      <strong>Hướng dẫn nộp báo cáo</strong>
      <p>Chọn đúng hồ sơ thực tập đã được tiếp nhận, nhập tiêu đề và nội dung báo cáo. Tệp đính kèm hỗ trợ PDF hoặc DOCX, tối đa 15 MB. Hạn nộp không được hiển thị vì database hiện chưa lưu lịch hạn báo cáo.</p>
    </div>
    <div class="sr-guidance-count"><strong><?= (int) ($reportCount ?? 0) ?></strong><span>Báo cáo đã ghi nhận</span></div>
  </section>

  <?php if (!$canCreate): ?>
    <section class="sr-assignment-warning">
      <span class="material-symbols-outlined" aria-hidden="true">event_busy</span>
      <div><strong>Chưa có hồ sơ thực tập hợp lệ để nộp báo cáo</strong><p>Chức năng nộp báo cáo chỉ áp dụng cho hồ sơ có trạng thái Đã tiếp nhận, Đang thực tập hoặc Hoàn thành. Bạn vẫn có thể xem các báo cáo đã có.</p><a href="<?= e(route_url('theo-doi-dang-ky')) ?>">Xem theo dõi đăng ký <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a></div>
    </section>
  <?php endif; ?>

  <section class="sr-card sr-list-card">
    <div class="sr-list-header">
      <div><h2>Danh sách báo cáo thực tập</h2><p><?= count($reports) ?> kết quả · Tổng cộng <?= (int) ($reportCount ?? 0) ?> báo cáo</p></div>
      <form method="get" action="<?= e(base_url() . '/') ?>" class="sr-filters" role="search">
        <input type="hidden" name="page" value="bao-cao-thuc-tap">
        <label class="sr-search"><span class="material-symbols-outlined" aria-hidden="true">search</span><input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Tìm tiêu đề, nội dung, mã báo cáo..." aria-label="Tìm báo cáo"></label>
        <select name="type" aria-label="Lọc theo loại báo cáo" data-report-filter>
          <?php foreach ($typeOptions as $value => $label): ?><option value="<?= e($value) ?>" <?= $filterType === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <button class="sr-button sr-button-light" type="submit">Lọc</button>
        <?php if ($searchQuery !== '' || $filterType !== 'all'): ?><a class="sr-clear-filter" href="<?= e(route_url('bao-cao-thuc-tap')) ?>">Xóa lọc</a><?php endif; ?>
      </form>
    </div>

    <?php if ($reports === []): ?>
      <div class="sr-empty">
        <span class="material-symbols-outlined" aria-hidden="true">description</span>
        <?php if (($reportCount ?? 0) > 0): ?>
          <h3>Không tìm thấy báo cáo phù hợp</h3><p>Thử thay đổi từ khóa hoặc loại báo cáo đang lọc.</p>
        <?php else: ?>
          <h3>Bạn chưa có báo cáo thực tập nào</h3><p>Nộp báo cáo đầu tiên để lưu nội dung và tệp đính kèm vào hồ sơ thực tập của bạn.</p>
          <button type="button" class="sr-button sr-button-primary" data-open-report-modal <?= $canCreate ? '' : 'disabled' ?>>Nộp báo cáo mới</button>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="sr-table-wrap">
        <table class="sr-table">
          <thead><tr><th>Tiêu đề báo cáo</th><th>Loại báo cáo</th><th>Ngày nộp</th><th>Tệp đính kèm</th><th>Trạng thái</th><th class="sr-actions-heading">Thao tác</th></tr></thead>
          <tbody>
          <?php foreach ($reports as $report): ?>
            <?php
              $status = (string) $report['TRANG_THAI'];
              $type = (string) $report['LOAI_BAO_CAO'];
              $hasFile = !empty($report['FILE_AVAILABLE']);
              $reportId = (string) $report['MA_BC'];
            ?>
            <tr>
              <td class="sr-title-cell"><strong><?= e($report['TIEU_DE']) ?></strong><small>Mã báo cáo: <?= e($reportId) ?> · Hồ sơ: <?= e($report['MA_DANG_KY']) ?></small></td>
              <td><span class="sr-type-label"><?= e(StudentReportManagement::typeLabel($type)) ?></span></td>
              <td class="sr-date"><?= e($formatDate($report['NGAY_NOP'], true)) ?></td>
              <td>
                <?php if ($hasFile): ?>
                  <a class="sr-file-link" href="<?= e(route_url('bao-cao-thuc-tap') . '&report_action=download&id=' . rawurlencode($reportId)) ?>"><span class="material-symbols-outlined" aria-hidden="true">attach_file</span><?= e(strtoupper((string) pathinfo((string) $report['FILE_DINH_KEM'], PATHINFO_EXTENSION))) ?> <span class="sr-download-hint">Tải xuống</span></a>
                <?php elseif (trim((string) ($report['FILE_DINH_KEM'] ?? '')) !== ''): ?>
                  <span class="sr-file-missing"><span class="material-symbols-outlined" aria-hidden="true">cloud_off</span>Tệp không khả dụng</span>
                <?php else: ?><span class="sr-muted">Chưa đính kèm tệp</span><?php endif; ?>
              </td>
              <td><span class="sr-status <?= e(StudentReportManagement::statusClass($status)) ?>"><?= e(StudentReportManagement::statusLabel($status)) ?></span></td>
              <td class="sr-row-actions">
                <details class="sr-detail-menu"><summary aria-label="Xem nội dung báo cáo"><span class="material-symbols-outlined" aria-hidden="true">visibility</span></summary><div class="sr-report-detail"><strong><?= e($report['TIEU_DE']) ?></strong><p><?= nl2br(e($report['NOI_DUNG'])) ?></p><?php if (!empty($report['MA_DG'])): ?><div class="sr-inline-feedback"><strong>Đánh giá đã công bố · <?= e(number_format((float) $report['DIEM'], 2, ',', '.')) ?>/10</strong><p><?= e($report['NHAN_XET']) ?></p></div><?php endif; ?></div></details>
                <?php if ($hasFile): ?>
                  <?php if (strtolower((string) pathinfo((string) $report['FILE_DINH_KEM'], PATHINFO_EXTENSION)) === 'pdf'): ?><a class="sr-icon-action" title="Xem trước PDF" aria-label="Xem trước PDF" target="_blank" rel="noopener" href="<?= e(route_url('bao-cao-thuc-tap') . '&report_action=preview&id=' . rawurlencode($reportId)) ?>"><span class="material-symbols-outlined" aria-hidden="true">open_in_new</span></a><?php endif; ?>
                  <a class="sr-icon-action" title="Tải tệp" aria-label="Tải tệp" href="<?= e(route_url('bao-cao-thuc-tap') . '&report_action=download&id=' . rawurlencode($reportId)) ?>"><span class="material-symbols-outlined" aria-hidden="true">download</span></a>
                <?php endif; ?>
                <?php if (!empty($report['CAN_CAP_NHAT'])): ?><a class="sr-update-link" href="<?= e(route_url('bao-cao-thuc-tap') . '&action=edit&id=' . rawurlencode($reportId)) ?>"><span class="material-symbols-outlined" aria-hidden="true">edit</span>Cập nhật</a><?php else: ?><span class="sr-locked" title="Báo cáo đang chấm hoặc đã chấm"><span class="material-symbols-outlined" aria-hidden="true">lock</span></span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="sr-card sr-feedback-card">
    <div class="sr-feedback-heading"><div class="sr-feedback-icon"><span class="material-symbols-outlined" aria-hidden="true">rate_review</span></div><div><h2>Nhận xét của giảng viên</h2><p>Chỉ hiển thị đánh giá đã được công bố chính thức.</p></div></div>
    <?php if ($latestFeedback === null): ?>
      <div class="sr-feedback-empty"><span class="material-symbols-outlined" aria-hidden="true">hourglass_empty</span><div><strong>Chưa có nhận xét hoặc đánh giá được công bố</strong><p>Khi giảng viên công bố kết quả, điểm và nhận xét sẽ xuất hiện tại đây. Nội dung đánh giá ở trạng thái Nháp không được hiển thị.</p></div></div>
    <?php else: ?>
      <div class="sr-feedback-report"><span>Báo cáo được đánh giá</span><strong><?= e($latestFeedback['TIEU_DE']) ?></strong></div>
      <div class="sr-feedback-meta"><span><span class="material-symbols-outlined" aria-hidden="true">person</span><?= e($display($latestFeedback['TEN_GIANG_VIEN'] ?? null)) ?></span><span><span class="material-symbols-outlined" aria-hidden="true">calendar_today</span><?= e($formatDate($latestFeedback['NGAY_DANH_GIA'] ?? null)) ?></span><span class="sr-score"><span class="material-symbols-outlined" aria-hidden="true">grade</span><?= e(number_format((float) $latestFeedback['DIEM'], 2, ',', '.')) ?>/10</span></div>
      <blockquote class="sr-feedback-quote"><?= nl2br(e($latestFeedback['NHAN_XET'])) ?></blockquote>
    <?php endif; ?>
  </section>
</section>

<dialog class="sr-modal" id="report-modal" aria-labelledby="report-modal-title" data-auto-open="<?= ($formMode === 'create' || $isEditing) ? '1' : '0' ?>">
  <form method="post" action="<?= e(route_url('bao-cao-thuc-tap')) ?>" enctype="multipart/form-data" class="sr-modal-form" data-report-form>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
    <input type="hidden" name="report_id" value="<?= e($isEditing ? $selectedReport['MA_BC'] : '') ?>">
    <input type="hidden" name="return_q" value="<?= e($searchQuery) ?>">
    <input type="hidden" name="return_type" value="<?= e($filterType) ?>">
    <header class="sr-modal-header"><div><span class="sr-eyebrow">BÁO CÁO THỰC TẬP</span><h2 id="report-modal-title"><?= $isEditing ? 'Cập nhật báo cáo' : 'Nộp báo cáo mới' ?></h2><p><?= $isEditing ? 'Chỉnh sửa báo cáo được phép cập nhật.' : 'Điền thông tin báo cáo và tải lên tệp đính kèm nếu có.' ?></p></div><button type="button" class="sr-modal-close" data-close-report-modal aria-label="Đóng"><span class="material-symbols-outlined" aria-hidden="true">close</span></button></header>
    <div class="sr-modal-body">
      <label class="sr-field"><span>Hồ sơ thực tập <b>*</b></span>
        <?php if ($isEditing): ?>
          <input type="hidden" name="ma_dang_ky" value="<?= e($formAssignment) ?>"><input type="text" value="<?= e($formAssignment) ?>" disabled>
          <small>Không thể chuyển báo cáo sang hồ sơ thực tập khác.</small>
        <?php else: ?>
          <select name="ma_dang_ky" required <?= !$canCreate ? 'disabled' : '' ?>>
            <?php foreach ($assignments as $assignment): ?><option value="<?= e($assignment['MA_DANG_KY']) ?>" <?= $formAssignment === (string) $assignment['MA_DANG_KY'] ? 'selected' : '' ?>><?= e($assignment['TEN_DOT']) ?> · <?= e($assignment['MA_DANG_KY']) ?> · <?= e($assignment['TRANG_THAI']) ?></option><?php endforeach; ?>
          </select>
        <?php endif; ?>
      </label>
      <label class="sr-field"><span>Tiêu đề báo cáo <b>*</b></span><input type="text" name="title" maxlength="255" required value="<?= e($formTitle) ?>" placeholder="Ví dụ: Báo cáo tuần 1 – Công việc đã thực hiện"></label>
      <label class="sr-field"><span>Nội dung báo cáo <b>*</b></span><textarea name="content" rows="7" required placeholder="Trình bày công việc, kết quả, vấn đề gặp phải và nội dung liên quan..." ><?= e($formContent) ?></textarea></label>
      <div class="sr-field"><span>Tệp báo cáo <?= $isEditing ? '(không bắt buộc khi giữ tệp hiện tại)' : '(không bắt buộc)' ?></span>
        <label class="sr-upload-zone" for="report-file-input"><span class="material-symbols-outlined" aria-hidden="true">cloud_upload</span><strong>Chọn tệp PDF hoặc DOCX</strong><small>Tối đa 15 MB · Tệp được lưu riêng tư trong hệ thống</small><span class="sr-selected-file" data-selected-file>Chưa chọn tệp mới</span></label>
        <input class="sr-file-input" id="report-file-input" type="file" name="report_file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" data-report-file>
        <button type="button" class="sr-clear-file" data-clear-report-file hidden>Xóa tệp đã chọn</button>
        <small data-file-error class="sr-file-error" aria-live="polite"></small>
        <?php if ($isEditing && trim((string) ($selectedReport['FILE_DINH_KEM'] ?? '')) !== ''): ?><small>Tệp hiện tại: <?= !empty($selectedReport['FILE_DINH_KEM']) ? 'được giữ nguyên nếu không chọn tệp mới' : 'không có' ?>.</small><?php endif; ?>
      </div>
    </div>
    <footer class="sr-modal-footer"><button type="button" class="sr-button sr-button-light" data-close-report-modal>Hủy</button><button type="submit" class="sr-button sr-button-primary" data-submit-report <?= (!$isEditing && !$canCreate) ? 'disabled' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">send</span><span data-submit-label><?= $isEditing ? 'Lưu cập nhật' : 'Xác nhận nộp báo cáo' ?></span></button></footer>
  </form>
</dialog>

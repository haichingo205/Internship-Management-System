<?php
declare(strict_types=1);

/** @var array $assignments @var array $diaries @var array $weekOptions @var array $formWeeks */
$assignments = is_array($assignments ?? null) ? $assignments : [];
$diaries = is_array($diaries ?? null) ? $diaries : [];
$weekOptions = is_array($weekOptions ?? null) ? $weekOptions : [];
$formWeeks = is_array($formWeeks ?? null) ? $formWeeks : [];
$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$selectedDiary = is_array($selectedDiary ?? null) ? $selectedDiary : null;
$formMode = (string) ($formMode ?? '');
$selectedAction = (string) ($selectedAction ?? '');
$formatDate = static function (mixed $value): string {
    if (!is_string($value) || $value === '') return 'Chưa cập nhật';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10));
    return $date ? $date->format('d/m/Y') : 'Chưa cập nhật';
};
$display = static fn (mixed $value): string => trim((string) ($value ?? '')) !== '' ? (string) $value : 'Chưa cập nhật';
$editValues = [
    'ma_dang_ky' => (string) ($oldInput['ma_dang_ky'] ?? ($selectedDiary['MA_DANG_KY_SUY_RA'] ?? '')),
    'ngay' => (string) ($oldInput['ngay'] ?? ($selectedDiary['NGAY'] ?? '')),
    'tuan' => (string) ($oldInput['tuan'] ?? ($selectedDiary['TUAN'] ?? '')),
    'cong_viec' => (string) ($oldInput['cong_viec'] ?? ($selectedDiary['CONG_VIEC'] ?? '')),
    'ky_nang' => (string) ($oldInput['ky_nang'] ?? ($selectedDiary['KY_NANG'] ?? '')),
    'kho_khan' => (string) ($oldInput['kho_khan'] ?? ($selectedDiary['KHO_KHAN'] ?? '')),
    'giai_phap' => (string) ($oldInput['giai_phap'] ?? ($selectedDiary['GIAI_PHAP'] ?? '')),
    'tien_do' => (string) ($oldInput['tien_do'] ?? ($selectedDiary['TIEN_DO'] ?? '')),
];
$canCreate = $assignments !== [] && $formWeeks !== [];
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-diary.css')) ?>">
<script defer src="<?= e(asset('js/student-internship-diary.js')) ?>"></script>

<section class="diary-page">
  <header class="diary-heading">
    <div>
      <p class="diary-eyebrow">QUÁ TRÌNH THỰC TẬP <span>/</span> GHI CHÉP HÀNG TUẦN</p>
      <h1>Nhật ký thực tập</h1>
      <p class="diary-subtitle">Ghi chép chi tiết công việc đã thực hiện, kỹ năng học được, khó khăn và giải pháp theo từng tuần. Nhật ký là ghi chép công việc, tách biệt với Báo cáo thực tập.</p>
    </div>
    <button type="button" class="diary-button diary-button-primary" data-open-diary-form <?= $canCreate ? '' : 'disabled' ?>>
      <span class="material-symbols-outlined" aria-hidden="true">add</span>
      Thêm nhật ký mới
    </button>
  </header>

  <?php if (($flashMessage ?? '') !== ''): ?>
    <div class="diary-alert <?= ($flashType ?? '') === 'success' ? 'is-success' : 'is-error' ?>" role="status">
      <span class="material-symbols-outlined" aria-hidden="true"><?= ($flashType ?? '') === 'success' ? 'check_circle' : 'error' ?></span>
      <p><?= e($flashMessage) ?></p>
    </div>
  <?php endif; ?>

  <section class="diary-schema-note">
    <span class="material-symbols-outlined" aria-hidden="true">info</span>
    <div>
      <strong>Lưu ý về dữ liệu nhật ký</strong>
      <p>Database hiện lưu nhật ký theo mã sinh viên, ngày, nội dung, tiến độ và trạng thái duyệt; chưa có cột riêng cho tuần hoặc mã hồ sơ. Tuần được tính từ ngày ghi nhận và đợt thực tập chính thức nếu ngày đó khớp duy nhất một đợt. Các phần kỹ năng, khó khăn và giải pháp được lưu thành các mục có nhãn trong trường nội dung hiện có; không thay đổi cấu trúc database.</p>
    </div>
  </section>

  <?php if ($assignments === []): ?>
    <section class="diary-assignment-warning">
      <span class="material-symbols-outlined" aria-hidden="true">event_busy</span>
      <div>
        <strong>Bạn chưa có đợt thực tập được tiếp nhận chính thức</strong>
        <p>Bạn vẫn có thể xem các nhật ký cũ của mình, nhưng chưa thể tạo hoặc cập nhật nhật ký mới vì hệ thống chưa xác định được thời gian thực tập chính thức.</p>
        <a href="<?= e(route_url('thong-tin-thuc-tap')) ?>">Xem thông tin thực tập <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
      </div>
    </section>
  <?php endif; ?>

  <section class="diary-toolbar">
    <div>
      <h2>Lịch sử nhật ký</h2>
      <p><?= (int) count($diaries) ?> / <?= (int) ($allDiaryCount ?? count($diaries)) ?> mục nhật ký</p>
    </div>
    <form method="get" action="<?= e(base_url() . '/') ?>" class="diary-filter-form">
      <input type="hidden" name="page" value="nhat-ky-thuc-tap">
      <label for="diary-week-filter">Lọc theo tuần</label>
      <select id="diary-week-filter" name="week" onchange="this.form.submit()">
        <option value="all" <?= ($filterWeek ?? 'all') === 'all' ? 'selected' : '' ?>>Tất cả các tuần</option>
        <?php foreach ($weekOptions as $option): ?>
          <option value="<?= e($option['value']) ?>" <?= ($filterWeek ?? '') === $option['value'] ? 'selected' : '' ?>><?= e($option['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </section>

  <?php if ($diaries === []): ?>
    <section class="diary-empty">
      <div class="diary-empty-icon"><span class="material-symbols-outlined" aria-hidden="true">edit_calendar</span></div>
      <?php if ((int) ($allDiaryCount ?? 0) > 0): ?>
        <h2>Không có nhật ký trong tuần này</h2>
        <p>Chưa tìm thấy mục nhật ký nào phù hợp với bộ lọc đã chọn.</p>
        <a class="diary-button diary-button-secondary" href="<?= e(route_url('nhat-ky-thuc-tap')) ?>">Xem tất cả nhật ký</a>
      <?php else: ?>
        <h2>Bạn chưa có nhật ký thực tập nào</h2>
        <p>Hãy tạo nhật ký đầu tiên để ghi lại công việc, kỹ năng và những điều bạn học được trong quá trình thực tập.</p>
        <button type="button" class="diary-button diary-button-primary" data-open-diary-form <?= $canCreate ? '' : 'disabled' ?>>
          <span class="material-symbols-outlined" aria-hidden="true">add</span> Thêm nhật ký mới
        </button>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <div class="diary-list">
      <?php foreach ($diaries as $diary): ?>
        <article class="diary-entry">
          <div class="diary-entry-top">
            <div class="diary-entry-date">
              <span class="diary-week-chip"><?= e($diary['TUAN_LABEL']) ?></span>
              <span class="diary-date-text"><span class="material-symbols-outlined" aria-hidden="true">calendar_today</span><?= e($formatDate($diary['NGAY'])) ?></span>
            </div>
            <span class="diary-status <?= e(StudentInternshipDiary::statusClass((string) $diary['TRANG_THAI_DUYET'])) ?>"><?= e(StudentInternshipDiary::statusLabel((string) $diary['TRANG_THAI_DUYET'])) ?></span>
          </div>
          <h3><?= e($diary['TIEU_DE_HIEN_THI']) ?></h3>
          <p class="diary-entry-period">
            <span class="material-symbols-outlined" aria-hidden="true">business</span>
            <?= e($display($diary['TEN_DOT_SUY_RA'] ?? null)) ?>
            <?php if (!empty($diary['WEEK_RANGE'])): ?><span class="diary-dot">·</span><?= e($diary['WEEK_RANGE']) ?><?php endif; ?>
          </p>
          <div class="diary-entry-content">
            <div>
              <span class="diary-content-label">Công việc đã thực hiện</span>
              <p><?= nl2br(e($diary['CONG_VIEC'])) ?></p>
            </div>
            <?php if (trim((string) $diary['KY_NANG']) !== ''): ?>
              <div><span class="diary-content-label">Kỹ năng học được</span><p><?= nl2br(e($diary['KY_NANG'])) ?></p></div>
            <?php endif; ?>
            <?php if (trim((string) $diary['KHO_KHAN']) !== ''): ?>
              <div><span class="diary-content-label">Khó khăn gặp phải</span><p><?= nl2br(e($diary['KHO_KHAN'])) ?></p></div>
            <?php endif; ?>
            <?php if (trim((string) $diary['GIAI_PHAP']) !== ''): ?>
              <div><span class="diary-content-label">Giải pháp &amp; ghi chú</span><p><?= nl2br(e($diary['GIAI_PHAP'])) ?></p></div>
            <?php endif; ?>
          </div>
          <?php if (trim((string) $diary['TIEN_DO']) !== ''): ?>
            <div class="diary-progress-note"><span class="material-symbols-outlined" aria-hidden="true">trending_up</span><span>Tiến độ ghi nhận:</span><strong><?= e($diary['TIEN_DO']) ?></strong></div>
          <?php endif; ?>
          <footer class="diary-entry-actions">
            <a href="<?= e(route_url('nhat-ky-thuc-tap') . '&action=view&id=' . rawurlencode((string) $diary['MA_NK']) . '&week=' . rawurlencode((string) ($filterWeek ?? 'all'))) ?>" class="diary-text-action"><span class="material-symbols-outlined" aria-hidden="true">visibility</span> Xem chi tiết</a>
            <?php if (!empty($diary['CAN_SUA'])): ?>
              <a href="<?= e(route_url('nhat-ky-thuc-tap') . '&action=edit&id=' . rawurlencode((string) $diary['MA_NK']) . '&week=' . rawurlencode((string) ($filterWeek ?? 'all'))) ?>" class="diary-text-action"><span class="material-symbols-outlined" aria-hidden="true">edit</span> Sửa</a>
              <button type="button" class="diary-text-action is-danger" data-delete-diary="<?= e($diary['MA_NK']) ?>" data-delete-title="<?= e($diary['TIEU_DE_HIEN_THI']) ?>"><span class="material-symbols-outlined" aria-hidden="true">delete</span> Xóa</button>
            <?php else: ?>
              <span class="diary-readonly-note">Nhật ký đã duyệt – chỉ xem</span>
            <?php endif; ?>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <section class="diary-report-link">
    <div class="diary-report-icon"><span class="material-symbols-outlined" aria-hidden="true">description</span></div>
    <div>
      <h3>Nhật ký và Báo cáo thực tập là hai nội dung riêng biệt</h3>
      <p>Nhật ký ghi lại công việc theo từng ngày/tuần. Báo cáo là tài liệu tổng hợp kết quả thực tập theo yêu cầu của nhà trường.</p>
    </div>
    <a href="<?= e(route_url('bao-cao-thuc-tap')) ?>">Chuyển tới Báo cáo thực tập <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
  </section>
</section>

<!-- Modal thêm / chỉnh sửa -->
<div class="diary-modal <?= $formMode !== '' ? 'is-open' : '' ?>" id="diary-form-modal" aria-hidden="<?= $formMode !== '' ? 'false' : 'true' ?>">
  <div class="diary-modal-backdrop" data-close-diary-modal></div>
  <section class="diary-modal-panel" role="dialog" aria-modal="true" aria-labelledby="diary-modal-title">
    <header class="diary-modal-header">
      <div><p class="diary-eyebrow">NHẬT KÝ HÀNG TUẦN</p><h2 id="diary-modal-title"><?= $formMode === 'edit' ? 'Chỉnh sửa nhật ký' : 'Ghi nhật ký thực tập' ?></h2></div>
      <button type="button" class="diary-icon-button" aria-label="Đóng" data-close-diary-modal><span class="material-symbols-outlined">close</span></button>
    </header>
    <form method="post" action="<?= e(route_url('nhat-ky-thuc-tap')) ?>" id="diary-entry-form">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="diary_id" value="<?= e($formMode === 'edit' ? (string) ($selectedDiary['MA_NK'] ?? '') : '') ?>">
      <input type="hidden" name="return_week" value="<?= e((string) ($filterWeek ?? 'all')) ?>">
      <div class="diary-form-body">
        <?php if (!$canCreate): ?>
          <div class="diary-form-warning">Chưa có đợt thực tập chính thức hợp lệ nên chưa thể lưu nhật ký mới.</div>
        <?php else: ?>
          <div class="diary-form-grid">
            <label class="diary-field diary-field-full">Đợt thực tập <span>*</span>
              <select name="ma_dang_ky" id="diary-assignment" required>
                <option value="">Chọn đợt thực tập</option>
                <?php foreach ($assignments as $assignment): ?>
                  <option value="<?= e($assignment['MA_DANG_KY']) ?>"
                    data-start="<?= e($assignment['NGAY_BAT_DAU']) ?>"
                    data-end="<?= e($assignment['NGAY_KET_THUC']) ?>"
                    <?= $editValues['ma_dang_ky'] === (string) $assignment['MA_DANG_KY'] ? 'selected' : '' ?>>
                    <?= e($assignment['TEN_DOT']) ?> (<?= e($formatDate($assignment['NGAY_BAT_DAU'])) ?> – <?= e($formatDate($assignment['NGAY_KET_THUC'])) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="diary-field">Tuần thứ <span>*</span>
              <select name="tuan" id="diary-week" required>
                <option value="">Chọn tuần</option>
                <?php foreach ($formWeeks as $week): ?>
                  <option value="<?= e((string) $week['week']) ?>" data-assignment="<?= e($week['assignment_code']) ?>"
                    <?= $editValues['ma_dang_ky'] === $week['assignment_code'] && $editValues['tuan'] === (string) $week['week'] ? 'selected' : '' ?>>
                    <?= e($week['label']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="diary-field">Ngày ghi nhận <span>*</span>
              <input type="date" name="ngay" id="diary-date" required value="<?= e($editValues['ngay']) ?>">
            </label>
          </div>
          <label class="diary-field">Công việc đã hoàn thành <span>*</span>
            <textarea name="cong_viec" rows="4" required maxlength="20000" placeholder="Mô tả công việc bạn đã thực hiện trong ngày/tuần..."><?= e($editValues['cong_viec']) ?></textarea>
          </label>
          <label class="diary-field">Kỹ năng học được
            <textarea name="ky_nang" rows="3" maxlength="20000" placeholder="Các kiến thức, công cụ hoặc kỹ năng mới..."><?= e($editValues['ky_nang']) ?></textarea>
          </label>
          <label class="diary-field">Khó khăn gặp phải
            <textarea name="kho_khan" rows="3" maxlength="20000" placeholder="Những khó khăn hoặc vấn đề phát sinh..."><?= e($editValues['kho_khan']) ?></textarea>
          </label>
          <label class="diary-field">Giải pháp &amp; ghi chú
            <textarea name="giai_phap" rows="3" maxlength="20000" placeholder="Cách bạn giải quyết vấn đề hoặc ghi chú thêm..."><?= e($editValues['giai_phap']) ?></textarea>
          </label>
          <label class="diary-field">Tiến độ / kết quả ghi nhận <small>(tối đa 100 ký tự)</small>
            <input type="text" name="tien_do" maxlength="100" value="<?= e($editValues['tien_do']) ?>" placeholder="Ví dụ: Đã hoàn thành phần giao diện đăng nhập">
          </label>
          <p class="diary-field-hint">Ngày và tuần được đối chiếu ở máy chủ với thời gian của đợt thực tập. Có thể tạo nhiều nhật ký trong cùng một tuần.</p>
        <?php endif; ?>
      </div>
      <footer class="diary-modal-footer">
        <button type="button" class="diary-button diary-button-secondary" data-close-diary-modal>Hủy</button>
        <button type="submit" class="diary-button diary-button-primary" <?= $canCreate ? '' : 'disabled' ?>><span class="material-symbols-outlined">save</span><?= $formMode === 'edit' ? 'Lưu thay đổi' : 'Lưu nhật ký' ?></button>
      </footer>
    </form>
  </section>
</div>

<!-- Modal xem chi tiết -->
<?php if ($selectedAction === 'view' && $selectedDiary !== null): ?>
<div class="diary-modal is-open" id="diary-detail-modal" aria-hidden="false">
  <div class="diary-modal-backdrop" data-close-detail></div>
  <section class="diary-modal-panel" role="dialog" aria-modal="true" aria-labelledby="diary-detail-title">
    <header class="diary-modal-header">
      <div><p class="diary-eyebrow"><?= e($selectedDiary['MA_NK']) ?></p><h2 id="diary-detail-title">Chi tiết nhật ký</h2></div>
      <a class="diary-icon-button" href="<?= e(route_url('nhat-ky-thuc-tap') . '&week=' . rawurlencode((string) ($filterWeek ?? 'all'))) ?>" aria-label="Đóng"><span class="material-symbols-outlined">close</span></a>
    </header>
    <div class="diary-detail-body">
      <div class="diary-detail-meta">
        <span><?= e($formatDate($selectedDiary['NGAY'])) ?> · <?= !empty($selectedDiary['TUAN']) ? 'Tuần ' . e((string) $selectedDiary['TUAN']) : 'Chưa xác định tuần' ?></span>
        <span class="diary-status <?= e(StudentInternshipDiary::statusClass((string) $selectedDiary['TRANG_THAI_DUYET'])) ?>"><?= e(StudentInternshipDiary::statusLabel((string) $selectedDiary['TRANG_THAI_DUYET'])) ?></span>
      </div>
      <?php if (!empty($selectedDiary['TEN_DOT_SUY_RA'])): ?><p class="diary-detail-period"><?= e($selectedDiary['TEN_DOT_SUY_RA']) ?></p><?php endif; ?>
      <?php foreach ([
        'Công việc đã hoàn thành' => 'CONG_VIEC',
        'Kỹ năng học được' => 'KY_NANG',
        'Khó khăn gặp phải' => 'KHO_KHAN',
        'Giải pháp & ghi chú' => 'GIAI_PHAP',
        'Tiến độ / kết quả ghi nhận' => 'TIEN_DO',
      ] as $label => $key): ?>
        <?php if (trim((string) ($selectedDiary[$key] ?? '')) !== ''): ?>
          <section><h3><?= e($label) ?></h3><p><?= nl2br(e($selectedDiary[$key])) ?></p></section>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <footer class="diary-modal-footer">
      <?php if (!empty($selectedDiary['CAN_SUA'])): ?>
        <a class="diary-button diary-button-secondary" href="<?= e(route_url('nhat-ky-thuc-tap') . '&action=edit&id=' . rawurlencode((string) $selectedDiary['MA_NK']) . '&week=' . rawurlencode((string) ($filterWeek ?? 'all'))) ?>">Chỉnh sửa</a>
      <?php endif; ?>
      <a class="diary-button diary-button-primary" href="<?= e(route_url('nhat-ky-thuc-tap') . '&week=' . rawurlencode((string) ($filterWeek ?? 'all'))) ?>">Đóng</a>
    </footer>
  </section>
</div>
<?php endif; ?>

<!-- Modal xác nhận xóa -->
<div class="diary-modal" id="diary-delete-modal" aria-hidden="true">
  <div class="diary-modal-backdrop" data-close-delete></div>
  <section class="diary-modal-panel diary-delete-panel" role="dialog" aria-modal="true" aria-labelledby="delete-diary-title">
    <div class="diary-delete-icon"><span class="material-symbols-outlined">delete</span></div>
    <h2 id="delete-diary-title">Xóa mục nhật ký này?</h2>
    <p id="delete-diary-message">Mục nhật ký đã xóa sẽ không thể khôi phục.</p>
    <form method="post" action="<?= e(route_url('nhat-ky-thuc-tap')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="diary_id" id="delete-diary-id" value="">
      <input type="hidden" name="return_week" value="<?= e((string) ($filterWeek ?? 'all')) ?>">
      <footer class="diary-modal-footer">
        <button type="button" class="diary-button diary-button-secondary" data-close-delete>Giữ lại</button>
        <button type="submit" class="diary-button diary-button-danger">Xóa nhật ký</button>
      </footer>
    </form>
  </section>
</div>

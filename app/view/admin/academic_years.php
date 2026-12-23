<?php
$statusLabels = [
    'DANG_HOAT_DONG' => 'Đang hoạt động',
    'DA_KET_THUC' => 'Đã kết thúc',
    'CHUA_DIEN_RA' => 'Chưa diễn ra',
];
$statusClasses = [
    'DANG_HOAT_DONG' => 'is-approved',
    'DA_KET_THUC' => 'is-locked',
    'CHUA_DIEN_RA' => 'is-pending',
];
?>
<section class="ae-page ay-page">
  <header class="ae-heading">
    <div>
      <div class="ae-crumb">TRANG CHỦ <span>/</span> QUẢN LÝ ĐÀO TẠO</div>
      <h1>Quản lý năm học</h1>
      <p>Thiết lập các năm học dùng để tổ chức đợt thực tập.</p>
    </div>
  </header>

  <?php if (!empty($academicYearFlash['message'])): ?>
    <div class="ae-alert <?= ($academicYearFlash['type'] ?? '') === 'success' ? 'success' : 'error' ?>">
      <?= e($academicYearFlash['message']) ?>
    </div>
  <?php endif; ?>

  <div class="ay-layout">
    <form class="ae-company-card ay-form" method="post">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="<?= $editing ? 'update_academic_year' : 'create_academic_year' ?>">
      <?php if ($editing): ?>
        <input type="hidden" name="year_id" value="<?= e($editing['MA_NAM_HOC']) ?>">
      <?php endif; ?>

      <h2><?= $editing ? 'Cập nhật năm học' : 'Tạo năm học mới' ?></h2>
      <label>Mã năm học *
        <input name="year_id" value="<?= e($editing ? $editing['MA_NAM_HOC'] : $suggestedId) ?>"
               <?= $editing ? 'readonly' : '' ?> required maxlength="20">
      </label>
      <label>Tên năm học *
        <input name="name" value="<?= e($editing['TEN_NAM_HOC'] ?? '') ?>" required maxlength="100"
               placeholder="Ví dụ: Năm học 2029 - 2030">
      </label>
      <div class="ay-date-grid">
        <label>Ngày bắt đầu *<input type="date" name="start" value="<?= e($editing['NGAY_BAT_DAU'] ?? '') ?>" required></label>
        <label>Ngày kết thúc *<input type="date" name="end" value="<?= e($editing['NGAY_KET_THUC'] ?? '') ?>" required></label>
      </div>
      <label>Trạng thái *
        <select name="status" required>
          <?php foreach ($statusLabels as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= ($editing['TRANG_THAI'] ?? 'CHUA_DIEN_RA') === $value ? 'selected' : '' ?>>
              <?= e($label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="ay-form-actions">
        <button class="ae-btn ae-primary" type="submit"><?= $editing ? 'Lưu thay đổi' : 'Tạo năm học' ?></button>
        <?php if ($editing): ?>
          <a class="ae-btn ae-secondary" href="<?= e(route_url('admin-quan-ly-nam-hoc')) ?>">Hủy</a>
        <?php endif; ?>
      </div>
    </form>

    <div>
      <form class="ae-filter-card ay-filter" method="get" action="<?= e(base_url() . '/') ?>">
        <input type="hidden" name="page" value="admin-quan-ly-nam-hoc">
        <label class="ae-search">
          <span class="material-symbols-outlined">search</span>
          <input name="q" value="<?= e($filters['q']) ?>" placeholder="Tìm mã hoặc tên năm học...">
        </label>
        <label>
          <span class="ae-filter-label">Trạng thái</span>
          <select name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statusLabels as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="ae-btn ae-primary">Lọc</button>
        <a class="ae-reset" href="<?= e(route_url('admin-quan-ly-nam-hoc')) ?>">Xóa lọc</a>
      </form>

      <div class="ae-table-card">
        <div class="ae-table-head">
          <div><h2>Danh sách năm học</h2><p><?= count($years) ?> năm học</p></div>
        </div>
        <div class="ae-overflow">
          <table class="ae-table ay-table">
            <thead><tr><th>Mã</th><th>Tên năm học</th><th>Thời gian</th><th>Đợt</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($years as $year): ?>
              <tr>
                <td><b class="ae-code"><?= e($year['MA_NAM_HOC']) ?></b></td>
                <td><b><?= e($year['TEN_NAM_HOC']) ?></b></td>
                <td><?= e(date('d/m/Y', strtotime($year['NGAY_BAT_DAU']))) ?><small><?= e(date('d/m/Y', strtotime($year['NGAY_KET_THUC']))) ?></small></td>
                <td><?= number_format((int) $year['PERIOD_COUNT']) ?></td>
                <td><span class="ae-status <?= $statusClasses[$year['TRANG_THAI']] ?? '' ?>"><?= e($statusLabels[$year['TRANG_THAI']] ?? $year['TRANG_THAI']) ?></span></td>
                <td>
                  <div class="ae-actions">
                    <a class="ae-icon-link" title="Sửa" href="<?= e(route_url('admin-quan-ly-nam-hoc')) ?>&amp;id=<?= rawurlencode($year['MA_NAM_HOC']) ?>"><span class="material-symbols-outlined">edit</span></a>
                    <?php if ((int) $year['PERIOD_COUNT'] === 0): ?>
                      <form method="post" onsubmit="return confirm('Xóa năm học <?= e($year['TEN_NAM_HOC']) ?>?')">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="delete_academic_year">
                        <input type="hidden" name="year_id" value="<?= e($year['MA_NAM_HOC']) ?>">
                        <button class="ae-icon-link" title="Xóa" type="submit"><span class="material-symbols-outlined">delete</span></button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if ($years === []): ?>
              <tr><td colspan="6"><div class="ae-empty"><b>Không tìm thấy năm học</b><p>Thử thay đổi bộ lọc hoặc tạo năm học mới.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

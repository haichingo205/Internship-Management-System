<?php
declare(strict_types=1);
?>
<link rel="stylesheet" href="<?= e(asset('css/student-notification-center.css')) ?>">
<section class="notification-page">
  <header class="notification-heading">
    <div><p class="notification-eyebrow">HỆ THỐNG / CẬP NHẬT</p><h1>Trung tâm thông báo</h1><p>Tổng hợp thông báo gửi đến bạn và thông báo chung của hệ thống.</p></div>
    <div class="notification-total"><span class="material-symbols-outlined">notifications</span><strong><?= count($notifications) ?></strong><small>kết quả phù hợp</small></div>
  </header>

  <section class="notification-panel">
    <div class="notification-panel-heading"><div><h2>Thông báo của bạn</h2><p>Danh sách được lấy từ cơ sở dữ liệu hiện tại.</p></div></div>
    <form method="get" action="<?= e(base_url() . '/') ?>" class="notification-filters">
      <input type="hidden" name="page" value="thong-bao">
      <label class="notification-search"><span class="material-symbols-outlined">search</span><input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Tìm theo tiêu đề hoặc nội dung"></label>
      <label class="notification-category"><span class="sr-only">Danh mục</span><select name="type"><option value="">Tất cả danh mục</option><?php foreach ($categories as $category): ?><option value="<?= e($category['value']) ?>" <?= $filterType === $category['value'] ? 'selected' : '' ?>><?= e($category['label']) ?></option><?php endforeach; ?></select></label>
      <button type="submit" class="notification-filter-btn">Lọc thông báo</button>
      <?php if ($searchQuery !== '' || $filterType !== ''): ?><a class="notification-clear" href="<?= e(route_url('thong-bao')) ?>">Xóa lọc</a><?php endif; ?>
    </form>

    <div class="notification-capability-note"><span class="material-symbols-outlined">info</span><span>Database chưa lưu trạng thái đã đọc/chưa đọc và không có cơ chế xóa thông báo. Vì vậy trang chỉ hỗ trợ xem, tìm kiếm và lọc; không hiển thị bộ đếm chưa đọc hoặc thao tác đánh dấu/xóa giả.</span></div>

    <?php if ($notifications === []): ?>
      <div class="notification-empty"><span class="material-symbols-outlined">notifications_off</span><h3><?= $searchQuery !== '' || $filterType !== '' ? 'Không có thông báo phù hợp' : 'Chưa có thông báo' ?></h3><p><?= $searchQuery !== '' || $filterType !== '' ? 'Thử thay đổi từ khóa hoặc danh mục lọc.' : 'Thông báo dành cho bạn sẽ xuất hiện tại đây khi được gửi.' ?></p></div>
    <?php else: ?>
      <div class="notification-list">
        <?php foreach ($notifications as $item): ?>
          <article class="notification-item">
            <div class="notification-item-icon"><span class="material-symbols-outlined"><?= e(match ($item['LOAI_TB']) { 'PHONG_VAN' => 'event', 'DUYET_DANG_KY' => 'fact_check', 'BAO_CAO' => 'description', 'DANH_GIA' => 'grading', 'TUYEN_DUNG' => 'work_outline', default => 'notifications' }) ?></span></div>
            <div class="notification-item-body">
              <div class="notification-item-meta"><span class="notification-type"><?= e($item['LOAI_LABEL']) ?></span><time><?= e(date('d/m/Y', strtotime($item['NGAY_GUI']))) ?></time></div>
              <h3><?= e($item['TIEU_DE']) ?></h3>
              <p><?= nl2br(e($item['NOI_DUNG'])) ?></p>
              <a href="<?= e(route_url($item['ROUTE'])) ?>" class="notification-action">Xem nội dung liên quan <span class="material-symbols-outlined">arrow_forward</span></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</section>

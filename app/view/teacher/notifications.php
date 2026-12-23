<?php
$listing = $listing ?? ['items'=>[],'total'=>0,'page'=>1,'pages'=>1];
$categories = $categories ?? [];
?>
<section class="teacher-system-heading">
  <div><p class="teacher-eyebrow">TRUNG TÂM HỆ THỐNG</p><h2>Thông báo</h2><p>Theo dõi các thông báo được gửi đến tài khoản giảng viên.</p></div>
  <div class="teacher-notice-total"><span class="material-symbols-outlined">notifications_active</span><strong><?= e($listing['total']) ?></strong><small>Thông báo phù hợp</small></div>
</section>
<section class="teacher-notice-panel">
  <form class="teacher-notice-filters" method="get" action="">
    <input type="hidden" name="page" value="gv-thong-bao">
    <label class="teacher-search-field"><span class="material-symbols-outlined">search</span><input type="search" name="q" value="<?= e($query) ?>" maxlength="150" placeholder="Tìm theo tiêu đề hoặc nội dung"></label>
    <label class="teacher-filter-field"><span>Danh mục</span><select name="type"><option value="">Tất cả danh mục</option><?php foreach($categories as $category): ?><option value="<?= e($category['value']) ?>" <?= $type===$category['value']?'selected':'' ?>><?= e($category['label']) ?></option><?php endforeach; ?></select></label>
    <button class="teacher-stat-button primary" type="submit">Lọc thông báo</button>
    <?php if($query!=='' || $type!==''): ?><a class="teacher-stat-button" href="<?= e(route_url('gv-thong-bao')) ?>">Xóa lọc</a><?php endif; ?>
  </form>
  <div class="teacher-notice-info"><span class="material-symbols-outlined">info</span><p>Database hiện tại chưa lưu trạng thái đọc/chưa đọc. Vì vậy trang chỉ hiển thị danh sách và danh mục thông báo; không giả lập thao tác đánh dấu đã đọc.</p></div>
  <div class="teacher-notice-list">
  <?php foreach($listing['items'] as $notice): ?>
    <article class="teacher-notice-item">
      <div class="teacher-notice-icon"><span class="material-symbols-outlined"><?= e(match((string)$notice['LOAI_TB']){'BAO_CAO'=>'description','DUYET_DANG_KY'=>'assignment_turned_in','DANH_GIA'=>'grade','PHONG_VAN'=>'event','TUYEN_DUNG'=>'work',default=>'campaign'}) ?></span></div>
      <div class="teacher-notice-body">
        <div class="teacher-notice-meta"><span class="teacher-notice-category"><?= e($notice['LOAI_LABEL']) ?></span><time><?= e((new DateTimeImmutable((string)$notice['CREATED_AT']))->format('d/m/Y H:i')) ?></time></div>
        <h3><?= e($notice['TIEU_DE']) ?></h3>
        <p><?= nl2br(e($notice['NOI_DUNG'])) ?></p>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if(empty($listing['items'])): ?><div class="teacher-system-empty"><span class="material-symbols-outlined">notifications_off</span><strong>Chưa có thông báo</strong><p>Không tìm thấy thông báo phù hợp với bộ lọc hiện tại.</p></div><?php endif; ?>
  </div>
  <?php if($listing['pages']>1): ?>
  <nav class="teacher-notice-pagination" aria-label="Phân trang thông báo">
    <span>Trang <?= e($listing['page']) ?> / <?= e($listing['pages']) ?> · <?= e($listing['total']) ?> thông báo</span>
    <div><?php if($listing['page']>1): ?><a href="<?= e(route_url('gv-thong-bao')) ?>&p=<?= $listing['page']-1 ?>&type=<?= rawurlencode($type) ?>&q=<?= rawurlencode($query) ?>">Trước</a><?php endif; ?><?php if($listing['page']<$listing['pages']): ?><a href="<?= e(route_url('gv-thong-bao')) ?>&p=<?= $listing['page']+1 ?>&type=<?= rawurlencode($type) ?>&q=<?= rawurlencode($query) ?>">Tiếp</a><?php endif; ?></div>
  </nav>
  <?php endif; ?>
</section>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-notifications.css')) ?>">

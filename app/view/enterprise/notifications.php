<?php
$labels = ['TUYEN_DUNG'=>'Tuyển dụng','PHONG_VAN'=>'Lịch phỏng vấn','DUYET_DANG_KY'=>'Tiếp nhận thực tập','BAO_CAO'=>'Báo cáo thực tập','HE_THONG'=>'Hệ thống'];
$typeLabel = static fn(string $type): string => $labels[$type] ?? $type;
?>
<section class="er-page">
  <div class="er-page-heading">
    <div><p class="er-eyebrow">HỆ THỐNG</p><h2>Trung tâm thông báo</h2><p class="er-muted">Cập nhật mới nhất dành cho doanh nghiệp của bạn.</p></div>
  </div>
  <div class="er-alert er-alert-info" role="note"><strong>Lưu ý về trạng thái đọc:</strong> Cấu trúc bảng THONG_BAO hiện chưa có cột lưu đã đọc/chưa đọc hoặc thời gian đọc. Vì vậy trang hiển thị thông báo thực tế, nhưng không thể đánh dấu đã đọc hay thống kê số chưa đọc nếu không thay đổi database.</div>
  <form class="er-filter-bar" method="get" action="<?=e(base_url().'/')?>"><input type="hidden" name="page" value="dn-thong-bao">
    <label>Danh mục thông báo
      <select name="type"><option value="">Tất cả danh mục</option>
        <?php foreach($types as $type): ?><option value="<?=e($type)?>" <?=$selectedType===$type?'selected':''?>><?=e($typeLabel($type))?></option><?php endforeach; ?>
      </select>
    </label>
    <button class="er-btn er-btn-primary" type="submit">Lọc thông báo</button>
    <a class="er-btn er-btn-light" href="<?=e(route_url('dn-thong-bao'))?>">Đặt lại</a>
  </form>
  <div class="er-card">
    <div class="er-card-head"><div><h3>Thông báo của doanh nghiệp</h3><p class="er-muted">Tổng cộng <?=number_format((int)$listing['total'])?> thông báo</p></div></div>
    <?php if(!$listing['items']): ?>
      <div class="er-empty"><span class="material-symbols-outlined">notifications_off</span><h3>Chưa có thông báo</h3><p>Không tìm thấy thông báo phù hợp với bộ lọc hiện tại.</p></div>
    <?php else: ?>
      <div class="en-notification-list">
      <?php foreach($listing['items'] as $item): ?>
        <article class="en-notification">
          <span class="en-notification-icon material-symbols-outlined"><?=e(match($item['LOAI_TB']){'PHONG_VAN'=>'event','DUYET_DANG_KY'=>'person_check','BAO_CAO'=>'description','TUYEN_DUNG'=>'work',default=>'notifications'})?></span>
          <div class="en-notification-body">
            <div class="en-notification-top"><strong><?=e($item['TIEU_DE'])?></strong><span class="er-badge"><?=e($typeLabel((string)$item['LOAI_TB']))?></span></div>
            <p><?=nl2br(e($item['NOI_DUNG']))?></p>
            <small><?=e(date('d/m/Y', strtotime((string)$item['NGAY_GUI'])))?> · <?=e($item['MA_TB'])?></small>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
      <?php if($listing['pages']>1): ?><div class="er-pagination">
        <span>Trang <?= (int)$listing['page']?> / <?= (int)$listing['pages']?></span><div>
          <?php if($listing['page']>1): ?><a class="er-btn er-btn-light" href="<?=e(route_url('dn-thong-bao'))?>&type=<?=rawurlencode($selectedType)?>&p=<?=$listing['page']-1?>">Trước</a><?php endif;?>
          <?php if($listing['page']<$listing['pages']): ?><a class="er-btn er-btn-light" href="<?=e(route_url('dn-thong-bao'))?>&type=<?=rawurlencode($selectedType)?>&p=<?=$listing['page']+1?>">Tiếp</a><?php endif;?>
        </div></div><?php endif;?>
    <?php endif;?>
  </div>
</section>

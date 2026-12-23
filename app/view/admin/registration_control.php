<?php
$stateLabels=['SAP_MO'=>'Sắp mở / Đã đóng đăng ký','DANG_MO'=>'Đang mở đăng ký','DANG_DIEN_RA'=>'Đang diễn ra','DA_KET_THUC'=>'Đã kết thúc'];
?>
<section class="ae-page arm-page">
<header class="ae-heading"><div><div class="ae-crumb">TRANG CHỦ <span>/</span> QUẢN LÝ ĐỢT THỰC TẬP <span>/</span> ĐIỀU KHIỂN ĐĂNG KÝ</div><h1>Mở / Đóng / Gia hạn đăng ký</h1><p>Điều khiển trạng thái tiếp nhận đăng ký và thời hạn nộp hồ sơ của các tin thuộc đợt.</p></div><a class="ae-btn" href="<?=e(route_url('admin-quan-ly-dot-thuc-tap'))?>">← Quay lại danh sách</a></header>
<?php if(!empty($flash['message'])):?><div class="ae-alert <?=$flash['type']==='success'?'success':'error'?>"><?=e($flash['message'])?></div><?php endif;?>
<div class="arm-summary"><div><span class="arm-eyebrow">ĐỢT THỰC TẬP</span><h2><?=e($period['TEN_DOT'])?></h2><p><?=e($period['MA_DOT'])?> · <?=e($period['HOC_KY'])?> · <?=e($period['TEN_NAM_HOC'])?></p></div><span class="ae-status <?=$period['TRANG_THAI']==='DANG_MO'?'is-approved':'is-locked'?>"><?=e($stateLabels[$period['TRANG_THAI']]??$period['TRANG_THAI'])?></span></div>
<div class="arm-grid">
<section class="arm-card"><h2>Thông tin đợt thực tập</h2><div class="arm-metrics"><div><small>Thời gian thực tập</small><strong><?=e(date('d/m/Y',strtotime($period['NGAY_BAT_DAU'])))?> – <?=e(date('d/m/Y',strtotime($period['NGAY_KET_THUC'])))?></strong></div><div><small>Tổng đơn đăng ký</small><strong><?=number_format($applicationCount)?></strong></div><div><small>Số tin tuyển dụng</small><strong><?=number_format(count($jobs))?></strong></div></div></section>
<section class="arm-card"><h2>Đóng / Mở đợt đăng ký</h2><p class="arm-muted">Đóng đăng ký sẽ ngăn sinh viên gửi đơn mới trong đợt. Các đơn đã gửi được giữ nguyên.</p>
<div class="arm-actions">
<?php if($period['TRANG_THAI']==='DANG_MO'):?>
<form method="post" onsubmit="return confirm('Xác nhận đóng đăng ký đợt này? Các đơn hiện có sẽ được giữ nguyên.');"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="close_period"><button class="ae-btn arm-danger" type="submit">Đóng đợt đăng ký</button></form>
<?php elseif($period['TRANG_THAI']==='SAP_MO' && $period['NGAY_KET_THUC']>=date('Y-m-d')):?>
<form method="post" onsubmit="return confirm('Xác nhận mở đăng ký đợt này?');"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="open_period"><button class="ae-btn ae-primary" type="submit">Mở đợt đăng ký</button></form>
<?php else:?><span class="arm-muted">Không thể mở/đóng ở trạng thái hiện tại.</span><?php endif;?>
</div></section>
<section class="arm-card arm-full"><h2>Gia hạn hạn nộp hồ sơ</h2><p class="arm-muted">Database lưu hạn nộp tại từng tin tuyển dụng (<code>TIN_TUYEN_DUNG.HAN_NOP</code>), không lưu một hạn chung cho đợt. Chọn hạn mới cho từng tin bên dưới.</p>
<?php if($jobs):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="extend_deadlines">
<div class="arm-job-list"><?php foreach($jobs as $job):?><label class="arm-job"><span><strong><?=e($job['TIEU_DE'])?></strong><small><?=e($job['MA_TIN'])?> · <?=e($job['TEN_DN'])?> · Hạn hiện tại: <?=e(date('d/m/Y',strtotime($job['HAN_NOP'])))?></small></span><span><small>Hạn mới</small><input type="date" name="deadlines[<?=e($job['MA_TIN'])?>]" min="<?=e(max(date('Y-m-d'),$job['HAN_NOP']))?>" value="<?=e($job['HAN_NOP'])?>"></span></label><?php endforeach;?></div>
<button class="ae-btn ae-primary" type="submit" onclick="return confirm('Lưu các hạn nộp mới đã chọn?')">Lưu hạn đăng ký</button></form>
<?php else:?><div class="arm-empty">Đợt này chưa có tin tuyển dụng liên kết nên chưa có hạn nộp để gia hạn.</div><?php endif;?>
</section></div></section>

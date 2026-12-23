<?php
$statusLabels=['SAP_MO'=>'Sắp mở / Đã đóng đăng ký','DANG_MO'=>'Đang mở đăng ký','DANG_DIEN_RA'=>'Đang diễn ra','DA_KET_THUC'=>'Đã kết thúc'];
?>
<section class="ae-page aip-page aip-form-page">
 <header class="ae-heading"><div><div class="ae-crumb">TRANG CHỦ <span>/</span> QUẢN LÝ ĐỢT THỰC TẬP <span>/</span> CHI TIẾT</div><h1>Chi tiết và cập nhật đợt thực tập</h1><p>Thông tin đợt thực tập và các yêu cầu thuộc những tin tuyển dụng liên kết.</p></div><a class="ae-btn" href="<?=e(route_url('admin-quan-ly-dot-thuc-tap'))?>">← Quay lại danh sách</a></header>
 <?php if(!empty($periodFlash['message'])):?><div class="ae-alert <?=($periodFlash['type']??'')==='success'?'success':'error'?>"><?=e($periodFlash['message'])?></div><?php endif;?>
 <div class="aip-card aip-main-card"><div class="aip-card-head"><span class="material-symbols-outlined">event_note</span><div><h2>Thông tin đợt thực tập (DOT_THUC_TAP)</h2><p><?=number_format($registrationCount)?> đăng ký thực tập đang tham chiếu đợt này.</p></div></div>
 <form method="post" action="<?=e(route_url('admin-chi-tiet-dot-thuc-tap'))?>&amp;id=<?=rawurlencode($selectedPeriod['MA_DOT'])?>" class="aip-page-form">
 <input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="update_period"><input type="hidden" name="period_id" value="<?=e($selectedPeriod['MA_DOT'])?>">
 <div class="aip-form-grid">
 <label>Mã đợt<input value="<?=e($selectedPeriod['MA_DOT'])?>" readonly></label>
 <label>Tên đợt *<input name="name" maxlength="150" value="<?=e($selectedPeriod['TEN_DOT'])?>" required></label>
 <label>Năm học (NAM_HOC) *<select name="year" required><?php foreach($years as $y):?><option value="<?=e($y['MA_NAM_HOC'])?>" <?=$selectedPeriod['MA_NAM_HOC']===$y['MA_NAM_HOC']?'selected':''?>><?=e($y['TEN_NAM_HOC'])?></option><?php endforeach;?></select></label>
 <label>Học kỳ *<select name="term" required><?php foreach($terms as $k=>$v):?><option value="<?=e($k)?>" <?=$selectedPeriod['HOC_KY']===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label>
 <label>Trạng thái *<select name="status" required><?php foreach($validStatuses as $st):?><option value="<?=e($st)?>" <?=$selectedPeriod['TRANG_THAI']===$st?'selected':''?>><?=e($statusLabels[$st]??$st)?></option><?php endforeach;?></select></label>
 <label>Ngày bắt đầu *<input type="date" name="start" value="<?=e($selectedPeriod['NGAY_BAT_DAU'])?>" required></label>
 <label>Ngày kết thúc *<input type="date" name="end" value="<?=e($selectedPeriod['NGAY_KET_THUC'])?>" required></label>
 </div>
 <div class="aip-section-title"><h2>Yêu cầu thực tập (YEU_CAU_THUC_TAP)</h2><p>Yêu cầu được liên kết với tin tuyển dụng thông qua TIN_TUYEN_DUNG.MA_DOT. Chỉnh sửa chỉ tác động đến đúng yêu cầu thuộc đợt này.</p></div>
 <?php if($requirements):?><div class="aip-requirements"><?php foreach($requirements as $r):?><div class="aip-requirement"><div class="aip-requirement-title"><b><?=e($r['TIEU_DE'])?></b><small>Mã tin: <?=e($r['MA_TIN'])?></small></div><?php if($r['MA_YC']):?><label>Nội dung yêu cầu<textarea name="requirements[<?=e($r['MA_YC'])?>]" rows="4" required><?=e($r['NOI_DUNG_YEU_CAU'])?></textarea></label><?php else:?><p class="aip-note">Tin tuyển dụng này chưa có bản ghi yêu cầu thực tập.</p><?php endif;?></div><?php endforeach;?></div><?php else:?><div class="ae-empty"><b>Chưa có yêu cầu thực tập liên kết</b><p>Đợt này hiện chưa có tin tuyển dụng gắn với mã đợt trong database.</p></div><?php endif;?>
 <div class="aip-form-actions"><a class="ae-btn" href="<?=e(route_url('admin-quan-ly-dot-thuc-tap'))?>">Hủy</a><button class="ae-btn ae-primary" type="submit">Lưu thay đổi</button></div>
 </form></div>
</section>

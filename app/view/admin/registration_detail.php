<?php
$statusLabels=['CHO_DUYET'=>'Chờ duyệt','DA_DUYET'=>'Đã duyệt','TU_CHOI'=>'Từ chối','DA_PHONG_VAN'=>'Đã phỏng vấn','DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Hoàn thành'];
$acceptanceLabel=match($application['TRANG_THAI']) {
 'DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH'=>'Đã tiếp nhận',
 'DA_DUYET'=>'Đang chờ doanh nghiệp phản hồi',
 'TU_CHOI'=>'Chưa có nơi thực tập (đơn bị từ chối)',
 default=>'Chưa xác định từ dữ liệu hiện có'
};
$accepted=in_array($application['TRANG_THAI'],['DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH'],true);
?>
<section class="ae-page arm-page">
<header class="ae-heading"><div><div class="ae-crumb">TRANG CHỦ <span>/</span> GIÁM SÁT ĐƠN ĐĂNG KÝ <span>/</span> CHI TIẾT</div><h1>Chi tiết đơn đăng ký thực tập</h1><p>Phê duyệt hồ sơ đăng ký và theo dõi riêng tiến trình tiếp nhận tại doanh nghiệp theo dữ liệu hiện có.</p></div><a class="ae-btn" href="<?=e(route_url('admin-giam-sat-don-dang-ky'))?>">← Quay lại danh sách</a></header>
<?php if(!empty($monitorFlash['message'])):?><div class="ae-alert <?=$monitorFlash['type']==='success'?'success':'error'?>"><?=e($monitorFlash['message'])?></div><?php endif;?>
<div class="arm-card">
<div class="at-detail-top"><div><span class="at-eyebrow">MÃ ĐĂNG KÝ</span><h2><?=e($application['MA_DANG_KY'])?></h2><p><?=e($application['TEN_DOT'])?> · <?=e($application['HOC_KY'].' '.$application['TEN_NAM_HOC'])?></p></div><span class="ae-status <?=$application['TRANG_THAI']==='CHO_DUYET'?'is-pending':($application['TRANG_THAI']==='DA_DUYET'?'is-approved':($application['TRANG_THAI']==='TU_CHOI'?'is-locked':'is-neutral'))?>"><?=e($statusLabels[$application['TRANG_THAI']]??$application['TRANG_THAI'])?></span></div>
<h3 class="at-section-title">Thông tin sinh viên</h3><dl class="arm-detail-grid">
<?php foreach(['Mã sinh viên'=>'MA_SV','Họ tên sinh viên'=>'HO_TEN','Lớp'=>'LOP','Ngành'=>'TEN_NGANH','Email'=>'EMAIL','Số điện thoại'=>'SDT','Ngày đăng ký'=>'NGAY_DANG_KY','Ngày duyệt'=>'NGAY_DUYET'] as $label=>$key):?><div><dt><?=e($label)?></dt><dd><?=!empty($application[$key])?e($application[$key]):'—'?></dd></div><?php endforeach;?>
</dl>
<h3 class="at-section-title">Thông tin đăng ký</h3><dl class="arm-detail-grid"><div><dt>Đợt thực tập</dt><dd><?=e($application['TEN_DOT'])?></dd></div><div><dt>Tin tuyển dụng</dt><dd><?=e($application['TIEU_DE']??'—')?></dd></div><div><dt>Doanh nghiệp đăng tuyển</dt><dd><?=e($application['TEN_DN']??'—')?></dd></div><div><dt>Mã đợt</dt><dd><?=e($application['MA_DOT'])?></dd></div></dl>
<div class="at-acceptance-panel"><div><h3>Tiến trình tiếp nhận tại doanh nghiệp</h3><p>Trạng thái theo tiến trình hồ sơ hiện được lưu trong hệ thống: <strong><?=e($acceptanceLabel)?></strong>.</p><small>Schema hiện tại chưa có trường/bảng trạng thái tiếp nhận độc lập. Doanh nghiệp hiển thị bên dưới là doanh nghiệp đăng tin tuyển dụng, không phải bằng chứng xác nhận đã tiếp nhận.</small></div><span class="ae-status <?=$accepted?'is-approved':'is-pending'?>"><?=e($accepted?'Đã tiếp nhận':($application['TRANG_THAI']==='DA_DUYET'?'Đang chờ xử lý':'Chưa xác nhận'))?></span></div>
<h3 class="at-section-title">Ghi chú đăng ký</h3><div class="at-note"><?=!empty($application['GHI_CHU'])?nl2br(e($application['GHI_CHU'])):'Sinh viên không cung cấp ghi chú.'?></div>
<?php if($application['TRANG_THAI']==='CHO_DUYET'):?><div class="arm-actions"><?php foreach(['TU_CHOI'=>'Từ chối đăng ký','DA_DUYET'=>'Duyệt đăng ký'] as $decision=>$label):?><form method="post" onsubmit="return confirm('<?=e($label)?> <?=e($application['MA_DANG_KY'])?>?')"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="decide"><input type="hidden" name="registration_id" value="<?=e($application['MA_DANG_KY'])?>"><input type="hidden" name="decision" value="<?=e($decision)?>"><button class="ae-btn <?=$decision==='DA_DUYET'?'ae-primary':'arm-danger'?>"><?=e($label)?></button></form><?php endforeach;?></div><?php endif;?>
</div></section>

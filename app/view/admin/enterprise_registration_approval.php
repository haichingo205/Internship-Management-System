<?php
$stateLabels=['CHO_KICH_HOAT'=>'Chờ xét duyệt','HOAT_DONG'=>'Đã duyệt','KHOA'=>'Đã khóa tài khoản'];
?>
<section class="ae-page aip-page">
 <header class="ae-heading"><div><div class="ae-crumb">TRANG CHỦ <span>/</span> QUẢN LÝ DOANH NGHIỆP <span>/</span> XÉT DUYỆT</div><h1>Xét duyệt đăng ký doanh nghiệp</h1><p>Kiểm tra hồ sơ doanh nghiệp và tài khoản liên kết trước khi phê duyệt.</p></div><a class="ae-btn" href="<?=e(route_url('admin-quan-ly-doanh-nghiep'))?>">← Quay lại danh sách</a></header>
 <?php if(!empty($enterpriseFlash['message'])): ?><div class="ae-alert <?=($enterpriseFlash['type']??'')==='success'?'success':'error'?>"><?=e($enterpriseFlash['message'])?></div><?php endif;?>
 <div class="aip-grid">
  <article class="aip-card"><div class="aip-card-head"><span class="material-symbols-outlined">domain</span><div><h2>Thông tin doanh nghiệp</h2><p>Thông tin hồ sơ đã đăng ký</p></div></div>
   <div class="aip-company"><div><h3><?=e($enterprise['TEN_DN'])?></h3><span class="ae-code"><?=e($enterprise['MA_DN'])?></span></div><span class="ae-status <?=$enterprise['TRANG_THAI_TK']==='CHO_KICH_HOAT'?'is-pending':($enterprise['TRANG_THAI_TK']==='HOAT_DONG'?'is-approved':'is-locked')?>"><?=e($stateLabels[$enterprise['TRANG_THAI_TK']]??$enterprise['TRANG_THAI_TK'])?></span></div>
   <dl class="aip-dl"><?php foreach(['LINH_VUC'=>'Lĩnh vực','NGUOI_LIEN_HE'=>'Người liên hệ','EMAIL'=>'Email doanh nghiệp','SDT'=>'Số điện thoại','WEBSITE'=>'Website','DIA_CHI'=>'Địa chỉ','MO_TA'=>'Mô tả hồ sơ'] as $k=>$label):?><div><dt><?=e($label)?></dt><dd><?=trim((string)($enterprise[$k]??''))!==''?nl2br(e($enterprise[$k])):'Chưa cập nhật'?></dd></div><?php endforeach;?></dl>
  </article>
  <article class="aip-card"><div class="aip-card-head"><span class="material-symbols-outlined">manage_accounts</span><div><h2>Tài khoản liên kết</h2><p>Thông tin tài khoản quản trị được phép xem</p></div></div>
   <dl class="aip-dl"><?php foreach(['MA_TK'=>'Mã tài khoản','TEN_DANG_NHAP'=>'Tên đăng nhập','VAI_TRO'=>'Vai trò','NGAY_TAO'=>'Ngày tạo'] as $k=>$label):?><div><dt><?=e($label)?></dt><dd><?=e($enterprise[$k]??'—')?></dd></div><?php endforeach;?></dl>
   <div class="aip-note"><span class="material-symbols-outlined">info</span> Mật khẩu và thông tin xác thực không được hiển thị.</div>
  </article>
 </div>
 <div class="aip-actions">
 <?php if($enterprise['TRANG_THAI_TK']==='CHO_KICH_HOAT'):?>
  <form method="post" action="<?=e(route_url('admin-xet-duyet-doanh-nghiep'))?>" onsubmit="return confirm('Xác nhận duyệt doanh nghiệp này?')"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="approve_enterprise"><input type="hidden" name="enterprise_id" value="<?=e($enterprise['MA_DN'])?>"><button class="ae-btn ae-primary" type="submit"><span class="material-symbols-outlined">verified</span> Duyệt doanh nghiệp</button></form>
  <button class="ae-btn aip-disabled" type="button" disabled title="Database chưa có trạng thái từ chối riêng; KHOA là khóa tài khoản."><span class="material-symbols-outlined">block</span> Từ chối doanh nghiệp</button>
 <?php elseif($enterprise['TRANG_THAI_TK']==='HOAT_DONG'):?><span class="ae-status is-approved">Hồ sơ đã được duyệt</span>
 <?php else:?><span class="ae-status is-locked">Tài khoản đang bị khóa</span><?php endif;?>
 </div>
</section>

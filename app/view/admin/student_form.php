<?php
declare(strict_types=1);
$data=array_merge($student??[],$old??[]);
$readonly=($page['slug']??'')==='admin-chi-tiet-sinh-vien';
$action=$editing?'admin-cap-nhat-sinh-vien':'admin-them-sinh-vien';
?>
<section class="as-page"><div class="as-heading"><div><div class="as-crumb">QUẢN LÝ SINH VIÊN / <?= $editing?'CẬP NHẬT':'THÊM MỚI'?></div><h1><?= $readonly?'Chi tiết sinh viên':($editing?'Cập nhật sinh viên':'Thêm sinh viên mới')?></h1><p>Thông tin hồ sơ được lưu theo thực thể SINH_VIEN trong cơ sở dữ liệu.</p></div><a class="as-primary" href="<?=e(route_url('admin-quan-ly-sinh-vien'))?>">← Danh sách sinh viên</a></div>
 <?php if(!empty($flash['message'])):?><div class="as-alert"><?=e($flash['message'])?></div><?php endif;?>
 <?php foreach($errors as $error):?><div class="as-alert"><?=e($error)?></div><?php endforeach;?>
 <form class="as-form" method="post" action="<?=e(route_url($action))?>"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="save_student"><input type="hidden" name="student_id" value="<?=e($student['MA_SV']??'')?>">
 <div class="as-form-grid">
 <?php $fields=[['MA_SV','Mã sinh viên','text'],['HO_TEN','Họ tên','text'],['NGAY_SINH','Ngày sinh','date'],['GIOI_TINH','Giới tính','select'],['MA_NGANH','Ngành đào tạo','major'],['LOP','Lớp','text'],['KHOA_HOC','Khóa học','text'],['EMAIL','Email','email'],['SDT','Số điện thoại','tel'],['DIA_CHI','Địa chỉ','text']]; foreach($fields as [$name,$label,$type]):?>
 <label><?=e($label)?><?= $name!=='DIA_CHI'?' *':''?>
 <?php if($type==='select'):?><select name="<?=$name?>" required <?= $readonly?'disabled':''?>><option value="">Chọn giới tính</option><?php foreach(['Nam','Nữ','Khác'] as $v):?><option value="<?=e($v)?>" <?=($data[$name]??'')===$v?'selected':''?>><?=e($v)?></option><?php endforeach;?></select>
 <?php elseif($type==='major'):?><select name="<?=$name?>" required <?= $readonly?'disabled':''?>><option value="">Chọn ngành</option><?php foreach($options['majors'] as $m):?><option value="<?=e($m['MA_NGANH'])?>" <?=($data[$name]??'')===$m['MA_NGANH']?'selected':''?>><?=e($m['TEN_NGANH'])?></option><?php endforeach;?></select>
 <?php else:?><input name="<?=$name?>" type="<?=$type?>" value="<?=e($data[$name]??'')?>"  <?= $readonly?'readonly':''?> <?= $name!=='DIA_CHI'?'required':''?> maxlength="<?= $name==='MA_SV'?20:($name==='HO_TEN'?100:($name==='LOP'||$name==='KHOA_HOC'?30:($name==='EMAIL'?150:($name==='SDT'?20:255))))?>"><?php endif;?></label>
 <?php endforeach;?>
 </div><div class="as-form-footer"><a href="<?=e(route_url('admin-quan-ly-sinh-vien'))?>">Hủy</a><?php if(!$readonly):?><button class="as-primary" type="submit"><?= $editing?'Lưu thay đổi':'Lưu sinh viên'?></button><?php endif;?></div></form>
</section>

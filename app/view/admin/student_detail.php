<?php
declare(strict_types=1);
$initials = '';
foreach (preg_split('/\s+/u', trim((string)$student['HO_TEN'])) ?: [] as $part) { if ($part !== '') $initials .= function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1); }
$initials = function_exists('mb_strtoupper') ? mb_strtoupper(function_exists('mb_substr') ? mb_substr($initials, 0, 2, 'UTF-8') : substr($initials, 0, 2), 'UTF-8') : strtoupper(substr($initials, 0, 2));
$tabData = [
 'personal' => 'Thông tin cá nhân',
 'academic' => 'Thông tin học tập',
 'registrations' => 'Đăng ký thực tập',
 'progress' => 'Quá trình thực tập',
];
?>
<section class="asd-page">
 <div class="asd-heading">
  <div><div class="asd-crumb">TRANG CHỦ / QUẢN LÝ SINH VIÊN / CHI TIẾT SINH VIÊN</div><h1>Chi tiết sinh viên</h1><p>Thông tin hồ sơ và quá trình học tập, thực tập của sinh viên.</p></div>
  <div class="asd-actions"><a class="asd-button asd-ghost" href="<?=e(route_url('admin-quan-ly-sinh-vien'))?>">← Quay lại danh sách</a><a class="asd-button asd-primary" href="<?=e(route_url('admin-cap-nhat-sinh-vien').'&id='.rawurlencode((string)$student['MA_SV']))?>">✎ Cập nhật hồ sơ</a></div>
 </div>
 <?php if (!empty($flash['message'])): ?><div class="asd-alert"><?=e($flash['message'])?></div><?php endif;?>
 <section class="asd-hero">
  <div class="asd-avatar"><?=e($initials ?: 'SV')?></div>
  <div class="asd-hero-main"><span class="asd-kicker">HỒ SƠ SINH VIÊN</span><h2><?=e($student['HO_TEN'])?></h2><p><?=e($student['MA_SV'])?> <span>•</span> <?=e($student['TEN_NGANH']??'Chưa có ngành')?></p></div>
  <div class="asd-hero-meta"><span>LỚP</span><b><?=e($student['LOP'])?></b></div><div class="asd-hero-meta"><span>KHÓA HỌC</span><b><?=e($student['KHOA_HOC'])?></b></div>
  <div class="asd-hero-meta"><span>TRẠNG THÁI THỰC TẬP</span><b><?=!empty($registrations[0]['TRANG_THAI'])?e($registrations[0]['TRANG_THAI']):'Chưa đăng ký'?></b></div>
 </section>
 <nav class="asd-tabs" aria-label="Nhóm thông tin sinh viên">
 <?php foreach($tabData as $key=>$label):?><button type="button" class="asd-tab <?=$key==='personal'?'is-active':''?>" data-student-tab="<?=$key?>" aria-selected="<?=$key==='personal'?'true':'false'?>"><?=e($label)?></button><?php endforeach;?>
 </nav>
 <section class="asd-panel is-active" data-student-panel="personal">
  <div class="asd-card"><h3>Thông tin cá nhân</h3><dl class="asd-grid">
  <?php foreach([['Mã sinh viên','MA_SV'],['Họ tên','HO_TEN'],['Ngày sinh','NGAY_SINH'],['Giới tính','GIOI_TINH'],['Email','EMAIL'],['Số điện thoại','SDT'],['Địa chỉ','DIA_CHI']] as [$label,$key]):?>
   <div><dt><?=e($label)?></dt><dd><?=e($key==='NGAY_SINH' && !empty($student[$key]) ? date('d/m/Y', strtotime((string)$student[$key])) : ($student[$key]?:'Chưa cập nhật'))?></dd></div>
  <?php endforeach;?>
  </dl></div>
 </section>
 <section class="asd-panel" data-student-panel="academic" hidden>
  <div class="asd-card"><h3>Thông tin học tập</h3>
  <?php if($academic):?><dl class="asd-grid"><div><dt>Điểm trung bình tích lũy</dt><dd><?=e((string)$academic['DIEM_TONG_KET'])?></dd></div><div><dt>Số tín chỉ tích lũy</dt><dd><?=e((string)$academic['TIN_CHI'])?></dd></div><div><dt>Xếp loại học lực</dt><dd><?=e($academic['XEP_LOAI'])?></dd></div><div><dt>Ngành đào tạo</dt><dd><?=e($student['TEN_NGANH']??'Chưa có dữ liệu')?></dd></div></dl><?php else:?><div class="asd-empty">Chưa có dữ liệu kết quả học tập trong hệ thống.</div><?php endif;?>
  </div>
 </section>
 <section class="asd-panel" data-student-panel="registrations" hidden>
  <div class="asd-card"><h3>Đăng ký thực tập</h3>
  <?php if($registrations):?><div class="asd-table-wrap"><table><thead><tr><th>Mã đăng ký</th><th>Đợt thực tập</th><th>Ngày đăng ký</th><th>Trạng thái</th><th>Doanh nghiệp</th><th>Giảng viên hướng dẫn</th></tr></thead><tbody>
  <?php foreach($registrations as $row):?><tr><td><?=e($row['MA_DANG_KY'])?></td><td><?=e($row['TEN_DOT']??'—')?></td><td><?=e($row['NGAY_DANG_KY']?date('d/m/Y H:i',strtotime($row['NGAY_DANG_KY'])):'—')?></td><td><span class="asd-status"><?=e($row['TRANG_THAI'])?></span></td><td><?=e($row['TEN_DN']??'Chưa có doanh nghiệp')?></td><td><?=e($row['TEN_GV']??'Chưa phân công')?></td></tr><?php endforeach;?>
  </tbody></table></div><?php else:?><div class="asd-empty">Sinh viên chưa có đăng ký thực tập.</div><?php endif;?>
  </div>
 </section>
 <section class="asd-panel" data-student-panel="progress" hidden>
  <div class="asd-card"><h3>Quá trình thực tập</h3>
  <?php if($progress):?><div class="asd-timeline"><?php foreach($progress as $item):?><article><span class="asd-dot"></span><div><b><?=e($item['LOAI'])?> · <?=e($item['TIEU_DE']?:$item['TIEN_DO']?:$item['MA_NK'])?></b><p><?=e($item['TRANG_THAI']??$item['TRANG_THAI_DUYET']??'Đã ghi nhận')?> · <?=e($item['NGAY']?date('d/m/Y',strtotime($item['NGAY'])):($item['NGAY_NOP']?date('d/m/Y',strtotime($item['NGAY_NOP'])):''))?></p></div></article><?php endforeach;?></div><?php else:?><div class="asd-empty">Chưa có nhật ký hoặc báo cáo thực tập.</div><?php endif;?>
  </div>
 </section>
 <div class="asd-bottom"><a class="asd-button asd-ghost" href="<?=e(route_url('admin-quan-ly-sinh-vien'))?>">Quay lại danh sách sinh viên</a><a class="asd-button asd-primary" href="<?=e(route_url('admin-cap-nhat-sinh-vien').'&id='.rawurlencode((string)$student['MA_SV']))?>">Cập nhật hồ sơ</a></div>
</section>

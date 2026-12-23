<?php declare(strict_types=1); ?>
<section class="al-page ald-page">
  <header class="al-heading">
    <div><div class="al-crumb">TRANG CHỦ / QUẢN LÝ GIẢNG VIÊN / CHI TIẾT GIẢNG VIÊN</div><h1>Chi tiết giảng viên</h1><p>Thông tin hồ sơ và danh sách sinh viên được phân công hướng dẫn.</p></div>
    <div class="ald-actions"><a class="al-btn al-light" href="<?=e(route_url('admin-quan-ly-giang-vien'))?>">← Quay lại danh sách</a><a class="al-btn al-primary" href="<?=e(route_url('admin-phan-cong-giang-vien').'&lecturer='.rawurlencode($lecturer['MA_GV']))?>">＋ Phân công sinh viên</a></div>
  </header>
  <section class="ald-profile">
    <div class="ald-avatar"><?=e(function_exists('mb_substr')?mb_substr((string)$lecturer['HO_TEN'],0,1,'UTF-8'):substr((string)$lecturer['HO_TEN'],0,1))?></div>
    <div class="ald-identity"><span class="al-chip"><?=e($lecturer['HOC_VI'])?></span><h2><?=e($lecturer['HO_TEN'])?></h2><p><?=e($lecturer['MA_GV'])?> · <?=e($lecturer['TRANG_THAI_TK'])?></p></div>
    <div class="ald-stat"><b><?=number_format($studentCount)?></b><span>Sinh viên đang hướng dẫn</span></div>
  </section>
  <section class="ald-info-grid">
    <article><span>Mã giảng viên</span><b><?=e($lecturer['MA_GV'])?></b></article>
    <article><span>Học vị</span><b><?=e($lecturer['HOC_VI'])?></b></article>
    <article><span>Email</span><b><?=e($lecturer['EMAIL'])?></b></article>
    <article><span>Số điện thoại</span><b><?=e($lecturer['SDT'])?></b></article>
  </section>
  <section class="al-table-card">
    <div class="al-table-head"><b>Sinh viên được phân công hướng dẫn</b><span><?=number_format(count($assignedStudents))?> đăng ký thực tập</span></div>
    <div class="al-overflow"><table class="al-table ald-table"><thead><tr><th>Mã sinh viên</th><th>Họ tên</th><th>Lớp</th><th>Đợt thực tập</th><th>Trạng thái thực tập</th></tr></thead><tbody>
    <?php foreach($assignedStudents as $student): ?><tr><td><b><?=e($student['MA_SV'])?></b></td><td><?=e($student['HO_TEN'])?></td><td><?=e($student['LOP'])?></td><td><?=e($student['TEN_DOT'])?></td><td><span class="al-chip"><?=e($student['TRANG_THAI'])?></span></td></tr><?php endforeach;?>
    <?php if(!$assignedStudents): ?><tr><td colspan="5" class="al-empty">Giảng viên hiện chưa được phân công sinh viên.</td></tr><?php endif;?>
    </tbody></table></div>
  </section>
</section>

<?php
$profile = $profileData;
$editing = !empty($editMode);
$degreeOptions = ['Cử nhân','Kỹ sư','Thạc sĩ','Tiến sĩ','Phó giáo sư','Giáo sư'];
?>
<section class="lecturer-profile-heading"><div><h2>Hồ sơ giảng viên</h2><p>Thông tin cá nhân và thông tin tài khoản đang sử dụng trong hệ thống.</p></div>
<?php if (!$editing): ?><a class="lecturer-primary-button" href="<?= e(route_url('gv-ho-so')) ?>&edit=1"><span class="material-symbols-outlined">edit</span> Chỉnh sửa thông tin</a><?php endif; ?></section>
<?php if ($flashMessage !== ''): ?><div class="lecturer-flash <?= $flashType==='success'?'success':'error' ?>" role="status"><?= e($flashMessage) ?></div><?php endif; ?>
<form method="post" action="<?= e(route_url('gv-ho-so')) ?>" class="lecturer-profile-grid">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<section class="lecturer-profile-card">
 <header><span class="material-symbols-outlined">person</span><div><h3>Thông tin cá nhân</h3><p>Thông tin hồ sơ giảng viên</p></div></header>
 <div class="lecturer-profile-fields">
  <label><span>Mã giảng viên</span><input value="<?= e($profile['MA_GV']) ?>" disabled></label>
  <label><span>Họ và tên</span><input name="ho_ten" value="<?= e($profile['HO_TEN']) ?>" <?= $editing?'':'disabled' ?> maxlength="100" required></label>
  <label><span>Học vị</span><?php if ($editing): ?><select name="hoc_vi" required><?php foreach (array_unique(array_merge($degreeOptions,[$profile['HOC_VI']])) as $degree): ?><option value="<?= e($degree) ?>" <?= $profile['HOC_VI']===$degree?'selected':'' ?>><?= e($degree) ?></option><?php endforeach; ?></select><?php else: ?><input value="<?= e($profile['HOC_VI']) ?>" disabled><?php endif; ?></label>
  <label><span>Ngành</span><input value="<?= e($profile['TEN_NGANH']) ?>" disabled></label>
  <label><span>Số điện thoại</span><input name="sdt" value="<?= e($profile['SDT']) ?>" <?= $editing?'':'disabled' ?> maxlength="20" required></label>
  <label><span>Email công vụ</span><input type="email" name="email" value="<?= e($profile['EMAIL']) ?>" <?= $editing?'':'disabled' ?> maxlength="150" required></label>
 </div>
</section>
<section class="lecturer-profile-card">
 <header><span class="material-symbols-outlined">manage_accounts</span><div><h3>Thông tin tài khoản</h3><p>Thông tin định danh và quyền truy cập</p></div></header>
 <div class="lecturer-profile-fields">
  <label><span>Tên đăng nhập</span><input value="<?= e($profile['TEN_DANG_NHAP']) ?>" disabled></label>
  <label><span>Vai trò</span><input value="<?= e($profile['VAI_TRO']) ?>" disabled></label>
  <label><span>Trạng thái</span><input value="<?= e($profile['TRANG_THAI']) ?>" disabled></label>
  <label><span>Ngày tạo tài khoản</span><input value="<?= e((new DateTimeImmutable($profile['NGAY_TAO']))->format('d/m/Y')) ?>" disabled></label>
  <div class="lecturer-profile-count"><strong><?= e($profile['TOTAL_STUDENTS']) ?></strong><span>Sinh viên đã/đang được phân công (không trùng mã sinh viên)</span></div>
 </div>
</section>
<?php if ($editing): ?><div class="lecturer-profile-actions"><a class="lecturer-secondary-button" href="<?= e(route_url('gv-ho-so')) ?>">Hủy chỉnh sửa</a><button class="lecturer-primary-button" type="submit">Lưu thay đổi</button></div><?php endif; ?>
</form>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-profile.css')) ?>">

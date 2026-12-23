<section class="teacher-system-heading">
  <div><p class="teacher-eyebrow">QUẢN LÝ TÀI KHOẢN</p><h2>Cài đặt tài khoản</h2><p>Quản lý thông tin đăng nhập và bảo mật tài khoản giảng viên.</p></div>
</section>
<?php if($flashMessage!==''): ?><div class="teacher-settings-flash <?= $flashType==='success'?'success':'error' ?>" role="status"><span class="material-symbols-outlined"><?= $flashType==='success'?'check_circle':'error' ?></span><?= e($flashMessage) ?></div><?php endif; ?>
<div class="teacher-settings-grid">
  <section class="teacher-settings-card">
    <header><span class="material-symbols-outlined">manage_accounts</span><div><h3>Thông tin tài khoản</h3><p>Dữ liệu hiện tại được truy vấn trực tiếp từ hồ sơ và tài khoản.</p></div></header>
    <div class="teacher-settings-identity"><div class="teacher-settings-avatar"><?= e(function_exists('mb_substr') ? mb_substr((string)$account['HO_TEN'],0,1,'UTF-8') : substr((string)$account['HO_TEN'],0,1)) ?></div><div><strong><?= e($account['HO_TEN']) ?></strong><small><?= e($account['HOC_VI']) ?> · <?= e($account['TEN_NGANH']) ?></small></div></div>
    <dl class="teacher-settings-details">
      <div><dt>Mã giảng viên</dt><dd><?= e($account['MA_GV']) ?></dd></div>
      <div><dt>Tên đăng nhập</dt><dd><?= e($account['TEN_DANG_NHAP']) ?></dd></div>
      <div><dt>Email công vụ</dt><dd><?= e($account['EMAIL']) ?></dd></div>
      <div><dt>Số điện thoại</dt><dd><?= e($account['SDT']) ?></dd></div>
      <div><dt>Vai trò</dt><dd><?= e($account['VAI_TRO']) ?></dd></div>
      <div><dt>Trạng thái</dt><dd><span class="teacher-account-status"><?= e($account['TRANG_THAI']) ?></span></dd></div>
      <div><dt>Ngày tạo tài khoản</dt><dd><?= e((new DateTimeImmutable((string)$account['NGAY_TAO']))->format('d/m/Y')) ?></dd></div>
    </dl>
    <a class="teacher-stat-button primary teacher-settings-profile-link" href="<?= e(route_url('gv-ho-so')) ?>"><span class="material-symbols-outlined">edit</span> Chỉnh sửa hồ sơ giảng viên</a>
    <p class="teacher-settings-note">Tên đăng nhập, mã giảng viên và email được hiển thị theo dữ liệu hiện tại. Việc chỉnh sửa thông tin hồ sơ được thực hiện tại trang Hồ sơ giảng viên.</p>
  </section>
  <section class="teacher-settings-card teacher-password-card">
    <header><span class="material-symbols-outlined">lock_reset</span><div><h3>Đổi mật khẩu</h3><p>Xác minh mật khẩu hiện tại trước khi cập nhật thông tin bảo mật.</p></div></header>
    <form method="post" action="<?= e(route_url('gv-cai-dat-tai-khoan')) ?>" class="teacher-password-form" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="change_password">
      <label>Mật khẩu hiện tại<div class="teacher-password-input"><input type="password" name="current_password" required autocomplete="current-password"><button type="button" data-toggle-password aria-label="Hiện mật khẩu"><span class="material-symbols-outlined">visibility</span></button></div></label>
      <label>Mật khẩu mới<div class="teacher-password-input"><input type="password" name="new_password" required minlength="8" autocomplete="new-password"><button type="button" data-toggle-password aria-label="Hiện mật khẩu"><span class="material-symbols-outlined">visibility</span></button></div></label>
      <p class="teacher-password-hint">Tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và chữ số.</p>
      <label>Xác nhận mật khẩu mới<div class="teacher-password-input"><input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"><button type="button" data-toggle-password aria-label="Hiện mật khẩu"><span class="material-symbols-outlined">visibility</span></button></div></label>
      <button class="teacher-stat-button primary teacher-password-submit" type="submit"><span class="material-symbols-outlined">save</span> Lưu thay đổi mật khẩu</button>
    </form>
  </section>
</div>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-account-settings.css')) ?>">
<script src="<?= e(asset('js/lecturer-account-settings.js')) ?>" defer></script>

<section class="er-page">
  <div class="er-page-heading"><div><p class="er-eyebrow">HỆ THỐNG</p><h2>Cài đặt tài khoản</h2><p class="er-muted">Thông tin tài khoản doanh nghiệp và bảo mật đăng nhập.</p></div></div>
  <?php if($flashMessage!==''): ?><div class="er-alert <?=$flashType==='success'?'er-alert-success':'er-alert-error'?>" role="status"><?=e($flashMessage)?></div><?php endif;?>
  <div class="en-settings-grid">
    <section class="er-card">
      <div class="er-card-head"><div><h3>Thông tin tài khoản</h3><p class="er-muted">Thông tin được lấy từ tài khoản đang đăng nhập.</p></div><span class="er-badge <?=$account['TRANG_THAI']==='HOAT_DONG'?'er-badge-success':'er-badge-warning'?>"><?=e(match($account['TRANG_THAI']){'HOAT_DONG'=>'Đang hoạt động','KHOA'=>'Đã khóa','CHO_KICH_HOAT'=>'Chờ kích hoạt',default=>$account['TRANG_THAI']})?></span></div>
      <dl class="en-account-list">
        <div><dt>Tên đăng nhập</dt><dd><?=e($account['TEN_DANG_NHAP'])?></dd></div>
        <div><dt>Vai trò</dt><dd>Doanh nghiệp</dd></div>
        <div><dt>Tên doanh nghiệp</dt><dd><?=e($account['TEN_DN'])?></dd></div>
        <div><dt>Mã doanh nghiệp</dt><dd><?=e($account['MA_DN'])?></dd></div>
        <div><dt>Email liên hệ</dt><dd><?=e($account['EMAIL'])?></dd></div>
        <div><dt>Mã tài khoản</dt><dd><?=e($account['MA_TK'])?></dd></div>
      </dl>
    </section>
    <section class="er-card">
      <div class="er-card-head"><div><h3>Đổi mật khẩu</h3><p class="er-muted">Xác minh mật khẩu hiện tại trước khi cập nhật.</p></div></div>
      <form method="post" action="<?=e(route_url('dn-cai-dat-tai-khoan'))?>" class="en-password-form" id="en-password-form">
        <input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>">
        <label>Mật khẩu hiện tại<span class="en-password-control"><input type="password" name="current_password" autocomplete="current-password" required><button type="button" class="en-toggle-password" aria-label="Hiện mật khẩu">Hiện</button></span></label>
        <label>Mật khẩu mới<span class="en-password-control"><input type="password" name="new_password" autocomplete="new-password" minlength="8" required><button type="button" class="en-toggle-password" aria-label="Hiện mật khẩu">Hiện</button></span></label>
        <label>Xác nhận mật khẩu mới<span class="en-password-control"><input type="password" name="confirm_password" autocomplete="new-password" minlength="8" required><button type="button" class="en-toggle-password" aria-label="Hiện mật khẩu">Hiện</button></span></label>
        <p class="er-muted en-password-hint">Mật khẩu mới tối thiểu 8 ký tự. Mật khẩu được mã hóa bằng cơ chế password_hash hiện tại.</p>
        <div class="en-password-actions"><button type="reset" class="er-btn er-btn-light">Hủy</button><button type="submit" class="er-btn er-btn-primary">Lưu thay đổi</button></div>
      </form>
    </section>
  </div>
</section>

<?php
declare(strict_types=1);
$roleLabels = ['ADMIN'=>'Admin','SINH_VIEN'=>'Sinh viên','GIANG_VIEN'=>'Giảng viên','DOANH_NGHIEP'=>'Doanh nghiệp'];
$statusLabels = ['HOAT_DONG'=>'Hoạt động','KHOA'=>'Đã khóa','CHO_KICH_HOAT'=>'Chờ kích hoạt'];
?>
<section class="aa-page aa-create-page">
  <div class="aa-page-heading">
    <div>
      <div class="aa-eyebrow">QUẢN TRỊ HỆ THỐNG <span>/</span> QUẢN LÝ TÀI KHOẢN <span>/</span> TẠO MỚI</div>
      <h1>Tạo tài khoản mới</h1>
      <p>Tạo thông tin đăng nhập cho các đối tượng sử dụng hệ thống UniIntern.</p>
    </div>
    <a class="aa-button aa-button-ghost" href="<?= e(route_url('admin-tai-khoan')) ?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại danh sách</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="aa-alert error" role="alert"><span class="material-symbols-outlined">error</span><div><b>Vui lòng kiểm tra lại thông tin</b><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
  <?php endif; ?>

  <div class="aa-create-grid">
    <div class="aa-form-card">
      <div class="aa-card-title"><span class="material-symbols-outlined">person_add</span><div><h2>Thông tin tài khoản</h2><p>Nhập các thông tin cơ bản để khởi tạo tài khoản.</p></div></div>
      <form method="post" action="<?= e(route_url('admin-tao-tai-khoan')) ?>" class="aa-create-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <label class="aa-form-field">
          <span>Tên đăng nhập <b>*</b></span>
          <input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" placeholder="Ví dụ: sv22110401 hoặc gv.tranhoa" autocomplete="off" maxlength="50" required>
          <small>3–50 ký tự, chỉ gồm chữ cái, chữ số, dấu chấm, gạch dưới hoặc gạch ngang.</small>
        </label>
        <label class="aa-form-field">
          <span>Mật khẩu <b>*</b></span>
          <div class="aa-password-wrap"><input id="aa-new-password" type="password" name="password" placeholder="Nhập mật khẩu khởi tạo (tối thiểu 8 ký tự)" minlength="8" autocomplete="new-password" required><button type="button" data-password-toggle="aa-new-password" aria-label="Hiện mật khẩu"><span class="material-symbols-outlined">visibility</span></button></div>
          <small>Mật khẩu tối thiểu 8 ký tự. Hệ thống sẽ mã hóa trước khi lưu.</small>
        </label>
        <div class="aa-form-two">
          <label class="aa-form-field"><span>Vai trò <b>*</b></span><select name="role" required><option value="">Chọn vai trò</option><?php foreach ($roleLabels as $value=>$label): ?><option value="<?= e($value) ?>" <?= ($old['role'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
          <label class="aa-form-field"><span>Trạng thái <b>*</b></span><select name="status" required><?php foreach ($statusLabels as $value=>$label): ?><option value="<?= e($value) ?>" <?= ($old['status'] ?? 'HOAT_DONG') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="aa-form-note"><span class="material-symbols-outlined">info</span><p>Form này chỉ tạo bản ghi trong <b>TAI_KHOAN</b>. Thông tin hồ sơ cá nhân không được tạo giả. Tài khoản chỉ đăng nhập được sau khi có hồ sơ tương ứng được liên kết trong hệ thống.</p></div>
        <div class="aa-form-footer"><a class="aa-button aa-button-ghost" href="<?= e(route_url('admin-tai-khoan')) ?>">Hủy</a><button class="aa-button aa-button-primary" type="submit"><span class="material-symbols-outlined">save</span> Lưu tài khoản</button></div>
      </form>
    </div>
    <aside class="aa-create-aside">
      <div class="aa-aside-icon"><span class="material-symbols-outlined">shield_lock</span></div>
      <h3>Bảo mật tài khoản</h3>
      <p>Mật khẩu được băm bằng thuật toán an toàn của PHP. Không lưu hoặc hiển thị mật khẩu dạng văn bản thuần.</p>
      <div class="aa-aside-divider"></div>
      <div class="aa-aside-point"><span class="material-symbols-outlined">verified_user</span><div><b>Phân quyền theo vai trò</b><small>Vai trò được lưu bằng mã chuẩn trong cơ sở dữ liệu.</small></div></div>
      <div class="aa-aside-point"><span class="material-symbols-outlined">fact_check</span><div><b>Kiểm tra dữ liệu</b><small>Tên đăng nhập và trạng thái được kiểm tra ở máy chủ.</small></div></div>
    </aside>
  </div>
</section>

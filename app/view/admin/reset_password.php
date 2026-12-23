<?php
declare(strict_types=1);
$role = (string)$accountDetail['VAI_TRO'];
?>
<section class="aap-page admin-action-page">
  <div class="aap-page-heading">
    <div><div class="aap-eyebrow">QUẢN TRỊ HỆ THỐNG <span>/</span> QUẢN LÝ TÀI KHOẢN</div><h1>Đặt lại mật khẩu</h1><p>Cấp mật khẩu mới cho tài khoản mà không hiển thị mật khẩu hiện tại.</p></div>
    <a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-chi-tiet-tai-khoan').'&id='.rawurlencode((string)$accountDetail['MA_TK'])) ?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại chi tiết</a>
  </div>
  <?php if (!empty($flash['message'])): ?><div class="aap-alert <?= e($flash['type'] ?? 'info') ?>" role="status"><span class="material-symbols-outlined"><?= ($flash['type'] ?? '')==='error'?'error':'check_circle' ?></span><?= e($flash['message']) ?></div><?php endif; ?>
  <div class="admin-action-card">
    <div class="admin-action-icon"><span class="material-symbols-outlined">account_circle</span></div>
    <div class="admin-action-copy"><span class="admin-action-kicker">TÀI KHOẢN ĐƯỢC CHỌN</span><h2><?= e($accountDetail['TEN_DANG_NHAP']) ?></h2><p>Mã tài khoản: <strong><?= e($accountDetail['MA_TK']) ?></strong></p><div class="admin-action-meta"><span>Vai trò: <b><?= e($roleLabels[$role] ?? $role) ?></b></span><span>Trạng thái: <b><?= e(['HOAT_DONG'=>'Hoạt động','KHOA'=>'Đã khóa','CHO_KICH_HOAT'=>'Chờ kích hoạt'][$accountDetail['TRANG_THAI']] ?? $accountDetail['TRANG_THAI']) ?></b></span></div></div>
  </div>
  <div class="admin-action-panel">
    <span class="admin-action-kicker">THÔNG TIN BẢO MẬT</span><h2>Mật khẩu mới</h2><p>Mật khẩu cần có ít nhất 8 ký tự. Giá trị sẽ được mã hóa trước khi lưu.</p>
    <form method="post" action="<?= e(route_url('admin-dat-lai-mat-khau').'&id='.rawurlencode((string)$accountDetail['MA_TK'])) ?>" id="admin-reset-password-form">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="account_id" value="<?= e($accountDetail['MA_TK']) ?>">
      <div class="admin-password-fields">
        <label>Mật khẩu mới<div class="admin-password-input"><input type="password" name="new_password" id="new-password" minlength="8" required autocomplete="new-password" placeholder="Nhập mật khẩu mới"><button type="button" data-toggle-password="new-password" aria-label="Hiện mật khẩu"><span class="material-symbols-outlined">visibility</span></button></div></label>
        <label>Xác nhận mật khẩu<div class="admin-password-input"><input type="password" name="confirm_password" id="confirm-password" minlength="8" required autocomplete="new-password" placeholder="Nhập lại mật khẩu mới"><button type="button" data-toggle-password="confirm-password" aria-label="Hiện mật khẩu"><span class="material-symbols-outlined">visibility</span></button></div></label>
      </div>
      <p class="admin-password-error" id="password-error" role="alert" hidden></p>
      <div class="admin-action-buttons"><a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-chi-tiet-tai-khoan').'&id='.rawurlencode((string)$accountDetail['MA_TK'])) ?>">Hủy</a><button class="aap-button aap-button-primary" type="submit"><span class="material-symbols-outlined">save</span>Lưu mật khẩu</button></div>
    </form>
  </div>
</section>

<?php
declare(strict_types=1);
/** @var array $account */
$initials = '';
foreach (preg_split('/\s+/u', trim((string) ($account['HO_TEN'] ?? ''))) ?: [] as $word) {
    if (preg_match('/^\p{L}/u', $word, $match)) $initials .= $match[0];
}
?>
<link rel="stylesheet" href="<?= e(asset('css/student-account-settings.css')) ?>">
<section class="student-settings-page">
  <div class="settings-intro">
    <div>
      <p class="settings-eyebrow">TÀI KHOẢN / BẢO MẬT</p>
      <h1>Cài đặt tài khoản</h1>
      <p>Quản lý bảo mật đăng nhập và xem thông tin tài khoản sinh viên của bạn.</p>
    </div>
    <div class="settings-avatar"><?= e($initials ?: 'SV') ?></div>
  </div>

  <?php if ($flashMessage !== ''): ?>
    <div class="settings-flash <?= $flashType === 'success' ? 'is-success' : 'is-error' ?>" role="status">
      <span class="material-symbols-outlined" aria-hidden="true"><?= $flashType === 'success' ? 'check_circle' : 'error' ?></span>
      <?= e($flashMessage) ?>
    </div>
  <?php endif; ?>

  <div class="settings-grid">
    <section class="settings-card">
      <div class="settings-card-heading">
        <span class="settings-icon"><span class="material-symbols-outlined">lock</span></span>
        <div><h2>Đổi mật khẩu</h2><p>Cập nhật mật khẩu để bảo vệ tài khoản của bạn.</p></div>
      </div>
      <form method="post" action="<?= e(route_url('cai-dat-tai-khoan')) ?>" class="settings-password-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="change_password">
        <label>Mật khẩu hiện tại <span>*</span>
          <input type="password" name="current_password" autocomplete="current-password" required>
        </label>
        <label>Mật khẩu mới <span>*</span>
          <input type="password" name="new_password" autocomplete="new-password" minlength="8" required>
          <small>Tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và chữ số.</small>
        </label>
        <label>Xác nhận mật khẩu mới <span>*</span>
          <input type="password" name="confirm_password" autocomplete="new-password" minlength="8" required>
        </label>
        <button class="settings-primary-btn" type="submit"><span class="material-symbols-outlined">key</span>Cập nhật mật khẩu</button>
      </form>
    </section>

    <section class="settings-card settings-notification-card">
      <div class="settings-card-heading">
        <span class="settings-icon"><span class="material-symbols-outlined">notifications_active</span></span>
        <div><h2>Tùy chọn thông báo &amp; Email</h2><p>Các tùy chọn theo thiết kế tham chiếu.</p></div>
      </div>
      <div class="settings-option-list">
        <div class="settings-option"><div><strong>Cập nhật đăng ký &amp; phân công thực tập</strong><p>Thông báo khi Khoa xét duyệt hồ sơ hoặc phân công giảng viên hướng dẫn.</p></div><input type="checkbox" disabled aria-label="Chưa hỗ trợ lưu tùy chọn"></div>
        <div class="settings-option"><div><strong>Nhắc nhở lịch phỏng vấn doanh nghiệp</strong><p>Gửi email nhắc lịch trước 24 giờ diễn ra buổi phỏng vấn.</p></div><input type="checkbox" disabled aria-label="Chưa hỗ trợ lưu tùy chọn"></div>
        <div class="settings-option"><div><strong>Cảnh báo hạn nộp báo cáo &amp; kết quả đánh giá</strong><p>Nhắc nhở trước hạn nộp báo cáo và khi có điểm chính thức.</p></div><input type="checkbox" disabled aria-label="Chưa hỗ trợ lưu tùy chọn"></div>
      </div>
      <div class="settings-info-note"><span class="material-symbols-outlined">info</span><span>Tính năng lưu tùy chọn thông báo chưa được hỗ trợ bởi cấu trúc dữ liệu hiện tại.</span></div>
    </section>

    <section class="settings-card settings-account-card">
      <div class="settings-card-heading">
        <span class="settings-icon"><span class="material-symbols-outlined">badge</span></span>
        <div><h2>Thông tin tài khoản</h2><p>Thông tin được lấy trực tiếp từ hồ sơ sinh viên và tài khoản.</p></div>
      </div>
      <dl class="settings-account-details">
        <div><dt>Họ và tên</dt><dd><?= e($account['HO_TEN']) ?></dd></div>
        <div><dt>Mã số sinh viên</dt><dd><?= e($account['MA_SV']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($account['EMAIL']) ?></dd></div>
        <div><dt>Tên đăng nhập</dt><dd><?= e($account['TEN_DANG_NHAP']) ?></dd></div>
        <div><dt>Lớp</dt><dd><?= e($account['LOP']) ?></dd></div>
        <div><dt>Khóa học</dt><dd><?= e($account['KHOA_HOC']) ?></dd></div>
        <div><dt>Trạng thái tài khoản</dt><dd><span class="settings-account-status"><?= e($account['TRANG_THAI']) ?></span></dd></div>
      </dl>
      <a class="settings-secondary-btn" href="<?= e(route_url('ho-so-ca-nhan')) ?>">Chỉnh sửa hồ sơ cá nhân <span class="material-symbols-outlined">arrow_forward</span></a>
    </section>

    <section class="settings-card settings-logout-card">
      <div class="settings-card-heading">
        <span class="settings-icon is-warning"><span class="material-symbols-outlined">logout</span></span>
        <div><h2>Đăng xuất</h2><p>Kết thúc phiên đăng nhập hiện tại trên thiết bị này.</p></div>
      </div>
      <button type="button" class="settings-logout-btn" data-open-logout>Đăng xuất tài khoản <span class="material-symbols-outlined">logout</span></button>
    </section>
  </div>
</section>

<div class="settings-modal-backdrop" data-logout-modal hidden>
  <section class="settings-modal" role="dialog" aria-modal="true" aria-labelledby="logout-title">
    <div class="settings-modal-icon"><span class="material-symbols-outlined">logout</span></div>
    <h2 id="logout-title">Xác nhận đăng xuất?</h2>
    <p>Bạn có chắc chắn muốn đăng xuất khỏi tài khoản sinh viên?</p>
    <div class="settings-modal-actions">
      <button type="button" class="settings-secondary-btn" data-close-logout>Ở lại</button>
      <form method="post" action="<?= e(route_url('dang-xuat')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($logoutCsrfToken) ?>">
        <button type="submit" class="settings-danger-btn">Đăng xuất tài khoản</button>
      </form>
    </div>
  </section>
</div>
<script src="<?= e(asset('js/student-account-settings.js')) ?>" defer></script>

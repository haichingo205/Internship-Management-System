<?php
declare(strict_types=1);
$birthDate = !empty($profile['NGAY_SINH']) ? date('Y-m-d', strtotime((string) $profile['NGAY_SINH'])) : '';
$initials = '';
foreach (preg_split('/\s+/u', trim((string) ($profile['HO_TEN'] ?? ''))) ?: [] as $word) {
    if (preg_match('/^\p{L}/u', $word, $match)) $initials .= mb_substr($match[0], 0, 1, 'UTF-8');
}
$initials = mb_substr($initials, 0, 2, 'UTF-8');
?>
<link rel="stylesheet" href="<?= e(asset('css/student-profile.css')) ?>">
<section class="student-profile-page">
  <header class="profile-heading">
    <div>
      <p>TRANG CHỦ <span>/</span> TÀI KHOẢN</p>
      <h1>Hồ sơ cá nhân</h1>
      <p>Thông tin sinh viên và sơ yếu lý lịch được lấy từ hệ thống.</p>
    </div>
    <?php if (!$editMode): ?>
      <a class="profile-edit-button" href="<?= e(route_url('ho-so-ca-nhan')) ?>&amp;edit=1">
        <span class="material-symbols-outlined">edit</span> Chỉnh sửa hồ sơ
      </a>
    <?php endif; ?>
  </header>

  <?php if ($flashMessage !== ''): ?>
    <div class="profile-flash <?= $flashType === 'success' ? 'is-success' : 'is-error' ?>">
      <span class="material-symbols-outlined"><?= $flashType === 'success' ? 'check_circle' : 'error' ?></span>
      <?= e($flashMessage) ?>
    </div>
  <?php endif; ?>

  <div class="profile-layout">
    <aside class="profile-summary">
      <div class="profile-avatar"><?= e($initials ?: 'SV') ?></div>
      <h2><?= e($profile['HO_TEN'] ?? 'Sinh viên') ?></h2>
      <p><?= e($profile['MA_SV'] ?? '') ?></p>
      <span class="profile-status"><?= e($profile['TRANG_THAI'] ?? 'HOAT_DONG') ?></span>
      <dl>
        <div><dt>Lớp</dt><dd><?= e($profile['LOP'] ?: 'Chưa cập nhật') ?></dd></div>
        <div><dt>Khóa học</dt><dd><?= e($profile['KHOA_HOC'] ?: 'Chưa cập nhật') ?></dd></div>
        <div><dt>Ngành</dt><dd><?= e($profile['TEN_NGANH'] ?: ($profile['MA_NGANH'] ?? 'Chưa cập nhật')) ?></dd></div>
      </dl>
    </aside>

    <div class="profile-content">
      <?php if ($editMode): ?>
        <form class="profile-card" method="post" action="<?= e(route_url('ho-so-ca-nhan')) ?>">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="action" value="update_profile">
          <div class="profile-card-heading"><span class="material-symbols-outlined">person</span><div><h2>Chỉnh sửa thông tin cá nhân</h2><p>Họ tên, ngày sinh, liên hệ và địa chỉ có thể được cập nhật.</p></div></div>
          <div class="profile-form-grid">
            <label>Họ và tên *<input name="name" value="<?= e($profile['HO_TEN'] ?? '') ?>" maxlength="100" required></label>
            <label>Ngày sinh *<input type="date" name="birth_date" value="<?= e($birthDate) ?>" required></label>
            <label>Giới tính *<select name="gender" required>
              <?php foreach (['Nam', 'Nữ', 'Khác'] as $gender): ?>
                <option value="<?= e($gender) ?>" <?= ($profile['GIOI_TINH'] ?? '') === $gender ? 'selected' : '' ?>><?= e($gender) ?></option>
              <?php endforeach; ?>
            </select></label>
            <label>Email *<input type="email" name="email" value="<?= e($profile['EMAIL'] ?? '') ?>" maxlength="150" required></label>
            <label>Số điện thoại *<input name="phone" value="<?= e($profile['SDT'] ?? '') ?>" maxlength="20" required></label>
            <label class="profile-full">Địa chỉ *<input name="address" value="<?= e($profile['DIA_CHI'] ?? '') ?>" maxlength="255" required></label>
          </div>
          <div class="profile-form-actions">
            <a class="profile-secondary-button" href="<?= e(route_url('ho-so-ca-nhan')) ?>">Hủy</a>
            <button class="profile-edit-button" type="submit"><span class="material-symbols-outlined">save</span>Lưu thay đổi</button>
          </div>
        </form>
      <?php else: ?>
        <section class="profile-card">
          <div class="profile-card-heading"><span class="material-symbols-outlined">badge</span><div><h2>Thông tin cá nhân</h2><p>Dữ liệu định danh và liên hệ.</p></div></div>
          <dl class="profile-info-grid">
            <div><dt>Họ và tên</dt><dd><?= e($profile['HO_TEN'] ?: 'Chưa cập nhật') ?></dd></div>
            <div><dt>Mã sinh viên</dt><dd><?= e($profile['MA_SV'] ?: 'Chưa cập nhật') ?></dd></div>
            <div><dt>Ngày sinh</dt><dd><?= $birthDate !== '' ? e(date('d/m/Y', strtotime($birthDate))) : 'Chưa cập nhật' ?></dd></div>
            <div><dt>Giới tính</dt><dd><?= e($profile['GIOI_TINH'] ?: 'Chưa cập nhật') ?></dd></div>
            <div><dt>Email</dt><dd><?= e($profile['EMAIL'] ?: 'Chưa cập nhật') ?></dd></div>
            <div><dt>Số điện thoại</dt><dd><?= e($profile['SDT'] ?: 'Chưa cập nhật') ?></dd></div>
            <div class="profile-full"><dt>Địa chỉ</dt><dd><?= e($profile['DIA_CHI'] ?: 'Chưa cập nhật') ?></dd></div>
          </dl>
        </section>
      <?php endif; ?>

      <section class="profile-card">
        <div class="profile-card-heading"><span class="material-symbols-outlined">description</span><div><h2>Sơ yếu lý lịch</h2><p>Thông tin hồ sơ CV sinh viên.</p></div></div>
        <div class="profile-cv-grid">
          <div><span>Mục tiêu</span><p><?= nl2br(e($profile['MUC_TIEU'] ?: 'Chưa cập nhật mục tiêu nghề nghiệp.')) ?></p></div>
          <div><span>Kỹ năng</span><p><?= nl2br(e($profile['KY_NANG'] ?: 'Chưa cập nhật kỹ năng.')) ?></p></div>
          <div><span>Học vấn</span><p><?= nl2br(e($profile['HOC_VAN'] ?: 'Chưa cập nhật học vấn.')) ?></p></div>
          <div><span>Kinh nghiệm</span><p><?= nl2br(e($profile['KINH_NGHIEM'] ?: 'Chưa có kinh nghiệm được ghi nhận.')) ?></p></div>
        </div>
        <a class="profile-secondary-button" href="<?= e(route_url('quan-ly-cv')) ?>"><span class="material-symbols-outlined">folder_open</span> Quản lý CV</a>
      </section>
    </div>
  </div>
</section>

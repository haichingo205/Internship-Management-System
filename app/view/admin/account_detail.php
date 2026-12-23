<?php
declare(strict_types=1);
$role = (string)($accountDetail['VAI_TRO'] ?? '');
$status = (string)($accountDetail['TRANG_THAI'] ?? '');
$roleLabel = $roleLabels[$role] ?? $role;
$statusLabel = $statusLabels[$status] ?? $status;
$profile = [];
switch ($role) {
    case 'ADMIN':
        if (!empty($accountDetail['PROFILE_ID_ADMIN'])) {
            $profile = [
                ['Mã quản trị viên', $accountDetail['PROFILE_ID_ADMIN']],
                ['Họ và tên', $accountDetail['ADMIN_NAME']],
                ['Email', $accountDetail['ADMIN_EMAIL']],
                ['Số điện thoại', $accountDetail['ADMIN_PHONE']],
            ];
        }
        break;
    case 'SINH_VIEN':
        if (!empty($accountDetail['MA_SV'])) {
            $profile = [
                ['Mã sinh viên', $accountDetail['MA_SV']],
                ['Họ và tên', $accountDetail['STUDENT_NAME']],
                ['Email', $accountDetail['STUDENT_EMAIL']],
                ['Số điện thoại', $accountDetail['STUDENT_PHONE']],
                ['Lớp', $accountDetail['STUDENT_CLASS']],
                ['Khóa học', $accountDetail['STUDENT_COHORT']],
                ['Ngành học', $accountDetail['STUDENT_MAJOR_NAME'] ?: $accountDetail['STUDENT_MAJOR_ID']],
            ];
        }
        break;
    case 'GIANG_VIEN':
        if (!empty($accountDetail['MA_GV'])) {
            $profile = [
                ['Mã giảng viên', $accountDetail['MA_GV']],
                ['Họ và tên', $accountDetail['TEACHER_NAME']],
                ['Email', $accountDetail['TEACHER_EMAIL']],
                ['Số điện thoại', $accountDetail['TEACHER_PHONE']],
                ['Học vị', $accountDetail['TEACHER_DEGREE']],
                ['Khoa / Ngành', $accountDetail['TEACHER_MAJOR_NAME'] ?: $accountDetail['TEACHER_MAJOR_ID']],
            ];
        }
        break;
    case 'DOANH_NGHIEP':
        if (!empty($accountDetail['MA_DN'])) {
            $profile = [
                ['Mã doanh nghiệp', $accountDetail['MA_DN']],
                ['Tên doanh nghiệp', $accountDetail['COMPANY_NAME']],
                ['Email', $accountDetail['COMPANY_EMAIL']],
                ['Số điện thoại', $accountDetail['COMPANY_PHONE']],
                ['Địa chỉ', $accountDetail['COMPANY_ADDRESS']],
                ['Website', $accountDetail['COMPANY_WEBSITE']],
                ['Người liên hệ', $accountDetail['COMPANY_CONTACT']],
                ['Lĩnh vực', $accountDetail['COMPANY_INDUSTRY']],
            ];
        }
        break;
}
$otherLinkedProfiles = [];
foreach ([
    'ADMIN' => ['PROFILE_ID_ADMIN', 'Hồ sơ quản trị viên'],
    'SINH_VIEN' => ['MA_SV', 'Hồ sơ sinh viên'],
    'GIANG_VIEN' => ['MA_GV', 'Hồ sơ giảng viên'],
    'DOANH_NGHIEP' => ['MA_DN', 'Hồ sơ doanh nghiệp'],
] as $linkedRole => [$idField, $linkedLabel]) {
    if (!empty($accountDetail[$idField]) && $linkedRole !== $role) {
        $otherLinkedProfiles[] = $linkedLabel . ' (' . $accountDetail[$idField] . ')';
    }
}
$createdAt = !empty($accountDetail['NGAY_TAO']) ? date('d/m/Y', strtotime((string)$accountDetail['NGAY_TAO'])) : 'Chưa có dữ liệu';
$canToggle = in_array($status, ['HOAT_DONG','KHOA'], true) && (string)$accountDetail['MA_TK'] !== (string)($authUser['ma_tk'] ?? '');
?>
<section class="aap-page aap-detail-page">
  <div class="aap-page-heading">
    <div>
      <div class="aap-eyebrow">QUẢN TRỊ HỆ THỐNG <span>/</span> QUẢN LÝ TÀI KHOẢN</div>
      <h1>Chi tiết tài khoản</h1>
      <p>Thông tin định danh và hồ sơ người dùng liên kết trong UniIntern.</p>
    </div>
    <a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-tai-khoan')) ?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại danh sách tài khoản</a>
  </div>

  <?php if (!empty($flash['message'])): ?>
    <div class="aap-alert <?= e($flash['type'] ?? 'success') ?>" role="status">
      <span class="material-symbols-outlined"><?= ($flash['type'] ?? '') === 'error' ? 'error' : (($flash['type'] ?? '') === 'info' ? 'info' : 'check_circle') ?></span>
      <?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <div class="aap-action-row">
    <a class="aap-button aap-button-primary" href="<?= e(route_url('admin-phan-quyen-tai-khoan') . '&id=' . rawurlencode((string)$accountDetail['MA_TK'])) ?>"><span class="material-symbols-outlined">admin_panel_settings</span> Phân quyền</a>
    <a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-dat-lai-mat-khau') . '&id=' . rawurlencode((string)$accountDetail['MA_TK'])) ?>"><span class="material-symbols-outlined">password</span> Đặt lại mật khẩu</a>
    <a class="aap-button <?= $status === 'HOAT_DONG' ? 'aap-button-danger' : 'aap-button-success' ?>" href="<?= e(route_url('admin-khoa-mo-khoa-tai-khoan') . '&id=' . rawurlencode((string)$accountDetail['MA_TK'])) ?>"><span class="material-symbols-outlined"><?= $status === 'HOAT_DONG' ? 'lock' : ($status === 'KHOA' ? 'lock_open' : 'hourglass_empty') ?></span> <?= $status === 'HOAT_DONG' ? 'Khóa tài khoản' : ($status === 'KHOA' ? 'Mở khóa tài khoản' : 'Trạng thái kích hoạt') ?></a>
  </div>

  <section class="aap-card" id="profile">
    <header class="aap-card-heading">
      <div class="aap-card-icon"><span class="material-symbols-outlined">manage_accounts</span></div>
      <div><h2>Thông tin tài khoản</h2><p>Dữ liệu định danh lưu trữ trên thực thể TAI_KHOAN.</p></div>
      <span class="aap-status <?= $status === 'HOAT_DONG' ? 'is-active' : ($status === 'KHOA' ? 'is-locked' : 'is-pending') ?>"><i></i><?= e($statusLabel) ?></span>
    </header>
    <dl class="aap-info-grid">
      <div><dt>Mã tài khoản</dt><dd class="aap-code"><?= e($accountDetail['MA_TK']) ?></dd></div>
      <div><dt>Tên đăng nhập</dt><dd><?= e($accountDetail['TEN_DANG_NHAP']) ?></dd></div>
      <div><dt>Vai trò</dt><dd><span class="aap-role"><?= e($roleLabel) ?></span></dd></div>
      <div><dt>Ngày tạo</dt><dd><?= e($createdAt) ?></dd></div>
    </dl>
  </section>

  <section class="aap-card">
    <header class="aap-card-heading">
      <div class="aap-card-icon is-profile"><span class="material-symbols-outlined">badge</span></div>
      <div><h2>Thông tin người dùng liên kết</h2><p>Hồ sơ cá nhân liên kết với tài khoản <?= e($accountDetail['TEN_DANG_NHAP']) ?>.</p></div>
    </header>
    <?php if ($profile): ?>
      <dl class="aap-info-grid aap-profile-grid">
        <?php foreach ($profile as [$label,$value]): ?>
          <div><dt><?= e($label) ?></dt><dd><?= e(($value !== null && $value !== '') ? $value : 'Chưa có dữ liệu') ?></dd></div>
        <?php endforeach; ?>
      </dl>
    <?php elseif ($otherLinkedProfiles): ?>
      <div class="aap-empty-profile is-warning">
        <span class="material-symbols-outlined">warning</span>
        <div><b>Hồ sơ liên kết không khớp vai trò tài khoản</b><p>Phát hiện <?= e(implode('; ', $otherLinkedProfiles)) ?> nhưng vai trò tài khoản hiện tại là <?= e($roleLabel) ?>. Hệ thống không tự sửa hoặc di chuyển hồ sơ. Cần kiểm tra nghiệp vụ trước khi thay đổi.</p></div>
      </div>
    <?php else: ?>
      <div class="aap-empty-profile">
        <span class="material-symbols-outlined">person_search</span>
        <div><b>Chưa có hồ sơ liên kết</b><p>Tài khoản chưa có bản ghi tương ứng trong bảng hồ sơ <?= e($roleLabel) ?>. Không có dữ liệu hồ sơ để hiển thị. Tài khoản chưa thể đăng nhập theo luồng xác thực hiện tại cho đến khi hồ sơ được tạo và liên kết.</p></div>
      </div>
    <?php endif; ?>
  </section>
</section>

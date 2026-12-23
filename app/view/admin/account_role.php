<?php
declare(strict_types=1);
$accounts = is_array($accounts ?? null) ? $accounts : null;
if ($accounts !== null):
?>
<section class="aap-page aap-role-page">
  <div class="aap-page-heading">
    <div>
      <div class="aap-eyebrow">QUẢN TRỊ HỆ THỐNG <span>/</span> QUẢN LÝ TÀI KHOẢN</div>
      <h1>Phân quyền tài khoản</h1>
      <p>Chọn tài khoản cần cập nhật vai trò truy cập.</p>
    </div>
  </div>
  <section class="aap-card">
    <header class="aap-card-heading">
      <div class="aap-card-icon"><span class="material-symbols-outlined">manage_accounts</span></div>
      <div><h2>Chọn tài khoản</h2><p>Danh sách tài khoản hiện có trong hệ thống.</p></div>
    </header>
    <div class="aap-info-grid">
      <?php foreach ($accounts as $account): ?>
        <?php
          $roleLabel = $roleLabels[$account['VAI_TRO']] ?? $account['VAI_TRO'];
          $profileName = trim((string)($account['PROFILE_NAME'] ?? ''));
        ?>
        <div>
          <dt><?= e($account['TEN_DANG_NHAP']) ?></dt>
          <dd><?= e($profileName !== '' ? $profileName : 'Chưa liên kết hồ sơ') ?> · <?= e($roleLabel) ?></dd>
          <a class="aap-button aap-button-primary" href="<?= e(route_url('admin-phan-quyen-tai-khoan') . '&id=' . rawurlencode((string)$account['MA_TK'])) ?>">
            Chọn phân quyền
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</section>
<?php
else:
$currentRole = (string)($accountDetail['VAI_TRO'] ?? '');
$roleDescriptions = [
    'ADMIN' => 'Quản trị hệ thống và quản lý tài khoản. Chỉ tài khoản có hồ sơ ADMIN hợp lệ mới được phép truy cập cổng quản trị.',
    'SINH_VIEN' => 'Truy cập Cổng Sinh viên, quản lý hồ sơ cá nhân, đăng ký thực tập và theo dõi tiến độ.',
    'GIANG_VIEN' => 'Truy cập Cổng Giảng viên, theo dõi sinh viên được phân công, duyệt đăng ký và đánh giá thực tập.',
    'DOANH_NGHIEP' => 'Truy cập Cổng Doanh nghiệp, quản lý tin tuyển dụng, hồ sơ ứng tuyển và sinh viên thực tập.',
];
$hasActiveAdminAccess = $currentRole === 'ADMIN'
    && ($accountDetail['TRANG_THAI'] ?? '') === 'HOAT_DONG'
    && !empty($accountDetail['PROFILE_ID_ADMIN']);
$profileBoundMessage = 'Tài khoản này đang liên kết với hồ sơ cá nhân. Không thể đổi vai trò chỉ bằng cách cập nhật TAI_KHOAN vì sẽ làm sai lệch quan hệ tài khoản – hồ sơ. Hãy xử lý hồ sơ theo quy trình nghiệp vụ riêng.';
?>
<section class="aap-page aap-role-page">
  <div class="aap-page-heading">
    <div>
      <div class="aap-eyebrow">QUẢN TRỊ HỆ THỐNG <span>/</span> QUẢN LÝ TÀI KHOẢN</div>
      <h1>Phân quyền tài khoản</h1>
      <p>Cập nhật vai trò truy cập cổng thông tin theo các tác nhân chuẩn của hệ thống.</p>
    </div>
    <a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-tai-khoan')) ?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại danh sách tài khoản</a>
  </div>

  <?php if (!empty($flash['message'])): ?>
    <div class="aap-alert <?= e($flash['type'] ?? 'success') ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
      <span class="material-symbols-outlined"><?= ($flash['type'] ?? '') === 'error' ? 'error' : (($flash['type'] ?? '') === 'info' ? 'info' : 'check_circle') ?></span>
      <?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <section class="aap-card aap-account-summary">
    <header class="aap-card-heading">
      <div class="aap-card-icon"><span class="material-symbols-outlined">manage_accounts</span></div>
      <div><h2>Thông tin tài khoản</h2><p>Định danh tài khoản đang được quản trị.</p></div>
    </header>
    <dl class="aap-info-grid aap-role-account-grid">
      <div><dt>Mã tài khoản</dt><dd class="aap-code"><?= e($accountDetail['MA_TK']) ?></dd></div>
      <div><dt>Tên đăng nhập</dt><dd><?= e($accountDetail['TEN_DANG_NHAP']) ?></dd></div>
      <div><dt>Vai trò hiện tại</dt><dd><span class="aap-role"><?= e($roleLabels[$currentRole] ?? $currentRole) ?></span></dd></div>
    </dl>
  </section>

  <?php if ($hasActiveAdminAccess): ?>
    <div class="aap-alert info" role="status"><span class="material-symbols-outlined">verified_user</span>Tài khoản Admin đang hoạt động và có hồ sơ Admin hợp lệ, nên đã có đầy đủ quyền quản trị. Quyền được xác minh ở máy chủ; không cần đổi vai trò.</div>
  <?php elseif (!$linkedProfile): ?>
    <div class="aap-alert info" role="status"><span class="material-symbols-outlined">info</span>Tài khoản chưa liên kết hồ sơ. Có thể cập nhật mã vai trò, nhưng thao tác này không tự tạo hồ sơ và tài khoản vẫn chưa đăng nhập được cho đến khi có hồ sơ tương ứng.</div>
  <?php endif; ?>

  <form class="aap-card aap-role-form" method="post" action="<?= e(route_url('admin-phan-quyen-tai-khoan') . '&id=' . rawurlencode((string)$accountDetail['MA_TK'])) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="action" value="update_role">
    <input type="hidden" name="account_id" value="<?= e($accountDetail['MA_TK']) ?>">
    <div>
      <label class="aap-role-select-field" for="aap-new-role">
        <span>Vai trò mới</span>
        <select id="aap-new-role" name="new_role">
          <?php foreach ($roleLabels as $value=>$label): ?>
            <option value="<?= e($value) ?>" <?= $currentRole === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <section class="aap-permission-summary" aria-live="polite">
      <div class="aap-summary-heading"><span class="material-symbols-outlined">shield</span><h3>Tóm tắt quyền hạn theo vai trò</h3></div>
      <p id="aap-role-summary-description"><?= e($roleDescriptions[$currentRole] ?? 'Chưa có mô tả cho vai trò này.') ?></p>
      <small>Đây là mô tả tham khảo giao diện; quyền truy cập thực tế vẫn được kiểm tra ở Backend.</small>
    </section>

    <div class="aap-form-footer">
      <a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-chi-tiet-tai-khoan') . '&id=' . rawurlencode((string)$accountDetail['MA_TK'])) ?>">Hủy</a>
      <button class="aap-button aap-button-primary" type="submit">
        <span class="material-symbols-outlined">save</span> Lưu thay đổi
      </button>
    </div>
  </form>
</section>
<?php endif; ?>

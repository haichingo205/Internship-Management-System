<?php
declare(strict_types=1);
/** Master Layout riêng của cổng quản trị. Nội dung trang con được truyền qua $content. */
$adminName = (string)($admin['HO_TEN'] ?? $authUser['ho_ten'] ?? 'Quản trị viên');
$adminEmail = (string)($admin['EMAIL'] ?? '');
$adminCode = (string)($admin['MA_ADMIN'] ?? $authUser['ma_admin'] ?? '');
$current = (string)($page['slug'] ?? '');
$initial = function_exists('mb_substr') ? mb_substr($adminName, 0, 1, 'UTF-8') : substr($adminName, 0, 1);
$nameParts = preg_split('/\\s+/u', trim($adminName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$adminInitials = '';
foreach (array_slice($nameParts, 0, 3) as $part) {
    $adminInitials .= function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : (preg_match('/^./us', $part, $match) ? $match[0] : '');
}
$adminInitials = $adminInitials !== '' ? $adminInitials : $initial;
$adminNotifications = is_array($adminNotifications ?? null) ? $adminNotifications : [];
$adminUnreadCount = count(array_filter($adminNotifications, static fn($notice) => !empty($notice['unread'])));
?><!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f5f7">
  <title><?= e($page['title'] ?? 'Tổng quan hệ thống') ?> — UniIntern Admin</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script src="<?= e(asset('js/tailwind-config.js')) ?>"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('css/admin-dashboard.css')) ?>" rel="stylesheet">
  <?php if (in_array($current, ['admin-tai-khoan','admin-tao-tai-khoan','admin-chi-tiet-tai-khoan','admin-phan-quyen-tai-khoan'], true)): ?>
  <link href="<?= e(asset('css/admin-accounts.css')) ?>" rel="stylesheet">
  <?php endif; ?>
  <?php if (in_array($current, ['admin-chi-tiet-tai-khoan','admin-phan-quyen-tai-khoan','admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau'], true)): ?>
  <link href="<?= e(asset('css/admin-account-pages.css')) ?>" rel="stylesheet">
  <?php if (in_array($current, ['admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau'], true)): ?>
  <link href="<?= e(asset('css/admin-account-actions.css')) ?>" rel="stylesheet">
  <?php endif; ?>
  <?php endif; ?>
<?php if (in_array($current, ['admin-quan-ly-sinh-vien','admin-them-sinh-vien','admin-chi-tiet-sinh-vien','admin-cap-nhat-sinh-vien'], true)): ?>
  <link href="<?= e(asset('css/admin-students.css')) ?>" rel="stylesheet">
  <?php endif; ?>
<?php if (in_array($current, ['admin-quan-ly-giang-vien','admin-phan-cong-giang-vien','admin-sinh-vien-giang-vien','admin-chi-tiet-giang-vien'], true)): ?>
  <link href="<?= e(asset('css/admin-lecturers.css')) ?>" rel="stylesheet">
<?php endif; ?>
<?php if (in_array($current, ['admin-quan-ly-doanh-nghiep','admin-chi-tiet-doanh-nghiep','admin-xet-duyet-doanh-nghiep','admin-quan-ly-nam-hoc','admin-quan-ly-dot-thuc-tap','admin-tao-dot-thuc-tap','admin-chi-tiet-dot-thuc-tap','admin-dieu-khien-dang-ky','admin-giam-sat-don-dang-ky','admin-chi-tiet-don-dang-ky','admin-theo-doi-tiep-nhan','admin-sinh-vien-theo-dot','admin-giam-sat-bao-cao','admin-chi-tiet-bao-cao','admin-thong-ke-toan-he-thong'], true)): ?>
  <link href="<?= e(asset('css/admin-enterprises.css')) ?>" rel="stylesheet">
<?php endif; ?>
<?php if (in_array($current, ['admin-sinh-vien-theo-dot','admin-giam-sat-bao-cao','admin-chi-tiet-bao-cao','admin-thong-ke-toan-he-thong'], true)): ?>
  <link href="<?= e(asset('css/admin-students-reports.css')) ?>" rel="stylesheet">
<?php endif; ?>
<?php if ($current === 'admin-thong-ke-toan-he-thong'): ?>
  <link href="<?= e(asset('css/admin-analytics.css')) ?>" rel="stylesheet">
<?php endif; ?>
<?php if ($current === 'admin-chi-tiet-sinh-vien'): ?>
  <link href="<?= e(asset('css/admin-student-detail.css')) ?>" rel="stylesheet">
<?php endif; ?>
</head>
<body class="bg-surface-secondary text-on-surface font-body antialiased">
<div class="admin-shell">
  <div id="admin-sidebar-backdrop" class="admin-backdrop" hidden></div>
  <aside id="admin-sidebar" class="admin-sidebar" aria-label="Điều hướng cổng quản trị">
    <div>
      <div class="admin-brand">
        <span class="admin-brand-icon material-symbols-outlined">admin_panel_settings</span>
        <span><small>CỔNG QUẢN TRỊ</small><b>QUẢN TRỊ HỆ THỐNG</b></span>
        <button class="admin-close" id="admin-close-sidebar" type="button" aria-label="Đóng menu"><span class="material-symbols-outlined">close</span></button>
      </div>
      <nav class="admin-nav">
        <p class="admin-nav-label">TỔNG QUAN</p>
        <a class="admin-nav-link <?= $current === 'admin-tong-quan' ? 'active' : '' ?>" href="<?= e(route_url('admin-tong-quan')) ?>">
          <span class="material-symbols-outlined">dashboard</span><span>Tổng quan hệ thống</span>
        </a>

        <p class="admin-nav-label">QUẢN TRỊ TÀI KHOẢN</p>
        <a class="admin-nav-link <?= in_array($current, ['admin-tai-khoan','admin-chi-tiet-tai-khoan','admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau'], true) ? 'active' : '' ?>" href="<?= e(route_url('admin-tai-khoan')) ?>">
          <span class="material-symbols-outlined">manage_accounts</span><span>Quản lý tài khoản</span>
        </a>
        <a class="admin-nav-link admin-nav-sublink <?= $current === 'admin-tao-tai-khoan' ? 'active' : '' ?>" href="<?= e(route_url('admin-tao-tai-khoan')) ?>">
          <span class="material-symbols-outlined">person_add</span><span>Tạo tài khoản</span>
        </a>
        <a class="admin-nav-link admin-nav-sublink <?= $current === 'admin-phan-quyen-tai-khoan' ? 'active' : '' ?>" href="<?= e(route_url('admin-phan-quyen-tai-khoan')) ?>" title="Chọn tài khoản cần phân quyền">
          <span class="material-symbols-outlined">admin_panel_settings</span><span>Phân quyền tài khoản</span>
        </a>
        <a class="admin-nav-link <?= in_array($current, ['admin-quan-ly-sinh-vien','admin-them-sinh-vien','admin-chi-tiet-sinh-vien','admin-cap-nhat-sinh-vien'], true) ? 'active' : '' ?>" href="<?= e(route_url('admin-quan-ly-sinh-vien')) ?>"><span class="material-symbols-outlined">school</span><span>Quản lý sinh viên</span></a>
        <a class="admin-nav-link <?= in_array($current, ['admin-quan-ly-giang-vien','admin-phan-cong-giang-vien','admin-sinh-vien-giang-vien','admin-chi-tiet-giang-vien'], true) ? 'active' : '' ?>" href="<?= e(route_url('admin-quan-ly-giang-vien')) ?>"><span class="material-symbols-outlined">co_present</span><span>Quản lý giảng viên</span></a>

        <p class="admin-nav-label">QUẢN LÝ ĐÀO TẠO</p>
        <a class="admin-nav-link <?= $current === 'admin-quan-ly-nam-hoc' ? 'active' : '' ?>" href="<?= e(route_url('admin-quan-ly-nam-hoc')) ?>"><span class="material-symbols-outlined">calendar_month</span><span>Quản lý năm học</span></a>
        <a class="admin-nav-link <?= in_array($current, ['admin-quan-ly-dot-thuc-tap','admin-tao-dot-thuc-tap','admin-chi-tiet-dot-thuc-tap','admin-dieu-khien-dang-ky'], true) ? 'active' : '' ?>" href="<?= e(route_url('admin-quan-ly-dot-thuc-tap')) ?>"><span class="material-symbols-outlined">event</span><span>Quản lý đợt thực tập</span></a>

        <p class="admin-nav-label">QUẢN LÝ DOANH NGHIỆP</p>
        <a class="admin-nav-link <?= in_array($current, ['admin-quan-ly-doanh-nghiep','admin-chi-tiet-doanh-nghiep','admin-xet-duyet-doanh-nghiep'], true) ? 'active' : '' ?>" href="<?= e(route_url('admin-quan-ly-doanh-nghiep')) ?>"><span class="material-symbols-outlined">domain</span><span>Danh sách doanh nghiệp</span></a>

        <p class="admin-nav-label">QUẢN LÝ THỰC TẬP</p>
        <a class="admin-nav-link <?= in_array($current, ['admin-giam-sat-don-dang-ky','admin-chi-tiet-don-dang-ky'], true) ? 'active' : '' ?>" href="<?= e(route_url('admin-giam-sat-don-dang-ky')) ?>"><span class="material-symbols-outlined">assignment</span><span>Giám sát đơn đăng ký</span></a>
        <a class="admin-nav-link <?= $current === 'admin-theo-doi-tiep-nhan' ? 'active' : '' ?>" href="<?= e(route_url('admin-theo-doi-tiep-nhan')) ?>"><span class="material-symbols-outlined">task_alt</span><span>Theo dõi tiếp nhận</span></a>
        <a class="admin-nav-link <?= $current === 'admin-sinh-vien-theo-dot' ? 'active' : '' ?>" href="<?= e(route_url('admin-sinh-vien-theo-dot')) ?>"><span class="material-symbols-outlined">groups</span><span>Sinh viên theo đợt</span></a>
        <a class="admin-nav-link <?= in_array($current,['admin-giam-sat-bao-cao','admin-chi-tiet-bao-cao'],true) ? 'active' : '' ?>" href="<?= e(route_url('admin-giam-sat-bao-cao')) ?>"><span class="material-symbols-outlined">description</span><span>Giám sát báo cáo</span></a>
        <a class="admin-nav-link <?= $current === 'admin-quan-ly-danh-gia' ? 'active' : '' ?>" href="<?= e(route_url('admin-quan-ly-danh-gia')) ?>"><span class="material-symbols-outlined">fact_check</span><span>Quản lý đánh giá</span></a>

        <p class="admin-nav-label">THỐNG KÊ & HỆ THỐNG</p>
        <a class="admin-nav-link <?= $current === 'admin-thong-ke-toan-he-thong' ? 'active' : '' ?>" href="<?= e(route_url('admin-thong-ke-toan-he-thong')) ?>"><span class="material-symbols-outlined">analytics</span><span>Thống kê toàn hệ thống</span></a>
        <a class="admin-nav-link <?= $current === 'admin-trung-tam-thong-bao' ? 'active' : '' ?>" href="<?= e(route_url('admin-trung-tam-thong-bao')) ?>"><span class="material-symbols-outlined">notifications</span><span>Trung tâm thông báo</span></a>
        <a class="admin-nav-link <?= $current === 'admin-thong-bao-loi-he-thong' ? 'active' : '' ?>" href="<?= e(route_url('admin-thong-bao-loi-he-thong')) ?>"><span class="material-symbols-outlined">notification_important</span><span>Thông báo lỗi hệ thống</span></a>
      </nav>
    </div>
    <div class="admin-side-user">
      <span class="admin-avatar"><?= e($initial) ?></span>
      <span class="admin-user-copy"><b><?= e($adminName) ?></b><small>Quản trị viên · <?= e($adminCode) ?></small></span>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar" role="banner">
      <div class="admin-top-left">
        <button id="admin-mobile-menu-toggle" class="admin-menu-toggle" type="button"
                aria-label="Mở menu điều hướng" aria-controls="admin-sidebar" aria-expanded="false">
          <span class="material-symbols-outlined" aria-hidden="true">menu</span>
        </button>
        <button id="admin-desktop-collapse-toggle" class="admin-desktop-toggle" type="button"
                aria-label="Thu gọn hoặc mở rộng thanh bên" aria-controls="admin-sidebar" aria-expanded="true">
          <span class="material-symbols-outlined" aria-hidden="true">dock_to_right</span>
        </button>
        <?php partial('breadcrumb', ['page' => $page, 'home_route' => 'admin-tong-quan']); ?>
      </div>

      <div class="admin-top-actions">
        <label class="admin-search" aria-label="Tìm kiếm toàn hệ thống">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <input type="search" aria-label="Tìm kiếm sinh viên, giảng viên, doanh nghiệp, đợt thực tập"
                 placeholder="Tìm kiếm sinh viên, giảng viên, doanh nghiệp, đợt thực tập..."
                 title="Tìm kiếm toàn cục chưa được tích hợp">
        </label>
        <button class="admin-search-mobile" type="button" disabled aria-label="Tìm kiếm chưa được tích hợp"
                title="Tìm kiếm toàn cục chưa được tích hợp">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
        </button>

        <div class="admin-popover-wrap admin-notification-wrap">
          <button id="admin-notification-toggle" class="admin-icon-button" type="button"
                  aria-haspopup="true" aria-expanded="false" aria-controls="admin-notification-dropdown"
                  aria-label="Thông báo (<?= e($adminUnreadCount) ?>)">
            <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
            <span class="admin-notification-badge"><?= e($adminUnreadCount) ?></span>
          </button>
          <div id="admin-notification-dropdown" class="admin-popover admin-notification-dropdown" hidden>
            <div class="admin-popover-heading">
              <strong>Thông báo</strong>
              <span><?= e($adminUnreadCount) ?> chưa đọc</span>
            </div>
            <?php if ($adminNotifications !== []): ?>
              <div class="admin-notification-list">
                <?php foreach ($adminNotifications as $notice): ?>
                  <article class="admin-notification-item <?= !empty($notice['unread']) ? 'is-unread' : '' ?>">
                    <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
                    <div><b><?= e($notice['title'] ?? '') ?></b><small><?= e($notice['meta'] ?? '') ?></small></div>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="admin-notification-empty">
                <span class="material-symbols-outlined" aria-hidden="true">notifications_off</span>
                <b>Chưa có thông báo dành cho Admin</b>
                <p>Hệ thống thông báo hiện chưa hỗ trợ người nhận thuộc vai trò quản trị viên.</p>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="admin-popover-wrap admin-account-wrap">
          <button id="admin-profile-toggle" class="admin-account-trigger" type="button"
                  aria-haspopup="true" aria-expanded="false" aria-controls="admin-profile-dropdown">
            <span class="admin-avatar admin-header-avatar"><?= e($adminInitials) ?></span>
            <span class="admin-header-account-copy">
              <b><?= e($adminName) ?></b>
              <small><?= e($adminEmail !== '' ? $adminEmail : $adminCode) ?></small>
            </span>
            <span class="material-symbols-outlined admin-account-chevron" aria-hidden="true">expand_more</span>
          </button>
          <div id="admin-profile-dropdown" class="admin-popover admin-profile-dropdown" hidden>
            <div class="admin-account-summary">
              <span class="admin-avatar admin-dropdown-avatar"><?= e($adminInitials) ?></span>
              <div><b><?= e($adminName) ?></b><small><?= e($adminEmail) ?></small><small>Mã quản trị: <?= e($adminCode) ?></small></div>
            </div>
            <div class="admin-account-menu">
              <a class="admin-account-menu-item" href="<?= e(route_url('admin-chi-tiet-tai-khoan') . '&id=' . rawurlencode((string) ($authUser['ma_tk'] ?? ''))) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">account_circle</span>
                <span>Thông tin tài khoản</span>
                <small>Xem chi tiết</small>
              </a>
              <a class="admin-account-menu-item" href="<?= e(route_url('admin-chi-tiet-tai-khoan') . '&id=' . rawurlencode((string) ($authUser['ma_tk'] ?? '')) . '#profile') ?>">
                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                <span>Hồ sơ cá nhân</span>
                <small>Thông tin liên kết</small>
              </a>
              <a class="admin-account-menu-item" href="<?= e(route_url('admin-dat-lai-mat-khau') . '&id=' . rawurlencode((string) ($authUser['ma_tk'] ?? ''))) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                <span>Đổi mật khẩu</span>
                <small>Cập nhật bảo mật</small>
              </a>
            </div>
            <div class="admin-account-logout">
              <form method="post" action="<?= e(route_url('dang-xuat')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['logout_csrf'] ?? '') ?>">
                <button type="submit">
                  <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                  <span>Đăng xuất</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </header>
    <main class="admin-content"><?= $content ?></main>
  </div>
</div>
<script src="<?= e(asset('js/admin-dashboard.js')) ?>"></script>
<?php if (in_array($current, ['admin-tai-khoan','admin-tao-tai-khoan','admin-chi-tiet-tai-khoan','admin-phan-quyen-tai-khoan'], true)): ?>
<script src="<?= e(asset('js/admin-accounts.js')) ?>"></script>
<?php endif; ?>
<?php if (in_array($current, ['admin-chi-tiet-tai-khoan','admin-phan-quyen-tai-khoan','admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau'], true)): ?>
<script src="<?= e(asset('js/admin-account-pages.js')) ?>"></script>
<?php endif; ?>
<?php if (in_array($current, ['admin-phan-cong-giang-vien','admin-chi-tiet-giang-vien'], true)): ?><script src="<?= e(asset('js/admin-lecturers.js')) ?>" defer></script><?php endif; ?>
</body>
</html>

<?php if (in_array($current, ['admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau'], true)): ?>
<script src="<?= e(asset('js/admin-account-actions.js')) ?>"></script>
<?php endif; ?>
<?php if ($current === 'admin-chi-tiet-sinh-vien'): ?>
<script src="<?= e(asset('js/admin-student-detail.js')) ?>"></script>
<?php endif; ?>

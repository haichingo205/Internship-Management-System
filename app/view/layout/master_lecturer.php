<?php
/** Layout riêng cho phân hệ Giảng viên. */
$teacherName = (string) ($demo['student']['name'] ?? 'Giảng viên');
$teacherCode = (string) ($demo['student']['code'] ?? '');
$teacherInitials = (string) ($demo['student']['initials'] ?? 'GV');
$currentSlug = (string) ($page['slug'] ?? '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page['title'] ?? 'Cổng giảng viên') ?> — <?= e(APP_NAME) ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script src="<?= e(asset('js/tailwind-config.js')) ?>"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('css/lecturer-layout.css')) ?>" rel="stylesheet">
</head>
<body class="bg-surface-secondary text-on-surface font-body antialiased">
<div class="lecturer-shell">
<div class="lecturer-backdrop" data-sidebar-backdrop></div>
<aside class="lecturer-sidebar" id="lecturer-sidebar" aria-label="Điều hướng giảng viên">
  <div class="lecturer-brand">
    <span class="material-symbols-outlined brand-icon">school</span>
    <div><strong>Cổng Giảng viên</strong><small>HỆ THỐNG QUẢN LÝ THỰC TẬP</small></div>
    <button class="lecturer-close" type="button" data-sidebar-close aria-label="Đóng menu"><span class="material-symbols-outlined">close</span></button>
  </div>
  <nav class="lecturer-nav">
  <?php foreach ($menu as $group): ?>
    <section class="lecturer-nav-group">
      <div class="lecturer-nav-heading"><?= e($group['label']) ?></div>
      <?php foreach ($group['items'] as $item): $enabled = !empty($item['enabled']); $active = $enabled && $currentSlug === $item['slug']; ?>
        <?php if ($enabled): ?>
        <a class="lecturer-nav-item <?= $active ? 'is-active' : '' ?>" href="<?= e(route_url($item['slug'])) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
          <span class="material-symbols-outlined"><?= e($item['icon']) ?></span><span><?= e($item['label']) ?></span>
        </a>
        <?php else: ?>
        <span class="lecturer-nav-item is-disabled" aria-disabled="true" title="Chức năng chưa được triển khai">
          <span class="material-symbols-outlined"><?= e($item['icon']) ?></span><span><?= e($item['label']) ?></span><small>Chưa triển khai</small>
        </span>
        <?php endif; ?>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  </nav>
  <div class="lecturer-sidebar-user">
    <div class="lecturer-avatar"><?= e($teacherInitials) ?></div>
    <div class="lecturer-user-meta"><strong><?= e($teacherName) ?></strong><small>MSGV: <?= e($teacherCode) ?></small></div>
    <form method="post" action="<?= e(route_url('dang-xuat')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['logout_csrf'] ?? '') ?>">
      <button class="lecturer-logout" type="submit" aria-label="Đăng xuất"><span class="material-symbols-outlined">logout</span></button>
    </form>
  </div>
</aside>
<div class="lecturer-main">
<header class="lecturer-topbar">
  <button class="lecturer-menu-toggle" type="button" data-sidebar-open aria-label="Mở menu"><span class="material-symbols-outlined">left_panel_open</span></button>
  <div class="lecturer-heading"><div class="lecturer-breadcrumb"><a href="<?= e(route_url('dashboard')) ?>">Trang chủ</a><span>›</span><span><?= e($page['group'] ?? 'Tổng quan') ?></span><span>›</span><strong><?= e($page['title'] ?? '') ?></strong></div><h1><?= e($page['title'] ?? '') ?></h1></div>
  <div class="lecturer-topbar-right">
    <div class="lecturer-search"><span class="material-symbols-outlined">search</span><input type="search" placeholder="Tìm kiếm doanh nghiệp, đợt thực tập..." disabled aria-label="Tìm kiếm (chưa triển khai)"></div>
    <div class="lecturer-popover-wrap">
      <button class="lecturer-popover-trigger" type="button" data-notice-toggle aria-label="Thông báo"><span class="material-symbols-outlined">notifications</span></button>
      <div class="lecturer-popover lecturer-notice-popover" data-notice-panel hidden>
        <strong>Thông báo gần đây</strong>
        <?php foreach (($demo['notifications'] ?? []) as $notice): ?>
          <div class="lecturer-popover-row"><span><?= e($notice['TIEU_DE']) ?></span><small><?= e((new DateTimeImmutable($notice['NGAY_GUI']))->format('d/m/Y')) ?></small></div>
        <?php endforeach; ?>
        <?php if (empty($demo['notifications'])): ?><p>Chưa có thông báo.</p><?php endif; ?>
        <a class="lecturer-popover-link" href="<?= e(route_url('gv-thong-bao')) ?>">Xem tất cả thông báo</a>
      </div>
    </div>
    <div class="lecturer-popover-wrap">
      <button class="lecturer-account lecturer-popover-trigger" type="button" data-profile-toggle>
        <div class="lecturer-avatar small"><?= e($teacherInitials) ?></div><div><strong><?= e($teacherName) ?></strong><small><?= e($teacherCode) ?></small></div><span class="material-symbols-outlined">expand_more</span>
      </button>
      <div class="lecturer-popover lecturer-profile-popover" data-profile-panel hidden>
        <strong><?= e($teacherName) ?></strong><small><?= e($teacherCode) ?></small>
        <a href="<?= e(route_url('gv-ho-so')) ?>">Hồ sơ giảng viên</a>
        <a href="<?= e(route_url('gv-cai-dat-tai-khoan')) ?>">Cài đặt tài khoản</a>
        <form method="post" action="<?= e(route_url('dang-xuat')) ?>"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['logout_csrf'] ?? '') ?>"><button type="submit">Đăng xuất</button></form>
      </div>
    </div>
  </div>
</header>
<main class="lecturer-content"><?= $content ?></main>
</div></div>
<script src="<?= e(asset('js/lecturer-layout.js')) ?>"></script>
</body></html>

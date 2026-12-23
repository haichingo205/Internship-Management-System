<?php
/** Breadcrumb + tiêu đề trang. Biến: $page; $home_route tùy chọn (mặc định dashboard). */
$homeRoute = isset($home_route) && is_string($home_route)
    ? $home_route
    : (($_SESSION['auth_user']['vai_tro'] ?? '') === 'DOANH_NGHIEP' ? 'dn-tong-quan' : 'dashboard');
?>
<div class="flex flex-col min-w-0">
  <nav aria-label="Breadcrumb" class="flex items-center gap-xxs text-text-muted">
    <a href="<?= e(route_url($homeRoute)) ?>" class="font-caption text-label-sm hover:text-on-surface">Trang chủ</a>
    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
    <span id="breadcrumb-group" class="font-caption text-label-sm"><?= e($page['group']) ?></span>
    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
    <span id="breadcrumb-current" class="font-label text-label-sm text-primary"><?= e($page['breadcrumb_current'] ?? $page['title']) ?></span>
  </nav>
  <h1 id="header-page-title" class="font-headline text-headline-sm text-on-surface leading-tight"><?= e($page['title']) ?></h1>
</div>

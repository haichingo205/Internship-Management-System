<?php
/** Topbar 64px + breadcrumb + tìm kiếm. Biến: $page, $demo */
$st = $demo['student'];
?>
<header class="sticky top-0 z-20 h-[64px] bg-surface/90 backdrop-blur-md border-b border-border px-md lg:px-xl flex items-center justify-between gap-md">
  <div class="flex items-center gap-md min-w-0">
    <button id="mobile-menu-btn" type="button" aria-label="Mở menu điều hướng" class="lg:hidden w-9 h-9 rounded-sm border border-border bg-surface text-on-surface flex items-center justify-center hover:bg-surface-secondary shrink-0">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
    </button>
    <button id="desktop-collapse-btn" type="button" aria-label="Thu gọn hoặc mở rộng thanh bên" class="hidden lg:flex w-9 h-9 rounded-sm border border-border bg-surface text-text-muted hover:text-on-surface hover:bg-surface-secondary items-center justify-center shrink-0 transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">dock_to_right</span>
    </button>
    <?php partial('breadcrumb', compact('page')); ?>
  </div>

  <div class="flex items-center gap-sm lg:gap-md shrink-0">
    <?php if (($_SESSION['auth_user']['vai_tro'] ?? '') === 'DOANH_NGHIEP'): ?>
      <form method="get" action="<?= e(route_url('dn-ho-so-ung-tuyen')) ?>" class="relative hidden md:flex items-center">
        <input type="hidden" name="page" value="dn-ho-so-ung-tuyen">
        <span class="material-symbols-outlined text-[18px] text-text-muted absolute left-sm pointer-events-none" aria-hidden="true">search</span>
        <input type="search" name="q" aria-label="Tìm kiếm hồ sơ ứng tuyển" placeholder="Tìm kiếm hồ sơ, sinh viên..." class="w-64 xl:w-80 h-[40px] rounded-pill border border-border bg-surface-secondary pl-xl pr-md text-caption-md text-on-surface placeholder:text-text-secondary focus:bg-surface focus:border-primary-focus focus:ring-2 focus:ring-primary-focus/20 focus:outline-none transition-colors duration-state-change">
      </form>
    <?php else: ?>
      <div class="relative hidden md:flex items-center">
        <span class="material-symbols-outlined text-[18px] text-text-muted absolute left-sm pointer-events-none" aria-hidden="true">search</span>
        <input type="search" aria-label="Tìm kiếm nhanh" placeholder="Tìm kiếm doanh nghiệp, đợt thực tập..." class="w-64 xl:w-80 h-[40px] rounded-pill border border-border bg-surface-secondary pl-xl pr-md text-caption-md text-on-surface placeholder:text-text-secondary focus:bg-surface focus:border-primary-focus focus:ring-2 focus:ring-primary-focus/20 focus:outline-none transition-colors duration-state-change">
      </div>
    <?php endif; ?>

    <?php if (in_array(($_SESSION['auth_user']['vai_tro'] ?? ''), ['SINH_VIEN', 'DOANH_NGHIEP'], true)): ?>
          <?php
            $notificationRoute = ($_SESSION['auth_user']['vai_tro'] ?? '') === 'DOANH_NGHIEP' ? 'dn-thong-bao' : 'thong-bao';
          ?>
          <?php partial('notification_dropdown', ['notifications' => $demo['notifications'], 'count' => $demo['badges']['notifications'], 'notification_route' => $notificationRoute]); ?>
    <?php endif; ?>
    <?php partial('profile_dropdown', ['student' => $st]); ?>
  </div>
</header>

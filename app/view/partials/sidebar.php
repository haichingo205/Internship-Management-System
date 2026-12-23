<?php
/** Sidebar + backdrop mobile. Biến: $menu, $page, $demo */
$activeCls = 'bg-surface text-primary border border-border';
$idleCls   = 'text-on-surface hover:bg-surface/70 border border-transparent';
$tones     = ['primary' => 'bg-primary-container text-on-primary-container', 'info' => 'bg-info-container text-on-info-container'];
$st        = $demo['student'];
$portalLabel = $demo['role_label'] ?? 'Cổng Sinh Viên';
$role = $_SESSION['auth_user']['vai_tro'] ?? '';
$codeLabel = $role === 'GIANG_VIEN' ? 'MSGV' : ($role === 'DOANH_NGHIEP' ? 'Mã DN' : 'MSSV');
?>
<!-- Backdrop drawer mobile/tablet -->
<div id="mobile-backdrop" class="fixed inset-0 bg-ink/30 z-30 hidden lg:hidden" aria-hidden="true"></div>

<aside id="app-sidebar" aria-label="Điều hướng <?= e($portalLabel) ?>" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-[250px] shrink-0 bg-surface-secondary border-r border-border flex flex-col justify-between -translate-x-full lg:translate-x-0 transition-transform duration-surface-enter ease-surface-enter">
  <div class="flex flex-col flex-1 overflow-y-auto">
    <div class="min-h-[64px] px-sm py-xs border-b border-border flex flex-col justify-center gap-xxs shrink-0">
      <div class="flex items-center justify-between gap-xs">
        <div class="flex items-center gap-xs min-w-0">
          <div class="w-6 h-6 rounded-xs bg-primary text-on-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">school</span>
          </div>
          <span class="sidebar-label font-caption text-label-sm text-text-muted"><?= e($portalLabel) ?></span>
        </div>
        <button id="mobile-close-btn" type="button" aria-label="Đóng thanh điều hướng" class="lg:hidden w-8 h-8 rounded-sm text-text-muted hover:bg-surface flex items-center justify-center">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
      </div>
      <p class="sidebar-label font-headline text-label-sm text-on-surface tracking-tight">HỆ THỐNG QUẢN LÝ THỰC TẬP</p>
    </div>

    <nav class="p-sm flex flex-col gap-md" aria-label="Menu chính">
      <?php foreach ($menu as $group): ?>
      <div class="nav-group">
        <button type="button" data-group-toggle="<?= e($group['id']) ?>" aria-expanded="true" class="sidebar-group-header w-full flex items-center justify-between px-sm py-xxs text-text-muted hover:text-on-surface transition-colors duration-state-change">
          <span class="font-label text-label-sm uppercase tracking-wider"><?= e($group['label']) ?></span>
          <span class="material-symbols-outlined text-[16px] group-chevron transition-transform duration-state-change" aria-hidden="true">expand_more</span>
        </button>
        <div id="<?= e($group['id']) ?>" class="mt-xxs flex flex-col gap-xxs">
          <?php foreach ($group['items'] as $item):
            $isActive = $item['slug'] === ($page['active_slug'] ?? $page['slug']);
            $badge    = $item['badge'] ?? null;
            $linkCls  = 'nav-link flex items-center gap-sm px-sm py-xs rounded-sm font-label text-label-md transition-colors duration-state-change'
                      . ($badge ? ' justify-between' : '') . ' ' . ($isActive ? $activeCls : $idleCls);
            $iconCls  = 'material-symbols-outlined text-[18px] shrink-0' . ($isActive ? '' : ' text-text-muted');
          ?>
          <a href="<?= e(route_url($item['slug'])) ?>" data-nav-item<?= $isActive ? ' aria-current="page"' : '' ?> class="<?= e($linkCls) ?>">
            <?php if ($badge): ?>
            <span class="flex items-center gap-sm">
              <span class="<?= e($iconCls) ?>" aria-hidden="true"><?= e($item['icon']) ?></span>
              <span class="sidebar-label"><?= e($item['label']) ?></span>
            </span>
            <span class="sidebar-label rounded-pill <?= e($tones[$badge['tone']] ?? $tones['primary']) ?> px-xs py-1 font-label text-label-sm tabular-nums"><?= e($demo['badges'][$badge['key']] ?? 0) ?></span>
            <?php else: ?>
            <span class="<?= e($iconCls) ?>" aria-hidden="true"><?= e($item['icon']) ?></span>
            <span class="sidebar-label"><?= e($item['label']) ?></span>
            <?php endif; ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </nav>
  </div>

  <div class="p-sm border-t border-border bg-surface-secondary shrink-0">
    <div class="flex items-center justify-between gap-sm px-xs py-xs rounded-sm">
      <div class="flex items-center gap-sm min-w-0">
        <div class="w-9 h-9 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0 font-label text-label-sm"><?= e($st['initials']) ?></div>
        <div class="sidebar-label min-w-0">
          <p class="font-label text-label-md text-on-surface leading-tight"><?= e($st['name']) ?></p>
          <p class="font-caption text-label-sm text-text-muted tabular-nums"><?= e($codeLabel) ?>: <?= e($st['code']) ?></p>
        </div>
      </div>
      <form method="post" action="<?= e(route_url('dang-xuat')) ?>" class="sidebar-label">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['logout_csrf'] ?? '') ?>">
        <button type="submit" aria-label="Đăng xuất" title="Đăng xuất" class="w-8 h-8 rounded-sm text-text-muted hover:text-error hover:bg-error-container/50 flex items-center justify-center shrink-0 transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
        </button>
      </form>
    </div>
  </div>
</aside>

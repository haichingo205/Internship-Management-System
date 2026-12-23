<?php
/** Avatar + menu hồ sơ. Biến: $student */
$role = $_SESSION['auth_user']['vai_tro'] ?? '';
$links = $role === 'SINH_VIEN'
    ? [
        ['ho-so-ca-nhan', 'person', 'Hồ sơ cá nhân'],
        ['quan-ly-cv', 'description', 'Quản lý CV'],
        ['cai-dat-tai-khoan', 'settings', 'Cài đặt tài khoản'],
    ]
    : ($role === 'DOANH_NGHIEP'
        ? [
            ['dn-cai-dat-tai-khoan', 'settings', 'Cài đặt tài khoản'],
            ['dn-thong-bao', 'notifications', 'Trung tâm thông báo'],
        ]
        : []);
?>
<div class="relative pl-sm border-l border-border">
  <button id="profile-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="profile-dropdown" class="flex items-center gap-xs rounded-pill py-xxs pr-xs pl-xxs hover:bg-surface-secondary transition-colors duration-state-change">
    <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-label text-label-sm"><?= e($student['initials']) ?></div>
    <span class="hidden sm:inline font-label text-label-md text-on-surface"><?= e($student['name']) ?></span>
    <span class="material-symbols-outlined text-[18px] text-text-muted" aria-hidden="true">expand_more</span>
  </button>

  <div id="profile-dropdown" hidden class="absolute right-0 mt-xs w-60 rounded-lg border border-border bg-surface shadow-[0_12px_32px_rgba(29,29,31,0.12)] py-xs z-50">
    <div class="px-md py-sm border-b border-divider">
      <p class="font-label text-label-md text-on-surface"><?= e($student['name']) ?></p>
      <p class="font-caption text-label-sm text-text-muted tabular-nums"><?= e($student['code']) ?> • <?= e($student['faculty']) ?></p>
    </div>
    <div class="py-xxs">
      <?php foreach ($links as [$slug, $icon, $label]): ?>
      <a href="<?= e(route_url($slug)) ?>" class="flex items-center gap-sm px-md py-xs text-on-surface hover:bg-surface-secondary font-body text-caption-md">
        <span class="material-symbols-outlined text-[18px] text-text-muted" aria-hidden="true"><?= e($icon) ?></span>
        <span><?= e($label) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <div class="pt-xxs border-t border-divider">
      <form method="post" action="<?= e(route_url('dang-xuat')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['logout_csrf'] ?? '') ?>">
        <button type="submit" class="w-full flex items-center gap-sm px-md py-xs text-error hover:bg-error-container/40 font-label text-caption-md">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
          <span>Đăng xuất</span>
        </button>
      </form>
    </div>
  </div>
</div>

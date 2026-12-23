<?php
/** Chuông thông báo + dropdown. Biến: $notifications, $count */
$notificationRoute = $notification_route ?? 'thong-bao';
$tones = [
    'info'    => 'bg-info-container text-on-info-container',
    'success' => 'bg-success-container text-on-success-container',
    'warning' => 'bg-warning-container text-on-warning-container',
];
?>
<div class="relative">
  <button id="notif-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="notif-dropdown" aria-label="Thông báo (<?= e($count) ?>)" class="relative w-10 h-10 rounded-full bg-surface-secondary border border-border text-on-surface flex items-center justify-center hover:bg-divider transition-colors duration-state-change">
    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">notifications</span>
    <span class="absolute -top-1 -right-1 min-w-4 h-4 px-xxs rounded-pill bg-primary text-on-primary font-label text-label-sm flex items-center justify-center tabular-nums"><?= e($count) ?></span>
  </button>

  <div id="notif-dropdown" hidden class="absolute right-0 mt-xs w-80 sm:w-96 rounded-lg border border-border bg-surface shadow-[0_12px_32px_rgba(29,29,31,0.12)] overflow-hidden z-50">
    <div class="px-md py-sm border-b border-border flex items-center justify-between bg-surface-pearl">
      <span class="font-headline text-label-lg text-on-surface">Thông báo gần đây (<?= e($count) ?>)</span>
    </div>
    <div class="divide-y divide-divider max-h-80 overflow-y-auto">
      <?php foreach ($notifications as $n): ?>
      <a href="<?= e(route_url($notificationRoute)) ?>" class="p-md flex items-start gap-sm transition-colors duration-state-change <?= $n['unread'] ? 'bg-primary-container/25 hover:bg-primary-container/40' : 'hover:bg-surface-pearl' ?>">
        <div class="w-8 h-8 rounded-full <?= e($tones[$n['tone']] ?? $tones['info']) ?> flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= e($n['icon']) ?></span>
        </div>
        <div class="min-w-0">
          <p class="font-body text-label-md text-on-surface"><?= e($n['title']) ?></p>
          <p class="font-caption text-label-sm text-text-muted mt-xxs"><?= e($n['meta']) ?></p>
        </div>
      </a>
      <?php endforeach; ?>
      <?php if ($notifications === []): ?>
      <p class="p-md font-body text-caption-md text-text-muted">Chưa có thông báo.</p>
      <?php endif; ?>
    </div>
    <div class="px-md py-xs border-t border-border bg-surface-pearl text-center">
      <a href="<?= e(route_url($notificationRoute)) ?>" class="font-label text-label-md text-primary hover:underline">Xem tất cả thông báo</a>
    </div>
  </div>
</div>

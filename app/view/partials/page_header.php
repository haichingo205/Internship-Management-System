<?php /** Tiêu đề nội dung + huy hiệu. Biến: $heading, $subtitle, $badge_icon, $badge_text */ ?>
<section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
  <div>
    <h2 id="main-section-title" class="font-display text-headline-lg text-on-surface text-balance"><?= e($heading) ?></h2>
    <p class="font-body text-body-md text-text-muted mt-xxs text-pretty"><?= e($subtitle) ?></p>
  </div>
  <div class="flex items-center gap-sm shrink-0">
    <span class="inline-flex items-center gap-xxs rounded-pill bg-info-container text-on-info-container px-md py-xs font-label text-label-sm">
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= e($badge_icon) ?></span>
      <?= e($badge_text) ?>
    </span>
  </div>
</section>

<?php /** Trang chưa triển khai / 404. Biến: $page */ ?>
<section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-xs">
  <h2 class="font-headline text-headline-md text-on-surface"><?= e($page['title']) ?></h2>
  <p class="font-body text-body-md text-text-muted">
    <?= e($page['message'] ?? 'Trang này chưa được triển khai và sẽ được xây dựng ở giai đoạn tiếp theo.') ?>
  </p>
  <a href="<?= e(route_url('dashboard')) ?>" class="mt-xs self-start font-label text-label-md text-primary hover:underline">Quay lại Dashboard</a>
</section>

<?php
/** Layout master: $page, $menu, $demo, $content */
?><!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page['title']) ?> — <?= e(APP_NAME) ?></title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script src="<?= e(asset('js/tailwind-config.js')) ?>"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
  <?php if (($_SESSION['auth_user']['vai_tro'] ?? '') === 'DOANH_NGHIEP'): ?>
  <link href="<?= e(asset('css/enterprise-recruitment.css')) ?>" rel="stylesheet">
  <?php endif; ?>
</head>
<body class="bg-surface-secondary text-on-surface font-body antialiased<?= (($_SESSION['auth_user']['vai_tro'] ?? '') === 'DOANH_NGHIEP') ? ' enterprise-app' : '' ?>">
  <div class="min-h-screen flex bg-surface-secondary text-on-surface">
    <?php partial('sidebar', compact('menu', 'page', 'demo')); ?>

    <div class="flex-1 min-w-0 flex flex-col">
      <?php partial('topbar', compact('page', 'demo')); ?>

      <main class="flex-1 w-full max-w-[1440px] mx-auto p-md sm:p-lg lg:p-xl flex flex-col gap-lg">
        <?= $content ?>
      </main>
    </div>
  </div>

  <script src="<?= e(asset('js/layout.js')) ?>"></script>
  <?php if (($_SESSION['auth_user']['vai_tro'] ?? '') === 'DOANH_NGHIEP'): ?>
  <script src="<?= e(asset('js/enterprise-recruitment.js')) ?>"></script>
  <?php endif; ?>
</body>
</html>

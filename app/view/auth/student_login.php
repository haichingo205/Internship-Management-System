<?php
declare(strict_types=1);
/** Guest page đăng nhập; không sử dụng Master Layout. */
$errorMessage = isset($errorMessage) && is_string($errorMessage) ? $errorMessage : '';
$csrfToken = isset($csrfToken) && is_string($csrfToken) ? $csrfToken : '';
$identifier = isset($identifier) && is_string($identifier) ? $identifier : '';
?><!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#F5F5F7">
  <title>Đăng nhập — <?= e(APP_NAME) ?></title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script src="<?= e(asset('js/tailwind-config.js')) ?>"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('css/student-login.css')) ?>" rel="stylesheet">
</head>
<body class="student-login-page bg-surface-secondary text-on-surface font-body antialiased">
  <div class="student-login-shell min-h-screen flex flex-col justify-between p-md sm:p-lg lg:p-xl">
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between py-sm">
      <div class="flex items-center gap-sm min-w-0">
        <div class="w-9 h-9 rounded-sm bg-primary text-on-primary flex items-center justify-center shrink-0" aria-hidden="true">
          <span class="material-symbols-outlined text-[20px]">school</span>
        </div>
        <div class="min-w-0">
          <p class="font-headline text-label-lg text-on-surface leading-tight">HỆ THỐNG QUẢN LÝ THỰC TẬP</p>
          <p class="font-caption text-label-sm text-text-muted">Trường Đại học Công nghệ Thông tin • Cổng Quản trị, Sinh viên, Giảng viên và Doanh nghiệp</p>
        </div>
      </div>
      <span class="hidden sm:inline-flex items-center rounded-pill bg-surface border border-border px-md py-xxs font-label text-label-sm text-text-muted shrink-0">Năm học 2026–2027</span>
    </header>

    <main class="w-full max-w-md mx-auto my-auto py-xl">
      <section class="student-login-card bg-surface border border-border rounded-lg p-lg sm:p-xl flex flex-col gap-lg" aria-labelledby="login-title">
        <div class="text-center">
          <div class="w-12 h-12 rounded-md bg-primary-container text-on-primary-container flex items-center justify-center mx-auto mb-md" aria-hidden="true">
            <span class="material-symbols-outlined text-[24px]">lock_person</span>
          </div>
          <h1 id="login-title" class="font-display text-headline-lg text-on-surface">Đăng nhập hệ thống</h1>
          <p class="font-body text-body-md text-text-muted mt-xs text-balance">Sử dụng tên đăng nhập, mã sinh viên/giảng viên hoặc email đã đăng ký.</p>
        </div>

        <form id="student-login-form" class="flex flex-col gap-md" method="post" action="<?= e(route_url('dang-nhap')) ?>" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <label class="flex flex-col gap-xs" for="login-identifier">
            <span class="font-label text-label-md text-on-surface">Tên đăng nhập, mã sinh viên/giảng viên hoặc email quản trị</span>
            <span class="relative flex items-center">
              <span class="material-symbols-outlined text-[18px] text-text-muted absolute left-md pointer-events-none" aria-hidden="true">badge</span>
              <input id="login-identifier" name="identifier" type="text" value="<?= e($identifier) ?>" placeholder="VD: sv001, gv001, admin hoặc email đăng ký" autocomplete="username" required maxlength="150" class="student-login-input w-full rounded-sm border border-border bg-surface pl-xxl pr-md py-sm text-body-md text-on-surface placeholder:text-text-secondary focus:border-primary-focus focus:ring-2 focus:ring-primary-focus/20 focus:outline-none transition-colors duration-state-change">
            </span>
            <span class="field-error" id="identifier-error" aria-live="polite"></span>
          </label>

          <label class="flex flex-col gap-xs" for="login-password">
            <span class="font-label text-label-md text-on-surface">Mật khẩu</span>
            <span class="relative flex items-center">
              <span class="material-symbols-outlined text-[18px] text-text-muted absolute left-md pointer-events-none" aria-hidden="true">lock</span>
              <input id="login-password" name="password" type="password" placeholder="Nhập mật khẩu của bạn" autocomplete="current-password" required class="student-login-input w-full rounded-sm border border-border bg-surface pl-xxl pr-xxl py-sm text-body-md text-on-surface placeholder:text-text-secondary focus:border-primary-focus focus:ring-2 focus:ring-primary-focus/20 focus:outline-none transition-colors duration-state-change">
              <button id="toggle-password-btn" type="button" aria-label="Hiện mật khẩu" aria-pressed="false" class="absolute right-sm p-xxs rounded-sm text-text-muted hover:text-on-surface focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-focus transition-colors duration-state-change">
                <span id="toggle-password-icon" class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
              </button>
            </span>
            <span class="field-error" id="password-error" aria-live="polite"></span>
          </label>

          <div class="flex items-center justify-between gap-sm">
            <label class="inline-flex items-center gap-xs cursor-pointer">
              <input id="remember-me" name="remember_me" type="checkbox" value="1" class="w-4 h-4 rounded-xs border-border text-primary focus:ring-primary-focus/30">
              <span class="font-body text-caption-md text-on-surface">Ghi nhớ đăng nhập</span>
            </label>
            <a href="#login-support" class="font-label text-label-md text-primary hover:underline">Quên mật khẩu?</a>
          </div>

          <?php if ($errorMessage !== ''): ?>
            <div class="login-feedback login-feedback-error p-sm rounded-sm flex items-start gap-xs" role="alert">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">error</span>
              <span class="font-label text-label-md"><?= e($errorMessage) ?></span>
            </div>
          <?php endif; ?>
          <div id="login-client-feedback" class="login-feedback login-feedback-error p-sm rounded-sm flex items-start gap-xs" role="alert" hidden>
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">error</span>
            <span id="login-client-feedback-text" class="font-label text-label-md"></span>
          </div>

          <button id="login-submit" type="submit" class="w-full inline-flex items-center justify-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-lg hover:bg-primary-focus active:scale-[.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus transition-transform duration-state-change">
            <span>Đăng nhập</span>
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
          </button>
        </form>

        <div id="login-support" class="pt-md border-t border-divider text-center">
          <p class="font-caption text-caption-md text-text-muted text-balance">Gặp sự cố đăng nhập? Liên hệ Phòng Đào tạo: <a class="font-label text-on-surface hover:text-primary" href="mailto:daotao@university.edu.vn">daotao@university.edu.vn</a></p>
        </div>
      </section>
    </main>

    <footer class="w-full max-w-5xl mx-auto text-center py-sm">
      <p class="font-caption text-label-sm text-text-muted">© 2026 Trường Đại học Công nghệ Thông tin — Hệ thống Quản lý Thực tập Sinh viên</p>
    </footer>
  </div>
  <script src="<?= e(asset('js/student-login.js')) ?>" defer></script>
</body>
</html>

<?php
/** @var array $periods @var array $years @var array $filters */
require_once APP_PATH . '/data/student_internship_periods.php';
$fmt = static fn(?string $date): string => $date ? date('d/m/Y', strtotime($date)) : '—';
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-periods.css')) ?>">
<section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
  <div>
    <h2 class="font-display text-headline-lg text-on-surface">Danh sách đợt thực tập</h2>
    <p class="font-body text-body-md text-text-muted mt-xxs">Xem các đợt thực tập, thời gian triển khai và cơ hội thực tập thuộc từng đợt của nhà trường.</p>
  </div>
  <a href="<?= e(route_url('theo-doi-dang-ky')) ?>" class="inline-flex items-center justify-center gap-xs rounded-pill bg-surface border border-border px-lg py-sm font-label text-label-md text-primary hover:bg-primary-container/40 shrink-0">
    <span class="material-symbols-outlined text-[18px]">fact_check</span>
    Theo dõi đăng ký của tôi
  </a>
</section>

<section aria-label="Tìm kiếm và lọc đợt thực tập" class="bg-surface border border-border rounded-lg p-md">
  <form method="get" action="<?= e(base_url() . '/') ?>" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-md">
    <input type="hidden" name="page" value="dot-thuc-tap">
    <div class="relative flex-1">
      <span class="material-symbols-outlined text-[18px] text-text-muted absolute left-md top-1/2 -translate-y-1/2 pointer-events-none">search</span>
      <input id="period-search" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Tìm theo tên đợt thực tập hoặc mã đợt..." class="w-full h-11 rounded-pill border border-border bg-surface-secondary pl-xxl pr-md text-body-md focus:bg-surface focus:border-primary-focus focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div class="flex flex-col sm:flex-row gap-sm">
      <select name="year" aria-label="Lọc theo năm học" class="h-11 rounded-sm border border-border bg-surface px-md text-caption-md min-w-[190px]">
        <option value="">Tất cả năm học</option>
        <?php foreach ($years as $year): ?>
          <option value="<?= e($year['MA_NAM_HOC']) ?>" <?= $filters['year'] === $year['MA_NAM_HOC'] ? 'selected' : '' ?>><?= e($year['TEN_NAM_HOC']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="status-filter" name="status" aria-label="Lọc theo trạng thái" class="h-11 rounded-sm border border-border bg-surface px-md text-caption-md min-w-[190px]">
        <option value="">Tất cả trạng thái</option>
        <?php foreach (['DANG_MO','SAP_MO','DANG_DIEN_RA','DA_KET_THUC'] as $status): ?>
          <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(StudentInternshipPeriods::statusLabel($status)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex gap-sm">
      <button type="submit" class="inline-flex items-center justify-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md hover:bg-primary-focus">
        <span class="material-symbols-outlined text-[18px]">filter_alt</span> Lọc
      </button>
      <a href="<?= e(route_url('dot-thuc-tap')) ?>" class="inline-flex items-center justify-center rounded-pill border border-border bg-surface px-lg py-sm font-label text-label-md text-text-muted hover:bg-surface-secondary">Đặt lại</a>
    </div>
  </form>
</section>

<div class="flex items-center justify-between gap-sm">
  <p class="font-caption text-caption-md text-text-muted">Tìm thấy <strong class="text-on-surface"><?= count($periods) ?></strong> đợt thực tập</p>
  <?php if ($filters['q'] !== '' || $filters['year'] !== '' || $filters['status'] !== ''): ?>
    <span class="font-caption text-label-sm text-primary">Đang áp dụng bộ lọc</span>
  <?php endif; ?>
</div>

<?php if ($periods === []): ?>
  <section class="bg-surface border border-border rounded-lg p-xl text-center">
    <span class="material-symbols-outlined text-[42px] text-text-muted">event_busy</span>
    <h3 class="font-headline text-headline-sm mt-sm"><?= $filters['q'] === '' && $filters['year'] === '' && $filters['status'] === '' ? 'Chưa có đợt thực tập' : 'Không tìm thấy đợt thực tập phù hợp' ?></h3>
    <p class="font-caption text-caption-md text-text-muted mt-xs">Hiện chưa có dữ liệu phù hợp với điều kiện tìm kiếm. Bạn có thể thử thay đổi bộ lọc.</p>
    <a href="<?= e(route_url('dot-thuc-tap')) ?>" class="inline-flex mt-md rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md">Xóa bộ lọc</a>
  </section>
<?php else: ?>
  <section aria-label="Các đợt thực tập" class="grid grid-cols-1 lg:grid-cols-2 gap-lg items-stretch">
    <?php foreach ($periods as $period): ?>
      <?php
        $status = (string) $period['TRANG_THAI'];
        $canApply = $status === 'DANG_MO' && (int) $period['SO_TIN_DANG_TUYEN'] > 0;
        $detailUrl = route_url('chi-tiet-dot-thuc-tap') . '&id=' . rawurlencode((string) $period['MA_DOT']);
        $applyUrl = route_url('dang-ky-thuc-tap') . '&ma_dot=' . rawurlencode((string) $period['MA_DOT']);
      ?>
      <article class="bg-surface border <?= $canApply ? 'border-primary' : 'border-border' ?> rounded-lg p-lg flex flex-col justify-between gap-md min-w-0">
        <div class="flex flex-col gap-md">
          <header class="flex flex-col gap-xs">
            <div class="flex flex-wrap items-center justify-between gap-sm">
              <span class="font-label text-label-sm text-text-muted uppercase tracking-wider break-all"><?= e($period['MA_DOT']) ?> • <?= e($period['TEN_NAM_HOC']) ?></span>
              <span class="inline-flex items-center rounded-pill px-sm py-xxs font-label text-label-sm shrink-0 <?= e(StudentInternshipPeriods::statusClass($status)) ?>"><?= e(StudentInternshipPeriods::statusLabel($status)) ?></span>
            </div>
            <h3 class="font-headline text-headline-sm text-on-surface"><?= e($period['TEN_DOT']) ?></h3>
          </header>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-sm p-md rounded-md bg-surface-secondary border border-divider">
            <div>
              <p class="font-label text-label-sm text-text-muted">Học kỳ</p>
              <p class="font-body text-body-strong text-on-surface mt-xxs"><?= e($period['HOC_KY']) ?></p>
            </div>
            <div>
              <p class="font-label text-label-sm text-text-muted">Thời gian thực tập</p>
              <p class="font-body text-body-strong text-on-surface tabular-nums mt-xxs"><?= e($fmt($period['NGAY_BAT_DAU'])) ?> – <?= e($fmt($period['NGAY_KET_THUC'])) ?></p>
            </div>
            <div>
              <p class="font-label text-label-sm text-text-muted">Tin tuyển dụng thuộc đợt</p>
              <p class="font-body text-body-strong text-on-surface mt-xxs"><?= (int) $period['SO_TIN'] ?> tin</p>
            </div>
            <div>
              <p class="font-label text-label-sm text-text-muted">Tin đang tuyển còn hạn</p>
              <p class="font-body text-body-strong text-on-surface mt-xxs"><?= (int) $period['SO_TIN_DANG_TUYEN'] ?> tin</p>
            </div>
          </div>
        </div>
        <footer class="pt-md border-t border-divider flex flex-wrap items-center justify-between gap-sm">
          <a href="<?= e($detailUrl) ?>" class="inline-flex items-center gap-xxs font-label text-label-md text-primary hover:underline">
            Xem chi tiết <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
          </a>
          <?php if ($canApply): ?>
            <a href="<?= e($applyUrl) ?>" class="inline-flex items-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-xs font-label text-label-md hover:bg-primary-focus">Đăng ký đợt này</a>
          <?php elseif ($status === 'DANG_MO'): ?>
            <span class="font-label text-label-sm text-text-muted">Hiện chưa có tin nhận hồ sơ</span>
          <?php elseif ($status === 'SAP_MO'): ?>
            <span class="font-label text-label-sm text-text-muted">Chưa mở đăng ký</span>
          <?php elseif ($status === 'DANG_DIEN_RA'): ?>
            <span class="font-label text-label-sm text-text-muted">Đợt đang diễn ra</span>
          <?php else: ?>
            <span class="font-label text-label-sm text-text-muted">Đã kết thúc</span>
          <?php endif; ?>
        </footer>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<script src="<?= e(asset('js/student-internship-periods.js')) ?>" defer></script>

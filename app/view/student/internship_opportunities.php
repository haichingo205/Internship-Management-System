<?php
declare(strict_types=1);

require_once APP_PATH . '/data/student_internship_opportunities.php';
$fmtDate = static fn($value): string => !empty($value) ? date('d/m/Y', strtotime((string) $value)) : '—';
$filters = $filters ?? ['q' => '', 'company' => '', 'position' => '', 'industry' => '', 'location' => ''];
$filterData = $filterData ?? ['companies' => [], 'positions' => [], 'industries' => [], 'locations' => []];
$opportunities = $opportunities ?? [];
?>
<link rel="stylesheet" href="<?= e(asset('css/student-internship-opportunities.css')) ?>">

<section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
  <div>
    <h2 class="font-display text-headline-lg text-on-surface">Tin tuyển dụng thực tập</h2>
    <p class="font-body text-body-md text-text-muted mt-xxs">Khám phá các vị trí thực tập từ doanh nghiệp đối tác và tìm hiểu yêu cầu trước khi đăng ký.</p>
  </div>
</section>

<section aria-label="Tìm kiếm và lọc cơ hội thực tập" class="bg-surface border border-border rounded-lg p-md">
  <form method="get" action="<?= e(base_url() . '/') ?>" class="flex flex-col gap-md">
    <input type="hidden" name="page" value="co-hoi-thuc-tap">
    <div class="relative flex items-center">
      <span class="material-symbols-outlined text-[18px] text-text-muted absolute left-md pointer-events-none" aria-hidden="true">search</span>
      <input name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Tìm theo từ khóa kỹ năng, vị trí hoặc tên doanh nghiệp..." class="w-full h-10 rounded-pill border border-border bg-surface-secondary pl-xxl pr-md text-body-md text-on-surface placeholder:text-text-secondary focus:bg-surface focus:border-primary-focus focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-sm">
      <select name="company" aria-label="Lọc theo doanh nghiệp" class="h-10 rounded-sm border border-border bg-surface px-md text-caption-md text-on-surface">
        <option value="">Tất cả doanh nghiệp</option>
        <?php foreach ($filterData['companies'] as $company): ?>
          <option value="<?= e($company['MA_DN']) ?>" <?= $filters['company'] === $company['MA_DN'] ? 'selected' : '' ?>><?= e($company['TEN_DN']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="position" aria-label="Lọc theo vị trí" class="h-10 rounded-sm border border-border bg-surface px-md text-caption-md text-on-surface">
        <option value="">Tất cả vị trí</option>
        <?php foreach ($filterData['positions'] as $position): ?>
          <option value="<?= e($position['MA_VI_TRI']) ?>" <?= $filters['position'] === $position['MA_VI_TRI'] ? 'selected' : '' ?>><?= e($position['TEN_VI_TRI']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="industry" aria-label="Lọc theo lĩnh vực" class="h-10 rounded-sm border border-border bg-surface px-md text-caption-md text-on-surface">
        <option value="">Tất cả lĩnh vực</option>
        <?php foreach ($filterData['industries'] as $industry): ?>
          <option value="<?= e($industry) ?>" <?= $filters['industry'] === $industry ? 'selected' : '' ?>><?= e($industry) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="location" aria-label="Lọc theo địa điểm" class="h-10 rounded-sm border border-border bg-surface px-md text-caption-md text-on-surface">
        <option value="">Tất cả địa điểm</option>
        <?php foreach ($filterData['locations'] as $location): ?>
          <option value="<?= e($location) ?>" <?= $filters['location'] === $location ? 'selected' : '' ?>><?= e($location) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex flex-wrap justify-end gap-sm">
      <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>" class="inline-flex items-center justify-center rounded-pill border border-border bg-surface px-lg py-xs font-label text-label-md text-text-muted hover:bg-surface-secondary">Xóa bộ lọc</a>
      <button type="submit" class="inline-flex items-center justify-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-xs font-label text-label-md hover:bg-primary-focus">
        <span class="material-symbols-outlined text-[18px]">filter_list</span> Lọc cơ hội
      </button>
    </div>
  </form>
</section>

<div class="flex items-center justify-between gap-sm">
  <p class="font-label text-label-md text-text-muted">Tìm thấy <strong class="text-on-surface"><?= e(count($opportunities)) ?></strong> tin tuyển dụng</p>
</div>

<?php if (!$opportunities): ?>
  <section class="bg-surface border border-border rounded-lg px-lg py-xxl text-center flex flex-col items-center gap-sm">
    <span class="material-symbols-outlined text-[42px] text-text-muted" aria-hidden="true">work_off</span>
    <h3 class="font-headline text-headline-sm text-on-surface">Chưa có cơ hội thực tập phù hợp</h3>
    <p class="font-body text-body-md text-text-muted max-w-xl">Hiện chưa có tin tuyển dụng phù hợp với điều kiện tìm kiếm. Bạn có thể xóa bộ lọc để xem tất cả cơ hội hiện có.</p>
    <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>" class="mt-sm inline-flex items-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-xs font-label text-label-md hover:bg-primary-focus">Xóa bộ lọc</a>
  </section>
<?php else: ?>
  <section aria-label="Danh sách vị trí thực tập" class="grid grid-cols-1 lg:grid-cols-2 gap-lg items-stretch">
    <?php foreach ($opportunities as $item):
      $companyName = (string) $item['TEN_DN'];
      $initials = function_exists('mb_substr') ? mb_strtoupper(mb_substr(trim($companyName), 0, 2, 'UTF-8'), 'UTF-8') : strtoupper(substr(trim($companyName), 0, 2));
      $statusClass = $item['TRANG_THAI_HIEN_THI'] === 'Đang tuyển'
          ? 'bg-success-container text-on-success-container'
          : 'bg-surface-secondary text-text-muted border border-border';
      if (!empty($item['MA_DANG_KY'])) $statusClass = 'bg-info-container text-on-info-container';
      $description = trim((string) $item['MO_TA']);
      if (function_exists('mb_strlen') && mb_strlen($description, 'UTF-8') > 240) $description = mb_substr($description, 0, 240, 'UTF-8') . '…';
      elseif (strlen($description) > 240) $description = substr($description, 0, 240) . '…';
      $detailUrl = route_url('chi-tiet-co-hoi-thuc-tap') . '&id=' . rawurlencode((string) $item['MA_TIN']);
      $applyUrl = route_url('dang-ky-thuc-tap') . '&ma_dot=' . rawurlencode((string) $item['MA_DOT']) . '&ma_tin=' . rawurlencode((string) $item['MA_TIN']);
      $trackingUrl = route_url('theo-doi-dang-ky') . '&ma_dang_ky=' . rawurlencode((string) $item['MA_DANG_KY']);
    ?>
      <article class="bg-surface border border-border rounded-lg p-lg flex flex-col justify-between gap-md opportunity-card">
        <div class="flex flex-col gap-md">
          <header class="flex flex-col gap-xs">
            <div class="flex items-center justify-between gap-sm">
              <div class="flex items-center gap-sm min-w-0">
                <div class="w-10 h-10 rounded-md bg-primary-container text-on-primary-container flex items-center justify-center font-label text-label-md shrink-0" aria-hidden="true"><?= e($initials) ?></div>
                <div class="min-w-0">
                  <p class="font-label text-label-md text-on-surface truncate"><?= e($companyName) ?></p>
                  <p class="font-caption text-label-sm text-text-muted line-clamp-2"><?= e($item['LINH_VUC']) ?><?= !empty($item['DIA_CHI']) ? ' · ' . e($item['DIA_CHI']) : '' ?></p>
                </div>
              </div>
              <span class="inline-flex items-center rounded-pill <?= e($statusClass) ?> px-sm py-xxs font-label text-label-sm shrink-0 whitespace-nowrap">
                <?= !empty($item['MA_DANG_KY']) ? e(StudentInternshipOpportunities::registrationStatusLabel((string) $item['TRANG_THAI_DANG_KY'])) : e($item['TRANG_THAI_HIEN_THI']) ?>
              </span>
            </div>
            <h3 class="font-headline text-headline-sm text-on-surface"><?= e($item['TIEU_DE']) ?></h3>
            <p class="font-caption text-caption-md text-text-muted"><?= e($item['TEN_VI_TRI']) ?> · <?= e($item['TEN_NGANH']) ?></p>
          </header>
          <p class="font-body text-body-md text-text-muted whitespace-pre-line"><?= e($description) ?></p>
          <?php if (!empty($item['CAC_YEU_CAU'])): ?>
            <p class="text-caption-md text-text-muted line-clamp-2"><strong class="text-on-surface">Yêu cầu:</strong> <?= e(str_replace("\n", ' · ', (string) $item['CAC_YEU_CAU'])) ?></p>
          <?php endif; ?>
          <div class="grid grid-cols-2 gap-sm p-md rounded-md bg-surface-secondary border border-divider">
            <div>
              <p class="font-label text-label-sm text-text-muted">Số lượng</p>
              <p class="font-body text-body-strong text-on-surface tabular-nums mt-xxs"><?= e($item['SO_LUONG']) ?> vị trí</p>
            </div>
            <div>
              <p class="font-label text-label-sm text-text-muted">Hạn nộp</p>
              <p class="font-body text-body-strong text-on-surface tabular-nums mt-xxs"><?= e($fmtDate($item['HAN_NOP'])) ?></p>
            </div>
          </div>
          <?php if (!empty($item['TEN_DOT'])): ?>
            <p class="font-caption text-label-sm text-text-muted">Đợt: <?= e($item['TEN_DOT']) ?><?= !empty($item['HOC_KY']) ? ' · ' . e($item['HOC_KY']) : '' ?></p>
          <?php else: ?>
            <p class="font-caption text-label-sm text-warning">Tin tuyển dụng chưa được gắn với đợt thực tập.</p>
          <?php endif; ?>
        </div>
        <footer class="pt-md border-t border-divider flex flex-wrap items-center justify-between gap-sm">
          <a href="<?= e($detailUrl) ?>" class="inline-flex items-center gap-xxs font-label text-label-md text-primary hover:underline">Xem chi tiết <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span></a>
          <?php if (!empty($item['MA_DANG_KY'])): ?>
            <a href="<?= e($trackingUrl) ?>" class="inline-flex items-center gap-xs rounded-pill bg-info-container text-on-info-container px-lg py-xs font-label text-label-md">Theo dõi đơn</a>
          <?php elseif (!empty($item['CO_THE_UNG_TUYEN'])): ?>
            <a href="<?= e($applyUrl) ?>" class="inline-flex items-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-xs font-label text-label-md hover:bg-primary-focus">Ứng tuyển ngay</a>
          <?php else: ?>
            <span class="inline-flex items-center rounded-pill bg-surface-secondary border border-border text-text-muted px-lg py-xs font-label text-label-md">Chưa thể ứng tuyển</span>
          <?php endif; ?>
        </footer>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<script src="<?= e(asset('js/student-internship-opportunities.js')) ?>" defer></script>

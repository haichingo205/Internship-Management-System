<?php
/** Student Dashboard. Biến được cung cấp bởi render_page(): $demo, $page. */
$student = $demo['student'];
$dashboard = $demo['dashboard'];
$progress = (int) $dashboard['internship']['progress'];
?>

<!-- Welcome header -->
<section aria-labelledby="dashboard-welcome-title" class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-md">
  <div class="min-w-0">
    <h2 id="dashboard-welcome-title" class="font-display text-headline-lg sm:text-[26px] text-on-surface text-balance">
      Xin chào, <?= e($student['name']) ?>!
    </h2>
    <p class="font-body text-body-md text-text-muted mt-xxs">
      <?= e($demo['intro']) ?>
    </p>
  </div>
  <span class="inline-flex items-center self-start sm:self-auto gap-xs rounded-pill bg-info-container text-on-info-container px-md py-xs font-label text-label-sm shrink-0">
    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">event</span>
    Đợt thực tập: <?= e($demo['internship_period']) ?>
  </span>
</section>

<!-- KPI cards -->
<section aria-label="Tổng quan thực tập" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-md items-stretch">
  <?php foreach ($dashboard['kpis'] as $kpi): ?>
    <?php
      $toneClass = match ($kpi['tone']) {
          'success' => 'text-success',
          'warning' => 'text-warning',
          'info' => 'text-info',
          default => 'text-primary',
      };
    ?>
    <article class="min-w-0 min-h-[132px] bg-surface border border-border rounded-lg p-md lg:p-lg flex flex-col justify-between gap-sm shadow-sm">
      <div class="flex items-start justify-between gap-sm">
        <h3 class="font-label text-label-md text-text-muted leading-snug"><?= e($kpi['title']) ?></h3>
        <span class="material-symbols-outlined <?= e($toneClass) ?> text-[20px] shrink-0" aria-hidden="true"><?= e($kpi['icon']) ?></span>
      </div>
      <div class="min-w-0">
        <?php if (($kpi['kind'] ?? '') === 'status'): ?>
          <span class="inline-flex max-w-full items-center rounded-pill bg-success-container text-on-success-container px-sm py-xxs font-label text-label-sm">
            <?= e($kpi['value']) ?>
          </span>
        <?php else: ?>
          <p class="font-display text-[22px] sm:text-[24px] leading-tight font-semibold text-on-surface tabular-nums break-words"><?= e($kpi['value']) ?></p>
        <?php endif; ?>
        <p class="font-caption text-caption-md text-text-muted mt-xs leading-snug"><?= e($kpi['caption']) ?></p>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<!-- Internship progress -->
<section aria-labelledby="internship-progress-title" class="bg-surface border border-border rounded-lg p-md sm:p-lg shadow-sm">
  <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-sm mb-lg">
    <div class="min-w-0">
      <h3 id="internship-progress-title" class="font-headline text-headline-sm text-on-surface">Tiến trình thực tập</h3>
      <p class="font-caption text-caption-md text-text-muted mt-xxs">Theo dõi 5 giai đoạn từ khi đăng ký đến khi hoàn thành học phần thực tập.</p>
    </div>
    <p class="font-label text-label-sm text-primary shrink-0">Giai đoạn <?= e($dashboard['internship']['current_stage']) ?> / 5 <span class="text-text-muted">•</span> <?= e($progress) ?>%</p>
  </div>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-sm">
    <?php foreach ($dashboard['stages'] as $index => $stage): ?>
      <?php
        $stageBox = $stage['state'] === 'current'
            ? 'border-primary bg-info-container/40'
            : 'border-transparent bg-surface-secondary';
        $stageIcon = $stage['state'] === 'done' ? 'check' : ($stage['state'] === 'current' ? 'radio_button_checked' : 'flag');
        $stageIconClass = $stage['state'] === 'done'
            ? 'bg-primary text-on-primary'
            : ($stage['state'] === 'current' ? 'border-2 border-primary text-primary bg-surface' : 'border border-border text-text-muted bg-surface');
        $stageLabel = $stage['state'] === 'done' ? 'Hoàn thành' : ($stage['state'] === 'current' ? 'Hiện tại' : 'Sắp tới');
      ?>
      <div class="min-w-0 rounded-md border <?= e($stageBox) ?> p-sm">
        <div class="flex items-center gap-xs mb-sm">
          <span class="w-6 h-6 rounded-full <?= e($stageIconClass) ?> flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[15px]" aria-hidden="true"><?= e($stageIcon) ?></span>
          </span>
          <span class="font-label text-label-sm <?= $stage['state'] === 'current' ? 'text-primary' : 'text-text-muted' ?>"><?= e($stageLabel) ?></span>
        </div>
        <p class="font-label text-label-md text-on-surface leading-snug"><?= e($stage['title']) ?></p>
        <p class="font-caption text-label-sm text-text-muted mt-xxs tabular-nums"><?= e($stage['date']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Main two-column dashboard -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-md lg:gap-lg items-start">
  <div class="lg:col-span-8 min-w-0 flex flex-col gap-md lg:gap-lg">
    <!-- Recent applications -->
    <section aria-labelledby="recent-applications-title" class="min-w-0 bg-surface border border-border rounded-lg shadow-sm overflow-hidden">
      <div class="flex items-center justify-between gap-sm px-md sm:px-lg py-md border-b border-divider">
        <div class="min-w-0">
          <h3 id="recent-applications-title" class="font-headline text-headline-sm text-on-surface">Đơn ứng tuyển gần đây</h3>
          <p class="font-caption text-caption-md text-text-muted mt-xxs">Trạng thái hồ sơ đã gửi tới các doanh nghiệp đối tác.</p>
        </div>
        <a href="<?= e(route_url('don-ung-tuyen')) ?>" class="font-label text-label-sm text-primary hover:underline whitespace-nowrap">Xem tất cả</a>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[620px] text-left">
          <thead class="bg-surface-secondary">
            <tr class="font-label text-label-sm text-text-muted uppercase tracking-wide">
              <th scope="col" class="px-md sm:px-lg py-sm">Doanh nghiệp</th>
              <th scope="col" class="px-md py-sm">Vị trí</th>
              <th scope="col" class="px-md py-sm">Ngày nộp</th>
              <th scope="col" class="px-md sm:px-lg py-sm">Trạng thái</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-divider">
            <?php foreach ($dashboard['applications'] as $application): ?>
              <?php
                $statusClass = match ($application['tone']) {
                    'success' => 'bg-success-container text-on-success-container',
                    'warning' => 'bg-warning-container text-on-warning-container',
                    default => 'bg-info-container text-on-info-container',
                };
              ?>
              <tr class="font-body text-caption-md text-on-surface hover:bg-surface-pearl">
                <td class="px-md sm:px-lg py-md font-label text-label-md"><?= e($application['company']) ?></td>
                <td class="px-md py-md min-w-[180px]"><?= e($application['position']) ?></td>
                <td class="px-md py-md whitespace-nowrap tabular-nums text-text-muted"><?= e($application['date']) ?></td>
                <td class="px-md sm:px-lg py-md">
                  <span class="inline-flex rounded-pill px-sm py-1 font-label text-label-sm whitespace-nowrap <?= e($statusClass) ?>"><?= e($application['status']) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if ($dashboard['applications'] === []): ?>
              <tr>
                <td colspan="4" class="px-md sm:px-lg py-lg text-center font-caption text-caption-md text-text-muted">Chưa có đơn ứng tuyển.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Recent notifications -->
    <section aria-labelledby="recent-notifications-title" class="bg-surface border border-border rounded-lg shadow-sm overflow-hidden">
      <div class="flex items-center justify-between gap-sm px-md sm:px-lg py-md border-b border-divider">
        <div class="min-w-0">
          <h3 id="recent-notifications-title" class="font-headline text-headline-sm text-on-surface">Thông báo gần đây</h3>
          <p class="font-caption text-caption-md text-text-muted mt-xxs">Cập nhật mới nhất từ giảng viên hướng dẫn và doanh nghiệp.</p>
        </div>
        <a href="<?= e(route_url('thong-bao')) ?>" class="font-label text-label-sm text-primary hover:underline whitespace-nowrap">Xem tất cả</a>
      </div>
      <ul class="divide-y divide-divider">
        <?php foreach ($dashboard['notifications'] as $notification): ?>
          <?php
            $noticeTone = match ($notification['tone']) {
                'success' => 'bg-success-container text-success',
                'warning' => 'bg-warning-container text-warning',
                default => 'bg-info-container text-info',
            };
          ?>
          <li class="flex items-start gap-sm sm:gap-md px-md sm:px-lg py-md <?= $notification['unread'] ? 'bg-info-container/10' : '' ?>">
            <span class="w-10 h-10 rounded-full <?= e($noticeTone) ?> flex items-center justify-center shrink-0 mt-xxs">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= e($notification['icon']) ?></span>
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex items-start gap-sm justify-between">
                <h4 class="font-label text-label-md text-on-surface leading-snug"><?= e($notification['title']) ?></h4>
                <?php if ($notification['unread']): ?><span class="w-2 h-2 rounded-full bg-primary shrink-0 mt-1.5" aria-label="Chưa đọc"></span><?php endif; ?>
              </div>
              <p class="font-body text-caption-md text-text-muted mt-xxs leading-relaxed"><?= e($notification['desc']) ?></p>
              <p class="font-caption text-label-sm text-text-muted mt-xs"><?= e($notification['meta']) ?></p>
            </div>
          </li>
        <?php endforeach; ?>
        <?php if ($dashboard['notifications'] === []): ?>
          <li class="px-md sm:px-lg py-lg text-center font-caption text-caption-md text-text-muted">Chưa có thông báo.</li>
        <?php endif; ?>
      </ul>
    </section>
  </div>

  <!-- Right rail -->
  <aside class="lg:col-span-4 min-w-0 flex flex-col gap-md lg:gap-lg">
    <section aria-labelledby="quick-actions-title" class="bg-surface border border-border rounded-lg p-md sm:p-lg shadow-sm">
      <h3 id="quick-actions-title" class="font-headline text-headline-sm text-on-surface">Thao tác nhanh</h3>
      <p class="font-caption text-caption-md text-text-muted mt-xxs mb-md">Truy cập nhanh các tác vụ thường dùng.</p>
      <div class="flex flex-col gap-sm">
        <?php foreach ($dashboard['quick_actions'] as $action): ?>
          <a href="<?= e(route_url($action['href'])) ?>" class="min-h-[42px] flex items-center justify-between gap-sm rounded-pill px-md py-sm font-label text-label-md transition-colors <?= !empty($action['primary']) ? 'bg-primary text-on-primary hover:bg-primary-focus' : 'border border-border text-on-surface hover:bg-surface-secondary' ?>">
            <span class="flex items-center gap-sm min-w-0">
              <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true"><?= e($action['icon']) ?></span>
              <span class="truncate"><?= e($action['label']) ?></span>
            </span>
            <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true"><?= !empty($action['primary']) ? 'arrow_forward' : 'chevron_right' ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <section aria-labelledby="upcoming-timeline-title" class="bg-surface border border-border rounded-lg p-md sm:p-lg shadow-sm">
      <h3 id="upcoming-timeline-title" class="font-headline text-headline-sm text-on-surface">Mốc thời gian quan trọng</h3>
      <p class="font-caption text-caption-md text-text-muted mt-xxs mb-md">Hạn chót đăng ký, phỏng vấn và nộp báo cáo.</p>
      <ol class="flex flex-col gap-sm">
        <?php foreach ($dashboard['milestones'] as $milestone): ?>
          <?php
            $milestoneTone = match ($milestone['tone']) {
                'info' => 'bg-info text-on-info',
                'warning' => 'bg-warning text-on-warning',
                default => 'bg-border text-text-muted',
            };
            $tagTone = match ($milestone['tone']) {
                'info' => 'bg-info-container text-on-info-container',
                'warning' => 'bg-warning-container text-on-warning-container',
                default => 'bg-surface-secondary text-text-muted',
            };
          ?>
          <li class="flex items-start gap-sm rounded-md bg-surface-secondary/70 p-sm">
            <span class="w-2 h-2 rounded-full <?= e($milestoneTone) ?> shrink-0 mt-2"></span>
            <div class="min-w-0 flex-1">
              <p class="font-label text-label-md text-on-surface leading-snug"><?= e($milestone['title']) ?></p>
              <p class="font-caption text-label-sm text-text-muted mt-xxs tabular-nums"><?= e($milestone['date']) ?></p>
            </div>
            <span class="rounded-pill px-xs py-1 font-label text-label-sm whitespace-nowrap <?= e($tagTone) ?>"><?= e($milestone['type']) ?></span>
          </li>
        <?php endforeach; ?>
        <?php if ($dashboard['milestones'] === []): ?>
          <li class="rounded-md bg-surface-secondary/70 p-sm font-caption text-caption-md text-text-muted">Chưa có mốc thời gian sắp tới.</li>
        <?php endif; ?>
      </ol>
    </section>
  </aside>
</div>

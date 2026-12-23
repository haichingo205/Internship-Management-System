<?php
declare(strict_types=1);

/** @var array $registrationItems */
/** @var array|null $selectedRegistration */
$items = is_array($registrationItems ?? null) ? $registrationItems : [];
$invalidRequestedRegistration = !empty($invalidRequestedRegistration);
$selected = is_array($selectedRegistration ?? null) ? $selectedRegistration : null;
$formatDate = static function ($value, bool $withTime = false): string {
    if (!is_string($value) || trim($value) === '' || $value === '0000-00-00 00:00:00') {
        return 'Chưa cập nhật';
    }
    try {
        $date = new DateTimeImmutable($value);
        return $date->format($withTime ? 'd/m/Y · H:i' : 'd/m/Y');
    } catch (Throwable $error) {
        return 'Chưa cập nhật';
    }
};
$status = $selected ? (string) ($selected['TRANG_THAI'] ?? '') : '';
$statusLabel = $selected ? StudentRegistrationTracking::statusLabel($status) : '';
$statusClass = $selected ? StudentRegistrationTracking::statusClass($status) : '';
$confirmedProgress = $selected ? StudentRegistrationTracking::hasConfirmedProgress($status) : false;
$trackingUrl = static function (string $registrationCode): string {
    return route_url('theo-doi-dang-ky') . '&ma_dang_ky=' . rawurlencode($registrationCode);
};
?>
<link rel="stylesheet" href="<?= e(asset('css/student-registration-tracking.css')) ?>">

<section class="flex flex-col gap-xs">
  <div>
    <h2 class="font-display text-headline-lg text-on-surface">Theo dõi đăng ký đợt thực tập</h2>
    <p class="font-body text-body-md text-text-muted mt-xxs text-pretty">
      Kiểm tra tiến trình xét duyệt đăng ký học phần thực tập và thông tin phân công chính thức.
    </p>
  </div>
</section>

<?php if ($invalidRequestedRegistration): ?>
  <section class="bg-surface border border-border rounded-lg p-lg">
    <div class="flex items-start gap-sm">
      <span class="material-symbols-outlined text-warning text-[22px]" aria-hidden="true">lock</span>
      <div>
        <h3 class="font-headline text-headline-sm">Không tìm thấy đơn đăng ký</h3>
        <p class="font-body text-body-md text-text-muted mt-xs">
          Mã đơn không tồn tại hoặc không thuộc tài khoản sinh viên hiện tại. Bạn chỉ có thể xem các đơn của chính mình.
        </p>
        <a href="<?= e(route_url('theo-doi-dang-ky')) ?>" class="inline-flex mt-md text-primary font-label text-label-md hover:underline">Quay lại danh sách đơn</a>
      </div>
    </div>
  </section>
<?php elseif (!$items): ?>
  <section class="tracking-empty-state bg-surface border border-border rounded-lg p-xl text-center">
    <div class="mx-auto w-14 h-14 rounded-full bg-primary-container text-primary flex items-center justify-center">
      <span class="material-symbols-outlined text-[28px]" aria-hidden="true">assignment_late</span>
    </div>
    <h3 class="font-headline text-headline-sm text-on-surface mt-md">Bạn chưa có đơn đăng ký thực tập nào.</h3>
    <p class="font-body text-body-md text-text-muted mt-xs max-w-xl mx-auto">
      Khi gửi đơn đăng ký ở mục Đăng ký thực tập, trạng thái đơn sẽ được hiển thị tại đây.
    </p>
    <a href="<?= e(route_url('dang-ky-thuc-tap')) ?>" class="inline-flex items-center gap-xs mt-lg rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md hover:bg-primary-focus transition-colors">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
      Đăng ký thực tập
    </a>
  </section>
<?php else: ?>
  <?php if (count($items) > 1): ?>
    <nav class="tracking-tabs flex gap-xs overflow-x-auto pb-xs" aria-label="Chọn đơn đăng ký">
      <?php foreach ($items as $item): 
        $code = (string) ($item['MA_DANG_KY'] ?? '');
        $active = $selected && $code === (string) $selected['MA_DANG_KY'];
        $tabClass = $active
          ? 'bg-primary text-on-primary border-primary'
          : 'bg-surface text-on-surface border-border hover:bg-surface-secondary';
      ?>
        <a href="<?= e($trackingUrl($code)) ?>"
           class="tracking-tab shrink-0 rounded-md border px-md py-sm <?= e($tabClass) ?>"
           <?= $active ? 'aria-current="page"' : '' ?>>
          <span class="block font-label text-label-sm"><?= e($code) ?></span>
          <span class="block text-[12px] mt-1 opacity-85"><?= e(StudentRegistrationTracking::statusLabel((string) ($item['TRANG_THAI'] ?? ''))) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if (!$selected): ?>
    <section class="bg-surface border border-border rounded-lg p-lg">
      <div class="flex items-start gap-sm">
        <span class="material-symbols-outlined text-warning text-[22px]" aria-hidden="true">search_off</span>
        <div>
          <h3 class="font-headline text-headline-sm">Không tìm thấy đơn đăng ký</h3>
          <p class="font-body text-body-md text-text-muted mt-xs">
            Mã đơn không tồn tại hoặc không thuộc tài khoản sinh viên hiện tại. Bạn chỉ có thể xem các đơn của chính mình.
          </p>
          <a href="<?= e(route_url('theo-doi-dang-ky')) ?>" class="inline-flex mt-md text-primary font-label text-label-md hover:underline">Quay lại danh sách đơn</a>
        </div>
      </div>
    </section>
  <?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-start">
      <div class="lg:col-span-8 flex flex-col gap-lg min-w-0">
        <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
          <div class="flex flex-wrap items-start justify-between gap-md pb-md border-b border-divider">
            <div class="min-w-0">
              <span class="font-label text-label-sm text-primary tabular-nums">Mã đăng ký: <?= e($selected['MA_DANG_KY'] ?? '') ?></span>
              <h3 class="font-headline text-headline-md text-on-surface mt-xxs">
                <?= e($selected['TEN_DOT'] ?? 'Đợt thực tập chưa được cập nhật') ?>
              </h3>
              <p class="font-caption text-caption-md text-text-muted mt-xxs">
                <?= e(trim((string) ($selected['HOC_KY'] ?? '') . ' ' . (string) ($selected['TEN_NAM_HOC'] ?? ''))) ?>
                <?php if (!empty($selected['NGAY_DANG_KY'])): ?>
                  <span aria-hidden="true"> · </span>Ngày gửi đơn: <?= e($formatDate($selected['NGAY_DANG_KY'], true)) ?>
                <?php endif; ?>
              </p>
            </div>
            <span class="inline-flex items-center gap-xxs rounded-pill px-md py-xs font-label text-label-sm shrink-0 <?= e($statusClass) ?>">
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                <?= $status === 'TU_CHOI' ? 'cancel' : ($status === 'CHO_DUYET' ? 'schedule' : 'task_alt') ?>
              </span>
              <?= e($statusLabel) ?>
            </span>
          </div>

          <p class="font-body text-body-md text-text-muted"><?= e(StudentRegistrationTracking::statusDescription($status)) ?></p>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <div class="p-md rounded-md bg-surface-secondary border border-border">
              <p class="font-label text-label-sm text-text-muted">Giảng viên hướng dẫn</p>
              <?php if (!empty($selected['MA_GV']) && !empty($selected['TEN_GIANG_VIEN'])): ?>
                <p class="font-body text-body-strong text-on-surface mt-xxs"><?= e($selected['TEN_GIANG_VIEN']) ?></p>
                <?php if (!empty($selected['EMAIL_GIANG_VIEN'])): ?>
                  <a class="font-caption text-label-sm text-primary mt-xxs inline-block break-all" href="mailto:<?= e($selected['EMAIL_GIANG_VIEN']) ?>"><?= e($selected['EMAIL_GIANG_VIEN']) ?></a>
                <?php endif; ?>
              <?php else: ?>
                <p class="font-body text-body-md text-text-muted mt-xxs">Chưa phân công giảng viên hướng dẫn.</p>
              <?php endif; ?>
            </div>
            <div class="p-md rounded-md bg-surface-secondary border border-border">
              <p class="font-label text-label-sm text-text-muted">Thông tin phân công</p>
              <?php if ($confirmedProgress): ?>
                <p class="font-body text-body-strong text-on-surface mt-xxs">
                  <?= e($selected['TEN_DN'] ?? 'Chưa cập nhật đơn vị thực tập') ?>
                </p>
                <p class="font-caption text-label-sm text-text-muted mt-xxs">
                  Vị trí: <?= e($selected['TEN_VI_TRI'] ?? 'Chưa cập nhật') ?>
                </p>
                <p class="font-caption text-label-sm text-text-muted mt-xxs">Thông tin doanh nghiệp được lấy từ tin tuyển dụng liên kết với đơn.</p>
              <?php else: ?>
                <p class="font-body text-body-md text-text-muted mt-xxs">Chưa có thông tin phân công chính thức được ghi nhận.</p>
              <?php endif; ?>
            </div>
          </div>

          <?php if (!$confirmedProgress): ?>
            <div class="rounded-sm bg-info-container/60 text-on-info-container p-sm flex items-start gap-xs">
              <span class="material-symbols-outlined text-[18px] mt-0.5" aria-hidden="true">info</span>
              <p class="font-caption text-caption-md">
                Đơn đang ở trạng thái <?= e($statusLabel) ?>. Doanh nghiệp/vị trí ở phần chi tiết bên dưới là tin tuyển dụng bạn đã chọn, không phải xác nhận phân công chính thức.
              </p>
            </div>
          <?php endif; ?>
        </section>

        <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
          <h3 class="font-headline text-headline-sm text-on-surface">Chi tiết đơn đăng ký</h3>
          <dl class="tracking-details divide-y divide-divider border border-border rounded-md">
            <div class="px-md py-sm"><dt>Mã đơn đăng ký</dt><dd><?= e($selected['MA_DANG_KY'] ?? '') ?></dd></div>
            <div class="px-md py-sm"><dt>Đợt thực tập</dt><dd><?= e($selected['TEN_DOT'] ?? 'Chưa cập nhật') ?></dd></div>
            <div class="px-md py-sm"><dt>Tin tuyển dụng đã đăng ký</dt><dd><?= e($selected['TIEU_DE'] ?? 'Không còn dữ liệu tin tuyển dụng') ?></dd></div>
            <div class="px-md py-sm"><dt>Doanh nghiệp trong tin đăng ký</dt><dd><?= e($selected['TEN_DN'] ?? 'Chưa cập nhật') ?></dd></div>
            <div class="px-md py-sm"><dt>Vị trí đăng ký</dt><dd><?= e($selected['TEN_VI_TRI'] ?? 'Chưa cập nhật') ?></dd></div>
            <div class="px-md py-sm"><dt>Ngày gửi đơn</dt><dd><?= e($formatDate($selected['NGAY_DANG_KY'] ?? null, true)) ?></dd></div>
            <div class="px-md py-sm"><dt>Ngày xét duyệt ghi nhận</dt><dd><?= e($formatDate($selected['NGAY_DUYET'] ?? null, true)) ?></dd></div>
            <?php if (!empty($selected['GHI_CHU'])): ?>
              <div class="px-md py-sm"><dt>Ghi chú trong đơn</dt><dd class="whitespace-pre-line"><?= e($selected['GHI_CHU']) ?></dd></div>
            <?php endif; ?>
          </dl>
        </section>
      </div>

      <aside class="lg:col-span-4 flex flex-col gap-lg min-w-0">
        <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
          <h3 class="font-headline text-headline-sm text-on-surface">Lịch sử trạng thái</h3>
          <ol class="tracking-timeline">
            <li class="tracking-timeline-item is-complete">
              <span class="tracking-timeline-dot"><span class="material-symbols-outlined text-[12px]" aria-hidden="true">check</span></span>
              <p class="font-label text-label-sm text-primary"><?= e($formatDate($selected['NGAY_DANG_KY'] ?? null, true)) ?></p>
              <p class="font-body text-body-strong text-on-surface mt-xxs">Đã tiếp nhận đơn đăng ký</p>
            </li>
            <?php if (!empty($selected['NGAY_DUYET'])): ?>
              <li class="tracking-timeline-item is-complete">
                <span class="tracking-timeline-dot"><span class="material-symbols-outlined text-[12px]" aria-hidden="true">event_available</span></span>
                <p class="font-label text-label-sm text-primary"><?= e($formatDate($selected['NGAY_DUYET'], true)) ?></p>
                <p class="font-body text-body-strong text-on-surface mt-xxs">Có mốc xét duyệt được ghi nhận</p>
              </li>
            <?php endif; ?>
            <li class="tracking-timeline-item is-current">
              <span class="tracking-timeline-dot"></span>
              <p class="font-label text-label-sm text-warning">Trạng thái hiện tại</p>
              <p class="font-body text-body-strong text-on-surface mt-xxs"><?= e($statusLabel) ?></p>
            </li>
          </ol>
          <p class="font-caption text-label-sm text-text-muted border-t border-divider pt-sm">
            Cơ sở dữ liệu hiện chưa có bảng lưu từng lần thay đổi trạng thái. Timeline chỉ hiển thị ngày gửi đơn, ngày xét duyệt nếu có và trạng thái hiện tại.
          </p>
        </section>

        <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-sm">
          <h3 class="font-headline text-headline-sm text-on-surface">Phản hồi từ cán bộ xét duyệt</h3>
          <p class="font-body text-body-md text-text-muted">
            Schema hiện tại chưa có trường phản hồi riêng của cán bộ xét duyệt. Nội dung “Ghi chú trong đơn” được hiển thị riêng và không mặc định xem đó là phản hồi.
          </p>
        </section>

        <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-sm">
          <h3 class="font-headline text-headline-sm text-on-surface">Thao tác đơn đăng ký</h3>
          <p class="font-body text-body-md text-text-muted">
            Hệ thống hiện chưa có trạng thái hủy hoặc trường nguyện vọng có thể chỉnh sửa trong đơn. Vì vậy, thao tác hủy và chỉnh sửa được ẩn để tránh cập nhật giả.
          </p>
          <a href="<?= e(route_url('dang-ky-thuc-tap')) ?>" class="inline-flex items-center justify-center gap-xs rounded-sm border border-border bg-surface-secondary px-md py-sm font-label text-label-md text-on-surface hover:bg-surface-pearl">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
            Tạo đơn đăng ký khác
          </a>
        </section>
      </aside>
    </div>
  <?php endif; ?>
<?php endif; ?>

<script src="<?= e(asset('js/student-registration-tracking.js')) ?>" defer></script>

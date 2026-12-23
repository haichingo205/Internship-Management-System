<?php
/** Trang Quản lý CV. Dữ liệu: $cvItems, $cvCount, $csrfToken, $flashMessage, $flashType. */
$formatSize = static function (int $bytes): string {
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
    return number_format($bytes / 1024, 0, ',', '.') . ' KB';
};
$selected = $cvItems[0] ?? null;
$previewUrl = $selected ? route_url('quan-ly-cv') . '&cv_action=preview&id=' . rawurlencode($selected['MA_CV']) : '';
?>
<link rel="stylesheet" href="<?= e(asset('css/student-cv.css')) ?>">
<section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
  <div>
    <h2 class="font-display text-headline-lg text-on-surface">Quản lý hồ sơ CV</h2>
    <p class="font-body text-body-md text-text-muted mt-xxs">Tải lên, xem trước và chọn CV mặc định khi ứng tuyển vào các vị trí thực tập.</p>
  </div>
  <span class="inline-flex items-center gap-xxs rounded-pill bg-info-container text-on-info-container px-md py-xs font-label text-label-sm shrink-0">
    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">info</span>
    Tối đa 5 tệp PDF • ≤ 10 MB/tệp
  </span>
</section>

<?php if ($flashMessage !== ''): ?>
<div role="status" class="rounded-md border px-md py-sm <?= $flashType === 'success' ? 'border-success bg-success-container/40 text-on-success-container' : 'border-error bg-error-container text-on-error-container' ?>">
  <?= e($flashMessage) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-start">
  <div class="lg:col-span-8 min-w-0 flex flex-col gap-lg">
    <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
      <div class="flex items-center justify-between gap-sm">
        <h3 class="font-headline text-headline-sm text-on-surface">Tải lên CV mới</h3>
        <span class="font-caption text-label-sm text-text-muted"><?= 5 - $cvCount ?> lượt tải lên còn lại</span>
      </div>
      <?php if ($cvCount < 5): ?>
      <form id="cv-upload-form" method="post" enctype="multipart/form-data" action="<?= e(route_url('quan-ly-cv')) ?>" class="flex flex-col gap-md">
        <input type="hidden" name="action" value="upload">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div id="cv-dropzone" class="flex flex-col items-center justify-center text-center p-xl rounded-lg border border-dashed border-border bg-surface-pearl hover:border-primary hover:bg-primary-container/25 transition-colors cursor-pointer">
          <div class="w-12 h-12 rounded-full bg-primary-container text-primary flex items-center justify-center mb-sm">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">cloud_upload</span>
          </div>
          <p class="font-body text-body-strong text-on-surface">Kéo thả tệp CV (PDF) vào đây hoặc nhấn để chọn tệp</p>
          <p class="font-caption text-caption-md text-text-muted mt-xxs mb-md">Chỉ hỗ trợ định dạng PDF, dung lượng tối đa 10 MB</p>
          <label class="inline-flex items-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-xs font-label text-label-md hover:bg-primary-focus cursor-pointer">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span>
            Chọn tệp PDF
            <input id="cv-file" type="file" name="cv_file" accept="application/pdf,.pdf" required class="sr-only">
          </label>
          <p id="cv-file-name" class="mt-sm text-caption-md text-text-muted">Chưa chọn tệp</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
          <label class="flex flex-col gap-xs font-label text-label-md text-on-surface">
            Loại CV <span class="text-error">*</span>
            <input name="loai_cv" maxlength="100" required placeholder="Ví dụ: Frontend Engineering" class="h-11 rounded-md border-border bg-surface text-caption-md">
          </label>
          <div class="flex items-end">
            <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center gap-xs rounded-pill bg-primary text-on-primary px-lg py-sm font-label text-label-md hover:bg-primary-focus">
              <span class="material-symbols-outlined text-[18px]">upload</span> Tải CV lên
            </button>
          </div>
        </div>
        <p id="cv-client-error" class="hidden text-caption-md text-error" role="alert"></p>
      </form>
      <?php else: ?>
        <div class="rounded-md bg-warning-container/60 text-on-warning-container p-md text-caption-md">Bạn đã đạt giới hạn tối đa 5 CV. Hãy xóa một CV cũ trước khi tải lên tệp mới.</div>
      <?php endif; ?>
    </section>

    <section class="bg-surface border border-border rounded-lg overflow-hidden">
      <div class="px-lg py-md border-b border-border">
        <h3 class="font-headline text-headline-sm text-on-surface">Danh sách CV đã tải lên (<?= (int) $cvCount ?>/5)</h3>
        <p class="font-caption text-caption-md text-text-muted mt-xxs">Chọn một CV làm mặc định để sử dụng khi ứng tuyển.</p>
      </div>
      <div class="divide-y divide-divider">
        <?php if ($cvItems === []): ?>
          <div class="p-xl text-center">
            <span class="material-symbols-outlined text-[36px] text-text-muted">description</span>
            <p class="font-label text-label-md text-on-surface mt-sm">Bạn chưa tải lên CV nào</p>
            <p class="font-caption text-caption-md text-text-muted mt-xxs">Tải lên tệp PDF đầu tiên để bắt đầu quản lý hồ sơ.</p>
          </div>
        <?php else: foreach ($cvItems as $cv): ?>
          <?php $isDefault = (int) $cv['LA_MAC_DINH'] === 1; ?>
          <article class="p-md lg:px-lg flex flex-col xl:flex-row xl:items-center justify-between gap-md <?= $isDefault ? 'bg-primary-container/20' : 'hover:bg-surface-pearl' ?>">
            <div class="flex items-start gap-sm min-w-0">
              <div class="w-10 h-10 rounded-sm bg-info-container text-info flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
              </div>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-xs">
                  <p class="font-body text-body-strong text-on-surface break-all"><?= e($cv['TEN_FILE_GOC']) ?></p>
                  <?php if ($isDefault): ?><span class="rounded-pill bg-success-container text-on-success-container px-sm py-xxs font-label text-label-sm">CV mặc định</span><?php endif; ?>
                </div>
                <p class="font-caption text-caption-md text-text-muted mt-xxs"><?= e($formatSize((int) $cv['DUNG_LUONG'])) ?> • Tải lên <?= e(date('d/m/Y', strtotime($cv['CREATED_AT']))) ?> • <?= e($cv['LOAI_CV']) ?></p>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-xs shrink-0">
              <?php if (!$isDefault): ?>
              <form method="post" action="<?= e(route_url('quan-ly-cv')) ?>">
                <input type="hidden" name="action" value="default"><input type="hidden" name="id" value="<?= e($cv['MA_CV']) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button class="rounded-sm border border-border bg-surface px-sm py-xs font-label text-label-sm text-primary hover:bg-primary-container/40" type="submit">Đặt mặc định</button>
              </form>
              <?php endif; ?>
              <a target="_blank" rel="noopener" data-cv-preview-link data-preview-name="<?= e($cv['TEN_FILE_GOC']) ?>" href="<?= e(route_url('quan-ly-cv') . '&cv_action=preview&id=' . rawurlencode($cv['MA_CV'])) ?>" class="inline-flex items-center gap-xxs rounded-sm bg-surface border border-border px-sm py-xs font-label text-label-sm text-on-surface hover:bg-surface-secondary">
                <span class="material-symbols-outlined text-[16px]">visibility</span> Xem trước
              </a>
              <a href="<?= e(route_url('quan-ly-cv') . '&cv_action=download&id=' . rawurlencode($cv['MA_CV'])) ?>" aria-label="Tải xuống CV" class="w-9 h-9 rounded-sm bg-surface border border-border text-on-surface hover:bg-surface-secondary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">download</span>
              </a>
              <button type="button" data-delete-cv="<?= e($cv['MA_CV']) ?>" data-delete-name="<?= e($cv['TEN_FILE_GOC']) ?>" class="w-9 h-9 rounded-sm bg-surface border border-border text-text-muted hover:text-error hover:border-error flex items-center justify-center" aria-label="Xóa CV">
                <span class="material-symbols-outlined text-[18px]">delete</span>
              </button>
            </div>
          </article>
        <?php endforeach; endif; ?>
      </div>
    </section>
  </div>

  <aside class="lg:col-span-4 min-w-0">
    <section class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-md">
      <div class="pb-sm border-b border-divider">
        <h3 class="font-headline text-headline-sm text-on-surface">Thông tin CV đang xem</h3>
        <p class="font-caption text-caption-md text-primary mt-xxs break-all"><?= $selected ? e($selected['TEN_FILE_GOC']) : 'Chưa có CV được chọn' ?></p>
      </div>
      <?php if ($selected): ?>
        <div class="rounded-md border border-border overflow-hidden bg-surface-secondary">
          <iframe id="cv-current-preview-frame" title="Xem trước CV PDF" src="<?= e($previewUrl) ?>" class="w-full h-[520px] bg-white"></iframe>
        </div>
        <dl class="divide-y divide-divider border border-border rounded-md">
          <div class="px-md py-sm flex items-center justify-between gap-sm"><dt class="font-label text-label-sm text-text-muted">Trạng thái</dt><dd class="font-label text-label-sm <?= (int) $selected['LA_MAC_DINH'] === 1 ? 'text-success' : 'text-text-muted' ?>"><?= (int) $selected['LA_MAC_DINH'] === 1 ? 'Mặc định' : 'Thông thường' ?></dd></div>
          <div class="px-md py-sm flex items-center justify-between gap-sm"><dt class="font-label text-label-sm text-text-muted">Lượt sử dụng</dt><dd class="font-label text-label-sm text-on-surface">Chưa có dữ liệu sử dụng</dd></div>
          <div class="px-md py-sm flex items-center justify-between gap-sm"><dt class="font-label text-label-sm text-text-muted">Cập nhật lần cuối</dt><dd class="font-label text-label-sm text-on-surface"><?= e(date('d/m/Y', strtotime($selected['UPDATED_AT']))) ?></dd></div>
        </dl>
      <?php else: ?>
        <div class="min-h-[260px] rounded-md border border-dashed border-border bg-surface-secondary flex flex-col items-center justify-center text-center p-lg">
          <span class="material-symbols-outlined text-[42px] text-text-muted">picture_as_pdf</span>
          <p class="font-label text-label-md text-on-surface mt-sm">Chưa có tài liệu xem trước</p>
          <p class="font-caption text-caption-md text-text-muted mt-xxs">Sau khi tải CV lên, bản PDF sẽ hiển thị tại đây.</p>
        </div>
      <?php endif; ?>
    </section>
  </aside>
</div>

<dialog id="delete-cv-dialog" role="alertdialog" aria-labelledby="delete-cv-title" class="rounded-lg border border-border bg-surface p-lg max-w-md w-[calc(100%-2rem)] shadow-xl backdrop:bg-ink/40">
  <form method="post" action="<?= e(route_url('quan-ly-cv')) ?>" id="delete-cv-form">
    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="delete-cv-id"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <header class="flex items-center gap-sm pb-sm">
      <div class="w-9 h-9 rounded-full bg-error-container text-error flex items-center justify-center"><span class="material-symbols-outlined">warning</span></div>
      <h2 id="delete-cv-title" class="font-headline text-headline-sm text-on-surface">Xóa tệp CV?</h2>
    </header>
    <p class="font-body text-body-md text-text-muted py-sm">Bạn có chắc chắn muốn xóa tệp CV này khỏi hệ thống? Hành động này không thể hoàn tác.</p>
    <p id="delete-cv-name" class="font-label text-label-md text-on-surface break-all"></p>
    <footer class="pt-md flex items-center justify-end gap-sm">
      <button id="cancel-delete-cv" type="button" class="rounded-sm border border-border bg-surface-pearl px-md py-xs font-label text-label-md">Giữ lại</button>
      <button type="submit" class="rounded-pill bg-error text-white px-lg py-xs font-label text-label-md">Xóa CV</button>
    </footer>
  </form>
</dialog>
<script src="<?= e(asset('js/student-cv.js')) ?>"></script>

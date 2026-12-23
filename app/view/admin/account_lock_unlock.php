<?php
declare(strict_types=1);
$status = (string)$accountDetail['TRANG_THAI'];
$role = (string)$accountDetail['VAI_TRO'];
$canChange = in_array($status, ['HOAT_DONG','KHOA'], true) && (string)$accountDetail['MA_TK'] !== (string)($authUser['ma_tk'] ?? '');
$nextStatus = $status === 'HOAT_DONG' ? 'KHOA' : 'HOAT_DONG';
?>
<section class="aap-page admin-action-page">
  <div class="aap-page-heading">
    <div><div class="aap-eyebrow">QUẢN TRỊ HỆ THỐNG <span>/</span> QUẢN LÝ TÀI KHOẢN</div><h1>Khóa / Mở khóa tài khoản</h1><p>Kiểm soát quyền truy cập hệ thống của tài khoản được chọn.</p></div>
    <a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-chi-tiet-tai-khoan').'&id='.rawurlencode((string)$accountDetail['MA_TK'])) ?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại chi tiết</a>
  </div>
  <?php if (!empty($flash['message'])): ?><div class="aap-alert <?= e($flash['type'] ?? 'info') ?>" role="status"><span class="material-symbols-outlined"><?= ($flash['type'] ?? '')==='error'?'error':'check_circle' ?></span><?= e($flash['message']) ?></div><?php endif; ?>
  <div class="admin-action-card">
    <div class="admin-action-icon <?= $status==='HOAT_DONG'?'warning':'' ?>"><span class="material-symbols-outlined"><?= $status==='HOAT_DONG'?'lock':($status==='KHOA'?'lock_open':'hourglass_top') ?></span></div>
    <div class="admin-action-copy"><span class="admin-action-kicker">THÔNG TIN TÀI KHOẢN</span><h2><?= e($accountDetail['TEN_DANG_NHAP']) ?></h2><p>Mã tài khoản: <strong><?= e($accountDetail['MA_TK']) ?></strong></p>
      <div class="admin-action-meta"><span>Vai trò: <b><?= e($roleLabels[$role] ?? $role) ?></b></span><span>Trạng thái: <b><?= e(['HOAT_DONG'=>'Hoạt động','KHOA'=>'Đã khóa','CHO_KICH_HOAT'=>'Chờ kích hoạt'][$status] ?? $status) ?></b></span></div>
    </div>
  </div>
  <?php if ($status === 'CHO_KICH_HOAT'): ?>
    <div class="admin-action-notice info"><span class="material-symbols-outlined">info</span><div><b>Tài khoản đang chờ kích hoạt</b><p>Tài khoản cần được xử lý theo quy trình kích hoạt hiện tại. Trang này không tự chuyển trạng thái.</p></div></div>
  <?php elseif (!$canChange): ?>
    <div class="admin-action-notice warning"><span class="material-symbols-outlined">warning</span><div><b>Không thể thao tác tài khoản này</b><p><?= (string)$accountDetail['MA_TK'] === (string)($authUser['ma_tk'] ?? '') ? 'Bạn không thể khóa tài khoản đang đăng nhập của chính mình.' : 'Trạng thái tài khoản không cho phép thao tác.' ?></p></div></div>
  <?php else: ?>
    <div class="admin-action-panel">
      <span class="admin-action-kicker">THAO TÁC THỰC HIỆN</span>
      <h2><?= $nextStatus === 'KHOA' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?></h2>
      <p><?= $nextStatus === 'KHOA' ? 'Tài khoản sau khi khóa sẽ không thể đăng nhập vào hệ thống cho đến khi được quản trị viên mở khóa lại.' : 'Tài khoản sẽ được phép đăng nhập trở lại sau khi được mở khóa.' ?></p>
      <form method="post" action="<?= e(route_url('admin-khoa-mo-khoa-tai-khoan').'&id='.rawurlencode((string)$accountDetail['MA_TK'])) ?>" data-confirm="<?= $nextStatus === 'KHOA' ? 'Bạn có chắc muốn khóa tài khoản này?' : 'Bạn có chắc muốn mở khóa tài khoản này?' ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="account_id" value="<?= e($accountDetail['MA_TK']) ?>">
        <div class="admin-action-buttons"><a class="aap-button aap-button-ghost" href="<?= e(route_url('admin-chi-tiet-tai-khoan').'&id='.rawurlencode((string)$accountDetail['MA_TK'])) ?>">Hủy</a><button class="aap-button <?= $nextStatus==='KHOA'?'aap-button-danger':'aap-button-success' ?>" type="submit"><span class="material-symbols-outlined"><?= $nextStatus==='KHOA'?'lock':'lock_open' ?></span><?= $nextStatus==='KHOA'?'Xác nhận khóa':'Xác nhận mở khóa' ?></button></div>
      </form>
    </div>
  <?php endif; ?>
</section>

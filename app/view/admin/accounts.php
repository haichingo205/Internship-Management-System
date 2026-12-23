<?php
declare(strict_types=1);
$roleLabels = ['ADMIN'=>'Admin','SINH_VIEN'=>'Sinh viên','GIANG_VIEN'=>'Giảng viên','DOANH_NGHIEP'=>'Doanh nghiệp'];
$statusLabels = ['HOAT_DONG'=>'Hoạt động','KHOA'=>'Đã khóa','CHO_KICH_HOAT'=>'Chờ kích hoạt'];
$filters = is_array($filters ?? null) ? $filters : [];
$totalPages = max(1, (int)ceil(($totalAccounts ?? 0) / max(1, (int)($perPage ?? 10))));
$pageNumber = max(1, (int)($pageNumber ?? 1));
$query = $filters;
?>
<section class="aa-page">
  <div class="aa-page-heading">
    <div>
      <div class="aa-eyebrow">QUẢN TRỊ HỆ THỐNG <span>/</span> TÀI KHOẢN</div>
      <h1>Quản lý tài khoản</h1>
      <p>Quản lý danh sách tài khoản và trạng thái truy cập trong hệ thống UniIntern.</p>
    </div>
    <a class="aa-button aa-button-primary" href="<?= e(route_url('admin-tao-tai-khoan')) ?>">
      <span class="material-symbols-outlined">add</span> Tạo tài khoản mới
    </a>
  </div>

  <?php if (!empty($flash['message'])): ?>
    <div class="aa-alert <?= e($flash['type'] ?? 'success') ?>" role="status">
      <span class="material-symbols-outlined"><?= ($flash['type'] ?? '') === 'error' ? 'error' : 'check_circle' ?></span>
      <?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <div class="aa-filter-card">
    <form method="get" action="<?= e(base_url() . '/') ?>" class="aa-filter-form">
      <input type="hidden" name="page" value="admin-tai-khoan">
      <label class="aa-search-field">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Mã tài khoản hoặc tên đăng nhập..." aria-label="Tìm mã tài khoản hoặc tên đăng nhập">
      </label>
      <label class="aa-select-field">
        <span class="aa-field-caption">Vai trò</span>
        <select name="role">
          <option value="">Tất cả vai trò</option>
          <?php foreach ($roleLabels as $value=>$label): ?>
            <option value="<?= e($value) ?>" <?= ($filters['role'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="aa-select-field">
        <span class="aa-field-caption">Trạng thái</span>
        <select name="status">
          <option value="">Tất cả trạng thái</option>
          <?php foreach ($statusLabels as $value=>$label): ?>
            <option value="<?= e($value) ?>" <?= ($filters['status'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="aa-select-field aa-date-field">
        <span class="aa-field-caption">Ngày tạo</span>
        <input type="date" name="date" value="<?= e($filters['date'] ?? '') ?>">
      </label>
      <div class="aa-filter-actions">
        <button class="aa-button aa-button-primary aa-filter-submit" type="submit">Lọc dữ liệu</button>
        <a class="aa-button aa-button-ghost" href="<?= e(route_url('admin-tai-khoan')) ?>">Xóa lọc</a>
      </div>
    </form>
  </div>

  <div class="aa-table-card">
    <div class="aa-table-heading">
      <div><h2>Danh sách tài khoản</h2><p><?= number_format((int)($totalAccounts ?? 0)) ?> tài khoản được tìm thấy</p></div>
      <span class="aa-record-count">Trang <?= e($pageNumber) ?> / <?= e($totalPages) ?></span>
    </div>
    <div class="aa-table-scroll">
      <table class="aa-table">
        <thead><tr><th>STT</th><th>Mã tài khoản</th><th>Tên đăng nhập</th><th>Vai trò</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php if (empty($accounts)): ?>
          <tr><td colspan="7"><div class="aa-empty"><span class="material-symbols-outlined">manage_search</span><b>Không tìm thấy tài khoản</b><span>Thử thay đổi từ khóa hoặc bộ lọc.</span></div></td></tr>
        <?php else: foreach ($accounts as $i=>$account): ?>
          <?php
            $status = (string)$account['TRANG_THAI'];
            $role = (string)$account['VAI_TRO'];
            $profileMissing = empty($account['PROFILE_NAME']);
            $rowNo = (($pageNumber - 1) * $perPage) + $i + 1;
          ?>
          <tr>
            <td class="aa-row-number"><?= e($rowNo) ?></td>
            <td><span class="aa-account-code"><?= e($account['MA_TK']) ?></span></td>
            <td><div class="aa-username"><?= e($account['TEN_DANG_NHAP']) ?></div><?php if ($profileMissing): ?><small class="aa-profile-missing">Chưa liên kết hồ sơ</small><?php else: ?><small class="aa-profile-name"><?= e($account['PROFILE_NAME']) ?></small><?php endif; ?></td>
            <td><span class="aa-role-pill"><?= e($roleLabels[$role] ?? $role) ?></span></td>
            <td><span class="aa-status <?= $status === 'HOAT_DONG' ? 'is-active' : ($status === 'KHOA' ? 'is-locked' : 'is-pending') ?>"><i></i><?= e($statusLabels[$status] ?? $status) ?></span></td>
            <td><?= e(date('d/m/Y', strtotime((string)$account['NGAY_TAO']))) ?></td>
            <td>
              <div class="aa-row-actions">
                <a class="aa-icon-action" href="<?= e(route_url('admin-chi-tiet-tai-khoan') . '&id=' . rawurlencode((string)$account['MA_TK'])) ?>" title="Xem chi tiết" aria-label="Xem chi tiết tài khoản"><span class="material-symbols-outlined">visibility</span></a>
                <?php if ($status !== 'CHO_KICH_HOAT' && !($account['MA_TK'] === ($authUser['ma_tk'] ?? ''))): ?>
                  <form method="post" action="<?= e(route_url('admin-tai-khoan')) ?>" class="aa-inline-form" data-confirm="<?= $status === 'HOAT_DONG' ? 'Bạn có chắc muốn khóa tài khoản này?' : 'Bạn có chắc muốn mở khóa tài khoản này?' ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="account_id" value="<?= e($account['MA_TK']) ?>">
                    <input type="hidden" name="new_status" value="<?= $status === 'HOAT_DONG' ? 'KHOA' : 'HOAT_DONG' ?>">
                    <button class="aa-icon-action <?= $status === 'HOAT_DONG' ? 'is-danger' : 'is-success' ?>" type="submit" title="<?= $status === 'HOAT_DONG' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>" aria-label="<?= $status === 'HOAT_DONG' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>"><span class="material-symbols-outlined"><?= $status === 'HOAT_DONG' ? 'lock' : 'lock_open' ?></span></button>
                  </form>
                <?php else: ?>
                  <span class="aa-icon-action is-disabled" title="<?= $status === 'CHO_KICH_HOAT' ? 'Chưa có quy trình kích hoạt' : 'Không thể khóa tài khoản đang đăng nhập' ?>"><span class="material-symbols-outlined"><?= $status === 'CHO_KICH_HOAT' ? 'hourglass_empty' : 'lock' ?></span></span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <div class="aa-pagination">
      <span>Hiển thị <?= empty($accounts) ? 0 : (($pageNumber - 1) * $perPage + 1) ?>–<?= (($pageNumber - 1) * $perPage) + count($accounts) ?> trên <?= e($totalAccounts ?? 0) ?></span>
      <nav aria-label="Phân trang">
        <?php $queryParams = array_filter(['q'=>$filters['q'] ?? '', 'role'=>$filters['role'] ?? '', 'status'=>$filters['status'] ?? '', 'date'=>$filters['date'] ?? ''], static fn($v)=>$v !== ''); ?>
        <a class="<?= $pageNumber <= 1 ? 'is-disabled' : '' ?>" href="<?= e(route_url('admin-tai-khoan') . '&' . http_build_query($queryParams + ['p'=>max(1,$pageNumber-1)])) ?>" aria-label="Trang trước"><span class="material-symbols-outlined">chevron_left</span></a>
        <?php
          $start = max(1, min($pageNumber - 2, $totalPages - 4));
          $end = min($totalPages, max(5, $pageNumber + 2));
          for ($p=$start; $p<=$end; $p++):
        ?>
          <a class="<?= $p === $pageNumber ? 'is-current' : '' ?>" href="<?= e(route_url('admin-tai-khoan') . '&' . http_build_query($queryParams + ['p'=>$p])) ?>"><?= e($p) ?></a>
        <?php endfor; ?>
        <a class="<?= $pageNumber >= $totalPages ? 'is-disabled' : '' ?>" href="<?= e(route_url('admin-tai-khoan') . '&' . http_build_query($queryParams + ['p'=>min($totalPages,$pageNumber+1)])) ?>" aria-label="Trang sau"><span class="material-symbols-outlined">chevron_right</span></a>
      </nav>
    </div>
  </div>
</section>

<?php
declare(strict_types=1);
$summary = is_array($summary ?? null) ? $summary : [];
$registrationStatuses = is_array($registrationStatuses ?? null) ? $registrationStatuses : [];
$registrationCounts = is_array($registrationCounts ?? null) ? $registrationCounts : [];
$periodStats = is_array($periodStats ?? null) ? $periodStats : [];
$reportStats = is_array($reportStats ?? null) ? $reportStats : ['statuses'=>[], 'not_submitted'=>0];
$recentRegistrations = is_array($recentRegistrations ?? null) ? $recentRegistrations : [];
$companyData = is_array($companyData ?? null) ? $companyData : ['summary'=>[], 'recent'=>[]];
$activities = is_array($activities ?? null) ? $activities : ['periods'=>[], 'pending_registrations'=>0, 'pending_company_accounts'=>0];

$number = static fn($value): string => number_format((int)$value, 0, ',', '.');
$date = static function ($value): string {
    if (!$value) return '—';
    try { return (new DateTimeImmutable((string)$value))->format('d/m/Y'); }
    catch (Throwable) { return '—'; }
};
$statusLabel = static function (string $status): string {
    return [
        'CHO_DUYET'=>'Chờ duyệt', 'DA_DUYET'=>'Đã duyệt', 'TU_CHOI'=>'Từ chối',
        'DA_PHONG_VAN'=>'Đã phỏng vấn', 'DA_TIEP_NHAN'=>'Đã tiếp nhận',
        'DANG_THUC_TAP'=>'Đang thực tập', 'HOAN_THANH'=>'Hoàn thành',
        'DA_NOP'=>'Đã nộp', 'DANG_CHAM'=>'Đang chấm', 'DA_CHAM'=>'Đã chấm',
        'HOAT_DONG'=>'Hoạt động', 'KHOA'=>'Đã khóa', 'CHO_KICH_HOAT'=>'Chờ kích hoạt',
        'SAP_MO'=>'Sắp mở', 'DANG_DIEN_RA'=>'Đang diễn ra', 'DA_KET_THUC'=>'Đã kết thúc',
    ][$status] ?? str_replace('_', ' ', strtolower($status));
};
$totalStudents = (int)($summary['total_students'] ?? 0);
$totalRegistrations = (int)($summary['total_registrations'] ?? 0);
$totalReports = (int)($summary['total_reports'] ?? 0);
$studentStatusTotal = array_sum(array_map(static fn($r)=>(int)($r['total']??0), $registrationStatuses));
$periodMax = max(array_merge([1], array_map(static fn($r)=>(int)($r['total']??0), $periodStats)));
$reportStatusTotal = $totalReports + (int)($reportStats['not_submitted'] ?? 0);
$accountStatusMap = [];
foreach (($companyData['summary'] ?? []) as $row) $accountStatusMap[(string)$row['status']] = (int)$row['total'];
$today = new DateTimeImmutable('now');
$weekdayNames = ['Chủ Nhật','Thứ Hai','Thứ Ba','Thứ Tư','Thứ Năm','Thứ Sáu','Thứ Bảy'];
$todayLabel = $weekdayNames[(int)$today->format('w')] . ', ' . $today->format('d/m/Y');
?>
<div class="admin-dashboard">
  <section class="admin-welcome">
    <div>
      <div class="admin-breadcrumb"><span>Trang chủ</span><span class="material-symbols-outlined">chevron_right</span><b>Tổng quan hệ thống</b></div>
      <p class="admin-eyebrow">TỔNG QUAN HỆ THỐNG</p>
      <h2>Xin chào, <?= e($admin['HO_TEN'] ?? $authUser['ho_ten'] ?? 'Quản trị viên') ?></h2>
      <p class="admin-welcome-subtitle">Quản lý và giám sát toàn bộ hoạt động thực tập của sinh viên.</p>
      <span class="admin-role-chip"><span class="material-symbols-outlined">verified_user</span> Quản trị viên hệ thống</span>
    </div>
    <div class="admin-welcome-meta">
      <div class="admin-date-chip"><span class="material-symbols-outlined">calendar_today</span><?= e($todayLabel) ?></div>
      <span class="admin-live-note"><i></i> Dữ liệu tổng hợp từ hệ thống</span>
    </div>
  </section>

  <section aria-labelledby="admin-kpi-title">
    <div class="admin-section-heading"><div><h3 id="admin-kpi-title">Chỉ số toàn hệ thống</h3><p>Các số liệu được truy vấn trực tiếp từ cơ sở dữ liệu.</p></div></div>
    <div class="admin-kpi-grid">
      <?php
      $kpis = [
        ['total_students','Tổng số sinh viên','school','Tài khoản sinh viên đã tạo','blue'],
        ['total_teachers','Tổng số giảng viên','co_present','Giảng viên trong hệ thống','purple'],
        ['total_companies','Tổng số doanh nghiệp','domain','Hồ sơ doanh nghiệp','teal'],
        ['total_periods','Tổng số đợt thực tập','event_note','Các đợt thực tập đã khai báo','orange'],
        ['total_registrations','Tổng số đơn đăng ký','assignment','Tổng hồ sơ đăng ký thực tập','blue'],
        ['accepted_students','Sinh viên đã tiếp nhận','how_to_reg','Đếm sinh viên không trùng','green'],
        ['total_reports','Tổng số báo cáo','description','Báo cáo đã được tạo','purple'],
        ['active_accounts','Tài khoản đang hoạt động','manage_accounts','Trạng thái HOAT_DONG','teal'],
      ];
      foreach ($kpis as [$key,$label,$icon,$description,$tone]):
      ?>
      <article class="admin-kpi-card">
        <div class="admin-kpi-top"><span><?= e($label) ?></span><span class="admin-kpi-icon <?= e($tone) ?> material-symbols-outlined"><?= e($icon) ?></span></div>
        <strong><?= e($number($summary[$key] ?? 0)) ?></strong>
        <small><?= e($description) ?></small>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section aria-labelledby="admin-overview-title">
    <div class="admin-section-heading"><div><h3 id="admin-overview-title">Tổng quan hoạt động thực tập</h3><p>Phân bố hồ sơ, tiến độ theo đợt và tình trạng báo cáo.</p></div></div>
    <div class="admin-chart-grid">
      <article class="admin-panel">
        <div class="admin-panel-heading"><div><h4>Sinh viên theo trạng thái thực tập</h4><p>Số sinh viên không trùng theo trạng thái hồ sơ đăng ký</p></div><span class="admin-panel-total"><?= e($number($studentStatusTotal)) ?></span></div>
        <?php if ($registrationStatuses): ?>
          <div class="admin-bar-list">
          <?php foreach ($registrationStatuses as $row):
            $value=(int)($row['total']??0); $pct=$studentStatusTotal>0?($value/$studentStatusTotal*100):0;
          ?>
            <div class="admin-bar-row"><div class="admin-bar-label"><span><?= e($statusLabel((string)$row['status'])) ?></span><b><?= e($number($value)) ?> <small>(<?= e(number_format($pct,1,',','.')) ?>%)</small></b></div><div class="admin-progress"><i style="width:<?= e((string)min(100,$pct)) ?>%"></i></div></div>
          <?php endforeach; ?>
          </div>
          <p class="admin-data-note">Một sinh viên có thể có nhiều hồ sơ ở các trạng thái khác nhau; tổng theo trạng thái không đại diện số sinh viên duy nhất toàn hệ thống.</p>
        <?php else: ?><div class="admin-empty"><span class="material-symbols-outlined">bar_chart</span>Chưa có dữ liệu đăng ký thực tập.</div><?php endif; ?>
      </article>

      <article class="admin-panel">
        <div class="admin-panel-heading"><div><h4>Sinh viên đăng ký theo đợt</h4><p>Số sinh viên đăng ký theo từng đợt thực tập</p></div><span class="admin-panel-total"><?= e($number($totalRegistrations)) ?></span></div>
        <?php if ($periodStats): ?>
          <div class="admin-period-list">
          <?php foreach ($periodStats as $row): $value=(int)($row['total']??0); $pct=$periodMax>0?($value/$periodMax*100):0; ?>
            <div class="admin-period-row"><div class="admin-bar-label"><span><?= e($row['label'] ?? '') ?></span><b><?= e($number($value)) ?></b></div><div class="admin-progress"><i style="width:<?= e((string)min(100,$pct)) ?>%"></i></div></div>
          <?php endforeach; ?>
          </div>
        <?php else: ?><div class="admin-empty"><span class="material-symbols-outlined">bar_chart</span>Chưa có đợt thực tập.</div><?php endif; ?>
      </article>

      <article class="admin-panel">
        <div class="admin-panel-heading"><div><h4>Tình trạng tiếp nhận thực tập</h4><p>Phân bố theo trạng thái xử lý hồ sơ</p></div><span class="admin-panel-total"><?= e($number($totalRegistrations)) ?> hồ sơ</span></div>
        <?php if ($registrationCounts): ?>
          <div class="admin-status-stack">
            <?php
              $statusColors=['DA_TIEP_NHAN'=>'green','DANG_THUC_TAP'=>'blue','HOAN_THANH'=>'purple','CHO_DUYET'=>'orange','DA_DUYET'=>'teal','DA_PHONG_VAN'=>'blue','TU_CHOI'=>'gray'];
              foreach ($registrationCounts as $row):
                $value=(int)($row['total']??0); $pct=$totalRegistrations>0?($value/$totalRegistrations*100):0;
                $color=$statusColors[(string)$row['status']]??'gray';
            ?>
              <div class="admin-status-line"><span class="admin-dot <?= e($color) ?>"></span><span><?= e($statusLabel((string)$row['status'])) ?></span><b><?= e($number($value)) ?></b><small><?= e(number_format($pct,1,',','.')) ?>%</small></div>
            <?php endforeach; ?>
          </div>
        <?php else: ?><div class="admin-empty"><span class="material-symbols-outlined">donut_small</span>Chưa có dữ liệu tiếp nhận.</div><?php endif; ?>
      </article>

      <article class="admin-panel">
        <div class="admin-panel-heading"><div><h4>Tình trạng nộp báo cáo</h4><p>Báo cáo đã tạo và hồ sơ thực tập chưa có báo cáo</p></div><span class="admin-panel-total"><?= e($number($reportStatusTotal)) ?> mục</span></div>
        <div class="admin-report-summary">
          <div class="admin-report-highlight"><strong><?= e($number($totalReports)) ?></strong><span>Báo cáo đã nộp</span></div>
          <div class="admin-report-highlight pending"><strong><?= e($number($reportStats['not_submitted'] ?? 0)) ?></strong><span>Hồ sơ chưa có báo cáo</span></div>
        </div>
        <?php if (!empty($reportStats['statuses'])): ?>
          <div class="admin-status-stack">
          <?php foreach ($reportStats['statuses'] as $row): ?>
            <div class="admin-status-line"><span class="admin-dot <?= ($row['status']??'')==='DA_CHAM'?'green':'blue' ?>"></span><span><?= e($statusLabel((string)$row['status'])) ?></span><b><?= e($number($row['total']??0)) ?></b></div>
          <?php endforeach; ?>
          </div>
        <?php else: ?><p class="admin-data-note">Chưa có báo cáo được nộp.</p><?php endif; ?>
        <p class="admin-data-note">Database không lưu hạn nộp báo cáo; mục “chưa có báo cáo” được tính trên hồ sơ đã tiếp nhận, đang thực tập hoặc hoàn thành.</p>
      </article>
    </div>
  </section>

  <section class="admin-lower-grid">
    <article class="admin-panel admin-table-panel">
      <div class="admin-panel-heading"><div><h4>Đơn đăng ký thực tập gần đây</h4><p>Tối đa 8 hồ sơ mới nhất theo ngày đăng ký</p></div><span class="admin-panel-total"><?= e($number($totalRegistrations)) ?> tổng</span></div>
      <?php if ($recentRegistrations): ?>
      <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Mã đăng ký</th><th>Sinh viên</th><th>Đợt thực tập</th><th>Vị trí</th><th>Ngày đăng ký</th><th>Trạng thái</th></tr></thead><tbody>
      <?php foreach ($recentRegistrations as $row): ?>
        <tr><td><b><?= e($row['MA_DANG_KY']) ?></b></td><td><b><?= e($row['HO_TEN']) ?></b><small><?= e($row['MA_SV']) ?></small></td><td><?= e($row['TEN_DOT']) ?></td><td><?= e($row['TEN_VI_TRI'] ?: '—') ?></td><td><?= e($date($row['NGAY_DANG_KY'])) ?></td><td><span class="admin-status-badge"><?= e($statusLabel((string)$row['TRANG_THAI'])) ?></span></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
      <?php else: ?><div class="admin-empty"><span class="material-symbols-outlined">inbox</span>Chưa có đơn đăng ký thực tập.</div><?php endif; ?>
      <p class="admin-data-note">Chưa có route chi tiết đơn đăng ký dành riêng cho Admin; bảng chỉ hiển thị dữ liệu đọc.</p>
    </article>

    <article class="admin-panel">
      <div class="admin-panel-heading"><div><h4>Tình trạng tài khoản doanh nghiệp</h4><p>Trạng thái tài khoản theo TAI_KHOAN</p></div><span class="admin-panel-total"><?= e($number($summary['total_companies'] ?? 0)) ?> DN</span></div>
      <div class="admin-company-stats">
        <div><span>Hoạt động</span><b><?= e($number($accountStatusMap['HOAT_DONG'] ?? 0)) ?></b></div>
        <div><span>Chờ kích hoạt</span><b><?= e($number($accountStatusMap['CHO_KICH_HOAT'] ?? 0)) ?></b></div>
        <div><span>Đã khóa</span><b><?= e($number($accountStatusMap['KHOA'] ?? 0)) ?></b></div>
      </div>
      <div class="admin-subheading">Doanh nghiệp mới cập nhật</div>
      <?php if (!empty($companyData['recent'])): ?>
      <div class="admin-company-list">
        <?php foreach ($companyData['recent'] as $company): ?>
          <div class="admin-company-item"><span class="admin-company-avatar"><?= e(function_exists('mb_substr')?mb_substr((string)$company['TEN_DN'],0,1,'UTF-8'):substr((string)$company['TEN_DN'],0,1)) ?></span><span class="admin-company-copy"><b><?= e($company['TEN_DN']) ?></b><small><?= e($company['EMAIL']) ?> · <?= e($date($company['CREATED_AT'])) ?></small></span><span class="admin-account-state"><?= e($statusLabel((string)$company['ACCOUNT_STATUS'])) ?></span></div>
        <?php endforeach; ?>
      </div>
      <?php else: ?><div class="admin-empty compact">Chưa có hồ sơ doanh nghiệp.</div><?php endif; ?>
      <p class="admin-data-note">Schema không có trường trạng thái xác minh doanh nghiệp. Các số liệu trên chỉ phản ánh trạng thái tài khoản, không phải kết quả phê duyệt hồ sơ.</p>
    </article>
  </section>

  <section class="admin-lower-grid">
    <article class="admin-panel">
      <div class="admin-panel-heading"><div><h4>Hoạt động sắp tới</h4><p>Các mốc thời gian có dữ liệu trong hệ thống</p></div></div>
      <?php if (!empty($activities['periods'])): ?>
        <div class="admin-activity-list">
        <?php foreach ($activities['periods'] as $period): ?>
          <div class="admin-activity-item"><span class="admin-activity-icon material-symbols-outlined">event</span><span class="admin-activity-copy"><b><?= e($period['TEN_DOT']) ?></b><small><?= e($date($period['NGAY_BAT_DAU'])) ?> – <?= e($date($period['NGAY_KET_THUC'])) ?> · <?= e($statusLabel((string)$period['TRANG_THAI'])) ?></small></span></div>
        <?php endforeach; ?>
        </div>
      <?php else: ?><div class="admin-empty compact">Không có đợt thực tập nào có ngày bắt đầu trong tương lai.</div><?php endif; ?>
      <div class="admin-attention-row"><span class="material-symbols-outlined">pending_actions</span><span>Đơn đăng ký đang chờ duyệt</span><b><?= e($number($activities['pending_registrations'] ?? 0)) ?></b></div>
      <div class="admin-attention-row"><span class="material-symbols-outlined">domain_verification</span><span>Tài khoản doanh nghiệp chờ kích hoạt</span><b><?= e($number($activities['pending_company_accounts'] ?? 0)) ?></b></div>
      <p class="admin-data-note">Database không có trường hạn nộp báo cáo và không có trạng thái xác minh doanh nghiệp riêng.</p>
    </article>

    <article class="admin-panel">
      <div class="admin-panel-heading"><div><h4>Thao tác nhanh</h4><p>Các phân hệ quản trị đang được lên kế hoạch triển khai</p></div></div>
      <div class="admin-quick-grid">
        <?php
        $quickActions=[
          ['manage_accounts','Quản lý tài khoản','Danh sách và trạng thái tài khoản'],
          ['school','Quản lý sinh viên','Hồ sơ và thông tin sinh viên'],
          ['co_present','Quản lý giảng viên','Hồ sơ giảng viên'],
          ['domain','Quản lý doanh nghiệp','Danh sách doanh nghiệp'],
          ['event','Quản lý đợt thực tập','Năm học và đợt thực tập'],
          ['assignment','Quản lý đăng ký','Theo dõi hồ sơ thực tập'],
          ['description','Quản lý báo cáo','Báo cáo và đánh giá'],
          ['analytics','Thống kê hệ thống','Báo cáo chuyên sâu'],
        ];
        foreach ($quickActions as [$icon,$label,$description]):
        ?>
          <div class="admin-quick-item" aria-disabled="true"><span class="material-symbols-outlined"><?= e($icon) ?></span><b><?= e($label) ?></b><small><?= e($description) ?></small><em>Chưa có route Admin</em></div>
        <?php endforeach; ?>
      </div>
    </article>
  </section>
  <footer class="admin-footer">UniIntern · Cổng Quản Trị Hệ Thống <span>© <?= e(date('Y')) ?></span></footer>
</div>

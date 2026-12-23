<?php
$teacher = $demo['teacher'];
$statusLabels = ['CHO_DUYET'=>'Chờ duyệt','DA_DUYET'=>'Đã duyệt','TU_CHOI'=>'Từ chối','DA_PHONG_VAN'=>'Đã phỏng vấn','DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Hoàn thành'];
$statusClass = ['CHO_DUYET'=>'pending','TU_CHOI'=>'danger','DANG_THUC_TAP'=>'info','HOAN_THANH'=>'success','DA_TIEP_NHAN'=>'success'];
?>
<section class="lecturer-welcome">
  <div><h2>Xin chào, <?= e($demo['student']['name']) ?>!</h2><p><?= e($teacher['degree']) ?> · <?= e($teacher['department']) ?> · Mã giảng viên <?= e($demo['student']['code']) ?></p></div>
  <form class="lecturer-filters" method="get" action="<?= e(base_url() . '/') ?>">
    <input type="hidden" name="page" value="dashboard">
    <label><span>Năm học</span><select name="nam_hoc" onchange="this.form.submit()"><option value="">Tất cả năm học</option>
      <?php foreach ($demo['years'] as $year): ?><option value="<?= e($year['MA_NAM_HOC']) ?>" <?= $demo['selected_year']===$year['MA_NAM_HOC']?'selected':'' ?>><?= e($year['TEN_NAM_HOC']) ?></option><?php endforeach; ?>
    </select></label>
    <label><span>Đợt thực tập</span><select name="dot" onchange="this.form.submit()"><option value="">Tất cả đợt</option>
      <?php foreach ($demo['periods'] as $period): ?><option value="<?= e($period['MA_DOT']) ?>" <?= $demo['selected_period']===$period['MA_DOT']?'selected':'' ?>><?= e($period['TEN_DOT']) ?></option><?php endforeach; ?>
    </select></label>
  </form>
</section>
<section class="lecturer-kpis">
<?php foreach ([
 ['Sinh viên được phân công',$teacher['total_students'],'groups','blue'],
 ['Sinh viên đang thực tập',$teacher['active_students'],'pending_actions','cyan'],
 ['Sinh viên hoàn thành',$teacher['completed_students'],'task_alt','green'],
 ['Đăng ký chờ duyệt',$teacher['pending_applications'],'assignment_late','amber'],
 ['Báo cáo chờ đánh giá',$teacher['waiting_reports'],'description','purple'],
] as [$label,$value,$icon,$tone]): ?>
 <article class="lecturer-kpi"><div class="kpi-top"><span><?= e($label) ?></span><i class="material-symbols-outlined <?= e($tone) ?>"><?= e($icon) ?></i></div><strong><?= e($value) ?></strong></article>
<?php endforeach; ?>
</section>
<div class="lecturer-dashboard-grid">
<section class="lecturer-panel lecturer-students-panel">
 <header><div><h3>Hồ sơ thực tập được phân công</h3><p>Danh sách sinh viên thuộc phạm vi hướng dẫn của bạn.</p></div><span class="lecturer-count"><?= count($teacher['applications']) ?> hồ sơ gần đây</span></header>
 <div class="lecturer-table-wrap"><table class="lecturer-table"><thead><tr><th>SINH VIÊN</th><th>DOANH NGHIỆP</th><th>VỊ TRÍ</th><th>ĐỢT THỰC TẬP</th><th>NGÀY ĐĂNG KÝ</th><th>TRẠNG THÁI</th></tr></thead><tbody>
 <?php foreach ($teacher['applications'] as $row): ?><tr>
 <td><strong><?= e($row['HO_TEN']) ?></strong><small><?= e($row['MA_SV']) ?></small></td><td><?= e($row['TEN_DN']) ?></td><td><?= e($row['TEN_VI_TRI']) ?></td><td><?= e($row['TEN_DOT']) ?></td><td><?= e((new DateTimeImmutable($row['NGAY_DANG_KY']))->format('d/m/Y')) ?></td><td><span class="lecturer-status <?= e($statusClass[$row['TRANG_THAI']] ?? 'neutral') ?>"><?= e($statusLabels[$row['TRANG_THAI']] ?? $row['TRANG_THAI']) ?></span></td>
 </tr><?php endforeach; ?>
 <?php if (!$teacher['applications']): ?><tr><td colspan="6" class="lecturer-empty">Chưa có sinh viên được phân công trong bộ lọc hiện tại.</td></tr><?php endif; ?>
 </tbody></table></div>
</section>
<aside class="lecturer-side-stack">
 <section class="lecturer-panel lecturer-report-panel"><header><div><h3>Tình trạng báo cáo</h3><p>Thống kê theo hồ sơ được phân công.</p></div></header>
 <div class="report-stats"><div><strong><?= e($teacher['total_reports']) ?></strong><span>Tổng báo cáo</span></div><div><strong><?= e($teacher['waiting_reports']) ?></strong><span>Chưa có đánh giá</span></div><div><strong><?= e($teacher['reviewed_reports']) ?></strong><span>Đã có đánh giá</span></div></div>
 </section>
 <section class="lecturer-panel"><header><div><h3>Thời hạn sắp tới</h3><p>Ngày kết thúc các đợt có sinh viên được phân công.</p></div></header>
 <div class="lecturer-deadlines"><?php foreach ($teacher['deadlines'] as $deadline): ?><div><span class="material-symbols-outlined">event</span><div><strong><?= e($deadline['TEN_DOT']) ?></strong><small>Kết thúc <?= e((new DateTimeImmutable($deadline['NGAY_KET_THUC']))->format('d/m/Y')) ?></small></div></div><?php endforeach; ?><?php if (!$teacher['deadlines']): ?><p class="lecturer-empty">Không có thời hạn sắp tới được ghi nhận.</p><?php endif; ?></div>
 </section>
 <section class="lecturer-panel"><header><div><h3>Thông báo gần đây</h3><p>Thông báo gửi đến tài khoản giảng viên.</p></div></header>
 <div class="lecturer-deadlines"><?php foreach ($demo['notifications'] as $notice): ?><div><span class="material-symbols-outlined">notifications</span><div><strong><?= e($notice['TIEU_DE']) ?></strong><small><?= e((new DateTimeImmutable($notice['NGAY_GUI']))->format('d/m/Y')) ?></small></div></div><?php endforeach; ?><?php if (!$demo['notifications']): ?><p class="lecturer-empty">Chưa có thông báo.</p><?php endif; ?></div>
 </section>
</aside></div>
<link rel="stylesheet" href="<?= e(asset('css/lecturer-dashboard.css')) ?>">

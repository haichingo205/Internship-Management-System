<?php
declare(strict_types=1);
$report = is_array($report ?? null) ? $report : [];
$evaluations = is_array($evaluations ?? null) ? $evaluations : [];
$listing = is_array($listing ?? null) ? $listing : ['items'=>[],'total'=>0,'page'=>1,'pages'=>1,'per_page'=>10];
$fmt = static function($v): string { if (!$v) return '—'; try { return (new DateTimeImmutable((string)$v))->format('d/m/Y'); } catch(Throwable) { return '—'; } };
$internLabels = ['DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Đã hoàn thành'];
$backUrl = !empty($report) ? route_url('dn-bao-cao-thuc-tap').'&ma_bc='.rawurlencode((string)$report['MA_BC']) : route_url('dn-ho-so-ung-tuyen');
?>
<section class="ein-page ere-page">
  <div class="ein-breadcrumb"><a href="<?=e(route_url('dn-ho-so-ung-tuyen'))?>">Hồ sơ thực tập sinh</a><span>›</span><b>Đánh giá kết quả thực tập</b></div>
  <header class="ein-heading">
    <div><a class="ein-back" href="<?=e($backUrl)?>"><span class="material-symbols-outlined">arrow_back</span> Quay lại</a><div class="ein-title-row"><h2>Đánh giá kết quả thực tập</h2></div><p class="ein-subtitle">Theo dõi các đánh giá đã được ghi nhận cho sinh viên thuộc doanh nghiệp.</p></div>
  </header>
  <?php if ($report): ?>
  <section class="ein-panel ere-eval-context">
    <div class="ein-panel-heading"><div><h3>Thông tin sinh viên và báo cáo</h3><p>Dữ liệu được xác minh theo doanh nghiệp đang đăng nhập.</p></div><a class="er-btn secondary" href="<?=e(route_url('dn-bao-cao-thuc-tap').'&ma_bc='.rawurlencode((string)$report['MA_BC']))?>">Xem chi tiết báo cáo</a></div>
    <div class="ere-info-grid"><div><span>Sinh viên</span><b><?=e($report['HO_TEN'])?> (<?=e($report['MA_SV'])?>)</b></div><div><span>Đợt thực tập</span><b><?=e($report['TEN_DOT'] ?? '—')?></b></div><div><span>Trạng thái thực tập</span><b><?=e($internLabels[$report['TRANG_THAI_THUC_TAP']] ?? $report['TRANG_THAI_THUC_TAP'])?></b></div><div><span>Doanh nghiệp</span><b><?=e($report['TEN_DN'])?> (<?=e($report['MA_DN'])?>)</b></div><div><span>Báo cáo</span><b><?=e($report['TIEU_DE'])?></b></div><div><span>Ngày nộp</span><b><?=e($fmt($report['NGAY_NOP']))?></b></div></div>
  </section>
  <?php endif; ?>
  <section class="ein-panel ere-readonly-notice">
    <span class="material-symbols-outlined">info</span><div><b>Chức năng tạo phiếu đánh giá chưa được hỗ trợ bởi database hiện tại</b><p>Bảng DANH_GIA_THUC_TAP yêu cầu MA_GV và khóa ngoại đến GIANG_VIEN. Schema chưa có trường định danh người đánh giá thuộc DOANH_NGHIEP, vì vậy cổng doanh nghiệp không thể tự tạo hoặc cập nhật phiếu mà không gán sai người đánh giá. Các đánh giá hiện có được hiển thị ở chế độ chỉ đọc; không có dữ liệu nào bị ghi hoặc công bố thay mặt nhà trường.</p></div>
  </section>
  <section class="ein-panel">
    <div class="ein-panel-heading"><div><h3><?= $report ? 'Đánh giá của báo cáo này' : 'Danh sách đánh giá đã ghi nhận' ?></h3><p><?= $report ? count($evaluations).' bản ghi' : (int)$listing['total'].' bản ghi thuộc doanh nghiệp' ?></p></div></div>
    <?php $rows = $report ? $evaluations : ($listing['items'] ?? []); ?>
    <?php if ($rows): ?>
    <div class="ere-table-wrap"><table class="ere-table"><thead><tr><th>Mã đánh giá</th><th>Sinh viên</th><th>Báo cáo</th><th>Điểm</th><th>Nhận xét</th><th>Ngày đánh giá</th><th>Trạng thái</th></tr></thead><tbody>
      <?php foreach ($rows as $row): ?><tr><td><b><?=e($row['MA_DG'])?></b></td><td><?=e($row['TEN_SINH_VIEN'] ?? $report['HO_TEN'] ?? '—')?><small><?=e($row['MA_SV'] ?? $report['MA_SV'] ?? '')?></small></td><td><a href="<?=e(route_url('dn-bao-cao-thuc-tap').'&ma_bc='.rawurlencode((string)$row['MA_BC']))?>"><?=e($row['TEN_BAO_CAO'])?></a></td><td><strong><?=e(number_format((float)$row['DIEM'],2))?>/10</strong></td><td class="ere-comment"><?=e($row['NHAN_XET'])?></td><td><?=e($fmt($row['NGAY_DANH_GIA']))?></td><td><span class="ein-badge"><?=e($row['TRANG_THAI'])?></span></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if (!$report && (int)$listing['pages'] > 1): ?><nav class="ere-pagination" aria-label="Phân trang"><?php for($p=1;$p<=(int)$listing['pages'];$p++): ?><a class="<?=$p===(int)$listing['page']?'active':''?>" href="<?=e(route_url('dn-danh-gia-thuc-tap').'&p='.$p)?>"><?=$p?></a><?php endfor; ?></nav><?php endif; ?>
    <?php else: ?><div class="ere-empty"><span class="material-symbols-outlined">fact_check</span><b>Chưa có đánh giá được ghi nhận</b><p>Khi có đánh giá liên kết với báo cáo thực tập của sinh viên thuộc doanh nghiệp, dữ liệu sẽ xuất hiện tại đây.</p></div><?php endif; ?>
  </section>
</section>

<?php
declare(strict_types=1);

$kpi = $dashboard['kpi'] ?? [];
$posts = $dashboard['posts'] ?? [];
$applications = $dashboard['applications'] ?? [];
$interviews = $dashboard['interviews'] ?? [];
$interns = $dashboard['interns'] ?? [];
$statusRows = $dashboard['statuses'] ?? [];

$formatDate = static function (?string $value): string {
    if (!$value) return '—';
    try { return (new DateTimeImmutable($value))->format('d/m/Y'); }
    catch (Throwable) { return '—'; }
};
$formatDateTime = static function (?string $value): array {
    if (!$value) return ['date'=>'—','time'=>''];
    try {
        $date = new DateTimeImmutable($value);
        return ['date'=>$date->format('d/m/Y'),'time'=>$date->format('H:i')];
    } catch (Throwable) { return ['date'=>'—','time'=>'']; }
};
$statusLabels = [
    'CHO_DUYET'=>'Chờ duyệt',
    'DA_DUYET'=>'Đã duyệt',
    'TU_CHOI'=>'Đã từ chối',
    'DA_PHONG_VAN'=>'Mời phỏng vấn',
    'DA_TIEP_NHAN'=>'Đã tiếp nhận',
    'DANG_THUC_TAP'=>'Đang thực tập',
    'HOAN_THANH'=>'Đã hoàn thành',
];
$statusClasses = [
    'CHO_DUYET'=>'warning',
    'DA_DUYET'=>'info',
    'TU_CHOI'=>'danger',
    'DA_PHONG_VAN'=>'info',
    'DA_TIEP_NHAN'=>'success',
    'DANG_THUC_TAP'=>'success',
    'HOAN_THANH'=>'success',
];
$interviewStatusLabels = [
    'CHO_PHONG_VAN'=>'Chờ xác nhận',
    'DA_PHONG_VAN'=>'Đã phỏng vấn',
    'DAT'=>'Đạt',
    'KHONG_DAT'=>'Không đạt',
    'HUY'=>'Đã hủy',
];
$interviewStatusClasses = [
    'CHO_PHONG_VAN'=>'warning',
    'DA_PHONG_VAN'=>'info',
    'DAT'=>'success',
    'KHONG_DAT'=>'danger',
    'HUY'=>'danger',
];
$totalApplications = max(0, (int)($kpi['total_applications'] ?? 0));
?>
<div class="ed-dashboard">
    <div class="er-breadcrumb"><a href="<?=e(route_url('dn-tong-quan'))?>">Trang chủ</a><span aria-hidden="true"> / </span><span>Tổng quan doanh nghiệp</span></div>

    <section class="ed-welcome">
        <div>
            <span class="ed-eyebrow">TỔNG QUAN HOẠT ĐỘNG</span>
            <h2>Xin chào, <?=e($demo['company_name'] ?? 'Doanh nghiệp')?>!</h2>
            <p>Chào mừng quay trở lại. Theo dõi hoạt động tuyển dụng và tình hình thực tập sinh của doanh nghiệp tại đây.</p>
        </div>
        <div class="ed-today">
            <span class="material-symbols-outlined" aria-hidden="true">calendar_today</span>
            <div><small>Hôm nay</small><b><?=e((['Thứ Hai','Thứ Ba','Thứ Tư','Thứ Năm','Thứ Sáu','Thứ Bảy','Chủ Nhật'][(int)(new DateTimeImmutable('now'))->format('N')-1] . ', ' . (new DateTimeImmutable('now'))->format('d/m/Y')))?></b></div>
        </div>
    </section>

    <section class="ed-quick-actions" aria-label="Thao tác nhanh">
        <a class="ed-action ed-action-primary" href="<?=e(route_url('dn-tao-tin-tuyen-dung'))?>"><span class="material-symbols-outlined">add</span>Đăng tin tuyển dụng</a>
        <a class="ed-action" href="<?=e(route_url('dn-ho-so-ung-tuyen'))?>"><span class="material-symbols-outlined">assignment_ind</span>Xem hồ sơ ứng tuyển</a>
        <a class="ed-action" href="<?=e(route_url('dn-tao-lich-phong-van'))?>"><span class="material-symbols-outlined">event</span>Lên lịch phỏng vấn</a>
        <a class="ed-action" href="<?=e(route_url('dn-thong-ke-thuc-tap-sinh'))?>"><span class="material-symbols-outlined">groups</span>Quản lý thực tập sinh</a>
        <a class="ed-action" href="<?=e(route_url('dn-thong-ke-tuyen-dung'))?>"><span class="material-symbols-outlined">query_stats</span>Xem thống kê</a>
    </section>

    <section class="ed-kpis" aria-label="Chỉ số hoạt động doanh nghiệp">
        <?php
        $cards = [
            ['icon'=>'work_outline','label'=>'Tổng số tin tuyển dụng','value'=>$kpi['total_posts']??0,'unit'=>'tin','tone'=>'blue','href'=>'dn-tin-tuyen-dung'],
            ['icon'=>'campaign','label'=>'Tin tuyển dụng đang hoạt động','value'=>$kpi['active_posts']??0,'unit'=>'tin','tone'=>'green','href'=>'dn-tin-tuyen-dung'],
            ['icon'=>'assignment_ind','label'=>'Tổng số hồ sơ ứng tuyển','value'=>$kpi['total_applications']??0,'unit'=>'hồ sơ','tone'=>'purple','href'=>'dn-ho-so-ung-tuyen'],
            ['icon'=>'event','label'=>'Lịch phỏng vấn sắp tới','value'=>$kpi['upcoming_interviews']??0,'unit'=>'lịch hẹn','tone'=>'orange','href'=>'dn-lich-phong-van'],
            ['icon'=>'groups','label'=>'Thực tập sinh đang thực tập','value'=>$kpi['active_interns']??0,'unit'=>'sinh viên','tone'=>'teal','href'=>'dn-thong-ke-thuc-tap-sinh'],
            ['icon'=>'task_alt','label'=>'Thực tập sinh đã hoàn thành','value'=>$kpi['completed_interns']??0,'unit'=>'sinh viên','tone'=>'slate','href'=>'dn-thong-ke-thuc-tap-sinh'],
        ];
        foreach ($cards as $card):
        ?>
        <a class="ed-kpi-card" href="<?=e(route_url($card['href']))?>">
            <span class="ed-kpi-icon <?=e($card['tone'])?>"><span class="material-symbols-outlined" aria-hidden="true"><?=e($card['icon'])?></span></span>
            <span class="ed-kpi-copy"><small><?=e($card['label'])?></small><strong><?=e(number_format((int)$card['value']))?></strong><em><?=e($card['unit'])?></em></span>
            <span class="material-symbols-outlined ed-kpi-arrow" aria-hidden="true">arrow_outward</span>
        </a>
        <?php endforeach; ?>
    </section>

    <div class="ed-two-col">
        <section class="ed-panel">
            <div class="ed-panel-head">
                <div><h3>Phân bố trạng thái hồ sơ</h3><p>Thống kê theo trạng thái ứng tuyển trong doanh nghiệp</p></div>
                <a href="<?=e(route_url('dn-ho-so-ung-tuyen'))?>">Xem hồ sơ <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($totalApplications === 0): ?>
                <div class="ed-empty"><span class="material-symbols-outlined">inbox</span><b>Chưa có hồ sơ ứng tuyển</b><p>Khi sinh viên ứng tuyển, số liệu trạng thái sẽ hiển thị tại đây.</p></div>
            <?php else: ?>
                <?php foreach ($statusRows as $statusRow):
                    $code = (string)($statusRow['TRANG_THAI'] ?? '');
                    $count = (int)($statusRow['total'] ?? 0);
                    $percent = min(100, (int)round($count * 100 / $totalApplications));
                ?>
                <div class="ed-status-row">
                    <div class="ed-status-meta"><span><?=e($statusLabels[$code] ?? $code)?></span><b><?=e(number_format($count))?> <small>(<?=e(number_format($percent,1))?>%)</small></b></div>
                    <div class="ed-progress"><span class="<?=e($statusClasses[$code] ?? 'neutral')?>" style="width:<?=$percent?>%"></span></div>
                </div>
                <?php endforeach; ?>
                <div class="ed-total-note"><b><?=e(number_format($totalApplications))?></b> hồ sơ ứng tuyển được ghi nhận</div>
            <?php endif; ?>
        </section>

        <section class="ed-panel">
            <div class="ed-panel-head">
                <div><h3>Vị trí thực tập đang tuyển</h3><p>Các tin tuyển dụng đang mở của doanh nghiệp</p></div>
                <a href="<?=e(route_url('dn-tin-tuyen-dung'))?>">Quản lý tin <span aria-hidden="true">→</span></a>
            </div>
            <?php if (!$posts): ?>
                <div class="ed-empty"><span class="material-symbols-outlined">work_off</span><b>Chưa có tin tuyển dụng đang hoạt động</b><p>Đăng tin mới để bắt đầu tiếp nhận hồ sơ thực tập.</p><a class="ed-inline-button" href="<?=e(route_url('dn-tao-tin-tuyen-dung'))?>">Đăng tin tuyển dụng</a></div>
            <?php else: ?>
                <div class="ed-post-list">
                    <?php foreach ($posts as $post): ?>
                    <article class="ed-post-item">
                        <div class="ed-post-main">
                            <b><?=e($post['TEN_VI_TRI'] ?? 'Vị trí thực tập')?></b>
                            <span><?=e($post['TIEU_DE'] ?? '')?></span>
                            <small>Chỉ tiêu: <?=e(number_format((int)($post['SO_LUONG']??0)))?> · Đã tiếp nhận: <?=e(number_format((int)($post['SO_TIEP_NHAN']??0)))?> · Hạn: <?=e($formatDate($post['HAN_NOP']??null))?></small>
                        </div>
                        <div class="ed-post-side"><b><?=e(number_format((int)($post['SO_HO_SO']??0)))?></b><small>hồ sơ</small><a href="<?=e(route_url('dn-chi-tiet-tin').'&ma_tin='.rawurlencode((string)$post['MA_TIN']))?>">Chi tiết</a></div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <section class="ed-panel ed-applications-panel">
        <div class="ed-panel-head">
            <div><h3>Hồ sơ ứng tuyển gần đây</h3><p>Năm hồ sơ mới nhất được gửi đến các vị trí thực tập</p></div>
            <a href="<?=e(route_url('dn-ho-so-ung-tuyen'))?>">Xem tất cả <span aria-hidden="true">→</span></a>
        </div>
        <?php if (!$applications): ?>
            <div class="ed-empty"><span class="material-symbols-outlined">description</span><b>Chưa có hồ sơ ứng tuyển</b><p>Hồ sơ của sinh viên sẽ xuất hiện tại đây sau khi được gửi.</p></div>
        <?php else: ?>
        <div class="ed-table-wrap">
            <table class="ed-table">
                <thead><tr><th>Mã đăng ký</th><th>Sinh viên</th><th>Vị trí ứng tuyển</th><th>Ngày đăng ký</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($applications as $application):
                    $code=(string)($application['TRANG_THAI']??'');
                ?>
                    <tr>
                        <td class="ed-code"><?=e($application['MA_DANG_KY']??'')?></td>
                        <td><b><?=e($application['HO_TEN']??'')?></b></td>
                        <td><?=e($application['TEN_VI_TRI']??$application['TIEU_DE']??'')?></td>
                        <td><?=e($formatDate($application['NGAY_DANG_KY']??null))?></td>
                        <td><span class="ed-badge <?=e($statusClasses[$code]??'neutral')?>"><?=e($statusLabels[$code]??$code)?></span></td>
                        <td><a class="ed-table-link" href="<?=e(route_url('dn-chi-tiet-ho-so-ung-tuyen').'&ma_dang_ky='.rawurlencode((string)$application['MA_DANG_KY']))?>">Xem hồ sơ</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <div class="ed-two-col">
        <section class="ed-panel">
            <div class="ed-panel-head">
                <div><h3>Lịch phỏng vấn sắp tới</h3><p>Các buổi phỏng vấn theo thời gian gần nhất</p></div>
                <a href="<?=e(route_url('dn-lich-phong-van'))?>">Quản lý lịch <span aria-hidden="true">→</span></a>
            </div>
            <?php if (!$interviews): ?>
                <div class="ed-empty"><span class="material-symbols-outlined">event_busy</span><b>Không có lịch phỏng vấn sắp tới</b><p>Lịch đã lên sẽ được hiển thị tại đây.</p></div>
            <?php else: ?>
                <div class="ed-timeline">
                    <?php foreach ($interviews as $interview):
                        $dt=$formatDateTime($interview['THOI_GIAN']??null);
                        $istatus=(string)($interview['TRANG_THAI']??'');
                    ?>
                    <article class="ed-interview-item">
                        <span class="ed-time-mark"><b><?=e($dt['date'])?></b><small><?=e($dt['time'])?></small></span>
                        <div class="ed-interview-copy">
                            <b><?=e($interview['HO_TEN']??'Sinh viên')?></b>
                            <span><?=e(($interview['HINH_THUC']??'')==='TRUC_TUYEN'?'Trực tuyến':'Trực tiếp')?> · <?=e($interview['DIA_DIEM']??'Chưa cập nhật địa điểm')?></span>
                            <small><span class="ed-badge <?=e($interviewStatusClasses[$istatus]??'neutral')?>"><?=e($interviewStatusLabels[$istatus]??$istatus)?></span></small>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="ed-panel">
            <div class="ed-panel-head">
                <div><h3>Sinh viên đang thực tập</h3><p>Các sinh viên có trạng thái đang thực tập tại doanh nghiệp</p></div>
                <a href="<?=e(route_url('dn-thong-ke-thuc-tap-sinh'))?>">Xem thống kê <span aria-hidden="true">→</span></a>
            </div>
            <?php if (!$interns): ?>
                <div class="ed-empty"><span class="material-symbols-outlined">groups</span><b>Chưa có sinh viên đang thực tập</b><p>Danh sách sẽ cập nhật khi hồ sơ được tiếp nhận và bắt đầu thực tập.</p></div>
            <?php else: ?>
                <div class="ed-intern-list">
                    <?php foreach ($interns as $intern): ?>
                    <article class="ed-intern-item">
                        <span class="ed-avatar"><?=e(function_exists('mb_substr')?mb_substr((string)($intern['HO_TEN']??'S'),0,1,'UTF-8'):substr((string)($intern['HO_TEN']??'S'),0,1))?></span>
                        <div class="ed-intern-copy"><b><?=e($intern['HO_TEN']??'')?></b><span><?=e($intern['MA_SV']??'')?> · <?=e($intern['TEN_VI_TRI']??'')?></span><small><?=e($intern['TEN_DOT']??'')?></small></div>
                        <a href="<?=e(route_url('dn-chi-tiet-thuc-tap-sinh').'&ma_dang_ky='.rawurlencode((string)$intern['MA_DANG_KY']))?>" aria-label="Xem chi tiết <?=e($intern['HO_TEN']??'sinh viên')?>">Chi tiết</a>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

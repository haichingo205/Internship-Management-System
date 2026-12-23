<?php
declare(strict_types=1);
?>
<link rel="stylesheet" href="<?= e(asset('css/student-application-detail.css')) ?>">
<section class="application-detail-page">
  <p class="application-detail-eyebrow">THỰC TẬP / ĐƠN ỨNG TUYỂN / CHI TIẾT</p>
  <header class="application-detail-heading"><div><h1>Chi tiết đơn ứng tuyển</h1><p>Thông tin chi tiết hồ sơ ứng tuyển trực tiếp vào doanh nghiệp.</p></div><span class="material-symbols-outlined">description</span></header>
  <article class="application-detail-unavailable">
    <div class="application-detail-icon"><span class="material-symbols-outlined">database_off</span></div>
    <span class="application-detail-status">Chưa được hỗ trợ bởi cấu trúc database hiện tại</span>
    <h2>Chưa thể hiển thị chi tiết đơn ứng tuyển</h2>
    <p>Cơ sở dữ liệu hiện tại chưa có bảng lưu đơn ứng tuyển trực tiếp của sinh viên vào doanh nghiệp. Vì vậy hệ thống chưa thể xác định mã đơn, vị trí đã ứng tuyển, CV đã gửi, phản hồi doanh nghiệp hoặc lịch sử trạng thái của một đơn cụ thể.</p>
    <p class="application-detail-note">Tham số mã đơn không được dùng để truy vấn nhầm bảng <code>DANG_KY_THUC_TAP</code>, vì đây là nghiệp vụ đăng ký đợt thực tập với Khoa, không phải đơn ứng tuyển trực tiếp vào doanh nghiệp.</p>
    <div class="application-detail-actions">
      <a href="<?= e(route_url('don-ung-tuyen')) ?>" class="application-detail-secondary"><span class="material-symbols-outlined">arrow_back</span>Quay lại Đơn ứng tuyển</a>
      <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>" class="application-detail-primary"><span class="material-symbols-outlined">search</span>Xem cơ hội thực tập</a>
    </div>
  </article>
</section>

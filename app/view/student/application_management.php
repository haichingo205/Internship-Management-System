<?php
declare(strict_types=1);

/**
 * Module Quản lý đơn ứng tuyển doanh nghiệp.
 *
 * Schema hiện tại chưa có bảng lưu đơn ứng tuyển trực tiếp vào doanh nghiệp.
 * Không được dùng DANG_KY_THUC_TAP để thay thế nghiệp vụ này.
 */
?>
<link rel="stylesheet" href="<?= e(asset('css/student-application-management.css')) ?>">

<section class="flex flex-col gap-xs">
  <div class="application-heading">
    <div>
      <p class="application-eyebrow">THỰC TẬP / HỒ SƠ DOANH NGHIỆP</p>
      <h2 class="font-display text-headline-lg text-on-surface">Đơn ứng tuyển doanh nghiệp</h2>
      <p class="font-body text-body-md text-text-muted mt-xxs max-w-3xl">
        Theo dõi hồ sơ ứng tuyển vào các vị trí tuyển dụng doanh nghiệp. Chức năng này tách biệt với đăng ký đợt thực tập của Khoa.
      </p>
    </div>
    <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>" class="application-primary-link">
      <span class="material-symbols-outlined" aria-hidden="true">work_outline</span>
      <span>Tìm thêm cơ hội</span>
    </a>
  </div>
</section>

<section class="grid grid-cols-1 lg:grid-cols-2 gap-lg" aria-label="Phân biệt các nghiệp vụ và dữ liệu hiện có">
  <article class="application-info-card">
    <div class="application-info-heading">
      <span class="material-symbols-outlined" aria-hidden="true">school</span>
      <h3>Đăng ký thực tập với Khoa</h3>
      <span class="application-supported-tag">Đã có dữ liệu</span>
    </div>
    <p>
      Hệ thống hiện lưu hồ sơ đăng ký đợt thực tập trong bảng <code>DANG_KY_THUC_TAP</code>.
      Hồ sơ này phục vụ quy trình xét duyệt của Khoa, không phải đơn ứng tuyển trực tiếp vào doanh nghiệp.
    </p>
    <a href="<?= e(route_url('theo-doi-dang-ky')) ?>" class="application-text-link">
      Theo dõi đăng ký thực tập
      <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
    </a>
  </article>

  <article class="application-info-card">
    <div class="application-info-heading">
      <span class="material-symbols-outlined" aria-hidden="true">business_center</span>
      <h3>Ứng tuyển trực tiếp doanh nghiệp</h3>
      <span class="application-missing-tag">Thiếu cấu trúc dữ liệu</span>
    </div>
    <p>
      Chưa có bảng liên kết sinh viên, tin tuyển dụng và CV đã gửi. Do đó chưa thể triển khai tìm kiếm,
      lọc trạng thái, xem chi tiết, lịch sử xử lý hoặc rút đơn một cách an toàn.
    </p>
    <a href="<?= e(route_url('co-hoi-thuc-tap')) ?>" class="application-text-link">
      Xem cơ hội thực tập
      <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
    </a>
  </article>
</section>

<section class="application-schema-card">
  <div class="application-schema-title">
    <span class="material-symbols-outlined" aria-hidden="true">fact_check</span>
    <div>
      <h3>Đối chiếu cấu trúc database hiện tại</h3>
      <p>Các bảng có liên quan đã được kiểm tra trong <code>database/schema.sql</code> và migration hiện có.</p>
    </div>
  </div>
  <div class="application-schema-list">
    <div class="application-schema-row">
      <div>
        <strong><code>DANG_KY_THUC_TAP</code></strong>
        <p>Đăng ký với Khoa, có mã sinh viên, tin tuyển dụng, đợt thực tập và trạng thái xét duyệt.</p>
      </div>
      <span class="application-schema-state is-available">Có</span>
    </div>
    <div class="application-schema-row">
      <div>
        <strong><code>CV_SINH_VIEN</code></strong>
        <p>Migration quản lý CV có thông tin tệp CV, nhưng chưa có bảng đơn ứng tuyển tham chiếu đến CV.</p>
      </div>
      <span class="application-schema-state is-partial">Một phần</span>
    </div>
    <div class="application-schema-row">
      <div>
        <strong><code>LICH_PHONG_VAN</code></strong>
        <p>Chỉ liên kết doanh nghiệp và sinh viên; không có mã tin tuyển dụng hoặc mã đơn ứng tuyển để xác định hồ sơ tương ứng.</p>
      </div>
      <span class="application-schema-state is-partial">Một phần</span>
    </div>
    <div class="application-schema-row">
      <div>
        <strong>Lịch sử trạng thái đơn doanh nghiệp</strong>
        <p>Schema hiện tại chưa có bảng lưu trạng thái cũ, trạng thái mới, thời điểm và ghi chú của từng đơn ứng tuyển.</p>
      </div>
      <span class="application-schema-state is-missing">Chưa có</span>
    </div>
  </div>
  <p class="application-schema-note">
    Vì thiếu quan hệ dữ liệu, trang này không hiển thị bảng đơn mẫu, không lấy nhầm dữ liệu từ <code>DANG_KY_THUC_TAP</code>,
    không gán lịch phỏng vấn vào một đơn chưa xác định và không cung cấp thao tác rút đơn giả.
  </p>
</section>

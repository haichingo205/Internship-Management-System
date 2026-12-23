<?php
declare(strict_types=1);

/**
 * Menu điều hướng Cổng Sinh viên: 5 nhóm, 16 liên kết (đúng thiết kế code.html).
 * 'badge' => ['key' => khóa trong demo['badges'], 'tone' => primary|info] (tùy chọn).
 * Đây là nguồn duy nhất cho sidebar, breadcrumb và bảng route.
 */
return [
    ['id' => 'group-tong-quan', 'label' => 'Tổng quan', 'items' => [
        ['slug' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
    ]],
    ['id' => 'group-tai-khoan', 'label' => 'Tài khoản', 'items' => [
        ['slug' => 'ho-so-ca-nhan',     'label' => 'Hồ sơ cá nhân',     'icon' => 'person'],
        ['slug' => 'quan-ly-cv',        'label' => 'Quản lý CV',        'icon' => 'description'],
        ['slug' => 'cai-dat-tai-khoan', 'label' => 'Cài đặt tài khoản', 'icon' => 'settings'],
    ]],
    ['id' => 'group-thuc-tap', 'label' => 'Thực tập', 'items' => [
        ['slug' => 'dot-thuc-tap',      'label' => 'Đợt thực tập',      'icon' => 'calendar_month'],
        ['slug' => 'dang-ky-thuc-tap',  'label' => 'Đăng ký thực tập',  'icon' => 'how_to_reg'],
        ['slug' => 'theo-doi-dang-ky',  'label' => 'Theo dõi đăng ký',  'icon' => 'fact_check'],
        ['slug' => 'co-hoi-thuc-tap',   'label' => 'Cơ hội thực tập',   'icon' => 'work_outline'],
        ['slug' => 'don-ung-tuyen',     'label' => 'Đơn ứng tuyển',     'icon' => 'assignment'],
        ['slug' => 'lich-phong-van',    'label' => 'Lịch phỏng vấn',    'icon' => 'event'],
        ['slug' => 'thong-tin-thuc-tap','label' => 'Thông tin thực tập','icon' => 'apartment'],
    ]],
    ['id' => 'group-qua-trinh', 'label' => 'Quá trình thực tập', 'items' => [
        ['slug' => 'tien-do-thuc-tap',  'label' => 'Tiến độ thực tập',  'icon' => 'timeline'],
        ['slug' => 'nhat-ky-thuc-tap',  'label' => 'Nhật ký thực tập',  'icon' => 'edit_note'],
        ['slug' => 'bao-cao-thuc-tap',  'label' => 'Báo cáo thực tập',  'icon' => 'upload_file'],
        ['slug' => 'ket-qua-danh-gia',  'label' => 'Kết quả và đánh giá','icon' => 'grading'],
    ]],
    ['id' => 'group-he-thong', 'label' => 'Hệ thống', 'items' => [
        ['slug' => 'thong-bao', 'label' => 'Thông báo', 'icon' => 'notifications_none',
            'badge' => ['key' => 'notifications', 'tone' => 'info']],
    ]],
];

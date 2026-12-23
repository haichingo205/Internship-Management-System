<?php
declare(strict_types=1);

return [
    ['id' => 'overview', 'label' => 'TỔNG QUAN', 'items' => [
        ['slug' => 'dashboard', 'label' => 'Tổng quan giảng viên', 'icon' => 'dashboard', 'enabled' => true],
    ]],
    ['id' => 'students', 'label' => 'QUẢN LÝ SINH VIÊN', 'items' => [
        ['slug' => 'gv-sinh-vien', 'label' => 'Sinh viên được phân công', 'icon' => 'groups', 'enabled' => true],
        ['slug' => 'gv-tien-do', 'label' => 'Tiến độ thực tập', 'icon' => 'monitoring', 'enabled' => true],
        ['slug' => 'gv-nhat-ky-thuc-tap', 'label' => 'Nhật ký thực tập', 'icon' => 'event_note', 'enabled' => true],
    ]],
    ['id' => 'registrations', 'label' => 'QUẢN LÝ ĐĂNG KÝ', 'items' => [
        ['slug' => 'gv-danh-sach-dang-ky', 'label' => 'Danh sách đăng ký', 'icon' => 'assignment', 'enabled' => true],
        ['slug' => 'gv-xac-nhan-noi-thuc-tap', 'label' => 'Xác nhận nơi thực tập', 'icon' => 'domain_verification', 'enabled' => true],
    ]],
    ['id' => 'reports', 'label' => 'BÁO CÁO VÀ ĐÁNH GIÁ', 'items' => [
        ['slug' => 'gv-quan-ly-bao-cao', 'label' => 'Quản lý báo cáo', 'icon' => 'description', 'enabled' => true],
        ['slug' => 'gv-cham-diem', 'label' => 'Chấm điểm và nhận xét', 'icon' => 'rate_review', 'enabled' => true],
        ['slug' => 'gv-ket-qua-danh-gia', 'label' => 'Kết quả đánh giá', 'icon' => 'grading', 'enabled' => true],
    ]],
    ['id' => 'statistics', 'label' => 'THỐNG KÊ', 'items' => [
        ['slug' => 'gv-thong-ke-thuc-tap', 'label' => 'Thống kê thực tập', 'icon' => 'bar_chart', 'enabled' => true],
        ['slug' => 'gv-thong-ke-bao-cao', 'label' => 'Thống kê báo cáo', 'icon' => 'analytics', 'enabled' => true],
        ['slug' => 'gv-thong-ke-danh-gia', 'label' => 'Thống kê đánh giá', 'icon' => 'query_stats', 'enabled' => true],
    ]],
    ['id' => 'system', 'label' => 'HỆ THỐNG', 'items' => [
        ['slug' => 'gv-thong-bao', 'label' => 'Thông báo', 'icon' => 'notifications', 'enabled' => true],
        ['slug' => 'gv-ho-so', 'label' => 'Hồ sơ giảng viên', 'icon' => 'account_circle', 'enabled' => true],
        ['slug' => 'gv-cai-dat-tai-khoan', 'label' => 'Cài đặt tài khoản', 'icon' => 'settings', 'enabled' => true],
    ]],
];

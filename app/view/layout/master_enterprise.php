<?php
declare(strict_types=1);

$companyName = (string) ($demo['company_name'] ?? $authUser['ho_ten'] ?? 'Doanh nghiệp');
$companyCode = (string) ($_SESSION['auth_user']['ma_dn'] ?? '');
$initial = function_exists('mb_substr') ? mb_substr($companyName, 0, 1, 'UTF-8') : substr($companyName, 0, 1);

$demo['role_label'] = 'Cổng Doanh nghiệp';
$demo['student'] = [
    'name' => $companyName,
    'initials' => $initial,
    'code' => $companyCode,
    'faculty' => 'Doanh nghiệp',
];
$demo['notifications'] = is_array($demo['notifications'] ?? null) ? $demo['notifications'] : [];
$demo['badges'] = [
    'notifications' => count(array_filter($demo['notifications'], static fn ($notice) => !empty($notice['unread']))),
];

$current = (string) ($page['slug'] ?? '');
$detailActive = [
    'dn-chi-tiet-tin' => 'dn-tin-tuyen-dung',
    'dn-chinh-sua-tin' => 'dn-tin-tuyen-dung',
    'dn-chi-tiet-ho-so-ung-tuyen' => 'dn-ho-so-ung-tuyen',
    'dn-xem-cv' => 'dn-ho-so-ung-tuyen',
    'dn-tai-cv' => 'dn-ho-so-ung-tuyen',
    'dn-tao-lich-phong-van' => 'dn-lich-phong-van',
    'dn-chi-tiet-lich-phong-van' => 'dn-lich-phong-van',
    'dn-chi-tiet-thuc-tap-sinh' => 'dn-thong-ke-thuc-tap-sinh',
    'dn-theo-doi-thuc-tap' => 'dn-thong-ke-thuc-tap-sinh',
    'dn-bao-cao-thuc-tap' => 'dn-thong-ke-thuc-tap-sinh',
    'dn-danh-gia-thuc-tap' => 'dn-thong-ke-thuc-tap-sinh',
    'dn-xem-bao-cao-thuc-tap' => 'dn-thong-ke-thuc-tap-sinh',
];
$page['active_slug'] = $detailActive[$current] ?? $current;

$menu = [
    [
        'id' => 'enterprise-overview',
        'label' => 'Tổng quan',
        'items' => [
            ['slug' => 'dn-tong-quan', 'label' => 'Tổng quan doanh nghiệp', 'icon' => 'dashboard'],
        ],
    ],
    [
        'id' => 'enterprise-recruitment',
        'label' => 'Tuyển dụng',
        'items' => [
            ['slug' => 'dn-tin-tuyen-dung', 'label' => 'Quản lý tin tuyển dụng', 'icon' => 'work'],
            ['slug' => 'dn-tao-tin-tuyen-dung', 'label' => 'Đăng tin tuyển thực tập', 'icon' => 'add_circle'],
            ['slug' => 'dn-ho-so-ung-tuyen', 'label' => 'Hồ sơ ứng tuyển', 'icon' => 'description'],
            ['slug' => 'dn-lich-phong-van', 'label' => 'Quản lý lịch phỏng vấn', 'icon' => 'event'],
        ],
    ],
    [
        'id' => 'enterprise-statistics',
        'label' => 'Thống kê',
        'items' => [
            ['slug' => 'dn-thong-ke-tuyen-dung', 'label' => 'Thống kê tuyển dụng', 'icon' => 'query_stats'],
            ['slug' => 'dn-thong-ke-thuc-tap-sinh', 'label' => 'Thống kê thực tập sinh', 'icon' => 'analytics'],
        ],
    ],
    [
        'id' => 'enterprise-system',
        'label' => 'Hệ thống',
        'items' => [
            ['slug' => 'dn-thong-bao', 'label' => 'Trung tâm thông báo', 'icon' => 'notifications'],
            ['slug' => 'dn-cai-dat-tai-khoan', 'label' => 'Cài đặt tài khoản', 'icon' => 'settings'],
        ],
    ],
];

include_template(APP_PATH . '/view/layout/master.php', compact('page', 'menu', 'demo', 'content'));

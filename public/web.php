<?php
declare(strict_types=1);

/**
 * Bảng route: slug => [title, group, view]. Sinh từ menu để không lặp dữ liệu.
 * Trang chưa triển khai dùng view placeholder.
 */
return static function (array $menu): array {
    $routes = [];
    foreach ($menu as $group) {
        foreach ($group['items'] as $item) {
            $routes[$item['slug']] = [
                'slug'  => $item['slug'],
                'title' => $item['label'],
                'group' => $group['label'],
                'view'  => match ($item['slug']) {
                    'dashboard' => 'student/dashboard',
                    'ho-so-ca-nhan' => 'student/profile',
                    'quan-ly-cv' => 'student/cv_management',
                    'dot-thuc-tap' => 'student/internship_periods',
                    'dang-ky-thuc-tap' => 'student/internship_registration',
                    'theo-doi-dang-ky' => 'student/registration_tracking',
                    'co-hoi-thuc-tap' => 'student/internship_opportunities',
                    'don-ung-tuyen' => 'student/application_management',
                    'lich-phong-van' => 'student/interview_schedule',
                    'thong-tin-thuc-tap' => 'student/internship_information',
                    'tien-do-thuc-tap' => 'student/internship_progress',
                    'nhat-ky-thuc-tap' => 'student/internship_diary',
                    'cai-dat-tai-khoan' => 'student/account_settings',
                    'ket-qua-danh-gia' => 'student/results_evaluation',
                    'thong-bao' => 'student/notification_center',
                    'bao-cao-thuc-tap' => 'student/report_management',
                    default => 'student/placeholder'
                },
            ];
        }
    }
    $routes['chi-tiet-dot-thuc-tap'] = [
        'slug' => 'chi-tiet-dot-thuc-tap',
        'title' => 'Chi tiết đợt thực tập',
        'group' => 'Thực tập',
        'view' => 'student/internship_period_detail',
        'active_slug' => 'dot-thuc-tap',
    ];
    $routes['chi-tiet-co-hoi-thuc-tap'] = [
        'slug' => 'chi-tiet-co-hoi-thuc-tap',
        'title' => 'Chi tiết cơ hội thực tập',
        'group' => 'Thực tập',
        'view' => 'student/internship_opportunity_detail',
        'active_slug' => 'co-hoi-thuc-tap',
    ];

    $routes['chi-tiet-don-ung-tuyen'] = [
        'slug' => 'chi-tiet-don-ung-tuyen',
        'title' => 'Chi tiết đơn ứng tuyển',
        'group' => 'Thực tập',
        'view' => 'student/application_detail_unavailable',
        'active_slug' => 'don-ung-tuyen',
    ];

    // Route quản trị được Front Controller bảo vệ và render bằng master_admin.php.
    $routes['admin-tong-quan'] = [
        'slug' => 'admin-tong-quan',
        'title' => 'Tổng quan hệ thống',
        'group' => 'Tổng quan',
        'view' => 'admin/dashboard',
    ];

    // Admin routes: Front Controller kiểm tra session/role trước khi render.
    $routes['admin-tai-khoan'] = [
        'slug' => 'admin-tai-khoan',
        'title' => 'Quản lý tài khoản',
        'group' => 'Quản trị tài khoản',
        'view' => 'admin/accounts',
    ];
    $routes['admin-tao-tai-khoan'] = [
        'slug' => 'admin-tao-tai-khoan',
        'title' => 'Tạo tài khoản mới',
        'group' => 'Quản trị tài khoản',
        'view' => 'admin/create_account',
    ];
    $routes['admin-chi-tiet-tai-khoan'] = [
        'slug' => 'admin-chi-tiet-tai-khoan',
        'title' => 'Chi tiết tài khoản',
        'group' => 'Quản trị tài khoản',
        'view' => 'admin/account_detail',
    ];
    $routes['admin-phan-quyen-tai-khoan'] = [
        'slug' => 'admin-phan-quyen-tai-khoan',
        'title' => 'Phân quyền tài khoản',
        'group' => 'Quản trị tài khoản',
        'view' => 'admin/account_role',
    ];

    // Guest route được front controller render độc lập, không dùng Master Layout.
    $routes['dang-nhap'] = ['slug' => 'dang-nhap', 'title' => 'Đăng nhập sinh viên', 'group' => 'Tài khoản', 'view' => 'auth/student_login'];

    // Đăng xuất được xử lý bằng POST + CSRF trong front controller.
    $routes['dang-xuat'] = ['slug' => 'dang-xuat', 'title' => 'Đăng xuất', 'group' => 'Tài khoản', 'view' => 'student/placeholder'];
    return $routes;
};

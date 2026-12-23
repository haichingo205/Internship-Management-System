<?php
declare(strict_types=1);

/** Dữ liệu minh họa cho Student Dashboard; chưa kết nối cơ sở dữ liệu. */
return [
    'student' => [
        'name' => 'Nguyễn Văn An',
        'initials' => 'NVA',
        'code' => '20231048',
        'faculty' => 'Công nghệ thông tin',
    ],
    'intro' => 'Chào mừng bạn quay trở lại hệ thống quản lý thực tập.',
    'internship_period' => 'HK1 2026–2027',
    'semester_label' => 'Học kỳ 1 · Năm học 2026–2027',
    'badges' => [
        'applications' => 3,
        'notifications' => 3,
    ],
    // Dữ liệu cho dropdown thông báo trên Topbar (giữ nguyên hợp đồng của Master Layout).
    'notifications' => [
        ['title' => 'Lịch phỏng vấn với FPT Software đã được xác nhận', 'meta' => '2 giờ trước', 'icon' => 'event_available', 'tone' => 'info', 'unread' => true],
        ['title' => 'Nhắc nhở nộp Báo cáo tiến độ giữa kỳ', 'meta' => 'Hôm nay', 'icon' => 'schedule', 'tone' => 'warning', 'unread' => true],
        ['title' => 'Giảng viên đã duyệt Nhật ký tuần 4', 'meta' => 'Hôm qua', 'icon' => 'task_alt', 'tone' => 'success', 'unread' => false],
    ],
    'dashboard' => [
        'internship' => [
            'status' => 'Đang thực tập',
            'company' => 'VinAI Research',
            'week' => 'Tuần 4 / 12',
            'progress' => 67,
            'current_stage' => 4,
        ],
        'kpis' => [
            [
                'title' => 'Trạng thái thực tập',
                'value' => 'Đang thực tập',
                'caption' => 'VinAI Research · Tuần 4 / 12',
                'icon' => 'verified',
                'tone' => 'success',
                'kind' => 'status',
            ],
            [
                'title' => 'Số đơn ứng tuyển',
                'value' => '3',
                'caption' => '1 đã tiếp nhận · 1 chờ phỏng vấn',
                'icon' => 'description',
                'tone' => 'primary',
            ],
            [
                'title' => 'Lịch phỏng vấn sắp tới',
                'value' => '15/12/2026',
                'caption' => '14:00 · FPT Software (Trực tuyến)',
                'icon' => 'event',
                'tone' => 'warning',
            ],
            [
                'title' => 'Báo cáo đã nộp',
                'value' => '4 / 12',
                'caption' => 'Nhật ký tuần 4 đã được duyệt',
                'icon' => 'task_alt',
                'tone' => 'success',
            ],
        ],
        'stages' => [
            ['title' => 'Đăng ký thực tập', 'date' => '01/12/2026', 'state' => 'done'],
            ['title' => 'Chờ xét duyệt', 'date' => '04/12/2026', 'state' => 'done'],
            ['title' => 'Được tiếp nhận', 'date' => '08/12/2026', 'state' => 'done'],
            ['title' => 'Đang thực tập', 'date' => 'Tuần 4 / 12', 'state' => 'current'],
            ['title' => 'Hoàn thành thực tập', 'date' => '30/01/2027', 'state' => 'upcoming'],
        ],
        'applications' => [
            ['company' => 'VinAI Research', 'position' => 'Machine Learning Intern', 'date' => '10/12/2026', 'status' => 'Được tiếp nhận', 'tone' => 'success'],
            ['company' => 'FPT Software', 'position' => 'Frontend Engineering Intern', 'date' => '08/12/2026', 'status' => 'Chờ phỏng vấn', 'tone' => 'warning'],
            ['company' => 'VNG Corporation', 'position' => 'Backend Systems Intern', 'date' => '02/12/2026', 'status' => 'Chờ xét duyệt', 'tone' => 'info'],
        ],
        'notifications' => [
            ['title' => 'Lịch phỏng vấn với FPT Software đã được xác nhận', 'desc' => 'Buổi phỏng vấn kỹ thuật diễn ra vào 15/12/2026 lúc 14:00 qua Google Meet.', 'meta' => '2 giờ trước · Doanh nghiệp', 'icon' => 'event_available', 'tone' => 'info', 'unread' => true],
            ['title' => 'Nhắc nhở nộp Báo cáo tiến độ giữa kỳ', 'desc' => 'Vui lòng hoàn thành và tải lên bản PDF báo cáo trước 23:59 ngày 22/12/2026.', 'meta' => 'Hôm nay · Phòng Đào tạo', 'icon' => 'schedule', 'tone' => 'warning', 'unread' => true],
            ['title' => 'TS. Trần Minh Tuấn đã duyệt Nhật ký tuần 4', 'desc' => 'Nhận xét: “Ghi chép rõ ràng tiến độ huấn luyện mô hình và kiểm thử API.”', 'meta' => 'Hôm qua · Giảng viên hướng dẫn', 'icon' => 'task_alt', 'tone' => 'success', 'unread' => false],
        ],
        'quick_actions' => [
            ['label' => 'Đăng ký thực tập', 'icon' => 'person_add_alt_1', 'href' => 'dang-ky-thuc-tap', 'primary' => true],
            ['label' => 'Tìm cơ hội thực tập', 'icon' => 'work_outline', 'href' => 'co-hoi-thuc-tap'],
            ['label' => 'Cập nhật hồ sơ', 'icon' => 'person', 'href' => 'ho-so-ca-nhan'],
            ['label' => 'Nộp báo cáo', 'icon' => 'note_add', 'href' => 'bao-cao-thuc-tap'],
        ],
        'milestones' => [
            ['title' => 'Phỏng vấn FPT Software', 'date' => '15/12/2026 · 14:00', 'type' => 'Phỏng vấn', 'tone' => 'info'],
            ['title' => 'Nộp Nhật ký tuần 5', 'date' => '19/12/2026 · 17:00', 'type' => 'Báo cáo', 'tone' => 'warning'],
            ['title' => 'Nộp Báo cáo giữa kỳ', 'date' => '22/12/2026 · 23:59', 'type' => 'Báo cáo', 'tone' => 'warning'],
            ['title' => 'Hạn đăng ký đợt HK2', 'date' => '30/12/2026 · 23:59', 'type' => 'Đăng ký', 'tone' => 'neutral'],
        ],
    ],
];

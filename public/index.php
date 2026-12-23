<?php
declare(strict_types=1);

// Front controller duy nhất. Chạy: http://localhost/TieuLuan/public/
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

require APP_PATH . '/config/app.php';
require APP_PATH . '/helpers.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$slug = $_GET['page'] ?? 'dashboard';
$slug = (is_string($slug) && preg_match('/^[a-z0-9-]{1,50}$/', $slug)) ? $slug : '';

// Guest route: trang đăng nhập không đi qua Master Layout.
if ($slug === 'dang-nhap') {
    $currentUser = $_SESSION['auth_user'] ?? null;
    if (
        is_array($currentUser)
        && in_array($currentUser['vai_tro'] ?? '', ['SINH_VIEN', 'GIANG_VIEN', 'DOANH_NGHIEP', 'ADMIN'], true)
    ) {
        $destination = match ($currentUser['vai_tro'] ?? '') {
            'ADMIN' => 'admin-tong-quan',
            'DOANH_NGHIEP' => 'dn-tong-quan',
            default => 'dashboard',
        };
        header('Location: ' . route_url($destination));
        exit;
    }

    $errorMessage = '';
    $identifier = '';
    if (!isset($_SESSION['login_csrf']) || !is_string($_SESSION['login_csrf'])) {
        $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['login_csrf'];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $loginPassword = (string) ($_POST['password'] ?? '');
        $submittedToken = (string) ($_POST['csrf_token'] ?? '');

        if (!hash_equals($csrfToken, $submittedToken)) {
            $errorMessage = 'Phiên đăng nhập không hợp lệ. Vui lòng tải lại trang và thử lại.';
        } elseif ($identifier === '' || $loginPassword === '') {
            $errorMessage = 'Vui lòng nhập đầy đủ mã sinh viên/email và mật khẩu.';
        } else {
            try {
                $pdo = require APP_PATH . '/config/database.php';
                $loginQuery = $pdo->prepare(
                    "SELECT TK.MA_TK, TK.TEN_DANG_NHAP, TK.MAT_KHAU, TK.TRANG_THAI, TK.VAI_TRO,\n"
                    . "       SV.MA_SV, SV.HO_TEN AS TEN_SV,\n"
                    . "       GV.MA_GV, GV.HO_TEN AS TEN_GV, DN.MA_DN, DN.TEN_DN, AD.MA_ADMIN, AD.HO_TEN AS TEN_ADMIN, AD.EMAIL AS EMAIL_ADMIN\n"
                    . "FROM TAI_KHOAN TK\n"
                    . "LEFT JOIN SINH_VIEN SV ON SV.MA_TK = TK.MA_TK\n"
                    . "LEFT JOIN GIANG_VIEN GV ON GV.MA_TK = TK.MA_TK\n"
                    . "LEFT JOIN DOANH_NGHIEP DN ON DN.MA_TK = TK.MA_TK\n"
                    . "LEFT JOIN ADMIN AD ON AD.MA_TK = TK.MA_TK\n"
                    . "WHERE (\n"
                    . "    TK.VAI_TRO = 'SINH_VIEN'\n"
                    . "    AND (TK.TEN_DANG_NHAP = :student_username\n"
                    . "         OR SV.MA_SV = :student_code\n"
                    . "         OR SV.EMAIL = :student_email)\n"
                    . "  ) OR (\n"
                    . "    TK.VAI_TRO = 'GIANG_VIEN'\n"
                    . "    AND (TK.TEN_DANG_NHAP = :teacher_username\n"
                    . "         OR GV.MA_GV = :teacher_code\n"
                    . "         OR GV.EMAIL = :teacher_email)\n"
                    . "  ) OR (\n"
                    . "    TK.VAI_TRO = 'DOANH_NGHIEP'\n"
                    . "    AND (TK.TEN_DANG_NHAP = :company_username OR DN.EMAIL = :company_email)\n"
                    . "  ) OR (\n"
                    . "    TK.VAI_TRO = 'ADMIN'\n"
                    . "    AND (TK.TEN_DANG_NHAP = :admin_username OR AD.EMAIL = :admin_email)\n"
                    . "  )\n"
                    . "LIMIT 1"
                );
                $loginQuery->execute([
                    'student_username' => $identifier,
                    'student_code' => $identifier,
                    'student_email' => $identifier,
                    'teacher_username' => $identifier,
                    'teacher_code' => $identifier,
                    'teacher_email' => $identifier,
                    'company_username' => $identifier,
                    'company_email' => $identifier,
                    'admin_username' => $identifier,
                    'admin_email' => $identifier,
                ]);
                $account = $loginQuery->fetch();

                if (
                    is_array($account)
                    && $account['TRANG_THAI'] === 'HOAT_DONG'
                    && password_verify($loginPassword, (string) $account['MAT_KHAU'])
                    && (
                        ($account['VAI_TRO'] === 'SINH_VIEN' && is_string($account['MA_SV']))
                        || ($account['VAI_TRO'] === 'GIANG_VIEN' && is_string($account['MA_GV']))
                        || ($account['VAI_TRO'] === 'DOANH_NGHIEP' && is_string($account['MA_DN']))
                        || ($account['VAI_TRO'] === 'ADMIN' && is_string($account['MA_ADMIN']))
                    )
                ) {
                    session_regenerate_id(true);
                    $_SESSION['auth_user'] = [
                        'ma_tk' => $account['MA_TK'],
                        'ten_dang_nhap' => $account['TEN_DANG_NHAP'],
                        'vai_tro' => $account['VAI_TRO'],
                    ];
                    if ($account['VAI_TRO'] === 'SINH_VIEN') {
                        $_SESSION['auth_user']['ma_sv'] = $account['MA_SV'];
                        $_SESSION['auth_user']['ho_ten'] = $account['TEN_SV'];
                    } elseif ($account['VAI_TRO'] === 'GIANG_VIEN') {
                        $_SESSION['auth_user']['ma_gv'] = $account['MA_GV'];
                        $_SESSION['auth_user']['ho_ten'] = $account['TEN_GV'];
                    } elseif ($account['VAI_TRO'] === 'DOANH_NGHIEP') {
                        $_SESSION['auth_user']['ma_dn'] = $account['MA_DN'];
                        $_SESSION['auth_user']['ho_ten'] = $account['TEN_DN'];
                    } else {
                        $_SESSION['auth_user']['ma_admin'] = $account['MA_ADMIN'];
                        $_SESSION['auth_user']['ho_ten'] = $account['TEN_ADMIN'];
                    }
                    unset($_SESSION['login_csrf']);
                    $destination = match ($account['VAI_TRO']) {
                        'ADMIN' => 'admin-tong-quan',
                        'DOANH_NGHIEP' => 'dn-tong-quan',
                        default => 'dashboard',
                    };
                    header('Location: ' . route_url($destination));
                    exit;
                }

                $errorMessage = 'Thông tin đăng nhập không chính xác hoặc tài khoản chưa được kích hoạt.';
            } catch (InvalidArgumentException | PDOException $exception) {
                error_log('Student login error: ' . $exception->getMessage());
                $errorMessage = 'Hiện chưa thể kết nối hệ thống đăng nhập. Vui lòng thử lại sau hoặc liên hệ Phòng Đào tạo.';
            }
        }
    }

    include_template(APP_PATH . '/view/auth/student_login.php', [
        'errorMessage' => $errorMessage,
        'csrfToken' => $csrfToken,
        'identifier' => $identifier,
    ]);
    exit;
}

// Các khu vực yêu cầu phiên đăng nhập thuộc vai trò được hỗ trợ.
$authUser = $_SESSION['auth_user'] ?? null;
if (
    !is_array($authUser)
    || !in_array($authUser['vai_tro'] ?? '', ['SINH_VIEN', 'GIANG_VIEN', 'DOANH_NGHIEP', 'ADMIN'], true)
) {
    header('Location: ' . route_url('dang-nhap'));
    exit;
}

if (!isset($_SESSION['logout_csrf']) || !is_string($_SESSION['logout_csrf'])) {
    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));
}

if ($slug === 'dang-xuat') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Yêu cầu đăng xuất không hợp lệ.');
    }
    $logoutToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals($_SESSION['logout_csrf'], $logoutToken)) {
        http_response_code(403);
        exit('Phiên đăng xuất không hợp lệ. Vui lòng tải lại trang.');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ' . route_url('dang-nhap'));
    exit;
}

// Phân hệ ADMIN: quyền được xác minh lại ở server từ ADMIN + TAI_KHOAN.
if (($authUser['vai_tro'] ?? '') === 'ADMIN') {
    $adminId = is_string($authUser['ma_admin'] ?? null) ? trim($authUser['ma_admin']) : '';
    $accountId = is_string($authUser['ma_tk'] ?? null) ? trim($authUser['ma_tk']) : '';
    if ($adminId === '' || $accountId === '') {
        unset($_SESSION['auth_user']);
        header('Location: ' . route_url('dang-nhap'));
        exit;
    }

    $adminRoutes = ['admin-tong-quan', 'admin-tai-khoan', 'admin-tao-tai-khoan', 'admin-chi-tiet-tai-khoan', 'admin-phan-quyen-tai-khoan', 'admin-khoa-mo-khoa-tai-khoan', 'admin-dat-lai-mat-khau', 'admin-quan-ly-sinh-vien', 'admin-them-sinh-vien', 'admin-chi-tiet-sinh-vien', 'admin-cap-nhat-sinh-vien', 'admin-quan-ly-giang-vien', 'admin-phan-cong-giang-vien', 'admin-sinh-vien-giang-vien', 'admin-chi-tiet-giang-vien', 'admin-quan-ly-doanh-nghiep', 'admin-chi-tiet-doanh-nghiep', 'admin-xet-duyet-doanh-nghiep', 'admin-quan-ly-nam-hoc', 'admin-quan-ly-dot-thuc-tap', 'admin-tao-dot-thuc-tap', 'admin-chi-tiet-dot-thuc-tap', 'admin-dieu-khien-dang-ky', 'admin-giam-sat-don-dang-ky', 'admin-chi-tiet-don-dang-ky', 'admin-theo-doi-tiep-nhan', 'admin-sinh-vien-theo-dot', 'admin-giam-sat-bao-cao', 'admin-chi-tiet-bao-cao', 'admin-thong-ke-toan-he-thong', 'admin-xem-tep-bao-cao', 'admin-trung-tam-thong-bao', 'admin-thong-bao-loi-he-thong', 'admin-quan-ly-danh-gia'];
    if ($slug === 'dashboard' || $slug === '') {
        header('Location: ' . route_url('admin-tong-quan'));
        exit;
    }
    if (!in_array($slug, $adminRoutes, true)) {
        http_response_code(404);
        exit('Không tìm thấy trang quản trị hoặc chức năng chưa được triển khai.');
    }

    try {
        $pdo = require APP_PATH . '/config/database.php';
        $adminStmt = $pdo->prepare(
            "SELECT AD.MA_ADMIN, AD.HO_TEN, AD.EMAIL, AD.SDT, TK.MA_TK
             FROM ADMIN AD
             INNER JOIN TAI_KHOAN TK ON TK.MA_TK=AD.MA_TK
             WHERE AD.MA_ADMIN=:admin AND TK.MA_TK=:account
               AND TK.VAI_TRO='ADMIN' AND TK.TRANG_THAI='HOAT_DONG'
             LIMIT 1"
        );
        $adminStmt->execute(['admin' => $adminId, 'account' => $accountId]);
        $admin = $adminStmt->fetch();
        if (!is_array($admin)) {
            $_SESSION = [];
            header('Location: ' . route_url('dang-nhap'));
            exit;
        }

        if (!isset($_SESSION['admin_accounts_csrf']) || !is_string($_SESSION['admin_accounts_csrf'])) {
            $_SESSION['admin_accounts_csrf'] = bin2hex(random_bytes(32));
        }
        $csrfToken = $_SESSION['admin_accounts_csrf'];

        if ($slug === 'admin-quan-ly-danh-gia') {
            require_once APP_PATH . '/data/admin_evaluations.php';
            $evaluationRepo = new AdminEvaluationsRepository($pdo);
            if (isset($_GET['format']) && $_GET['format'] === 'json') {
                header('Content-Type: application/json; charset=utf-8');
                $reportId = isset($_GET['detail']) && is_string($_GET['detail']) ? trim($_GET['detail']) : '';
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $reportId)) {
                    http_response_code(400); echo json_encode(['ok'=>false,'message'=>'Mã hồ sơ không hợp lệ.'], JSON_UNESCAPED_UNICODE); exit;
                }
                $detail = $evaluationRepo->detail($reportId);
                if (!$detail) { http_response_code(404); echo json_encode(['ok'=>false,'message'=>'Không tìm thấy hồ sơ đánh giá.'], JSON_UNESCAPED_UNICODE); exit; }
                echo json_encode(['ok'=>true,'data'=>$detail], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
            }
            $filters = ['q'=>trim((string)($_GET['q']??'')), 'period'=>trim((string)($_GET['period']??'')), 'status'=>trim((string)($_GET['status']??''))];
            $periods = $evaluationRepo->periods();
            if ($filters['period'] !== '' && !in_array($filters['period'], array_column($periods,'MA_DOT'), true)) $filters['period']='';
            if (!in_array($filters['status'], ['','completed','waiting_lecturer'], true)) $filters['status']='';
            $stats = $evaluationRepo->stats(); $perPage=10;
            $total = $evaluationRepo->list($filters,1,1)['total'];
            $totalPages=max(1,(int)ceil($total/$perPage));
            $pageNumber=min(max(1,(int)($_GET['p']??1)),$totalPages);
            $rows=$evaluationRepo->list($filters,$pageNumber,$perPage)['rows'];
            $page=['slug'=>$slug,'title'=>'Quản lý đánh giá','breadcrumb_current'=>'Quản lý đánh giá','group'=>'Quản lý thực tập'];
            ob_start(); include_template(APP_PATH.'/view/admin/admin_evaluations.php',compact('filters','periods','stats','total','totalPages','pageNumber','perPage','rows')); $content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content')); exit;
        }

        if (in_array($slug, ['admin-trung-tam-thong-bao','admin-thong-bao-loi-he-thong'], true)) {
            require_once APP_PATH . '/data/admin_notifications.php';
            $noticeRepo = new AdminNotificationsRepository($pdo);
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                try {
                    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    if ($slug !== 'admin-trung-tam-thong-bao' || ($_POST['action'] ?? '') !== 'send_notice') throw new DomainException('Thao tác không được hỗ trợ.');
                    $sent = $noticeRepo->send(
                        (string)($_POST['recipient_group'] ?? ''),
                        (string)($_POST['notice_type'] ?? ''),
                        (string)($_POST['title'] ?? ''),
                        (string)($_POST['body'] ?? '')
                    );
                    $_SESSION['admin_notice_flash'] = ['type'=>'success','message'=>'Đã lưu thành công '.$sent.' thông báo vào cơ sở dữ liệu.'];
                } catch (Throwable $e) {
                    error_log('Admin notification center error: '.$e->getMessage());
                    $_SESSION['admin_notice_flash'] = ['type'=>'error','message'=>$e instanceof DomainException ? $e->getMessage() : 'Không thể gửi thông báo. Vui lòng kiểm tra cấu hình cơ sở dữ liệu.'];
                }
                header('Location: '.route_url($slug)); exit;
            }
            $flash = $_SESSION['admin_notice_flash'] ?? []; unset($_SESSION['admin_notice_flash']);
            if ($slug === 'admin-trung-tam-thong-bao') {
                $query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
                $type = isset($_GET['type']) && is_string($_GET['type']) ? trim($_GET['type']) : '';
                $categories = $noticeRepo->categories();
                if ($type !== '' && !in_array($type, $categories, true)) $type = '';
                $listing = $noticeRepo->listing($query,$type,max(1,(int)($_GET['p']??1)),15);
                $summary = $noticeRepo->summary();
                $detailId = isset($_GET['detail']) && is_string($_GET['detail']) ? trim($_GET['detail']) : '';
                $detail = $detailId !== '' ? $noticeRepo->find($detailId) : null;
                $quickGroup = isset($_GET['to']) && in_array($_GET['to'],['SINH_VIEN','GIANG_VIEN','DOANH_NGHIEP'],true) ? $_GET['to'] : 'SINH_VIEN';
                $page=['slug'=>$slug,'title'=>'Quản lý thông báo','breadcrumb_current'=>'Quản lý thông báo','group'=>'Thống kê & hệ thống'];
                ob_start(); include_template(APP_PATH.'/view/admin/notification_center.php',compact('csrfToken','flash','query','type','categories','listing','summary','detail','quickGroup')); $content=(string)ob_get_clean();
            } else {
                $alerts=$noticeRepo->alerts(); $systemNotices=$noticeRepo->systemNotices();
                $page=['slug'=>$slug,'title'=>'Thông báo lỗi hệ thống','breadcrumb_current'=>'Thông báo lỗi hệ thống','group'=>'Thống kê & hệ thống'];
                ob_start(); include_template(APP_PATH.'/view/admin/system_error_alerts.php',compact('alerts','systemNotices')); $content=(string)ob_get_clean();
            }
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content')); exit;
        }
        require_once APP_PATH . '/data/admin_accounts.php';
        $accountRepository = new AdminAccountsRepository($pdo);

        // POST actions: all writes are protected by role guard, CSRF and PRG.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && in_array($slug, ['admin-tai-khoan','admin-tao-tai-khoan','admin-chi-tiet-tai-khoan','admin-phan-quyen-tai-khoan','admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau','admin-them-sinh-vien','admin-cap-nhat-sinh-vien','admin-chi-tiet-sinh-vien','admin-quan-ly-sinh-vien','admin-phan-cong-giang-vien','admin-quan-ly-doanh-nghiep','admin-chi-tiet-doanh-nghiep',], true)) {
            $submittedToken = (string)($_POST['csrf_token'] ?? '');
            if (!hash_equals($csrfToken, $submittedToken)) {
                if (in_array($slug, ['admin-quan-ly-doanh-nghiep','admin-chi-tiet-doanh-nghiep'], true)) $_SESSION['admin_enterprises_flash'] = ['type'=>'error','message'=>'Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại.'];
                else $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại.'];
                $redirectId = isset($_POST['account_id']) && is_string($_POST['account_id']) ? trim($_POST['account_id']) : (isset($_POST['student_id']) && is_string($_POST['student_id']) ? trim($_POST['student_id']) : (isset($_POST['enterprise_id']) && is_string($_POST['enterprise_id']) ? trim($_POST['enterprise_id']) : '')); 
                $redirectUrl = route_url($slug);
                if ($redirectId !== '' && in_array($slug, ['admin-chi-tiet-tai-khoan','admin-phan-quyen-tai-khoan','admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau','admin-cap-nhat-sinh-vien','admin-chi-tiet-sinh-vien','admin-chi-tiet-doanh-nghiep'], true)) $redirectUrl .= '&id=' . rawurlencode($redirectId);
                header('Location: ' . $redirectUrl); exit;
            }


            if ($slug === 'admin-phan-cong-giang-vien') {
                require_once APP_PATH . '/data/admin_lecturers.php';
                $lecturerRepo = new AdminLecturersRepository($pdo);
                $action = (string)($_POST['action'] ?? '');
                $periodId = trim((string)($_POST['period'] ?? ''));
                try {
                    if ($action === 'manual_assign') {
                        $lecturerId = trim((string)($_POST['lecturer'] ?? ''));
                        $ids = $_POST['registration_ids'] ?? [];
                        if (!is_array($ids)) throw new DomainException('Danh sách sinh viên không hợp lệ.');
                        $count = $lecturerRepo->assignManual($lecturerId, $periodId, $ids);
                        $_SESSION['admin_lecturers_flash'] = ['type'=>'success','message'=>'Đã phân công '.$count.' đăng ký thực tập thành công.'];
                    } elseif ($action === 'preview_auto') {
                        if ($periodId === '') throw new DomainException('Vui lòng chọn đợt thực tập.');
                        $_SESSION['admin_lecturers_preview'] = ['period'=>$periodId,'data'=>$lecturerRepo->autoAssign($periodId, false)];
                        $_SESSION['admin_lecturers_flash'] = ['type'=>'success','message'=>'Đã tạo đề xuất xem trước. Chưa có dữ liệu nào được ghi vào database.'];
                    } elseif ($action === 'confirm_auto') {
                        if ($periodId === '') throw new DomainException('Thiếu đợt thực tập.');
                        $result = $lecturerRepo->autoAssign($periodId, true);
                        $_SESSION['admin_lecturers_preview'] = null;
                        $_SESSION['admin_lecturers_flash'] = ['type'=>'success','message'=>'Đã phân công tự động '.$result['assigned_count'].' sinh viên.'];
                    } else {
                        throw new DomainException('Thao tác không hợp lệ.');
                    }
                } catch (Throwable $e) {
                    error_log('Admin lecturer assignment error: '.$e->getMessage());
                    $_SESSION['admin_lecturers_flash'] = ['type'=>'error','message'=>$e instanceof DomainException ? $e->getMessage() : 'Không thể hoàn tất phân công. Dữ liệu đã được hoàn tác nếu có lỗi.'];
                }
                header('Location: '.route_url('admin-phan-cong-giang-vien').($periodId!==''?'&period='.rawurlencode($periodId):'').'&mode='.($action==='preview_auto'||$action==='confirm_auto'?'auto':'manual')); exit;
            }

            if (in_array($slug, ['admin-them-sinh-vien','admin-cap-nhat-sinh-vien','admin-chi-tiet-sinh-vien','admin-quan-ly-sinh-vien'], true)) {
                require_once APP_PATH . '/data/admin_students.php';
                $studentRepo = new AdminStudentsRepository($pdo);
                $action = (string)($_POST['action'] ?? '');
                $id = trim((string)($_POST['student_id'] ?? ''));
                if ($action === 'save_student' && in_array($slug,['admin-them-sinh-vien','admin-cap-nhat-sinh-vien'],true)) {
                    $d=[
                      'MA_SV'=>trim((string)($_POST['MA_SV']??'')), 'HO_TEN'=>trim((string)($_POST['HO_TEN']??'')),
                      'NGAY_SINH'=>trim((string)($_POST['NGAY_SINH']??'')), 'GIOI_TINH'=>trim((string)($_POST['GIOI_TINH']??'')),
                      'MA_NGANH'=>trim((string)($_POST['MA_NGANH']??'')), 'LOP'=>trim((string)($_POST['LOP']??'')),
                      'KHOA_HOC'=>trim((string)($_POST['KHOA_HOC']??'')), 'EMAIL'=>trim((string)($_POST['EMAIL']??'')),
                      'SDT'=>trim((string)($_POST['SDT']??'')), 'DIA_CHI'=>trim((string)($_POST['DIA_CHI']??'')),
                    ];
                    $errors=[];
                    foreach(['MA_SV','HO_TEN','NGAY_SINH','GIOI_TINH','MA_NGANH','LOP','KHOA_HOC','EMAIL','SDT'] as $field) if($d[$field]==='') $errors[]='Vui lòng nhập đầy đủ các trường bắt buộc.';
                    if(!filter_var($d['EMAIL'],FILTER_VALIDATE_EMAIL)) $errors[]='Email không đúng định dạng.';
                    if(!preg_match('/^[0-9+(). -]{8,20}$/',$d['SDT'])) $errors[]='Số điện thoại không hợp lệ.';
                    if(strlen($d['HO_TEN'])>100 || strlen($d['LOP'])>30 || strlen($d['KHOA_HOC'])>30 || strlen($d['SDT'])>20 || strlen($d['EMAIL'])>150 || strlen($d['DIA_CHI'])>255) $errors[]='Một hoặc nhiều trường vượt quá độ dài cho phép.';
                    if(!in_array($d['GIOI_TINH'],['Nam','Nữ','Khác'],true)) $errors[]='Giới tính không hợp lệ.';
                    if($d['MA_SV']!=='' && !preg_match('/^[A-Za-z0-9_-]{1,20}$/',$d['MA_SV'])) $errors[]='Mã sinh viên chỉ được gồm chữ, số, gạch ngang hoặc gạch dưới (tối đa 20 ký tự).';
                    $dt=DateTime::createFromFormat('Y-m-d',$d['NGAY_SINH']);
                    if(!$dt || $dt->format('Y-m-d')!==$d['NGAY_SINH'] || $d['NGAY_SINH']>date('Y-m-d')) $errors[]='Ngày sinh không hợp lệ.';
                    $majorIds=array_column($studentRepo->majors(),'MA_NGANH');
                    if(!in_array($d['MA_NGANH'],$majorIds,true)) $errors[]='Ngành đào tạo không tồn tại.';
                    if($studentRepo->hasDuplicate('MA_SV',$d['MA_SV'],$slug==='admin-cap-nhat-sinh-vien'?$id:'')) $errors[]='Mã sinh viên đã tồn tại.';
                    if($studentRepo->hasDuplicate('EMAIL',$d['EMAIL'],$slug==='admin-cap-nhat-sinh-vien'?$id:'')) $errors[]='Email đã được sử dụng bởi sinh viên khác.';
                    if($slug==='admin-cap-nhat-sinh-vien' && (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$id) || !$studentRepo->find($id))) $errors[]='Không tìm thấy hồ sơ sinh viên cần cập nhật.';
                    if($slug==='admin-them-sinh-vien' && $studentRepo->usernameExists($d['MA_SV'])) $errors[]='Mã sinh viên đã được dùng làm tên đăng nhập.';
                    if($errors){
                        $_SESSION['admin_students_errors']=$errors; $_SESSION['admin_students_old']=$d;
                        $go=route_url($slug); if($slug==='admin-cap-nhat-sinh-vien') $go.='&id='.rawurlencode($id);
                        header('Location: '.$go); exit;
                    }
                    try {
                        if($slug==='admin-them-sinh-vien'){
                            // Generate a one-time random credential; only its hash is persisted.
                            $initialPassword=rtrim(strtr(base64_encode(random_bytes(12)),'+/','-_'),'=');
                            $studentRepo->insert($d,$adminId,password_hash($initialPassword,PASSWORD_DEFAULT));
                            $_SESSION['admin_students_flash']=['type'=>'success','message'=>'Đã tạo hồ sơ sinh viên và tài khoản đăng nhập.','username'=>$d['MA_SV'],'initial_password'=>$initialPassword];
                            header('Location: '.route_url('admin-quan-ly-sinh-vien')); exit;
                        }
                        $studentRepo->update($id,$d);
                        $id=$d['MA_SV']; $_SESSION['admin_students_flash']=['type'=>'success','message'=>'Đã cập nhật hồ sơ sinh viên.'];
                    } catch(Throwable $e) {
                        error_log('Admin student save error: '.$e->getMessage());
                        $_SESSION['admin_students_errors']=['Không thể lưu hồ sơ. Có thể mã/email bị trùng hoặc dữ liệu đang được tham chiếu.'];
                        $_SESSION['admin_students_old']=$d;
                    }
                    header('Location: '.route_url($slug==='admin-them-sinh-vien'?'admin-quan-ly-sinh-vien':'admin-cap-nhat-sinh-vien').($slug==='admin-cap-nhat-sinh-vien'?'&id='.rawurlencode($id):'')); exit;
                }
                if($action==='delete_student' && $slug==='admin-quan-ly-sinh-vien'){
                    try { if(!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$id)) throw new DomainException('Mã sinh viên không hợp lệ.');
                        $studentRepo->delete($id); $_SESSION['admin_students_flash']=['type'=>'success','message'=>'Đã xóa hồ sơ sinh viên.'];
                    } catch(Throwable $e) { error_log('Admin student delete error: '.$e->getMessage()); $_SESSION['admin_students_flash']=['type'=>'error','message'=>'Không thể xóa sinh viên. Tài khoản hoặc dữ liệu thực tập liên quan có thể đang được tham chiếu; hệ thống không xóa dây chuyền.']; }
                    header('Location: '.route_url('admin-quan-ly-sinh-vien')); exit;
                }
            }

        if ($slug === 'admin-tao-tai-khoan') {
                $username = trim((string)($_POST['username'] ?? ''));
                $password = (string)($_POST['password'] ?? '');
                $role = (string)($_POST['role'] ?? '');
                $status = (string)($_POST['status'] ?? '');
                $errors = [];
                if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
                    $errors[] = 'Tên đăng nhập phải có 3–50 ký tự và chỉ gồm chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.';
                }
                $passwordLength = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
                if ($passwordLength < 8) $errors[] = 'Mật khẩu phải có ít nhất 8 ký tự.';
                if (!in_array($role, ['ADMIN','SINH_VIEN','GIANG_VIEN','DOANH_NGHIEP'], true)) $errors[] = 'Vui lòng chọn vai trò hợp lệ.';
                if (!in_array($status, ['HOAT_DONG','KHOA','CHO_KICH_HOAT'], true)) $errors[] = 'Trạng thái tài khoản không hợp lệ.';
                if (!$errors && $accountRepository->isUsernameExists($username)) $errors[] = 'Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.';

                if ($errors) {
                    $_SESSION['admin_accounts_create_errors'] = $errors;
                    $_SESSION['admin_accounts_create_old'] = ['username'=>$username,'role'=>$role,'status'=>$status];
                    header('Location: ' . route_url('admin-tao-tai-khoan')); exit;
                }

                try {
                    $pdo->beginTransaction();
                    $newId = $accountRepository->createAccount([
                        'created_by_admin' => $adminId,
                        'username' => $username,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'role' => $role,
                        'status' => $status,
                    ]);
                    $pdo->commit();
                    $_SESSION['admin_accounts_flash'] = [
                        'type'=>'success',
                        'message'=>"Đã tạo tài khoản {$username} ({$newId}). Tài khoản cần có hồ sơ tương ứng được liên kết trước khi có thể đăng nhập."
                    ];
                    header('Location: ' . route_url('admin-tai-khoan') . '&q=' . rawurlencode($newId)); exit;
                } catch (Throwable $error) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Admin create account error: ' . $error->getMessage());
                    $message = 'Không thể tạo tài khoản. Hãy kiểm tra dữ liệu và thử lại.';
                    try {
                        if ($accountRepository->isUsernameExists($username)) {
                            $message = 'Tên đăng nhập vừa được một phiên khác sử dụng. Vui lòng chọn tên khác.';
                        }
                    } catch (Throwable $lookupError) {
                        error_log('Admin username duplicate check error: ' . $lookupError->getMessage());
                    }
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>$message];
                    $_SESSION['admin_accounts_create_old'] = ['username'=>$username,'role'=>$role,'status'=>$status];
                    header('Location: ' . route_url('admin-tao-tai-khoan')); exit;
                }
            }

            if (($_POST['action'] ?? '') === 'update_role' && $slug === 'admin-phan-quyen-tai-khoan') {
                $targetId = trim((string)($_POST['account_id'] ?? ''));
                $newRole = (string)($_POST['new_role'] ?? '');
                $redirect = route_url('admin-phan-quyen-tai-khoan') . '&id=' . rawurlencode($targetId);
                $successRedirect = route_url('admin-chi-tiet-tai-khoan') . '&id=' . rawurlencode($targetId);
                try {
                    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $targetId)) {
                        throw new DomainException('Mã tài khoản không hợp lệ.');
                    }
                    if (!in_array($newRole, ['ADMIN','SINH_VIEN','GIANG_VIEN','DOANH_NGHIEP'], true)) {
                        throw new DomainException('Vai trò được chọn không hợp lệ.');
                    }
                    $pdo->beginTransaction();
                    $lockedTarget = $accountRepository->getAccountByIdForUpdate($targetId);
                    if (!$lockedTarget) throw new DomainException('Tài khoản không tồn tại.');
                    $currentRole = (string)$lockedTarget['VAI_TRO'];
                    if ($currentRole === $newRole) {
                        $pdo->commit();
                        $_SESSION['admin_accounts_flash'] = ['type'=>'info','message'=>'Vai trò tài khoản không thay đổi.'];
                        header('Location: ' . $successRedirect); exit;
                    }
                    if ($targetId === $accountId && $currentRole === 'ADMIN' && $newRole !== 'ADMIN') {
                        throw new DomainException('Bạn không thể tự hạ quyền tài khoản quản trị đang đăng nhập.');
                    }
                    if ($currentRole === 'ADMIN' && $lockedTarget['TRANG_THAI'] === 'HOAT_DONG' && $newRole !== 'ADMIN') {
                        $activeAdminIds = $accountRepository->activeAdminIdsForUpdate();
                        if (in_array($targetId, $activeAdminIds, true) && count($activeAdminIds) <= 1) {
                            throw new DomainException('Không thể hạ quyền quản trị viên cuối cùng đang hoạt động.');
                        }
                    }
                    $accountRepository->updateAccountRole($targetId, $newRole);
                    $pdo->commit();
                    $_SESSION['admin_accounts_flash'] = [
                        'type'=>'success',
                        'message'=>'Đã cập nhật vai trò tài khoản thành công.'
                    ];
                    $redirect = $successRedirect;
                } catch (DomainException $error) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>$error->getMessage()];
                } catch (Throwable $error) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Admin account role update error: ' . $error->getMessage());
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Không thể cập nhật vai trò tài khoản. Vui lòng thử lại.'];
                }
                header('Location: ' . $redirect); exit;
            }


            if ($slug === 'admin-khoa-mo-khoa-tai-khoan' && ($_POST['action'] ?? '') === 'toggle_status') {
                $targetId = trim((string)($_POST['account_id'] ?? ''));
                $targetUrl = route_url('admin-khoa-mo-khoa-tai-khoan') . '&id=' . rawurlencode($targetId);
                try {
                    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $targetId)) {
                        throw new DomainException('Mã tài khoản không hợp lệ.');
                    }
                    $pdo->beginTransaction();
                    $target = $accountRepository->getAccountByIdForUpdate($targetId);
                    if (!$target) throw new DomainException('Không tìm thấy tài khoản cần thao tác.');
                    $status = (string)$target['TRANG_THAI'];
                    if ($status === 'CHO_KICH_HOAT') {
                        throw new DomainException('Tài khoản đang chờ kích hoạt. Hãy xử lý theo quy trình kích hoạt hiện tại.');
                    }
                    if (!in_array($status, ['HOAT_DONG','KHOA'], true)) {
                        throw new DomainException('Trạng thái tài khoản không hợp lệ.');
                    }
                    if ($targetId === $accountId) {
                        throw new DomainException('Bạn không thể khóa tài khoản đang đăng nhập của chính mình.');
                    }
                    $newStatus = $status === 'HOAT_DONG' ? 'KHOA' : 'HOAT_DONG';
                    if ($status === 'HOAT_DONG' && $target['VAI_TRO'] === 'ADMIN') {
                        $activeAdminIds = $accountRepository->activeAdminIdsForUpdate();
                        if (in_array($targetId, $activeAdminIds, true) && count($activeAdminIds) <= 1) {
                            throw new DomainException('Không thể khóa quản trị viên cuối cùng đang hoạt động.');
                        }
                    }
                    $accountRepository->updateAccountStatus($targetId, $newStatus);
                    $pdo->commit();
                    $_SESSION['admin_accounts_flash'] = ['type'=>'success','message'=>'Trạng thái tài khoản đã được cập nhật thành công.'];
                } catch (DomainException $error) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>$error->getMessage()];
                } catch (Throwable $error) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Admin lock/unlock error: '.$error->getMessage());
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Không thể cập nhật trạng thái tài khoản. Vui lòng thử lại.'];
                }
                header('Location: '.$targetUrl); exit;
            }

            if ($slug === 'admin-dat-lai-mat-khau' && ($_POST['action'] ?? '') === 'reset_password') {
                $targetId = trim((string)($_POST['account_id'] ?? ''));
                $targetUrl = route_url('admin-dat-lai-mat-khau') . '&id=' . rawurlencode($targetId);
                $password = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
                $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
                try {
                    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $targetId)) {
                        throw new DomainException('Mã tài khoản không hợp lệ.');
                    }
                    if (strlen($password) < 8) throw new DomainException('Mật khẩu mới phải có ít nhất 8 ký tự.');
                    if ($password !== $confirm) throw new DomainException('Mật khẩu xác nhận không khớp với mật khẩu mới.');
                    if (!$accountRepository->getAccountById($targetId)) throw new DomainException('Không tìm thấy tài khoản cần đặt lại mật khẩu.');
                    $accountRepository->updateAccountPassword($targetId, password_hash($password, PASSWORD_DEFAULT));
                    $_SESSION['admin_accounts_flash'] = ['type'=>'success','message'=>'Đã đặt lại mật khẩu thành công.'];
                } catch (DomainException $error) {
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>$error->getMessage()];
                } catch (Throwable $error) {
                    error_log('Admin reset password error: '.$error->getMessage());
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Không thể đặt lại mật khẩu. Vui lòng thử lại.'];
                }
                header('Location: '.$targetUrl); exit;
            }

            if (($_POST['action'] ?? '') === 'toggle_status') {
                $targetId = trim((string)($_POST['account_id'] ?? ''));
                $newStatus = (string)($_POST['new_status'] ?? '');
                $target = $accountRepository->getAccountById($targetId);
                if (!$target) {
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Tài khoản không tồn tại hoặc đã bị thay đổi.'];
                } elseif ($targetId === $accountId) {
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Bạn không thể khóa tài khoản đang đăng nhập của chính mình.'];
                } elseif (!in_array($newStatus, ['HOAT_DONG','KHOA'], true) ||
                          !(($target['TRANG_THAI'] === 'HOAT_DONG' && $newStatus === 'KHOA') ||
                            ($target['TRANG_THAI'] === 'KHOA' && $newStatus === 'HOAT_DONG'))) {
                    $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Trạng thái yêu cầu không hợp lệ.'];
                } else {
                    try {
                        $pdo->beginTransaction();
                        if ($target['VAI_TRO'] === 'ADMIN' && $target['TRANG_THAI'] === 'HOAT_DONG') {
                            $activeAdminIds = $accountRepository->activeAdminIdsForUpdate();
                            if (in_array($targetId, $activeAdminIds, true) && count($activeAdminIds) <= 1) {
                                throw new DomainException('Không thể khóa quản trị viên cuối cùng đang hoạt động.');
                            }
                        }
                        $accountRepository->updateAccountStatus($targetId, $newStatus);
                        $pdo->commit();
                        $_SESSION['admin_accounts_flash'] = ['type'=>'success','message'=>$newStatus === 'KHOA' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.'];
                    } catch (DomainException $error) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>$error->getMessage()];
                    } catch (Throwable $error) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        error_log('Admin account status error: ' . $error->getMessage());
                        $_SESSION['admin_accounts_flash'] = ['type'=>'error','message'=>'Không thể cập nhật trạng thái tài khoản. Vui lòng thử lại.'];
                    }
                }
                $statusRedirect = $slug === 'admin-chi-tiet-tai-khoan'
                    ? route_url('admin-chi-tiet-tai-khoan') . '&id=' . rawurlencode($targetId)
                    : route_url('admin-tai-khoan');
                header('Location: ' . $statusRedirect); exit;
            }
            if (in_array($slug, ['admin-quan-ly-doanh-nghiep','admin-chi-tiet-doanh-nghiep'], true)) {
                require_once APP_PATH . '/data/admin_enterprises.php';
                $enterpriseRepo = new AdminEnterprisesRepository($pdo);
                $action = (string)($_POST['action'] ?? '');
                $enterpriseId = trim((string)($_POST['enterprise_id'] ?? ''));
                $backQuery = is_string($_POST['back_query'] ?? null) ? (string)$_POST['back_query'] : '';
                $redirect = route_url($slug === 'admin-chi-tiet-doanh-nghiep' ? 'admin-chi-tiet-doanh-nghiep' : 'admin-quan-ly-doanh-nghiep');
                if ($slug === 'admin-chi-tiet-doanh-nghiep' && $enterpriseId !== '') $redirect .= '&id=' . rawurlencode($enterpriseId);
                elseif ($backQuery !== '') $redirect .= '&' . ltrim($backQuery, '&?');
                try {
                    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $enterpriseId)) throw new DomainException('Mã doanh nghiệp không hợp lệ.');
                    if ($action === 'approve_enterprise') {
                        $enterpriseRepo->approve($enterpriseId);
                        $_SESSION['admin_enterprises_flash'] = ['type'=>'success','message'=>'Đã duyệt hồ sơ doanh nghiệp và kích hoạt tài khoản.'];
                    } elseif ($action === 'reject_enterprise') {
                        throw new DomainException('Database hiện không có trạng thái TỪ_CHỐI cho hồ sơ doanh nghiệp. KHOA là trạng thái khóa tài khoản, không thể dùng thay cho từ chối hồ sơ.');
                    } elseif ($action === 'delete_enterprise') {
                        $enterprise = $enterpriseRepo->find($enterpriseId);
                        if (!$enterprise) throw new DomainException('Không tìm thấy doanh nghiệp.');
                        if ($enterpriseRepo->linkedStudents($enterpriseId)) throw new DomainException('Không thể xóa vì doanh nghiệp đang có sinh viên liên kết.');
                        $blockers = $enterpriseRepo->deletionBlockers($enterpriseId);
                        if ($blockers) throw new DomainException('Không thể xóa vì còn dữ liệu liên quan: ' . implode(', ', $blockers) . '.');
                        throw new DomainException('Chưa thể xóa an toàn: doanh nghiệp đang liên kết 1-1 với tài khoản nhưng hệ thống chưa có quy tắc xóa tài khoản hoặc xóa mềm. Không tự ý để lại tài khoản mồ côi.');
                    } else {
                        throw new DomainException('Thao tác không hợp lệ.');
                    }
                } catch (Throwable $e) {
                    error_log('Admin enterprise action error: ' . $e->getMessage());
                    $_SESSION['admin_enterprises_flash'] = ['type'=>'error','message'=>$e instanceof DomainException ? $e->getMessage() : 'Không thể hoàn tất thao tác.'];
                }
                header('Location: ' . $redirect); exit;
            }
            http_response_code(400);
            exit('Yêu cầu không hợp lệ.');
        }


        if (in_array($slug, ['admin-khoa-mo-khoa-tai-khoan','admin-dat-lai-mat-khau'], true)) {
            $targetId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
            if ($targetId === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $targetId)) {
                http_response_code(404); exit('Mã tài khoản không hợp lệ.');
            }
            $accountDetail = $accountRepository->getAccountById($targetId);
            if (!$accountDetail) { http_response_code(404); exit('Không tìm thấy tài khoản cần thao tác.'); }
            $flash = $_SESSION['admin_accounts_flash'] ?? [];
            unset($_SESSION['admin_accounts_flash']);
            $roleLabels = ['ADMIN'=>'Admin','SINH_VIEN'=>'Sinh viên','GIANG_VIEN'=>'Giảng viên','DOANH_NGHIEP'=>'Doanh nghiệp'];
            if ($slug === 'admin-khoa-mo-khoa-tai-khoan') {
                $page = ['slug'=>$slug,'title'=>'Khóa / Mở khóa tài khoản','breadcrumb_current'=>'Khóa / Mở khóa tài khoản','group'=>'Quản trị tài khoản'];
                ob_start();
                include_template(APP_PATH . '/view/admin/account_lock_unlock.php', compact('admin','authUser','csrfToken','accountDetail','flash','roleLabels'));
            } else {
                $page = ['slug'=>$slug,'title'=>'Đặt lại mật khẩu','breadcrumb_current'=>'Đặt lại mật khẩu','group'=>'Quản trị tài khoản'];
                ob_start();
                include_template(APP_PATH . '/view/admin/reset_password.php', compact('admin','authUser','csrfToken','accountDetail','flash','roleLabels'));
            }
            $content = (string)ob_get_clean();
            include_template(APP_PATH . '/view/layout/master_admin.php', compact('page','admin','authUser','content'));
            exit;
        }

        if (in_array($slug, ['admin-chi-tiet-tai-khoan','admin-phan-quyen-tai-khoan'], true)) {
            $targetId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
            if ($targetId === '' && $slug === 'admin-phan-quyen-tai-khoan') {
                $accounts = $accountRepository->getAccounts([], 1, 100);
                $page = ['slug'=>$slug,'title'=>'Phân quyền tài khoản','breadcrumb_current'=>'Phân quyền tài khoản','group'=>'Quản trị tài khoản'];
                $roleLabels = ['ADMIN'=>'Admin','SINH_VIEN'=>'Sinh viên','GIANG_VIEN'=>'Giảng viên','DOANH_NGHIEP'=>'Doanh nghiệp'];
                ob_start();
                include_template(APP_PATH . '/view/admin/account_role.php', compact(
                    'admin','authUser','csrfToken','accounts','roleLabels'
                ));
                $content = (string)ob_get_clean();
                include_template(APP_PATH . '/view/layout/master_admin.php', compact('page','admin','authUser','content'));
                exit;
            }
            if ($targetId === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $targetId)) {
                http_response_code(404);
                exit('Mã tài khoản không hợp lệ.');
            }
            $accountDetail = $accountRepository->getAccountById($targetId);
            if (!$accountDetail) {
                http_response_code(404);
                exit('Không tìm thấy tài khoản được yêu cầu.');
            }
            $flash = $_SESSION['admin_accounts_flash'] ?? [];
            unset($_SESSION['admin_accounts_flash']);
            $roleLabels = ['ADMIN'=>'Admin','SINH_VIEN'=>'Sinh viên','GIANG_VIEN'=>'Giảng viên','DOANH_NGHIEP'=>'Doanh nghiệp'];
            $statusLabels = ['HOAT_DONG'=>'Hoạt động','KHOA'=>'Đã khóa','CHO_KICH_HOAT'=>'Chờ kích hoạt'];
            $linkedProfile = $accountRepository->hasLinkedProfile($targetId);
            if ($slug === 'admin-chi-tiet-tai-khoan') {
                $page = ['slug'=>$slug,'title'=>'Chi tiết tài khoản','breadcrumb_current'=>'Chi tiết tài khoản','group'=>'Quản trị tài khoản'];
                ob_start();
                include_template(APP_PATH . '/view/admin/account_detail.php', compact(
                    'admin','authUser','csrfToken','accountDetail','flash','roleLabels','statusLabels'
                ));
                $content = (string)ob_get_clean();
            } else {
                $page = ['slug'=>$slug,'title'=>'Phân quyền tài khoản','breadcrumb_current'=>'Phân quyền tài khoản','group'=>'Quản trị tài khoản'];
                ob_start();
                include_template(APP_PATH . '/view/admin/account_role.php', compact(
                    'admin','authUser','csrfToken','accountDetail','flash','roleLabels','linkedProfile'
                ));
                $content = (string)ob_get_clean();
            }
            include_template(APP_PATH . '/view/layout/master_admin.php', compact('page','admin','authUser','content'));
            exit;
        }


        if (in_array($slug, ['admin-quan-ly-doanh-nghiep','admin-chi-tiet-doanh-nghiep'], true)) {
            require_once APP_PATH . '/data/admin_enterprises.php';
            $enterpriseRepo = new AdminEnterprisesRepository($pdo);
            $enterpriseFlash = $_SESSION['admin_enterprises_flash'] ?? []; unset($_SESSION['admin_enterprises_flash']);
            $statusOptions = $enterpriseRepo->statuses();
            if ($slug === 'admin-chi-tiet-doanh-nghiep') {
                $enterpriseId = trim((string)($_GET['id'] ?? ''));
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $enterpriseId)) { http_response_code(404); exit('Mã doanh nghiệp không hợp lệ.'); }
                $enterprise = $enterpriseRepo->find($enterpriseId);
                if (!$enterprise) { http_response_code(404); exit('Không tìm thấy doanh nghiệp.'); }
                $recruitmentPosts = $enterpriseRepo->recruitment($enterpriseId);
                $linkedStudents = $enterpriseRepo->linkedStudents($enterpriseId);
                $page = ['slug'=>$slug,'title'=>'Chi tiết doanh nghiệp','breadcrumb_current'=>'Chi tiết doanh nghiệp','group'=>'Quản lý doanh nghiệp'];
                ob_start(); include_template(APP_PATH.'/view/admin/enterprise_detail.php', compact('enterprise','recruitmentPosts','linkedStudents','enterpriseFlash','csrfToken','statusOptions')); $content=(string)ob_get_clean();
            } elseif ($slug === 'admin-theo-doi-tiep-nhan') {
                $acceptanceSummary=$monitorRepo->acceptanceSummary();
                $acceptancePeriods=$monitorRepo->acceptanceByPeriod();
                $acceptanceRows=$monitorRepo->acceptanceRows(4);
                $page=['slug'=>$slug,'title'=>'Theo dõi tiếp nhận thực tập','breadcrumb_current'=>'Theo dõi tiếp nhận','group'=>'Quản lý thực tập'];
                ob_start(); include_template(APP_PATH.'/view/admin/acceptance_tracking.php',compact('acceptanceSummary','acceptancePeriods','acceptanceRows','monitorFlash','csrfToken')); $content=(string)ob_get_clean();
            } else {
                $filters=['q'=>trim((string)($_GET['q']??'')),'sector'=>trim((string)($_GET['sector']??'')),'status'=>trim((string)($_GET['status']??''))];
                if (!array_key_exists($filters['status'], array_merge([''=> ''], $statusOptions))) $filters['status']='';
                $sectors=$enterpriseRepo->sectors(); if ($filters['sector']!=='' && !in_array($filters['sector'],$sectors,true)) $filters['sector']='';
                $perPage=10; $totalEnterprises=$enterpriseRepo->count($filters); $totalPages=max(1,(int)ceil($totalEnterprises/$perPage));
                $pageNumber=min(max(1,(int)($_GET['p']??1)),$totalPages); $enterprises=$enterpriseRepo->listing($filters,$pageNumber,$perPage); $pendingCount=$enterpriseRepo->pendingCount();
                $page=['slug'=>$slug,'title'=>'Quản lý doanh nghiệp','breadcrumb_current'=>'Quản lý doanh nghiệp','group'=>'Quản lý doanh nghiệp'];
                ob_start(); include_template(APP_PATH.'/view/admin/enterprises.php', compact('filters','sectors','statusOptions','enterprises','totalEnterprises','totalPages','pageNumber','perPage','pendingCount','enterpriseFlash','csrfToken')); $content=(string)ob_get_clean();
            }
            include_template(APP_PATH . '/view/layout/master_admin.php', compact('page','admin','authUser','content')); exit;
        }


        if ($slug === 'admin-xet-duyet-doanh-nghiep') {
            require_once APP_PATH . '/data/admin_enterprises.php';
            $repo = new AdminEnterprisesRepository($pdo);
            $id = trim((string)($_GET['id'] ?? $_POST['enterprise_id'] ?? ''));
            if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $id)) { http_response_code(404); exit('Mã doanh nghiệp không hợp lệ.'); }
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                try {
                    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    if (($_POST['action'] ?? '') !== 'approve_enterprise') throw new DomainException('Thao tác không hợp lệ.');
                    $repo->approve($id);
                    $_SESSION['admin_enterprises_flash']=['type'=>'success','message'=>'Đã duyệt hồ sơ và kích hoạt tài khoản doanh nghiệp.'];
                } catch(Throwable $e) {
                    error_log('Enterprise approval page error: '.$e->getMessage());
                    $_SESSION['admin_enterprises_flash']=['type'=>'error','message'=>$e instanceof DomainException?$e->getMessage():'Không thể xử lý hồ sơ lúc này.'];
                }
                header('Location: '.route_url('admin-xet-duyet-doanh-nghiep').'&id='.rawurlencode($id)); exit;
            }
            $enterprise=$repo->find($id);
            if(!$enterprise){http_response_code(404);exit('Không tìm thấy doanh nghiệp.');}
            $enterpriseFlash=$_SESSION['admin_enterprises_flash']??[];unset($_SESSION['admin_enterprises_flash']);
            $page=['slug'=>$slug,'title'=>'Xét duyệt đăng ký doanh nghiệp','breadcrumb_current'=>'Xét duyệt doanh nghiệp','group'=>'Quản lý doanh nghiệp'];
            ob_start();include_template(APP_PATH.'/view/admin/enterprise_registration_approval.php',compact('enterprise','enterpriseFlash','csrfToken'));$content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content'));exit;
        }

        if ($slug === 'admin-quan-ly-nam-hoc') {
            require_once APP_PATH . '/data/admin_academic_years.php';
            $academicYearRepo = new AdminAcademicYearsRepository($pdo);
            $academicYearFlash = $_SESSION['admin_academic_year_flash'] ?? [];
            unset($_SESSION['admin_academic_year_flash']);

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $action = (string) ($_POST['action'] ?? '');
                try {
                    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
                        throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    }
                    $yearId = trim((string) ($_POST['year_id'] ?? ''));
                    $data = [
                        'id' => $yearId,
                        'name' => trim((string) ($_POST['name'] ?? '')),
                        'start' => trim((string) ($_POST['start'] ?? '')),
                        'end' => trim((string) ($_POST['end'] ?? '')),
                        'status' => trim((string) ($_POST['status'] ?? '')),
                    ];

                    if ($action === 'create_academic_year') {
                        $academicYearRepo->create($data);
                        $_SESSION['admin_academic_year_flash'] = ['type' => 'success', 'message' => 'Đã tạo năm học mới.'];
                    } elseif ($action === 'update_academic_year') {
                        $academicYearRepo->update($yearId, $data);
                        $_SESSION['admin_academic_year_flash'] = ['type' => 'success', 'message' => 'Đã cập nhật năm học.'];
                    } elseif ($action === 'delete_academic_year') {
                        $academicYearRepo->delete($yearId);
                        $_SESSION['admin_academic_year_flash'] = ['type' => 'success', 'message' => 'Đã xóa năm học.'];
                    } else {
                        throw new DomainException('Thao tác không hợp lệ.');
                    }
                } catch (Throwable $exception) {
                    error_log('Admin academic year error: ' . $exception->getMessage());
                    $_SESSION['admin_academic_year_flash'] = [
                        'type' => 'error',
                        'message' => $exception instanceof DomainException ? $exception->getMessage() : 'Không thể lưu năm học. Vui lòng thử lại.',
                    ];
                }
                header('Location: ' . route_url('admin-quan-ly-nam-hoc'));
                exit;
            }

            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'status' => trim((string) ($_GET['status'] ?? '')),
            ];
            if (!in_array($filters['status'], $academicYearRepo->statuses(), true)) {
                $filters['status'] = '';
            }
            $years = $academicYearRepo->listing($filters['q'], $filters['status']);
            $editingId = trim((string) ($_GET['id'] ?? ''));
            $editing = $editingId !== '' ? $academicYearRepo->find($editingId) : null;
            $suggestedId = $academicYearRepo->nextId();
            $page = ['slug' => $slug, 'title' => 'Quản lý năm học', 'breadcrumb_current' => 'Quản lý năm học', 'group' => 'Quản lý đào tạo'];
            ob_start();
            include_template(APP_PATH . '/view/admin/academic_years.php', compact('years', 'editing', 'suggestedId', 'filters', 'academicYearFlash', 'csrfToken'));
            $content = (string) ob_get_clean();
            include_template(APP_PATH . '/view/layout/master_admin.php', compact('page', 'admin', 'authUser', 'content'));
            exit;
        }

        if (in_array($slug, ['admin-quan-ly-dot-thuc-tap','admin-tao-dot-thuc-tap','admin-chi-tiet-dot-thuc-tap'], true)) {
            require_once APP_PATH . '/data/admin_internship_periods.php';
            $repo = new AdminInternshipPeriodsRepository($pdo);
            $periodId = trim((string)($_GET['id'] ?? $_POST['period_id'] ?? ''));
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $action = (string)($_POST['action'] ?? '');
                try {
                    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
                        throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    }
                    $data = [
                        'id' => trim((string)($_POST['period_id'] ?? '')),
                        'name' => trim((string)($_POST['name'] ?? '')),
                        'year' => trim((string)($_POST['year'] ?? '')),
                        'term' => trim((string)($_POST['term'] ?? '')),
                        'start' => trim((string)($_POST['start'] ?? '')),
                        'end' => trim((string)($_POST['end'] ?? '')),
                        'status' => trim((string)($_POST['status'] ?? '')),
                    ];
                    if ($action === 'create_period') {
                        if ($data['id'] === '') $data['id'] = $repo->nextId();
                        $repo->create($data, $adminId);
                        $_SESSION['admin_period_flash'] = ['type'=>'success','message'=>'Đã tạo đợt thực tập mới ('.$data['id'].').'];
                        header('Location: '.route_url('admin-chi-tiet-dot-thuc-tap').'&id='.rawurlencode($data['id'])); exit;
                    }
                    if ($action === 'update_period') {
                        $pdo->beginTransaction();
                        try {
                            $repo->update($data['id'], $data);
                            $requirementUpdates = $_POST['requirements'] ?? [];
                            if (is_array($requirementUpdates)) {
                                foreach ($requirementUpdates as $requirementId => $content) {
                                    if (!is_string($requirementId) || !is_string($content)) continue;
                                    if (trim($content) === '') throw new DomainException('Nội dung yêu cầu thực tập không được để trống.');
                                    $repo->updateRequirement($data['id'], $requirementId, trim($content));
                                }
                            }
                            $pdo->commit();
                        } catch (Throwable $e) {
                            if ($pdo->inTransaction()) $pdo->rollBack();
                            throw $e;
                        }
                        $_SESSION['admin_period_flash'] = ['type'=>'success','message'=>'Đã cập nhật thông tin đợt thực tập.'];
                        header('Location: '.route_url('admin-chi-tiet-dot-thuc-tap').'&id='.rawurlencode($data['id'])); exit;
                    }
                    throw new DomainException('Thao tác không hợp lệ.');
                } catch (Throwable $e) {
                    error_log('Admin internship period error: '.$e->getMessage());
                    $_SESSION['admin_period_flash'] = ['type'=>'error','message'=>$e instanceof DomainException ? $e->getMessage() : 'Không thể lưu đợt thực tập. Vui lòng thử lại.'];
                    $target = $action === 'create_period' ? route_url('admin-tao-dot-thuc-tap') : route_url('admin-chi-tiet-dot-thuc-tap').'&id='.rawurlencode($periodId);
                    header('Location: '.$target); exit;
                }
            }
            $years = $repo->years($slug === 'admin-tao-dot-thuc-tap');
            $termValues = $repo->terms();
            $terms = array_combine($termValues, $termValues) ?: [];
            $validStatuses = ['SAP_MO','DANG_MO','DANG_DIEN_RA','DA_KET_THUC'];
            $periodFlash = $_SESSION['admin_period_flash'] ?? [];
            unset($_SESSION['admin_period_flash']);
            if ($slug === 'admin-tao-dot-thuc-tap') {
                $page = ['slug'=>$slug,'title'=>'Tạo đợt thực tập mới','breadcrumb_current'=>'Tạo đợt mới','group'=>'Quản lý đợt thực tập'];
                $suggestedPeriodId = $repo->nextId();
                ob_start();
                include_template(APP_PATH.'/view/admin/internship_period_create.php', compact('years','terms','validStatuses','periodFlash','csrfToken','suggestedPeriodId'));
                $content = (string)ob_get_clean();
                include_template(APP_PATH.'/view/layout/master_admin.php', compact('page','admin','authUser','content')); exit;
            }
            if ($slug === 'admin-chi-tiet-dot-thuc-tap') {
                $selectedPeriod = $periodId !== '' ? $repo->find($periodId) : null;
                if (!$selectedPeriod) { http_response_code(404); exit('Không tìm thấy đợt thực tập.'); }
                $requirements = $repo->requirements($periodId);
                $registrationCount = $repo->registrationCount($periodId);
                $page = ['slug'=>$slug,'title'=>'Chi tiết và cập nhật đợt thực tập','breadcrumb_current'=>'Chi tiết đợt thực tập','group'=>'Quản lý đợt thực tập'];
                ob_start();
                include_template(APP_PATH.'/view/admin/internship_period_detail.php', compact('selectedPeriod','years','terms','validStatuses','requirements','registrationCount','periodFlash','csrfToken'));
                $content = (string)ob_get_clean();
                include_template(APP_PATH.'/view/layout/master_admin.php', compact('page','admin','authUser','content')); exit;
            }
            $filters = ['q'=>trim((string)($_GET['q']??'')),'year'=>trim((string)($_GET['year']??'')),'term'=>trim((string)($_GET['term']??'')),'status'=>trim((string)($_GET['status']??''))];
            $allYears = $repo->years();
            $validYears = array_column($allYears,'MA_NAM_HOC');
            if ($filters['year']!=='' && !in_array($filters['year'],$validYears,true)) $filters['year']='';
            if (!array_key_exists($filters['term'],$terms)) $filters['term']='';
            if (!in_array($filters['status'],$validStatuses,true)) $filters['status']='';
            $perPage=10; $totalPeriods=$repo->count($filters); $totalPages=max(1,(int)ceil($totalPeriods/$perPage));
            $pageNumber=min(max(1,(int)($_GET['p']??1)),$totalPages);
            $periodRows=$repo->listing($filters,$pageNumber,$perPage);
            $page=['slug'=>$slug,'title'=>'Quản lý đợt thực tập','breadcrumb_current'=>'Quản lý đợt thực tập','group'=>'Quản lý đợt thực tập'];
            ob_start();
            include_template(APP_PATH.'/view/admin/internship_periods.php', compact('filters','allYears','terms','periodRows','totalPeriods','totalPages','pageNumber','perPage','periodFlash'));
            $content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content')); exit;
        }


        if (in_array($slug, ['admin-dieu-khien-dang-ky','admin-giam-sat-don-dang-ky','admin-chi-tiet-don-dang-ky','admin-theo-doi-tiep-nhan'], true)) {
            require_once APP_PATH . '/data/admin_registration_monitoring.php';
            $monitorRepo = new AdminRegistrationMonitoringRepository($pdo);
            $monitorFlash = $_SESSION['admin_registration_flash'] ?? [];
            unset($_SESSION['admin_registration_flash']);
            $periodId = trim((string)($_GET['id'] ?? $_POST['period_id'] ?? ''));
            $registrationId = trim((string)($_GET['id'] ?? $_POST['registration_id'] ?? ''));
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                try {
                    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    $action = (string)($_POST['action'] ?? '');
                    if ($slug === 'admin-dieu-khien-dang-ky') {
                        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$periodId)) throw new DomainException('Mã đợt thực tập không hợp lệ.');
                        if ($action === 'close_period') { $monitorRepo->changePeriodRegistration($periodId,'SAP_MO'); $_SESSION['admin_registration_flash']=['type'=>'success','message'=>'Đã đóng đăng ký. Các đơn cũ được giữ nguyên.']; }
                        elseif ($action === 'open_period') { $monitorRepo->changePeriodRegistration($periodId,'DANG_MO'); $_SESSION['admin_registration_flash']=['type'=>'success','message'=>'Đã mở đăng ký cho đợt thực tập.']; }
                        elseif ($action === 'extend_deadlines') { $changed=$monitorRepo->extendJobDeadlines($periodId,is_array($_POST['deadlines']??null)?$_POST['deadlines']:[]); $_SESSION['admin_registration_flash']=['type'=>'success','message'=>'Đã cập nhật hạn nộp cho '.$changed.' tin tuyển dụng.']; }
                        else throw new DomainException('Thao tác không hợp lệ.');
                        header('Location: '.route_url('admin-dieu-khien-dang-ky').'&id='.rawurlencode($periodId)); exit;
                    }
                    if ($slug === 'admin-theo-doi-tiep-nhan' && $action === 'notify_student') {
                        $studentCode=trim((string)($_POST['student_code']??''));
                        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$studentCode)) throw new DomainException('Mã sinh viên không hợp lệ.');
                        $monitorRepo->notifyStudent($studentCode,(string)($_POST['notice_title']??''),(string)($_POST['notice_content']??''));
                        $_SESSION['admin_registration_flash']=['type'=>'success','message'=>'Đã lưu thông báo vào hệ thống cho sinh viên '.$studentCode.'.'];
                        header('Location: '.route_url('admin-theo-doi-tiep-nhan')); exit;
                    }
                    if ($action !== 'decide') throw new DomainException('Thao tác không hợp lệ.');
                    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$registrationId)) throw new DomainException('Mã đơn đăng ký không hợp lệ.');
                    $decision=(string)($_POST['decision']??'');
                    $monitorRepo->decide($registrationId,$decision);
                    $_SESSION['admin_registration_flash']=['type'=>'success','message'=>$decision==='DA_DUYET'?'Đã duyệt đơn đăng ký.':'Đã từ chối đơn đăng ký.'];
                } catch(Throwable $e) {
                    error_log('Admin registration monitoring error: '.$e->getMessage());
                    $_SESSION['admin_registration_flash']=['type'=>'error','message'=>$e instanceof DomainException?$e->getMessage():'Không thể hoàn tất thao tác. Vui lòng thử lại.'];
                }
                $back = $slug==='admin-chi-tiet-don-dang-ky' ? route_url('admin-chi-tiet-don-dang-ky').'&id='.rawurlencode($registrationId) : route_url('admin-giam-sat-don-dang-ky');
                header('Location: '.$back); exit;
            }
            if ($slug === 'admin-dieu-khien-dang-ky') {
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$periodId)) { http_response_code(404); exit('Mã đợt thực tập không hợp lệ.'); }
                $period=$monitorRepo->period($periodId); if(!$period){http_response_code(404);exit('Không tìm thấy đợt thực tập.');}
                $applicationCount=$monitorRepo->periodApplicationsCount($periodId); $jobs=$monitorRepo->periodJobs($periodId);
                $page=['slug'=>$slug,'title'=>'Mở / Đóng / Gia hạn đăng ký','breadcrumb_current'=>'Điều khiển đăng ký','group'=>'Quản lý đợt thực tập'];
                ob_start(); include_template(APP_PATH.'/view/admin/registration_control.php',compact('period','applicationCount','jobs','monitorFlash','csrfToken')); $content=(string)ob_get_clean();
            } elseif ($slug === 'admin-chi-tiet-don-dang-ky') {
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$registrationId)) { http_response_code(404); exit('Mã đơn đăng ký không hợp lệ.'); }
                $application=$monitorRepo->findApplication($registrationId); if(!$application){http_response_code(404);exit('Không tìm thấy đơn đăng ký.');}
                $statusLabels=['CHO_DUYET'=>'Chờ duyệt','DA_DUYET'=>'Đã duyệt','TU_CHOI'=>'Từ chối','DA_PHONG_VAN'=>'Đã phỏng vấn','DA_TIEP_NHAN'=>'Đã tiếp nhận','DANG_THUC_TAP'=>'Đang thực tập','HOAN_THANH'=>'Hoàn thành'];
                $page=['slug'=>$slug,'title'=>'Chi tiết đơn đăng ký','breadcrumb_current'=>'Chi tiết đơn đăng ký','group'=>'Giám sát đơn đăng ký'];
                ob_start(); include_template(APP_PATH.'/view/admin/registration_detail.php',compact('application','statusLabels','monitorFlash','csrfToken')); $content=(string)ob_get_clean();
            } elseif ($slug === 'admin-theo-doi-tiep-nhan') {
                $acceptanceSummary=$monitorRepo->acceptanceSummary();
                $acceptancePeriods=$monitorRepo->acceptanceByPeriod();
                $acceptanceRows=$monitorRepo->acceptanceRows(4);
                $page=['slug'=>$slug,'title'=>'Theo dõi tiếp nhận thực tập','breadcrumb_current'=>'Theo dõi tiếp nhận','group'=>'Quản lý thực tập'];
                ob_start(); include_template(APP_PATH.'/view/admin/acceptance_tracking.php',compact('acceptanceSummary','acceptancePeriods','acceptanceRows','monitorFlash','csrfToken')); $content=(string)ob_get_clean();
            } else {
                $filters=['q'=>trim((string)($_GET['q']??'')),'period'=>trim((string)($_GET['period']??'')),'status'=>trim((string)($_GET['status']??'')),'major'=>trim((string)($_GET['major']??'')),'from'=>trim((string)($_GET['from']??'')),'to'=>trim((string)($_GET['to']??''))];
                $periods=$monitorRepo->periods(); $majors=$monitorRepo->majors(); $statuses=$monitorRepo->statuses();
                if($filters['period']!=='' && !in_array($filters['period'],array_column($periods,'MA_DOT'),true))$filters['period']='';
                if($filters['major']!=='' && !in_array($filters['major'],array_column($majors,'MA_NGANH'),true))$filters['major']='';
                if($filters['status']!=='' && !in_array($filters['status'],$statuses,true))$filters['status']='';
                foreach(['from','to'] as $key) { if($filters[$key]!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$filters[$key]) || !checkdate((int)substr($filters[$key],5,2),(int)substr($filters[$key],8,2),(int)substr($filters[$key],0,4))))$filters[$key]=''; }
                if($filters['from']!=='' && $filters['to']!=='' && $filters['to']<$filters['from']) { $filters['from']=''; $filters['to']=''; }
                $perPage=10; $total=$monitorRepo->countApplications($filters); $totalPages=max(1,(int)ceil($total/$perPage)); $pageNumber=min(max(1,(int)($_GET['p']??1)),$totalPages);
                $rows=$monitorRepo->applications($filters,$pageNumber,$perPage);
                $page=['slug'=>$slug,'title'=>'Giám sát đơn đăng ký thực tập','breadcrumb_current'=>'Giám sát đơn đăng ký','group'=>'Giám sát đơn đăng ký'];
                ob_start(); include_template(APP_PATH.'/view/admin/admin_registrations.php',compact('filters','periods','majors','statuses','total','totalPages','pageNumber','perPage','rows','monitorFlash','csrfToken')); $content=(string)ob_get_clean();
            }
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content')); exit;
        }

        if (in_array($slug, ['admin-sinh-vien-theo-dot','admin-giam-sat-bao-cao','admin-chi-tiet-bao-cao','admin-thong-ke-toan-he-thong','admin-xem-tep-bao-cao'], true)) {
            require_once APP_PATH . '/data/admin_students_reports.php';
            $reportRepo = new AdminStudentsReportsRepository($pdo);
            if ($slug === 'admin-xem-tep-bao-cao') {
                $reportId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
                $mode = isset($_GET['mode']) && is_string($_GET['mode']) ? $_GET['mode'] : 'download';
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $reportId) || !in_array($mode, ['preview','download'], true)) { http_response_code(404); exit('Yêu cầu tệp không hợp lệ.'); }
                $fileRow = $reportRepo->reportDetail($reportId);
                if (!$fileRow || empty($fileRow['FILE_DINH_KEM'])) { http_response_code(404); exit('Không tìm thấy tệp báo cáo.'); }
                $absolute = $reportRepo->resolveReportFile($fileRow);
                if ($absolute === '') { http_response_code(404); exit('Tệp báo cáo không tồn tại hoặc không hợp lệ.'); }
                $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
                if (!in_array($ext, ['pdf','docx'], true)) { http_response_code(415); exit('Định dạng tệp không được hỗ trợ.'); }
                $name = 'Bao-cao-'.preg_replace('/[^A-Za-z0-9_-]/','',$reportId).'.'.$ext;
                header('X-Content-Type-Options: nosniff');
                header('Content-Type: '.($ext==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
                header('Content-Length: '.(string)filesize($absolute));
                header('Content-Disposition: '.($mode==='preview' && $ext==='pdf'?'inline':'attachment').'; filename="'.$name.'"');
                readfile($absolute); exit;
            } elseif ($slug === 'admin-thong-ke-toan-he-thong') {
                require_once APP_PATH . '/data/admin_analytics.php';
                $analyticsRepo = new AdminAnalyticsRepository($pdo);
                $options = $analyticsRepo->filters();
                $filters = ['year'=>trim((string)($_GET['year']??'')), 'period'=>trim((string)($_GET['period']??'')), 'semester'=>trim((string)($_GET['semester']??'')), 'major'=>trim((string)($_GET['major']??'')), 'from'=>trim((string)($_GET['from']??'')), 'to'=>trim((string)($_GET['to']??''))];
                if ($filters['year']!=='' && !in_array($filters['year'],array_column($options['years'],'MA_NAM_HOC'),true)) $filters['year']='';
                if ($filters['period']!=='' && !in_array($filters['period'],array_column($options['periods'],'MA_DOT'),true)) $filters['period']='';
                if ($filters['major']!=='' && !in_array($filters['major'],array_column($options['majors'],'MA_NGANH'),true)) $filters['major']='';
                if ($filters['semester']!=='' && !in_array($filters['semester'],$options['semesters'],true)) $filters['semester']='';
                foreach (['from','to'] as $key) { if ($filters[$key]!=='' && (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$filters[$key]) || !checkdate((int)substr($filters[$key],5,2),(int)substr($filters[$key],8,2),(int)substr($filters[$key],0,4)))) $filters[$key]=''; }
                if ($filters['from']!=='' && $filters['to']!=='' && $filters['to']<$filters['from']) { $filters['from']=''; $filters['to']=''; }
                $data = $analyticsRepo->dashboard($filters);
                $page=['slug'=>$slug,'title'=>'Thống kê toàn hệ thống','breadcrumb_current'=>'Thống kê toàn hệ thống','group'=>'Tổng quan'];
                ob_start(); include_template(APP_PATH.'/view/admin/admin_analytics.php',compact('filters','options','data')); $content=(string)ob_get_clean();
            } elseif ($slug === 'admin-sinh-vien-theo-dot') {
                $filters = ['period'=>trim((string)($_GET['period']??'')), 'year'=>trim((string)($_GET['year']??'')), 'major'=>trim((string)($_GET['major']??'')), 'status'=>trim((string)($_GET['status']??''))];
                $periods=$reportRepo->periods(); $years=$reportRepo->years(); $majors=$reportRepo->majors();
                if ($filters['period']!=='' && !in_array($filters['period'],array_column($periods,'MA_DOT'),true)) $filters['period']='';
                if ($filters['year']!=='' && !in_array($filters['year'],array_column($years,'MA_NAM_HOC'),true)) $filters['year']='';
                if ($filters['major']!=='' && !in_array($filters['major'],array_column($majors,'MA_NGANH'),true)) $filters['major']='';
                $validStudentStatuses=['CHO_DUYET','DA_DUYET','TU_CHOI','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH'];
                if ($filters['status']!=='' && !in_array($filters['status'],$validStudentStatuses,true)) $filters['status']='';
                $perPage=10; $total=$reportRepo->students($filters,1,1)['total']; $totalPages=max(1,(int)ceil($total/$perPage));
                $pageNumber=min(max(1,(int)($_GET['p']??1)),$totalPages); $result=$reportRepo->students($filters,$pageNumber,$perPage); $rows=$result['rows'];
                $page=['slug'=>$slug,'title'=>'Sinh viên theo đợt thực tập','breadcrumb_current'=>'Sinh viên theo đợt','group'=>'Giám sát đăng ký'];
                ob_start(); include_template(APP_PATH.'/view/admin/students_by_period.php',compact('filters','periods','years','majors','total','totalPages','pageNumber','perPage','rows')); $content=(string)ob_get_clean();
            } elseif ($slug === 'admin-chi-tiet-bao-cao') {
                $reportId=trim((string)($_GET['id']??''));
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$reportId)) { http_response_code(404); exit('Mã báo cáo không hợp lệ.'); }
                $report=$reportRepo->reportDetail($reportId); if (!$report) { http_response_code(404); exit('Không tìm thấy báo cáo.'); }
                $reportFileAvailable = $reportRepo->resolveReportFile($report) !== '';
                $page=['slug'=>$slug,'title'=>'Chi tiết báo cáo thực tập','breadcrumb_current'=>'Chi tiết báo cáo','group'=>'Giám sát báo cáo'];
                ob_start(); include_template(APP_PATH.'/view/admin/report_detail.php',compact('report','reportFileAvailable')); $content=(string)ob_get_clean();
            } else {
                $filters=['q'=>trim((string)($_GET['q']??'')),'period'=>trim((string)($_GET['period']??'')),'status'=>trim((string)($_GET['status']??'')),'major'=>trim((string)($_GET['major']??'')),'from'=>trim((string)($_GET['from']??'')),'to'=>trim((string)($_GET['to']??''))];
                $periods=$reportRepo->periods(); $majors=$reportRepo->majors();
                if ($filters['period']!=='' && !in_array($filters['period'],array_column($periods,'MA_DOT'),true)) $filters['period']='';
                if ($filters['major']!=='' && !in_array($filters['major'],array_column($majors,'MA_NGANH'),true)) $filters['major']='';
                if ($filters['status']!=='' && !in_array($filters['status'],['submitted','missing','evaluated'],true)) $filters['status']='';
                foreach (['from','to'] as $key) { if ($filters[$key]!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$filters[$key]) || !checkdate((int)substr($filters[$key],5,2),(int)substr($filters[$key],8,2),(int)substr($filters[$key],0,4)))) $filters[$key]=''; }
                if ($filters['from']!=='' && $filters['to']!=='' && $filters['to']<$filters['from']) { $filters['from']=''; $filters['to']=''; }
                $stats=$reportRepo->reportStats(); $perPage=10; $result=$reportRepo->reports($filters,1,1); $total=$result['total']; $totalPages=max(1,(int)ceil($total/$perPage));
                $pageNumber=min(max(1,(int)($_GET['p']??1)),$totalPages); $rows=$reportRepo->reports($filters,$pageNumber,$perPage)['rows'];
                $page=['slug'=>$slug,'title'=>'Giám sát báo cáo','breadcrumb_current'=>'Giám sát báo cáo','group'=>'Giám sát báo cáo'];
                ob_start(); include_template(APP_PATH.'/view/admin/admin_reports.php',compact('filters','periods','majors','stats','total','totalPages','pageNumber','perPage','rows')); $content=(string)ob_get_clean();
            }
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content')); exit;
        }

        if (in_array($slug, ['admin-quan-ly-giang-vien','admin-phan-cong-giang-vien','admin-sinh-vien-giang-vien','admin-chi-tiet-giang-vien'], true)) {
            require_once APP_PATH . '/data/admin_lecturers.php';
            $lecturerRepo = new AdminLecturersRepository($pdo);
            $flash = $_SESSION['admin_lecturers_flash'] ?? []; unset($_SESSION['admin_lecturers_flash']);
            if ($slug === 'admin-chi-tiet-giang-vien') {
                $lecturerId=trim((string)($_GET['id']??''));
                $lecturer=$lecturerRepo->findLecturer($lecturerId);
                if (!$lecturer) { http_response_code(404); exit('Không tìm thấy giảng viên.'); }
                $assignedStudents=$lecturerRepo->studentsByLecturer($lecturerId);
                $studentCount=$lecturerRepo->lecturerStudentCount($lecturerId);
                $page=['slug'=>$slug,'title'=>'Chi tiết giảng viên','breadcrumb_current'=>'Chi tiết giảng viên','group'=>'Quản lý đào tạo'];
                ob_start(); include_template(APP_PATH.'/view/admin/lecturer_detail.php',compact('lecturer','assignedStudents','studentCount')); $content=(string)ob_get_clean();
            } elseif ($slug === 'admin-quan-ly-giang-vien') {
                $filters = ['q'=>trim((string)($_GET['q']??'')), 'degree'=>trim((string)($_GET['degree']??'')), 'assignment'=>trim((string)($_GET['assignment']??''))];
                if (!in_array($filters['assignment'], ['', 'assigned', 'unassigned'], true)) $filters['assignment']='';
                $perPage=10; $pageNumber=max(1,(int)($_GET['p']??1));
                $result=$lecturerRepo->list($filters,$pageNumber,$perPage);
                $total=$result['total']; $totalPages=max(1,(int)ceil($total/$perPage)); $pageNumber=min($pageNumber,$totalPages);
                if ($pageNumber !== max(1,(int)($_GET['p']??1))) $result=$lecturerRepo->list($filters,$pageNumber,$perPage);
                $lecturers=$result['rows']; $degrees=$lecturerRepo->degrees();
                $page=['slug'=>$slug,'title'=>'Quản lý giảng viên','breadcrumb_current'=>'Quản lý giảng viên','group'=>'Quản lý đào tạo'];
                ob_start(); include_template(APP_PATH.'/view/admin/lecturers.php',compact('filters','perPage','pageNumber','total','totalPages','lecturers','degrees','flash')); $content=(string)ob_get_clean();
            } else {
                $periods=$lecturerRepo->periods(); $lecturers=$lecturerRepo->lecturers();
                $period=trim((string)($_GET['period']??'')); $selectedLecturer=trim((string)($_GET['lecturer']??'')); $activeMode=(($_GET['mode']??'')==='auto'?'auto':'manual');
                $registrations=$period!==''?$lecturerRepo->studentsForPeriod($period):[];
                $autoPreview=null;
                $savedPreview=$_SESSION['admin_lecturers_preview']??null;
                if (is_array($savedPreview) && ($savedPreview['period']??'')===$period) $autoPreview=$savedPreview['data']??null;
                if ($slug==='admin-sinh-vien-giang-vien') {
                    $lecturerId=trim((string)($_GET['id']??''));
                    if (!$lecturerRepo->lecturerExists($lecturerId)) { http_response_code(404); exit('Không tìm thấy giảng viên.'); }
                    $assignedStudents=$lecturerRepo->studentsByLecturer($lecturerId);
                    $lecturerLabel='';
                    foreach($lecturers as $l) if($l['MA_GV']===$lecturerId) $lecturerLabel=$l['HO_TEN'];
                    $page=['slug'=>$slug,'title'=>'Sinh viên giảng viên phụ trách','breadcrumb_current'=>'Sinh viên phụ trách','group'=>'Quản lý đào tạo'];
                    ob_start(); ?>
                    <section class="al-page"><header class="al-heading"><div><div class="al-crumb">TRANG CHỦ / QUẢN LÝ GIẢNG VIÊN</div><h1>Sinh viên giảng viên phụ trách</h1><p><?=e($lecturerLabel)?> · <?=e($lecturerId)?></p></div><a class="al-btn al-light" href="<?=e(route_url('admin-quan-ly-giang-vien'))?>">← Quay lại</a></header><div class="al-table-card"><div class="al-table-head"><b>Danh sách sinh viên phụ trách</b><span><?=count($assignedStudents)?> đăng ký thực tập</span></div><div class="al-overflow"><table class="al-table"><thead><tr><th>Mã SV</th><th>Họ tên</th><th>Đợt thực tập</th><th>Ngày đăng ký</th><th>Trạng thái</th></tr></thead><tbody><?php foreach($assignedStudents as $r):?><tr><td><?=e($r['MA_SV'])?></td><td><?=e($r['HO_TEN'])?></td><td><?=e($r['TEN_DOT'])?></td><td><?=e($r['NGAY_DANG_KY'])?></td><td><?=e($r['TRANG_THAI'])?></td></tr><?php endforeach;?><?php if(!$assignedStudents):?><tr><td colspan="5" class="al-empty">Giảng viên chưa được phân công sinh viên.</td></tr><?php endif;?></tbody></table></div></div></section>
                    <?php $content=(string)ob_get_clean();
                } else {
                    $page=['slug'=>$slug,'title'=>'Phân công giảng viên','breadcrumb_current'=>'Phân công giảng viên','group'=>'Quản lý đào tạo'];
                    ob_start(); include_template(APP_PATH.'/view/admin/lecturer_assignment.php',compact('periods','lecturers','period','selectedLecturer','registrations','autoPreview','flash','csrfToken','activeMode')); $content=(string)ob_get_clean();
                }
            }
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content')); exit;
        }

        if (in_array($slug,['admin-quan-ly-sinh-vien','admin-them-sinh-vien','admin-chi-tiet-sinh-vien','admin-cap-nhat-sinh-vien'],true)) {
            require_once APP_PATH . '/data/admin_students.php';
            $studentRepo=new AdminStudentsRepository($pdo);
            $flash=$_SESSION['admin_students_flash']??[]; unset($_SESSION['admin_students_flash']);
            $errors=$_SESSION['admin_students_errors']??[]; $old=$_SESSION['admin_students_old']??[]; unset($_SESSION['admin_students_errors'],$_SESSION['admin_students_old']);
            $options=$studentRepo->filterOptions();
            if($slug==='admin-quan-ly-sinh-vien'){
                $filters=['q'=>trim((string)($_GET['q']??'')),'major'=>trim((string)($_GET['major']??'')),'class'=>trim((string)($_GET['class']??'')),'course'=>trim((string)($_GET['course']??''))];
                $perPage=10; $totalStudents=$studentRepo->count($filters); $totalPages=max(1,(int)ceil($totalStudents/$perPage));
                $pageNumber=min(max(1,(int)($_GET['p']??1)),$totalPages); $students=$studentRepo->listing($filters,$pageNumber,$perPage);
                $page=['slug'=>$slug,'title'=>'Quản lý sinh viên','breadcrumb_current'=>'Quản lý sinh viên','group'=>'Quản lý đào tạo'];
                ob_start(); include_template(APP_PATH.'/view/admin/students.php',compact('admin','authUser','csrfToken','filters','options','students','totalStudents','totalPages','pageNumber','perPage','flash')); $content=(string)ob_get_clean();
            } else {
                $student=null;
                if(in_array($slug,['admin-chi-tiet-sinh-vien','admin-cap-nhat-sinh-vien'],true)){
                    $student=$studentRepo->find(trim((string)($_GET['id']??'')));
                    if(!$student){http_response_code(404);exit('Không tìm thấy sinh viên.');}
                }
                $editing=$slug==='admin-cap-nhat-sinh-vien';
                if ($slug==='admin-chi-tiet-sinh-vien') {
                    $academic=$studentRepo->detailAcademic((string)$student['MA_SV']);
                    $registrations=$studentRepo->registrations((string)$student['MA_SV']);
                    $progress=$studentRepo->internshipProgress((string)$student['MA_SV']);
                    $page=['slug'=>$slug,'title'=>'Chi tiết sinh viên','breadcrumb_current'=>'Chi tiết sinh viên','group'=>'Quản lý đào tạo'];
                    ob_start(); include_template(APP_PATH.'/view/admin/student_detail.php',compact('admin','authUser','csrfToken','student','academic','registrations','progress','flash','page')); $content=(string)ob_get_clean();
                } else {
                    $page=['slug'=>$slug,'title'=>$editing?'Cập nhật sinh viên':'Thêm sinh viên mới','breadcrumb_current'=>$editing?'Cập nhật sinh viên':'Thêm sinh viên mới','group'=>'Quản lý đào tạo'];
                    ob_start(); include_template(APP_PATH.'/view/admin/student_form.php',compact('admin','authUser','csrfToken','options','student','editing','errors','old','flash','page')); $content=(string)ob_get_clean();
                }
            }
            include_template(APP_PATH.'/view/layout/master_admin.php',compact('page','admin','authUser','content')); exit;
        }

        if ($slug === 'admin-tong-quan') {
            require_once APP_PATH . '/data/admin_dashboard.php';
            $repository = new AdminDashboardRepository($pdo);
            $summary = $repository->summary();
            $registrationStatuses = $repository->registrationStatus();
            $registrationCounts = $repository->registrationCountsByStatus();
            $periodStats = $repository->registrationsByPeriod();
            $reportStats = $repository->reportStatus();
            $recentRegistrations = $repository->recentRegistrations(8);
            $companyData = $repository->companyAccounts();
            $activities = $repository->upcomingActivities();
            $page = ['slug'=>'admin-tong-quan','title'=>'Dashboard','breadcrumb_current'=>'Dashboard','group'=>'Tổng quan'];
            ob_start();
            include_template(APP_PATH . '/view/admin/dashboard.php', compact(
                'admin','authUser','summary','registrationStatuses','registrationCounts',
                'periodStats','reportStats','recentRegistrations','companyData','activities'
            ));
            $content = (string)ob_get_clean();
            include_template(APP_PATH . '/view/layout/master_admin.php', compact('page','admin','authUser','content'));
            exit;
        }

        if ($slug === 'admin-tao-tai-khoan') {
            $errors = $_SESSION['admin_accounts_create_errors'] ?? [];
            $old = $_SESSION['admin_accounts_create_old'] ?? ['status'=>'HOAT_DONG'];
            unset($_SESSION['admin_accounts_create_errors'], $_SESSION['admin_accounts_create_old']);
            $page = ['slug'=>$slug,'title'=>'Tạo tài khoản mới','breadcrumb_current'=>'Tạo tài khoản mới','group'=>'Quản trị tài khoản'];
            ob_start();
            include_template(APP_PATH . '/view/admin/create_account.php', compact('admin','authUser','csrfToken','errors','old'));
            $content = (string)ob_get_clean();
            include_template(APP_PATH . '/view/layout/master_admin.php', compact('page','admin','authUser','content'));
            exit;
        }

        $filters = [
            'q' => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
            'role' => isset($_GET['role']) && is_string($_GET['role']) ? $_GET['role'] : '',
            'status' => isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '',
            'date' => isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : '',
        ];
        if (!in_array($filters['role'], ['', 'ADMIN','SINH_VIEN','GIANG_VIEN','DOANH_NGHIEP'], true)) $filters['role'] = '';
        if (!in_array($filters['status'], ['', 'HOAT_DONG','KHOA','CHO_KICH_HOAT'], true)) $filters['status'] = '';
        if ($filters['date'] !== '') {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $filters['date'], $dateParts) ||
                !checkdate((int)($dateParts[2] ?? 0), (int)($dateParts[3] ?? 0), (int)($dateParts[1] ?? 0))) {
                $filters['date'] = '';
            }
        }
        $perPage = 10;
        $totalAccounts = $accountRepository->countAccounts($filters);
        $totalPages = max(1, (int)ceil($totalAccounts / $perPage));
        $pageNumber = isset($_GET['p']) && is_scalar($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
        $pageNumber = min($pageNumber, $totalPages);
        $accounts = $accountRepository->getAccounts($filters, $pageNumber, $perPage);
        $flash = $_SESSION['admin_accounts_flash'] ?? [];
        unset($_SESSION['admin_accounts_flash']);
        $page = ['slug'=>'admin-tai-khoan','title'=>'Quản lý tài khoản','breadcrumb_current'=>'Quản lý tài khoản','group'=>'Quản trị tài khoản'];
        ob_start();
        include_template(APP_PATH . '/view/admin/accounts.php', compact(
            'admin','authUser','csrfToken','filters','accounts','totalAccounts','totalPages',
            'pageNumber','perPage','flash'
        ));
        $content = (string)ob_get_clean();
        include_template(APP_PATH . '/view/layout/master_admin.php', compact('page','admin','authUser','content'));
        exit;
    } catch (Throwable $error) {
        error_log('Admin module error: ' . $error->getMessage());
        http_response_code(500);
        exit('Không thể tải chức năng quản trị lúc này. Vui lòng thử lại sau.');
    }
}

// Phân hệ doanh nghiệp: chỉ mở các route tuyển dụng đã được triển khai.
if (($authUser['vai_tro'] ?? '') === 'DOANH_NGHIEP') {
    $companyId = is_string($authUser['ma_dn'] ?? null) ? trim($authUser['ma_dn']) : '';
    if ($companyId === '' || !is_string($authUser['ma_tk'] ?? null)) {
        unset($_SESSION['auth_user']);
        header('Location: ' . route_url('dang-nhap')); exit;
    }
    if (!in_array($slug, ['dn-tong-quan','dn-tin-tuyen-dung','dn-tao-tin-tuyen-dung','dn-chi-tiet-tin','dn-chinh-sua-tin','dn-ho-so-ung-tuyen','dn-chi-tiet-ho-so-ung-tuyen','dn-xem-cv','dn-tai-cv','dn-lich-phong-van','dn-tao-lich-phong-van','dn-chi-tiet-lich-phong-van','dn-chi-tiet-thuc-tap-sinh','dn-theo-doi-thuc-tap','dn-bao-cao-thuc-tap','dn-danh-gia-thuc-tap','dn-xem-bao-cao-thuc-tap','dn-thong-ke-tuyen-dung','dn-thong-ke-thuc-tap-sinh','dn-thong-bao','dn-cai-dat-tai-khoan'], true)) {
        http_response_code(404); exit('Không tìm thấy trang doanh nghiệp.');
    }
    try {
        $pdo = require APP_PATH . '/config/database.php';
        require_once APP_PATH . '/data/enterprise_recruitment.php';
        require_once APP_PATH . '/data/enterprise_applications.php';
        require_once APP_PATH . '/data/enterprise_interviews.php';
        require_once APP_PATH . '/data/enterprise_internship.php';
        require_once APP_PATH . '/data/enterprise_statistics.php';
        require_once APP_PATH . '/data/enterprise_account.php';
        $accountRepository = new EnterpriseAccountRepository($pdo);
        $repository = new EnterpriseRecruitmentRepository($pdo);
        $applicationRepository = new EnterpriseApplicationsRepository($pdo);
        $interviewRepository = new EnterpriseInterviewsRepository($pdo);
        $internshipRepository = new EnterpriseInternshipRepository($pdo);
        $statisticsRepository = new EnterpriseStatisticsRepository($pdo);
        $companyStmt=$pdo->prepare("SELECT TEN_DN FROM DOANH_NGHIEP WHERE MA_DN=:id AND MA_TK=:account");
        $companyStmt->execute(['id'=>$companyId,'account'=>$authUser['ma_tk']]);
        $companyName=$companyStmt->fetchColumn();
        if (!is_string($companyName)) { http_response_code(403); exit('Tài khoản doanh nghiệp không hợp lệ.'); }
        $demo=['company_name'=>$companyName];
        $topNotifications = $accountRepository->notifications($companyId, '', 1, 5);
        $demo['notifications'] = array_map(static function (array $notice): array {
            $type = (string) ($notice['LOAI_TB'] ?? '');
            $tone = str_contains(strtolower($type), 'canh') || str_contains(strtolower($type), 'loi') ? 'warning' : 'info';
            $icon = str_contains(strtolower($type), 'phong') ? 'event'
                : (str_contains(strtolower($type), 'tuyen') ? 'work' : 'notifications');
            return [
                'title' => (string) ($notice['TIEU_DE'] ?? 'Thông báo mới'),
                'meta' => !empty($notice['NGAY_GUI']) ? date('d/m/Y H:i', strtotime((string) $notice['NGAY_GUI'])) : 'Thông báo hệ thống',
                'icon' => $icon,
                'tone' => $tone,
                'unread' => false,
            ];
        }, $topNotifications['items']);
        $demo['badges'] = ['notifications' => 0];
        if (!isset($_SESSION['enterprise_recruitment_csrf']) || !is_string($_SESSION['enterprise_recruitment_csrf'])) {
            $_SESSION['enterprise_recruitment_csrf']=bin2hex(random_bytes(32));
        }
        
        $csrf=$_SESSION['enterprise_recruitment_csrf'];

        // Tổng quan doanh nghiệp: sử dụng dữ liệu thật và repository dùng chung.
        if ($slug === 'dn-tong-quan') {
            $dashboard = $statisticsRepository->dashboard($companyId);
            $page = ['slug'=>$slug,'title'=>'Tổng quan doanh nghiệp','group'=>'Tổng quan'];
            ob_start();
            include_template(APP_PATH.'/view/enterprise/dashboard.php', compact('dashboard','demo'));
            $content = (string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php', compact('page','demo','content'));
            exit;
        }


        // Trung tâm thông báo: THONG_BAO hiện không lưu trạng thái đã đọc.
        if ($slug === 'dn-thong-bao') {
            $types = $accountRepository->notificationTypes($companyId);
            $selectedType = isset($_GET['type']) && is_string($_GET['type']) ? trim($_GET['type']) : '';
            if ($selectedType !== '' && !in_array($selectedType, $types, true)) $selectedType = '';
            $pageNumber = isset($_GET['p']) && is_scalar($_GET['p']) ? max(1, min(100000, (int)$_GET['p'])) : 1;
            $listing = $accountRepository->notifications($companyId, $selectedType, $pageNumber, 10);
            $page = ['slug'=>$slug, 'title'=>'Trung tâm thông báo', 'group'=>'Hệ thống'];
            ob_start();
            include_template(APP_PATH.'/view/enterprise/notifications.php', compact('types','selectedType','listing'));
            $content = (string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php', compact('page','demo','content'));
            exit;
        }

        if ($slug === 'dn-cai-dat-tai-khoan') {
            $account = $accountRepository->account((string)$authUser['ma_tk'], $companyId);
            if (!$account) { http_response_code(403); exit('Không tìm thấy tài khoản doanh nghiệp hợp lệ.'); }
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
                if (!hash_equals($csrf, $token)) { http_response_code(403); exit('Yêu cầu không hợp lệ (CSRF).'); }
                $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
                $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
                $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
                try {
                    $accountRepository->changePassword((string)$authUser['ma_tk'], $companyId, $current, $new, $confirm);
                    $_SESSION['enterprise_account_flash'] = ['type'=>'success','message'=>'Đã cập nhật mật khẩu thành công.'];
                } catch (DomainException $e) {
                    $_SESSION['enterprise_account_flash'] = ['type'=>'error','message'=>$e->getMessage()];
                } catch (Throwable $e) {
                    error_log('Enterprise account password update: '.$e->getMessage());
                    $_SESSION['enterprise_account_flash'] = ['type'=>'error','message'=>'Không thể cập nhật mật khẩu. Vui lòng thử lại sau.'];
                }
                header('Location: '.route_url('dn-cai-dat-tai-khoan')); exit;
            }
            $flash = $_SESSION['enterprise_account_flash'] ?? ['type'=>'','message'=>''];
            unset($_SESSION['enterprise_account_flash']);
            $page = ['slug'=>$slug, 'title'=>'Cài đặt tài khoản', 'group'=>'Hệ thống'];
            ob_start();
            include_template(APP_PATH.'/view/enterprise/account_settings.php', compact('account','csrf') + [
                'csrfToken'=>$csrf, 'flashType'=>$flash['type'] ?? '', 'flashMessage'=>$flash['message'] ?? ''
            ]);
            $content = (string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php', compact('page','demo','content'));
            exit;
        }

        // Dashboard thống kê tuyển dụng và thực tập sinh, giới hạn theo doanh nghiệp đăng nhập.
        if ($slug === 'dn-thong-ke-tuyen-dung') {
            $options = $statisticsRepository->options($companyId);
            $filters = ['year'=>'','period'=>'','post'=>'','position'=>'','from'=>'','to'=>''];
            foreach ($filters as $key=>$unused) if (isset($_GET[$key]) && is_string($_GET[$key])) $filters[$key]=trim($_GET[$key]);
            $allowed = [
                'year'=>array_column($options['years'],'MA_NAM_HOC'),
                'period'=>array_column($options['periods'],'MA_DOT'),
                'post'=>array_column($options['posts'],'MA_TIN'),
                'position'=>array_column($options['positions'],'MA_VI_TRI')
            ];
            foreach($allowed as $key=>$values) if($filters[$key]!==''&&!in_array($filters[$key],$values,true)) $filters[$key]='';
            $validDate=static function(string $v):bool{$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v;};
            foreach(['from','to'] as $key) if($filters[$key]!==''&&!$validDate($filters[$key])) $filters[$key]='';
            if($filters['from']!==''&&$filters['to']!==''&&$filters['from']>$filters['to']){$filters['from']='';$filters['to']='';}
            $data=$statisticsRepository->recruitment($companyId,$filters);
            $page=['slug'=>$slug,'title'=>'Thống kê tuyển dụng','group'=>'Thống kê'];
            ob_start(); include_template(APP_PATH.'/view/enterprise/recruitment_statistics.php',compact('data','options','filters'));
            $content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content')); exit;
        }
        if ($slug === 'dn-thong-ke-thuc-tap-sinh') {
            $options=$statisticsRepository->internOptions($companyId);
            $filters=['period'=>'','status'=>'','q'=>''];
            foreach($filters as $key=>$unused) if(isset($_GET[$key])&&is_string($_GET[$key])) $filters[$key]=trim($_GET[$key]);
            if($filters['period']!==''&&!in_array($filters['period'],array_column($options,'MA_DOT'),true))$filters['period']='';
            if(!in_array($filters['status'],['DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH'],true))$filters['status']='';
            if(strlen($filters['q'])>240)$filters['q']=substr($filters['q'],0,240);
            $data=$statisticsRepository->interns($companyId,$filters);
            $page=['slug'=>$slug,'title'=>'Thống kê thực tập sinh','group'=>'Thống kê'];
            ob_start(); include_template(APP_PATH.'/view/enterprise/intern_statistics.php',compact('data','options','filters'));
            $content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content')); exit;
        }

        // Báo cáo và đánh giá: quyền sở hữu được xác minh qua DK -> TIN -> DOANH_NGHIEP.
        if ($slug === 'dn-bao-cao-thuc-tap') {
            $reportId = isset($_GET['ma_bc']) && is_string($_GET['ma_bc']) ? trim($_GET['ma_bc']) : '';
            if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $reportId)) {
                http_response_code(404); exit('Không tìm thấy báo cáo.');
            }
            $report = $internshipRepository->reportDetail($companyId, $reportId);
            if (!$report) { http_response_code(404); exit('Không tìm thấy báo cáo hoặc bạn không có quyền truy cập.'); }
            $evaluations = $internshipRepository->evaluationsForReport($companyId, $reportId);
            $page = ['slug'=>$slug, 'title'=>'Báo cáo thực tập sinh', 'group'=>'Quản lý thực tập'];
            ob_start();
            include_template(APP_PATH . '/view/enterprise/intern_report.php', compact('report','evaluations'));
            $content = (string)ob_get_clean();
            include_template(APP_PATH . '/view/layout/master_enterprise.php', compact('page','demo','content'));
            exit;
        }

        if ($slug === 'dn-danh-gia-thuc-tap') {
            $reportId = isset($_GET['ma_bc']) && is_string($_GET['ma_bc']) ? trim($_GET['ma_bc']) : '';
            $report = null;
            $evaluations = [];
            if ($reportId !== '') {
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $reportId)) {
                    http_response_code(404); exit('Không tìm thấy báo cáo.');
                }
                $report = $internshipRepository->reportDetail($companyId, $reportId);
                if (!$report) { http_response_code(404); exit('Không tìm thấy báo cáo hoặc bạn không có quyền truy cập.'); }
                $evaluations = $internshipRepository->evaluationsForReport($companyId, $reportId);
                $listing = ['items'=>[], 'total'=>count($evaluations), 'page'=>1, 'pages'=>1, 'per_page'=>10];
            } else {
                $pageNumber = isset($_GET['p']) && is_scalar($_GET['p']) ? max(1,min(100000,(int)$_GET['p'])) : 1;
                $listing = $internshipRepository->evaluationList($companyId, $pageNumber, 10);
            }
            $page = ['slug'=>$slug, 'title'=>'Đánh giá kết quả thực tập', 'group'=>'Quản lý thực tập'];
            ob_start();
            include_template(APP_PATH . '/view/enterprise/intern_evaluations.php', compact('report','evaluations','listing'));
            $content = (string)ob_get_clean();
            include_template(APP_PATH . '/view/layout/master_enterprise.php', compact('page','demo','content'));
            exit;
        }

        // Phân hệ thực tập sinh: mọi bản ghi được xác minh quyền sở hữu qua tin tuyển dụng của doanh nghiệp.
        if (in_array($slug, ['dn-chi-tiet-thuc-tap-sinh', 'dn-theo-doi-thuc-tap'], true)) {
            $assignmentId = isset($_GET['ma_dang_ky']) && is_string($_GET['ma_dang_ky']) ? trim($_GET['ma_dang_ky']) : '';
            if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $assignmentId)) {
                http_response_code(404); exit('Không tìm thấy hồ sơ thực tập.');
            }
            $assignment = $internshipRepository->detail($companyId, $assignmentId);
            if (!$assignment || !in_array($assignment['TRANG_THAI_DANG_KY'], EnterpriseInternshipRepository::officialStatuses(), true)) {
                http_response_code(404); exit('Không tìm thấy hồ sơ thực tập hoặc bạn không có quyền truy cập.');
            }
            if ($slug === 'dn-chi-tiet-thuc-tap-sinh') {
                $requestedTab = isset($_GET['tab']) && is_string($_GET['tab']) ? $_GET['tab'] : 'student';
                $page = ['slug' => $slug, 'title' => 'Chi tiết thực tập sinh', 'group' => 'Quản lý thực tập'];
                ob_start();
                include_template(APP_PATH . '/view/enterprise/intern_detail.php', compact('assignment', 'requestedTab'));
                $content = (string) ob_get_clean();
            } else {
                $timeline = $internshipRepository->timeline($companyId, $assignmentId);
                $page = ['slug' => $slug, 'title' => 'Theo dõi thực tập sinh', 'group' => 'Quản lý thực tập'];
                ob_start();
                include_template(APP_PATH . '/view/enterprise/intern_progress.php', compact('assignment', 'timeline'));
                $content = (string) ob_get_clean();
            }
            include_template(APP_PATH . '/view/layout/master_enterprise.php', compact('page', 'demo', 'content'));
            exit;
        }

        // Phục vụ tệp báo cáo sau khi xác minh quyền doanh nghiệp và hồ sơ sở hữu.
        if ($slug === 'dn-xem-bao-cao-thuc-tap') {
            $reportId = isset($_GET['ma_bc']) && is_string($_GET['ma_bc']) ? trim($_GET['ma_bc']) : '';
            if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $reportId)) {
                http_response_code(404); exit('Không tìm thấy báo cáo.');
            }
            $report = $internshipRepository->findReportForCompany($companyId, $reportId);
            if (!$report) { http_response_code(404); exit('Không tìm thấy báo cáo hoặc bạn không có quyền truy cập.'); }
            $file = EnterpriseInternshipRepository::reportFilePath((string)$report['MA_SV'], (string)($report['FILE_DINH_KEM'] ?? ''));
            if ($file === '') { http_response_code(404); exit('Tệp báo cáo không tồn tại hoặc đường dẫn không hợp lệ.'); }
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $handle = fopen($file, 'rb');
            $signature = $handle ? fread($handle, 5) : false;
            if ($handle) fclose($handle);
            if ($extension === 'pdf' && $signature !== '%PDF-') {
                http_response_code(404); exit('Tệp PDF không hợp lệ.');
            }
            if ($extension === 'docx') {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $detectedMime = $finfo->file($file);
                if (!in_array($detectedMime, ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip'], true)) {
                    http_response_code(404); exit('Tệp DOCX không hợp lệ.');
                }
            }
            $mime = $extension === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            $downloadName = 'bao-cao-' . preg_replace('/[^A-Za-z0-9_-]/', '', $reportId) . '.' . $extension;
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string)filesize($file));
            header('X-Content-Type-Options: nosniff');
            $forceDownload = isset($_GET['download']) && $_GET['download'] === '1';
            header('Content-Disposition: ' . (($extension === 'pdf' && !$forceDownload) ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"');
            readfile($file);
            exit;
        }

        // Quản lý lịch phỏng vấn của riêng doanh nghiệp đăng nhập.
        if ($slug === 'dn-lich-phong-van') {
            $filters=['q'=>'','from'=>'','to'=>'','status'=>'','mode'=>''];
            foreach($filters as $k=>$v) if(isset($_GET[$k])&&is_string($_GET[$k])) $filters[$k]=trim($_GET[$k]);
            if(strlen($filters['q'])>100)$filters['q']=substr($filters['q'],0,100);
            $validDate=static function(string $v):bool{$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v;};
            if($filters['from']!==''&&!$validDate($filters['from']))$filters['from']='';
            if($filters['to']!==''&&!$validDate($filters['to']))$filters['to']='';
            if($filters['from']!==''&&$filters['to']!==''&&$filters['from']>$filters['to']){$filters['from']='';$filters['to']='';}
            if(!in_array($filters['status'],$interviewRepository->statuses(),true))$filters['status']='';
            if(!in_array($filters['mode'],$interviewRepository->modes(),true))$filters['mode']='';
            $pageNumber=isset($_GET['p'])&&is_scalar($_GET['p'])?max(1,min(100000,(int)$_GET['p'])):1;
            $perPage=isset($_GET['per_page'])&&is_scalar($_GET['per_page'])?(int)$_GET['per_page']:10;if(!in_array($perPage,[10,20,50],true))$perPage=10;
            $now=new DateTimeImmutable('now');$year=isset($_GET['year'])&&is_scalar($_GET['year'])?(int)$_GET['year']:(int)$now->format('Y');$month=isset($_GET['month'])&&is_scalar($_GET['month'])?(int)$_GET['month']:(int)$now->format('m');
            if($year<2000||$year>2100||$month<1||$month>12){$year=(int)$now->format('Y');$month=(int)$now->format('m');}
            $monthDate=new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month));
            $prevMonth=$monthDate->modify('-1 month');$nextMonth=$monthDate->modify('+1 month');
            $listing=$interviewRepository->list($companyId,$filters,$pageNumber,$perPage);$monthRows=$interviewRepository->month($companyId,$year,$month);$stats=$interviewRepository->stats($companyId);
            $flash=$_SESSION['enterprise_interview_flash']??['type'=>'','message'=>''];unset($_SESSION['enterprise_interview_flash']);
            $page=['slug'=>$slug,'title'=>'Quản lý lịch phỏng vấn','group'=>'Tuyển dụng'];
            ob_start();include_template(APP_PATH.'/view/enterprise/interviews.php',compact('filters','listing','monthRows','stats','year','month','prevMonth','nextMonth')+['statuses'=>$interviewRepository->statuses(),'modes'=>$interviewRepository->modes(),'flashType'=>$flash['type']??'','flashMessage'=>$flash['message']??'']);$content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));exit;
        }

        if ($slug === 'dn-tao-lich-phong-van') {
            $students=$interviewRepository->eligibleStudents($companyId);$old=['student_id'=>'','interview_date'=>'','interview_time'=>'','mode'=>'TRUC_TIEP','place'=>''];$errorMessage='';
            if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
                $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';if(!hash_equals($csrf,$token)){http_response_code(403);exit('Yêu cầu không hợp lệ (CSRF).');}
                foreach($old as $k=>$v)if(isset($_POST[$k])&&is_string($_POST[$k]))$old[$k]=trim($_POST[$k]);
                if(!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$old['student_id']))$errorMessage='Vui lòng chọn sinh viên hợp lệ.';
                elseif(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$old['interview_date'])||!preg_match('/^\d{2}:\d{2}$/',$old['interview_time']))$errorMessage='Ngày hoặc giờ phỏng vấn không hợp lệ.';
                else{try{$id=$interviewRepository->create($companyId,$old['student_id'],$old['interview_date'].'T'.$old['interview_time'],$old['place'],$old['mode']);$_SESSION['enterprise_interview_flash']=['type'=>'success','message'=>'Đã tạo lịch phỏng vấn '.$id.' và gửi thông báo trong hệ thống cho sinh viên.'];header('Location: '.route_url('dn-lich-phong-van'));exit;}catch(DomainException $e){$errorMessage=$e->getMessage();}catch(Throwable $e){error_log('Enterprise interview create: '.$e->getMessage());$errorMessage='Không thể tạo lịch phỏng vấn. Vui lòng kiểm tra dữ liệu và thử lại.';}}
            }
            $page=['slug'=>$slug,'title'=>'Lên lịch phỏng vấn','group'=>'Tuyển dụng'];ob_start();include_template(APP_PATH.'/view/enterprise/schedule_interview.php',compact('students','old','errorMessage')+['csrfToken'=>$csrf]);$content=(string)ob_get_clean();include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));exit;
        }

        if ($slug === 'dn-chi-tiet-lich-phong-van') {
            $interviewId=isset($_GET['ma_lich'])&&is_string($_GET['ma_lich'])?trim($_GET['ma_lich']):'';
            if(!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$interviewId)){http_response_code(404);exit('Không tìm thấy lịch phỏng vấn.');}
            $interview=$interviewRepository->find($companyId,$interviewId);if(!$interview){http_response_code(404);exit('Không tìm thấy lịch phỏng vấn hoặc bạn không có quyền truy cập.');}
            if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
                $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';if(!hash_equals($csrf,$token)){http_response_code(403);exit('Yêu cầu không hợp lệ (CSRF).');}
                $date=is_string($_POST['interview_date']??null)?trim($_POST['interview_date']):'';$time=is_string($_POST['interview_time']??null)?trim($_POST['interview_time']):'';$place=is_string($_POST['place']??null)?trim($_POST['place']):'';$mode=is_string($_POST['mode']??null)?trim($_POST['mode']):'';$status=is_string($_POST['status']??null)?trim($_POST['status']):'';
                try{$interviewRepository->update($companyId,$interviewId,$date.'T'.$time,$place,$mode,$status);$_SESSION['enterprise_interview_flash']=['type'=>'success','message'=>'Đã cập nhật lịch phỏng vấn.'];}catch(DomainException $e){$_SESSION['enterprise_interview_flash']=['type'=>'error','message'=>$e->getMessage()];}catch(Throwable $e){error_log('Enterprise interview update: '.$e->getMessage());$_SESSION['enterprise_interview_flash']=['type'=>'error','message'=>'Không thể cập nhật lịch phỏng vấn.'];}
                header('Location: '.route_url('dn-chi-tiet-lich-phong-van').'&ma_lich='.rawurlencode($interviewId));exit;
            }
            $flash=$_SESSION['enterprise_interview_flash']??['type'=>'','message'=>''];unset($_SESSION['enterprise_interview_flash']);$page=['slug'=>$slug,'title'=>'Chi tiết lịch phỏng vấn','group'=>'Tuyển dụng'];ob_start();include_template(APP_PATH.'/view/enterprise/interview_detail.php',compact('interview')+['statuses'=>$interviewRepository->statuses(),'modes'=>$interviewRepository->modes(),'csrfToken'=>$csrf,'flashType'=>$flash['type']??'','flashMessage'=>$flash['message']??'']);$content=(string)ob_get_clean();include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));exit;
        }
        // Danh sách hồ sơ ứng tuyển của doanh nghiệp hiện tại.
        if ($slug === 'dn-ho-so-ung-tuyen') {
            $filters=['q'=>'','post'=>'','position'=>'','status'=>'','from'=>'','to'=>''];
            foreach($filters as $key=>$value) if(isset($_GET[$key])&&is_string($_GET[$key])) $filters[$key]=trim($_GET[$key]);
            if(strlen($filters['q'])>120)$filters['q']=substr($filters['q'],0,120);
            $options=$applicationRepository->filterOptions($companyId);
            if($filters['post']!==''&&!in_array($filters['post'],array_column($options['posts'],'MA_TIN'),true))$filters['post']='';
            if($filters['position']!==''&&!in_array($filters['position'],array_column($options['positions'],'MA_VI_TRI'),true))$filters['position']='';
            if(!in_array($filters['status'],$options['statuses'],true))$filters['status']='';
            $validDate=static function(string $v):bool{$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v;};
            if($filters['from']!==''&&!$validDate($filters['from']))$filters['from']='';
            if($filters['to']!==''&&!$validDate($filters['to']))$filters['to']='';
            if($filters['from']!==''&&$filters['to']!==''&&$filters['from']>$filters['to']){$filters['from']='';$filters['to']='';}
            $pageNumber=isset($_GET['p'])&&is_scalar($_GET['p'])?max(1,min(100000,(int)$_GET['p'])):1;
            $perPage=isset($_GET['per_page'])&&is_scalar($_GET['per_page'])?(int)$_GET['per_page']:10;
            if(!in_array($perPage,[10,20,50],true))$perPage=10;
            $listing=$applicationRepository->listing($companyId,$filters,$pageNumber,$perPage);
            $stats=$applicationRepository->stats($companyId);
            $flash=$_SESSION['enterprise_application_flash']??['type'=>'','message'=>''];unset($_SESSION['enterprise_application_flash']);
            $page=['slug'=>$slug,'title'=>'Hồ sơ ứng tuyển','group'=>'Tuyển dụng'];
            ob_start();include_template(APP_PATH.'/view/enterprise/applications.php',compact('filters','options','listing','stats','csrf')+['csrfToken'=>$csrf,'flashType'=>$flash['type']??'','flashMessage'=>$flash['message']??'']);$content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));exit;
        }

        if (in_array($slug,['dn-chi-tiet-ho-so-ung-tuyen','dn-xem-cv','dn-tai-cv'],true)) {
            $applicationId=isset($_GET['ma_dang_ky'])&&is_string($_GET['ma_dang_ky'])?trim($_GET['ma_dang_ky']):'';
            if(!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$applicationId)){http_response_code(404);exit('Không tìm thấy hồ sơ ứng tuyển.');}
            $detail=$applicationRepository->detail($companyId,$applicationId);
            if(!$detail){http_response_code(404);exit('Không tìm thấy hồ sơ ứng tuyển hoặc bạn không có quyền truy cập.');}
            if(in_array($slug,['dn-xem-cv','dn-tai-cv'],true)){
                $cv=$detail['cv']??null;if(!$cv||empty($cv['DUONG_DAN'])){http_response_code(404);exit('Sinh viên chưa cung cấp CV.');}
                $relative=str_replace('\\','/',(string)$cv['DUONG_DAN']);
                if(str_contains($relative,"\0")||str_contains($relative,'..')||!str_starts_with($relative,'storage/cv/')){http_response_code(404);exit('Không tìm thấy tệp CV hợp lệ.');}
                $root=realpath(ROOT_PATH.'/storage/cv');$file=realpath(ROOT_PATH.'/'.$relative);
                if(!$root||!$file||!is_file($file)||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||strtolower(pathinfo($file,PATHINFO_EXTENSION))!=='pdf') {http_response_code(404);exit('Không tìm thấy tệp CV.');}
                $handle=fopen($file,'rb');$signature=$handle?fread($handle,5):false;if($handle)fclose($handle);
                if($signature!=='%PDF-'){http_response_code(404);exit('Tệp CV không hợp lệ.');}
                $name=(string)($cv['TEN_FILE_GOC']??basename($file));$name=preg_replace('/[^A-Za-z0-9._ -]/u','_',basename($name))?:'CV.pdf';
                header('Content-Type: application/pdf');header('Content-Length: '.(string)filesize($file));header('X-Content-Type-Options: nosniff');header('Content-Disposition: '.($slug==='dn-xem-cv'?'inline':'attachment').'; filename="'.str_replace('"','',$name).'"');readfile($file);exit;
            }
            if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
                $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';if(!hash_equals($csrf,$token)){http_response_code(403);exit('Yêu cầu không hợp lệ (CSRF).');}
                $action=is_string($_POST['action']??null)?$_POST['action']:'';
                try{
                    if($action==='update_status'){
                        $newStatus=is_string($_POST['new_status']??null)?trim($_POST['new_status']):'';$note=is_string($_POST['note']??null)?trim($_POST['note']):'';
                        if(strlen($note)>2000)throw new DomainException('Ghi chú không được vượt quá 2.000 ký tự.');
                        if(!$applicationRepository->updateStatus($companyId,$applicationId,$newStatus,$note))throw new DomainException('Chuyển trạng thái không hợp lệ hoặc hồ sơ không còn thuộc doanh nghiệp.');
                        $_SESSION['enterprise_application_flash']=['type'=>'success','message'=>'Đã cập nhật trạng thái hồ sơ.'];
                    }elseif($action==='create_interview'){
                        $time=is_string($_POST['interview_time']??null)?trim($_POST['interview_time']):'';$place=is_string($_POST['place']??null)?trim($_POST['place']):'';$mode=is_string($_POST['mode']??null)?trim($_POST['mode']):'';
                        if($place===''||strlen($place)>255)throw new DomainException('Địa điểm hoặc liên kết họp là bắt buộc và tối đa 255 ký tự.');
                        $applicationRepository->createInterview($companyId,$detail['MA_SV'],$time,$place,$mode);
                        $_SESSION['enterprise_application_flash']=['type'=>'success','message'=>'Đã tạo lịch phỏng vấn. Lịch được liên kết với doanh nghiệp và sinh viên theo cấu trúc database hiện tại.'];
                    }else throw new DomainException('Thao tác không hợp lệ.');
                }catch(DomainException $e){$_SESSION['enterprise_application_flash']=['type'=>'error','message'=>$e->getMessage()];}catch(Throwable $e){error_log('Enterprise application action: '.$e->getMessage());$_SESSION['enterprise_application_flash']=['type'=>'error','message'=>'Không thể xử lý thao tác. Vui lòng thử lại.'];}
                header('Location: '.route_url('dn-chi-tiet-ho-so-ung-tuyen').'&ma_dang_ky='.rawurlencode($applicationId));exit;
            }
            $nextStatuses=$applicationRepository->nextStatuses((string)$detail['TRANG_THAI']);$flash=$_SESSION['enterprise_application_flash']??['type'=>'','message'=>''];unset($_SESSION['enterprise_application_flash']);
            $page=['slug'=>$slug,'title'=>'Chi tiết hồ sơ ứng tuyển','group'=>'Tuyển dụng'];
            ob_start();include_template(APP_PATH.'/view/enterprise/application_detail.php',compact('detail','nextStatuses')+['csrfToken'=>$csrf,'flashType'=>$flash['type']??'','flashMessage'=>$flash['message']??'']);$content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));exit;
        }

        $postId=isset($_GET['ma_tin'])&&is_string($_GET['ma_tin'])?trim($_GET['ma_tin']):'';
        if (in_array($slug,['dn-chi-tiet-tin','dn-chinh-sua-tin'],true) && !preg_match('/^[A-Za-z0-9_-]{1,20}$/',$postId)) {
            http_response_code(404); exit('Không tìm thấy tin tuyển dụng.');
        }
        if ($slug==='dn-chi-tiet-tin') {
            if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
                $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';
                if(!hash_equals($csrf,$token)){http_response_code(403);exit('Yêu cầu không hợp lệ (CSRF).');}
                if(($_POST['action']??'')!=='close') {http_response_code(400);exit('Thao tác không hợp lệ.');}
                if($repository->close($companyId,$postId)){
                    $_SESSION['enterprise_recruitment_flash']=['type'=>'success','message'=>'Đã đóng tin tuyển dụng.'];
                }else{
                    $_SESSION['enterprise_recruitment_flash']=['type'=>'error','message'=>'Không thể đóng tin. Tin có thể không thuộc doanh nghiệp hoặc không còn ở trạng thái đang tuyển.'];
                }
                header('Location: '.route_url('dn-chi-tiet-tin').'&ma_tin='.rawurlencode($postId));exit;
            }
            $detail=$repository->detail($companyId,$postId);
            if(!$detail){http_response_code(404);exit('Không tìm thấy tin tuyển dụng hoặc bạn không có quyền xem tin này.');}
            $flash=$_SESSION['enterprise_recruitment_flash']??['type'=>'','message'=>''];unset($_SESSION['enterprise_recruitment_flash']);
            $page=['slug'=>$slug,'title'=>'Chi tiết tin tuyển dụng','group'=>'Tuyển dụng'];
            ob_start();
            include_template(APP_PATH.'/view/enterprise/recruitment_detail.php',[
                'detail'=>$detail,'csrfToken'=>$csrf,'flashType'=>$flash['type']??'','flashMessage'=>$flash['message']??''
            ]);
            $content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));
            exit;
        }
        if ($slug==='dn-chinh-sua-tin') {
            $post=$repository->detail($companyId,$postId);
            if(!$post){http_response_code(404);exit('Không tìm thấy tin tuyển dụng hoặc bạn không có quyền chỉnh sửa tin này.');}
            $options=$repository->editOptions();$errorMessage='';$old=[];
            if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
                $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';
                if(!hash_equals($csrf,$token)){http_response_code(403);exit('Yêu cầu không hợp lệ (CSRF).');}
                $title=trim(is_string($_POST['title']??null)?$_POST['title']:'');
                $description=trim(is_string($_POST['description']??null)?$_POST['description']:'');
                $deadline=trim(is_string($_POST['deadline']??null)?$_POST['deadline']:'');
                $industry=trim(is_string($_POST['industry']??null)?$_POST['industry']:'');
                $period=trim(is_string($_POST['period']??null)?$_POST['period']:'');
                $quotaRaw=trim(is_string($_POST['quota']??null)?$_POST['quota']:'');
                $quota=filter_var($quotaRaw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
                $status=trim(is_string($_POST['status']??null)?$_POST['status']:$post['TRANG_THAI']);
                $ids=is_array($_POST['requirement_ids']??null)?$_POST['requirement_ids']:[];
                $contents=is_array($_POST['requirements']??null)?$_POST['requirements']:[];
                $requirements=[];
                $oldRequirements=[];
                foreach($contents as $i=>$rawContent) {
                    $oldRequirements[]=[
                        'id'=>trim(is_string($ids[$i]??null)?$ids[$i]:''),
                        'content'=>is_string($rawContent)?$rawContent:''
                    ];
                }
                $old=['title'=>$title,'description'=>$description,'deadline'=>$deadline,'industry'=>$industry,'period'=>$period,'quota'=>$quotaRaw,'status'=>$status,'requirements'=>$oldRequirements];
                $validDate=static function(string $v):bool{$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v;};
                if($quota===false)$errorMessage='Số lượng cần tuyển phải là số nguyên dương.';
                elseif($title===''||(function_exists('mb_strlen')?mb_strlen($title,'UTF-8'):strlen($title))>255)$errorMessage='Tiêu đề bắt buộc và không vượt quá 255 ký tự.';
                elseif($description==='')$errorMessage='Mô tả tin tuyển dụng không được để trống.';
                elseif(!$validDate($deadline)||$deadline<$post['NGAY_DANG'])$errorMessage='Hạn nộp không hợp lệ hoặc nhỏ hơn ngày đăng.';
                elseif(!in_array($industry,array_column($options['industries'],'MA_NGANH'),true))$errorMessage='Ngành được chọn không hợp lệ.';
                elseif($period!==''&&!in_array($period,array_column($options['periods'],'MA_DOT'),true))$errorMessage='Đợt thực tập được chọn không hợp lệ.';
                elseif(($post['TRANG_THAI']==='DANG_TUYEN'&&!in_array($status,['DANG_TUYEN','DA_DONG'],true))||($post['TRANG_THAI']!=='DANG_TUYEN'&&$status!==$post['TRANG_THAI']))$errorMessage='Trạng thái không hợp lệ. Tin đã đóng hoặc hết hạn không thể mở lại.';
                elseif(count($ids)!==count($contents)||count($contents)>20)$errorMessage='Danh sách yêu cầu không hợp lệ (tối đa 20 yêu cầu).';
                else {
                    $existingIds=array_column($post['requirements'],'MA_YC');$seen=[];
                    foreach($contents as $i=>$raw){
                        $content=trim(is_string($raw)?$raw:'');$id=trim(is_string($ids[$i]??null)?$ids[$i]:'');
                        if($content==='')continue;
                        if((function_exists('mb_strlen')?mb_strlen($content,'UTF-8'):strlen($content))>500){$errorMessage='Mỗi yêu cầu không được vượt quá 500 ký tự.';break;}
                        if($id!==''&&(!in_array($id,$existingIds,true)||isset($seen[$id]))){$errorMessage='Yêu cầu tuyển dụng không thuộc tin này hoặc bị gửi trùng.';break;}
                        if($id!=='')$seen[$id]=true;
                        $requirements[]=['id'=>$id,'content'=>$content];
                    }
                    if($errorMessage===''&&count($requirements)>20)$errorMessage='Tối đa 20 yêu cầu tuyển dụng.';
                }
                if($errorMessage===''){
                    try{
                        $repository->update($companyId,$postId,['title'=>$title,'description'=>$description,'deadline'=>$deadline,
                            'industry'=>$industry,'period'=>$period,'quota'=>$quota,'status'=>$status,'requirements'=>$requirements]);
                        $_SESSION['enterprise_recruitment_flash']=['type'=>'success','message'=>'Đã lưu thay đổi tin tuyển dụng thành công.'];
                        header('Location: '.route_url('dn-chi-tiet-tin').'&ma_tin='.rawurlencode($postId));exit;
                    }catch(Throwable $e){error_log('Enterprise recruitment update: '.$e->getMessage());$errorMessage=$e instanceof DomainException?$e->getMessage():'Không thể cập nhật tin tuyển dụng. Vui lòng thử lại.';}
                }
            }
            $page=['slug'=>$slug,'title'=>'Chỉnh sửa tin tuyển dụng','group'=>'Tuyển dụng'];
            ob_start();
            include_template(APP_PATH.'/view/enterprise/recruitment_edit.php',[
                'post'=>$post,'options'=>$options,'old'=>$old,'errorMessage'=>$errorMessage,'csrfToken'=>$csrf
            ]);
            $content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));
            exit;
        }
        if ($slug==='dn-tin-tuyen-dung') {
            $flash=$_SESSION['enterprise_recruitment_flash']??['type'=>'','message'=>''];
            unset($_SESSION['enterprise_recruitment_flash']);
            if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
                $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';
                if (!hash_equals($csrf,$token)) { http_response_code(403); exit('Yêu cầu không hợp lệ (CSRF).'); }
                if (($_POST['action']??'')!=='close') { http_response_code(400); exit('Thao tác không hợp lệ.'); }
                $postId=is_string($_POST['ma_tin']??null)?trim($_POST['ma_tin']):'';
                if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$postId)) { http_response_code(400); exit('Mã tin không hợp lệ.'); }
                if ($repository->close($companyId,$postId)) {
                    $_SESSION['enterprise_recruitment_flash']=['type'=>'success','message'=>'Đã đóng tin tuyển dụng.'];
                } else {
                    $_SESSION['enterprise_recruitment_flash']=['type'=>'error','message'=>'Không thể đóng tin. Tin có thể không thuộc doanh nghiệp hoặc không còn ở trạng thái đang tuyển.'];
                }
                header('Location: '.route_url('dn-tin-tuyen-dung')); exit;
            }
            $filters=['q'=>'','status'=>'','from'=>'','to'=>''];
            foreach($filters as $key=>$v) if(isset($_GET[$key])&&is_string($_GET[$key])) $filters[$key]=trim($_GET[$key]);
            if (strlen($filters['q'])>150) $filters['q']=substr($filters['q'],0,150);
            if ($filters['from']!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$filters['from'])) $filters['from']='';
            if ($filters['to']!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$filters['to'])) $filters['to']='';
            $validStatuses=$repository->statuses($companyId);
            if (!in_array($filters['status'],$validStatuses,true)) $filters['status']='';
            $pageNumber=isset($_GET['p'])&&is_scalar($_GET['p'])?max(1,min(100000,(int)$_GET['p'])):1;
            $perPage=isset($_GET['per_page'])&&is_scalar($_GET['per_page'])?(int)$_GET['per_page']:10;
            if(!in_array($perPage,[10,20,50],true))$perPage=10;
            $listing=$repository->listing($companyId,$filters,$pageNumber,$perPage);
            $stats=$repository->stats($companyId);
            $page=['slug'=>$slug,'title'=>'Quản lý tin tuyển dụng','group'=>'Tuyển dụng'];
            ob_start();
            include_template(APP_PATH.'/view/enterprise/recruitment_list.php',[
                'filters'=>$filters,'listing'=>$listing,'stats'=>$stats,'statuses'=>$validStatuses,
                'csrfToken'=>$csrf,'flashType'=>$flash['type']??'','flashMessage'=>$flash['message']??''
            ]);
            $content=(string)ob_get_clean();
            include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));
            exit;
        }
        $options=$repository->formOptions(); $old=[]; $errorMessage='';
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            $old=[
                'title'=>trim((string)($_POST['title']??'')),'description'=>trim((string)($_POST['description']??'')),
                'posted'=>trim((string)($_POST['posted']??date('Y-m-d'))),'deadline'=>trim((string)($_POST['deadline']??'')),
                'industry'=>trim((string)($_POST['industry']??'')),'period'=>trim((string)($_POST['period']??'')),
                'position'=>trim((string)($_POST['position']??'')),
                'quota'=>trim(is_string($_POST['quota']??null)?$_POST['quota']:''),
                'requirements'=>is_array($_POST['requirements']??null)?array_map(static fn($v)=>trim(is_string($v)?$v:''),$_POST['requirements']):[]
            ];
            $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';
            if(!hash_equals($csrf,$token)) {http_response_code(403);exit('Yêu cầu không hợp lệ (CSRF).');}
            $validDate=static function(string $v):bool{$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v;};
            $quota=filter_var($old['quota'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
            if($old['title']===''||(function_exists('mb_strlen')?mb_strlen($old['title'],'UTF-8'):strlen($old['title']))>255) $errorMessage='Tiêu đề bắt buộc và không vượt quá 255 ký tự.';
            elseif($old['description']==='')$errorMessage='Vui lòng nhập mô tả tin tuyển dụng.';
            elseif(!$validDate($old['posted'])||!$validDate($old['deadline'])||$old['deadline']<$old['posted'])$errorMessage='Ngày đăng hoặc hạn nộp không hợp lệ; hạn nộp phải từ ngày đăng trở đi.';
            elseif($old['industry']===''||!in_array($old['industry'],array_column($options['industries'],'MA_NGANH'),true))$errorMessage='Vui lòng chọn ngành hợp lệ.';
            elseif($old['period']!==''&&!in_array($old['period'],array_column($options['periods'],'MA_DOT'),true))$errorMessage='Đợt thực tập không hợp lệ.';
            elseif($old['position']===''||!in_array($old['position'],array_column($options['positions'],'MA_VI_TRI'),true))$errorMessage='Vui lòng chọn vị trí có sẵn trong danh mục.';
            elseif($quota===false)$errorMessage='Số lượng cần tuyển phải là số nguyên dương.';
            else {
                $old['quota']=$quota;
                $requirements=array_values(array_filter($old['requirements'],static fn($v)=>$v!==''));
                if(count($requirements)>20||count(array_filter($requirements,static fn($v)=>(function_exists('mb_strlen')?mb_strlen($v,'UTF-8'):strlen($v))>500))>0)$errorMessage='Mỗi tin tối đa 20 yêu cầu, mỗi yêu cầu không quá 500 ký tự.';
                else {
                    try {
                        $newId=$repository->create($companyId,array_merge($old,['quota'=>$quota,'requirements'=>$requirements]));
                        $_SESSION['enterprise_recruitment_flash']=['type'=>'success','message'=>'Đăng tin thành công. Mã tin: '.$newId];
                        header('Location: '.route_url('dn-tin-tuyen-dung'));exit;
                    } catch(Throwable $e) {error_log('Enterprise recruitment create: '.$e->getMessage());$errorMessage=$e instanceof DomainException?$e->getMessage():'Không thể lưu tin tuyển dụng. Vui lòng thử lại.';}
                }
            }
        }
        $page=['slug'=>$slug,'title'=>'Đăng tin tuyển thực tập','group'=>'Tuyển dụng'];
        ob_start();
        include_template(APP_PATH.'/view/enterprise/recruitment_create.php',['options'=>$options,'old'=>$old,'errorMessage'=>$errorMessage,'csrfToken'=>$csrf]);
        $content=(string)ob_get_clean();
        include_template(APP_PATH.'/view/layout/master_enterprise.php',compact('page','demo','content'));
        exit;
    } catch(Throwable $error) {
        error_log('Enterprise recruitment page error: '.$error->getMessage());
        http_response_code(500); exit('Không thể tải chức năng tuyển dụng lúc này.');
    }
}

if (($authUser['vai_tro'] ?? '') === 'GIANG_VIEN') {
    $teacherId = is_string($authUser['ma_gv'] ?? null) ? trim($authUser['ma_gv']) : '';
    $accountId = is_string($authUser['ma_tk'] ?? null) ? trim($authUser['ma_tk']) : '';
    if ($teacherId === '' || $accountId === '') {
        unset($_SESSION['auth_user']);
        header('Location: ' . route_url('dang-nhap'));
        exit;
    }

    $menu = require APP_PATH . '/view/teacher/menu_teacher.php';
    $enabledTeacherRoutes = ['dashboard', 'gv-ho-so', 'gv-sinh-vien', 'gv-chi-tiet-sinh-vien', 'gv-tien-do', 'gv-tai-tep', 'gv-nhat-ky-thuc-tap', 'gv-danh-sach-dang-ky', 'gv-chi-tiet-dang-ky', 'gv-xac-nhan-noi-thuc-tap', 'gv-thong-tin-doanh-nghiep', 'gv-quan-ly-bao-cao', 'gv-chi-tiet-bao-cao', 'gv-cham-diem', 'gv-ket-qua-danh-gia', 'gv-thong-ke-thuc-tap', 'gv-thong-ke-bao-cao', 'gv-thong-ke-danh-gia', 'gv-thong-bao', 'gv-cai-dat-tai-khoan', 'gv-cai-dat'];
    if (!in_array($slug, $enabledTeacherRoutes, true)) {
        $known = false;
        foreach ($menu as $group) foreach ($group['items'] as $item) if ($item['slug'] === $slug) $known = true;
        http_response_code($known ? 501 : 404);
        echo $known ? 'Chức năng này đã được hiển thị trong menu nhưng chưa được triển khai.' : 'Không tìm thấy trang giảng viên.';
        exit;
    }

    try {
        $pdo = require APP_PATH . '/config/database.php';

        // Endpoint file riêng: luôn xác minh quan hệ phân công trước khi đọc file.
        if ($slug === 'gv-tai-tep') {
            $type = isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : '';
            $fileId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
            $path = ''; $downloadName = 'tai-lieu'; $extension = '';
            if ($type === 'cv' && preg_match('/^CV[A-F0-9]{16}$/', $fileId)
                && $pdo->query("SHOW TABLES LIKE 'CV_SINH_VIEN'")->fetchColumn()) {
                $stmt = $pdo->prepare("SELECT CV.MA_SV, CV.TEN_FILE_GOC, CV.DUONG_DAN FROM CV_SINH_VIEN CV
                    INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_SV=CV.MA_SV
                    WHERE CV.MA_CV=:id AND DK.MA_GV=:gv LIMIT 1");
                $stmt->execute(['id'=>$fileId,'gv'=>$teacherId]); $fileRow=$stmt->fetch();
                if ($fileRow) {
                    $rootPath = realpath(ROOT_PATH . '/storage/cv/' . $fileRow['MA_SV']);
                    $candidate = realpath(ROOT_PATH . '/' . ltrim((string)$fileRow['DUONG_DAN'],'/\\\\'));
                    if ($rootPath !== false && $candidate !== false && str_starts_with($candidate,$rootPath . DIRECTORY_SEPARATOR)) {
                        $path=$candidate; $downloadName=(string)$fileRow['TEN_FILE_GOC'];
                    }
                }
            } elseif ($type === 'report' && preg_match('/^[A-Za-z0-9_-]{1,20}$/',$fileId)) {
                $stmt=$pdo->prepare("SELECT BC.FILE_DINH_KEM, DK.MA_SV FROM BAO_CAO_THUC_TAP BC
                    INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
                    WHERE BC.MA_BC=:id AND DK.MA_GV=:gv LIMIT 1");
                $stmt->execute(['id'=>$fileId,'gv'=>$teacherId]); $fileRow=$stmt->fetch();
                if($fileRow && is_string($fileRow['FILE_DINH_KEM']) && $fileRow['FILE_DINH_KEM']!=='') {
                    $rootPath=realpath(ROOT_PATH . '/storage/reports/' . $fileRow['MA_SV']);
                    $candidate=realpath(ROOT_PATH . '/' . ltrim($fileRow['FILE_DINH_KEM'],'/\\\\'));
                    if($rootPath!==false && $candidate!==false && str_starts_with($candidate,$rootPath . DIRECTORY_SEPARATOR)) {
                        $path=$candidate; $downloadName=basename($candidate);
                    }
                }
            }
            if ($path === '' || !is_file($path) || !is_readable($path)) {
                http_response_code(404); exit('Không tìm thấy tệp hoặc bạn không có quyền truy cập.');
            }
            $extension=strtolower(pathinfo($path,PATHINFO_EXTENSION));
            $mime=match($extension){'pdf'=>'application/pdf','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document',default=>'application/octet-stream'};
            if(!in_array($extension,['pdf','docx'],true)){http_response_code(415);exit('Định dạng tệp không được hỗ trợ.');}
            header('Content-Type: '.$mime);
            header('Content-Length: '.(string)filesize($path));
            header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($downloadName));
            header('X-Content-Type-Options: nosniff');
            readfile($path); exit;
        }

        $teacherDashboard = require APP_PATH . '/data/teacher_dashboard.php';
        $yearFilter = isset($_GET['nam_hoc']) && is_string($_GET['nam_hoc']) ? trim($_GET['nam_hoc']) : '';
        $periodFilter = isset($_GET['dot']) && is_string($_GET['dot']) ? trim($_GET['dot']) : '';
        $demo = $teacherDashboard($pdo, $accountId, $teacherId, $yearFilter, $periodFilter);

        if (!isset($_SESSION['lecturer_profile_csrf']) || !is_string($_SESSION['lecturer_profile_csrf'])) {
            $_SESSION['lecturer_profile_csrf'] = bin2hex(random_bytes(32));
        }

        if ($slug === 'dashboard') {
            $page = ['slug'=>'dashboard','title'=>'Tổng quan giảng viên','group'=>'Tổng quan','view'=>'teacher/dashboard'];
            render_lecturer_page('teacher/dashboard', ['page'=>$page,'menu'=>$menu,'demo'=>$demo]);
            exit;
        }

        if (in_array($slug, ['gv-sinh-vien','gv-chi-tiet-sinh-vien','gv-tien-do'], true)) {
            require_once APP_PATH . '/data/teacher_assigned_students.php';
            $repository = new TeacherAssignedStudentsRepository($pdo);

            if ($slug === 'gv-sinh-vien') {
                $filters = [
                    'q'=>isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
                    'period'=>isset($_GET['period']) && is_string($_GET['period']) ? trim($_GET['period']) : '',
                    'year'=>isset($_GET['year']) && is_string($_GET['year']) ? trim($_GET['year']) : '',
                    'major'=>isset($_GET['major']) && is_string($_GET['major']) ? trim($_GET['major']) : '',
                    'status'=>isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
                ];
                $pageNumber=isset($_GET['p']) && is_scalar($_GET['p']) ? max(1,(int)$_GET['p']) : 1;
                $perPage=isset($_GET['per_page']) && is_scalar($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
                $listing=$repository->listing($teacherId,$filters,$pageNumber,$perPage);
                $filterOptions=$repository->filters($teacherId);
                $page=['slug'=>'gv-sinh-vien','title'=>'Sinh viên được phân công','group'=>'Quản lý sinh viên'];
                render_lecturer_page('teacher/assigned_students',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'filters'=>$filters,'listing'=>$listing,'filterOptions'=>$filterOptions]);
                exit;
            }

            if ($slug === 'gv-chi-tiet-sinh-vien') {
                $studentId=isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
                if($studentId==='' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/',$studentId)){http_response_code(404);exit('Không tìm thấy sinh viên.');}
                $logPage=isset($_GET['p_nk']) && is_scalar($_GET['p_nk']) ? max(1,(int)$_GET['p_nk']) : 1;
                $reportPage=isset($_GET['p_bc']) && is_scalar($_GET['p_bc']) ? max(1,(int)$_GET['p_bc']) : 1;
                $detail=$repository->detail($teacherId,$studentId,$logPage,$reportPage);
                $page=['slug'=>'gv-sinh-vien','title'=>'Chi tiết sinh viên','group'=>'Quản lý sinh viên'];
                render_lecturer_page('teacher/student_detail',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'detail'=>$detail]);
                exit;
            }

            $studentOptions=$repository->studentsForTeacher($teacherId);
            $studentId=isset($_GET['ma_sv']) && is_string($_GET['ma_sv']) ? trim($_GET['ma_sv']) : (string)($studentOptions[0]['MA_SV'] ?? '');
            $assignmentId=isset($_GET['ma_dang_ky']) && is_string($_GET['ma_dang_ky']) ? trim($_GET['ma_dang_ky']) : '';
            $progress=null;
            if($studentId!=='') $progress=$repository->progress($teacherId,$studentId,$assignmentId);
            $page=['slug'=>'gv-tien-do','title'=>'Theo dõi tiến trình thực tập','group'=>'Quản lý sinh viên'];
            render_lecturer_page('teacher/internship_progress',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'progress'=>$progress,'studentOptions'=>$studentOptions]);
            exit;
        }

        if (in_array($slug, ['gv-nhat-ky-thuc-tap','gv-danh-sach-dang-ky','gv-chi-tiet-dang-ky'], true)) {
            require_once APP_PATH . '/data/teacher_registration_workflow.php';
            $workflow = new TeacherRegistrationWorkflowRepository($pdo);
            if (!isset($_SESSION['teacher_registration_csrf']) || !is_string($_SESSION['teacher_registration_csrf'])) {
                $_SESSION['teacher_registration_csrf'] = bin2hex(random_bytes(32));
            }
            $csrf = $_SESSION['teacher_registration_csrf'];
            $flash = $_SESSION['teacher_registration_flash'] ?? ['type'=>'','message'=>''];
            unset($_SESSION['teacher_registration_flash']);

            if ($slug === 'gv-nhat-ky-thuc-tap') {
                $filters = [];
                foreach (['q','student','status','from','to'] as $key) $filters[$key] = isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
                if ($filters['from'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$filters['from'])) $filters['from']='';
                if ($filters['to'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$filters['to'])) $filters['to']='';
                $diary=$workflow->diary($teacherId,$filters,isset($_GET['p'])?max(1,(int)$_GET['p']):1);
                $page=['slug'=>$slug,'title'=>'Nhật ký thực tập sinh viên','group'=>'Quản lý thực tập'];
                render_lecturer_page('teacher/internship_diaries',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'filters'=>$filters,'diary'=>$diary]); exit;
            }
            if ($slug === 'gv-danh-sach-dang-ky') {
                $filters=[];foreach(['q','period','status','year'] as $key)$filters[$key]=isset($_GET[$key])&&is_string($_GET[$key])?trim($_GET[$key]):'';
                $listing=$workflow->registrations($teacherId,$filters,isset($_GET['p'])?max(1,(int)$_GET['p']):1);
                $page=['slug'=>$slug,'title'=>'Hồ sơ đăng ký thực tập','group'=>'Quản lý đăng ký'];
                render_lecturer_page('teacher/registrations',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'filters'=>$filters,'listing'=>$listing]); exit;
            }
            $registrationId=isset($_GET['id'])&&is_string($_GET['id'])?trim($_GET['id']):'';
            if($registrationId===''){
                header('Location: '.route_url('gv-danh-sach-dang-ky'));
                exit;
            }
            if(!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$registrationId)){
                http_response_code(404);
                exit('Mã đăng ký không hợp lệ.');
            }
            if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
                $token=isset($_POST['csrf_token'])&&is_string($_POST['csrf_token'])?$_POST['csrf_token']:'';
                try {
                    if(!hash_equals($csrf,$token)) throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    $decision=isset($_POST['action'])&&is_string($_POST['action'])?$_POST['action']:'';
                    $note=isset($_POST['note'])&&is_string($_POST['note'])?$_POST['note']:'';
                    if(preg_match_all('/./us',$note,$noteChars) > 2000) throw new InvalidArgumentException('Ghi chú không được vượt quá 2.000 ký tự.');
                    $workflow->decide($teacherId,$registrationId,$decision,$note);
                    $_SESSION['teacher_registration_flash']=['type'=>'success','message'=>$decision==='DA_DUYET'?'Đã duyệt hồ sơ đăng ký.':'Đã từ chối hồ sơ đăng ký.'];
                } catch(InvalidArgumentException|DomainException $ex) { $_SESSION['teacher_registration_flash']=['type'=>'error','message'=>$ex->getMessage()]; }
                catch(Throwable $ex) { error_log('Registration decision failed: '.$ex->getMessage());$_SESSION['teacher_registration_flash']=['type'=>'error','message'=>'Không thể cập nhật hồ sơ. Vui lòng thử lại.']; }
                header('Location: '.route_url('gv-chi-tiet-dang-ky').'&id='.rawurlencode($registrationId));exit;
            }
            $registration=$workflow->registrationDetail($teacherId,$registrationId);
            $page=['slug'=>'gv-danh-sach-dang-ky','title'=>'Chi tiết đăng ký thực tập','group'=>'Quản lý đăng ký'];
            render_lecturer_page('teacher/registration_detail',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'registration'=>$registration,'csrfToken'=>$csrf,'flashMessage'=>(string)($flash['message']??''),'flashType'=>(string)($flash['type']??'')]);exit;
        }


        if (in_array($slug, ['gv-xac-nhan-noi-thuc-tap','gv-thong-tin-doanh-nghiep','gv-quan-ly-bao-cao'], true)) {
            require_once APP_PATH . '/data/teacher_internship_modules.php';
            $modules = new TeacherInternshipModulesRepository($pdo);
            if ($slug === 'gv-thong-tin-doanh-nghiep') {
                $companyId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
                if ($companyId === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $companyId)) { http_response_code(404); exit('Mã doanh nghiệp không hợp lệ.'); }
                $data = $modules->company($teacherId, $companyId);
                $page = ['slug'=>$slug,'title'=>'Thông tin doanh nghiệp','group'=>'Quản lý đăng ký'];
                render_lecturer_page('teacher/company_detail',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data]); exit;
            }
            $filters = [];
            if ($slug === 'gv-xac-nhan-noi-thuc-tap') {
                foreach (['q','period','status'] as $key) $filters[$key] = isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
                $data = $modules->confirmations($teacherId,$filters,isset($_GET['p']) ? max(1,(int)$_GET['p']) : 1);
                $page = ['slug'=>$slug,'title'=>'Xác nhận nơi thực tập','group'=>'Quản lý đăng ký'];
                render_lecturer_page('teacher/company_confirmation',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data,'filters'=>$filters]); exit;
            }
            foreach (['q','period','report_status','evaluation'] as $key) $filters[$key] = isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
            if (!in_array($filters['evaluation'],['','pending','done'],true)) $filters['evaluation']='';
            $data = $modules->reports($teacherId,$filters,isset($_GET['p']) ? max(1,(int)$_GET['p']) : 1);
            $page = ['slug'=>$slug,'title'=>'Quản lý báo cáo thực tập','group'=>'Báo cáo và đánh giá'];
            render_lecturer_page('teacher/report_management',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data,'filters'=>$filters,'reportStatuses'=>$data['statuses']]); exit;
        }


        // Ba trang thống kê giảng viên: mọi truy vấn giới hạn theo MA_GV trong session.
        if (in_array($slug, ['gv-thong-ke-thuc-tap','gv-thong-ke-bao-cao','gv-thong-ke-danh-gia'], true)) {
            require_once APP_PATH . '/data/teacher_statistics.php';
            $statisticsRepo = new TeacherStatisticsRepository($pdo);
            $filters = [
                'year' => isset($_GET['year']) && is_string($_GET['year']) ? trim($_GET['year']) : '',
                'period' => isset($_GET['period']) && is_string($_GET['period']) ? trim($_GET['period']) : '',
                'major' => isset($_GET['major']) && is_string($_GET['major']) ? trim($_GET['major']) : '',
            ];
            if ($slug === 'gv-thong-ke-thuc-tap') {
                $data = $statisticsRepo->internship($teacherId, $filters);
                $page = ['slug'=>$slug,'title'=>'Thống kê thực tập','group'=>'Thống kê'];
                render_lecturer_page('teacher/internship_statistics',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data]); exit;
            }
            if ($slug === 'gv-thong-ke-bao-cao') {
                $data = $statisticsRepo->reports($teacherId, $filters);
                $page = ['slug'=>$slug,'title'=>'Thống kê báo cáo','group'=>'Thống kê'];
                render_lecturer_page('teacher/report_statistics',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data]); exit;
            }
            $data = $statisticsRepo->evaluations($teacherId, $filters, isset($_GET['p']) ? max(1,(int)$_GET['p']) : 1);
            $page = ['slug'=>$slug,'title'=>'Thống kê đánh giá','group'=>'Thống kê'];
            render_lecturer_page('teacher/evaluation_statistics',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data]); exit;
        }

        // Trung tâm thông báo: schema không có trạng thái đọc, do đó chỉ hiển thị dữ liệu thật.
        if ($slug === 'gv-thong-bao') {
            require_once APP_PATH . '/data/teacher_notifications.php';
            $noticeRepo = new TeacherNotificationsRepository($pdo);
            $query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
            if (function_exists('mb_strlen') ? mb_strlen($query,'UTF-8') > 150 : strlen($query) > 150) {
                $query = function_exists('mb_substr') ? mb_substr($query,0,150,'UTF-8') : substr($query,0,150);
            }
            $type = isset($_GET['type']) && is_string($_GET['type']) ? trim($_GET['type']) : '';
            if (!preg_match('/^[A-Z0-9_]{0,50}$/',$type)) $type = '';
            $categories = $noticeRepo->categories($teacherId);
            if ($type !== '' && !in_array($type,array_column($categories,'value'),true)) $type = '';
            $listing = $noticeRepo->listing($teacherId,$type,$query,isset($_GET['p'])?max(1,(int)$_GET['p']):1);
            $page = ['slug'=>$slug,'title'=>'Thông báo','group'=>'Hệ thống'];
            render_lecturer_page('teacher/notifications',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'listing'=>$listing,'categories'=>$categories,'query'=>$query,'type'=>$type]);
            exit;
        }

        // Cài đặt tài khoản: chỉ cập nhật mật khẩu của MA_TK trong session.
        if (in_array($slug,['gv-cai-dat-tai-khoan','gv-cai-dat'],true)) {
            require_once APP_PATH . '/data/teacher_account_settings.php';
            $settingsRepo = new TeacherAccountSettingsRepository($pdo);
            if (!isset($_SESSION['teacher_account_settings_csrf']) || !is_string($_SESSION['teacher_account_settings_csrf'])) {
                $_SESSION['teacher_account_settings_csrf'] = bin2hex(random_bytes(32));
            }
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
                try {
                    if (!hash_equals($_SESSION['teacher_account_settings_csrf'],$token)) {
                        throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    }
                    if (!isset($_POST['action']) || $_POST['action'] !== 'change_password') {
                        throw new DomainException('Thao tác không hợp lệ.');
                    }
                    $settingsRepo->changePassword(
                        $accountId,$teacherId,
                        isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '',
                        isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '',
                        isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : ''
                    );
                    $_SESSION['teacher_account_settings_flash']=['type'=>'success','message'=>'Đổi mật khẩu thành công.'];
                } catch (DomainException $error) {
                    $_SESSION['teacher_account_settings_flash']=['type'=>'error','message'=>$error->getMessage()];
                } catch (Throwable $error) {
                    error_log('Teacher account password update error: '.$error->getMessage());
                    $_SESSION['teacher_account_settings_flash']=['type'=>'error','message'=>'Không thể cập nhật mật khẩu lúc này. Vui lòng thử lại.'];
                }
                header('Location: '.route_url('gv-cai-dat-tai-khoan')); exit;
            }
            $accountSettings = $settingsRepo->find($accountId,$teacherId);
            $flash = $_SESSION['teacher_account_settings_flash'] ?? ['type'=>'','message'=>''];
            unset($_SESSION['teacher_account_settings_flash']);
            $page=['slug'=>'gv-cai-dat-tai-khoan','title'=>'Cài đặt tài khoản','group'=>'Hệ thống'];
            render_lecturer_page('teacher/account_settings',[
                'page'=>$page,'menu'=>$menu,'demo'=>$demo,'account'=>$accountSettings,
                'csrfToken'=>$_SESSION['teacher_account_settings_csrf'],
                'flashType'=>(string)($flash['type']??''),'flashMessage'=>(string)($flash['message']??'')
            ]);
            exit;
        }

        // Chi tiết báo cáo, chấm điểm và kết quả đánh giá: giới hạn mọi truy vấn theo MA_GV session.
        if (in_array($slug, ['gv-chi-tiet-bao-cao','gv-cham-diem','gv-ket-qua-danh-gia'], true)) {
            require_once APP_PATH . '/data/teacher_report_evaluation.php';
            $evaluationRepo = new TeacherReportEvaluationRepository($pdo);
            if (!isset($_SESSION['teacher_evaluation_csrf']) || !is_string($_SESSION['teacher_evaluation_csrf'])) {
                $_SESSION['teacher_evaluation_csrf'] = bin2hex(random_bytes(32));
            }
            if ($slug === 'gv-cham-diem' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
                $reportId = isset($_POST['ma_bc']) && is_string($_POST['ma_bc']) ? trim($_POST['ma_bc']) : '';
                try {
                    if (!hash_equals($_SESSION['teacher_evaluation_csrf'], $token)) throw new DomainException('Phiên thao tác không hợp lệ. Vui lòng tải lại trang.');
                    if ($reportId === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $reportId)) throw new InvalidArgumentException('Mã báo cáo không hợp lệ.');
                    $scoreRaw = isset($_POST['diem']) && is_string($_POST['diem']) ? trim($_POST['diem']) : '';
                    if ($scoreRaw === '' || !is_numeric($scoreRaw)) throw new InvalidArgumentException('Điểm phải là số từ 0 đến 10.');
                    $comment = isset($_POST['nhan_xet']) && is_string($_POST['nhan_xet']) ? trim($_POST['nhan_xet']) : '';
                    $status = isset($_POST['trang_thai']) && is_string($_POST['trang_thai']) ? $_POST['trang_thai'] : '';
                    $evaluationId = $evaluationRepo->save($teacherId, $reportId, (float)$scoreRaw, $comment, $status);
                    $_SESSION['teacher_evaluation_flash'] = ['type'=>'success','message'=>'Đã lưu đánh giá '.$evaluationId.'.'];
                } catch (InvalidArgumentException|DomainException $error) {
                    $_SESSION['teacher_evaluation_flash'] = ['type'=>'error','message'=>$error->getMessage()];
                } catch (Throwable $error) {
                    error_log('Teacher evaluation save error: '.$error->getMessage());
                    $_SESSION['teacher_evaluation_flash'] = ['type'=>'error','message'=>'Không thể lưu đánh giá. Vui lòng kiểm tra dữ liệu và thử lại.'];
                }
                header('Location: '.route_url('gv-cham-diem').'&ma_bc='.rawurlencode($reportId)); exit;
            }
            if ($slug === 'gv-chi-tiet-bao-cao') {
                $reportId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
                if ($reportId === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $reportId)) { http_response_code(404); exit('Mã báo cáo không hợp lệ.'); }
                $data = $evaluationRepo->report($teacherId, $reportId);
                $page = ['slug'=>$slug,'title'=>'Chi tiết báo cáo thực tập','group'=>'Báo cáo và đánh giá'];
                render_lecturer_page('teacher/report_detail',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data]); exit;
            }
            if ($slug === 'gv-cham-diem') {
                $selectedId = isset($_GET['ma_bc']) && is_string($_GET['ma_bc']) ? trim($_GET['ma_bc']) : '';
                $selectedReport = null;
                if ($selectedId !== '') {
                    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $selectedId)) { http_response_code(404); exit('Mã báo cáo không hợp lệ.'); }
                    $selectedReport = $evaluationRepo->report($teacherId, $selectedId);
                }
                $choices = $evaluationRepo->choices($teacherId);
                $flash = $_SESSION['teacher_evaluation_flash'] ?? ['type'=>'','message'=>'']; unset($_SESSION['teacher_evaluation_flash']);
                $page = ['slug'=>$slug,'title'=>'Chấm điểm và đánh giá báo cáo','group'=>'Báo cáo và đánh giá'];
                render_lecturer_page('teacher/report_grading',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'choices'=>$choices,'selectedId'=>$selectedId,'selectedReport'=>$selectedReport,'csrfToken'=>$_SESSION['teacher_evaluation_csrf'],'flashMessage'=>(string)($flash['message']??''),'flashType'=>(string)($flash['type']??'')]); exit;
            }
            $filters = [
                'q'=>isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
                'period'=>isset($_GET['period']) && is_string($_GET['period']) ? trim($_GET['period']) : '',
                'status'=>isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
            ];
            if (!in_array($filters['status'],['','NHAP','DA_CONG_BO'],true)) $filters['status']='';
            $data = $evaluationRepo->results($teacherId,$filters,isset($_GET['p']) ? max(1,(int)$_GET['p']) : 1);
            $page = ['slug'=>$slug,'title'=>'Kết quả đánh giá','group'=>'Báo cáo và đánh giá'];
            render_lecturer_page('teacher/evaluation_results',['page'=>$page,'menu'=>$menu,'demo'=>$demo,'data'=>$data,'filters'=>$filters]); exit;
        }

        require_once APP_PATH . '/data/teacher_profile.php';
        $profileRepository = new TeacherProfileRepository($pdo);
        $flash = $_SESSION['lecturer_profile_flash'] ?? ['type'=>'','message'=>''];
        unset($_SESSION['lecturer_profile_flash']);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
            if (!hash_equals($_SESSION['lecturer_profile_csrf'], $token)) {
                $_SESSION['lecturer_profile_flash'] = ['type'=>'error','message'=>'Phiên thao tác không hợp lệ. Vui lòng tải lại trang.'];
            } else {
                try {
                    $profileRepository->update($accountId, $teacherId, $_POST);
                    $updatedProfile = $profileRepository->find($accountId, $teacherId);
                    $_SESSION['auth_user']['ho_ten'] = $updatedProfile['HO_TEN'];
                    $_SESSION['lecturer_profile_flash'] = ['type'=>'success','message'=>'Cập nhật hồ sơ thành công.'];
                } catch (InvalidArgumentException $validationError) {
                    $_SESSION['lecturer_profile_flash'] = ['type'=>'error','message'=>$validationError->getMessage()];
                } catch (Throwable $updateError) {
                    error_log('Lecturer profile update error: ' . $updateError->getMessage());
                    $_SESSION['lecturer_profile_flash'] = ['type'=>'error','message'=>'Không thể cập nhật hồ sơ lúc này. Vui lòng thử lại.'];
                }
            }
            header('Location: ' . route_url('gv-ho-so'));
            exit;
        }
        $profileData = $profileRepository->find($accountId, $teacherId);
        $page = ['slug'=>'gv-ho-so','title'=>'Hồ sơ giảng viên','group'=>'Hệ thống','view'=>'teacher/profile'];
        render_lecturer_page('teacher/profile', [
            'page'=>$page,'menu'=>$menu,'demo'=>$demo,'profileData'=>$profileData,
            'editMode'=>isset($_GET['edit']) && $_GET['edit']==='1',
            'csrfToken'=>$_SESSION['lecturer_profile_csrf'],
            'flashMessage'=>(string)($flash['message'] ?? ''),
            'flashType'=>(string)($flash['type'] ?? ''),
        ]);
    } catch (InvalidArgumentException | PDOException $error) {
        error_log('Teacher area database error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải cổng giảng viên. Vui lòng kiểm tra kết nối cơ sở dữ liệu.';
        exit;
    } catch (DomainException $error) {
        error_log('Teacher area data error: ' . $error->getMessage());
        http_response_code(403);
        echo 'Tài khoản giảng viên không hợp lệ hoặc hồ sơ không còn hoạt động.';
        exit;
    } catch (Throwable $error) {
        error_log('Teacher area error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Đã xảy ra lỗi khi tải trang giảng viên.';
        exit;
    }
}

if (($authUser['vai_tro'] ?? '') !== 'SINH_VIEN' || !is_string($authUser['ma_sv'] ?? null)) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập khu vực sinh viên.');
}
$studentCode = (string) $authUser['ma_sv'];

$menu = require APP_PATH . '/view/student/menu_student.php';
$studentDashboard = require APP_PATH . '/data/student_dashboard.php';
$routes = (require __DIR__ . '/web.php')($menu);

try {
    $pdo = require APP_PATH . '/config/database.php';
    $demo = $studentDashboard($pdo, $studentCode);
} catch (InvalidArgumentException | PDOException $error) {
    error_log('Student area database error: ' . $error->getMessage());
    http_response_code(500);
    echo 'Không thể tải dữ liệu. Vui lòng kiểm tra cấu hình cơ sở dữ liệu và migration cần thiết.';
    exit;
} catch (DomainException $error) {
    error_log('Student dashboard data error: ' . $error->getMessage());
    http_response_code(404);
    echo 'Không tìm thấy dữ liệu sinh viên để hiển thị.';
    exit;
}

// Trang đăng ký thực tập: GET tải dữ liệu thật, POST kiểm tra và lưu đơn trong transaction.
if ($slug === 'dang-ky-thuc-tap') {
    require_once APP_PATH . '/data/student_internship_periods.php';
    require_once APP_PATH . '/data/student_internship_registration.php';

    if (!isset($_SESSION['registration_csrf']) || !is_string($_SESSION['registration_csrf'])) {
        $_SESSION['registration_csrf'] = bin2hex(random_bytes(32));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $readPostString = static function (string $key): string {
            return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
        };
        $submittedToken = $readPostString('csrf_token');
        $oldInput = [
            'ma_dot' => trim($readPostString('ma_dot')),
            'ma_tin' => trim($readPostString('ma_tin')),
            'ghi_chu' => $readPostString('ghi_chu'),
        ];

        if (!hash_equals($_SESSION['registration_csrf'], $submittedToken)) {
            $_SESSION['registration_flash'] = [
                'type' => 'error',
                'message' => 'Phiên thao tác đã hết hạn hoặc không hợp lệ. Vui lòng kiểm tra lại và gửi lại.',
            ];
            $_SESSION['registration_old'] = $oldInput;
        } elseif ($readPostString('confirm_information') !== '1') {
            $_SESSION['registration_flash'] = [
                'type' => 'error',
                'message' => 'Bạn cần xác nhận thông tin trước khi gửi đơn đăng ký.',
            ];
            $_SESSION['registration_old'] = $oldInput;
        } else {
            try {
                $registrationRepository = new StudentInternshipRegistration($pdo);
                $result = $registrationRepository->create(
                    $studentCode,
                    $oldInput['ma_dot'],
                    $oldInput['ma_tin'],
                    $oldInput['ghi_chu']
                );

                if (!empty($result['duplicate'])) {
                    $existing = $result['registration'] ?? [];
                    $_SESSION['registration_flash'] = [
                        'type' => 'error',
                        'message' => 'Bạn đã đăng ký tin tuyển dụng này. Mã đơn hiện có: ' . (string) ($existing['MA_DANG_KY'] ?? 'đã tồn tại')
                            . ' · Trạng thái: ' . StudentInternshipPeriods::registrationStatusLabel((string) ($existing['TRANG_THAI'] ?? '')),
                    ];
                    $_SESSION['registration_old'] = $oldInput;
                } else {
                    $_SESSION['registration_success'] = $result['registration'];
                    unset($_SESSION['registration_old']);
                }
            } catch (InvalidArgumentException | DomainException $error) {
                $_SESSION['registration_flash'] = ['type' => 'error', 'message' => $error->getMessage()];
                $_SESSION['registration_old'] = $oldInput;
            } catch (Throwable $error) {
                error_log('Student internship registration submit error: ' . $error->getMessage());
                $_SESSION['registration_flash'] = [
                    'type' => 'error',
                    'message' => 'Không thể gửi đơn đăng ký lúc này. Vui lòng thử lại sau.',
                ];
                $_SESSION['registration_old'] = $oldInput;
            }
        }

        header('Location: ' . route_url('dang-ky-thuc-tap'));
        exit;
    }

    try {
        $registrationRepository = new StudentInternshipRegistration($pdo);
        $formData = $registrationRepository->formData($studentCode);
        $flash = $_SESSION['registration_flash'] ?? ['type' => '', 'message' => ''];
        $oldInput = $_SESSION['registration_old'] ?? [];
        $registrationSuccess = $_SESSION['registration_success'] ?? null;
        unset($_SESSION['registration_flash'], $_SESSION['registration_old'], $_SESSION['registration_success']);

        $registrationPage = $routes['dang-ky-thuc-tap'];
        $renderFlash = is_array($flash) ? $flash : ['type' => '', 'message' => ''];
        render_page('student/internship_registration', [
            'page' => $registrationPage,
            'menu' => $menu,
            'demo' => $demo,
            'formData' => $formData,
            'csrfToken' => $_SESSION['registration_csrf'],
            'flashMessage' => (string) ($renderFlash['message'] ?? ''),
            'flashType' => (string) ($renderFlash['type'] ?? ''),
            'oldInput' => is_array($oldInput) ? $oldInput : [],
            'requestedPeriod' => isset($_GET['ma_dot']) && is_string($_GET['ma_dot']) ? $_GET['ma_dot'] : '',
            'requestedJob' => isset($_GET['ma_tin']) && is_string($_GET['ma_tin']) ? $_GET['ma_tin'] : '',
            'registrationSuccess' => is_array($registrationSuccess) ? $registrationSuccess : null,
        ]);
    } catch (DomainException $error) {
        error_log('Student internship registration profile error: ' . $error->getMessage());
        http_response_code(404);
        echo 'Không tìm thấy hồ sơ sinh viên để đăng ký thực tập.';
    } catch (Throwable $error) {
        error_log('Student internship registration page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải trang đăng ký thực tập. Vui lòng thử lại sau.';
    }
    exit;
}

// Trang danh sách và chi tiết Đợt thực tập dùng chung Master Layout.
if (in_array($slug, ['dot-thuc-tap', 'chi-tiet-dot-thuc-tap'], true)) {
    try {
        require_once APP_PATH . '/data/student_internship_periods.php';
        $periodRepository = new StudentInternshipPeriods($pdo);

        if ($slug === 'dot-thuc-tap') {
            $keyword = trim((string) ($_GET['q'] ?? ''));
            $keyword = function_exists('mb_substr') ? mb_substr($keyword, 0, 100, 'UTF-8') : substr($keyword, 0, 100);
            $yearCode = trim((string) ($_GET['year'] ?? ''));
            $status = trim((string) ($_GET['status'] ?? ''));
            $validYears = array_column($periodRepository->years(), 'MA_NAM_HOC');
            if ($yearCode !== '' && !in_array($yearCode, $validYears, true)) $yearCode = '';
            if (!in_array($status, ['SAP_MO', 'DANG_MO', 'DANG_DIEN_RA', 'DA_KET_THUC'], true)) $status = '';

            $years = $periodRepository->years();
            $periods = $periodRepository->list($keyword, $yearCode, $status);
            render_page('student/internship_periods', [
                'page' => $routes['dot-thuc-tap'],
                'menu' => $menu,
                'demo' => $demo,
                'periods' => $periods,
                'years' => $years,
                'filters' => ['q' => $keyword, 'year' => $yearCode, 'status' => $status],
            ]);
            exit;
        }

        $periodId = (string) ($_GET['id'] ?? '');
        $period = $periodRepository->detail($periodId, $studentCode);
        if ($period === null) {
            http_response_code(404);
            render_page('student/internship_period_not_found', [
                'page' => $routes['chi-tiet-dot-thuc-tap'],
                'menu' => $menu,
                'demo' => $demo,
            ]);
            exit;
        }
        $detailPage = $routes['chi-tiet-dot-thuc-tap'];
        $detailPage['breadcrumb_current'] = trim((string) ($period['HOC_KY'] ?? '') . ' ' . (string) ($period['TEN_NAM_HOC'] ?? ''));
        render_page('student/internship_period_detail', [
            'page' => $detailPage,
            'menu' => $menu,
            'demo' => $demo,
            'period' => $period,
        ]);
        exit;
    } catch (Throwable $error) {
        error_log('Student internship periods error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải thông tin đợt thực tập. Vui lòng thử lại sau.';
        exit;
    }
}

// Trang theo dõi đăng ký: chỉ truy vấn các đơn thuộc MA_SV lấy từ session.
if ($slug === 'theo-doi-dang-ky') {
    try {
        require_once APP_PATH . '/data/student_registration_tracking.php';
        $trackingRepository = new StudentRegistrationTracking($pdo);
        $registrationItems = $trackingRepository->listForStudent($studentCode);

        $requestedRegistration = isset($_GET['ma_dang_ky']) && is_string($_GET['ma_dang_ky'])
            ? trim($_GET['ma_dang_ky'])
            : '';

        if ($requestedRegistration !== '') {
            // findOwned() ràng buộc đồng thời MA_DANG_KY và MA_SV trong session.
            $selectedRegistration = $trackingRepository->findOwned($studentCode, $requestedRegistration);
        } else {
            $selectedRegistration = $registrationItems[0] ?? null;
        }

        $invalidRequestedRegistration = $requestedRegistration !== '' && $selectedRegistration === null;
        if ($invalidRequestedRegistration) {
            // Không tiết lộ mã đơn có tồn tại nhưng thuộc sinh viên khác hay không.
            http_response_code(404);
        }

        render_page('student/registration_tracking', [
            'page' => $routes['theo-doi-dang-ky'],
            'menu' => $menu,
            'demo' => $demo,
            'registrationItems' => $registrationItems,
            'selectedRegistration' => $selectedRegistration,
            'invalidRequestedRegistration' => $invalidRequestedRegistration,
        ]);
    } catch (Throwable $error) {
        error_log('Student registration tracking error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải thông tin theo dõi đăng ký. Vui lòng thử lại sau.';
    }
    exit;
}


// Trang Cơ hội thực tập: danh sách, bộ lọc và chi tiết chỉ đọc từ MySQL.
if (in_array($slug, ['co-hoi-thuc-tap', 'chi-tiet-co-hoi-thuc-tap'], true)) {
    try {
        require_once APP_PATH . '/data/student_internship_opportunities.php';
        $opportunityRepository = new StudentInternshipOpportunities($pdo);

        if ($slug === 'co-hoi-thuc-tap') {
            $readGetString = static function (string $key): string {
                return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
            };
            $keyword = $readGetString('q');
            $keyword = function_exists('mb_substr') ? mb_substr($keyword, 0, 100, 'UTF-8') : substr($keyword, 0, 100);
            $filterData = $opportunityRepository->filters();
            $validCompanies = array_column($filterData['companies'], 'MA_DN');
            $validPositions = array_column($filterData['positions'], 'MA_VI_TRI');
            $validIndustries = $filterData['industries'];
            $validLocations = $filterData['locations'];

            $filters = [
                'q' => $keyword,
                'company' => $readGetString('company'),
                'position' => $readGetString('position'),
                'industry' => $readGetString('industry'),
                'location' => $readGetString('location'),
            ];
            if (!in_array($filters['company'], $validCompanies, true)) $filters['company'] = '';
            if (!in_array($filters['position'], $validPositions, true)) $filters['position'] = '';
            if (!in_array($filters['industry'], $validIndustries, true)) $filters['industry'] = '';
            if (!in_array($filters['location'], $validLocations, true)) $filters['location'] = '';

            $opportunities = $opportunityRepository->list($filters, $studentCode);
            render_page('student/internship_opportunities', [
                'page' => $routes['co-hoi-thuc-tap'],
                'menu' => $menu,
                'demo' => $demo,
                'filterData' => $filterData,
                'filters' => $filters,
                'opportunities' => $opportunities,
            ]);
            exit;
        }

        $jobCode = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
        $opportunity = $opportunityRepository->detail($jobCode, $studentCode);
        if ($opportunity === null) {
            http_response_code(404);
            $notFoundPage = $routes['chi-tiet-co-hoi-thuc-tap'];
            render_page('student/internship_opportunity_not_found', [
                'page' => $notFoundPage,
                'menu' => $menu,
                'demo' => $demo,
            ]);
            exit;
        }

        $detailPage = $routes['chi-tiet-co-hoi-thuc-tap'];
        $detailPage['group'] = 'Cơ hội thực tập';
        $detailPage['title'] = 'Chi tiết cơ hội thực tập';
        $detailPage['breadcrumb_current'] = 'Chi tiết cơ hội thực tập';
        render_page('student/internship_opportunity_detail', [
            'page' => $detailPage,
            'menu' => $menu,
            'demo' => $demo,
            'opportunity' => $opportunity,
        ]);
        exit;
    } catch (Throwable $error) {
        error_log('Student internship opportunities error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải cơ hội thực tập lúc này. Vui lòng thử lại sau.';
        exit;
    }
}

// Trang Lịch phỏng vấn: chỉ hiển thị lịch đã được xác nhận và thuộc sinh viên hiện tại.
if ($slug === 'lich-phong-van') {
    try {
        require_once APP_PATH . '/data/student_interview_schedule.php';
        $interviewRepository = new StudentInterviewSchedule($pdo);

        $viewMode = isset($_GET['view']) && is_string($_GET['view']) ? $_GET['view'] : 'list';
        if (!in_array($viewMode, ['list', 'calendar'], true)) {
            $viewMode = 'list';
        }

        $now = new DateTimeImmutable('now');
        $month = isset($_GET['month']) && is_string($_GET['month']) && ctype_digit($_GET['month'])
            ? (int) $_GET['month'] : (int) $now->format('n');
        $year = isset($_GET['year']) && is_string($_GET['year']) && ctype_digit($_GET['year'])
            ? (int) $_GET['year'] : (int) $now->format('Y');
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            $month = (int) $now->format('n');
            $year = (int) $now->format('Y');
        }

        $currentPage = isset($_GET['p']) && is_string($_GET['p']) && ctype_digit($_GET['p'])
            ? max(1, (int) $_GET['p']) : 1;
        $listData = $interviewRepository->listForStudent($studentCode, $currentPage, 10);
        if ($currentPage > $listData['totalPages']) {
            $currentPage = $listData['totalPages'];
            $listData = $interviewRepository->listForStudent($studentCode, $currentPage, 10);
        }

        $calendarSchedules = $viewMode === 'calendar'
            ? $interviewRepository->listMonthForStudent($studentCode, $month, $year)
            : [];

        $requestedScheduleCode = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
        $selectedSchedule = $requestedScheduleCode !== ''
            ? $interviewRepository->findOwned($studentCode, $requestedScheduleCode)
            : null;
        $invalidRequestedSchedule = $requestedScheduleCode !== '' && $selectedSchedule === null;
        if ($invalidRequestedSchedule) {
            http_response_code(404);
        }

        $monthDate = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $calendarStart = $monthDate->modify('monday this week');
        $calendarEnd = $monthDate->modify('last day of this month')->modify('sunday this week');
        $calendarDays = [];
        for ($day = $calendarStart; $day <= $calendarEnd; $day = $day->modify('+1 day')) {
            $calendarDays[] = $day;
        }

        render_page('student/interview_schedule', [
            'page' => $routes['lich-phong-van'],
            'menu' => $menu,
            'demo' => $demo,
            'viewMode' => $viewMode,
            'month' => $month,
            'year' => $year,
            'monthDate' => $monthDate,
            'calendarDays' => $calendarDays,
            'calendarSchedules' => $calendarSchedules,
            'listData' => $listData,
            'selectedSchedule' => $selectedSchedule,
            'invalidRequestedSchedule' => $invalidRequestedSchedule,
        ]);
    } catch (Throwable $error) {
        error_log('Student interview schedule page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải lịch phỏng vấn lúc này. Vui lòng thử lại sau.';
    }
    exit;
}

// Trang Thông tin thực tập: chỉ hiển thị hồ sơ đã được tiếp nhận chính thức.
if ($slug === 'thong-tin-thuc-tap') {
    try {
        require_once APP_PATH . '/data/student_internship_information.php';
        $informationRepository = new StudentInternshipInformation($pdo);
        $assignments = $informationRepository->listOfficialAssignments($studentCode);

        render_page('student/internship_information', [
            'page' => $routes['thong-tin-thuc-tap'],
            'menu' => $menu,
            'demo' => $demo,
            'assignments' => $assignments,
        ]);
    } catch (Throwable $error) {
        error_log('Student internship information error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải thông tin thực tập lúc này. Vui lòng thử lại sau.';
    }
    exit;
}

// Trang Tiến độ thực tập: tổng hợp dữ liệu thuộc sinh viên đang đăng nhập.
if ($slug === 'tien-do-thuc-tap') {
    try {
        require_once APP_PATH . '/data/student_internship_progress.php';
        $progressRepository = new StudentInternshipProgress($pdo);
        $progressData = $progressRepository->load($studentCode);

        render_page('student/internship_progress', [
            'page' => $routes['tien-do-thuc-tap'],
            'menu' => $menu,
            'demo' => $demo,
            'progressData' => $progressData,
        ]);
    } catch (Throwable $error) {
        error_log('Student internship progress error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải tiến độ thực tập lúc này. Vui lòng thử lại sau.';
    }
    exit;
}

// Trang Nhật ký thực tập: CRUD theo MA_SV trong session, POST + CSRF + PRG.
if ($slug === 'nhat-ky-thuc-tap') {
    require_once APP_PATH . '/data/student_internship_diary.php';
    $diaryRepository = new StudentInternshipDiary($pdo);

    if (!isset($_SESSION['diary_csrf']) || !is_string($_SESSION['diary_csrf'])) {
        $_SESSION['diary_csrf'] = bin2hex(random_bytes(32));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $readDiaryPost = static function (string $key): string {
            return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
        };
        $action = $readDiaryPost('action');
        $returnWeek = $readDiaryPost('return_week');
        $submittedToken = $readDiaryPost('csrf_token');

        if (!hash_equals($_SESSION['diary_csrf'], $submittedToken)) {
            $_SESSION['diary_flash'] = [
                'type' => 'error',
                'message' => 'Phiên thao tác không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang.',
            ];
        } else {
            try {
                if ($action === 'save') {
                    $diaryId = $readDiaryPost('diary_id');
                    $input = [
                        'ma_dang_ky' => $readDiaryPost('ma_dang_ky'),
                        'ngay' => $readDiaryPost('ngay'),
                        'tuan' => $readDiaryPost('tuan'),
                        'cong_viec' => isset($_POST['cong_viec']) && is_string($_POST['cong_viec']) ? $_POST['cong_viec'] : '',
                        'ky_nang' => isset($_POST['ky_nang']) && is_string($_POST['ky_nang']) ? $_POST['ky_nang'] : '',
                        'kho_khan' => isset($_POST['kho_khan']) && is_string($_POST['kho_khan']) ? $_POST['kho_khan'] : '',
                        'giai_phap' => isset($_POST['giai_phap']) && is_string($_POST['giai_phap']) ? $_POST['giai_phap'] : '',
                        'tien_do' => isset($_POST['tien_do']) && is_string($_POST['tien_do']) ? $_POST['tien_do'] : '',
                    ];
                    if ($diaryId === '') {
                        $diaryRepository->create($studentCode, $input);
                        $_SESSION['diary_flash'] = ['type' => 'success', 'message' => 'Đã lưu nhật ký thực tập. Nhật ký đang ở trạng thái chờ duyệt.'];
                    } else {
                        $diaryRepository->update($studentCode, $diaryId, $input);
                        $_SESSION['diary_flash'] = ['type' => 'success', 'message' => 'Đã cập nhật nhật ký. Nhật ký được chuyển về trạng thái chờ duyệt để giảng viên kiểm tra lại.'];
                    }
                } elseif ($action === 'delete') {
                    $diaryRepository->delete($studentCode, $readDiaryPost('diary_id'));
                    $_SESSION['diary_flash'] = ['type' => 'success', 'message' => 'Đã xóa nhật ký thực tập.'];
                } else {
                    throw new DomainException('Thao tác không hợp lệ.');
                }
                unset($_SESSION['diary_old'], $_SESSION['diary_form_mode'], $_SESSION['diary_form_id']);
            } catch (DomainException $error) {
                $_SESSION['diary_flash'] = ['type' => 'error', 'message' => $error->getMessage()];
                if ($action === 'save') {
                    $_SESSION['diary_old'] = [
                        'ma_dang_ky' => $readDiaryPost('ma_dang_ky'),
                        'ngay' => $readDiaryPost('ngay'),
                        'tuan' => $readDiaryPost('tuan'),
                        'cong_viec' => isset($_POST['cong_viec']) && is_string($_POST['cong_viec']) ? $_POST['cong_viec'] : '',
                        'ky_nang' => isset($_POST['ky_nang']) && is_string($_POST['ky_nang']) ? $_POST['ky_nang'] : '',
                        'kho_khan' => isset($_POST['kho_khan']) && is_string($_POST['kho_khan']) ? $_POST['kho_khan'] : '',
                        'giai_phap' => isset($_POST['giai_phap']) && is_string($_POST['giai_phap']) ? $_POST['giai_phap'] : '',
                        'tien_do' => isset($_POST['tien_do']) && is_string($_POST['tien_do']) ? $_POST['tien_do'] : '',
                    ];
                    $_SESSION['diary_form_mode'] = $readDiaryPost('diary_id') === '' ? 'add' : 'edit';
                    $_SESSION['diary_form_id'] = $readDiaryPost('diary_id');
                }
            } catch (Throwable $error) {
                error_log('Student internship diary action error: ' . $error->getMessage());
                $_SESSION['diary_flash'] = ['type' => 'error', 'message' => 'Không thể hoàn tất thao tác. Vui lòng thử lại sau.'];
            }
        }

        $redirectUrl = route_url('nhat-ky-thuc-tap');
        if ($returnWeek !== '') {
            $redirectUrl .= '&week=' . rawurlencode($returnWeek);
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    try {
        $diaryData = $diaryRepository->loadForStudent($studentCode);
        $assignments = $diaryData['assignments'];
        $allDiaries = $diaryData['diaries'];

        // Tạo danh sách tuần từ các khoảng thời gian chính thức trong database.
        $formWeeks = [];
        foreach ($assignments as $assignment) {
            $startValue = (string) ($assignment['NGAY_BAT_DAU'] ?? '');
            $endValue = (string) ($assignment['NGAY_KET_THUC'] ?? '');
            $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startValue);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d', $endValue);
            if (!$start || !$end || $start->format('Y-m-d') !== $startValue || $end->format('Y-m-d') !== $endValue || $end < $start) {
                continue;
            }
            $totalDays = (int) $start->diff($end)->format('%a') + 1;
            $totalWeeks = max(1, (int) ceil($totalDays / 7));
            for ($weekNumber = 1; $weekNumber <= $totalWeeks; $weekNumber++) {
                $weekStart = $start->modify('+' . (($weekNumber - 1) * 7) . ' days');
                $weekEnd = $weekStart->modify('+6 days');
                if ($weekEnd > $end) $weekEnd = $end;
                $formWeeks[] = [
                    'assignment_code' => (string) $assignment['MA_DANG_KY'],
                    'week' => $weekNumber,
                    'value' => (string) $weekNumber,
                    'label' => 'Tuần ' . $weekNumber . ' (' . $weekStart->format('d/m/Y') . ' – ' . $weekEnd->format('d/m/Y') . ')',
                ];
            }
        }

        $filterWeek = isset($_GET['week']) && is_string($_GET['week']) ? trim($_GET['week']) : 'all';
        $validFilterValues = array_merge(['all'], array_column($diaryData['weekOptions'], 'value'));
        if (!in_array($filterWeek, $validFilterValues, true)) $filterWeek = 'all';
        $diaries = $filterWeek === 'all'
            ? $allDiaries
            : array_values(array_filter($allDiaries, static fn (array $diary): bool => $diary['FILTER_KEY'] === $filterWeek));

        $selectedAction = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';
        $selectedId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
        $selectedDiary = null;
        if (in_array($selectedAction, ['view', 'edit'], true)) {
            $selectedDiary = $selectedId !== '' ? $diaryRepository->findOwned($studentCode, $selectedId) : null;
            if ($selectedDiary === null) {
                http_response_code(404);
                $selectedAction = '';
            } elseif ($selectedAction === 'edit' && empty($selectedDiary['CAN_SUA'])) {
                $_SESSION['diary_flash'] = [
                    'type' => 'error',
                    'message' => 'Nhật ký đã được duyệt nên không thể chỉnh sửa.',
                ];
                $selectedAction = '';
                $selectedDiary = null;
            }
        }

        $formMode = isset($_SESSION['diary_form_mode']) ? (string) $_SESSION['diary_form_mode'] : '';
        $formId = isset($_SESSION['diary_form_id']) ? (string) $_SESSION['diary_form_id'] : '';
        $oldInput = is_array($_SESSION['diary_old'] ?? null) ? $_SESSION['diary_old'] : [];
        unset($_SESSION['diary_form_mode'], $_SESSION['diary_form_id'], $_SESSION['diary_old']);

        if ($formMode === 'edit' && $formId !== '') {
            $selectedDiary = $diaryRepository->findOwned($studentCode, $formId);
            if ($selectedDiary === null || empty($selectedDiary['CAN_SUA'])) {
                $formMode = '';
                $selectedDiary = null;
            }
        } elseif ($selectedAction === 'edit' && $selectedDiary !== null) {
            $formMode = 'edit';
        }
        if ($selectedDiary !== null) {
            foreach ($allDiaries as $listedDiary) {
                if ((string) $listedDiary['MA_NK'] === (string) $selectedDiary['MA_NK']) {
                    $selectedDiary['MA_DANG_KY_SUY_RA'] = $listedDiary['MA_DANG_KY_SUY_RA'];
                    $selectedDiary['TUAN'] = $listedDiary['TUAN'];
                    $selectedDiary['TEN_DOT_SUY_RA'] = $listedDiary['TEN_DOT_SUY_RA'];
                    break;
                }
            }
        }

        $flash = is_array($_SESSION['diary_flash'] ?? null) ? $_SESSION['diary_flash'] : ['type' => '', 'message' => ''];
        unset($_SESSION['diary_flash']);

        render_page('student/internship_diary', [
            'page' => $routes['nhat-ky-thuc-tap'],
            'menu' => $menu,
            'demo' => $demo,
            'assignments' => $assignments,
            'diaries' => $diaries,
            'allDiaryCount' => count($allDiaries),
            'weekOptions' => $diaryData['weekOptions'],
            'formWeeks' => $formWeeks,
            'filterWeek' => $filterWeek,
            'csrfToken' => $_SESSION['diary_csrf'],
            'flashMessage' => (string) ($flash['message'] ?? ''),
            'flashType' => (string) ($flash['type'] ?? ''),
            'formMode' => $formMode,
            'oldInput' => $oldInput,
            'selectedAction' => $selectedAction,
            'selectedDiary' => $selectedDiary,
        ]);
    } catch (Throwable $error) {
        error_log('Student internship diary page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải nhật ký thực tập lúc này. Vui lòng thử lại sau.';
    }
    exit;
}

// Trang Quản lý báo cáo thực tập: PDO, quyền sở hữu qua MA_SV, POST + CSRF + PRG.
if ($slug === 'bao-cao-thuc-tap') {
    require_once APP_PATH . '/data/student_report_management.php';
    $reportRepository = new StudentReportManagement($pdo);
    if (!isset($_SESSION['report_csrf']) || !is_string($_SESSION['report_csrf'])) {
        $_SESSION['report_csrf'] = bin2hex(random_bytes(32));
    }

    // File chỉ được stream sau khi repository JOIN báo cáo với hồ sơ thuộc sinh viên hiện tại.
    if (isset($_GET['report_action'])) {
        $reportAction = is_string($_GET['report_action']) ? $_GET['report_action'] : '';
        $reportId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
        if (!in_array($reportAction, ['preview', 'download'], true) || $reportId === '') {
            http_response_code(404);
            exit('Không tìm thấy tệp hoặc bạn không có quyền truy cập.');
        }
        try {
            $file = $reportRepository->resolveFile($studentCode, $reportId);
            if ($file === null) {
                http_response_code(404);
                exit('Tệp báo cáo không khả dụng hoặc bạn không có quyền truy cập.');
            }
            $extension = $file['extension'];
            $isPdfPreview = $extension === 'pdf' && $reportAction === 'preview';
            $mime = $extension === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            $downloadName = 'Bao-cao-' . preg_replace('/[^A-Za-z0-9_-]/', '', $reportId) . '.' . $extension;
            $disposition = $isPdfPreview ? 'inline' : 'attachment';
            header('Content-Type: ' . $mime);
            header('X-Content-Type-Options: nosniff');
            header('Content-Length: ' . (string) filesize($file['path']));
            header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
            header('Cache-Control: private, no-store, max-age=0');
            readfile($file['path']);
            exit;
        } catch (Throwable $error) {
            error_log('Student report file stream error: ' . $error->getMessage());
            http_response_code(500);
            exit('Không thể mở tệp báo cáo lúc này.');
        }
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $readReportPost = static function (string $key): string {
            return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
        };
        $submittedToken = $readReportPost('csrf_token');
        $action = $readReportPost('action');
        $reportId = $readReportPost('report_id');
        $input = [
            'ma_dang_ky' => $readReportPost('ma_dang_ky'),
            'title' => isset($_POST['title']) && is_string($_POST['title']) ? $_POST['title'] : '',
            'content' => isset($_POST['content']) && is_string($_POST['content']) ? $_POST['content'] : '',
        ];
        $returnQuery = [];
        if ($readReportPost('return_q') !== '') $returnQuery['q'] = $readReportPost('return_q');
        if (in_array($readReportPost('return_type'), ['weekly', 'periodic', 'final', 'other'], true)) $returnQuery['type'] = $readReportPost('return_type');

        if (!hash_equals($_SESSION['report_csrf'], $submittedToken)) {
            $_SESSION['report_flash'] = ['type' => 'error', 'message' => 'Phiên thao tác không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang.'];
        } else {
            try {
                if ($action === 'create') {
                    $newReportId = $reportRepository->create($studentCode, $input, $_FILES['report_file'] ?? [], ROOT_PATH . '/storage/reports');
                    $_SESSION['report_flash'] = ['type' => 'success', 'message' => 'Đã nộp báo cáo thành công. Mã báo cáo: ' . $newReportId . '.'];
                } elseif ($action === 'update' && $reportId !== '') {
                    $reportRepository->update($studentCode, $reportId, $input, $_FILES['report_file'] ?? [], ROOT_PATH . '/storage/reports');
                    $_SESSION['report_flash'] = ['type' => 'success', 'message' => 'Đã cập nhật báo cáo. Trạng thái được chuyển về “Đã nộp” để giảng viên xem xét lại.'];
                } else {
                    throw new DomainException('Thao tác báo cáo không hợp lệ.');
                }
                unset($_SESSION['report_old'], $_SESSION['report_form_mode'], $_SESSION['report_form_id']);
            } catch (DomainException $error) {
                $_SESSION['report_flash'] = ['type' => 'error', 'message' => $error->getMessage()];
                $_SESSION['report_old'] = $input;
                $_SESSION['report_form_mode'] = $action === 'update' ? 'edit' : 'create';
                $_SESSION['report_form_id'] = $reportId;
            } catch (Throwable $error) {
                error_log('Student report submit error: ' . $error->getMessage());
                $_SESSION['report_flash'] = ['type' => 'error', 'message' => 'Không thể lưu báo cáo lúc này. Vui lòng kiểm tra tệp và thử lại sau.'];
                $_SESSION['report_old'] = $input;
                $_SESSION['report_form_mode'] = $action === 'update' ? 'edit' : 'create';
                $_SESSION['report_form_id'] = $reportId;
            }
        }
        $redirectUrl = route_url('bao-cao-thuc-tap');
        if ($returnQuery !== []) $redirectUrl .= '&' . http_build_query($returnQuery);
        header('Location: ' . $redirectUrl);
        exit;
    }

    try {
        $searchQuery = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $filterType = isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : 'all';
        if (!in_array($filterType, ['all', 'weekly', 'periodic', 'final', 'other'], true)) $filterType = 'all';
        $allReports = $reportRepository->listForStudent($studentCode, $searchQuery);
        $reports = $filterType === 'all'
            ? $allReports
            : array_values(array_filter($allReports, static fn (array $row): bool => $row['LOAI_BAO_CAO'] === $filterType));
        $assignments = $reportRepository->listAssignments($studentCode);

        $formMode = isset($_SESSION['report_form_mode']) ? (string) $_SESSION['report_form_mode'] : '';
        $formId = isset($_SESSION['report_form_id']) ? (string) $_SESSION['report_form_id'] : '';
        $oldInput = is_array($_SESSION['report_old'] ?? null) ? $_SESSION['report_old'] : [];
        unset($_SESSION['report_form_mode'], $_SESSION['report_form_id'], $_SESSION['report_old']);
        $selectedReport = null;
        $requestedAction = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';
        $requestedId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
        if ($formMode === 'edit' && $formId !== '') {
            $selectedReport = $reportRepository->findOwned($studentCode, $formId);
            if (!$selectedReport || !in_array((string) $selectedReport['TRANG_THAI'], ['DA_NOP', 'YEU_CAU_NOP_LAI'], true)) {
                $formMode = '';
                $selectedReport = null;
            }
        } elseif ($requestedAction === 'edit' && $requestedId !== '') {
            $selectedReport = $reportRepository->findOwned($studentCode, $requestedId);
            if ($selectedReport && in_array((string) $selectedReport['TRANG_THAI'], ['DA_NOP', 'YEU_CAU_NOP_LAI'], true)) {
                $formMode = 'edit';
            } else {
                $selectedReport = null;
                $_SESSION['report_flash'] = ['type' => 'error', 'message' => 'Báo cáo không tồn tại, không thuộc tài khoản hoặc không còn được phép cập nhật.'];
            }
        } elseif ($formMode === 'create') {
            // Mở lại modal tạo báo cáo sau khi validation thất bại.
        }

        $flash = is_array($_SESSION['report_flash'] ?? null) ? $_SESSION['report_flash'] : ['type' => '', 'message' => ''];
        unset($_SESSION['report_flash']);
        $latestFeedback = null;
        foreach ($allReports as $report) {
            if (!empty($report['MA_DG']) && (
                $latestFeedback === null
                || (string) ($report['NGAY_DANH_GIA'] ?? '') > (string) ($latestFeedback['NGAY_DANH_GIA'] ?? '')
            )) {
                $latestFeedback = $report;
            }
        }

        render_page('student/report_management', [
            'page' => $routes['bao-cao-thuc-tap'],
            'menu' => $menu,
            'demo' => $demo,
            'reports' => $reports,
            'reportCount' => count($allReports),
            'assignments' => $assignments,
            'csrfToken' => $_SESSION['report_csrf'],
            'flashMessage' => (string) ($flash['message'] ?? ''),
            'flashType' => (string) ($flash['type'] ?? ''),
            'searchQuery' => $searchQuery,
            'filterType' => $filterType,
            'formMode' => $formMode,
            'formId' => $formId,
            'oldInput' => $oldInput,
            'selectedReport' => $selectedReport,
            'latestFeedback' => $latestFeedback,
        ]);
    } catch (Throwable $error) {
        error_log('Student report page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải danh sách báo cáo thực tập lúc này. Vui lòng thử lại sau.';
    }
    exit;
}

// Endpoint xem trước/tải xuống: GET-only, chỉ tra cứu bằng mã CV và MA_SV trong session.
if ($slug === 'quan-ly-cv' && isset($_GET['cv_action'])) {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        exit('Phương thức truy cập tệp không hợp lệ.');
    }
    try {
        require_once APP_PATH . '/data/student_cv.php';
        $repository = new StudentCvRepository($pdo);
        $cvId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
        if (!preg_match('/^CV[A-F0-9]{16}$/', $cvId)) {
            http_response_code(404);
            exit('Không tìm thấy CV hoặc bạn không có quyền truy cập.');
        }
        $cv = $repository->findOwned($studentCode, $cvId);
        if (!$cv) {
            http_response_code(404);
            exit('Không tìm thấy CV hoặc bạn không có quyền truy cập.');
        }
        $path = $repository->absolutePath((string) $cv['DUONG_DAN']);
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            http_response_code(404);
            exit('Tệp CV hiện không tồn tại trên hệ thống.');
        }
        $action = (string) $_GET['cv_action'];
        if (!in_array($action, ['preview', 'download'], true)) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ.');
        }
        $fallback = 'CV.pdf';
        $filename = (string) $cv['TEN_FILE_GOC'];
        $asciiName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: $fallback;
        $disposition = $action === 'preview' ? 'inline' : 'attachment';
        header('Content-Type: application/pdf');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . (string) filesize($path));
        header("Content-Disposition: {$disposition}; filename=\"{$asciiName}\"; filename*=UTF-8''" . rawurlencode($filename));
        header('Cache-Control: private, no-store, max-age=0');
        readfile($path);
        exit;
    } catch (Throwable $error) {
        error_log('CV stream error: ' . $error->getMessage());
        http_response_code(500);
        exit('Không thể mở tệp CV.');
    }
}

// Các thao tác thay đổi dữ liệu dùng POST + CSRF và redirect sau khi xử lý.
if ($slug === 'quan-ly-cv' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_once APP_PATH . '/data/student_cv.php';
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!isset($_SESSION['cv_csrf']) || !is_string($_SESSION['cv_csrf']) || !hash_equals($_SESSION['cv_csrf'], $token)) {
        $_SESSION['cv_flash'] = ['type' => 'error', 'message' => 'Phiên thao tác hết hạn hoặc không hợp lệ. Vui lòng tải lại trang.'];
    } else {
        try {
            $repository = new StudentCvRepository($pdo);
            $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
            if ($action === 'upload') {
                $repository->add($studentCode, $_FILES['cv_file'] ?? [], (string) ($_POST['loai_cv'] ?? ''), ROOT_PATH . '/storage/cv');
                $_SESSION['cv_flash'] = ['type' => 'success', 'message' => 'Tải CV lên thành công.'];
            } elseif ($action === 'default') {
                $cvId = isset($_POST['id']) && is_string($_POST['id']) ? trim($_POST['id']) : '';
                $repository->setDefault($studentCode, $cvId);
                $_SESSION['cv_flash'] = ['type' => 'success', 'message' => 'Đã cập nhật CV mặc định.'];
            } elseif ($action === 'delete') {
                $cvId = isset($_POST['id']) && is_string($_POST['id']) ? trim($_POST['id']) : '';
                $repository->delete($studentCode, $cvId);
                $_SESSION['cv_flash'] = ['type' => 'success', 'message' => 'Đã xóa CV.'];
            } else {
                throw new RuntimeException('Thao tác không hợp lệ.');
            }
        } catch (Throwable $error) {
            error_log('Student CV action error: ' . $error->getMessage());
            $message = $error instanceof RuntimeException ? $error->getMessage() : 'Không thể hoàn tất thao tác. Vui lòng thử lại.';
            $_SESSION['cv_flash'] = ['type' => 'error', 'message' => $message];
        }
    }
    header('Location: ' . route_url('quan-ly-cv'));
    exit;
}

if (!isset($_SESSION['cv_csrf']) || !is_string($_SESSION['cv_csrf'])) {
    $_SESSION['cv_csrf'] = bin2hex(random_bytes(32));
}

// Hồ sơ cá nhân Sinh viên: lấy dữ liệu thật và cho phép cập nhật các trường cá nhân.
if ($slug === 'ho-so-ca-nhan') {
    require_once APP_PATH . '/data/student_profile.php';
    if (!isset($_SESSION['student_profile_csrf']) || !is_string($_SESSION['student_profile_csrf'])) {
        $_SESSION['student_profile_csrf'] = bin2hex(random_bytes(32));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!hash_equals($_SESSION['student_profile_csrf'], $submittedToken)) {
            $_SESSION['student_profile_flash'] = ['type' => 'error', 'message' => 'Phiên thao tác không hợp lệ. Vui lòng tải lại trang.'];
        } elseif (($_POST['action'] ?? '') !== 'update_profile') {
            $_SESSION['student_profile_flash'] = ['type' => 'error', 'message' => 'Thao tác không hợp lệ.'];
        } else {
            try {
                $repository = new StudentProfileRepository($pdo);
                $repository->update(
                    (string) ($authUser['ma_tk'] ?? ''),
                    $studentCode,
                    [
                        'name' => (string) ($_POST['name'] ?? ''),
                        'birth_date' => (string) ($_POST['birth_date'] ?? ''),
                        'gender' => (string) ($_POST['gender'] ?? ''),
                        'email' => (string) ($_POST['email'] ?? ''),
                        'phone' => (string) ($_POST['phone'] ?? ''),
                        'address' => (string) ($_POST['address'] ?? ''),
                    ]
                );
                $_SESSION['student_profile_flash'] = ['type' => 'success', 'message' => 'Cập nhật hồ sơ cá nhân thành công.'];
            } catch (DomainException $error) {
                $_SESSION['student_profile_flash'] = ['type' => 'error', 'message' => $error->getMessage()];
            } catch (Throwable $error) {
                error_log('Student profile update error: ' . $error->getMessage());
                $_SESSION['student_profile_flash'] = ['type' => 'error', 'message' => 'Không thể cập nhật hồ sơ lúc này. Vui lòng thử lại sau.'];
            }
        }
        header('Location: ' . route_url('ho-so-ca-nhan'));
        exit;
    }

    try {
        $repository = new StudentProfileRepository($pdo);
        $profile = $repository->find((string) ($authUser['ma_tk'] ?? ''), $studentCode);
        if ($profile === null) {
            http_response_code(404);
            exit('Không tìm thấy hồ sơ sinh viên.');
        }
        $flash = is_array($_SESSION['student_profile_flash'] ?? null)
            ? $_SESSION['student_profile_flash']
            : ['type' => '', 'message' => ''];
        unset($_SESSION['student_profile_flash']);
        render_page('student/profile', [
            'page' => $routes['ho-so-ca-nhan'],
            'menu' => $menu,
            'demo' => $demo,
            'profile' => $profile,
            'editMode' => isset($_GET['edit']) && $_GET['edit'] === '1',
            'csrfToken' => $_SESSION['student_profile_csrf'],
            'flashType' => (string) ($flash['type'] ?? ''),
            'flashMessage' => (string) ($flash['message'] ?? ''),
        ]);
    } catch (Throwable $error) {
        error_log('Student profile page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải hồ sơ cá nhân lúc này.';
    }
    exit;
}

if ($slug !== '' && isset($routes[$slug])) {
    $page = $routes[$slug];
} else {
    http_response_code(404);
    $page = [
        'slug' => '404', 'title' => 'Không tìm thấy trang', 'group' => 'Hệ thống', 'view' => 'student/placeholder',
        'message' => 'Đường dẫn không tồn tại. Hãy chọn một mục trong thanh điều hướng.',
    ];
}

if ($slug === 'quan-ly-cv' && $page['view'] === 'student/cv_management') {
    try {
        require_once APP_PATH . '/data/student_cv.php';
        $cvRepository = new StudentCvRepository($pdo);
        $cvItems = $cvRepository->list($studentCode);
        $flash = $_SESSION['cv_flash'] ?? ['type' => '', 'message' => ''];
        unset($_SESSION['cv_flash']);
        render_page($page['view'], [
            'page' => $page, 'menu' => $menu, 'demo' => $demo,
            'cvItems' => $cvItems, 'cvCount' => count($cvItems),
            'csrfToken' => $_SESSION['cv_csrf'],
            'flashMessage' => (string) ($flash['message'] ?? ''),
            'flashType' => (string) ($flash['type'] ?? ''),
        ]);
    } catch (Throwable $error) {
        error_log('Student CV page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải danh sách CV. Hãy kiểm tra đã chạy migration database/migrations/001_create_cv_sinh_vien.sql hay chưa.';
    }
    exit;
}

// Trang Cài đặt tài khoản: thông tin cá nhân và đổi mật khẩu an toàn.
if ($slug === 'cai-dat-tai-khoan') {
    require_once APP_PATH . '/data/student_account_settings.php';
    if (!isset($_SESSION['account_settings_csrf']) || !is_string($_SESSION['account_settings_csrf'])) {
        $_SESSION['account_settings_csrf'] = bin2hex(random_bytes(32));
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!hash_equals($_SESSION['account_settings_csrf'], $token)) {
            $_SESSION['account_settings_flash'] = ['type' => 'error', 'message' => 'Phiên thao tác không hợp lệ. Vui lòng tải lại trang.'];
        } else {
            try {
                if (($_POST['action'] ?? '') !== 'change_password') {
                    throw new DomainException('Thao tác không hợp lệ.');
                }
                $accountCode = (string) ($authUser['ma_tk'] ?? '');
                $repository = new StudentAccountSettings($pdo);
                $repository->changePassword(
                    $accountCode,
                    $studentCode,
                    (string) ($_POST['current_password'] ?? ''),
                    (string) ($_POST['new_password'] ?? ''),
                    (string) ($_POST['confirm_password'] ?? '')
                );
                $_SESSION['account_settings_flash'] = ['type' => 'success', 'message' => 'Đổi mật khẩu thành công.'];
            } catch (DomainException $error) {
                $_SESSION['account_settings_flash'] = ['type' => 'error', 'message' => $error->getMessage()];
            } catch (Throwable $error) {
                error_log('Student account password update error: ' . $error->getMessage());
                $_SESSION['account_settings_flash'] = ['type' => 'error', 'message' => 'Không thể cập nhật mật khẩu lúc này. Vui lòng thử lại sau.'];
            }
        }
        header('Location: ' . route_url('cai-dat-tai-khoan'));
        exit;
    }
    try {
        $repository = new StudentAccountSettings($pdo);
        $account = $repository->findForStudent((string) ($authUser['ma_tk'] ?? ''), $studentCode);
        if ($account === null) {
            http_response_code(404);
            exit('Không tìm thấy thông tin tài khoản.');
        }
        $flash = $_SESSION['account_settings_flash'] ?? ['type' => '', 'message' => ''];
        unset($_SESSION['account_settings_flash']);
        render_page('student/account_settings', [
            'page' => $routes['cai-dat-tai-khoan'], 'menu' => $menu, 'demo' => $demo,
            'account' => $account, 'csrfToken' => $_SESSION['account_settings_csrf'],
            'logoutCsrfToken' => $_SESSION['logout_csrf'],
            'flashType' => (string) ($flash['type'] ?? ''),
            'flashMessage' => (string) ($flash['message'] ?? ''),
        ]);
    } catch (Throwable $error) {
        error_log('Student account settings page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải cài đặt tài khoản lúc này.';
    }
    exit;
}

// Trang Kết quả và đánh giá: chỉ lấy đánh giá công bố của báo cáo thuộc sinh viên hiện tại.
if ($slug === 'ket-qua-danh-gia') {
    try {
        require_once APP_PATH . '/data/student_results_evaluation.php';
        $repository = new StudentResultsEvaluation($pdo);
        $resultRows = $repository->listForStudent($studentCode);
        render_page('student/results_evaluation', [
            'page' => $routes['ket-qua-danh-gia'], 'menu' => $menu, 'demo' => $demo,
            'resultRows' => $resultRows,
        ]);
    } catch (Throwable $error) {
        error_log('Student results evaluation page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải kết quả và đánh giá lúc này.';
    }
    exit;
}

// Trung tâm thông báo: không giả lập trạng thái đọc hoặc xóa vì schema không lưu các trạng thái này.
if ($slug === 'thong-bao') {
    try {
        require_once APP_PATH . '/data/student_notification_center.php';
        $repository = new StudentNotificationCenter($pdo);
        $searchQuery = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $filterType = isset($_GET['type']) && is_string($_GET['type']) ? trim($_GET['type']) : '';
        if ((function_exists('mb_strlen') ? mb_strlen($searchQuery, 'UTF-8') : strlen($searchQuery)) > 150) {
            $searchQuery = function_exists('mb_substr')
                ? mb_substr($searchQuery, 0, 150, 'UTF-8')
                : substr($searchQuery, 0, 150);
        }
        if (!preg_match('/^[A-Z0-9_]{0,50}$/', $filterType)) $filterType = '';
        $notifications = $repository->listForStudent($studentCode, $searchQuery, $filterType);
        $categories = $repository->categories($studentCode);
        render_page('student/notification_center', [
            'page' => $routes['thong-bao'], 'menu' => $menu, 'demo' => $demo,
            'notifications' => $notifications, 'categories' => $categories,
            'searchQuery' => $searchQuery, 'filterType' => $filterType,
        ]);
    } catch (Throwable $error) {
        error_log('Student notification center page error: ' . $error->getMessage());
        http_response_code(500);
        echo 'Không thể tải trung tâm thông báo lúc này.';
    }
    exit;
}

// Chi tiết đơn ứng tuyển doanh nghiệp chưa thể truy vấn: schema không có bảng đơn ứng tuyển.
if ($slug === 'chi-tiet-don-ung-tuyen') {
    render_page('student/application_detail_unavailable', [
        'page' => $routes['chi-tiet-don-ung-tuyen'], 'menu' => $menu, 'demo' => $demo,
    ]);
    exit;
}

render_page($page['view'], ['page' => $page, 'menu' => $menu, 'demo' => $demo]);

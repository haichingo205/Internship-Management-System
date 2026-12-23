<?php
declare(strict_types=1);

/**
 * Repository báo cáo thực tập. Mọi truy vấn báo cáo đều xác minh MA_SV qua
 * DANG_KY_THUC_TAP; file chỉ được phục vụ từ storage/reports/{MA_SV}.
 */
final class StudentReportManagement
{
    private const OFFICIAL_ASSIGNMENT_STATUSES = ['DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH'];
    private const EDITABLE_REPORT_STATUSES = ['DA_NOP', 'YEU_CAU_NOP_LAI'];
    private const MAX_FILE_SIZE = 15 * 1024 * 1024;

    public function __construct(private PDO $pdo)
    {
    }

    public function listForStudent(string $studentCode, string $search = ''): array
    {
        $sql = <<<'SQL'
SELECT BC.MA_BC, BC.MA_DANG_KY, BC.TIEU_DE, BC.NOI_DUNG, BC.FILE_DINH_KEM,
       BC.NGAY_NOP, BC.TRANG_THAI, BC.CREATED_AT, BC.UPDATED_AT,
       DK.MA_DOT,
       DG.MA_DG, DG.DIEM, DG.NHAN_XET, DG.NGAY_DANH_GIA,
       GV.HO_TEN AS TEN_GIANG_VIEN
FROM BAO_CAO_THUC_TAP BC
INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
LEFT JOIN DANH_GIA_THUC_TAP DG
  ON DG.MA_DG = (
      SELECT DG2.MA_DG
      FROM DANH_GIA_THUC_TAP DG2
      WHERE DG2.MA_BC = BC.MA_BC AND DG2.TRANG_THAI = 'DA_CONG_BO'
      ORDER BY DG2.NGAY_DANH_GIA DESC, DG2.CREATED_AT DESC, DG2.MA_DG DESC
      LIMIT 1
  )
LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DG.MA_GV
WHERE DK.MA_SV = :student_code
SQL;
        $params = ['student_code' => $studentCode];
        $search = trim($search);
        if ($search !== '') {
            $sql .= " AND (BC.TIEU_DE LIKE :search_title OR BC.NOI_DUNG LIKE :search_content OR BC.MA_BC LIKE :search_code)";
            $needle = '%' . $search . '%';
            $params['search_title'] = $needle;
            $params['search_content'] = $needle;
            $params['search_code'] = $needle;
        }
        $sql .= ' ORDER BY BC.NGAY_NOP DESC, BC.CREATED_AT DESC, BC.MA_BC DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($reports as &$report) {
            $report['LOAI_BAO_CAO'] = self::classifyTitle((string) $report['TIEU_DE']);
            $report['CAN_CAP_NHAT'] = in_array((string) $report['TRANG_THAI'], self::EDITABLE_REPORT_STATUSES, true);
            $report['FILE_AVAILABLE'] = $this->absolutePath($studentCode, (string) ($report['FILE_DINH_KEM'] ?? '')) !== '';
        }
        unset($report);

        return $reports;
    }

    public function listAssignments(string $studentCode): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DK.MA_DANG_KY, DK.MA_DOT, DK.TRANG_THAI,
                    DT.TEN_DOT, DT.NGAY_BAT_DAU, DT.NGAY_KET_THUC,
                    TT.TIEU_DE AS TEN_TIN
             FROM DANG_KY_THUC_TAP DK
             INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT = DK.MA_DOT
             LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
             WHERE DK.MA_SV = :student_code
               AND DK.TRANG_THAI IN ('DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH')
             ORDER BY DT.NGAY_BAT_DAU DESC, DK.CREATED_AT DESC"
        );
        $stmt->execute(['student_code' => $studentCode]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findOwned(string $studentCode, string $reportCode): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT BC.MA_BC, BC.MA_DANG_KY, BC.TIEU_DE, BC.NOI_DUNG, BC.FILE_DINH_KEM,
                    BC.NGAY_NOP, BC.TRANG_THAI, BC.CREATED_AT, BC.UPDATED_AT
             FROM BAO_CAO_THUC_TAP BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
             WHERE BC.MA_BC = :report_code AND DK.MA_SV = :student_code
             LIMIT 1'
        );
        $stmt->execute(['report_code' => $reportCode, 'student_code' => $studentCode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $studentCode, array $input, array $file, string $storageRoot): string
    {
        $validated = $this->validateInput($input);
        $assignmentCode = self::clean($input['ma_dang_ky'] ?? '');
        $reportCode = 'BC' . strtoupper(bin2hex(random_bytes(8)));
        $uploaded = null;
        $destination = null;

        $this->pdo->beginTransaction();
        try {
            $assignment = $this->lockOwnedOfficialAssignment($studentCode, $assignmentCode);
            if (!$assignment) {
                throw new DomainException('Hồ sơ thực tập không hợp lệ hoặc không thuộc tài khoản của bạn.');
            }

            if (self::hasUpload($file)) {
                $uploaded = $this->validateUpload($file);
                $destination = $this->storeUpload($studentCode, $uploaded, $storageRoot);
            }

            $relativePath = $destination === null ? null : $this->relativePath($studentCode, $destination);
            $stmt = $this->pdo->prepare(
                "INSERT INTO BAO_CAO_THUC_TAP
                    (MA_BC, MA_DANG_KY, TIEU_DE, NOI_DUNG, FILE_DINH_KEM, NGAY_NOP, TRANG_THAI)
                 VALUES (:report_code, :assignment_code, :title, :content, :file_path, NOW(), 'DA_NOP')"
            );
            $stmt->execute([
                'report_code' => $reportCode,
                'assignment_code' => $assignmentCode,
                'title' => $validated['title'],
                'content' => $validated['content'],
                'file_path' => $relativePath,
            ]);
            $this->pdo->commit();
            return $reportCode;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($destination !== null && is_file($destination)) @unlink($destination);
            throw $error;
        }
    }

    public function update(string $studentCode, string $reportCode, array $input, array $file, string $storageRoot): void
    {
        $validated = $this->validateInput($input);
        $newDestination = null;
        $oldRelativePath = null;
        $hasNewFile = self::hasUpload($file);

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "SELECT BC.MA_BC, BC.MA_DANG_KY, BC.FILE_DINH_KEM, BC.TRANG_THAI
                 FROM BAO_CAO_THUC_TAP BC
                 INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
                 WHERE BC.MA_BC = :report_code AND DK.MA_SV = :student_code
                 FOR UPDATE"
            );
            $stmt->execute(['report_code' => $reportCode, 'student_code' => $studentCode]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                throw new DomainException('Không tìm thấy báo cáo hoặc bạn không có quyền cập nhật.');
            }
            if (!in_array((string) $existing['TRANG_THAI'], self::EDITABLE_REPORT_STATUSES, true)) {
                throw new DomainException('Báo cáo đang được chấm hoặc đã chấm nên không thể cập nhật.');
            }
            if (!$this->lockOwnedOfficialAssignment($studentCode, (string) $existing['MA_DANG_KY'])) {
                throw new DomainException('Hồ sơ thực tập gắn với báo cáo không còn hợp lệ để cập nhật.');
            }

            if ($hasNewFile) {
                $uploaded = $this->validateUpload($file);
                $newDestination = $this->storeUpload($studentCode, $uploaded, $storageRoot);
            }

            $oldRelativePath = (string) ($existing['FILE_DINH_KEM'] ?? '');
            $newRelativePath = $hasNewFile
                ? $this->relativePath($studentCode, (string) $newDestination)
                : ($oldRelativePath !== '' ? $oldRelativePath : null);

            $update = $this->pdo->prepare(
                "UPDATE BAO_CAO_THUC_TAP
                 SET TIEU_DE = :title,
                     NOI_DUNG = :content,
                     FILE_DINH_KEM = :file_path,
                     NGAY_NOP = NOW(),
                     TRANG_THAI = 'DA_NOP'
                 WHERE MA_BC = :report_code"
            );
            $update->execute([
                'title' => $validated['title'],
                'content' => $validated['content'],
                'file_path' => $newRelativePath,
                'report_code' => $reportCode,
            ]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($newDestination !== null && is_file($newDestination)) @unlink($newDestination);
            throw $error;
        }

        if ($hasNewFile && $oldRelativePath !== '') {
            $oldPath = $this->absolutePath($studentCode, $oldRelativePath);
            if ($oldPath !== '' && is_file($oldPath) && !@unlink($oldPath)) {
                error_log('Unable to remove replaced report file after commit: ' . $oldPath);
            }
        }
    }

    public function resolveFile(string $studentCode, string $reportCode): ?array
    {
        $report = $this->findOwned($studentCode, $reportCode);
        if (!$report) return null;
        $path = $this->absolutePath($studentCode, (string) ($report['FILE_DINH_KEM'] ?? ''));
        if ($path === '' || !is_file($path) || !is_readable($path)) return null;
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'docx'], true)) return null;
        return ['path' => $path, 'extension' => $extension, 'report' => $report];
    }

    public static function classifyTitle(string $title): string
    {
        $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) : $title;
        $normalized = strtolower($ascii !== false ? $ascii : $title);
        if (str_contains($normalized, 'tong ket') || str_contains($normalized, 'cuoi ky')) return 'final';
        if (str_contains($normalized, 'giua ky') || str_contains($normalized, 'dinh ky')) return 'periodic';
        if (str_contains($normalized, 'tuan')) return 'weekly';
        return 'other';
    }

    public static function typeLabel(string $type): string
    {
        return [
            'weekly' => 'Báo cáo tuần',
            'periodic' => 'Báo cáo định kỳ',
            'final' => 'Báo cáo tổng kết',
            'other' => 'Báo cáo khác',
        ][$type] ?? 'Báo cáo khác';
    }

    public static function statusLabel(string $status): string
    {
        return [
            'DA_NOP' => 'Đã nộp',
            'DANG_CHAM' => 'Đang được chấm',
            'DA_CHAM' => 'Đã chấm',
            'YEU_CAU_NOP_LAI' => 'Yêu cầu nộp lại',
        ][$status] ?? $status;
    }

    public static function statusClass(string $status): string
    {
        return match ($status) {
            'DA_NOP' => 'report-status-submitted',
            'DANG_CHAM' => 'report-status-reviewing',
            'DA_CHAM' => 'report-status-graded',
            'YEU_CAU_NOP_LAI' => 'report-status-revision',
            default => 'report-status-muted',
        };
    }

    private function lockOwnedOfficialAssignment(string $studentCode, string $assignmentCode): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT MA_DANG_KY, TRANG_THAI
             FROM DANG_KY_THUC_TAP
             WHERE MA_DANG_KY = :assignment_code
               AND MA_SV = :student_code
               AND TRANG_THAI IN ('DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH')
             FOR UPDATE"
        );
        $stmt->execute(['assignment_code' => $assignmentCode, 'student_code' => $studentCode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function validateInput(array $input): array
    {
        $title = trim(is_string($input['title'] ?? null) ? $input['title'] : '');
        $content = trim(is_string($input['content'] ?? null) ? $input['content'] : '');
        if (function_exists('mb_strlen')) {
            $titleLength = mb_strlen($title, 'UTF-8');
        } else {
            preg_match_all('/./us', $title, $characters);
            $titleLength = count($characters[0] ?? []);
        }
        if ($title === '' || $titleLength > 255) {
            throw new DomainException('Tiêu đề báo cáo là bắt buộc và không được vượt quá 255 ký tự.');
        }
        if ($content === '') {
            throw new DomainException('Vui lòng nhập nội dung báo cáo.');
        }
        return ['title' => $title, 'content' => $content];
    }

    private static function hasUpload(array $file): bool
    {
        if (!array_key_exists('error', $file)) return false;
        if (is_array($file['error'])) return true;
        return (int) $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    private function validateUpload(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (is_array($error) || (!is_int($error) && !ctype_digit((string) $error))) {
            throw new DomainException('Thông tin tệp tải lên không hợp lệ.');
        }
        $error = (int) $error;
        if ($error !== UPLOAD_ERR_OK) {
            throw new DomainException(match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Tệp vượt quá giới hạn dung lượng 15 MB.',
                UPLOAD_ERR_PARTIAL => 'Tệp chỉ được tải lên một phần. Vui lòng thử lại.',
                UPLOAD_ERR_NO_FILE => 'Vui lòng chọn tệp PDF hoặc DOCX.',
                default => 'Không thể tải tệp lên. Vui lòng thử lại.',
            });
        }
        $tmp = is_string($file['tmp_name'] ?? null) ? $file['tmp_name'] : '';
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new DomainException('Tệp tải lên không hợp lệ.');
        }
        $size = filesize($tmp);
        if ($size === false || $size < 1 || $size > self::MAX_FILE_SIZE) {
            throw new DomainException('Tệp phải có dung lượng lớn hơn 0 và không vượt quá 15 MB.');
        }
        $originalName = str_replace(["\0", '/', '\\'], '_', (string) ($file['name'] ?? ''));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'docx'], true)) {
            throw new DomainException('Chỉ chấp nhận tệp PDF hoặc DOCX.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if ($extension === 'pdf') {
            if ($mime !== 'application/pdf') {
                throw new DomainException('Nội dung tệp không phải PDF hợp lệ.');
            }
            $handle = fopen($tmp, 'rb');
            $signature = $handle ? fread($handle, 5) : false;
            if ($handle) fclose($handle);
            if ($signature !== '%PDF-') {
                throw new DomainException('Chữ ký tệp PDF không hợp lệ.');
            }
        } else {
            $allowedMimes = [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/x-zip',
            ];
            if (!in_array($mime, $allowedMimes, true)) {
                throw new DomainException('MIME type của tệp DOCX không hợp lệ.');
            }
            if (!class_exists(ZipArchive::class)) {
                throw new DomainException('Máy chủ chưa hỗ trợ kiểm tra DOCX an toàn (thiếu PHP ZipArchive). Vui lòng dùng PDF hoặc bật extension zip.');
            }
            $zip = new ZipArchive();
            if ($zip->open($tmp) !== true) {
                throw new DomainException('Tệp DOCX không phải gói Office hợp lệ.');
            }
            $validDocx = $zip->locateName('[Content_Types].xml') !== false
                && $zip->locateName('word/document.xml') !== false;
            $uncompressedTotal = 0;
            if ($validDocx) {
                for ($index = 0; $index < $zip->numFiles; $index++) {
                    $entry = $zip->statIndex($index);
                    if (!is_array($entry) || str_contains((string) ($entry['name'] ?? ''), '../')) {
                        $validDocx = false;
                        break;
                    }
                    $uncompressedTotal += (int) ($entry['size'] ?? 0);
                    if ($uncompressedTotal > 50 * 1024 * 1024) {
                        $validDocx = false;
                        break;
                    }
                }
            }
            $zip->close();
            if (!$validDocx) {
                throw new DomainException('Cấu trúc DOCX không hợp lệ hoặc thiếu nội dung tài liệu.');
            }
        }
        return ['tmp' => $tmp, 'extension' => $extension, 'size' => $size];
    }

    private function storeUpload(string $studentCode, array $upload, string $storageRoot): string
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $studentCode)) {
            throw new DomainException('Mã sinh viên trong phiên đăng nhập không hợp lệ.');
        }
        $directory = rtrim($storageRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $studentCode;
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu báo cáo.');
        }
        $storedName = bin2hex(random_bytes(24)) . '.' . $upload['extension'];
        $destination = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($upload['tmp'], $destination)) {
            throw new RuntimeException('Không thể lưu tệp báo cáo lên máy chủ.');
        }
        @chmod($destination, 0600);
        return $destination;
    }

    private function relativePath(string $studentCode, string $absolutePath): string
    {
        $prefix = rtrim(ROOT_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'reports' . DIRECTORY_SEPARATOR . $studentCode . DIRECTORY_SEPARATOR;
        if (!str_starts_with($absolutePath, $prefix)) {
            throw new RuntimeException('Đường dẫn lưu báo cáo không hợp lệ.');
        }
        return 'storage/reports/' . $studentCode . '/' . basename($absolutePath);
    }

    private function absolutePath(string $studentCode, string $relativePath): string
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $studentCode) || str_contains($relativePath, "\0")) return '';
        $expectedPrefix = 'storage/reports/' . $studentCode . '/';
        if (!str_starts_with($relativePath, $expectedPrefix)) return '';
        $reportsRoot = realpath(ROOT_PATH . '/storage/reports');
        $root = realpath(ROOT_PATH . '/storage/reports/' . $studentCode);
        if ($reportsRoot === false || $root === false || !str_starts_with($root, $reportsRoot . DIRECTORY_SEPARATOR)) return '';
        $candidate = realpath(ROOT_PATH . '/' . $relativePath);
        if ($candidate === false || !str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)) return '';
        return $candidate;
    }

    private static function clean(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}

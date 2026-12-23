<?php
declare(strict_types=1);

/**
 * Các nghiệp vụ dữ liệu CV. Mọi thao tác đều giới hạn theo MA_SV lấy từ session.
 */
final class StudentCvRepository
{
    public function __construct(private PDO $pdo) {}

    public function list(string $studentCode): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT MA_CV, TEN_FILE_GOC, TEN_FILE_LUU, DUONG_DAN, DUNG_LUONG,
                    LOAI_CV, LA_MAC_DINH, CREATED_AT, UPDATED_AT
             FROM CV_SINH_VIEN
             WHERE MA_SV = :ma_sv
             ORDER BY LA_MAC_DINH DESC, CREATED_AT DESC'
        );
        $stmt->execute(['ma_sv' => $studentCode]);
        return $stmt->fetchAll();
    }

    public function findOwned(string $studentCode, string $cvId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT MA_CV, MA_SV, TEN_FILE_GOC, TEN_FILE_LUU, DUONG_DAN, DUNG_LUONG,
                    LOAI_CV, LA_MAC_DINH, CREATED_AT, UPDATED_AT
             FROM CV_SINH_VIEN WHERE MA_CV = :ma_cv AND MA_SV = :ma_sv LIMIT 1'
        );
        $stmt->execute(['ma_cv' => $cvId, 'ma_sv' => $studentCode]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function add(string $studentCode, array $file, string $category, string $storageRoot): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $studentCode)) {
            throw new RuntimeException('Mã sinh viên trong phiên đăng nhập không hợp lệ.');
        }
        if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadError((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > 10 * 1024 * 1024) {
            throw new RuntimeException('Tệp phải có dung lượng lớn hơn 0 và không vượt quá 10 MB.');
        }
        $original = $this->safeOriginalName((string) ($file['name'] ?? ''));
        if (strtolower(pathinfo($original, PATHINFO_EXTENSION)) !== 'pdf') {
            throw new RuntimeException('Chỉ chấp nhận tệp có định dạng PDF.');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }
        // Không tin kích thước do trình duyệt gửi trong $_FILES['size']; đo trực tiếp file tạm.
        $actualSize = filesize($tmp);
        if ($actualSize === false || $actualSize < 1 || $actualSize > 10 * 1024 * 1024) {
            throw new RuntimeException('Tệp phải có dung lượng lớn hơn 0 và không vượt quá 10 MB.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if ($finfo->file($tmp) !== 'application/pdf') {
            throw new RuntimeException('Nội dung tệp không phải PDF hợp lệ.');
        }
        $handle = fopen($tmp, 'rb');
        $signature = $handle ? fread($handle, 5) : false;
        if ($handle) fclose($handle);
        if ($signature !== '%PDF-') {
            throw new RuntimeException('Chữ ký tệp PDF không hợp lệ.');
        }
        $category = trim($category);
        if ($category === '' || (function_exists('mb_strlen') ? mb_strlen($category, 'UTF-8') : strlen($category)) > 100) {
            throw new RuntimeException('Vui lòng nhập loại CV (tối đa 100 ký tự).');
        }

        $directory = rtrim($storageRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $studentCode;
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu CV.');
        }
        $storedName = bin2hex(random_bytes(24)) . '.pdf';
        $destination = $directory . DIRECTORY_SEPARATOR . $storedName;

        $this->pdo->beginTransaction();
        try {
            // Khóa dòng sinh viên để tuần tự hóa các request upload của cùng một người.
            $lock = $this->pdo->prepare('SELECT MA_SV FROM SINH_VIEN WHERE MA_SV = :ma_sv FOR UPDATE');
            $lock->execute(['ma_sv' => $studentCode]);
            if (!$lock->fetchColumn()) {
                throw new RuntimeException('Không tìm thấy sinh viên đang đăng nhập.');
            }
            $count = $this->pdo->prepare('SELECT COUNT(*) FROM CV_SINH_VIEN WHERE MA_SV = :ma_sv');
            $count->execute(['ma_sv' => $studentCode]);
            if ((int) $count->fetchColumn() >= 5) {
                throw new RuntimeException('Bạn đã đạt giới hạn tối đa 5 CV.');
            }
            if (!move_uploaded_file($tmp, $destination)) {
                throw new RuntimeException('Không thể lưu tệp CV lên máy chủ.');
            }
            chmod($destination, 0600);
            $hasDefault = $this->pdo->prepare('SELECT COUNT(*) FROM CV_SINH_VIEN WHERE MA_SV = :ma_sv AND LA_MAC_DINH = 1');
            $hasDefault->execute(['ma_sv' => $studentCode]);
            $isDefault = (int) $hasDefault->fetchColumn() === 0 ? 1 : 0;

            $insert = $this->pdo->prepare(
                'INSERT INTO CV_SINH_VIEN
                 (MA_CV, MA_SV, TEN_FILE_GOC, TEN_FILE_LUU, DUONG_DAN, DUNG_LUONG, LOAI_CV, LA_MAC_DINH)
                 VALUES (:id, :student, :original, :stored, :path, :size, :category, :is_default)'
            );
            $insert->execute([
                'id' => 'CV' . strtoupper(bin2hex(random_bytes(8))),
                'student' => $studentCode,
                'original' => $original,
                'stored' => $storedName,
                'path' => 'storage/cv/' . $studentCode . '/' . $storedName,
                'size' => (int) $actualSize,
                'category' => $category,
                'is_default' => $isDefault,
            ]);
            $this->pdo->commit();
            return ['name' => $original, 'size' => (int) filesize($destination)];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if (is_file($destination)) @unlink($destination);
            throw $e;
        }
    }

    public function setDefault(string $studentCode, string $cvId): void
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT MA_SV FROM SINH_VIEN WHERE MA_SV = :ma_sv FOR UPDATE');
            $lock->execute(['ma_sv' => $studentCode]);
            if (!$lock->fetchColumn()) throw new RuntimeException('Không tìm thấy sinh viên.');
            $owned = $this->findOwned($studentCode, $cvId);
            if (!$owned) throw new RuntimeException('Không tìm thấy CV hoặc bạn không có quyền thao tác.');
            $reset = $this->pdo->prepare('UPDATE CV_SINH_VIEN SET LA_MAC_DINH = 0 WHERE MA_SV = :ma_sv');
            $reset->execute(['ma_sv' => $studentCode]);
            $set = $this->pdo->prepare('UPDATE CV_SINH_VIEN SET LA_MAC_DINH = 1 WHERE MA_CV = :id AND MA_SV = :ma_sv');
            $set->execute(['id' => $cvId, 'ma_sv' => $studentCode]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(string $studentCode, string $cvId): void
    {
        $this->pdo->beginTransaction();
        $path = null;
        $quarantinePath = null;
        try {
            $lock = $this->pdo->prepare('SELECT MA_SV FROM SINH_VIEN WHERE MA_SV = :ma_sv FOR UPDATE');
            $lock->execute(['ma_sv' => $studentCode]);
            if (!$lock->fetchColumn()) {
                throw new RuntimeException('Không tìm thấy sinh viên.');
            }

            $cv = $this->findOwned($studentCode, $cvId);
            if (!$cv) {
                throw new RuntimeException('Không tìm thấy CV hoặc bạn không có quyền thao tác.');
            }

            $path = $this->absolutePath((string) $cv['DUONG_DAN']);
            // Đổi tên file sang vùng cách ly trước khi xóa DB để có thể khôi phục nếu transaction lỗi.
            if ($path !== '' && is_file($path)) {
                $quarantinePath = dirname($path) . DIRECTORY_SEPARATOR
                    . '.deleting-' . bin2hex(random_bytes(12)) . '.pdf';
                if (!@rename($path, $quarantinePath)) {
                    throw new RuntimeException('Không thể chuẩn bị xóa tệp CV. Vui lòng thử lại.');
                }
            }

            $delete = $this->pdo->prepare(
                'DELETE FROM CV_SINH_VIEN WHERE MA_CV = :id AND MA_SV = :ma_sv'
            );
            $delete->execute(['id' => $cvId, 'ma_sv' => $studentCode]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Không thể xóa CV hoặc CV không còn tồn tại.');
            }

            if ((int) $cv['LA_MAC_DINH'] === 1) {
                $next = $this->pdo->prepare(
                    'SELECT MA_CV FROM CV_SINH_VIEN
                     WHERE MA_SV = :ma_sv
                     ORDER BY CREATED_AT DESC, MA_CV DESC
                     LIMIT 1'
                );
                $next->execute(['ma_sv' => $studentCode]);
                $nextId = $next->fetchColumn();
                if ($nextId) {
                    $set = $this->pdo->prepare(
                        'UPDATE CV_SINH_VIEN SET LA_MAC_DINH = 1
                         WHERE MA_CV = :id AND MA_SV = :ma_sv'
                    );
                    $set->execute(['id' => $nextId, 'ma_sv' => $studentCode]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($quarantinePath !== null && is_file($quarantinePath) && $path !== null) {
                if (!@rename($quarantinePath, $path)) {
                    error_log('Unable to restore quarantined CV after rollback: ' . $quarantinePath);
                }
            }
            throw $e;
        }

        if ($quarantinePath !== null && is_file($quarantinePath) && !@unlink($quarantinePath)) {
            error_log('Unable to remove quarantined CV after database deletion: ' . $quarantinePath);
        } elseif ($path !== null && $path !== '' && !file_exists($path)) {
            // File đã được chuyển vào quarantine và xóa sau commit; không cần xử lý thêm.
        }
    }

    public function absolutePath(string $relative): string
    {
        $root = realpath(ROOT_PATH . '/storage/cv');
        if ($root === false || str_contains($relative, "\0")) return '';
        $candidate = ROOT_PATH . '/' . ltrim($relative, '/\\');
        $real = realpath($candidate);
        if ($real === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) return '';
        return $real;
    }

    private function safeOriginalName(string $name): string
    {
        $name = str_replace(["\0", '/', '\\'], '_', $name);
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name);
        if ($name === '') $name = 'CV.pdf';
        return function_exists('mb_substr') ? mb_substr($name, 0, 240, 'UTF-8') : substr($name, 0, 240);
    }

    private function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Tệp vượt quá giới hạn dung lượng cho phép.',
            UPLOAD_ERR_PARTIAL => 'Tệp chỉ được tải lên một phần. Vui lòng thử lại.',
            UPLOAD_ERR_NO_FILE => 'Vui lòng chọn tệp PDF.',
            default => 'Không thể tải tệp lên. Vui lòng thử lại.',
        };
    }
}

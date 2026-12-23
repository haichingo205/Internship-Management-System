<?php
declare(strict_types=1);

final class StudentAccountSettings
{
    public function __construct(private PDO $pdo) {}

    public function findForStudent(string $accountCode, string $studentCode): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT TK.MA_TK, TK.TEN_DANG_NHAP, TK.VAI_TRO, TK.TRANG_THAI,
                    SV.MA_SV, SV.HO_TEN, SV.EMAIL, SV.SDT, SV.LOP, SV.KHOA_HOC
             FROM TAI_KHOAN TK
             INNER JOIN SINH_VIEN SV ON SV.MA_TK = TK.MA_TK
             WHERE TK.MA_TK = :account_code AND SV.MA_SV = :student_code
               AND TK.VAI_TRO = \'SINH_VIEN\'
             LIMIT 1'
        );
        $stmt->execute(['account_code' => $accountCode, 'student_code' => $studentCode]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function changePassword(string $accountCode, string $studentCode, string $current, string $new, string $confirm): void
    {
        if ($current === '' || $new === '' || $confirm === '') {
            throw new DomainException('Vui lòng nhập đầy đủ các trường mật khẩu.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($new, 'UTF-8') : strlen($new)) < 8
            || !preg_match('/[A-Z]/', $new)
            || !preg_match('/[a-z]/', $new)
            || !preg_match('/[0-9]/', $new)) {
            throw new DomainException('Mật khẩu mới cần tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và chữ số.');
        }
        if (!hash_equals($new, $confirm)) {
            throw new DomainException('Mật khẩu xác nhận không trùng khớp.');
        }
        if (hash_equals($current, $new)) {
            throw new DomainException('Mật khẩu mới phải khác mật khẩu hiện tại.');
        }

        $stmt = $this->pdo->prepare(
            'SELECT TK.MAT_KHAU
             FROM TAI_KHOAN TK
             INNER JOIN SINH_VIEN SV ON SV.MA_TK = TK.MA_TK
             WHERE TK.MA_TK = :account_code AND SV.MA_SV = :student_code
               AND TK.VAI_TRO = \'SINH_VIEN\'
             LIMIT 1'
        );
        $stmt->execute(['account_code' => $accountCode, 'student_code' => $studentCode]);
        $hash = $stmt->fetchColumn();
        if (!is_string($hash) || !password_verify($current, $hash)) {
            throw new DomainException('Mật khẩu hiện tại không chính xác.');
        }

        $update = $this->pdo->prepare(
            'UPDATE TAI_KHOAN
             SET MAT_KHAU = :password_hash
             WHERE MA_TK = :account_code AND VAI_TRO = \'SINH_VIEN\''
        );
        $update->execute([
            'password_hash' => password_hash($new, PASSWORD_DEFAULT),
            'account_code' => $accountCode,
        ]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException('Không thể cập nhật mật khẩu tài khoản.');
        }
    }
}

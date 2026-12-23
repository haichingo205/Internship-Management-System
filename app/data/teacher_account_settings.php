<?php
declare(strict_types=1);

final class TeacherAccountSettingsRepository
{
    public function __construct(private PDO $pdo) {}

    public function find(string $accountId, string $teacherId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT TK.MA_TK,TK.TEN_DANG_NHAP,TK.VAI_TRO,TK.TRANG_THAI,TK.NGAY_TAO,
                    GV.MA_GV,GV.HO_TEN,GV.HOC_VI,GV.EMAIL,GV.SDT,GV.MA_NGANH,NG.TEN_NGANH
             FROM TAI_KHOAN TK
             INNER JOIN GIANG_VIEN GV ON GV.MA_TK=TK.MA_TK
             INNER JOIN NGANH NG ON NG.MA_NGANH=GV.MA_NGANH
             WHERE TK.MA_TK=:account_id AND GV.MA_GV=:teacher_id AND TK.VAI_TRO='GIANG_VIEN'
             LIMIT 1"
        );
        $stmt->execute(['account_id'=>$accountId,'teacher_id'=>$teacherId]);
        $row=$stmt->fetch();
        if (!$row) throw new DomainException('Không tìm thấy tài khoản giảng viên.');
        return $row;
    }

    public function changePassword(string $accountId, string $teacherId, string $current, string $new, string $confirm): void
    {
        if ($current === '' || $new === '' || $confirm === '') {
            throw new DomainException('Vui lòng nhập đầy đủ các trường mật khẩu.');
        }
        $length = function_exists('mb_strlen') ? mb_strlen($new,'UTF-8') : strlen($new);
        if ($length < 8 || !preg_match('/[A-Z]/',$new) || !preg_match('/[a-z]/',$new) || !preg_match('/[0-9]/',$new)) {
            throw new DomainException('Mật khẩu mới cần tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và chữ số.');
        }
        if (!hash_equals($new,$confirm)) throw new DomainException('Mật khẩu xác nhận không trùng khớp.');
        if (hash_equals($current,$new)) throw new DomainException('Mật khẩu mới phải khác mật khẩu hiện tại.');

        $this->pdo->beginTransaction();
        try {
            $stmt=$this->pdo->prepare(
                "SELECT TK.MAT_KHAU FROM TAI_KHOAN TK
                 INNER JOIN GIANG_VIEN GV ON GV.MA_TK=TK.MA_TK
                 WHERE TK.MA_TK=:account_id AND GV.MA_GV=:teacher_id
                   AND TK.VAI_TRO='GIANG_VIEN' AND TK.TRANG_THAI='HOAT_DONG'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute(['account_id'=>$accountId,'teacher_id'=>$teacherId]);
            $hash=$stmt->fetchColumn();
            if (!is_string($hash) || !password_verify($current,$hash)) {
                throw new DomainException('Mật khẩu hiện tại không chính xác.');
            }
            $update=$this->pdo->prepare(
                "UPDATE TAI_KHOAN SET MAT_KHAU=:password_hash
                 WHERE MA_TK=:account_id AND VAI_TRO='GIANG_VIEN' AND TRANG_THAI='HOAT_DONG'"
            );
            $update->execute(['password_hash'=>password_hash($new,PASSWORD_DEFAULT),'account_id'=>$accountId]);
            if ($update->rowCount() !== 1) throw new RuntimeException('Không thể cập nhật mật khẩu tài khoản.');
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }
}

<?php
declare(strict_types=1);

final class TeacherProfileRepository
{
    public function __construct(private PDO $pdo) {}

    public function find(string $accountId, string $teacherId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT GV.MA_GV, GV.MA_TK, GV.HO_TEN, GV.HOC_VI, GV.EMAIL, GV.SDT,
                    GV.MA_NGANH, NG.TEN_NGANH, TK.TEN_DANG_NHAP, TK.VAI_TRO,
                    TK.TRANG_THAI, TK.NGAY_TAO
             FROM GIANG_VIEN GV
             INNER JOIN TAI_KHOAN TK ON TK.MA_TK=GV.MA_TK
             INNER JOIN NGANH NG ON NG.MA_NGANH=GV.MA_NGANH
             WHERE GV.MA_GV=:gv AND GV.MA_TK=:tk AND TK.VAI_TRO='GIANG_VIEN'
             LIMIT 1"
        );
        $stmt->execute(['gv'=>$teacherId, 'tk'=>$accountId]);
        $row = $stmt->fetch();
        if (!$row) throw new DomainException('Không tìm thấy hồ sơ giảng viên.');
        $count = $this->pdo->prepare("SELECT COUNT(DISTINCT MA_SV) FROM DANG_KY_THUC_TAP WHERE MA_GV=:gv");
        $count->execute(['gv'=>$teacherId]);
        $row['TOTAL_STUDENTS'] = (int)$count->fetchColumn();
        return $row;
    }

    public function update(string $accountId, string $teacherId, array $input): void
    {
        $name = trim((string)($input['ho_ten'] ?? ''));
        $degree = trim((string)($input['hoc_vi'] ?? ''));
        $phone = trim((string)($input['sdt'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        if ($name === '' || (function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name)) > 100) {
            throw new InvalidArgumentException('Họ tên không được để trống và tối đa 100 ký tự.');
        }
        if ($degree === '' || (function_exists('mb_strlen') ? mb_strlen($degree, 'UTF-8') : strlen($degree)) > 50) {
            throw new InvalidArgumentException('Học vị không hợp lệ (tối đa 50 ký tự).');
        }
        if (!preg_match('/^[0-9+().\-\s]{8,20}$/', $phone)) throw new InvalidArgumentException('Số điện thoại không hợp lệ.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) throw new InvalidArgumentException('Email không hợp lệ.');

        $duplicate = $this->pdo->prepare("SELECT 1 FROM GIANG_VIEN WHERE EMAIL=:email AND MA_GV<>:gv LIMIT 1");
        $duplicate->execute(['email'=>$email, 'gv'=>$teacherId]);
        if ($duplicate->fetchColumn()) throw new InvalidArgumentException('Email này đã được sử dụng bởi giảng viên khác.');

        $update = $this->pdo->prepare(
            "UPDATE GIANG_VIEN GV INNER JOIN TAI_KHOAN TK ON TK.MA_TK=GV.MA_TK
             SET GV.HO_TEN=:name, GV.HOC_VI=:degree, GV.SDT=:phone, GV.EMAIL=:email
             WHERE GV.MA_GV=:gv AND GV.MA_TK=:tk AND TK.VAI_TRO='GIANG_VIEN'"
        );
        $update->execute(['name'=>$name,'degree'=>$degree,'phone'=>$phone,'email'=>$email,'gv'=>$teacherId,'tk'=>$accountId]);
        if ($update->rowCount() < 0) throw new RuntimeException('Không thể cập nhật hồ sơ.');
    }
}

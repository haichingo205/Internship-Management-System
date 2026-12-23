<?php
declare(strict_types=1);

final class StudentProfileRepository
{
    public function __construct(private PDO $pdo) {}

    public function find(string $accountCode, string $studentCode): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT TK.MA_TK, TK.TEN_DANG_NHAP, TK.TRANG_THAI,
                    SV.MA_SV, SV.HO_TEN, SV.NGAY_SINH, SV.GIOI_TINH, SV.LOP,
                    SV.KHOA_HOC, SV.EMAIL, SV.SDT, SV.DIA_CHI, SV.MA_NGANH,
                    NG.TEN_NGANH,
                    SYLL.MA_SYLL, SYLL.MUC_TIEU, SYLL.HOC_VAN, SYLL.KY_NANG,
                    SYLL.KINH_NGHIEM, SYLL.SO_THICH, SYLL.FILE_CV
             FROM TAI_KHOAN TK
             INNER JOIN SINH_VIEN SV ON SV.MA_TK = TK.MA_TK
             LEFT JOIN NGANH NG ON NG.MA_NGANH = SV.MA_NGANH
             LEFT JOIN SO_YEU_LY_LICH SYLL ON SYLL.MA_SV = SV.MA_SV
             WHERE TK.MA_TK=:account_code
               AND SV.MA_SV=:student_code
               AND TK.VAI_TRO=\'SINH_VIEN\'
             LIMIT 1'
        );
        $statement->execute(['account_code' => $accountCode, 'student_code' => $studentCode]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    public function update(string $accountCode, string $studentCode, array $data): void
    {
        $name = trim((string) ($data['name'] ?? ''));
        $birthDate = trim((string) ($data['birth_date'] ?? ''));
        $gender = trim((string) ($data['gender'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Họ và tên không được trống và tối đa 100 ký tự.');
        }
        if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email) || mb_strlen($email) > 150) {
            throw new DomainException('Email không hợp lệ.');
        }
        if (!preg_match('/^0[0-9]{9,10}$/', $phone) || mb_strlen($phone) > 20) {
            throw new DomainException('Số điện thoại phải gồm 10 hoặc 11 chữ số và bắt đầu bằng 0.');
        }
        if (!in_array($gender, ['Nam', 'Nữ', 'Khác'], true)) {
            throw new DomainException('Giới tính không hợp lệ.');
        }
        $date = DateTime::createFromFormat('!Y-m-d', $birthDate);
        if (!$date || $date->format('Y-m-d') !== $birthDate) {
            throw new DomainException('Ngày sinh không hợp lệ.');
        }
        if ($address === '' || mb_strlen($address) > 255) {
            throw new DomainException('Địa chỉ không được trống và tối đa 255 ký tự.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE SINH_VIEN SV
             INNER JOIN TAI_KHOAN TK ON TK.MA_TK=SV.MA_TK
             SET SV.HO_TEN=:name, SV.NGAY_SINH=:birth_date, SV.GIOI_TINH=:gender,
                 SV.EMAIL=:email, SV.SDT=:phone, SV.DIA_CHI=:address
             WHERE TK.MA_TK=:account_code
               AND SV.MA_SV=:student_code
               AND TK.VAI_TRO=\'SINH_VIEN\''
        );
        try {
            $statement->execute([
                'name' => $name,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'account_code' => $accountCode,
                'student_code' => $studentCode,
            ]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new DomainException('Email đã được sử dụng bởi tài khoản khác.');
            }
            throw $exception;
        }
    }
}

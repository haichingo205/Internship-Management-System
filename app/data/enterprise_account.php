<?php
declare(strict_types=1);

final class EnterpriseAccountRepository
{
    public function __construct(private PDO $pdo) {}

    public function account(string $accountId, string $companyId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT TK.MA_TK, TK.TEN_DANG_NHAP, TK.VAI_TRO, TK.TRANG_THAI,
                    DN.MA_DN, DN.TEN_DN, DN.EMAIL
             FROM TAI_KHOAN TK
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_TK = TK.MA_TK
             WHERE TK.MA_TK = :account AND DN.MA_DN = :company
               AND TK.VAI_TRO = 'DOANH_NGHIEP'
             LIMIT 1"
        );
        $stmt->execute(['account' => $accountId, 'company' => $companyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function changePassword(string $accountId, string $companyId, string $current, string $new, string $confirm): void
    {
        if ($current === '' || $new === '' || $confirm === '') {
            throw new DomainException('Vui lòng nhập đầy đủ các trường mật khẩu.');
        }
        $length = function_exists('mb_strlen') ? mb_strlen($new, 'UTF-8') : strlen($new);
        if ($length < 8) {
            throw new DomainException('Mật khẩu mới phải có ít nhất 8 ký tự.');
        }
        if (!hash_equals($new, $confirm)) {
            throw new DomainException('Mật khẩu xác nhận không trùng khớp.');
        }
        if (hash_equals($current, $new)) {
            throw new DomainException('Mật khẩu mới phải khác mật khẩu hiện tại.');
        }

        $stmt = $this->pdo->prepare(
            "SELECT TK.MAT_KHAU
             FROM TAI_KHOAN TK
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_TK = TK.MA_TK
             WHERE TK.MA_TK = :account AND DN.MA_DN = :company
               AND TK.VAI_TRO = 'DOANH_NGHIEP' AND TK.TRANG_THAI = 'HOAT_DONG'
             LIMIT 1"
        );
        $stmt->execute(['account' => $accountId, 'company' => $companyId]);
        $hash = $stmt->fetchColumn();
        if (!is_string($hash) || !password_verify($current, $hash)) {
            throw new DomainException('Mật khẩu hiện tại không chính xác.');
        }

        $update = $this->pdo->prepare(
            "UPDATE TAI_KHOAN SET MAT_KHAU = :hash
             WHERE MA_TK = :account AND VAI_TRO = 'DOANH_NGHIEP'
               AND EXISTS (SELECT 1 FROM DOANH_NGHIEP DN WHERE DN.MA_TK = TAI_KHOAN.MA_TK AND DN.MA_DN = :company)"
        );
        $update->execute([
            'hash' => password_hash($new, PASSWORD_DEFAULT),
            'account' => $accountId,
            'company' => $companyId,
        ]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException('Không thể cập nhật mật khẩu tài khoản.');
        }
    }

    public function notificationTypes(string $companyId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DISTINCT LOAI_TB FROM THONG_BAO
             WHERE MA_DN = :company ORDER BY LOAI_TB"
        );
        $stmt->execute(['company' => $companyId]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function notifications(string $companyId, string $type, int $page, int $perPage = 10): array
    {
        $where = 'MA_DN = :company';
        $params = ['company' => $companyId];
        if ($type !== '') {
            $where .= ' AND LOAI_TB = :type';
            $params['type'] = $type;
        }
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM THONG_BAO WHERE $where");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare(
            "SELECT MA_TB, TIEU_DE, NOI_DUNG, NGAY_GUI, LOAI_TB, CREATED_AT
             FROM THONG_BAO WHERE $where
             ORDER BY CREATED_AT DESC, NGAY_GUI DESC, MA_TB DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
    }
}

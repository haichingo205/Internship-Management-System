<?php
declare(strict_types=1);

final class StudentNotificationCenter
{
    private const LABELS = [
        'PHONG_VAN' => 'Phỏng vấn',
        'DUYET_DANG_KY' => 'Duyệt đăng ký',
        'BAO_CAO' => 'Báo cáo',
        'DANH_GIA' => 'Đánh giá',
        'TUYEN_DUNG' => 'Tuyển dụng',
        'HE_THONG' => 'Hệ thống',
    ];

    private const ROUTES = [
        'DANH_GIA' => 'ket-qua-danh-gia',
        'BAO_CAO' => 'bao-cao-thuc-tap',
        'PHONG_VAN' => 'lich-phong-van',
        'DUYET_DANG_KY' => 'theo-doi-dang-ky',
        'TUYEN_DUNG' => 'co-hoi-thuc-tap',
    ];

    public function __construct(private PDO $pdo) {}

    public function listForStudent(string $studentCode, string $search = '', string $type = ''): array
    {
        $where = "((MA_SV = :student_code) OR (MA_SV IS NULL AND MA_DN IS NULL AND MA_GV IS NULL))";
        $params = ['student_code' => $studentCode];
        if ($search !== '') {
            $where .= ' AND (TIEU_DE LIKE :search_title OR NOI_DUNG LIKE :search_content)';
            $params['search_title'] = '%' . $search . '%';
            $params['search_content'] = '%' . $search . '%';
        }
        if ($type !== '') {
            $where .= ' AND LOAI_TB = :type';
            $params['type'] = $type;
        }

        $stmt = $this->pdo->prepare(
            'SELECT MA_TB, TIEU_DE, NOI_DUNG, NGAY_GUI, LOAI_TB, CREATED_AT
             FROM THONG_BAO WHERE ' . $where . '
             ORDER BY NGAY_GUI DESC, CREATED_AT DESC, MA_TB DESC'
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $kind = (string) $row['LOAI_TB'];
            $row['LOAI_LABEL'] = self::LABELS[$kind] ?? $kind;
            $row['ROUTE'] = self::ROUTES[$kind] ?? 'thong-bao';
        }
        unset($row);
        return $rows;
    }

    public function categories(string $studentCode): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DISTINCT LOAI_TB
             FROM THONG_BAO
             WHERE MA_SV = :student_code
                OR (MA_SV IS NULL AND MA_DN IS NULL AND MA_GV IS NULL)
             ORDER BY LOAI_TB"
        );
        $stmt->execute(['student_code' => $studentCode]);
        $types = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $result = [];
        foreach ($types as $type) {
            $type = (string) $type;
            $result[] = ['value' => $type, 'label' => self::LABELS[$type] ?? $type];
        }
        return $result;
    }

    public function countForStudent(string $studentCode): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM THONG_BAO
             WHERE MA_SV = :student_code
                OR (MA_SV IS NULL AND MA_DN IS NULL AND MA_GV IS NULL)'
        );
        $stmt->execute(['student_code' => $studentCode]);
        return (int) $stmt->fetchColumn();
    }
}

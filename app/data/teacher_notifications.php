<?php
declare(strict_types=1);

final class TeacherNotificationsRepository
{
    private const LABELS = [
        'PHONG_VAN' => 'Phỏng vấn',
        'DUYET_DANG_KY' => 'Đăng ký thực tập',
        'BAO_CAO' => 'Báo cáo thực tập',
        'DANH_GIA' => 'Đánh giá',
        'TUYEN_DUNG' => 'Tuyển dụng',
        'HE_THONG' => 'Hệ thống',
    ];

    public function __construct(private PDO $pdo) {}

    private function scope(): string
    {
        return '(MA_GV = :teacher_id OR (MA_GV IS NULL AND MA_SV IS NULL AND MA_DN IS NULL))';
    }

    public function categories(string $teacherId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT LOAI_TB FROM THONG_BAO WHERE ' . $this->scope() . ' ORDER BY LOAI_TB'
        );
        $stmt->execute(['teacher_id' => $teacherId]);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $type) {
            $type = (string)$type;
            $rows[] = ['value'=>$type, 'label'=>self::LABELS[$type] ?? $type];
        }
        return $rows;
    }

    public function listing(string $teacherId, string $type, string $query, int $page, int $perPage = 12): array
    {
        $where = $this->scope();
        $params = ['teacher_id'=>$teacherId];
        if ($type !== '') { $where .= ' AND LOAI_TB = :type'; $params['type']=$type; }
        if ($query !== '') {
            $where .= ' AND (TIEU_DE LIKE :q_title OR NOI_DUNG LIKE :q_content)';
            $params['q_title']='%'.$query.'%'; $params['q_content']='%'.$query.'%';
        }
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM THONG_BAO WHERE '.$where);
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total/$perPage));
        $page = min(max(1,$page),$pages);
        $offset = ($page-1)*$perPage;
        $stmt = $this->pdo->prepare(
            'SELECT MA_TB,TIEU_DE,NOI_DUNG,NGAY_GUI,LOAI_TB,CREATED_AT
             FROM THONG_BAO WHERE '.$where.'
             ORDER BY NGAY_GUI DESC, CREATED_AT DESC, MA_TB DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key=>$value) $stmt->bindValue(':'.$key,$value,PDO::PARAM_STR);
        $stmt->bindValue(':limit',$perPage,PDO::PARAM_INT);
        $stmt->bindValue(':offset',$offset,PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll();
        foreach ($items as &$item) {
            $item['LOAI_LABEL'] = self::LABELS[(string)$item['LOAI_TB']] ?? (string)$item['LOAI_TB'];
        }
        unset($item);
        return ['items'=>$items,'total'=>$total,'page'=>$page,'pages'=>$pages,'per_page'=>$perPage];
    }

    public function recent(string $teacherId, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT MA_TB,TIEU_DE,NGAY_GUI,LOAI_TB FROM THONG_BAO WHERE '.$this->scope().'
             ORDER BY NGAY_GUI DESC,CREATED_AT DESC,MA_TB DESC LIMIT :limit'
        );
        $stmt->bindValue(':teacher_id',$teacherId,PDO::PARAM_STR);
        $stmt->bindValue(':limit',$limit,PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

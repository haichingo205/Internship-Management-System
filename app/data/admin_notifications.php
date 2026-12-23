<?php
declare(strict_types=1);

final class AdminNotificationsRepository
{
    public function __construct(private PDO $pdo) {}

    public function categories(): array
    {
        return $this->pdo->query('SELECT DISTINCT LOAI_TB FROM THONG_BAO ORDER BY LOAI_TB')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function listing(string $query = '', string $type = '', int $page = 1, int $perPage = 15): array
    {
        $where = ['1=1']; $params = [];
        if ($query !== '') {
            $where[] = '(TB.MA_TB LIKE :code OR TB.TIEU_DE LIKE :title OR TB.NOI_DUNG LIKE :body)';
            $params += ['code'=>'%'.$query.'%', 'title'=>'%'.$query.'%', 'body'=>'%'.$query.'%'];
        }
        if ($type !== '') { $where[] = 'TB.LOAI_TB = :type'; $params['type'] = $type; }
        $clause = implode(' AND ', $where);
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM THONG_BAO TB WHERE '.$clause);
        $count->execute($params); $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage)); $page = min(max(1,$page),$pages); $offset = ($page-1)*$perPage;
        $sql = "SELECT TB.MA_TB,TB.MA_SV,TB.MA_DN,TB.MA_GV,TB.TIEU_DE,TB.NOI_DUNG,TB.NGAY_GUI,TB.LOAI_TB,TB.CREATED_AT,
                SV.HO_TEN AS TEN_SV, DN.TEN_DN, GV.HO_TEN AS TEN_GV
                FROM THONG_BAO TB LEFT JOIN SINH_VIEN SV ON SV.MA_SV=TB.MA_SV
                LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TB.MA_DN LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=TB.MA_GV
                WHERE $clause ORDER BY TB.NGAY_GUI DESC,TB.CREATED_AT DESC,TB.MA_TB DESC LIMIT :lim OFFSET :off";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k=>$v) $stmt->bindValue(':'.$k,$v,PDO::PARAM_STR);
        $stmt->bindValue(':lim',$perPage,PDO::PARAM_INT); $stmt->bindValue(':off',$offset,PDO::PARAM_INT); $stmt->execute();
        return ['items'=>$stmt->fetchAll(PDO::FETCH_ASSOC),'total'=>$total,'page'=>$page,'pages'=>$pages,'per_page'=>$perPage];
    }

    public function summary(): array
    {
        $row = $this->pdo->query('SELECT COUNT(*) AS total FROM THONG_BAO')->fetch(PDO::FETCH_ASSOC) ?: [];
        return ['total'=>(int)($row['total']??0), 'unread'=>null, 'read'=>null];
    }

    public function find(string $id): ?array
    {
        $stmt=$this->pdo->prepare("SELECT TB.*,SV.HO_TEN AS TEN_SV,DN.TEN_DN,GV.HO_TEN AS TEN_GV
          FROM THONG_BAO TB LEFT JOIN SINH_VIEN SV ON SV.MA_SV=TB.MA_SV
          LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TB.MA_DN LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=TB.MA_GV
          WHERE TB.MA_TB=:id LIMIT 1");
        $stmt->execute(['id'=>$id]); $row=$stmt->fetch(PDO::FETCH_ASSOC); return $row ?: null;
    }

    public function recipients(string $group): array
    {
        $map = [
            'SINH_VIEN'=>"SELECT SV.MA_SV AS id,SV.HO_TEN AS name FROM SINH_VIEN SV JOIN TAI_KHOAN TK ON TK.MA_TK=SV.MA_TK WHERE TK.VAI_TRO='SINH_VIEN' AND TK.TRANG_THAI='HOAT_DONG' ORDER BY SV.MA_SV",
            'GIANG_VIEN'=>"SELECT GV.MA_GV AS id,GV.HO_TEN AS name FROM GIANG_VIEN GV JOIN TAI_KHOAN TK ON TK.MA_TK=GV.MA_TK WHERE TK.VAI_TRO='GIANG_VIEN' AND TK.TRANG_THAI='HOAT_DONG' ORDER BY GV.MA_GV",
            'DOANH_NGHIEP'=>"SELECT DN.MA_DN AS id,DN.TEN_DN AS name FROM DOANH_NGHIEP DN JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK WHERE TK.VAI_TRO='DOANH_NGHIEP' AND TK.TRANG_THAI='HOAT_DONG' ORDER BY DN.MA_DN",
        ];
        if ($group === 'ALL') {
            $all=[]; foreach (['SINH_VIEN','GIANG_VIEN','DOANH_NGHIEP'] as $role) foreach ($this->pdo->query($map[$role])->fetchAll(PDO::FETCH_ASSOC) as $r) $all[]=['id'=>$r['id'],'role'=>$role];
            return $all;
        }
        if (!isset($map[$group])) throw new DomainException('Nhóm người nhận không hợp lệ.');
        return array_map(static fn($r)=>['id'=>$r['id'],'role'=>$group],$this->pdo->query($map[$group])->fetchAll(PDO::FETCH_ASSOC));
    }

    public function send(string $group, string $type, string $title, string $body): int
    {
        $title=trim($title); $body=trim($body);
        $lenTitle=function_exists('mb_strlen')?mb_strlen($title,'UTF-8'):strlen($title);
        $lenBody=function_exists('mb_strlen')?mb_strlen($body,'UTF-8'):strlen($body);
        if ($title==='' || $lenTitle>255 || $body==='' || $lenBody>5000) throw new DomainException('Tiêu đề tối đa 255 ký tự và nội dung tối đa 5.000 ký tự; cả hai đều bắt buộc.');
        $types=$this->categories(); if (!in_array($type,$types,true)) throw new DomainException('Loại thông báo không tồn tại trong dữ liệu hiện tại.');
        $recipients=$this->recipients($group); if (!$recipients) throw new DomainException('Không có tài khoản đang hoạt động trong nhóm đã chọn.');
        $this->pdo->beginTransaction();
        try {
            $stmt=$this->pdo->prepare('INSERT INTO THONG_BAO (MA_TB,MA_SV,MA_DN,MA_GV,TIEU_DE,NOI_DUNG,NGAY_GUI,LOAI_TB) VALUES (:id,:sv,:dn,:gv,:title,:body,CURRENT_DATE,:type)');
            foreach ($recipients as $recipient) {
                $id='TB'.strtoupper(bin2hex(random_bytes(8)));
                $stmt->execute(['id'=>$id,'sv'=>$recipient['role']==='SINH_VIEN'?$recipient['id']:null,'dn'=>$recipient['role']==='DOANH_NGHIEP'?$recipient['id']:null,'gv'=>$recipient['role']==='GIANG_VIEN'?$recipient['id']:null,'title'=>$title,'body'=>$body,'type'=>$type]);
            }
            $this->pdo->commit(); return count($recipients);
        } catch (Throwable $e) { if($this->pdo->inTransaction())$this->pdo->rollBack(); throw $e; }
    }

    public function alerts(): array
    {
        // Chỉ phân loại cảnh báo nếu LOAI_TB hiện hữu thể hiện rõ đây là cảnh báo.
        $stmt=$this->pdo->query("SELECT TB.MA_TB,TB.TIEU_DE,TB.NOI_DUNG,TB.NGAY_GUI,TB.LOAI_TB FROM THONG_BAO TB WHERE UPPER(TB.LOAI_TB) LIKE '%CANH_BAO%' OR UPPER(TB.LOAI_TB) LIKE '%ERROR%' OR UPPER(TB.LOAI_TB) LIKE '%LOI%' ORDER BY TB.NGAY_GUI DESC,TB.CREATED_AT DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function systemNotices(): array
    {
        $stmt=$this->pdo->query("SELECT MA_TB,TIEU_DE,NOI_DUNG,NGAY_GUI,LOAI_TB FROM THONG_BAO WHERE UPPER(LOAI_TB) LIKE '%HE_THONG%' ORDER BY NGAY_GUI DESC,CREATED_AT DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

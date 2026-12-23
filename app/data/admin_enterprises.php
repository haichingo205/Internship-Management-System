<?php
declare(strict_types=1);

final class AdminEnterprisesRepository
{
    public function __construct(private PDO $pdo) {}

    public function statuses(): array
    {
        return [
            'CHO_KICH_HOAT' => 'Chờ duyệt',
            'HOAT_DONG' => 'Đã duyệt',
            'KHOA' => 'Đã khóa tài khoản',
        ];
    }

    public function sectors(): array
    {
        return $this->pdo->query("SELECT DISTINCT LINH_VUC FROM DOANH_NGHIEP WHERE TRIM(LINH_VUC)<>'' ORDER BY LINH_VUC")->fetchAll(PDO::FETCH_COLUMN);
    }

    private function where(array $filters, array &$params): string
    {
        $where = ["TK.VAI_TRO='DOANH_NGHIEP'"];
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(DN.MA_DN LIKE :q1 OR DN.TEN_DN LIKE :q2 OR DN.EMAIL LIKE :q3 OR DN.SDT LIKE :q4)';
            $needle = '%' . $filters['q'] . '%';
            $params['q1'] = $needle; $params['q2'] = $needle; $params['q3'] = $needle; $params['q4'] = $needle;
        }
        if (($filters['sector'] ?? '') !== '') {
            $where[] = 'DN.LINH_VUC=:sector'; $params['sector'] = $filters['sector'];
        }
        if (($filters['status'] ?? '') !== '') {
            $where[] = 'TK.TRANG_THAI=:status'; $params['status'] = $filters['status'];
        }
        return ' WHERE ' . implode(' AND ', $where);
    }

    public function count(array $filters): int
    {
        $params=[]; $sql='SELECT COUNT(*) FROM DOANH_NGHIEP DN JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK'.$this->where($filters,$params);
        $s=$this->pdo->prepare($sql); $s->execute($params); return (int)$s->fetchColumn();
    }

    public function listing(array $filters, int $page, int $perPage): array
    {
        $params=[]; $offset=($page-1)*$perPage;
        $sql="SELECT DN.MA_DN,DN.TEN_DN,DN.EMAIL,DN.SDT,DN.DIA_CHI,DN.LINH_VUC,DN.NGUOI_LIEN_HE,TK.TRANG_THAI AS TRANG_THAI_TK
              FROM DOANH_NGHIEP DN JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK".$this->where($filters,$params)."
              ORDER BY CASE TK.TRANG_THAI WHEN 'CHO_KICH_HOAT' THEN 0 WHEN 'HOAT_DONG' THEN 1 ELSE 2 END, DN.TEN_DN
              LIMIT :limit OFFSET :offset";
        $s=$this->pdo->prepare($sql); foreach($params as $k=>$v)$s->bindValue(':'.$k,$v); $s->bindValue(':limit',$perPage,PDO::PARAM_INT);$s->bindValue(':offset',$offset,PDO::PARAM_INT);$s->execute();
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(string $id): ?array
    {
        $s=$this->pdo->prepare("SELECT DN.MA_DN,DN.MA_TK,DN.TEN_DN,DN.DIA_CHI,DN.EMAIL,DN.SDT,DN.WEBSITE,DN.NGUOI_LIEN_HE,DN.LINH_VUC,DN.MO_TA,DN.CREATED_AT,DN.UPDATED_AT,TK.TRANG_THAI AS TRANG_THAI_TK,TK.TEN_DANG_NHAP,TK.VAI_TRO,TK.NGAY_TAO
          FROM DOANH_NGHIEP DN JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK WHERE DN.MA_DN=:id AND TK.VAI_TRO='DOANH_NGHIEP' LIMIT 1");
        $s->execute(['id'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);return $r?:null;
    }

    public function recruitment(string $id): array
    {
        $s=$this->pdo->prepare("SELECT TT.MA_TIN,TT.TIEU_DE,VT.TEN_VI_TRI,TT.SO_LUONG,TT.TRANG_THAI,TT.NGAY_DANG,TT.HAN_NOP
          FROM TIN_TUYEN_DUNG TT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI WHERE TT.MA_DN=:id ORDER BY TT.NGAY_DANG DESC,TT.MA_TIN");
        $s->execute(['id'=>$id]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function linkedStudents(string $id): array
    {
        // A student is considered linked after enterprise acceptance; return only their latest accepted registration.
        $s=$this->pdo->prepare("SELECT DK.MA_DANG_KY,SV.MA_SV,SV.HO_TEN,SV.LOP,DT.MA_DOT,DT.TEN_DOT,DK.TRANG_THAI,DK.NGAY_DANG_KY
          FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
          JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
          WHERE TT.MA_DN=:id AND DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')
          ORDER BY DK.NGAY_DANG_KY DESC,DK.MA_DANG_KY DESC");
        $s->execute(['id'=>$id]);$rows=$s->fetchAll(PDO::FETCH_ASSOC);$unique=[];
        foreach($rows as $row){if(!isset($unique[$row['MA_SV']]))$unique[$row['MA_SV']]=$row;}
        return array_values($unique);
    }

    public function approve(string $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $s=$this->pdo->prepare("SELECT TK.MA_TK,TK.TRANG_THAI FROM DOANH_NGHIEP DN JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK WHERE DN.MA_DN=:id AND TK.VAI_TRO='DOANH_NGHIEP' FOR UPDATE");
            $s->execute(['id'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);
            if(!$r)throw new DomainException('Không tìm thấy hồ sơ doanh nghiệp.');
            if($r['TRANG_THAI']!=='CHO_KICH_HOAT')throw new DomainException('Chỉ hồ sơ đang chờ kích hoạt mới có thể được duyệt.');
            $u=$this->pdo->prepare("UPDATE TAI_KHOAN SET TRANG_THAI='HOAT_DONG' WHERE MA_TK=:account AND VAI_TRO='DOANH_NGHIEP' AND TRANG_THAI='CHO_KICH_HOAT'");
            $u->execute(['account'=>$r['MA_TK']]);if($u->rowCount()!==1)throw new DomainException('Trạng thái tài khoản đã thay đổi. Vui lòng tải lại trang.');
            $this->pdo->commit();
        } catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function pendingCount(): int
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM DOANH_NGHIEP DN JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK WHERE TK.VAI_TRO='DOANH_NGHIEP' AND TK.TRANG_THAI='CHO_KICH_HOAT'")->fetchColumn();
    }

    public function deletionBlockers(string $id): array
    {
        $checks=[
            'tin tuyển dụng'=>"SELECT COUNT(*) FROM TIN_TUYEN_DUNG WHERE MA_DN=:id",
            'lịch phỏng vấn'=>"SELECT COUNT(*) FROM LICH_PHONG_VAN WHERE MA_DN=:id",
            'thông báo'=>"SELECT COUNT(*) FROM THONG_BAO WHERE MA_DN=:id",
        ];
        $blocked=[];foreach($checks as $label=>$sql){$s=$this->pdo->prepare($sql);$s->execute(['id'=>$id]);if((int)$s->fetchColumn()>0)$blocked[]=$label;}
        return $blocked;
    }
}

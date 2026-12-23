<?php
declare(strict_types=1);

final class AdminEvaluationsRepository
{
    public function __construct(private PDO $pdo) {}

    public function periods(): array
    {
        return $this->pdo->query("SELECT MA_DOT, TEN_DOT FROM DOT_THUC_TAP ORDER BY NGAY_BAT_DAU DESC, TEN_DOT")->fetchAll();
    }

    private function latestEvaluationJoin(): string
    {
        return " LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_DG = (
            SELECT D2.MA_DG FROM DANH_GIA_THUC_TAP D2
            WHERE D2.MA_BC = BC.MA_BC
            ORDER BY D2.NGAY_DANH_GIA DESC, D2.CREATED_AT DESC, D2.MA_DG DESC LIMIT 1
        ) ";
    }

    private function baseFrom(): string
    {
        return " FROM BAO_CAO_THUC_TAP BC
            JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
            JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
            LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN ";
    }

    private function where(array $filters): array
    {
        $where=['1=1']; $params=[];
        if (($filters['q'] ?? '') !== '') {
            $where[]='(SV.MA_SV LIKE :q1 OR SV.HO_TEN LIKE :q2 OR DG.MA_DG LIKE :q3)';
            $v='%'.$filters['q'].'%'; $params=['q1'=>$v,'q2'=>$v,'q3'=>$v];
        }
        if (($filters['period'] ?? '') !== '') { $where[]='DT.MA_DOT=:period'; $params['period']=$filters['period']; }
        if (($filters['status'] ?? '') === 'completed') $where[]="DG.TRANG_THAI='DA_CONG_BO'";
        elseif (($filters['status'] ?? '') === 'waiting_lecturer') $where[]="(DG.MA_DG IS NULL OR DG.TRANG_THAI='NHAP')";
        return [implode(' AND ',$where),$params];
    }

    public function stats(): array
    {
        $join=$this->latestEvaluationJoin();
        $sql="SELECT COUNT(*) AS total,
            SUM(DG.TRANG_THAI='DA_CONG_BO') AS completed,
            SUM(DG.MA_DG IS NULL OR DG.TRANG_THAI='NHAP') AS pending,
            AVG(CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN DG.DIEM END) AS average_score
            FROM BAO_CAO_THUC_TAP BC $join";
        $row=$this->pdo->query($sql)->fetch() ?: [];
        return ['total'=>(int)($row['total']??0),'completed'=>(int)($row['completed']??0),'pending'=>(int)($row['pending']??0),'average_score'=>$row['average_score']];
    }

    public function list(array $filters, int $page, int $perPage): array
    {
        $join=$this->latestEvaluationJoin();
        $base=$this->baseFrom();
        [$where,$params]=$this->where($filters);
        $count=$this->pdo->prepare('SELECT COUNT(*)'.$base.$join.' LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=COALESCE(DG.MA_GV,DK.MA_GV) WHERE '.$where);
        $count->execute($params); $total=(int)$count->fetchColumn();
        $sql="SELECT BC.MA_BC,BC.TIEU_DE,BC.NGAY_NOP,BC.TRANG_THAI AS TRANG_THAI_BC,
            DK.MA_DANG_KY,DK.MA_GV AS MA_GV_PHAN_CONG,SV.MA_SV,SV.HO_TEN,
            DT.MA_DOT,DT.TEN_DOT,GV.MA_GV,GV.HO_TEN AS TEN_GV,DN.TEN_DN,
            DG.MA_DG,DG.DIEM,DG.NHAN_XET,DG.NGAY_DANH_GIA,DG.TRANG_THAI AS TRANG_THAI_DG,
            CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN 'completed' WHEN DG.TRANG_THAI='NHAP' OR DG.MA_DG IS NULL THEN 'waiting_lecturer' ELSE 'other' END AS EVAL_STATE
            ".$base.$join." LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=COALESCE(DG.MA_GV,DK.MA_GV) WHERE ".$where." ORDER BY BC.NGAY_NOP DESC,BC.MA_BC DESC LIMIT :lim OFFSET :off";
        $stmt=$this->pdo->prepare($sql);
        foreach($params as $key=>$value) $stmt->bindValue(':'.$key,$value);
        $stmt->bindValue(':lim',$perPage,PDO::PARAM_INT); $stmt->bindValue(':off',($page-1)*$perPage,PDO::PARAM_INT); $stmt->execute();
        return ['rows'=>$stmt->fetchAll(),'total'=>$total];
    }

    public function detail(string $reportId): ?array
    {
        $sql="SELECT BC.MA_BC,BC.TIEU_DE,BC.NOI_DUNG,BC.NGAY_NOP,BC.TRANG_THAI AS TRANG_THAI_BC,
            DK.MA_DANG_KY,DK.MA_GV AS MA_GV_PHAN_CONG,SV.MA_SV,SV.HO_TEN,SV.LOP,SV.EMAIL,
            DT.MA_DOT,DT.TEN_DOT,GV.MA_GV,GV.HO_TEN AS TEN_GV,DN.TEN_DN,
            DG.MA_DG,DG.DIEM,DG.NHAN_XET,DG.NGAY_DANH_GIA,DG.TRANG_THAI AS TRANG_THAI_DG
            FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
            LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_DG=(SELECT D2.MA_DG FROM DANH_GIA_THUC_TAP D2 WHERE D2.MA_BC=BC.MA_BC ORDER BY D2.NGAY_DANH_GIA DESC,D2.CREATED_AT DESC,D2.MA_DG DESC LIMIT 1)
            LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=COALESCE(DG.MA_GV,DK.MA_GV)
            WHERE BC.MA_BC=:id LIMIT 1";
        $stmt=$this->pdo->prepare($sql); $stmt->execute(['id'=>$reportId]); $row=$stmt->fetch();
        return $row ?: null;
    }
}

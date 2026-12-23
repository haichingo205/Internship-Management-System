<?php
declare(strict_types=1);

final class AdminStudentsRepository
{
    public function __construct(private PDO $pdo) {}

    public function majors(): array {
        return $this->pdo->query("SELECT MA_NGANH, TEN_NGANH FROM NGANH ORDER BY TEN_NGANH")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(array $f): int {
        [$where,$params]=$this->where($f);
        $s=$this->pdo->prepare("SELECT COUNT(*) FROM SINH_VIEN SV INNER JOIN NGANH N ON N.MA_NGANH=SV.MA_NGANH WHERE $where");
        $s->execute($params); return (int)$s->fetchColumn();
    }

    public function listing(array $f,int $page,int $limit): array {
        [$where,$params]=$this->where($f);
        $sql="SELECT SV.*, N.TEN_NGANH FROM SINH_VIEN SV INNER JOIN NGANH N ON N.MA_NGANH=SV.MA_NGANH WHERE $where ORDER BY SV.MA_SV LIMIT :lim OFFSET :off";
        $s=$this->pdo->prepare($sql);
        foreach($params as $k=>$v) $s->bindValue($k,$v);
        $s->bindValue(':lim',$limit,PDO::PARAM_INT); $s->bindValue(':off',($page-1)*$limit,PDO::PARAM_INT);
        $s->execute(); return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    private function where(array $f): array {
        $w=['1=1']; $p=[];
        if($f['q']!==''){ $w[]="(SV.MA_SV LIKE :q OR SV.HO_TEN LIKE :q OR SV.EMAIL LIKE :q OR SV.SDT LIKE :q)"; $p[':q']='%'.$f['q'].'%';}
        foreach(['major'=>'MA_NGANH','class'=>'LOP','course'=>'KHOA_HOC'] as $key=>$col){
            if(($f[$key]??'')!==''){ $w[]="SV.$col=:$key"; $p[":$key"]=$f[$key];}
        }
        return [implode(' AND ',$w),$p];
    }

    public function filterOptions(): array {
        return [
          'majors'=>$this->majors(),
          'classes'=>$this->pdo->query("SELECT DISTINCT LOP FROM SINH_VIEN WHERE LOP<>'' ORDER BY LOP")->fetchAll(PDO::FETCH_COLUMN),
          'courses'=>$this->pdo->query("SELECT DISTINCT KHOA_HOC FROM SINH_VIEN WHERE KHOA_HOC<>'' ORDER BY KHOA_HOC")->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    public function find(string $id): ?array {
        $s=$this->pdo->prepare("SELECT SV.*, N.TEN_NGANH FROM SINH_VIEN SV JOIN NGANH N ON N.MA_NGANH=SV.MA_NGANH WHERE SV.MA_SV=:id");
        $s->execute(['id'=>$id]); $r=$s->fetch(PDO::FETCH_ASSOC); return $r?:null;
    }

    public function detailAcademic(string $id): ?array {
        $s=$this->pdo->prepare("SELECT KQ.DIEM_TONG_KET,KQ.TIN_CHI,KQ.XEP_LOAI
            FROM SINH_VIEN SV LEFT JOIN SO_YEU_LY_LICH SY ON SY.MA_SV=SV.MA_SV
            LEFT JOIN KET_QUA_HOC_TAP KQ ON KQ.MA_SYLL=SY.MA_SYLL
            WHERE SV.MA_SV=:id ORDER BY KQ.UPDATED_AT DESC LIMIT 1");
        $s->execute(['id'=>$id]); $row=$s->fetch(PDO::FETCH_ASSOC); return $row?:null;
    }

    public function registrations(string $id): array {
        $s=$this->pdo->prepare("SELECT DK.MA_DANG_KY,DK.NGAY_DANG_KY,DK.TRANG_THAI,
            D.TEN_DOT,DN.TEN_DN,GV.HO_TEN AS TEN_GV,TT.TIEU_DE
            FROM DANG_KY_THUC_TAP DK
            LEFT JOIN DOT_THUC_TAP D ON D.MA_DOT=DK.MA_DOT
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
            LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
            LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=DK.MA_GV
            WHERE DK.MA_SV=:id ORDER BY DK.NGAY_DANG_KY DESC");
        $s->execute(['id'=>$id]); return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function internshipProgress(string $id): array {
        $s=$this->pdo->prepare("SELECT NK.MA_NK,NK.NGAY,NK.TIEN_DO,NK.TRANG_THAI_DUYET,
            'Nhật ký thực tập' AS LOAI, NULL AS TIEU_DE
            FROM NHAT_KY_THUC_TAP NK WHERE NK.MA_SV=:id
            UNION ALL
            SELECT BC.MA_BC,BC.NGAY_NOP,BC.TRANG_THAI,NULL,'Báo cáo thực tập',BC.TIEU_DE
            FROM BAO_CAO_THUC_TAP BC
            INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            WHERE DK.MA_SV=:id2
            ORDER BY 2 DESC");
        $s->execute(['id'=>$id,'id2'=>$id]); return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hasDuplicate(string $field, string $value, string $exceptId=''): bool {
        $allowed=['MA_SV','EMAIL']; if(!in_array($field,$allowed,true)) throw new InvalidArgumentException('Trường kiểm tra không hợp lệ.');
        $sql="SELECT 1 FROM SINH_VIEN WHERE `$field`=:value";
        $params=['value'=>$value];
        if($exceptId!==''){ $sql.=" AND MA_SV<>:except_id"; $params['except_id']=$exceptId; }
        $sql.=" LIMIT 1"; $s=$this->pdo->prepare($sql); $s->execute($params); return (bool)$s->fetchColumn();
    }

    public function usernameExists(string $name): bool {
        $s=$this->pdo->prepare("SELECT 1 FROM TAI_KHOAN WHERE TEN_DANG_NHAP=:v LIMIT 1"); $s->execute(['v'=>$name]); return (bool)$s->fetchColumn();
    }
    public function insert(array $d,string $adminId,string $passwordHash): void {
        $this->pdo->beginTransaction();
        try {
            $tk='TK'.date('ymdHis').strtoupper(bin2hex(random_bytes(3)));
            $s=$this->pdo->prepare("INSERT INTO TAI_KHOAN (MA_TK,MA_ADMIN,TEN_DANG_NHAP,MAT_KHAU,VAI_TRO,TRANG_THAI,NGAY_TAO) VALUES (:tk,:admin,:username,:hash,'SINH_VIEN','HOAT_DONG',CURDATE())");
            $s->execute(['tk'=>$tk,'admin'=>$adminId,'username'=>$d['MA_SV'],'hash'=>$passwordHash]);
            $s=$this->pdo->prepare("INSERT INTO SINH_VIEN (MA_SV,MA_TK,MA_NGANH,HO_TEN,NGAY_SINH,GIOI_TINH,LOP,KHOA_HOC,EMAIL,SDT,DIA_CHI) VALUES (:sv,:tk,:major,:name,:dob,:gender,:class,:course,:email,:phone,:address)");
            $s->execute(['sv'=>$d['MA_SV'],'tk'=>$tk,'major'=>$d['MA_NGANH'],'name'=>$d['HO_TEN'],'dob'=>$d['NGAY_SINH'],'gender'=>$d['GIOI_TINH'],'class'=>$d['LOP'],'course'=>$d['KHOA_HOC'],'email'=>$d['EMAIL'],'phone'=>$d['SDT'],'address'=>$d['DIA_CHI']]);
            $this->pdo->commit();
        } catch(Throwable $e) { if($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
    public function update(string $id,array $d): void {
        $s=$this->pdo->prepare("UPDATE SINH_VIEN SET MA_SV=:new_id, MA_NGANH=:major,HO_TEN=:name,NGAY_SINH=:dob,GIOI_TINH=:gender,LOP=:class,KHOA_HOC=:course,EMAIL=:email,SDT=:phone,DIA_CHI=:address WHERE MA_SV=:id");
        $s->execute(['new_id'=>$d['MA_SV'],'major'=>$d['MA_NGANH'],'name'=>$d['HO_TEN'],'dob'=>$d['NGAY_SINH'],'gender'=>$d['GIOI_TINH'],'class'=>$d['LOP'],'course'=>$d['KHOA_HOC'],'email'=>$d['EMAIL'],'phone'=>$d['SDT'],'address'=>$d['DIA_CHI'],'id'=>$id]);
    }
    public function delete(string $id): void {
        $this->pdo->beginTransaction();
        try {
            $s=$this->pdo->prepare("SELECT MA_TK FROM SINH_VIEN WHERE MA_SV=:id FOR UPDATE");
            $s->execute(['id'=>$id]); $accountId=$s->fetchColumn();
            if(!is_string($accountId) || $accountId==='') throw new RuntimeException('Không tìm thấy sinh viên cần xóa.');
            $s=$this->pdo->prepare("DELETE FROM SINH_VIEN WHERE MA_SV=:id"); $s->execute(['id'=>$id]);
            if($s->rowCount()!==1) throw new RuntimeException('Không tìm thấy sinh viên cần xóa.');
            $s=$this->pdo->prepare("DELETE FROM TAI_KHOAN WHERE MA_TK=:id AND VAI_TRO='SINH_VIEN'"); $s->execute(['id'=>$accountId]);
            if($s->rowCount()!==1) throw new RuntimeException('Không thể xóa tài khoản đăng nhập được liên kết.');
            $this->pdo->commit();
        } catch(Throwable $e) { if($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
}

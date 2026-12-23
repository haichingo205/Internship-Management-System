<?php
declare(strict_types=1);

final class AdminInternshipPeriodsRepository
{
    private const STATUSES = ['SAP_MO','DANG_MO','DANG_DIEN_RA','DA_KET_THUC'];
    public function __construct(private PDO $pdo) {}
    public function terms(): array { return $this->pdo->query("SELECT DISTINCT HOC_KY FROM DOT_THUC_TAP WHERE TRIM(HOC_KY)<>'' ORDER BY HOC_KY")->fetchAll(PDO::FETCH_COLUMN); }
    public function years(bool $availableOnly = false): array {
        $sql = "SELECT MA_NAM_HOC,TEN_NAM_HOC,TRANG_THAI FROM NAM_HOC";
        if ($availableOnly) $sql .= " WHERE TRANG_THAI IN ('DANG_HOAT_DONG','CHUA_DIEN_RA')";
        $sql .= " ORDER BY NGAY_BAT_DAU DESC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    public function nextId(): string {
        $rows = $this->pdo->query("SELECT MA_DOT FROM DOT_THUC_TAP WHERE MA_DOT REGEXP '^DOT[0-9]+$'")->fetchAll(PDO::FETCH_COLUMN);
        $max = 0;
        foreach ($rows as $value) if (preg_match('/^DOT([0-9]+)$/', (string)$value, $m)) $max = max($max, (int)$m[1]);
        for ($n = $max + 1; $n < $max + 10000; $n++) {
            $candidate = 'DOT' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
            $check = $this->pdo->prepare("SELECT 1 FROM DOT_THUC_TAP WHERE MA_DOT=:id");
            $check->execute(['id'=>$candidate]);
            if (!$check->fetchColumn()) return $candidate;
        }
        throw new RuntimeException('Không thể sinh mã đợt thực tập mới.');
    }
    public function requirements(string $id): array {
        $sql = "SELECT T.MA_TIN,T.TIEU_DE,Y.MA_YC,Y.NOI_DUNG_YEU_CAU
                FROM TIN_TUYEN_DUNG T
                LEFT JOIN YEU_CAU_THUC_TAP Y ON Y.MA_TIN=T.MA_TIN
                WHERE T.MA_DOT=:id ORDER BY T.MA_TIN,Y.MA_YC";
        $st=$this->pdo->prepare($sql); $st->execute(['id'=>$id]); return $st->fetchAll(PDO::FETCH_ASSOC);
    }
    public function updateRequirement(string $periodId, string $requirementId, string $content): void {
        $st=$this->pdo->prepare("UPDATE YEU_CAU_THUC_TAP Y
            INNER JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=Y.MA_TIN
            SET Y.NOI_DUNG_YEU_CAU=:content
            WHERE Y.MA_YC=:requirement AND T.MA_DOT=:period");
        $st->execute(['content'=>$content,'requirement'=>$requirementId,'period'=>$periodId]);
        if ($st->rowCount() < 1) {
            $check=$this->pdo->prepare("SELECT 1 FROM YEU_CAU_THUC_TAP Y INNER JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=Y.MA_TIN WHERE Y.MA_YC=:requirement AND T.MA_DOT=:period");
            $check->execute(['requirement'=>$requirementId,'period'=>$periodId]);
            if (!$check->fetchColumn()) throw new DomainException('Yêu cầu thực tập không thuộc đợt đang cập nhật.');
        }
    }
    private function where(array $f, array &$p): string {
        $w=['1=1'];
        if ($f['q']!=='') { $w[]='(D.MA_DOT LIKE :q1 OR D.TEN_DOT LIKE :q2 OR N.TEN_NAM_HOC LIKE :q3)'; $v='%'.$f['q'].'%'; $p+=['q1'=>$v,'q2'=>$v,'q3'=>$v]; }
        if ($f['year']!=='') {$w[]='D.MA_NAM_HOC=:year';$p['year']=$f['year'];}
        if ($f['term']!=='') {$w[]='D.HOC_KY=:term';$p['term']=$f['term'];}
        if ($f['status']!=='') {$w[]='D.TRANG_THAI=:status';$p['status']=$f['status'];}
        return ' WHERE '.implode(' AND ',$w);
    }
    public function count(array $f): int {
        $p=[];$s=$this->pdo->prepare("SELECT COUNT(*) FROM DOT_THUC_TAP D JOIN NAM_HOC N ON N.MA_NAM_HOC=D.MA_NAM_HOC".$this->where($f,$p));$s->execute($p);return (int)$s->fetchColumn();
    }
    public function listing(array $f,int $page,int $limit): array {
        $p=[];$off=($page-1)*$limit;$sql="SELECT D.*,N.TEN_NAM_HOC,(SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK WHERE DK.MA_DOT=D.MA_DOT) AS SO_DANG_KY FROM DOT_THUC_TAP D JOIN NAM_HOC N ON N.MA_NAM_HOC=D.MA_NAM_HOC".$this->where($f,$p)." ORDER BY D.NGAY_BAT_DAU DESC,D.MA_DOT LIMIT :lim OFFSET :off";
        $s=$this->pdo->prepare($sql);foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$limit,PDO::PARAM_INT);$s->bindValue(':off',$off,PDO::PARAM_INT);$s->execute();return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public function find(string $id): ?array {
        $s=$this->pdo->prepare("SELECT D.*,N.TEN_NAM_HOC FROM DOT_THUC_TAP D JOIN NAM_HOC N ON N.MA_NAM_HOC=D.MA_NAM_HOC WHERE D.MA_DOT=:id");$s->execute(['id'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);return $r?:null;
    }
    public function registrationCount(string $id): int {
        $s=$this->pdo->prepare("SELECT COUNT(*) FROM DANG_KY_THUC_TAP WHERE MA_DOT=:id");$s->execute(['id'=>$id]);return (int)$s->fetchColumn();
    }
    public function create(array $d,string $admin): void {
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/',$d['id'])) throw new DomainException('Mã đợt không hợp lệ.');
        if ($d['name']==='' || (function_exists('mb_strlen') ? mb_strlen($d['name'],'UTF-8') : strlen($d['name']))>150 || $d['year']==='' || $d['term']==='') throw new DomainException('Tên đợt không được trống và tối đa 150 ký tự; vui lòng nhập đủ thông tin bắt buộc.');
        if (!in_array($d['term'],$this->terms(),true)) throw new DomainException('Học kỳ không hợp lệ hoặc chưa có giá trị học kỳ mẫu trong dữ liệu hiện tại.');
        if (!in_array($d['status'],self::STATUSES,true)) throw new DomainException('Trạng thái không hợp lệ.');
        if (!$this->validDate($d['start']) || !$this->validDate($d['end']) || $d['end'] <= $d['start']) throw new DomainException('Ngày bắt đầu/kết thúc không hợp lệ; ngày kết thúc phải sau ngày bắt đầu.');
        if (!$this->yearExists($d['year'])) throw new DomainException('Năm học không tồn tại.');
        $s=$this->pdo->prepare("INSERT INTO DOT_THUC_TAP(MA_DOT,MA_NAM_HOC,MA_ADMIN,TEN_DOT,NGAY_BAT_DAU,NGAY_KET_THUC,HOC_KY,TRANG_THAI) VALUES(:id,:year,:admin,:name,:start,:end,:term,:status)");
        try {$s->execute(['id'=>$d['id'],'year'=>$d['year'],'admin'=>$admin,'name'=>$d['name'],'start'=>$d['start'],'end'=>$d['end'],'term'=>$d['term'],'status'=>$d['status']]);}
        catch(PDOException $e){if((string)$e->getCode()==='23000')throw new DomainException('Mã đợt đã tồn tại hoặc dữ liệu vi phạm ràng buộc.');throw $e;}
    }
    private function validDate(string $v): bool { $d=DateTime::createFromFormat('!Y-m-d',$v); return $d && $d->format('Y-m-d')===$v; }
    private function yearExists(string $id): bool {$s=$this->pdo->prepare("SELECT 1 FROM NAM_HOC WHERE MA_NAM_HOC=:id");$s->execute(['id'=>$id]);return (bool)$s->fetchColumn();}
    public function update(string $id,array $d): void {
        $old=$this->find($id);if(!$old)throw new DomainException('Không tìm thấy đợt thực tập.');
        if($d['name']==='' || (function_exists('mb_strlen') ? mb_strlen($d['name'],'UTF-8') : strlen($d['name']))>150)throw new DomainException('Tên đợt không được trống và tối đa 150 ký tự.');
        if(!$this->validDate($d['start'])||!$this->validDate($d['end'])||$d['end']<=$d['start'])throw new DomainException('Ngày bắt đầu/kết thúc không hợp lệ; ngày kết thúc phải sau ngày bắt đầu.');
        if(!in_array($d['term'],$this->terms(),true))throw new DomainException('Học kỳ không hợp lệ.');
        if(!in_array($d['status'],self::STATUSES,true))throw new DomainException('Trạng thái không hợp lệ.');
        if($this->registrationCount($id)>0 && ($d['year']!==$old['MA_NAM_HOC'] || $d['start']!==$old['NGAY_BAT_DAU'] || $d['term']!==$old['HOC_KY'])) throw new DomainException('Đợt đã phát sinh đăng ký; không thể thay đổi năm học, học kỳ hoặc ngày bắt đầu.');
        if(!$this->yearExists($d['year']))throw new DomainException('Năm học không tồn tại.');
        $s=$this->pdo->prepare("UPDATE DOT_THUC_TAP SET MA_NAM_HOC=:year,TEN_DOT=:name,NGAY_BAT_DAU=:start,NGAY_KET_THUC=:end,HOC_KY=:term,TRANG_THAI=:status WHERE MA_DOT=:id");
        $s->execute(['year'=>$d['year'],'name'=>$d['name'],'start'=>$d['start'],'end'=>$d['end'],'term'=>$d['term'],'status'=>$d['status'],'id'=>$id]);
    }
}

<?php
declare(strict_types=1);

final class AdminAcademicYearsRepository
{
    private const STATUSES = ['DANG_HOAT_DONG', 'DA_KET_THUC', 'CHUA_DIEN_RA'];

    public function __construct(private PDO $pdo) {}

    public function listing(string $query = '', string $status = ''): array
    {
        $where = [];
        $params = [];
        if ($query !== '') {
            $where[] = '(MA_NAM_HOC LIKE :q1 OR TEN_NAM_HOC LIKE :q2)';
            $params['q1'] = '%' . $query . '%';
            $params['q2'] = '%' . $query . '%';
        }
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'TRANG_THAI = :status';
            $params['status'] = $status;
        }
        $sql = 'SELECT N.*, (SELECT COUNT(*) FROM DOT_THUC_TAP D WHERE D.MA_NAM_HOC=N.MA_NAM_HOC) AS PERIOD_COUNT FROM NAM_HOC N';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY NGAY_BAT_DAU DESC, MA_NAM_HOC DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM NAM_HOC WHERE MA_NAM_HOC=:id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function statuses(): array
    {
        return self::STATUSES;
    }

    public function nextId(): string
    {
        $rows = $this->pdo->query("SELECT MA_NAM_HOC FROM NAM_HOC WHERE MA_NAM_HOC REGEXP '^NH[0-9]+$'")->fetchAll(PDO::FETCH_COLUMN);
        $max = 0;
        foreach ($rows as $value) {
            if (preg_match('/^NH([0-9]+)$/', (string) $value, $match)) {
                $max = max($max, (int) $match[1]);
            }
        }
        for ($number = $max + 1; $number < $max + 10000; $number++) {
            $candidate = 'NH' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $check = $this->pdo->prepare('SELECT 1 FROM NAM_HOC WHERE MA_NAM_HOC=:id');
            $check->execute(['id' => $candidate]);
            if (!$check->fetchColumn()) {
                return $candidate;
            }
        }
        throw new RuntimeException('Không thể sinh mã năm học mới.');
    }

    public function create(array $data): void
    {
        $this->validate($data);
        $statement = $this->pdo->prepare(
            'INSERT INTO NAM_HOC(MA_NAM_HOC,TEN_NAM_HOC,NGAY_BAT_DAU,NGAY_KET_THUC,TRANG_THAI)
             VALUES(:id,:name,:start,:end,:status)'
        );
        try {
            $statement->execute([
                'id' => $data['id'],
                'name' => $data['name'],
                'start' => $data['start'],
                'end' => $data['end'],
                'status' => $data['status'],
            ]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new DomainException('Mã hoặc tên năm học đã tồn tại.');
            }
            throw $exception;
        }
    }

    public function update(string $id, array $data): void
    {
        if (!$this->find($id)) {
            throw new DomainException('Không tìm thấy năm học.');
        }
        $this->validate($data);
        $statement = $this->pdo->prepare(
            'UPDATE NAM_HOC SET TEN_NAM_HOC=:name,NGAY_BAT_DAU=:start,NGAY_KET_THUC=:end,TRANG_THAI=:status
             WHERE MA_NAM_HOC=:id'
        );
        try {
            $statement->execute([
                'name' => $data['name'],
                'start' => $data['start'],
                'end' => $data['end'],
                'status' => $data['status'],
                'id' => $id,
            ]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new DomainException('Tên năm học đã tồn tại.');
            }
            throw $exception;
        }
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM DOT_THUC_TAP WHERE MA_NAM_HOC=:id');
        $statement->execute(['id' => $id]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new DomainException('Không thể xóa năm học đã có đợt thực tập.');
        }
        $delete = $this->pdo->prepare('DELETE FROM NAM_HOC WHERE MA_NAM_HOC=:id');
        $delete->execute(['id' => $id]);
        if ($delete->rowCount() < 1) {
            throw new DomainException('Không tìm thấy năm học.');
        }
    }

    private function validate(array $data): void
    {
        $name = trim((string) ($data['name'] ?? ''));
        $id = trim((string) ($data['id'] ?? ''));
        $start = (string) ($data['start'] ?? '');
        $end = (string) ($data['end'] ?? '');
        $status = (string) ($data['status'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $id)) {
            throw new DomainException('Mã năm học không hợp lệ.');
        }
        if ($name === '' || strlen($name) > 100) {
            throw new DomainException('Tên năm học không được trống và tối đa 100 ký tự.');
        }
        if (!in_array($status, self::STATUSES, true)) {
            throw new DomainException('Trạng thái năm học không hợp lệ.');
        }
        $startDate = DateTime::createFromFormat('!Y-m-d', $start);
        $endDate = DateTime::createFromFormat('!Y-m-d', $end);
        if (
            !$startDate || $startDate->format('Y-m-d') !== $start
            || !$endDate || $endDate->format('Y-m-d') !== $end
            || $end <= $start
        ) {
            throw new DomainException('Ngày bắt đầu/kết thúc không hợp lệ; ngày kết thúc phải sau ngày bắt đầu.');
        }
    }
}

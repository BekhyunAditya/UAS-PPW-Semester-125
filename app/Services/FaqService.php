<?php
declare(strict_types=1);

namespace App\Services;

use App\Validators\DomainInput;
use PDO;
use PDOException;

final class FaqService extends DomainService
{
    public function categories(): array
    {
        return $this->db->query('SELECT id,nama FROM faq_kategori ORDER BY nama,id')->fetchAll();
    }

    public function published(?string $search = null, ?int $category = null): array
    {
        $where = ["f.status='PUBLIK'"];
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $search = DomainInput::text(['q'=>$search], 'q', 'Pencarian', 120);
            $where[] = '(f.pertanyaan LIKE ? OR f.jawaban LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($category !== null) {
            $where[] = 'f.kategori_id=?';
            $params[] = $category;
        }
        $query = $this->db->prepare('SELECT f.id,f.kategori_id,k.nama AS kategori_nama,f.pertanyaan,f.jawaban,f.urutan
            FROM faq f JOIN faq_kategori k ON k.id=f.kategori_id WHERE ' . implode(' AND ', $where) . ' ORDER BY f.urutan,f.id');
        $query->execute($params);
        return $query->fetchAll();
    }

    public function listing(array $actor): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        $query = $this->db->prepare($this->managementSelect() . ($actor['peran'] === 'DOSEN' ? ' WHERE f.pembuat_id=?' : '') . ' ORDER BY f.urutan,f.id DESC');
        $query->execute($actor['peran'] === 'DOSEN' ? [(int)$actor['id']] : []);
        return $query->fetchAll();
    }

    public function detail(array $actor, int $id): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        $query = $this->db->prepare($this->managementSelect() . ' WHERE f.id=?');
        $query->execute([$id]);
        $row = $query->fetch() ?: self::missing('FAQ');
        $this->owner($actor, $row);
        return $row;
    }

    public function create(array $actor, array $input): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        $values = $this->values($input);
        return $this->transaction(function() use ($actor, $values): array {
            $this->categoryExists($values['kategori_id']);
            $query = $this->db->prepare('INSERT INTO faq (kategori_id,pembuat_id,diperbarui_oleh_id,pertanyaan,jawaban,status,urutan,dibuat_pada,diperbarui_pada) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())');
            $query->execute([$values['kategori_id'],(int)$actor['id'],(int)$actor['id'],$values['pertanyaan'],$values['jawaban'],$values['status'],$values['urutan']]);
            $id = (int)$this->db->lastInsertId();
            (new AuditService($this->db))->record($actor, 'FAQ_BUAT', 'faq', $id, ['status'=>$values['status'],'kategori_id'=>$values['kategori_id']]);
            return $this->detail($actor, $id);
        });
    }

    public function update(array $actor, int $id, array $input): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        $values = $this->values($input);
        return $this->transaction(function() use ($actor, $id, $values): array {
            $query = $this->db->prepare('SELECT * FROM faq WHERE id=? FOR UPDATE');
            $query->execute([$id]);
            $row = $query->fetch() ?: self::missing('FAQ');
            $this->owner($actor, $row);
            $this->categoryExists($values['kategori_id']);
            $this->db->prepare('UPDATE faq SET kategori_id=?,pertanyaan=?,jawaban=?,status=?,urutan=?,diperbarui_oleh_id=?,diperbarui_pada=UTC_TIMESTAMP() WHERE id=?')
                ->execute([$values['kategori_id'],$values['pertanyaan'],$values['jawaban'],$values['status'],$values['urutan'],(int)$actor['id'],$id]);
            (new AuditService($this->db))->record($actor, 'FAQ_UBAH', 'faq', $id, ['status'=>$values['status'],'previous_status'=>$row['status'],'kategori_id'=>$values['kategori_id']]);
            return $this->detail($actor, $id);
        });
    }

    public function archive(array $actor, int $id): array
    {
        self::role($actor, 'ADMIN_MASTER');
        return $this->transaction(function() use ($actor, $id): array {
            $query = $this->db->prepare('SELECT status FROM faq WHERE id=? FOR UPDATE');
            $query->execute([$id]);
            $row = $query->fetch() ?: self::missing('FAQ');
            $this->db->prepare("UPDATE faq SET status='DRAFT',diperbarui_oleh_id=?,diperbarui_pada=UTC_TIMESTAMP() WHERE id=?")->execute([(int)$actor['id'],$id]);
            (new AuditService($this->db))->record($actor, 'FAQ_ARSIP', 'faq', $id, ['status'=>'DRAFT','previous_status'=>$row['status']]);
            return $this->detail($actor, $id);
        });
    }

    public function saveCategory(array $actor, array $input): array
    {
        self::role($actor, 'ADMIN_MASTER');
        $name = DomainInput::text($input, 'nama', 'Nama kategori', 80);
        $id = isset($input['id']) && $input['id'] !== '' ? DomainInput::integer($input, 'id', 'Kategori', 1, 4294967295) : null;
        try {
            return $this->transaction(function() use ($actor, $name, $id): array {
                if ($id !== null) {
                    $this->categoryExists($id);
                    $this->db->prepare('UPDATE faq_kategori SET nama=? WHERE id=?')->execute([$name,$id]);
                } else {
                    $this->db->prepare('INSERT INTO faq_kategori (nama) VALUES (?)')->execute([$name]);
                    $id = (int)$this->db->lastInsertId();
                }
                (new AuditService($this->db))->record($actor, 'FAQ_KATEGORI_SIMPAN', 'faq_kategori', $id);
                return ['id'=>$id,'nama'=>$name];
            });
        } catch (PDOException $error) {
            if (self::duplicate($error)) {
                DomainInput::invalid('nama', 'Nama kategori sudah digunakan.');
            }
            throw $error;
        }
    }

    private function values(array $input): array
    {
        return [
            'kategori_id'=>DomainInput::integer($input, 'kategori_id', 'Kategori', 1, 4294967295),
            'pertanyaan'=>DomainInput::text($input, 'pertanyaan', 'Pertanyaan', 255),
            // TEXT supports 65,535 bytes; 15,000 UTF-8 characters fit even at
            // four bytes each, so validation never delegates overflow to SQL.
            'jawaban'=>DomainInput::text($input, 'jawaban', 'Jawaban', 15000),
            'status'=>DomainInput::choice($input, 'status', 'Status FAQ', ['DRAFT','PUBLIK']),
            'urutan'=>DomainInput::integer($input + ['urutan'=>'0'], 'urutan', 'Urutan', 0, 9999),
        ];
    }

    private function categoryExists(int $id): void
    {
        $query = $this->db->prepare('SELECT id FROM faq_kategori WHERE id=? LOCK IN SHARE MODE');
        $query->execute([$id]);
        if (!$query->fetchColumn()) {
            DomainInput::invalid('kategori_id', 'Pilih kategori FAQ yang tersedia.');
        }
    }

    private function owner(array $actor, array $row): void
    {
        if ($actor['peran'] === 'DOSEN' && (int)$row['pembuat_id'] !== (int)$actor['id']) {
            self::forbidden('Anda hanya dapat mengelola FAQ yang dibuat sendiri.');
        }
    }

    private function managementSelect(): string
    {
        return 'SELECT f.*,k.nama AS kategori_nama,p.nama AS pembuat_nama,u.nama AS pengubah_nama FROM faq f
            JOIN faq_kategori k ON k.id=f.kategori_id JOIN pengguna p ON p.id=f.pembuat_id JOIN pengguna u ON u.id=f.diperbarui_oleh_id';
    }
}

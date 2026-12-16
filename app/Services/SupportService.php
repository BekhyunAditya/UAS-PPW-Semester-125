<?php
declare(strict_types=1);

namespace App\Services;

use App\Validators\DomainInput;

final class SupportService extends DomainService
{
    public const ACADEMIC_CATEGORIES = ['Konsultasi dan tutoring','Jadwal pendampingan','Modul pembelajaran'];
    public const CATEGORIES = ['Akun dan login','Registrasi','Konsultasi dan tutoring','Jadwal pendampingan','Modul pembelajaran','Kendala teknis website','Pertanyaan umum','Lainnya'];
    public const STATUSES = ['TERBUKA','DIPROSES','MENUNGGU_PENGGUNA','SELESAI','DITUTUP'];

    public function create(array $actor, array $input): array
    {
        self::role($actor, 'MAHASISWA');
        $title = DomainInput::text($input, 'judul', 'Judul permasalahan', 160);
        $category = DomainInput::choice($input, 'kategori', 'Kategori bantuan', self::CATEGORIES);
        $description = DomainInput::text($input, 'deskripsi', 'Deskripsi masalah', 10000);
        return $this->transaction(function() use ($actor, $title, $category, $description): array {
            $this->db->prepare("INSERT INTO tiket_bantuan (pengguna_id,dosen_id,judul,kategori,deskripsi,status,dibuat_pada,diperbarui_pada) VALUES (?,NULL,?,?,?,'TERBUKA',UTC_TIMESTAMP(),UTC_TIMESTAMP())")
                ->execute([(int)$actor['id'],$title,$category,$description]);
            $id = (int)$this->db->lastInsertId();
            $this->audit($actor, 'TIKET_BUAT', $id, ['status'=>'TERBUKA']);
            return $this->detail($actor, $id);
        });
    }

    public function listing(array $actor, array $filters = []): array
    {
        self::role($actor, 'MAHASISWA', 'DOSEN', 'ADMIN_MASTER');
        $where = []; $params = [];
        if ($actor['peran'] === 'MAHASISWA') {
            $where[] = 't.pengguna_id=?'; $params[] = (int)$actor['id'];
        } elseif ($actor['peran'] === 'DOSEN') {
            $where[] = 't.dosen_id=? AND t.kategori IN (?,?,?)';
            $params = [(int)$actor['id'], ...self::ACADEMIC_CATEGORIES];
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            $where[] = 't.status=?';
            $params[] = DomainInput::choice($filters, 'status', 'Status tiket', self::STATUSES);
        }
        if (isset($filters['kategori']) && $filters['kategori'] !== '') {
            $where[] = 't.kategori=?';
            $params[] = DomainInput::choice($filters, 'kategori', 'Kategori bantuan', self::CATEGORIES);
        }
        $query = $this->db->prepare($this->select() . ($where ? ' WHERE '.implode(' AND ', $where) : '') . ' ORDER BY t.diperbarui_pada DESC,t.id DESC');
        $query->execute($params);
        return $query->fetchAll();
    }

    public function detail(array $actor, int $id): array
    {
        self::role($actor, 'MAHASISWA', 'DOSEN', 'ADMIN_MASTER');
        $query = $this->db->prepare($this->select() . ' WHERE t.id=?');
        $query->execute([$id]);
        $ticket = $query->fetch() ?: self::missing('Tiket bantuan');
        $this->access($actor, $ticket);
        $query = $this->db->prepare('SELECT b.id,b.penulis_id,b.isi,b.dibuat_pada,u.nama AS penulis_nama FROM balasan_tiket b JOIN pengguna u ON u.id=b.penulis_id WHERE b.tiket_id=? ORDER BY b.dibuat_pada,b.id');
        $query->execute([$id]);
        $ticket['balasan'] = $query->fetchAll();
        $query = $this->db->prepare("SELECT a.aktor_id,u.nama AS aktor_nama,a.aksi,a.detail,a.dibuat_pada FROM audit_log a LEFT JOIN pengguna u ON u.id=a.aktor_id WHERE a.objek='tiket_bantuan' AND a.objek_id=? ORDER BY a.id");
        $query->execute([$id]);
        $ticket['riwayat'] = $query->fetchAll();
        $ticket['can_reply'] = !in_array($ticket['status'], ['SELESAI','DITUTUP'], true);
        $ticket['allowed_statuses'] = $actor['peran'] === 'MAHASISWA' ? [] : $this->nextStatuses($actor, $ticket['status']);
        return $ticket;
    }

    public function reply(array $actor, int $id, array $input): array
    {
        self::role($actor, 'MAHASISWA', 'DOSEN', 'ADMIN_MASTER');
        $message = DomainInput::text($input, 'isi', 'Balasan', 10000);
        return $this->transaction(function() use ($actor, $id, $message): array {
            $ticket = $this->lock($id);
            $this->access($actor, $ticket);
            if (in_array($ticket['status'], ['SELESAI','DITUTUP'], true)) {
                self::conflict('Tiket sudah selesai atau ditutup. Admin Master dapat membukanya kembali.');
            }
            $this->db->prepare('INSERT INTO balasan_tiket (tiket_id,penulis_id,isi,dibuat_pada) VALUES (?,?,?,UTC_TIMESTAMP())')->execute([$id,(int)$actor['id'],$message]);
            $replyId = (int)$this->db->lastInsertId();
            $this->touch($id);
            $this->audit($actor, 'TIKET_BALAS', $id);
            return ['id'=>$replyId,'tiket_id'=>$id,'penulis_id'=>(int)$actor['id'],'isi'=>$message];
        });
    }

    public function transition(array $actor, int $id, array $input): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        $status = DomainInput::choice($input, 'status', 'Status tiket', self::STATUSES);
        return $this->transaction(function() use ($actor, $id, $status): array {
            $ticket = $this->lock($id);
            $this->access($actor, $ticket);
            if (!in_array($status, $this->nextStatuses($actor, $ticket['status']), true)) {
                self::conflict('Perubahan status tiket tidak tersedia. Muat ulang untuk melihat status terbaru.');
            }
            $this->db->prepare('UPDATE tiket_bantuan SET status=?,diperbarui_pada=UTC_TIMESTAMP() WHERE id=?')->execute([$status,$id]);
            $this->audit($actor, 'TIKET_STATUS', $id, ['previous_status'=>$ticket['status'],'status'=>$status]);
            return ['id'=>$id,'status'=>$status];
        });
    }

    public function assign(array $actor, int $id, array $input): array
    {
        self::role($actor, 'ADMIN_MASTER');
        $teacherId = isset($input['dosen_id']) && $input['dosen_id'] !== '' ? DomainInput::integer($input, 'dosen_id', 'Dosen', 1, 4294967295) : null;
        return $this->transaction(function() use ($actor, $id, $teacherId): array {
            $ticket = $this->lock($id);
            if ($teacherId !== null) {
                if (!in_array($ticket['kategori'], self::ACADEMIC_CATEGORIES, true)) {
                    DomainInput::invalid('dosen_id', 'Tiket akun dan administratif hanya ditangani Admin Master.');
                }
                // Lock only the account being assigned, not its shared role row.
                $query = $this->db->prepare('SELECT aktif,peran_id FROM pengguna WHERE id=? FOR UPDATE');
                $query->execute([$teacherId]);
                $teacher = $query->fetch();
                $roleQuery = $this->db->prepare('SELECT kode FROM peran WHERE id=?');
                $roleQuery->execute([$teacher['peran_id'] ?? 0]);
                if (!$teacher || (int)$teacher['aktif'] !== 1 || $roleQuery->fetchColumn() !== 'DOSEN') {
                    DomainInput::invalid('dosen_id', 'Pilih dosen aktif untuk penugasan akademik.');
                }
            }
            $this->db->prepare('UPDATE tiket_bantuan SET dosen_id=?,diperbarui_pada=UTC_TIMESTAMP() WHERE id=?')->execute([$teacherId,$id]);
            $this->audit($actor, 'TIKET_TUGASKAN', $id, ['dosen_id'=>$teacherId]);
            return ['id'=>$id,'dosen_id'=>$teacherId];
        });
    }

    public function teachers(array $actor): array
    {
        self::role($actor, 'ADMIN_MASTER');
        return $this->db->query("SELECT u.id,u.nama FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE u.aktif=1 AND p.kode='DOSEN' ORDER BY u.nama,u.id")->fetchAll();
    }

    private function nextStatuses(array $actor, string $current): array
    {
        $next = match($current) {
            'TERBUKA'=>['DIPROSES','MENUNGGU_PENGGUNA','SELESAI','DITUTUP'],
            'DIPROSES'=>['MENUNGGU_PENGGUNA','SELESAI','DITUTUP'],
            'MENUNGGU_PENGGUNA'=>['DIPROSES','SELESAI','DITUTUP'],
            'SELESAI'=>['DITUTUP'],
            default=>[],
        };
        if ($actor['peran'] === 'ADMIN_MASTER' && in_array($current, ['SELESAI','DITUTUP'], true)) {
            $next[] = 'TERBUKA';
        }
        return $next;
    }

    private function access(array $actor, array $ticket): void
    {
        if ($actor['peran'] === 'MAHASISWA' && (int)$ticket['pengguna_id'] !== (int)$actor['id']) {
            self::forbidden('Anda hanya dapat mengakses tiket bantuan sendiri.');
        }
        if ($actor['peran'] === 'DOSEN' && ((int)($ticket['dosen_id'] ?? 0) !== (int)$actor['id'] || !in_array($ticket['kategori'], self::ACADEMIC_CATEGORIES, true))) {
            self::forbidden('Akses hanya untuk tiket akademik yang ditugaskan kepada Anda.');
        }
    }

    private function lock(int $id): array
    {
        $query = $this->db->prepare('SELECT * FROM tiket_bantuan WHERE id=? FOR UPDATE');
        $query->execute([$id]);
        return $query->fetch() ?: self::missing('Tiket bantuan');
    }

    private function touch(int $id): void
    {
        $this->db->prepare('UPDATE tiket_bantuan SET diperbarui_pada=UTC_TIMESTAMP() WHERE id=?')->execute([$id]);
    }

    private function audit(array $actor, string $action, int $id, array $details = []): void
    {
        (new AuditService($this->db))->record($actor, $action, 'tiket_bantuan', $id, $details);
    }

    private function select(): string
    {
        return 'SELECT t.*,u.nama AS pengguna_nama,d.nama AS dosen_nama FROM tiket_bantuan t JOIN pengguna u ON u.id=t.pengguna_id LEFT JOIN pengguna d ON d.id=t.dosen_id';
    }
}

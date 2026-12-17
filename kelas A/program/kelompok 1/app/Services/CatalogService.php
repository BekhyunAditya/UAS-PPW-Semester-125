<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\ModulModel;
use App\Validators\DomainInput;
use PDO;
use PDOException;

final class CatalogService extends DomainService
{
    public function listing(array $filters = []): array
    {
        $clean = [];
        foreach (['semester_id', 'mata_kuliah_id'] as $key) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $clean[$key] = DomainInput::integer($filters, $key, 'Kategori', 1, 4294967295);
            }
        }
        $clean['q'] = DomainInput::text($filters, 'q', 'Pencarian', 120, false);
        return array_map(static fn(array $row): array => ModulService::publicModule(self::numbers($row)),
            (new ModulModel($this->db))->listing(true, null, $clean));
    }

    public function detail(int $id): array
    {
        return (new ModulService($this->db))->detail($id);
    }

    public function semesters(bool $onlyActive = true): array
    {
        $sql = 'SELECT s.*, (SELECT COUNT(*) FROM mata_kuliah k WHERE k.semester_id=s.id'
            . ($onlyActive ? ' AND k.aktif=1' : '') . ') AS jumlah_mata_kuliah FROM semester s'
            . ($onlyActive ? ' WHERE s.aktif=1' : '') . ' ORDER BY s.nomor,s.id';
        return array_map(self::numbers(...), $this->db->query($sql)->fetchAll());
    }

    public function courses(bool $onlyActive = true, ?int $semester = null): array
    {
        $conditions = $onlyActive ? ['k.aktif=1', 's.aktif=1'] : [];
        $params = [];
        if ($semester !== null) { $conditions[]='k.semester_id=?'; $params[]=$semester; }
        $sql = 'SELECT k.*, s.nomor AS semester_nomor, s.nama AS semester_nama,
            (SELECT COUNT(*) FROM modul m WHERE m.mata_kuliah_id=k.id'
            . ($onlyActive ? ' AND m.aktif=1' : '') . ') AS jumlah_modul
            FROM mata_kuliah k JOIN semester s ON s.id=k.semester_id'
            . ($conditions ? ' WHERE '.implode(' AND ',$conditions) : '') . ' ORDER BY s.nomor,k.nama,k.id';
        $statement=$this->db->prepare($sql); $statement->execute($params);
        return array_map(self::numbers(...),$statement->fetchAll());
    }

    public function categories(array $actor): array
    {
        self::role($actor,'DOSEN','ADMIN_MASTER');
        return ['semesters'=>$this->semesters(false),'courses'=>$this->courses(false)];
    }

    public function createCategory(array $actor, array $input): array
    {
        self::role($actor,'DOSEN','ADMIN_MASTER');
        $type=DomainInput::choice($input,'type','Jenis kategori',['semester','mata-kuliah']);
        try {
            return $this->transaction(function () use ($actor,$type,$input): array {
                [$table,$values]=$this->categoryInput($type,$input);
                $columns=implode(',',array_keys($values));
                $placeholders=implode(',',array_fill(0,count($values),'?'));
                $this->db->prepare("INSERT INTO $table ($columns) VALUES ($placeholders)")->execute(array_values($values));
                $id=(int)$this->db->lastInsertId();
                $this->audit($actor,'TAMBAH_KATEGORI',$table,$id);
                return $this->category($table,$id);
            });
        } catch(PDOException $error) { $this->categoryError($error,$type); }
    }

    public function updateCategory(array $actor, string $type, int $id, array $input): array
    {
        self::role($actor,'DOSEN','ADMIN_MASTER');
        $table=match($type) { 'semester'=>'semester', 'mata-kuliah'=>'mata_kuliah', default=>self::missing('Kategori') };
        try {
            return $this->transaction(function () use ($actor,$table,$type,$id,$input): array {
                $current=$this->category($table,$id,true);
                if (($input['aksi'] ?? '') === 'hapus') {
                    $relation=$table==='semester'
                        ? ['SELECT id FROM mata_kuliah WHERE semester_id=? LIMIT 1', 'Semester masih memiliki mata kuliah. Pindahkan relasi terlebih dahulu.']
                        : ['SELECT id FROM modul WHERE mata_kuliah_id=? LIMIT 1', 'Mata kuliah masih memiliki modul. Pindahkan relasi terlebih dahulu.'];
                    $statement=$this->db->prepare($relation[0]); $statement->execute([$id]);
                    if ($statement->fetch()) self::conflict($relation[1]);
                    $this->db->prepare("DELETE FROM $table WHERE id=?")->execute([$id]);
                    $this->audit($actor,'HAPUS_KATEGORI',$table,$id);
                    return $current;
                }
                [, $values]=$this->categoryInput($type,$input);
                if ((int)$current['aktif']===1 && $values['aktif']===0) {
                    $field=$table==='semester'?'k.semester_id':'m.mata_kuliah_id';
                    $statement=$this->db->prepare("SELECT p.id FROM pengajuan p JOIN modul m ON m.id=p.modul_id
                        JOIN mata_kuliah k ON k.id=m.mata_kuliah_id WHERE $field=? AND p.status IN ('DIAJUKAN','TERESERVASI') LIMIT 1");
                    $statement->execute([$id]);
                    if ($statement->fetch()) self::conflict('Selesaikan atau batalkan pengajuan modul aktif sebelum menonaktifkan kategori.');
                }
                $assignments=implode(',',array_map(static fn(string $key):string=>"$key=?",array_keys($values)));
                $this->db->prepare("UPDATE $table SET $assignments WHERE id=?")->execute([...array_values($values),$id]);
                $this->audit($actor,'UBAH_KATEGORI',$table,$id);
                return $this->category($table,$id);
            });
        } catch(PDOException $error) { $this->categoryError($error,$type); }
    }

    private function categoryInput(string $type,array $input): array
    {
        $active=DomainInput::integer($input+['aktif'=>1],'aktif','Status aktif',0,1);
        if($type==='semester') return ['semester',[
            'nomor'=>DomainInput::integer($input,'nomor','Nomor semester',1,14),
            'nama'=>DomainInput::text($input,'nama','Nama semester',60),'aktif'=>$active]];
        $semester=DomainInput::integer($input,'semester_id','Semester',1,4294967295);
        $parent=$this->category('semester',$semester,true);
        if($active===1 && (int)$parent['aktif']!==1) DomainInput::invalid('semester_id','Pilih semester yang aktif.');
        return ['mata_kuliah',[
            'semester_id'=>$semester,'kode'=>strtoupper(DomainInput::text($input,'kode','Kode mata kuliah',24)),
            'nama'=>DomainInput::text($input,'nama','Nama mata kuliah',120),'aktif'=>$active]];
    }

    private function category(string $table,int $id,bool $lock=false): array
    {
        $statement=$this->db->prepare("SELECT * FROM $table WHERE id=?".($lock?' FOR UPDATE':''));
        $statement->execute([$id]);
        return self::numbers($statement->fetch() ?: self::missing('Kategori'));
    }

    private function categoryError(PDOException $error,string $type): never
    {
        if(self::duplicate($error)) DomainInput::invalid($type==='semester'?'nomor':'kode','Nomor semester atau kode mata kuliah sudah digunakan.');
        if((int)($error->errorInfo[1]??0)===1451) self::conflict('Kategori masih memiliki relasi dan tidak dapat dihapus.');
        throw $error;
    }

    private function audit(array $actor,string $action,string $object,int $id): void
    {
        $this->db->prepare('INSERT INTO audit_log(aktor_id,aksi,objek,objek_id,dibuat_pada) VALUES(?,?,?,?,UTC_TIMESTAMP())')
            ->execute([(int)$actor['id'],$action,$object,$id]);
    }

    private static function numbers(array $row): array
    {
        foreach(['id','aktif','nomor','semester_id','semester_nomor','jumlah_mata_kuliah','jumlah_modul',
            'mata_kuliah_id','stok_tersedia'] as $key) if(isset($row[$key])) $row[$key]=(int)$row[$key];
        return $row;
    }
}

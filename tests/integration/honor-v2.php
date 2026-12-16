<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
require dirname(__DIR__,2).'/app/Core/Database.php';
use App\Services\HonorService;
$db=App\Core\Database::connect();
$actors=$db->query('SELECT u.id,u.nama,p.kode AS peran FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE u.id IN (21,31,32,41)')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
foreach($actors as $id=>&$a)$a['id']=$id;unset($a);
$s=new HonorService($db);$admin=$actors[41];$teacher=$actors[32];$other=$actors[31];
$own=$s->listing($teacher);check(count($own)>=1,'Dosen sees own verified honor');
foreach($own as $h)check((int)$h['mentor_id']===32,'Every returned honor belongs to authenticated dosen');
expectError(403,'AKSES_DITOLAK',fn()=>$s->detail($other,901),'Other dosen cannot read honor IDOR');
expectError(403,'AKSES_DITOLAK',fn()=>$s->listing($actors[21]),'Student cannot read internal finance');
expectError(403,'AKSES_DITOLAK',fn()=>$s->pay($teacher,901),'Dosen cannot set payment status');
check(count($s->listing($admin,null,['dosen_id'=>'32']))>=1,'Admin filters honor by dosen');
check($s->listing($admin,null,['dari'=>'2000-01-01','sampai'=>'2000-01-02'])===[],'Date filter narrows actual sessions');
expectError(422,'INPUT_TIDAK_VALID',fn()=>$s->listing($admin,'DICAIRKAN'),'Old honor status rejected');
expectError(422,'INPUT_TIDAK_VALID',fn()=>$s->listing($admin,null,['dari'=>'2026-02-31']),'Impossible date rejected');
check(!str_contains(json_encode($own),'password_hash'),'Honor DTO never exposes password hashes');
echo "HONOR V2 READ-ACCESS TESTS COMPLETE\n";
$db->beginTransaction();
try {
 $db->exec("UPDATE sesi SET jadwal_mulai='2026-11-28 19:00:00' WHERE id=504");
 $day=$s->listing($admin,null,['dari'=>'2026-11-29','sampai'=>'2026-11-29']);
 check(in_array(901,array_column($day,'id'),true),'Honor date filters use WIB for early-morning sessions');
} finally { $db->rollBack(); }

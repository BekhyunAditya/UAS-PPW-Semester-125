<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Core\Database;
try {
    $options=getopt('',['database:','confirm:']);
    $expected='academic_care_v2_demo';
    if(($options['database']??'')!==$expected || ($options['confirm']??'')!=='ERASE_DEMO_'.$expected) {
        throw new RuntimeException('Reset refused. Supply --database=academic_care_v2_demo --confirm=ERASE_DEMO_academic_care_v2_demo.');
    }
    $db=Database::connect();
    if($db->query('SELECT DATABASE()')->fetchColumn()!==$expected) throw new RuntimeException('Reset refused: connection is not the explicitly named V2 demo schema.');
    if($db->query('SELECT kode FROM peran ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)!==['MAHASISWA','DOSEN','ADMIN_MASTER']) throw new RuntimeException('Reset refused: expected the initialized V2 demo schema.');
    $seed=file_get_contents(__DIR__.'/demo.sql');
    if($seed===false) throw new RuntimeException('Demo seed could not be read.');
    $seed=preg_replace('/^\s*(?:USE\s+academic_care_v2_demo|START TRANSACTION|COMMIT)\s*;\s*$/mi','',$seed);
    $db->beginTransaction();
    foreach(['balasan_tiket','tiket_bantuan','faq','faq_kategori','password_reset','audit_log','rate_limit',
        'riwayat_layanan','mutasi_stok','reservasi_stok','honor','sesi','pengajuan','modul','mata_kuliah','semester','jenis_layanan','pengguna','peran'] as $table) $db->exec('DELETE FROM '.$table);
    $db->exec($seed);
    $db->commit();
    fwrite(STDOUT,"V2 demo reset complete: academic_care_v2_demo only.\n");
} catch(Throwable $error) {
    if(isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR,$error->getMessage()."\n"); exit(1);
}

<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';

$dsn=getenv('AC_UPGRADE_DSN') ?: str_replace('dbname=academic_care_v2_test','dbname=academic_care_v2_upgrade',getenv('ACADEMIC_CARE_DSN') ?: '');
$db=new PDO($dsn,getenv('ACADEMIC_CARE_DB_USER')?:'',getenv('ACADEMIC_CARE_DB_PASSWORD')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$database=$db->query('SELECT DATABASE()')->fetchColumn();
check(is_string($database) && str_ends_with($database,'_upgrade'),'Migration test reads only the isolated upgrade schema');
$roles=$db->query('SELECT id,kode FROM peran ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
check($roles===[1=>'MAHASISWA',2=>'DOSEN',3=>'ADMIN_MASTER'],'Upgrade has exactly three mapped role identities');
check($db->query('SELECT GROUP_CONCAT(id ORDER BY id) FROM pengguna')->fetchColumn()==='21,22,31,32,41,51','Upgrade preserves all existing user IDs');
check((int)$db->query('SELECT COUNT(*) FROM pengguna WHERE nim IS NOT NULL')->fetchColumn()===0,'Upgrade does not invent NIM for existing students');
check((int)$db->query('SELECT COUNT(*) FROM pengguna WHERE peran_id=3')->fetchColumn()===2,'Both old admin accounts map without changing user identity');
check((int)$db->query('SELECT COUNT(*) FROM pengajuan')->fetchColumn()===11,'Upgrade retains all eleven submissions');
check((int)$db->query('SELECT COUNT(*) FROM riwayat_layanan')->fetchColumn()===19,'Upgrade retains all nineteen historical events');
check($db->query('SELECT GROUP_CONCAT(id ORDER BY id) FROM sesi')->fetchColumn()==='501,502,503,504','Upgrade retains session IDs');
check($db->query('SELECT status FROM reservasi_stok WHERE pengajuan_id=108')->fetchColumn()==='AKTIF','Upgrade preserves active stock reservation');
check($db->query('SELECT CONCAT(stok_fisik,\':\',stok_terreservasi) FROM modul WHERE id=8')->fetchColumn()==='3:2','Upgrade preserves physical and reserved stock exactly');
check((int)$db->query('SELECT COUNT(*) FROM mutasi_stok')->fetchColumn()===4,'Upgrade retains every stock movement');
$honor=$db->query('SELECT * FROM honor WHERE id=901')->fetch();
check($honor['status']==='SUDAH_DIBAYAR' && (int)$honor['nominal_rupiah']===73438,'Upgrade renames payment status and preserves historical amount');
check($honor['dicairkan_pada']==='2026-11-01 08:00:00' && (int)$honor['dicairkan_oleh_id']===51,'Upgrade preserves historical payment time and actor');
check((int)$db->query("SELECT COUNT(*) FROM modul m JOIN mata_kuliah k ON k.id=m.mata_kuliah_id WHERE k.kode='LEGACY-V1' AND m.pembuat_id IS NULL")->fetchColumn()===5,'Legacy modules map transparently to legacy category without invented owners');
check((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'")->fetchColumn()===19,'Upgrade installs all nineteen V2 tables');
check((int)$db->query('SELECT COUNT(*) FROM modul m LEFT JOIN mata_kuliah k ON k.id=m.mata_kuliah_id WHERE k.id IS NULL')->fetchColumn()===0,'Every upgraded module has a valid normalized category');
echo "Migration V2 preservation complete.\n";

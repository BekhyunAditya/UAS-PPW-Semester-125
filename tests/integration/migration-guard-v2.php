<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';

$dsn=getenv('AC_UPGRADE_DSN') ?: str_replace('dbname=academic_care_v2_test','dbname=academic_care_v2_upgrade',getenv('ACADEMIC_CARE_DSN') ?: '');
$db=new PDO($dsn,getenv('ACADEMIC_CARE_DB_USER')?:'',getenv('ACADEMIC_CARE_DB_PASSWORD')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$database=$db->query('SELECT DATABASE()')->fetchColumn();
check(is_string($database) && str_ends_with($database,'_upgrade'),'SQL migration guard uses only isolated upgrade schema');

function migrationSignature(PDO $db): string
{
    $tables=$db->query("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE' ORDER BY table_name")->fetchAll(PDO::FETCH_COLUMN);
    $snapshot=[];
    foreach($tables as $table) {
        // Metadata-provided names only; no request input is interpolated.
        $quoted='`'.str_replace('`','``',$table).'`';
        $snapshot[$table]=[$db->query('SHOW CREATE TABLE '.$quoted)->fetch(PDO::FETCH_NUM)[1],$db->query('SELECT * FROM '.$quoted.' ORDER BY 1')->fetchAll()];
    }
    return hash('sha256',serialize($snapshot));
}

$before=migrationSignature($db);
$sql=file_get_contents(dirname(__DIR__,2).'/database/migrations/002_academic_care_v2.sql');
if(!preg_match('/CREATE PROCEDURE ac_migrate_v2\(\).*?END\$\$/s',$sql,$match)) throw new RuntimeException('Migration routine not found.');
$routine=substr($match[0],0,-2);
$db->exec('SET @ac_v2_backup_confirmed=0,@ac_v2_admin_mapping_approved=0');
$db->exec('DROP PROCEDURE IF EXISTS ac_migrate_v2');
try {
    $db->exec($routine);
    try { $db->exec('CALL ac_migrate_v2()'); check(false,'SQL migration requires backup and role review flags'); }
    catch(PDOException $error) { check((int)($error->errorInfo[1]??0)===1644 && str_contains($error->getMessage(),'Backup confirmation'),'SQL migration requires backup and role review flags'); }
} finally { $db->exec('DROP PROCEDURE IF EXISTS ac_migrate_v2'); }
check(migrationSignature($db)===$before,'Refused migration leaves every existing table definition and row byte-identical');

<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Core\Database;

function executeMigration(PDO $db,string $path): void
{
    $delimiter=';'; $buffer='';
    foreach(file($path,FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if(preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i',$line,$match)) { $delimiter=$match[1]; continue; }
        if(trim($buffer)==='' && (trim($line)==='' || str_starts_with(ltrim($line),'--'))) continue;
        $buffer.=$line."\n"; $trimmed=rtrim($buffer);
        if(str_ends_with($trimmed,$delimiter)) {
            $sql=substr($trimmed,0,-strlen($delimiter));
            if(trim($sql)!=='') $db->exec($sql);
            $buffer='';
        }
    }
    if(trim($buffer)!=='') throw new RuntimeException('Migration ended with an incomplete SQL statement.');
}

try {
    $options=getopt('',['database:','backup:','approve-role-mapping']);
    $database=$options['database']??''; $backup=$options['backup']??'';
    if(!is_string($database) || !preg_match('/^[A-Za-z0-9_]{1,64}$/D',$database)) throw new RuntimeException('Supply the exact existing --database name.');
    if(!array_key_exists('approve-role-mapping',$options)) throw new RuntimeException('Review existing administrators and mentor mapping, then supply --approve-role-mapping.');
    if(!is_string($backup) || !is_file($backup) || !is_readable($backup) || filesize($backup)<1024) throw new RuntimeException('Supply --backup with a readable complete SQL backup created before upgrading.');
    $backupText=file_get_contents($backup);
    if($backupText===false || !preg_match('/CREATE TABLE\s+(?:IF NOT EXISTS\s+)?`?pengguna`?/i',$backupText)
        || !preg_match('/INSERT INTO\s+`?pengguna`?/i',$backupText)) throw new RuntimeException('Backup must contain the user table schema and data; verify and restore-test it first.');
    $db=Database::connect();
    if($db->query('SELECT DATABASE()')->fetchColumn()!==$database) throw new RuntimeException('Database option does not match the configured connection.');
    $db->exec('SET @ac_v2_backup_confirmed=1, @ac_v2_admin_mapping_approved=1');
    $statement=$db->prepare('SET @ac_v2_backup_sha256=?'); $statement->execute([hash_file('sha256',$backup)]);
    executeMigration($db,__DIR__.'/migrations/002_academic_care_v2.sql');
    fwrite(STDOUT,"V2 migration complete. Run database/verification.sql and regression tests before restoring web traffic.\n");
} catch(Throwable $error) {
    fwrite(STDERR,"Migration stopped: ".$error->getMessage()."\nDDL may have auto-committed. If any DDL ran, restore the verified backup before retrying.\n"); exit(1);
}

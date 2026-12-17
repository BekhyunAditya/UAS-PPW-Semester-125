<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use App\Services\PengajuanService;
use App\Core\HttpError;
class NoConnection extends PDO { public function __construct() {} }
$service=new PengajuanService(new NoConnection());
try { $service->transition(['id'=>41,'peran'=>'ADMIN_MASTER'],1,['aksi'=>'INVALID']); }
catch (HttpError $e) { check($e->status===422,'Admin Master reaches validated domain operation'); }
foreach (['MENTOR','ADMIN_OPERASIONAL','ADMIN_KEUANGAN'] as $legacy) {
 expectError(403,'AKSES_DITOLAK',fn()=>$service->transition(['id'=>41,'peran'=>$legacy],1,['aksi'=>'INVALID']),'Legacy role rejected: '.$legacy);
}

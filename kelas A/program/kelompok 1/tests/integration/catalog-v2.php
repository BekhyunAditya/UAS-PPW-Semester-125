<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Services\CatalogService;
use App\Services\ModulService;

check(class_exists(CatalogService::class), 'V2 catalog service is available');
$db = Database::connect();
$actors = $db->query('SELECT u.id, p.kode AS peran FROM pengguna u JOIN peran p ON p.id=u.peran_id ORDER BY u.id')->fetchAll();
$student = array_values(array_filter($actors, fn($a) => $a['peran'] === 'MAHASISWA'))[0];
$teachers = array_values(array_filter($actors, fn($a) => $a['peran'] === 'DOSEN'));
$admin = array_values(array_filter($actors, fn($a) => $a['peran'] === 'ADMIN_MASTER'))[0];
check(count($teachers) >= 2, 'Catalog fixture contains two teachers');
[$teacher, $other] = $teachers;
$catalog = new CatalogService($db);
$modules = new ModulService($db);
$suffix = strtoupper(bin2hex(random_bytes(4)));
$semester = $course = $module = $empty = null;
try {
    expectError(403, 'AKSES_DITOLAK', fn() => $catalog->categories($student), 'Student cannot manage academic categories');
    expectError(403, 'AKSES_DITOLAK', fn() => $modules->listing(false, $student), 'Student cannot list stock management data');
    $semester = $catalog->createCategory($teacher, ['type'=>'semester','nomor'=>12,'nama'=>'Semester uji katalog','aktif'=>1]);
    check($semester['nomor'] === 12, 'Teacher can add a valid semester');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $catalog->createCategory($teacher, ['type'=>'semester','nomor'=>15,'nama'=>'Invalid','aktif'=>1]), 'Semester number outside 1–14 is rejected');
    $course = $catalog->createCategory($teacher, ['type'=>'mata-kuliah','semester_id'=>$semester['id'],'kode'=>'T-'.$suffix,'nama'=>'Mata kuliah uji','aktif'=>1]);
    check($course['semester_id'] === $semester['id'], 'Course belongs to its chosen semester');
    $input = ['kode'=>'M-'.$suffix,'judul'=>'Modul <contoh> '.$suffix,'mata_kuliah_id'=>$course['id'],'deskripsi'=>'Materi relasi dan transaksi.','aktif'=>1];
    expectError(403, 'AKSES_DITOLAK', fn() => $modules->create($student, $input), 'Student cannot add a module');
    $module = $modules->create($teacher, $input + ['pembuat_id'=>$other['id']]);
    check($module['pembuat_id'] === (int)$teacher['id'], 'Module owner comes from authenticated teacher, not posted owner');
    check($module['stok_fisik'] === 0 && $module['semester_id'] === $semester['id'], 'New module has zero stock and joined semester');
    check(count($catalog->listing(['semester_id'=>$semester['id'],'mata_kuliah_id'=>$course['id'],'q'=>$suffix])) === 1, 'Public catalog combines semester, course and search filters');
    check(count($catalog->listing(['mata_kuliah_id'=>1,'q'=>$suffix])) === 0, 'Unrelated course excludes module');
    $public = $catalog->detail($module['id']);
    check($public['mata_kuliah_nama'] === 'Mata kuliah uji' && $public['deskripsi'] === $input['deskripsi'], 'Public module detail includes course and learning material');
    check(array_intersect(['mutasi','pembuat_id','stok_fisik','stok_terreservasi'],array_keys($public))===[], 'Public detail excludes management and actor data');
    check(count(array_filter($modules->listing(false,$other), fn($m) => $m['id']===$module['id']))===0, 'Teacher management list excludes other owners');
    expectError(403,'AKSES_DITOLAK',fn()=>$modules->detail($module['id'],$other),'Teacher cannot read another module management detail');
    expectError(403,'AKSES_DITOLAK',fn()=>$modules->update($other,$module['id'],$input),'Teacher cannot change another teacher module');
    expectError(403,'AKSES_DITOLAK',fn()=>$modules->receive($other,$module['id'],['jumlah'=>2,'ref_masuk'=>'11111111-1111-4111-8111-'.strtolower(str_pad($suffix,12,'0'))]),'Teacher cannot receive stock for another owner');
    expectError(403,'AKSES_DITOLAK',fn()=>$modules->delete($other,$module['id']),'Teacher cannot delete another owner module');
    expectError(409,'KONFLIK_STATUS',fn()=>$catalog->updateCategory($teacher,'mata-kuliah',$course['id'],['aksi'=>'hapus']),'Referenced course cannot be deleted');
    expectError(409,'KONFLIK_STATUS',fn()=>$catalog->updateCategory($teacher,'semester',$semester['id'],['aksi'=>'hapus']),'Referenced semester cannot be deleted');
    $updated=$modules->update($teacher,$module['id'],array_replace($input,['judul'=>'Modul diperbarui '.$suffix]));
    check($updated['judul']==='Modul diperbarui '.$suffix,'Teacher can edit own module');
    $ref='22222222-2222-4222-8222-'.strtolower(str_pad($suffix,12,'0'));
    $received=$modules->receive($teacher,$module['id'],['jumlah'=>3,'ref_masuk'=>$ref]);
    check($received['stok_fisik']===3 && count($received['mutasi'])===1,'Teacher stock receipt updates balance and immutable movement');
    expectError(409,'KONFLIK_STATUS',fn()=>$modules->receive($teacher,$module['id'],['jumlah'=>3,'ref_masuk'=>$ref]),'Duplicate stock receipt does not double balance');
    check($modules->detail($module['id'],$admin)['stok_fisik']===3,'Admin can inspect all module stock');
    $catalog->updateCategory($admin,'mata-kuliah',$course['id'],['semester_id'=>$semester['id'],'kode'=>'T-'.$suffix,'nama'=>'Mata kuliah uji','aktif'=>0]);
    check($catalog->listing(['q'=>$suffix])===[],'Inactive course hides its modules from public catalog');
    expectError(404,'DATA_TIDAK_DITEMUKAN',fn()=>$catalog->detail($module['id']),'Inactive hierarchy cannot be opened through direct public URL');
    expectError(422,'INPUT_TIDAK_VALID',fn()=>$modules->create($teacher,array_replace($input,['kode'=>'N-'.$suffix])),'New modules cannot target inactive course');
    $catalog->updateCategory($admin,'mata-kuliah',$course['id'],['semester_id'=>$semester['id'],'kode'=>'T-'.$suffix,'nama'=>'Mata kuliah uji','aktif'=>1]);
    check(count($catalog->courses(true,$semester['id']))===1,'Semester drilldown lists related active course');
    check($catalog->courses(true,$semester['id'])[0]['jumlah_modul']===1,'Course card counts public modules');
    $empty=$modules->create($admin,array_replace($input,['kode'=>'E-'.$suffix]));
    $modules->delete($admin,$empty['id']); $empty=null;
    expectError(409,'KONFLIK_STATUS',fn()=>$modules->delete($teacher,$module['id']),'Module with stock history cannot be deleted');
    check($modules->detail($module['id'],$teacher)['stok_fisik']===3,'Rejected operations preserve stock');
    $audit=$db->prepare("SELECT COUNT(*) FROM audit_log WHERE objek='modul' AND objek_id=? AND aksi IN ('TAMBAH_MODUL','UBAH_MODUL','STOK_MASUK')");
    $audit->execute([$module['id']]);
    check((int)$audit->fetchColumn()===3,'Module create, edit and receipt write administrative audit events');
    echo "Catalog V2 integration complete.\n";
} finally {
    // Cleanup only this test's records; production services never contain test cleanup methods.
    if ($module) { $db->prepare('DELETE FROM mutasi_stok WHERE modul_masuk_id=?')->execute([$module['id']]); $db->prepare('DELETE FROM modul WHERE id=?')->execute([$module['id']]); }
    if ($empty) $db->prepare('DELETE FROM modul WHERE id=?')->execute([$empty['id']]);
    if ($course) $db->prepare('DELETE FROM mata_kuliah WHERE id=?')->execute([$course['id']]);
    if ($semester) $db->prepare('DELETE FROM semester WHERE id=?')->execute([$semester['id']]);
}

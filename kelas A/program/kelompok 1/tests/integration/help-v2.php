<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Core\HttpError;
use App\Controllers\Web\HelpController;
use App\Services\FaqService;
use App\Services\SupportService;

if (($argv[1] ?? '') === '--reply-worker') {
    $workerDb = Database::connect();
    $query = $workerDb->prepare('SELECT u.id,p.kode AS peran FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE u.id=?');
    $query->execute([(int)$argv[2]]);
    $workerActor = $query->fetch();
    file_put_contents($argv[4].'.ready','ready');
    try {
        (new SupportService($workerDb))->reply($workerActor,(int)$argv[3],['isi'=>'Concurrent reply must be rejected.']);
        $outcome = ['status'=>200];
    } catch (HttpError $error) {
        $outcome = ['status'=>$error->status,'code'=>$error->errorCode];
    }
    file_put_contents($argv[4],json_encode($outcome,JSON_THROW_ON_ERROR));
    exit;
}

// Missing publication filtering, ownership checks, or ticket state guards must
// change the observed rows/errors below. Fixtures are real committed DB rows.
check(class_exists(FaqService::class) && class_exists(SupportService::class), 'FAQ and ticket features are available');
$db = Database::connect();
$actors = [];
foreach ($db->query('SELECT u.id,u.nama,p.kode AS peran FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE u.aktif=1 ORDER BY u.id')->fetchAll() as $row) {
    $actors[$row['peran']][] = $row;
}
check(isset($actors['MAHASISWA'][1], $actors['DOSEN'][1], $actors['ADMIN_MASTER'][0]), 'V2 demo has ownership fixtures');
[$student, $otherStudent] = $actors['MAHASISWA'];
[$teacher, $otherTeacher] = $actors['DOSEN'];
$admin = $actors['ADMIN_MASTER'][0];
$tag = 'help-' . bin2hex(random_bytes(6));
$faq = new FaqService($db);
$support = new SupportService($db);
$faqIds = $ticketIds = $categoryIds = $userIds = [];

// A concurrent writer must wait for the ticket row, then authorize against the
// committed assignment/status rather than a stale pre-lock snapshot.
$blockedReply = static function(array $actor, int $id, callable $change, int $wantedStatus, string $label) use ($db): void {
    $resultFile = tempnam(sys_get_temp_dir(),'ac-help-v2-');
    unlink($resultFile);
    $process = null; $pipes = [];
    try {
        $db->beginTransaction();
        $db->prepare('SELECT id FROM tiket_bantuan WHERE id=? FOR UPDATE')->execute([$id]);
        $change();
        $process = proc_open([PHP_BINARY,__FILE__,'--reply-worker',(string)$actor['id'],(string)$id,$resultFile],
            [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
        check(is_resource($process), $label.' starts a second real database connection');
        fclose($pipes[0]);
        $deadline = microtime(true)+5;
        while (!is_file($resultFile.'.ready') && microtime(true)<$deadline) { usleep(10000); }
        check(is_file($resultFile.'.ready'), $label.' worker reaches the mutation');
        usleep(150000);
        check(!is_file($resultFile), $label.' waits for the locked ticket row');
        $db->commit();
        $deadline = microtime(true)+10;
        while (!is_file($resultFile) && microtime(true)<$deadline && proc_get_status($process)['running']) { usleep(10000); }
        $stderr = stream_get_contents($pipes[2]);
        check(is_file($resultFile), $label.' finishes after lock release'.($stderr ? ': '.$stderr : ''));
        $outcome = json_decode(file_get_contents($resultFile),true,512,JSON_THROW_ON_ERROR);
        check($outcome['status'] === $wantedStatus, $label.' rechecks the committed state');
    } finally {
        if ($db->inTransaction()) { $db->rollBack(); }
        foreach ($pipes as $pipe) { if (is_resource($pipe)) { fclose($pipe); } }
        if (is_resource($process)) { proc_terminate($process); proc_close($process); }
        foreach ([$resultFile,$resultFile.'.ready'] as $file) { if (is_file($file)) { unlink($file); } }
    }
};

try {
    $_POST = [];
    $studentController = new HelpController($db,$student);
    $teacherController = new HelpController($db,$teacher);
    $adminController = new HelpController($db,$admin);
    expectError(401,'PERLU_LOGIN',fn() => (new HelpController($db,null))->tickets(),'Anonymous visitors cannot read ticket workspace');
    expectError(403,'AKSES_DITOLAK',fn() => $studentController->manageFaq(),'Student cannot open FAQ management route');
    foreach ([$studentController->createTicket(...),$teacherController->createFaq(...),fn() => $adminController->updateFaq('1'),$adminController->saveFaqCategory(...),fn() => $studentController->reply('1'),fn() => $adminController->transition('1'),fn() => $adminController->assign('1')] as $index=>$mutation) {
        expectError(403,'CSRF_TIDAK_VALID',$mutation,'Help mutation '.($index+1).' rejects missing CSRF');
    }

    expectError(403, 'AKSES_DITOLAK', fn() => $faq->saveCategory($teacher, ['nama'=>$tag]), 'Only admin can manage FAQ categories');
    $category = $faq->saveCategory($admin, ['nama'=>$tag]);
    $categoryIds[] = $category['id'];
    $secondCategory = $faq->saveCategory($admin, ['nama'=>$tag.'-other']);
    $categoryIds[] = $secondCategory['id'];
    $renamed = $faq->saveCategory($admin,['id'=>$secondCategory['id'],'nama'=>$tag.'-renamed']);
    check($renamed['id'] === $secondCategory['id'] && $renamed['nama'] === $tag.'-renamed','Admin category rename retains its identity');
    $base = ['kategori_id'=>$category['id'], 'pertanyaan'=>$tag.' Apa layanan gratis?', 'jawaban'=>'Ya, <script>alert(1)</script> tetap teks.', 'status'=>'DRAFT', 'urutan'=>'3'];
    expectError(403, 'AKSES_DITOLAK', fn() => $faq->create($student, $base), 'Students cannot create FAQ');
    $draft = $faq->create($teacher, $base + ['pembuat_id'=>$admin['id']]);
    $faqIds[] = $draft['id'];
    check((int)$draft['pembuat_id'] === (int)$teacher['id'], 'FAQ ownership comes from actor, ignoring forged creator');
    check($faq->published($tag) === [], 'Draft FAQ is hidden from anonymous search');
    expectError(403, 'AKSES_DITOLAK', fn() => $faq->update($otherTeacher, $draft['id'], $base), 'Teacher cannot edit another teacher FAQ');
    expectError(403, 'AKSES_DITOLAK', fn() => $faq->detail($otherTeacher, $draft['id']), 'Teacher cannot read another teacher management detail');
    $published = $faq->update($teacher, $draft['id'], array_replace($base, ['status'=>'PUBLIK']));
    check($published['status'] === 'PUBLIK' && (int)$published['diperbarui_oleh_id'] === (int)$teacher['id'], 'Teacher can publish own FAQ and updater is recorded');
    $other = $faq->create($admin, array_replace($base, ['kategori_id'=>$secondCategory['id'],'status'=>'PUBLIK','pertanyaan'=>$tag.' pertanyaan lain']));
    $faqIds[] = $other['id'];
    check(count($faq->published($tag, $category['id'])) === 1, 'FAQ category filter excludes other category');
    check(count($faq->published($tag.' Apa')) === 1, 'FAQ search matches stored question');
    check(count($faq->published('alert(1)', $category['id'])) === 1, 'FAQ search also matches stored answer');
    check(!in_array($other['id'], array_column($faq->listing($teacher), 'id')), 'Teacher FAQ management list is owner scoped');
    $faq->archive($admin, $draft['id']);
    check($faq->published($tag, $category['id']) === [], 'Admin archives FAQ by removing public visibility');
    expectError(403,'AKSES_DITOLAK',fn() => $faq->archive($teacher,$other['id']),'Teacher cannot archive another author FAQ');
    $adminEdit = $faq->update($admin,$draft['id'],array_replace($base,['jawaban'=>'Diperbarui admin.']));
    check((int)$adminEdit['pembuat_id'] === (int)$teacher['id'] && (int)$adminEdit['diperbarui_oleh_id'] === (int)$admin['id'],'Admin edit retains original creator and records actual updater');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $faq->create($teacher, array_replace($base, ['status'=>'PUBLIC'])), 'FAQ validates status allowlist');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $faq->create($teacher, array_replace($base, ['jawaban'=>str_repeat('🧪',17000)])), 'Oversized multibyte FAQ answer is validated before database storage');

    $input = ['judul'=>$tag.' Saya perlu jadwal <img src=x onerror=alert(1)>', 'kategori'=>'Jadwal pendampingan', 'deskripsi'=>'Tolong bantu <b>jadwal</b>.'];
    expectError(403, 'AKSES_DITOLAK', fn() => $support->create($teacher, $input), 'Teacher cannot impersonate a ticket requester');
    $ticket = $support->create($student, $input + ['pengguna_id'=>$otherStudent['id'],'dosen_id'=>$teacher['id'],'status'=>'SELESAI']);
    $ticketIds[] = $ticket['id'];
    check((int)$ticket['pengguna_id'] === (int)$student['id'] && $ticket['dosen_id'] === null && $ticket['status'] === 'TERBUKA', 'Ticket creator, initial state and unassigned owner ignore forged fields');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->detail($otherStudent, $ticket['id']), 'Student cannot read another student ticket');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->reply($otherStudent, $ticket['id'], ['isi'=>'Bukan tiket saya']), 'Student cannot reply across ownership boundary');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->detail($teacher, $ticket['id']), 'Unassigned teacher cannot read academic ticket');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->assign($teacher, $ticket['id'], ['dosen_id'=>$teacher['id']]), 'Teacher cannot self assign a ticket');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $support->assign($admin, $ticket['id'], ['dosen_id'=>$student['id']]), 'Admin cannot assign ticket to student');
    $db->prepare('INSERT INTO pengguna (peran_id,nama,email,password_hash,aktif) VALUES (2,?,?,?,0)')->execute([$tag.' inactive',$tag.'@academiccare.test',password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
    $inactiveId = (int)$db->lastInsertId(); $userIds[] = $inactiveId;
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $support->assign($admin, $ticket['id'], ['dosen_id'=>$inactiveId]), 'Inactive teacher cannot receive academic assignment');
    $support->assign($admin, $ticket['id'], ['dosen_id'=>$teacher['id']]);
    check((int)$support->detail($teacher, $ticket['id'])['dosen_id'] === (int)$teacher['id'], 'Explicit assigned teacher can read academic ticket');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->detail($otherTeacher, $ticket['id']), 'Other teacher cannot read assigned academic ticket');
    $reply = $support->reply($teacher, $ticket['id'], ['isi'=>'Silakan cek <script>jadwal</script>.','penulis_id'=>$admin['id']]);
    check((int)$reply['penulis_id'] === (int)$teacher['id'], 'Reply records real author instead of posted author');
    check(count($support->detail($student, $ticket['id'])['balasan']) === 1, 'Student sees persisted staff response');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->transition($student, $ticket['id'], ['status'=>'SELESAI']), 'Student cannot alter support workflow');
    $support->transition($teacher, $ticket['id'], ['status'=>'DIPROSES']);
    $support->transition($teacher, $ticket['id'], ['status'=>'MENUNGGU_PENGGUNA']);
    $support->reply($student, $ticket['id'], ['isi'=>'Sudah saya cek.']);
    $support->transition($teacher, $ticket['id'], ['status'=>'SELESAI']);
    expectError(409, 'KONFLIK_STATUS', fn() => $support->reply($student, $ticket['id'], ['isi'=>'Terlambat']), 'Resolved ticket rejects student reply');
    expectError(409, 'KONFLIK_STATUS', fn() => $support->reply($teacher, $ticket['id'], ['isi'=>'Terlambat']), 'Resolved ticket rejects teacher reply');
    expectError(409, 'KONFLIK_STATUS', fn() => $support->transition($teacher, $ticket['id'], ['status'=>'TERBUKA']), 'Teacher cannot reopen resolved ticket');
    $support->transition($admin, $ticket['id'], ['status'=>'DITUTUP']);
    expectError(409, 'KONFLIK_STATUS', fn() => $support->reply($admin, $ticket['id'], ['isi'=>'Terlambat']), 'Closed ticket rejects admin reply until reopened');
    $support->transition($admin, $ticket['id'], ['status'=>'TERBUKA']);
    $support->reply($admin, $ticket['id'], ['isi'=>'Dibuka kembali.']);
    check(count($support->detail($student, $ticket['id'])['balasan']) === 3, 'Reopening preserves conversation and permits new reply');
    check(count($support->listing($admin, ['status'=>'TERBUKA','kategori'=>'Jadwal pendampingan'])) >= 1, 'Admin can filter support by status and category');

    $accountTicket = $support->create($student, array_replace($input, ['judul'=>$tag.' Akun','kategori'=>'Akun dan login']));
    $ticketIds[] = $accountTicket['id'];
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $support->assign($admin, $accountTicket['id'], ['dosen_id'=>$teacher['id']]), 'Account tickets cannot be delegated to teacher');
    $db->prepare('UPDATE tiket_bantuan SET dosen_id=? WHERE id=?')->execute([$teacher['id'],$accountTicket['id']]);
    expectError(403, 'AKSES_DITOLAK', fn() => $support->detail($teacher, $accountTicket['id']), 'Teacher cannot read account ticket even with tampered assignment');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->reply($teacher, $accountTicket['id'], ['isi'=>'Tidak boleh']), 'Teacher cannot reply to account ticket even with tampered assignment');
    expectError(403, 'AKSES_DITOLAK', fn() => $support->transition($teacher, $accountTicket['id'], ['status'=>'SELESAI']), 'Teacher cannot change account ticket state even with tampered assignment');
    check(!in_array($accountTicket['id'], array_column($support->listing($teacher), 'id')), 'Teacher list also excludes tampered administrative assignment');
    check(!in_array($ticket['id'], array_column($support->listing($otherStudent), 'id')), 'Student ticket listing enforces ownership');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $support->create($student, array_replace($input, ['kategori'=>'Keamanan tak dikenal'])), 'Ticket creation validates category allowlist');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $support->reply($student, $ticket['id'], ['isi'=>'  '] ), 'Blank reply is rejected');

    $detail = $support->detail($admin, $ticket['id']);
    $statusEvents = array_values(array_filter($detail['riwayat'], fn($event) => $event['aksi'] === 'TIKET_STATUS'));
    check(count($statusEvents) === 5 && (int)$statusEvents[0]['aktor_id'] === (int)$teacher['id'], 'Status history persists each change and its actor');

    $beforeRace = count($detail['balasan']);
    $blockedReply($teacher,$ticket['id'],fn() => $db->prepare('UPDATE tiket_bantuan SET dosen_id=? WHERE id=?')->execute([$otherTeacher['id'],$ticket['id']]),403,'Concurrent reassignment');
    $blockedReply($student,$ticket['id'],fn() => $db->prepare("UPDATE tiket_bantuan SET status='DITUTUP' WHERE id=?")->execute([$ticket['id']]),409,'Concurrent ticket closure');
    check(count($support->detail($student,$ticket['id'])['balasan']) === $beforeRace,'Rejected concurrent writes insert no replies');

    require_once dirname(__DIR__, 2).'/app/Helpers/view.php';
    require_once dirname(__DIR__, 2).'/app/Views/components/presentation.php';
    $render = static function(string $name, array $data): string {
        extract($data);
        $errors = $old = []; $actor = $actor ?? null;
        ob_start();
        require dirname(__DIR__, 2).'/app/Views/'.$name.'.php';
        return ob_get_clean();
    };
    $html = $render('faq', ['faqs'=>[$published], 'categories'=>[$category], 'search'=>'', 'category'=>null]);
    check(!str_contains($html, '<script>alert(1)</script>') && str_contains($html, '&lt;script&gt;'), 'FAQ renders stored answer as escaped plain text');
    check(str_contains($html, '<details') && str_contains($html, '<summary'), 'FAQ answer uses keyboard accessible native disclosure');
    $ticketHtml = $render('ticket', ['ticket'=>$support->detail($student,$ticket['id']),'actor'=>$student,'teachers'=>[]]);
    check(!str_contains($ticketHtml,'<img src=x') && !str_contains($ticketHtml,'<script>jadwal') && str_contains($ticketHtml,'&lt;img') && str_contains($ticketHtml,'&lt;b&gt;') && str_contains($ticketHtml,'&lt;script&gt;'),'Ticket title, description and replies render as escaped plain text');
    $help = $render('help', ['faqs'=>[], 'categories'=>$faq->categories(), 'search'=>'']);
    check(str_contains($help, 'Admin Master') && str_contains($help, 'verifikasi') && !str_contains($help, 'mailto:'), 'Public reset guidance describes verified admin handoff without fabricated email');
    echo "FAQ/support V2 integration complete.\n";
} finally {
    foreach ($ticketIds as $id) {
        $db->prepare('DELETE FROM balasan_tiket WHERE tiket_id=?')->execute([$id]);
        $db->prepare('DELETE FROM audit_log WHERE objek=? AND objek_id=?')->execute(['tiket_bantuan',$id]);
        $db->prepare('DELETE FROM tiket_bantuan WHERE id=?')->execute([$id]);
    }
    // Also clean rows unexpectedly accepted by a validation regression.
    foreach ($categoryIds as $categoryId) {
        $query = $db->prepare('SELECT id FROM faq WHERE kategori_id=?');
        $query->execute([$categoryId]);
        $faqIds = array_merge($faqIds,array_column($query->fetchAll(),'id'));
    }
    foreach (array_unique($faqIds) as $id) {
        $db->prepare('DELETE FROM audit_log WHERE objek=? AND objek_id=?')->execute(['faq',$id]);
        $db->prepare('DELETE FROM faq WHERE id=?')->execute([$id]);
    }
    foreach ($categoryIds as $id) {
        $db->prepare('DELETE FROM audit_log WHERE objek=? AND objek_id=?')->execute(['faq_kategori',$id]);
        $db->prepare('DELETE FROM faq_kategori WHERE id=?')->execute([$id]);
    }
    foreach ($userIds as $id) {
        $db->prepare('DELETE FROM pengguna WHERE id=?')->execute([$id]);
    }
}

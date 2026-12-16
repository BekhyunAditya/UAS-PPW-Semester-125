<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\HttpError;
use App\Core\Input;
use App\Core\Response;
use App\Middleware\Auth;
use App\Middleware\Session;
use App\Services\FaqService;
use App\Services\SupportService;
use PDO;

final class HelpController
{
    private readonly FaqService $faqs;
    private readonly SupportService $support;

    public function __construct(PDO $db, private readonly ?array $actor)
    {
        $this->faqs = new FaqService($db);
        $this->support = new SupportService($db);
    }

    public function faq(): void
    {
        $search = Input::query('q');
        $categoryRaw = Input::query('kategori_id', 10);
        $category = $categoryRaw ? Input::id($categoryRaw) : null;
        $this->show('faq', 'FAQ', ['faqs'=>$this->faqs->published($search,$category),'categories'=>$this->faqs->categories(), 'search'=>$search,'category'=>$category]);
    }

    public function manageFaq(): void
    {
        $actor = Auth::requireRole($this->actor, ['DOSEN','ADMIN_MASTER']);
        $editId = Input::query('edit', 10);
        $this->show('faq-manage', 'Manajemen FAQ', ['faqs'=>$this->faqs->listing($actor),'categories'=>$this->faqs->categories(),'editing'=>$editId ? $this->faqs->detail($actor, Input::id($editId)) : null]);
    }

    public function createFaq(): void
    {
        $actor = Auth::requireRole($this->actor, ['DOSEN','ADMIN_MASTER']);
        $this->submit('/kelola-faq', fn(array $input) => $this->faqs->create($actor,$input), '/kelola-faq', 'FAQ disimpan.', 'faq');
    }

    public function updateFaq(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['DOSEN','ADMIN_MASTER']);
        $id = Input::id($rawId);
        if (($_POST['aksi'] ?? '') === 'ARSIPKAN') {
            $this->submit('/kelola-faq', fn() => $this->faqs->archive($actor,$id), '/kelola-faq', 'FAQ diarsipkan sebagai draft.', 'faq');
            return;
        }
        $this->submit('/kelola-faq?edit='.$id, fn(array $input) => $this->faqs->update($actor,$id,$input), '/kelola-faq', 'FAQ diperbarui.', 'faq');
    }

    public function saveFaqCategory(): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        $this->submit('/kelola-faq#faq-categories', fn(array $input) => $this->faqs->saveCategory($actor,$input), '/kelola-faq#faq-categories', 'Kategori FAQ disimpan.', 'category');
    }

    public function help(): void
    {
        $search = Input::query('q');
        $this->show('help', 'Pusat Bantuan', ['faqs'=>array_slice($this->faqs->published($search),0,5),'categories'=>$this->faqs->categories(),'search'=>$search]);
    }

    public function tickets(): void
    {
        $actor = Auth::requireRole($this->actor, ['MAHASISWA','DOSEN','ADMIN_MASTER']);
        $status = Input::query('status', 30);
        $category = Input::query('kategori', 60);
        $this->show('tickets', $actor['peran'] === 'MAHASISWA' ? 'Tiket Bantuan Saya' : 'Bantuan Akademik dan Pengguna', [
            'tickets'=>$this->support->listing($actor, ['status'=>$status ?? '','kategori'=>$category ?? '']),
            'categories'=>$actor['peran'] === 'DOSEN' ? SupportService::ACADEMIC_CATEGORIES : SupportService::CATEGORIES,
            'statuses'=>SupportService::STATUSES,'status'=>$status,'category'=>$category,
        ]);
    }

    public function createTicket(): void
    {
        $actor = Auth::requireRole($this->actor, ['MAHASISWA']);
        $this->submit('/bantuan#new-ticket', fn(array $input) => $this->support->create($actor,$input), fn(array $ticket) => '/bantuan/'.$ticket['id'], 'Tiket bantuan dikirim.', 'ticket');
    }

    public function ticket(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['MAHASISWA','DOSEN','ADMIN_MASTER']);
        $this->show('ticket', 'Detail Tiket Bantuan', ['ticket'=>$this->support->detail($actor,Input::id($rawId)), 'teachers'=>$actor['peran'] === 'ADMIN_MASTER' ? $this->support->teachers($actor) : []]);
    }

    public function reply(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['MAHASISWA','DOSEN','ADMIN_MASTER']);
        $id = Input::id($rawId); $path = '/bantuan/'.$id;
        $this->submit($path, fn(array $input) => $this->support->reply($actor,$id,$input), $path, 'Balasan tersimpan.', 'reply');
    }

    public function transition(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['DOSEN','ADMIN_MASTER']);
        $id = Input::id($rawId); $path = '/bantuan/'.$id;
        $this->submit($path, fn(array $input) => $this->support->transition($actor,$id,$input), $path, 'Status tiket diperbarui.', 'status');
    }

    public function assign(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        $id = Input::id($rawId); $path = '/bantuan/'.$id;
        $this->submit($path, fn(array $input) => $this->support->assign($actor,$id,$input), $path, 'Penugasan tiket diperbarui.', 'assignment');
    }

    private function show(string $view, string $title, array $data): void
    {
        Response::view($view,$title,$data,$this->actor);
    }

    private function submit(string $returnTo, callable $operation, string|callable $successTo, string $message, string $scope): void
    {
        Session::verify($_POST['_csrf'] ?? null);
        // Keep only feature fields in redisplay state; arbitrary posted secrets
        // must never enter the session through a help form.
        $allowed = ['id','nama','kategori_id','pertanyaan','jawaban','status','urutan','judul','kategori','deskripsi','isi','dosen_id','aksi'];
        $input = array_intersect_key($_POST,array_flip($allowed));
        try {
            $result = $operation($input);
        } catch (HttpError $error) {
            if (!in_array($error->status,[409,422],true)) {
                throw $error;
            }
            $_SESSION['old'] = array_filter($input,'is_scalar') + ['_scope'=>$scope];
            $_SESSION['errors'] = $error->fields;
            $_SESSION['flash'] = ['type'=>'error','message'=>$error->getMessage()];
            Response::redirect($returnTo);
            return;
        }
        $_SESSION['flash'] = ['type'=>'success','message'=>$message];
        Response::redirect(is_string($successTo) ? $successTo : $successTo($result));
    }
}

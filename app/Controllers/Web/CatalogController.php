<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\AttachmentFile;
use App\Core\HttpError;
use App\Core\Input;
use App\Core\Response;
use App\Middleware\Auth;
use App\Middleware\Session;
use App\Models\AttachmentModel;
use App\Services\CatalogService;
use PDO;

final class CatalogController
{
    private readonly CatalogService $catalogService;
    private readonly AttachmentModel $attachments;

    public function __construct(PDO $db,private readonly ?array $actor)
    {
        $this->catalogService=new CatalogService($db);
        $this->attachments = new AttachmentModel($db);
    }

    public function catalog(): void
    {
        $filters=['semester_id'=>Input::query('semester_id',10),'mata_kuliah_id'=>Input::query('mata_kuliah_id',10),'q'=>Input::query('q')];
        $modules=$this->catalogService->listing($filters);
        $semesters=$this->catalogService->semesters();
        $courses=$this->catalogService->courses(true, !empty($filters['semester_id']) ? (int)$filters['semester_id'] : null);
        $modulePdfIds = $this->actor === null ? [] :
            $this->attachments->existingIds(AttachmentModel::MODULE, array_column($modules, 'id'));
        Response::view('catalog','Katalog Modul',compact('modules','semesters','courses','filters','modulePdfIds'),$this->actor);
    }

    public function detail(string $id): void
    {
        $module = $this->catalogService->detail(Input::id($id));
        $hasPdf = $this->actor !== null &&
            $this->attachments->find(AttachmentModel::MODULE, (int) $module['id']) !== null;
        Response::view('catalog-detail','Detail Modul',compact('module', 'hasPdf'),$this->actor);
    }

    public function pdf(string $rawId): void
    {
        Auth::requireRole($this->actor, ['MAHASISWA', 'DOSEN', 'ADMIN_MASTER']);
        $id = Input::id($rawId);
        $this->catalogService->detail($id);
        AttachmentFile::download($this->attachments->find(AttachmentModel::MODULE, $id), 'modul-' . $id, Input::query('lihat', 1) === '1');
    }

    public function categories(): void
    {
        $actor=Auth::requireRole($this->actor,['DOSEN','ADMIN_MASTER']);
        Response::view('categories','Semester dan Mata Kuliah',$this->catalogService->categories($actor),$actor);
    }

    public function createCategory(): void
    {
        $actor=Auth::requireRole($this->actor,['DOSEN','ADMIN_MASTER']);
        $this->submit(fn(array $input)=>$this->catalogService->createCategory($actor,$input),'Kategori akademik ditambahkan.');
    }

    public function updateCategory(string $type,string $id): void
    {
        $actor=Auth::requireRole($this->actor,['DOSEN','ADMIN_MASTER']);
        $numeric=Input::id($id);
        $this->submit(fn(array $input)=>$this->catalogService->updateCategory($actor,$type,$numeric,$input),'Kategori akademik diperbarui.');
    }

    private function submit(callable $operation,string $message): void
    {
        Session::verify($_POST['_csrf']??null);
        $data=array_intersect_key($_POST,array_flip(['type','nomor','nama','aktif','semester_id','kode','aksi']));
        try {
            $operation($data);
            $_SESSION['flash']=['type'=>'success','message'=>$message];
        } catch(HttpError $error) {
            if(!in_array($error->status,[409,422],true)) throw $error;
            $_SESSION['old']=array_filter($data,'is_scalar');
            $_SESSION['errors']=$error->fields;
            $_SESSION['flash']=['type'=>'error','message'=>$error->getMessage()];
        }
        Response::redirect('/kategori-akademik');
    }
}

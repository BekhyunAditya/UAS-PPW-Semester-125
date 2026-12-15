<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Announcements\StorePengumumanRequest;
use App\Http\Requests\Announcements\UpdatePengumumanRequest;
use App\Http\Resources\PengumumanResource;
use App\Models\Pengumuman;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class PengumumanController extends Controller
{
    public function publik(Request $request): AnonymousResourceCollection
    {
        $query = $this->publikQuery();

        if ($kategori = $request->query('kategori')) {
            $query->where('kategori', $kategori);
        }

        return PengumumanResource::collection(
            $query->orderByDesc('tanggal_publikasi')->orderByDesc('id_pengumuman')->get()
        );
    }

    public function publikShow(string $id): PengumumanResource
    {
        $pengumuman = $this->publikQuery()->findOrFail($id);

        return PengumumanResource::make($pengumuman);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Pengumuman::query()->with('author');

        if ($this->isManager($request)) {
            if ($status = $request->query('status')) {
                $query->where('status', $status);
            }
        } else {
            $query->where('status', 'AKTIF')
                ->where(fn ($builder) => $builder
                    ->whereNull('tanggal_publikasi')
                    ->orWhere('tanggal_publikasi', '<=', now()));
        }

        if ($kategori = $request->query('kategori')) {
            $query->where('kategori', $kategori);
        }

        return PengumumanResource::collection(
            $query->orderByDesc('tanggal_publikasi')->orderByDesc('id_pengumuman')->get()
        );
    }

    public function show(Request $request, string $id): PengumumanResource
    {
        $pengumuman = Pengumuman::query()->with('author')->findOrFail($id);

        if (! $this->isManager($request) && ! $this->isPublished($pengumuman)) {
            abort(404);
        }

        return PengumumanResource::make($pengumuman);
    }

    public function store(StorePengumumanRequest $request): JsonResponse
    {
        $attributes = $request->validated();
        $attributes['status'] ??= 'DRAFT';
        $attributes['visibilitas'] ??= 'INTERNAL';
        $attributes['dibuat_oleh'] = $request->user()->getAuthIdentifier();
        $attributes['gambar'] = $this->storeImage($request);

        $pengumuman = Pengumuman::query()->create($attributes)->load('author');

        return PengumumanResource::make($pengumuman)->response()->setStatusCode(201);
    }

    public function update(UpdatePengumumanRequest $request, string $id): PengumumanResource
    {
        $pengumuman = Pengumuman::query()->findOrFail($id);
        $attributes = $request->validated();

        if ($request->hasFile('gambar')) {
            $this->deleteImage($pengumuman->gambar);
            $attributes['gambar'] = $this->storeImage($request);
        } else {
            unset($attributes['gambar']);
        }

        $attributes['status'] ??= $pengumuman->status;
        $attributes['visibilitas'] ??= $pengumuman->visibilitas;

        $pengumuman->update($attributes);

        return PengumumanResource::make($pengumuman->refresh()->load('author'));
    }

    public function destroy(string $id): JsonResponse
    {
        $pengumuman = Pengumuman::query()->findOrFail($id);
        $this->deleteImage($pengumuman->gambar);
        $pengumuman->delete();

        return response()->json(null, 204);
    }

    private function publikQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Pengumuman::query()
            ->with('author')
            ->where('status', 'AKTIF')
            ->where('visibilitas', 'PUBLIK')
            ->where(fn ($builder) => $builder
                ->whereNull('tanggal_publikasi')
                ->orWhere('tanggal_publikasi', '<=', now()));
    }

    private function isManager(Request $request): bool
    {
        return in_array($request->user()?->role, ['ADMIN', 'SEKRETARIS'], true);
    }

    private function isPublished(Pengumuman $pengumuman): bool
    {
        return $pengumuman->status === 'AKTIF'
            && ($pengumuman->tanggal_publikasi === null || $pengumuman->tanggal_publikasi->isPast());
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('gambar')) {
            return null;
        }

        return $request->file('gambar')->store('pengumuman', 'public');
    }

    private function deleteImage(?string $gambar): void
    {
        if (! $gambar || str_starts_with($gambar, 'http://') || str_starts_with($gambar, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($gambar);
    }
}

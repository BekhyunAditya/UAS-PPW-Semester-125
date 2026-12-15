<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ItemPesanan;
use App\Models\Kas;
use App\Models\KategoriKas;
use App\Models\MenuDanus;
use App\Models\MutasiStok;
use App\Models\PengaturanDanus;
use App\Models\PesananDanus;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DanusController extends Controller
{
    private function resolveUser(Request $request): ?User
    {
        if ($request->user()) {
            return $request->user();
        }

        if (app()->environment('local') && $request->hasHeader('X-Demo-Role')) {
            $role = strtoupper($request->header('X-Demo-Role'));
            return User::where('role', $role)->first();
        }

        return null;
    }

    private function authorizeRole(Request $request, array $allowedRoles): User|JsonResponse
    {
        $user = $this->resolveUser($request);

        if (! $user) {
            return $this->errorResponse('Tidak terautentikasi. Silakan login terlebih dahulu.', 401);
        }

        if (! in_array(strtoupper((string) $user->role), $allowedRoles, true)) {
            return $this->errorResponse('Anda tidak memiliki hak akses untuk tindakan ini.', 403);
        }

        return $user;
    }

    private function getEventAktif(): ?PengaturanDanus
    {
        return PengaturanDanus::where('status', 'DIBUKA')->orderByDesc('id_event')->first()
            ?? PengaturanDanus::orderByDesc('id_event')->first();
    }

    private function formatMenu(MenuDanus $menu): array
    {
        return [
            'id_menu'      => $menu->id_menu,
            'id_event'     => $menu->id_event,
            'nama_produk'  => $menu->nama_produk,
            'slug'         => Str::slug($menu->nama_produk),
            'kategori'     => $menu->kategori,
            'deskripsi'    => $menu->deskripsi,
            'harga'        => (float) $menu->harga,
            'stok'         => (int) $menu->stok,
            'satuan'       => $menu->satuan,
            'foto'         => $menu->foto,
            'foto_url'     => $menu->foto ? asset('storage/' . ltrim($menu->foto, '/')) : null,
            'aktif'        => (bool) $menu->aktif,
            'ketersediaan' => $menu->aktif && $menu->stok > 0 ? 'TERSEDIA' : 'HABIS',
        ];
    }

    private function formatPengaturan(PengaturanDanus $event): array
    {
        return [
            'id_event'            => $event->id_event,
            'nama_event'          => $event->nama_event,
            'pemesanan_mulai'     => $event->pemesanan_mulai?->toIso8601String(),
            'pemesanan_tutup'     => $event->pemesanan_tutup?->toIso8601String(),
            'pengambilan_mulai'   => $event->pengambilan_mulai?->toIso8601String(),
            'pengambilan_selesai' => $event->pengambilan_selesai?->toIso8601String(),
            'lokasi_pengambilan'  => $event->lokasi_pengambilan,
            'gambar_qris'         => $event->gambar_qris,
            'gambar_qris_url'     => $event->gambar_qris ? asset('storage/' . ltrim($event->gambar_qris, '/')) : null,
            'status'              => $event->status,
        ];
    }

    private function formatPesanan(PesananDanus $pesanan, bool $includeSensitive = true): array
    {
        $pesanan->loadMissing(['items.menu:id_menu,nama_produk,satuan,foto', 'verifikator:id,name']);

        $data = [
            'id_pesanan'         => $pesanan->id_pesanan,
            'id_event'           => $pesanan->id_event,
            'kode_pesanan'       => $pesanan->kode_pesanan,
            'nama_pembeli'       => $pesanan->nama_pembeli,
            'total'              => (float) $pesanan->total,
            'metode_pembayaran'  => $pesanan->metode_pembayaran,
            'metode_penerimaan'  => $pesanan->metode_penerimaan,
            'jam_penerimaan'     => $pesanan->jam_penerimaan,
            'lokasi_pengantaran' => $pesanan->lokasi_pengantaran,
            'status_pembayaran'  => $pesanan->status_pembayaran,
            'status_verifikasi'  => match ($pesanan->status_pembayaran) {
                'MENUNGGU' => 'menunggu_verifikasi',
                'LUNAS'    => 'lunas',
                'DITOLAK'  => 'ditolak',
                default    => strtolower((string) $pesanan->status_pembayaran),
            },
            'status_pesanan'     => $pesanan->status_pesanan,
            'batas_waktu_bayar'  => $pesanan->batas_waktu_bayar?->toIso8601String(),
            'waktu_verifikasi'   => $pesanan->waktu_verifikasi?->toIso8601String(),
            'diambil_pada'       => $pesanan->diambil_pada?->toIso8601String(),
            'dibatalkan_pada'    => $pesanan->dibatalkan_pada?->toIso8601String(),
            'catatan'            => $pesanan->catatan,
            'created_at'         => $pesanan->created_at?->toIso8601String(),
            'items'              => $pesanan->items->map(fn (ItemPesanan $item) => [
                'id_item'      => $item->id_item,
                'id_menu'      => $item->id_menu,
                'nama_produk'  => $item->menu?->nama_produk,
                'satuan'       => $item->menu?->satuan,
                'jumlah'       => (int) $item->jumlah,
                'harga_satuan' => (float) $item->harga_satuan,
                'subtotal'     => (float) ($item->jumlah * $item->harga_satuan),
            ])->values(),
        ];

        if ($includeSensitive) {
            $data['no_whatsapp']          = $pesanan->no_whatsapp;
            $data['bukti_pembayaran']     = $pesanan->bukti_pembayaran;
            $data['bukti_pembayaran_url'] = $pesanan->bukti_pembayaran
                ? url("/api/danus/pesanan/{$pesanan->id_pesanan}/bukti")
                : null;
            $data['diverifikasi_oleh']    = $pesanan->verifikator ? [
                'id'   => $pesanan->verifikator->id,
                'name' => $pesanan->verifikator->name,
            ] : null;
            $data['sudah_dicatat_kas']    = Kas::where('id_pesanan', $pesanan->id_pesanan)->exists();
        }

        return $data;
    }

    private function validateImageUpload(UploadedFile $file, string $fieldName): ?JsonResponse
    {
        if (
            in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || ($file->isValid() && $file->getSize() > 2 * 1024 * 1024)
        ) {
            return $this->errorResponse('Ukuran file maksimal 2 MB.', 413, [
                $fieldName => ['Ukuran file tidak boleh lebih dari 2 MB.'],
            ]);
        }

        $validator = Validator::make(
            [$fieldName => $file],
            [$fieldName => ['required', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:2048']]
        );

        if ($validator->fails()) {
            return $this->errorResponse('File harus berupa gambar JPG atau PNG.', 422, $validator->errors());
        }

        return null;
    }

    public function indexMenu(Request $request): JsonResponse
    {
        $tampilkanSemua = $request->boolean('semua');

        if ($tampilkanSemua) {
            $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
            if ($auth instanceof JsonResponse) {
                return $auth;
            }
        }

        $event = $this->getEventAktif();
        $query = MenuDanus::query();

        if ($event) {
            $query->where('id_event', $event->id_event);
        }

        if (! $tampilkanSemua) {
            $query->where('aktif', true);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', strtoupper((string) $request->kategori));
        }

        $menus = $query->orderBy('id_menu')->get()->map(fn (MenuDanus $m) => $this->formatMenu($m));

        return $this->successResponse($menus, 'Daftar menu danus berhasil diambil.');
    }

    public function storeMenu(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $event = $this->getEventAktif();
        if (! $event) {
            return $this->errorResponse('Pengaturan event danus belum tersedia.', 404);
        }

        if ($request->hasFile('foto')) {
            $imgError = $this->validateImageUpload($request->file('foto'), 'foto');
            if ($imgError) {
                return $imgError;
            }
        }

        $validated = $request->validate([
            'nama_produk' => ['required', 'string', 'max:120'],
            'kategori'    => ['nullable', 'in:MAKANAN,MINUMAN,MERCHANDISE,makanan,minuman,merchandise'],
            'deskripsi'   => ['nullable', 'string'],
            'harga'       => ['required', 'integer', 'min:1'],
            'stok'        => ['required', 'integer', 'min:0'],
            'satuan'      => ['nullable', 'string', 'max:20'],
            'aktif'       => ['nullable', 'boolean'],
        ]);

        $duplikat = MenuDanus::where('id_event', $event->id_event)
            ->where('nama_produk', $validated['nama_produk'])
            ->exists();

        if ($duplikat) {
            return $this->errorResponse('Nama menu sudah terdaftar pada event ini.', 422, [
                'nama_produk' => ['Nama produk sudah ada di event aktif.'],
            ]);
        }

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('menu-danus', 'public');
        }

        $menu = DB::transaction(function () use ($event, $validated, $fotoPath, $auth) {
            $stokAwal = (int) $validated['stok'];

            $menu = MenuDanus::create([
                'id_event'    => $event->id_event,
                'nama_produk' => $validated['nama_produk'],
                'kategori'    => isset($validated['kategori']) ? strtoupper($validated['kategori']) : 'MAKANAN',
                'deskripsi'   => $validated['deskripsi'] ?? null,
                'harga'       => (int) $validated['harga'],
                'stok'        => $stokAwal,
                'satuan'      => $validated['satuan'] ?? 'porsi',
                'foto'        => $fotoPath,
                'aktif'       => $validated['aktif'] ?? true,
            ]);

            if ($stokAwal > 0) {
                MutasiStok::create([
                    'id_menu'      => $menu->id_menu,
                    'dicatat_oleh' => $auth->id,
                    'jenis'        => 'MASUK',
                    'aktivitas'    => 'STOK_AWAL',
                    'jumlah'       => $stokAwal,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $stokAwal,
                    'keterangan'   => 'Stok awal menu baru',
                ]);
            }

            return $menu;
        });

        return $this->successResponse($this->formatMenu($menu), 'Menu danus berhasil ditambahkan.', 201);
    }

    public function updateMenu(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $menu = MenuDanus::find($id);
        if (! $menu) {
            return $this->errorResponse('Menu danus tidak ditemukan.', 404);
        }

        if ($request->hasFile('foto')) {
            $imgError = $this->validateImageUpload($request->file('foto'), 'foto');
            if ($imgError) {
                return $imgError;
            }
        }

        $validated = $request->validate([
            'nama_produk' => ['sometimes', 'string', 'max:120'],
            'kategori'    => ['sometimes', 'in:MAKANAN,MINUMAN,MERCHANDISE,makanan,minuman,merchandise'],
            'deskripsi'   => ['sometimes', 'nullable', 'string'],
            'harga'       => ['sometimes', 'integer', 'min:1'],
            'stok'        => ['sometimes', 'integer', 'min:0'],
            'satuan'      => ['sometimes', 'nullable', 'string', 'max:20'],
            'aktif'       => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['nama_produk'])) {
            $duplikat = MenuDanus::where('id_event', $menu->id_event)
                ->where('nama_produk', $validated['nama_produk'])
                ->where('id_menu', '!=', $menu->id_menu)
                ->exists();

            if ($duplikat) {
                return $this->errorResponse('Nama menu sudah digunakan produk lain.', 422, [
                    'nama_produk' => ['Nama produk sudah ada di event ini.'],
                ]);
            }
        }

        $fotoPath = $menu->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('menu-danus', 'public');
        }

        DB::transaction(function () use ($menu, $validated, $fotoPath, $auth) {
            $stokLama = (int) $menu->stok;
            $stokBaru = array_key_exists('stok', $validated) ? (int) $validated['stok'] : $stokLama;

            $menu->update([
                'nama_produk' => $validated['nama_produk'] ?? $menu->nama_produk,
                'kategori'    => isset($validated['kategori']) ? strtoupper($validated['kategori']) : $menu->kategori,
                'deskripsi'   => array_key_exists('deskripsi', $validated) ? $validated['deskripsi'] : $menu->deskripsi,
                'harga'       => $validated['harga'] ?? $menu->harga,
                'stok'        => $stokBaru,
                'satuan'      => $validated['satuan'] ?? $menu->satuan,
                'foto'        => $fotoPath,
                'aktif'       => array_key_exists('aktif', $validated) ? (bool) $validated['aktif'] : $menu->aktif,
            ]);

            if ($stokBaru !== $stokLama) {
                $selisih = $stokBaru - $stokLama;
                MutasiStok::create([
                    'id_menu'      => $menu->id_menu,
                    'dicatat_oleh' => $auth->id,
                    'jenis'        => $selisih > 0 ? 'MASUK' : 'KELUAR',
                    'aktivitas'    => $selisih > 0 ? 'RESTOCK' : 'KOREKSI',
                    'jumlah'       => abs($selisih),
                    'stok_sebelum' => $stokLama,
                    'stok_sesudah' => $stokBaru,
                    'keterangan'   => 'Penyesuaian stok menu oleh bendahara/admin',
                ]);
            }
        });

        return $this->successResponse($this->formatMenu($menu->fresh()), 'Menu danus berhasil diperbarui.');
    }

    public function deactivateMenu(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $menu = MenuDanus::find($id);
        if (! $menu) {
            return $this->errorResponse('Menu danus tidak ditemukan.', 404);
        }

        $menu->update(['aktif' => false]);

        return $this->successResponse($this->formatMenu($menu), 'Menu danus berhasil dinonaktifkan.');
    }

    public function showPengaturan(): JsonResponse
    {
        $event = $this->getEventAktif();
        if (! $event) {
            return $this->errorResponse('Pengaturan danus tidak ditemukan.', 404);
        }

        return $this->successResponse($this->formatPengaturan($event), 'Pengaturan danus berhasil diambil.');
    }

    public function updatePengaturan(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $event = $this->getEventAktif();
        if (! $event) {
            return $this->errorResponse('Pengaturan danus tidak ditemukan.', 404);
        }

        if ($request->hasFile('gambar_qris')) {
            $imgError = $this->validateImageUpload($request->file('gambar_qris'), 'gambar_qris');
            if ($imgError) {
                return $imgError;
            }
        }

        $validated = $request->validate([
            'nama_event'          => ['sometimes', 'string', 'max:150'],
            'pemesanan_mulai'     => ['sometimes', 'date'],
            'pemesanan_tutup'     => ['sometimes', 'date'],
            'pengambilan_mulai'   => ['sometimes', 'date'],
            'pengambilan_selesai' => ['sometimes', 'date'],
            'lokasi_pengambilan'  => ['sometimes', 'string', 'max:200'],
            'status'              => ['sometimes', 'in:DRAFT,DIBUKA,DITUTUP,draft,dibuka,ditutup'],
        ]);

        $qrisPath = $event->gambar_qris;
        if ($request->hasFile('gambar_qris')) {
            if ($qrisPath && Storage::disk('public')->exists($qrisPath)) {
                Storage::disk('public')->delete($qrisPath);
            }
            $qrisPath = $request->file('gambar_qris')->store('qris', 'public');
        }

        $event->update([
            'nama_event'          => $validated['nama_event'] ?? $event->nama_event,
            'pemesanan_mulai'     => $validated['pemesanan_mulai'] ?? $event->pemesanan_mulai,
            'pemesanan_tutup'     => $validated['pemesanan_tutup'] ?? $event->pemesanan_tutup,
            'pengambilan_mulai'   => $validated['pengambilan_mulai'] ?? $event->pengambilan_mulai,
            'pengambilan_selesai' => $validated['pengambilan_selesai'] ?? $event->pengambilan_selesai,
            'lokasi_pengambilan'  => $validated['lokasi_pengambilan'] ?? $event->lokasi_pengambilan,
            'gambar_qris'         => $qrisPath,
            'status'              => isset($validated['status']) ? strtoupper($validated['status']) : $event->status,
        ]);

        return $this->successResponse($this->formatPengaturan($event->fresh()), 'Pengaturan danus berhasil diperbarui.');
    }

    public function indexPesanan(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $query = PesananDanus::with(['items.menu:id_menu,nama_produk,satuan,foto', 'verifikator:id,name']);

        if ($request->filled('status_pembayaran')) {
            $query->where('status_pembayaran', strtoupper((string) $request->status_pembayaran));
        }

        if ($request->filled('status_pesanan')) {
            $query->where('status_pesanan', strtoupper((string) $request->status_pesanan));
        }

        if ($request->filled('status')) {
            $st = strtoupper((string) $request->status);
            if ($st === 'MENUNGGU_VERIFIKASI') {
                $st = 'MENUNGGU';
            }
            $query->where(function ($q) use ($st) {
                $q->where('status_pembayaran', $st)->orWhere('status_pesanan', $st);
            });
        }

        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', strtoupper((string) $request->metode_pembayaran));
        }

        if ($request->filled('search')) {
            $kw = trim((string) $request->search);
            $query->where(function ($q) use ($kw) {
                $q->where('kode_pesanan', 'like', "%{$kw}%")
                  ->orWhere('nama_pembeli', 'like', "%{$kw}%")
                  ->orWhere('no_whatsapp', 'like', "%{$kw}%");
            });
        }

        $list = $query->orderByDesc('created_at')->orderByDesc('id_pesanan')->get()
            ->map(fn (PesananDanus $p) => $this->formatPesanan($p, true));

        return $this->successResponse($list, 'Daftar pesanan danus berhasil diambil.');
    }

    public function showPesanan(Request $request, string $kodeOrId): JsonResponse
    {
        if (ctype_digit($kodeOrId)) {
            $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
            if ($auth instanceof JsonResponse) {
                return $auth;
            }

            $pesanan = PesananDanus::find((int) $kodeOrId);
            if (! $pesanan) {
                return $this->errorResponse('Pesanan danus tidak ditemukan.', 404);
            }

            return $this->successResponse($this->formatPesanan($pesanan, true), 'Detail pesanan danus berhasil diambil.');
        }

        $pesanan = PesananDanus::where('kode_pesanan', strtoupper(trim($kodeOrId)))->first();
        if (! $pesanan) {
            return $this->errorResponse('Kode pesanan tidak ditemukan.', 404);
        }

        return $this->successResponse($this->formatPesanan($pesanan, false), 'Status pesanan berhasil diambil.');
    }

    public function storePesanan(Request $request): JsonResponse
    {
        $event = $this->getEventAktif();
        if (! $event || $event->status !== 'DIBUKA') {
            return $this->errorResponse('Pemesanan danus sedang ditutup.', 409);
        }

        $input = $request->all();
        if (! isset($input['nama_pembeli']) && isset($input['nama_pemesan'])) {
            $input['nama_pembeli'] = $input['nama_pemesan'];
        }

        if (isset($input['items']) && is_string($input['items'])) {
            $decoded = json_decode($input['items'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $input['items'] = $decoded;
            }
        }

        if (isset($input['items']) && is_array($input['items'])) {
            foreach ($input['items'] as $idx => $row) {
                if (is_array($row) && ! isset($row['id_menu']) && isset($row['menu_id'])) {
                    $input['items'][$idx]['id_menu'] = $row['menu_id'];
                }
            }
        }

        $validator = Validator::make($input, [
            'nama_pembeli'       => ['required', 'string', 'max:120'],
            'no_whatsapp'        => ['required', 'string', 'regex:/^(08|62)[0-9]{8,13}$/'],
            'metode_pembayaran'  => ['required', 'in:TUNAI,QRIS,tunai,qris'],
            'metode_penerimaan'  => ['nullable', 'in:AMBIL,ANTAR,ambil,antar'],
            'jam_penerimaan'     => ['nullable', 'date_format:H:i'],
            'lokasi_pengantaran' => ['required_if:metode_penerimaan,ANTAR,antar', 'nullable', 'string', 'max:255'],
            'catatan'            => ['nullable', 'string', 'max:255'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.id_menu'    => ['required', 'integer', 'exists:menu_danus,id_menu'],
            'items.*.jumlah'     => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'no_whatsapp.regex'  => 'Nomor WhatsApp harus diawali 08 atau 62 dan terdiri dari 10-15 digit angka.',
            'items.required'     => 'Item pesanan tidak boleh kosong.',
            'items.*.jumlah.max' => 'Jumlah maksimal per menu adalah 20.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Data pesanan tidak valid.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $metodePembayaran = strtoupper($validated['metode_pembayaran']);
        $buktiFile = $request->file('bukti_pembayaran') ?? $request->file('bukti_bayar');

        if ($metodePembayaran === 'QRIS' && $buktiFile !== null) {
            if (! $buktiFile instanceof UploadedFile) {
                return $this->errorResponse('Bukti pembayaran harus berupa satu file.', 422);
            }

            $imgError = $this->validateImageUpload($buktiFile, 'bukti_pembayaran');
            if ($imgError) {
                return $imgError;
            }
        }

        $groupedItems = [];
        foreach ($validated['items'] as $row) {
            $idMenu = (int) $row['id_menu'];
            $groupedItems[$idMenu] = ($groupedItems[$idMenu] ?? 0) + (int) $row['jumlah'];
            if ($groupedItems[$idMenu] > 20) {
                return $this->errorResponse('Total jumlah per menu maksimal 20.', 422, [
                    'items' => ['Total jumlah untuk satu menu tidak boleh melebihi 20.'],
                ]);
            }
        }

        $storedBuktiPath = null;
        if ($metodePembayaran === 'QRIS' && $buktiFile) {
            $storedBuktiPath = Storage::disk('local')->putFile('bukti-danus', $buktiFile);
            if (! $storedBuktiPath) {
                return $this->errorResponse('Bukti pembayaran gagal disimpan.', 500);
            }
        }

        try {
            $pesanan = DB::transaction(function () use ($event, $validated, $metodePembayaran, $groupedItems, $storedBuktiPath) {
                $menuIds = array_keys($groupedItems);
                sort($menuIds);

                $menus = MenuDanus::whereIn('id_menu', $menuIds)
                    ->orderBy('id_menu')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_menu');

                $total = 0;

                foreach ($groupedItems as $idMenu => $qty) {
                    $menu = $menus->get($idMenu);

                    if (! $menu || (int) $menu->id_event !== (int) $event->id_event) {
                        throw new \RuntimeException('Menu tidak valid untuk event ini.', 422);
                    }

                    if (! $menu->aktif || (int) $menu->stok < $qty) {
                        throw new \RuntimeException("Stok menu '{$menu->nama_produk}' tidak mencukupi atau sedang nonaktif.", 409);
                    }

                    $total += ((float) $menu->harga) * $qty;
                }

                $tanggalPrefix = now()->format('Ymd');
                $urutan = PesananDanus::where('kode_pesanan', 'like', "DNS-{$tanggalPrefix}-%")->count() + 1;
                do {
                    $kode = sprintf('DNS-%s-%04d', $tanggalPrefix, $urutan);
                    $urutan++;
                } while (PesananDanus::where('kode_pesanan', $kode)->exists());

                $pesanan = PesananDanus::create([
                    'id_event'           => $event->id_event,
                    'kode_pesanan'       => $kode,
                    'nama_pembeli'       => $validated['nama_pembeli'],
                    'no_whatsapp'        => $validated['no_whatsapp'],
                    'total'              => $total,
                    'metode_pembayaran'  => $metodePembayaran,
                    'metode_penerimaan'  => isset($validated['metode_penerimaan']) ? strtoupper($validated['metode_penerimaan']) : 'AMBIL',
                    'jam_penerimaan'     => $validated['jam_penerimaan'] ?? null,
                    'lokasi_pengantaran' => $validated['lokasi_pengantaran'] ?? null,
                    'status_pembayaran'  => 'MENUNGGU',
                    'status_pesanan'     => 'DIBUAT',
                    'bukti_pembayaran'   => $storedBuktiPath,
                    'batas_waktu_bayar'  => $metodePembayaran === 'QRIS' ? now()->addDay() : null,
                    'catatan'            => $validated['catatan'] ?? null,
                ]);

                foreach ($groupedItems as $idMenu => $qty) {
                    $menu = $menus->get($idMenu);
                    $stokSebelum = (int) $menu->stok;
                    $stokSesudah = $stokSebelum - $qty;

                    ItemPesanan::create([
                        'id_pesanan'   => $pesanan->id_pesanan,
                        'id_menu'      => $idMenu,
                        'jumlah'       => $qty,
                        'harga_satuan' => $menu->harga,
                    ]);

                    $menu->update(['stok' => $stokSesudah]);

                    MutasiStok::create([
                        'id_menu'      => $idMenu,
                        'id_pesanan'   => $pesanan->id_pesanan,
                        'dicatat_oleh' => null,
                        'jenis'        => 'KELUAR',
                        'aktivitas'    => 'PESANAN',
                        'jumlah'       => $qty,
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'keterangan'   => "Pesanan {$kode}",
                    ]);
                }

                return $pesanan;
            });
        } catch (\RuntimeException $e) {
            if ($storedBuktiPath && Storage::disk('local')->exists($storedBuktiPath)) {
                Storage::disk('local')->delete($storedBuktiPath);
            }
            $code = in_array($e->getCode(), [409, 422], true) ? $e->getCode() : 409;
            return $this->errorResponse($e->getMessage(), $code);
        } catch (\Throwable $e) {
            if ($storedBuktiPath && Storage::disk('local')->exists($storedBuktiPath)) {
                Storage::disk('local')->delete($storedBuktiPath);
            }
            throw $e;
        }

        $statusLabel = $metodePembayaran === 'QRIS' ? 'menunggu_verifikasi' : 'dikumpulkan';

        return $this->successResponse(
            array_merge($this->formatPesanan($pesanan, false), ['status' => $statusLabel]),
            'Pesanan danus berhasil dibuat.',
            201
        );
    }

    public function uploadBuktiPesanan(Request $request, string $kode): JsonResponse
    {
        $file = $request->file('bukti_pembayaran');
        if (! $file instanceof UploadedFile) {
            return $this->errorResponse('Unggah satu file bukti pembayaran.', 422, [
                'bukti_pembayaran' => ['File bukti pembayaran wajib diunggah.'],
            ]);
        }

        $error = $this->validateImageUpload($file, 'bukti_pembayaran');
        if ($error) {
            return $error;
        }

        $disk = Storage::disk('local');
        $path = null;
        $previous = null;
        try {
            $result = DB::transaction(function () use ($kode, $file, $disk, &$path, &$previous) {
                $pesanan = PesananDanus::where('kode_pesanan', strtoupper(trim($kode)))->lockForUpdate()->first();
                if (! $pesanan) {
                    return $this->errorResponse('Kode pesanan tidak ditemukan.', 404);
                }
                if ($pesanan->metode_pembayaran !== 'QRIS' || $pesanan->status_pembayaran !== 'MENUNGGU') {
                    return $this->errorResponse('Hanya pesanan QRIS yang menunggu pembayaran dapat menerima bukti.', 409);
                }

                $previous = $pesanan->bukti_pembayaran;
                $path = $disk->putFile('bukti-danus', $file);
                if (! $path) {
                    return $this->errorResponse('Bukti pembayaran gagal disimpan.', 500);
                }
                $pesanan->update(['bukti_pembayaran' => $path]);

                return $this->successResponse($this->formatPesanan($pesanan, false), 'Bukti pembayaran berhasil diunggah.');
            });
        } catch (\Throwable $e) {
            if ($path) {
                $disk->delete($path);
            }
            throw $e;
        }

        if ($path && $previous && $previous !== $path) {
            $disk->delete($previous);
        }

        return $result;
    }

    public function buktiPesanan(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $pesanan = PesananDanus::find($id);
        if (! $pesanan || ! $pesanan->bukti_pembayaran) {
            return $this->errorResponse('Bukti pembayaran tidak ditemukan.', 404);
        }

        if (! Storage::disk('local')->exists($pesanan->bukti_pembayaran)) {
            return $this->errorResponse('File bukti pembayaran tidak ditemukan di server.', 404);
        }

        return Storage::disk('local')->response($pesanan->bukti_pembayaran);
    }

    public function updatePesanan(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $pesanan = PesananDanus::with('items')->find($id);
        if (! $pesanan) {
            return $this->errorResponse('Pesanan danus tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'status_pembayaran' => ['sometimes', 'in:LUNAS,DITOLAK,lunas,ditolak'],
            'status_pesanan'    => ['sometimes', 'in:SIAP_DIAMBIL,DIAMBIL,DIBATALKAN,TIDAK_DIAMBIL,siap_diambil,diambil,dibatalkan,tidak_diambil'],
            'catatan'           => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (! isset($validated['status_pembayaran']) && ! isset($validated['status_pesanan']) && ! array_key_exists('catatan', $validated)) {
            return $this->errorResponse('Tidak ada perubahan status yang dikirim.', 422);
        }

        $targetBayar   = isset($validated['status_pembayaran']) ? strtoupper($validated['status_pembayaran']) : null;
        $targetPesanan = isset($validated['status_pesanan']) ? strtoupper($validated['status_pesanan']) : null;

        try {
            DB::transaction(function () use ($pesanan, $targetBayar, $targetPesanan, $validated, $auth) {
                $pesananLocked = PesananDanus::with('items')->where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

                $bayarSaatIni   = $pesananLocked->status_pembayaran;
                $pesananSaatIni = $pesananLocked->status_pesanan;

                if (in_array($pesananSaatIni, ['DIAMBIL', 'DIBATALKAN', 'TIDAK_DIAMBIL'], true)) {
                    throw new \RuntimeException("Pesanan dengan status {$pesananSaatIni} tidak dapat diubah lagi.", 422);
                }

                $perluKembalikanStok = false;

                if ($targetBayar !== null && $targetBayar !== $bayarSaatIni) {
                    if ($bayarSaatIni !== 'MENUNGGU') {
                        throw new \RuntimeException("Status pembayaran {$bayarSaatIni} tidak dapat diubah menjadi {$targetBayar}.", 422);
                    }

                    $pesananLocked->status_pembayaran = $targetBayar;
                    $pesananLocked->diverifikasi_oleh = $auth->id;
                    $pesananLocked->waktu_verifikasi  = now();

                    if ($targetBayar === 'LUNAS') {
                        if ($targetPesanan === null && $pesananSaatIni === 'DIBUAT') {
                            $pesananLocked->status_pesanan = 'SIAP_DIAMBIL';
                        }
                        $this->simpanPemasukanKasDanus($pesananLocked, $auth->id);
                    } elseif ($targetBayar === 'DITOLAK') {
                        if ($targetPesanan !== null && $targetPesanan !== 'DIBATALKAN') {
                            throw new \RuntimeException('Pembayaran yang ditolak harus berstatus DIBATALKAN.', 422);
                        }
                        $pesananLocked->status_pesanan  = 'DIBATALKAN';
                        $pesananLocked->dibatalkan_pada = now();
                        $perluKembalikanStok = true;
                    }
                }

                if ($targetPesanan !== null && $targetPesanan !== $pesananLocked->status_pesanan) {
                    $statusBayarFinal = $pesananLocked->status_pembayaran;

                    $transisiValid = match ($pesananSaatIni) {
                        'DIBUAT'       => in_array($targetPesanan, ['SIAP_DIAMBIL', 'DIAMBIL', 'DIBATALKAN'], true),
                        'SIAP_DIAMBIL' => in_array($targetPesanan, ['DIAMBIL', 'TIDAK_DIAMBIL', 'DIBATALKAN'], true),
                        default        => false,
                    };

                    if (! $transisiValid) {
                        throw new \RuntimeException("Transisi status pesanan dari {$pesananSaatIni} ke {$targetPesanan} tidak valid.", 422);
                    }

                    if ($targetPesanan === 'DIAMBIL' && $statusBayarFinal !== 'LUNAS') {
                        throw new \RuntimeException('Pesanan belum LUNAS tidak dapat ditandai DIAMBIL.', 422);
                    }

                    $pesananLocked->status_pesanan = $targetPesanan;

                    if ($targetPesanan === 'DIAMBIL') {
                        $pesananLocked->diambil_pada = now();
                    } elseif ($targetPesanan === 'DIBATALKAN') {
                        $pesananLocked->dibatalkan_pada = now();
                        $perluKembalikanStok = true;
                    }
                }

                if (array_key_exists('catatan', $validated)) {
                    $pesananLocked->catatan = $validated['catatan'];
                }

                $pesananLocked->save();

                if ($perluKembalikanStok) {
                    $this->kembalikanStokPesanan($pesananLocked, $auth->id);
                }
            });
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse(
            $this->formatPesanan($pesanan->fresh(), true),
            'Status pesanan danus berhasil diperbarui.'
        );
    }

    public function catatKasPesanan(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $pesanan = PesananDanus::find($id);
        if (! $pesanan) {
            return $this->errorResponse('Pesanan danus tidak ditemukan.', 404);
        }

        if ($pesanan->status_pembayaran !== 'LUNAS') {
            return $this->errorResponse('Hanya pesanan LUNAS yang dapat dicatat ke kas.', 422);
        }

        if (Kas::where('id_pesanan', $pesanan->id_pesanan)->exists()) {
            return $this->errorResponse('Pesanan ini sudah tercatat di kas.', 409);
        }

        $kas = $this->simpanPemasukanKasDanus($pesanan, $auth->id);

        return $this->successResponse($kas, 'Hasil penjualan danus berhasil dicatat ke kas.', 201);
    }

    private function simpanPemasukanKasDanus(PesananDanus $pesanan, int $userId): Kas
    {
        $existing = Kas::where('id_pesanan', $pesanan->id_pesanan)->first();
        if ($existing) {
            return $existing;
        }

        $kategoriDanus = KategoriKas::where('jenis', 'MASUK')
            ->where(function ($q) {
                $q->where('nama_kategori', 'like', '%Danus%')
                  ->orWhere('nama_kategori', 'like', '%Dana Usaha%');
            })
            ->first()
            ?? KategoriKas::where('jenis', 'MASUK')->firstOrFail();

        return Kas::create([
            'id_pesanan'   => $pesanan->id_pesanan,
            'dicatat_oleh' => $userId,
            'tanggal'      => now()->toDateString(),
            'jenis'        => 'MASUK',
            'keterangan'   => "Penjualan Danus ({$pesanan->kode_pesanan} - {$pesanan->nama_pembeli})",
            'jumlah'       => (int) round((float) $pesanan->total),
            'id_kategori'  => $kategoriDanus->id_kategori,
        ]);
    }

    private function kembalikanStokPesanan(PesananDanus $pesanan, int $userId): void
    {
        $items = $pesanan->items->sortBy('id_menu');
        $menuIds = $items->pluck('id_menu')->all();

        if (empty($menuIds)) {
            return;
        }

        $menus = MenuDanus::whereIn('id_menu', $menuIds)
            ->orderBy('id_menu')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_menu');

        foreach ($items as $item) {
            $menu = $menus->get($item->id_menu);
            if (! $menu) {
                continue;
            }

            $stokSebelum = (int) $menu->stok;
            $stokSesudah = $stokSebelum + (int) $item->jumlah;

            $menu->update(['stok' => $stokSesudah]);

            MutasiStok::create([
                'id_menu'      => $menu->id_menu,
                'id_pesanan'   => $pesanan->id_pesanan,
                'dicatat_oleh' => $userId,
                'jenis'        => 'MASUK',
                'aktivitas'    => 'PEMBATALAN',
                'jumlah'       => (int) $item->jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'keterangan'   => "Pembatalan {$pesanan->kode_pesanan}",
            ]);
        }
    }

    public function rekap(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $request->validate([
            'bulan'    => ['nullable', 'date_format:Y-m'],
            'dari'     => ['nullable', 'date_format:Y-m-d'],
            'sampai'   => ['nullable', 'date_format:Y-m-d'],
            'id_event' => ['nullable', 'integer', 'exists:pengaturan_danus,id_event'],
        ]);

        $query = PesananDanus::query();

        if ($request->filled('id_event')) {
            $query->where('id_event', (int) $request->id_event);
        }

        if ($request->filled('bulan')) {
            [$tahun, $bulan] = explode('-', (string) $request->bulan);
            $query->whereYear('created_at', $tahun)->whereMonth('created_at', $bulan);
        }

        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->sampai);
        }

        $semuaPesanan = (clone $query)->get();
        $pesananLunas = $semuaPesanan->where('status_pembayaran', 'LUNAS');

        $rekapHarian = $pesananLunas
            ->groupBy(fn (PesananDanus $p) => $p->created_at?->format('Y-m-d'))
            ->map(fn ($group, $tanggal) => [
                'tanggal'          => $tanggal,
                'jumlah_pesanan'   => $group->count(),
                'total_pendapatan' => (float) $group->sum('total'),
            ])
            ->sortKeys()
            ->values();

        $lunasIds = $pesananLunas->pluck('id_pesanan')->all();
        $rekapProduk = empty($lunasIds)
            ? collect()
            : ItemPesanan::with('menu:id_menu,nama_produk,satuan')
                ->whereIn('id_pesanan', $lunasIds)
                ->get()
                ->groupBy('id_menu')
                ->map(function ($items, $idMenu) {
                    $first = $items->first();
                    return [
                        'id_menu'       => (int) $idMenu,
                        'nama_produk'   => $first?->menu?->nama_produk,
                        'satuan'        => $first?->menu?->satuan,
                        'total_terjual' => (int) $items->sum('jumlah'),
                        'total_omzet'   => (float) $items->sum(fn ($i) => $i->jumlah * $i->harga_satuan),
                    ];
                })
                ->values();

        return $this->successResponse([
            'ringkasan' => [
                'total_pesanan'         => $semuaPesanan->count(),
                'pesanan_lunas'         => $pesananLunas->count(),
                'pesanan_menunggu'      => $semuaPesanan->where('status_pembayaran', 'MENUNGGU')->count(),
                'pesanan_ditolak_batal' => $semuaPesanan->where('status_pesanan', 'DIBATALKAN')->count(),
                'total_pendapatan'      => (float) $pesananLunas->sum('total'),
                'pendapatan_tunai'      => (float) $pesananLunas->where('metode_pembayaran', 'TUNAI')->sum('total'),
                'pendapatan_qris'       => (float) $pesananLunas->where('metode_pembayaran', 'QRIS')->sum('total'),
            ],
            'rekap_harian' => $rekapHarian,
            'rekap_produk' => $rekapProduk,
        ], 'Rekap penjualan danus berhasil diambil.');
    }
}

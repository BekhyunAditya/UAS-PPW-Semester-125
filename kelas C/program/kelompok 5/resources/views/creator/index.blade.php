@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">

<style>
    .creator-horizontal-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .creator-h-card {
        display: flex;
        align-items: stretch;
        background: #fffdf8;
        border: 1.5px solid var(--border-soft);
        border-radius: 12px;
        overflow: hidden;
        transition: box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .creator-h-card:hover {
        border-color: var(--gold-border);
        box-shadow: 0 4px 14px rgba(74, 44, 24, 0.08);
    }
    .creator-h-thumb {
        width: 148px;
        min-height: 165px;
        flex-shrink: 0;
        background: var(--box-cream);
        border-right: 1px solid var(--border-soft);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .creator-h-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .creator-h-body {
        flex: 1;
        min-width: 0;
        padding: 14px 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .creator-h-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }
    .creator-h-title {
        font-size: 16.5px;
        font-weight: 800;
        color: var(--brown-text);
        margin: 0;
        line-height: 1.35;
    }
    .creator-h-ingredients {
        font-size: 12.5px;
        color: var(--muted-text);
        margin-top: 5px;
        line-height: 1.45;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .creator-h-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--muted-text);
        margin-top: 8px;
    }
    .creator-h-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px dashed var(--border-soft);
    }
    .creator-h-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }
    @media (max-width: 680px) {
        .creator-h-card {
            flex-direction: column;
        }
        .creator-h-thumb {
            width: 100%;
            height: 200px;
            border-right: none;
            border-bottom: 1px solid var(--border-soft);
        }
    }
</style>

<div class="top-bar-box" style="background:rgba(252, 245, 227, 0.97);">
    <div>
        <span class="brand-title">👩‍🍳 STUDIO KREATOR — DapurNusantara+</span>
        <p style="font-size:12.5px; color:var(--muted-text); margin-top:2px;">
            Publikasikan resep andalan dan video tutorial memasak Anda ke katalog DapurNusantara+
        </p>
    </div>
    <a href="{{ route('home') }}" class="btn btn-cream">&larr; Kembali ke Katalog</a>
</div>

@if(session('success'))
    <div class="alert-ok">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div style="background:#fee2e2; border:1.5px solid #fca5a5; color:#991b1b; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:700; margin-bottom:16px;">
        {{ $errors->first() }}
    </div>
@endif

<div class="content-panel" style="margin-bottom:22px;">
    <h4 style="margin-bottom:14px;">+ Buat &amp; Publikasikan Resep Baru</h4>

    <form method="POST" action="{{ route('creator.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="grid-2-detail" style="margin-bottom:8px;">
            <div>
                <label style="font-size:13px; font-weight:700;">Judul Masakan *</label>
                <input type="text" name="title" placeholder="Contoh: Rendang Daging Minang Asli" required>

                <label style="font-size:13px; font-weight:700;">Kategori Masakan *</label>
                <select name="category_id" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label style="font-size:13px; font-weight:700;">Waktu Masak (Menit) *</label>
                        <input type="text" name="cooking_time_minutes" placeholder="Contoh: 45" required>
                    </div>
                    <div>
                        <label style="font-size:13px; font-weight:700;">Jumlah *</label>
                        <input type="text" name="servings" placeholder="Contoh: 1 loyang / 4 porsi" required>
                    </div>
                </div>

                <label style="font-size:13px; font-weight:700;">Deskripsi Singkat *</label>
                <textarea name="description" rows="2" placeholder="Ceritakan keistimewaan resep ini..." required style="width:100%; padding:9px 12px; margin:6px 0 14px; border:1.5px solid var(--border-soft); border-radius:8px; font-size:13.5px;"></textarea>
            </div>

            <div>
                <label style="font-size:13px; font-weight:700;">Upload Foto Hasil Makanan (Otomatis Menu Crop 3:4)</label>
                <input type="file" id="photo-input" name="photo" accept="image/*">

                <div id="cropped-preview-wrap" style="display:none; margin:6px 0 12px; padding:10px; background:#fffdf8; border:1.5px dashed var(--gold-border); border-radius:10px; align-items:center; gap:12px;">
                    <img id="cropped-preview-img" src="" alt="Preview Foto" style="width:72px; height:96px; object-fit:cover; border-radius:6px; border:1px solid var(--border-soft);">
                    <div>
                        <div style="font-size:12.5px; font-weight:700; color:var(--brown-text);">✓ Foto telah disesuaikan (Vertikal 3:4)</div>
                        <button type="button" onclick="openCropModalAgain()" class="btn btn-cream" style="padding:4px 12px; font-size:12px; margin-top:6px;">
                            ✂️ Potong Ulang Foto
                        </button>
                    </div>
                </div>

                <label style="font-size:13px; font-weight:700;">Upload Video Memasak (.MP4 Maks 200MB)</label>
                <input type="file" name="video_file" accept="video/mp4,video/quicktime">

                <label style="font-size:13px; font-weight:700;">Atau Masukkan Link Video (YouTube / URL .MP4)</label>
                <input type="text" name="video_link" placeholder="https://www.youtube.com/watch?v=...">

                <div style="background:var(--gold-fill); border:1.5px solid var(--gold-border); border-radius:10px; padding:12px 14px; margin-top:4px;">
                    <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; font-size:13px; font-weight:700; color:var(--brown-text);">
                        <input type="checkbox" name="is_premium" value="1" checked style="width:18px; height:18px; margin-top:2px;">
                        <span>
                            Kunci Video Khusus Member Premium (VIP)
                            <small style="display:block; font-weight:500; color:var(--gold-text); margin-top:2px;">
                                Foto &amp; daftar bahan tetap bisa dilihat semua pengguna, tetapi video tutorial terkunci untuk member VIP.
                            </small>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <div class="grid-2-detail">
            <div>
                <label style="font-size:13px; font-weight:700;">Daftar Bahan (Pisahkan tiap bahan dengan Enter) *</label>
                <textarea name="ingredients_text" rows="5" placeholder="500 gr Daging sapi&#10;500 ml Santan kental&#10;5 siung Bawang merah" required style="width:100%; padding:9px 12px; margin:6px 0 14px; border:1.5px solid var(--border-soft); border-radius:8px; font-size:13.5px;"></textarea>
            </div>
            <div>
                <label style="font-size:13px; font-weight:700;">Langkah Memasak *</label>
                <textarea name="instructions" rows="5" placeholder="1. Haluskan semua bumbu...&#10;2. Masak santan hingga mendidih..." required style="width:100%; padding:9px 12px; margin:6px 0 14px; border:1.5px solid var(--border-soft); border-radius:8px; font-size:13.5px;"></textarea>
            </div>
        </div>

        <button type="submit" class="btn btn-brown" style="width:100%; padding:12px; font-size:14px;">
            Publikasikan Resep &amp; Video
        </button>
    </form>
</div>

<div class="content-panel">
    <h4 style="margin-bottom:14px;">Karya Resep Saya ({{ $myRecipes->count() }} Resep)</h4>

    @if($myRecipes->isEmpty())
        <p style="font-size:13.5px; color:var(--muted-text); text-align:center; padding:20px;">
            Anda belum mempublikasikan resep. Gunakan formulir di atas untuk mengunggah resep pertama Anda!
        </p>
    @else
        <div class="creator-horizontal-list">
            @foreach($myRecipes as $r)
                @php
                    $ingList = is_array($r->ingredients)
                        ? $r->ingredients
                        : (json_decode($r->ingredients, true) ?: array_filter(array_map('trim', explode("\n", (string) $r->ingredients))));
                    $ingSummary = implode(' • ', $ingList);
                    $hasVid = trim((string) ($r->video_url ?? '')) !== '';
                @endphp

                <div class="creator-h-card">
                    <div class="creator-h-thumb">
                        @if(!empty($r->thumbnail_url))
                            <img src="{{ asset($r->thumbnail_url) }}" alt="{{ $r->title }}">
                        @else
                            <div style="font-size:12px; color:var(--muted-text); text-align:center; padding:12px;">
                                [Foto {{ $r->title }}]
                            </div>
                        @endif
                    </div>

                    <div class="creator-h-body">
                        <div>
                            <div class="creator-h-top">
                                <h3 class="creator-h-title">{{ $r->title }}</h3>
                                <span class="badge-tag {{ $r->is_premium ? 'badge-prem' : 'badge-free' }}" style="margin-bottom:0; flex-shrink:0;">
                                    {{ $r->is_premium ? 'PREMIUM (VIDEO TERKUNCI)' : 'GRATIS' }}
                                </span>
                            </div>

                            @if($ingSummary !== '')
                                <div class="creator-h-ingredients">{{ $ingSummary }}</div>
                            @endif

                            <div class="creator-h-meta">
                                <span>⏱️ {{ $r->cooking_time_minutes }} menit</span>
                                <span>👤 {{ $r->servings }}</span>
                                <span>🏷️ {{ $r->category->name ?? 'Tanpa Kategori' }}</span>
                                <span>{{ $hasVid ? '🎬 Dengan Video' : '📷 Foto Saja' }}</span>
                            </div>
                        </div>

                        <div class="creator-h-footer">
                            <div class="creator-h-actions">
                                <a href="{{ route('recipes.show', $r->id) }}" class="btn btn-cream" style="padding:6px 14px; font-size:12.5px;">Lihat Hasil</a>
                                <a href="{{ route('creator.edit', $r->id) }}" class="btn btn-gold" style="padding:6px 14px; font-size:12.5px;">Edit</a>
                                <form method="POST" action="{{ route('creator.destroy', $r->id) }}" style="margin:0;" onsubmit="return confirm('Hapus resep ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding:6px 14px; font-size:12.5px;">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div id="crop-modal" style="display:none; position:fixed; inset:0; background:rgba(30, 16, 8, 0.78); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fffdf8; border:2px solid var(--gold-border); border-radius:14px; max-width:560px; width:100%; padding:18px; box-shadow:0 16px 40px rgba(0,0,0,0.4);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <strong style="font-size:15.5px; color:var(--brown-text);">✂️ Sesuaikan Posisi &amp; Potong Foto (Vertikal 3:4)</strong>
            <button type="button" onclick="closeCropModal()" style="background:none; border:none; font-size:20px; cursor:pointer; color:var(--muted-text);">&times;</button>
        </div>

        <div style="width:100%; height:360px; background:#1f1610; border-radius:8px; overflow:hidden;">
            <img id="crop-target-img" src="" alt="Crop Area" style="max-width:100%; display:block;">
        </div>

        <div style="display:flex; justify-content:center; gap:8px; margin-top:12px; flex-wrap:wrap;">
            <button type="button" onclick="cropperInstance && cropperInstance.zoom(0.1)" class="btn btn-cream" style="padding:5px 12px; font-size:12.5px;">🔍 Zoom +</button>
            <button type="button" onclick="cropperInstance && cropperInstance.zoom(-0.1)" class="btn btn-cream" style="padding:5px 12px; font-size:12.5px;">🔍 Zoom -</button>
            <button type="button" onclick="cropperInstance && cropperInstance.rotate(90)" class="btn btn-cream" style="padding:5px 12px; font-size:12.5px;">↻ Putar 90°</button>
            <button type="button" onclick="cropperInstance && cropperInstance.reset()" class="btn btn-cream" style="padding:5px 12px; font-size:12.5px;">↺ Reset</button>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:12px; border-top:1px solid var(--border-soft);">
            <button type="button" onclick="closeCropModal()" class="btn btn-cream">Batal</button>
            <button type="button" onclick="applyCrop()" class="btn btn-brown">✓ Terapkan Potongan</button>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script>
    let cropperInstance = null;
    let originalImageUrl = '';
    let originalFileName = 'foto-resep.jpg';

    const photoInput = document.getElementById('photo-input');
    const cropModal = document.getElementById('crop-modal');
    const cropTargetImg = document.getElementById('crop-target-img');

    photoInput.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;

        originalFileName = file.name.replace(/\.[^/.]+$/, '') + '_cropped.jpg';
        const reader = new FileReader();
        reader.onload = function (event) {
            originalImageUrl = event.target.result;
            launchCropper(originalImageUrl);
        };
        reader.readAsDataURL(file);
    });

    function openCropModalAgain() {
        if (originalImageUrl) {
            launchCropper(originalImageUrl);
        }
    }

    function launchCropper(imgSrc) {
        cropTargetImg.src = imgSrc;
        cropModal.style.display = 'flex';

        if (cropperInstance) {
            cropperInstance.destroy();
        }
        cropperInstance = new Cropper(cropTargetImg, {
            aspectRatio: 3 / 4,
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 0.9,
            responsive: true,
            background: false,
        });
    }

    function closeCropModal() {
        cropModal.style.display = 'none';
        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }
    }

    function applyCrop() {
        if (!cropperInstance) return;

        const canvas = cropperInstance.getCroppedCanvas({
            width: 750,
            height: 1000,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        canvas.toBlob(function (blob) {
            const croppedFile = new File([blob], originalFileName, { type: 'image/jpeg' });
            const dt = new DataTransfer();
            dt.items.add(croppedFile);
            photoInput.files = dt.files;

            document.getElementById('cropped-preview-img').src = canvas.toDataURL('image/jpeg', 0.9);
            document.getElementById('cropped-preview-wrap').style.display = 'flex';
            closeCropModal();
        }, 'image/jpeg', 0.92);
    }
</script>
@endsection
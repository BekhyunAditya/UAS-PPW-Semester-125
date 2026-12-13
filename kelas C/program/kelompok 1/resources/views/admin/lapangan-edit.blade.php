@extends('admin.layout', [
    'active' => 'lapangan',
    'searchAction' => route('admin.lapangan'),
    'searchPlaceholder' => 'Cari lapangan atau lokasi...',
])

@section('title', 'Edit Lapangan')

@section('content')
    <div class="head">
        <div>
            <h1>Edit Lapangan</h1>
            <p>Perbarui data {{ $lapangan->nama_lapangan }} ({{ $lapangan->id_lapangan }})</p>
        </div>
        <a href="{{ route('admin.lapangan') }}" class="btn-main">Kembali</a>
    </div>

    @if($errors->any())
        <div style="margin:16px 0; padding:12px 16px; border-radius:14px; background:#fee2e2; color:#991b1b;">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.lapangan.update', $lapangan) }}" style="display:flex; flex-direction:column; gap:16px; max-width:640px;">
        @csrf
        @method('PUT')

        <label>
            Nama Lapangan
            <input type="text" name="nama_lapangan" value="{{ old('nama_lapangan', $lapangan->nama_lapangan) }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Jenis Olahraga
            <select name="id_jenis" required style="width:100%; padding:12px; margin-top:6px;">
                @foreach($jenisList as $jenis)
                    <option value="{{ $jenis->id_jenis }}" @selected(old('id_jenis', $lapangan->id_jenis) === $jenis->id_jenis)>
                        {{ $jenis->nama_jenis }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            Harga per Jam (Rp)
            <input type="number" name="harga_per_jam" value="{{ old('harga_per_jam', $lapangan->harga_per_jam) }}" min="0" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Lokasi
            <input type="text" name="lokasi" value="{{ old('lokasi', $lapangan->lokasi) }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Status
            <select name="status" required style="width:100%; padding:12px; margin-top:6px;">
                <option value="tersedia" @selected(old('status', $lapangan->status) === 'tersedia')>tersedia</option>
                <option value="tidak_tersedia" @selected(old('status', $lapangan->status) === 'tidak_tersedia')>tidak_tersedia</option>
            </select>
        </label>

        <button type="submit" class="btn-main">Simpan Perubahan</button>
    </form>
@endsection

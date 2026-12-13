@extends('admin.layout', [
    'active' => 'booking',
    'searchAction' => route('admin.booking'),
    'searchPlaceholder' => 'Cari booking, nama pemesan, lapangan...',
])

@section('title', 'Tambah Booking')

@section('content')
    <div class="head">
        <div>
            <h1>Tambah Booking</h1>
            <p>Buat booking baru untuk pelanggan MainYuk!</p>
        </div>
        <a href="{{ route('admin.booking') }}" class="btn-main">Kembali</a>
    </div>

    @if($errors->any())
        <div style="margin:16px 0; padding:12px 16px; border-radius:14px; background:#fee2e2; color:#991b1b;">
            {{ $errors->first() }}
        </div>
    @endif
    @if(session('gagal'))
        <div style="margin:16px 0; padding:12px 16px; border-radius:14px; background:#fee2e2; color:#991b1b;">
            {{ session('gagal') }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.booking.store') }}" style="display:flex; flex-direction:column; gap:16px; max-width:640px;">
        @csrf

        <label>
            Pemesan
            <select name="id_user" required style="width:100%; padding:12px; margin-top:6px;">
                @foreach($userList as $u)
                    <option value="{{ $u->id_user }}" @selected(old('id_user') === $u->id_user)>
                        {{ $u->nama_user }} ({{ $u->id_user }})
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            Lapangan
            <select name="id_lapangan" required style="width:100%; padding:12px; margin-top:6px;">
                @foreach($lapanganList as $lap)
                    <option value="{{ $lap->id_lapangan }}" @selected(old('id_lapangan') === $lap->id_lapangan)>
                        {{ $lap->nama_lapangan }} ({{ $lap->jenisOlahraga->nama_jenis ?? '-' }})
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            Tanggal
            <input type="date" name="tanggal" value="{{ old('tanggal') }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Jam Mulai
            <input type="time" name="jam_mulai" value="{{ old('jam_mulai') }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Jam Selesai
            <input type="time" name="jam_selesai" value="{{ old('jam_selesai') }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Status
            <select name="status" required style="width:100%; padding:12px; margin-top:6px;">
                @foreach($statusList as $st)
                    <option value="{{ $st }}" @selected(old('status', 'Menunggu') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="btn-main">Simpan Booking</button>
    </form>
@endsection

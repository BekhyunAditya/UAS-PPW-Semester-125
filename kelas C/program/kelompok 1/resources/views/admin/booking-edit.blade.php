@extends('admin.layout', [
    'active' => 'booking',
    'searchAction' => route('admin.booking'),
    'searchPlaceholder' => 'Cari booking, nama pemesan, lapangan...',
])

@section('title', 'Edit Booking')

@section('content')
    <div class="head">
        <div>
            <h1>Edit Booking</h1>
            <p>Perbarui booking {{ $booking->id_booking }} — {{ $booking->user->nama_user ?? $booking->id_user }}</p>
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

    <form method="POST" action="{{ route('admin.booking.update', $booking) }}" style="display:flex; flex-direction:column; gap:16px; max-width:640px;">
        @csrf
        @method('PUT')

        <label>
            Lapangan
            <select name="id_lapangan" required style="width:100%; padding:12px; margin-top:6px;">
                @foreach($lapanganList as $lap)
                    <option value="{{ $lap->id_lapangan }}" @selected(old('id_lapangan', $booking->id_lapangan) === $lap->id_lapangan)>
                        {{ $lap->nama_lapangan }} ({{ $lap->jenisOlahraga->nama_jenis ?? '-' }})
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            Tanggal
            <input type="date" name="tanggal" value="{{ old('tanggal', $booking->tanggal->format('Y-m-d')) }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Jam Mulai
            <input type="time" name="jam_mulai" value="{{ old('jam_mulai', substr($booking->jam_mulai, 0, 5)) }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Jam Selesai
            <input type="time" name="jam_selesai" value="{{ old('jam_selesai', substr($booking->jam_selesai, 0, 5)) }}" required style="width:100%; padding:12px; margin-top:6px;">
        </label>

        <label>
            Status
            <select name="status" required style="width:100%; padding:12px; margin-top:6px;">
                @foreach($statusList as $st)
                    <option value="{{ $st }}" @selected(old('status', $booking->status) === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="btn-main">Simpan Perubahan</button>
    </form>
@endsection

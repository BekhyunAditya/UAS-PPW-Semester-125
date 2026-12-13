@extends('admin.layout', [
  'active' => 'booking',
  'searchAction' => route('admin.booking'),
  'searchPlaceholder' => 'Cari booking, nama pemesan, lapangan...',
])

@section('title', 'Kelola Booking')

@section('content')
  <div class="head">
    <div>
      <h1><svg class="i"><use href="#i-cal"/></svg>Kelola Booking</h1>
      <p>Kelola seluruh pesanan lapangan di MainYuk!</p>
    </div>
    <a href="{{ route('admin.booking.create') }}" class="btn-main"><svg class="i"><use href="#i-plus"/></svg>Tambah Booking</a>
  </div>

  <div class="stats">
    <div class="stat"><svg class="i"><use href="#i-cal"/></svg><div><b>{{ $stats['total'] }}</b><span>Total Booking</span></div></div>
    <div class="stat"><svg class="i"><use href="#i-check"/></svg><div><b>{{ $stats['berhasil'] }}</b><span>Dikonfirmasi / Selesai</span></div></div>
    <div class="stat"><svg class="i"><use href="#i-clock"/></svg><div><b>{{ $stats['menunggu'] }}</b><span>Menunggu</span></div></div>
    <div class="stat"><svg class="i"><use href="#i-x"/></svg><div><b>{{ $stats['dibatalkan'] }}</b><span>Dibatalkan</span></div></div>
  </div>

  <form class="filters" method="GET" action="{{ route('admin.booking') }}">
    <label class="fl">
      <select name="jenis" onchange="this.form.submit()">
        <option value="">Semua Jenis Olahraga</option>
        @foreach($jenisList as $jenis)
          <option value="{{ $jenis->id_jenis }}" @selected(request('jenis') === $jenis->id_jenis)>{{ $jenis->nama_jenis }}</option>
        @endforeach
      </select>
    </label>

    <label class="fl">
      <select name="status" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        @foreach($statusList as $st)
          <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
        @endforeach
      </select>
    </label>

    <label class="fl">
      <svg class="i"><use href="#i-cal"/></svg>
      <input type="date" name="tanggal" value="{{ request('tanggal') }}" onchange="this.form.submit()">
    </label>

    <label class="fl grow">
      <svg class="i"><use href="#i-search"/></svg>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, ID booking, atau lapangan...">
    </label>

    <button class="btn-main" type="submit"><svg class="i"><use href="#i-search"/></svg>Filter</button>
    <a href="{{ route('admin.booking') }}" class="btn-main" style="background:var(--blue)"><svg class="i"><use href="#i-refresh"/></svg>Reset</a>
  </form>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama Pengguna</th>
          <th>Jenis Olahraga</th>
          <th>Lapangan</th>
          <th>Tanggal</th>
          <th>Waktu</th>
          <th>Total</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($bookings as $item)
          @php
            $badgeClass = match ($item->status) {
                'Dikonfirmasi', 'Selesai' => 'ok',
                'Menunggu' => 'wait',
                'Dibatalkan' => 'bad',
                default => 'info',
            };
          @endphp
          <tr>
            <td>{{ $item->id_booking }}</td>
            <td>{{ $item->user->nama_user ?? $item->id_user }}</td>
            <td>{{ $item->lapangan->jenisOlahraga->nama_jenis ?? '-' }}</td>
            <td>{{ $item->lapangan->nama_lapangan ?? $item->id_lapangan }}</td>
            <td>{{ $item->tanggal->format('d M Y') }}</td>
            <td>{{ substr($item->jam_mulai, 0, 5) }} – {{ substr($item->jam_selesai, 0, 5) }}</td>
            <td>Rp{{ number_format($item->total_harga, 0, ',', '.') }}</td>
            <td><span class="badge {{ $badgeClass }}">{{ $item->status }}</span></td>
            <td>
              <a class="btn-s" href="{{ route('admin.booking.show', $item) }}">Detail</a>
              <a class="btn-s" href="{{ route('admin.booking.edit', $item) }}">Edit</a>
              @if($item->status === 'Menunggu')
                <form class="inline-form" method="POST" action="{{ route('admin.booking.status', $item) }}">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="status" value="Dikonfirmasi">
                  <button class="btn-s btn-ok-s" type="submit">Konfirmasi</button>
                </form>
              @endif
              @if($item->status !== 'Dibatalkan')
                <form class="inline-form" method="POST" action="{{ route('admin.booking.status', $item) }}" onsubmit="return confirm('Batalkan booking {{ $item->id_booking }}?')">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="status" value="Dibatalkan">
                  <button class="btn-s btn-danger-s" type="submit">Batalkan</button>
                </form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="9">Belum ada data booking yang sesuai filter.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @include('admin.pager', ['paginator' => $bookings])
@endsection

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tambah Booking | MainYuk!</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

<div class="site-card site-card--full-chrome">
  @include('partials.navbar', ['activeMenu' => 'pesanan'])

  <main class="page-body">
    <a class="back" href="{{ route('booking.index') }}" aria-label="Kembali">
      <svg viewBox="0 0 75 68" fill="none" stroke="#000" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><path d="M72 34H6M34 5L5 34l29 29"/></svg>
    </a>
    <h1 class="title">Tambah Booking</h1>
    <p class="subtitle">Buat pemesanan lapangan baru</p>

    @if($errors->any())
      <div style="margin-top:16px; padding:12px 16px; border-radius:14px; background:#fee2e2; color:#991b1b; font-size:14px;">
        {{ $errors->first() }}
      </div>
    @endif

    <form class="booking-form" action="{{ route('booking.store') }}" method="POST">
      @csrf
      <div class="field-group">
        <label for="id_user">Pemesan</label>
        <div class="field has-chev">
          <select id="id_user" name="id_user" style="padding-left:16px;" required>
            @foreach($user as $u)
              <option value="{{ $u->id_user }}" @selected(old('id_user') === $u->id_user)>{{ $u->nama_user }} ({{ $u->id_user }})</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="field-group">
        <label for="id_lapangan">Lapangan</label>
        <div class="field has-chev">
          <select id="id_lapangan" name="id_lapangan" style="padding-left:16px;" required>
            @foreach($lapangan as $lap)
              <option value="{{ $lap->id_lapangan }}" @selected(old('id_lapangan') === $lap->id_lapangan)>
                {{ $lap->nama_lapangan }} ({{ $lap->jenisOlahraga->nama_jenis ?? '-' }} - Rp {{ number_format($lap->harga_per_jam, 0, ',', '.') }}/jam)
              </option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="field-group">
        <label for="tanggal">Tanggal</label>
        <div class="field">
          <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal') }}" style="padding-left:16px;" required>
        </div>
      </div>

      <div class="field-group">
        <label for="jam_mulai">Jam Mulai</label>
        <div class="field">
          <input type="time" id="jam_mulai" name="jam_mulai" value="{{ old('jam_mulai') }}" style="padding-left:16px;" required>
        </div>
      </div>

      <div class="field-group">
        <label for="jam_selesai">Jam Selesai</label>
        <div class="field">
          <input type="time" id="jam_selesai" name="jam_selesai" value="{{ old('jam_selesai') }}" style="padding-left:16px;" required>
        </div>
      </div>

      <button type="submit" class="btn btn--block">Simpan Booking</button>
    </form>
  </main>
</div>

<footer class="footer">
  <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo MainYuk!">
  <p>Main lebih seru bersama MainYuk!</p>
</footer>

</body>
</html>

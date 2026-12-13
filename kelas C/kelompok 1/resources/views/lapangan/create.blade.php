<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tambah Lapangan | MainYuk!</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

<div class="site-card site-card--full-chrome">
  @include('partials.navbar', ['activeMenu' => 'lapangan'])

  <main class="page-body">
    <a class="back" href="{{ route('lapangan.index') }}" aria-label="Kembali">
      <svg viewBox="0 0 75 68" fill="none" stroke="#000" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><path d="M72 34H6M34 5L5 34l29 29"/></svg>
    </a>
    <h1 class="title">Tambah Lapangan</h1>
    <p class="subtitle">Isi data lapangan baru</p>

    @if($errors->any())
      <div style="margin-top:16px; padding:12px 16px; border-radius:14px; background:#fee2e2; color:#991b1b; font-size:14px;">
        {{ $errors->first() }}
      </div>
    @endif

    <form class="booking-form" action="{{ route('lapangan.store') }}" method="POST">
      @csrf
      <div class="field-group">
        <label for="id_lapangan">Kode Lapangan (maks 5 karakter, mis. LP009)</label>
        <div class="field">
          <input type="text" id="id_lapangan" name="id_lapangan" maxlength="5" value="{{ old('id_lapangan') }}" placeholder="LP009" style="padding-left:16px;" required>
        </div>
      </div>

      <div class="field-group">
        <label for="nama_lapangan">Nama Lapangan</label>
        <div class="field">
          <input type="text" id="nama_lapangan" name="nama_lapangan" maxlength="50" value="{{ old('nama_lapangan') }}" placeholder="Lapangan Futsal C" style="padding-left:16px;" required>
        </div>
      </div>

      <div class="field-group">
        <label for="id_jenis">Jenis Olahraga</label>
        <div class="field has-chev">
          <select id="id_jenis" name="id_jenis" style="padding-left:16px;" required>
            <option value="" disabled @selected(!old('id_jenis'))>Pilih jenis olahraga</option>
            @foreach($jenisOlahraga as $jenis)
              <option value="{{ $jenis->id_jenis }}" @selected(old('id_jenis') === $jenis->id_jenis)>{{ $jenis->nama_jenis }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="field-group">
        <label for="harga_per_jam">Harga per Jam (Rp)</label>
        <div class="field">
          <input type="number" id="harga_per_jam" name="harga_per_jam" min="0" value="{{ old('harga_per_jam') }}" placeholder="150000" style="padding-left:16px;" required>
        </div>
      </div>

      <div class="field-group">
        <label for="lokasi">Lokasi</label>
        <div class="field">
          <input type="text" id="lokasi" name="lokasi" maxlength="255" value="{{ old('lokasi') }}" placeholder="Cabang 1" style="padding-left:16px;" required>
        </div>
      </div>

      <div class="field-group">
        <label for="status">Status</label>
        <div class="field has-chev">
          <select id="status" name="status" style="padding-left:16px;" required>
            <option value="tersedia" @selected(old('status', 'tersedia') === 'tersedia')>tersedia</option>
            <option value="tidak_tersedia" @selected(old('status') === 'tidak_tersedia')>tidak_tersedia</option>
          </select>
        </div>
      </div>

      <button type="submit" class="btn btn--block">Simpan Lapangan</button>
    </form>
  </main>
</div>

<footer class="footer">
  <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo MainYuk!">
  <p>Main lebih seru bersama MainYuk!</p>
</footer>

</body>
</html>

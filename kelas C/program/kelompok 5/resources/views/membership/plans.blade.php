@extends('layouts.app')

@section('content')
<!-- Header Halaman 03 -->
<div class="top-bar-box">
    <a href="{{ route('home') }}" style="text-decoration:none; font-weight:700; color:var(--brown-text); font-size:13.5px;">&larr; Beranda</a>
    <span style="font-size:14px; font-weight:800;">UPGRADE AKUN PREMIUM</span>
    <span style="font-size:13px; color:var(--muted-text); font-weight:600;">User: {{ auth()->user()->name }}</span>
</div>

@if(session('success'))
    <div class="alert-ok">{{ session('success') }}</div>
@endif

<form method="POST" action="{{ route('subscribe') }}" enctype="multipart/form-data">
    @csrf
    <!-- 2 Kartu Paket Membership -->
    <div class="plan-grid">
        @foreach($plans as $index => $p)
            @php $isTahunan = $p->duration_days >= 365; @endphp
            <label class="plan-box {{ $isTahunan ? 'active-plan' : '' }}" id="plan-card-{{ $p->id }}" onclick="pickPlan({{ $p->id }})">
                <div>
                    <span class="badge-tag {{ $isTahunan ? 'badge-prem' : 'badge-free' }}">
                        {{ $isTahunan ? 'PALING HEMAT (DISKON 30%)' : 'PAKET ' . ($index + 1) }}
                    </span>
                    <h3 style="font-size:17px; font-weight:800;">{{ $p->plan_name }}</h3>
                    <div style="font-size:22px; font-weight:800; color:{{ $isTahunan ? 'var(--gold-text)' : 'var(--brown-text)' }}; margin:6px 0;">
                        Rp {{ number_format($p->price, 0, ',', '.') }} / {{ $p->duration_days }} hari
                    </div>
                    <ul>
                        <li>{{ $p->description }}</li>
                        <li>Akses video tutorial HD tanpa iklan</li>
                        <li>Kalkulator takaran bahan otomatis</li>
                    </ul>
                </div>

                <div>
                    <input type="radio" name="plan_id" value="{{ $p->id }}" id="plan-radio-{{ $p->id }}" {{ $isTahunan ? 'checked' : '' }} style="display:none;">
                    <div class="btn {{ $isTahunan ? 'btn-gold' : 'btn-cream' }}" id="plan-btn-{{ $p->id }}" style="width:100%;">
                        {{ $isTahunan ? '(v) ' . $p->plan_name . ' Dipilih' : '( ) Pilih ' . $p->plan_name }}
                    </div>
                </div>
            </label>
        @endforeach
    </div>

    <!-- Box Konfirmasi Pembayaran & QRIS -->
    <div class="payment-panel">
        <div style="flex:1; min-width:260px;">
            <h4 style="font-size:15px; font-weight:800; margin-bottom:4px;">Konfirmasi Pembayaran (Endpoint: POST /api/membership/subscribe)</h4>
            <p style="font-size:13px; color:var(--muted-text); margin-bottom:14px;">
                Transfer sesuai nominal ke <strong>Rekening BCA 1234567890 a.n. DapurNusantara+</strong> atau scan kode QRIS di samping:
            </p>

            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:14px;">
                <label style="font-size:13px; font-weight:700; white-space:nowrap;">Upload Bukti Transfer:</label>
                <input type="file" name="payment_proof" accept="image/*" required style="flex:1; margin:0;">
            </div>

            <button type="submit" class="btn btn-brown" style="width:100%; padding:11px;">
                Kirim Bukti Pembayaran (Status: Pending)
            </button>
        </div>

        <div class="qris-box">[ QRIS ]</div>
    </div>
</form>

<script>
function pickPlan(id) {
    document.querySelectorAll('.plan-box').forEach(el => el.classList.remove('active-plan'));
    document.getElementById('plan-card-' + id).classList.add('active-plan');
    document.getElementById('plan-radio-' + id).checked = true;

    document.querySelectorAll('[id^="plan-btn-"]').forEach(btn => {
        const currentId = btn.id.replace('plan-btn-', '');
        const cleanName = btn.textContent.replace(/^\([v ]\) (Pilih )?/, '').replace(/ Dipilih$/, '');
        if (currentId == id) {
            btn.className = 'btn btn-gold';
            btn.textContent = '(v) ' + cleanName + ' Dipilih';
        } else {
            btn.className = 'btn btn-cream';
            btn.textContent = '( ) Pilih ' + cleanName;
        }
    });
}
</script>
@endsection
@props([
    'logoAlt' => 'Logo BEMP',
])

@php
    $user = auth()->user();
    $roleLabels = [
        'STAFF' => 'Staf',
        'SEKRETARIS' => 'Sekretaris',
        'BENDAHARA' => 'Bendahara',
        'ADMIN' => 'Admin',
    ];
    $accountLabel = $user === null
        ? 'Belum login'
        : $user->name.' · '.($roleLabels[$user->role] ?? $user->role);
@endphp

<header class="staf-header">
    <div class="staf-brand">
        <img src="https://drive.google.com/thumbnail?id=1KoHipPfAswuqT0o_IFSUOmv4BID8knlg&sz=w1000" alt="{{ $logoAlt }}">
        <div>
            <span>Badan Eksekutif Mahasiswa Program Studi</span>
            <h2>Ilmu Komputer</h2>
        </div>
    </div>
    <div class="staf-account">
        <span>{{ $accountLabel }}</span>
        <div class="staf-avatar"></div>
        <a href="/login" class="staf-logout">Logout</a>
    </div>
</header>

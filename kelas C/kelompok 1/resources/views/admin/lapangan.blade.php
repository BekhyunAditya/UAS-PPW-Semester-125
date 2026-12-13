@extends('admin.layout', [
'active' => 'lapangan',
'searchAction' => route('admin.lapangan'),
'searchPlaceholder' => 'Cari lapangan atau lokasi...',
])

@section('title', 'Kelola Lapangan')

@section('content')
<div class="head">
    <div>
        <h1><svg class="i">
                <use href="#i-court" />
            </svg>Kelola Lapangan</h1>
        <p>Atur data lapangan yang tersedia di MainYuk!</p>
    </div>
    <a href="{{ route('admin.lapangan.create') }}" class="btn-main"><svg class="i">
            <use href="#i-plus" />
        </svg>Tambah Lapangan</a>
</div>

<div class="stats">
    <div class="stat"><svg class="i">
            <use href="#i-court" />
        </svg>
        <div><b>{{ $stats['total'] }}</b><span>Total Lapangan</span></div>
    </div>
    <div class="stat"><svg class="i">
            <use href="#i-check" />
        </svg>
        <div><b>{{ $stats['tersedia'] }}</b><span>Tersedia</span></div>
    </div>
    <div class="stat"><svg class="i">
            <use href="#i-wrench" />
        </svg>
        <div><b>{{ $stats['tidak_tersedia'] }}</b><span>Tidak Tersedia</span></div>
    </div>
    <a class="stat" href="{{ route('admin.lapangan') }}"><svg class="i">
            <use href="#i-arrow" />
        </svg>
        <div><b>CRUD</b><span>Lihat Versi Tabel Standar</span></div>
    </a>
</div>

<div class="tbl-wrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>ID</th>
                <th>Foto</th>
                <th>Nama Lapangan</th>
                <th>Jenis Olahraga</th>
                <th>Lokasi</th>
                <th>Harga / Jam</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lapangan as $item)
            @php
            $fotoMap = [
            'LP001' => 'futsalA.jpg',
            'LP002' => 'futsalB.jpg',
            'LP003' => 'badminA.jpg',
            'LP004' => 'badminB.jpg',
            'LP005' => 'padel1.jpg',
            'LP006' => 'padel2.jpg',
            'LP007' => 'minsoc1.jpg',
            'LP008' => 'minsoc2.jpg',
            ];
            $foto = $fotoMap[$item->id_lapangan] ?? 'futsalA.jpg';
            @endphp
            <tr>
                <td>{{ $item->id_lapangan }}</td>
                <td><span class="thumb"><img src="{{ asset('images/admin/' . $foto) }}"
                            alt="Foto {{ $item->nama_lapangan }}"></span></td>
                <td>{{ $item->nama_lapangan }}</td>
                <td>{{ $item->jenisOlahraga->nama_jenis ?? '-' }}</td>
                <td>{{ $item->lokasi }}</td>
                <td>Rp{{ number_format($item->harga_per_jam, 0, ',', '.') }}</td>
                <td>
                    @if($item->status === 'tersedia')
                    <span class="badge ok">Tersedia</span>
                    @else
                    <span class="badge bad">Tidak Tersedia</span>
                    @endif
                </td>
                <td>
                    <a class="btn-s" href="{{ route('admin.lapangan.show', $item) }}">Detail</a>
                    <a class="btn-s" href="{{ route('admin.lapangan.edit', $item) }}">Edit</a>
                    <form class="inline-form" method="POST" action="{{ route('lapangan.destroy', $item) }}"
                        onsubmit="return confirm('Hapus lapangan {{ $item->nama_lapangan }}?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-s btn-danger-s" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8">Belum ada data lapangan.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('admin.pager', ['paginator' => $lapangan])
@endsection
@extends('admin.layout', [
'active' => 'pengguna',
'searchAction' => route('admin.pengguna'),
'searchPlaceholder' => 'Cari nama, email, atau username...',
])

@section('title', 'Data Pengguna')

@section('content')
<div class="split">
    <div>
        <div class="head">
            <div>
                <h1><svg class="i">
                        <use href="#i-users" />
                    </svg>Data Pengguna</h1>
                <p>Daftar pengguna yang terdaftar di MainYuk!</p>
            </div>
        </div>

        <div class="stats3">
            <div class="stat"><svg class="i">
                    <use href="#i-user" />
                </svg>
                <div><b>{{ $totalPengguna }}</b><span>Total Pengguna</span></div>
            </div>
            <div class="stat"><svg class="i">
                    <use href="#i-check" />
                </svg>
                <div><b>{{ $users->total() }}</b><span>Hasil Pencarian</span></div>
            </div>
            <div class="stat"><svg class="i">
                    <use href="#i-cal" />
                </svg>
                <div><b>{{ $users->sum('booking_count') }}</b><span>Booking Halaman Ini</span></div>
            </div>
        </div>

        <div class="tbl-wrap">
            <table class="tbl sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Pengguna</th>
                        <th>Email</th>
                        <th>No. Telepon</th>
                        <th>Total Booking</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                    <tr>
                        <td>{{ $u->id_user }}</td>
                        <td>{{ $u->nama_user }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->telp }}</td>
                        <td><span class="badge info">{{ $u->booking_count }}</span></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5">Tidak ada data pengguna.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('admin.pager', ['paginator' => $users])
    </div>

    <div>
        <div class="head">
            <div>
                <h1><svg class="i">
                        <use href="#i-bars" />
                    </svg>Laporan Pendapatan</h1>
                <p>Ringkasan pemasukan MainYuk!</p>
            </div>
        </div>

        <div class="inc2">
            <div class="inc"><svg class="i">
                    <use href="#i-cal" />
                </svg><small>Hari Ini</small><b>Rp{{ number_format($pendapatan['hari_ini'], 0, ',', '.') }}</b></div>
            <div class="inc"><svg class="i">
                    <use href="#i-cal" />
                </svg><small>Minggu Ini</small><b>Rp{{ number_format($pendapatan['minggu_ini'], 0, ',', '.') }}</b>
            </div>
            <div class="inc"><svg class="i">
                    <use href="#i-cal" />
                </svg><small>Bulan Ini</small><b>Rp{{ number_format($pendapatan['bulan_ini'], 0, ',', '.') }}</b></div>
            <div class="inc"><svg class="i">
                    <use href="#i-trophy" />
                </svg><small>Total Keseluruhan</small><b>Rp{{ number_format($pendapatan['total'], 0, ',', '.') }}</b>
            </div>
        </div>
    </div>
</div>
@endsection
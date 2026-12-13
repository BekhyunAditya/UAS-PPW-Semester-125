<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Profilemu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..600,0..1,0" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/profile.css',
        'resources/js/global.js',
        'resources/js/profile.js'
    ])
</head>

<body class="profile-body">

    @include('navbarafter')

    <main class="profile-wrapper">
        <div class="profile-container">

            <section class="profile-main-card">
                <nav class="profile-tabs" role="tablist">
                    <button type="button" class="tab-btn active" data-tab="biodata">Biodata Diri</button>
                    <button type="button" class="tab-btn" data-tab="riwayat">Riwayat Pemesanan</button>
                    <button type="button" class="tab-btn" data-tab="alamat">Daftar Alamat</button>
                </nav>

                <!-- ================= TAB 1: BIODATA DIRI ================= -->
                <div class="tab-panel active" id="tab-biodata">
                    @php $u = Auth::user(); @endphp

                    <form id="biodataForm" action="{{ route('profile.biodata') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <input type="hidden" name="birth_date" id="input_birth_date" value="{{ $u->birth_date }}">
                        <input type="hidden" name="gender" id="input_gender" value="{{ $u->gender }}">
                        <input type="hidden" name="no_phone" id="input_no_phone" value="{{ $u->no_phone }}">

                        <div class="biodata-layout">
                            <div class="biodata-photo-box">
                                <div class="photo-preview" id="photoPreview"
                                    @if ($u->photo) style="background-image:url('{{ asset('images/' . $u->photo) }}');" @endif>
                                </div>
                                <input type="file" name="photo" id="photoInput" accept=".jpg,.jpeg,.png" hidden>
                                <button type="button" class="btn-outline-gray" onclick="document.getElementById('photoInput').click()">
                                    Pilih Foto
                                </button>
                                <p class="photo-hint">
                                    Besar file: maksimum 10.000.000 bytes (10 Megabytes). Ekstensi file yang diperbolehkan: .JPG .JPEG .PNG
                                </p>
                            </div>

                            <div class="biodata-info-box">
                                <h3 class="section-subtitle">Ubah Biodata Diri</h3>

                                <div class="info-row" data-type="text" data-raw="{{ $u->name }}">
                                    <span class="info-label">Nama</span>
                                    <span class="info-value">{{ $u->name }}</span>
                                    <a href="#" class="link-pink btn-inline-edit">Ubah</a>
                                </div>

                                <div class="info-row" data-type="date" data-field="birth_date" data-raw="{{ $u->birth_date }}">
                                    <span class="info-label">Tanggal Lahir</span>
                                    <span class="info-value">
                                        {{ $u->birth_date ? \Carbon\Carbon::parse($u->birth_date)->locale('id')->translatedFormat('d F Y') : 'Belum diisi' }}
                                    </span>
                                    <a href="#" class="link-pink bio-edit">{{ $u->birth_date ? 'Ubah' : 'Tambah Tanggal Lahir' }}</a>
                                </div>

                                <div class="info-row" data-type="select" data-field="gender" data-raw="{{ $u->gender }}">
                                    <span class="info-label">Jenis Kelamin</span>
                                    <span class="info-value">{{ $u->gender ?? 'Belum diisi' }}</span>
                                    <a href="#" class="link-pink bio-edit">{{ $u->gender ? 'Ubah' : 'Tambah' }}</a>
                                </div>

                                <h3 class="section-subtitle mt-24">Ubah Kontak</h3>

                                <div class="info-row" data-type="email" data-raw="{{ $u->email }}">
                                    <span class="info-label">Email</span>
                                    <span class="info-value">{{ $u->email }}</span>
                                    <a href="#" class="link-pink btn-inline-edit">Ubah</a>
                                </div>

                                <div class="info-row" data-type="tel" data-field="no_phone" data-raw="{{ $u->no_phone }}">
                                    <span class="info-label">Nomor HP</span>
                                    <span class="info-value">{{ $u->no_phone ?? 'Belum diisi' }}</span>
                                    <a href="#" class="link-pink bio-edit">{{ $u->no_phone ? 'Ubah' : 'Tambah' }}</a>
                                </div>
                            </div>
                        </div>
                    </form>

                    @if (session('success'))
                        <script>document.addEventListener('DOMContentLoaded', () => window.showToast && showToast({type:'success', title:'Berhasil', message: @json(session('success'))}));</script>
                    @endif
                    @if ($errors->any())
                        <script>document.addEventListener('DOMContentLoaded', () => window.showToast && showToast({type:'error', title:'Gagal', message: @json($errors->first())}));</script>
                    @endif

                    <script>
                    (function () {
                        const form = document.getElementById('biodataForm');
                        const panel = document.getElementById('tab-biodata');

                        function makeEditor(row) {
                            if (row.querySelector('.inline-edit-input')) return; 

                            const type = row.dataset.type;        
                            const field = row.dataset.field;       
                            const raw = row.dataset.raw || '';
                            const valueSpan = row.querySelector('.info-value');
                            const originalText = valueSpan.textContent;
                            const editLink = row.querySelector('.bio-edit');
                            const editLabel = editLink.textContent;
                            const hidden = document.getElementById('input_' + field);

                            let input;
                            if (type === 'select') {
                                input = document.createElement('select');
                                input.className = 'inline-edit-input';
                                input.innerHTML = '<option value="">- Pilih -</option>'
                                                + '<option value="Wanita">Wanita</option>'
                                                + '<option value="Pria">Pria</option>';
                                input.value = raw;
                            } else {
                                input = document.createElement('input');
                                input.className = 'inline-edit-input';
                                input.type = (type === 'date') ? 'date' : (type === 'tel' ? 'tel' : 'text');
                                input.value = raw;
                            }
                            valueSpan.replaceWith(input);

                            const actions = document.createElement('span');
                            actions.className = 'bio-edit-actions';
                            actions.innerHTML = '<a href="#" class="link-pink bio-save">Simpan</a>'
                                            + '<a href="#" class="link-pink bio-cancel" style="margin-left:12px;">Batal</a>';
                            editLink.replaceWith(actions);
                            input.focus();

                            function doSave() {
                                hidden.value = input.value;  
                                form.submit();               
                            }

                            function doCancel() {
                                const span = document.createElement('span');
                                span.className = 'info-value';
                                span.textContent = originalText;
                                input.replaceWith(span);

                                const link = document.createElement('a');
                                link.href = '#';
                                link.className = 'link-pink bio-edit';
                                link.textContent = editLabel;
                                actions.replaceWith(link);
                            }

                            actions.querySelector('.bio-save').addEventListener('click', (e) => { e.preventDefault(); doSave(); });
                            actions.querySelector('.bio-cancel').addEventListener('click', (e) => { e.preventDefault(); doCancel(); });

                            input.addEventListener('keydown', (e) => {
                                if (e.key === 'Enter')  { e.preventDefault(); doSave(); }
                                if (e.key === 'Escape') { e.preventDefault(); doCancel(); }
                            });
                        }

                        panel.addEventListener('click', (e) => {
                            const link = e.target.closest('.bio-edit');
                            if (link) { e.preventDefault(); makeEditor(link.closest('.info-row')); }
                        });

                        const photoInput = document.getElementById('photoInput');
                        if (photoInput) {
                            photoInput.addEventListener('change', () => {
                                if (photoInput.files.length) form.submit();
                            });
                        }
                    })();
                    </script>
                </div>

                <!-- ================= TAB 2: RIWAYAT PEMESANAN ================= -->
                <div class="tab-panel" id="tab-riwayat">
                    <div class="status-filter-bar">
                        <span class="filter-label">Status</span>
                        <button type="button" class="filter-pill active" data-filter="semua">Semua</button>
                        <button type="button" class="filter-pill" data-filter="berlangsung">Berlangsung</button>
                        <button type="button" class="filter-pill" data-filter="berhasil">Berhasil</button>
                    </div>

                    <div class="order-list">
                        @forelse ($orders as $order)
                            @php
                                $isDone = $order->status === 'selesai';
                                $statusLabel = $isDone ? 'Berhasil' : 'Sedang berlangsung';
                                $statusClass = $isDone ? 'badge-success' : 'badge-warning';
                                $filterKey   = $isDone ? 'berhasil' : 'berlangsung';

                                // Rincian pesanan
                                $oSub = 0;
                                $itemsData = [];
                                foreach ($order->details as $d) {
                                    $oSub += $d->item_price * $d->item_qty;
                                    $itemsData[] = [
                                        'name'  => $d->product->name_product ?? 'Custom Buket',
                                        'qty'   => $d->item_qty,
                                        'price' => 'Rp. ' . number_format($d->item_price, 0, ',', '.'),
                                        'notes' => $d->custom_notes ?? '',
                                        'img'   => ($d->product && $d->product->img_product) ? asset('images/' . $d->product->img_product) : '',
                                    ];
                                }
                                $oShip = (int) ($order->shipping_cost ?? 0);
                                $oGift = max($order->total_price - $oSub - $oShip, 0);

                                                                // Info pengiriman + progress
                                $isPickup = ($order->fulfillment_method ?? 'delivery') === 'pickup';

                                // No resi otomatis (hanya untuk pengiriman); pickup = '-'
                                $trackingNo   = $isPickup ? '-' : ('FLR' . strtoupper(substr(md5($order->id_order), 0, 10)));
                                $recipientNm  = $order->recipient_name ?? $u->name;
                                $shippingAddr = $isPickup ? '-' : ($order->delivery_address ?: 'Alamat pengiriman');

                                // 4 tahap, +25% per tahap
                                $stage = match ($order->status) {
                                    'selesai'               => 4,
                                    'dikirim', 'siap'       => 3,
                                    'diproses', 'dirangkai' => 2,
                                    default                 => 1, // diterima
                                };
                                $progress = $stage * 25;

                                // Siapkan data order untuk Pop-up Modal
                                $orderPayload = [
                                    'id_order'       => $order->id_order,
                                    'status'         => $order->status,
                                    'is_done'        => $isDone,
                                    'date'           => \Carbon\Carbon::parse($order->order_date)->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                                    'short_date'     => \Carbon\Carbon::parse($order->order_date)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
                                    'items'          => $itemsData,
                                    'is_pickup'      => $isPickup,
                                    'courier'        => $isPickup ? 'Ambil di Toko' : ($order->courier ?? 'Kurir Toko / Reguler'),
                                    'tracking_no'    => $trackingNo,
                                    'recipient_name' => $recipientNm,
                                    'recipient_phone'=> $order->recipient_phone ?? ($u->no_phone ?? '-'),
                                    'shipping_addr'  => $shippingAddr,
                                    'payment_method' => strtoupper($order->payment_method),
                                    'subtotal'       => 'Rp. ' . number_format($oSub, 0, ',', '.'),
                                    'gift_card'      => $oGift > 0 ? 'Rp. ' . number_format($oGift, 0, ',', '.') : null,
                                    'shipping_cost'  => 'Rp. ' . number_format($oShip, 0, ',', '.'),
                                    'total'          => 'Rp. ' . number_format($order->total_price, 0, ',', '.'),
                                    'stage'          => $stage,
                                    'progress'       => $progress,
                                ];
                            @endphp

                            <div class="order-card" data-status="{{ $filterKey }}" data-order='@json($orderPayload)'>
                                <div class="order-card-top">
                                    <div class="order-meta">
                                        <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                        <span class="order-date">
                                            {{ \Carbon\Carbon::parse($order->order_date)->locale('id')->translatedFormat('d M Y') }}
                                        </span>
                                    </div>
                                    <span class="order-invoice">{{ $order->id_order }}</span>
                                </div>

                                @foreach ($order->details as $d)
                                    <div class="order-card-body">
                                        <div class="order-thumb"
                                            @if ($d->product && $d->product->img_product)
                                                style="background-image:url('{{ asset('images/' . $d->product->img_product) }}');background-size:cover;background-position:center;"
                                            @endif>
                                        </div>
                                        <div class="order-product-info">
                                            <h4>{{ $d->product->name_product ?? 'Custom Buket' }}</h4>
                                            <p>{{ $d->item_qty }} barang x Rp. {{ number_format($d->item_price, 0, ',', '.') }}</p>
                                            @if ($d->custom_notes)
                                                <p class="order-note">{{ $d->custom_notes }}</p>
                                            @endif
                                        </div>
                                        <div class="order-price">Rp. {{ number_format($d->item_price * $d->item_qty, 0, ',', '.') }}</div>
                                    </div>
                                @endforeach

                                <div class="order-card-footer">
                                    <div class="order-card-payment">
                                        <span>{{ strtoupper($order->payment_method) }} · {{ $order->payment_status === 'paid' ? 'Lunas' : 'Belum bayar' }}</span>
                                        <span class="order-card-sep">|</span>
                                        <strong class="order-card-total">Total: Rp. {{ number_format($order->total_price, 0, ',', '.') }}</strong>
                                    </div>

                                    <div class="order-card-buttons">
                                        <button type="button" class="btn-outline-pink btn-open-detail">Lihat Detail Transaksi</button>
                                        @if (!$isDone)
                                            <button type="button" class="btn-solid-pink btn-open-lacak">Lacak Pesanan</button>
                                        @else
                                            <a href="https://wa.me/6281234567890?text={{ rawurlencode('Halo Florea, saya ingin melaporkan untuk pesanan ' . $order->id_order . '.') }}"
                                               target="_blank" rel="noopener" class="btn-solid-pink btn-wa">Beri Ulasan</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p style="text-align:center; color:#6E5D65; padding:40px 0;">
                                Belum ada pesanan. Yuk mulai pilih buket di katalog!
                            </p>
                        @endforelse

                        {{-- ====== DATA DUMMY PESANAN SELESAI (HAPUS DARI SINI SAMPAI SELESAI DATA DUMMY) ====== --}}
                        @php
                            $dummyDoneOrders = [
                                [
                                    'id_order'       => 'ORD-DEMO1',
                                    'card_date'      => '05 Des 2026',
                                    'date'           => '05 Desember 2026, 14:20 WIB',
                                    'short_date'     => '05 Des 2026, 14:20 WIB',
                                    'items'          => [[
                                        'name'  => 'Buket Bunga Mawar Merah',
                                        'qty'   => 1,
                                        'price' => 'Rp. 250.000',
                                        'notes' => '',
                                        'img'   => '',
                                    ]],
                                    'courier'        => 'Kurir Toko',
                                    'tracking_no'    => '-',
                                    'recipient_name' => 'Nazwa Ismi Z.',
                                    'recipient_phone'=> '0812-3456-7890',
                                    'shipping_addr'  => 'Jl. Melati No. 12, Bandung',
                                    'payment_method' => 'MANDIRI',
                                    'subtotal'       => 'Rp. 250.000',
                                    'gift_card'      => null,
                                    'shipping_cost'  => 'Rp. 0',
                                    'total'          => 'Rp. 250.000',
                                ],
                                [
                                    'id_order'       => 'ORD-DEMO2',
                                    'card_date'      => '28 Nov 2026',
                                    'date'           => '28 November 2026, 10:05 WIB',
                                    'short_date'     => '28 Nov 2026, 10:05 WIB',
                                    'items'          => [[
                                        'name'  => 'Papan Bunga Ucapan',
                                        'qty'   => 1,
                                        'price' => 'Rp. 450.000',
                                        'notes' => 'Tulisan: Selamat Wisuda',
                                        'img'   => '',
                                    ]],
                                    'courier'        => 'Kurir Toko',
                                    'tracking_no'    => '-',
                                    'recipient_name' => 'Nazwa Ismi Z.',
                                    'recipient_phone'=> '0812-3456-7890',
                                    'shipping_addr'  => 'Jl. Melati No. 12, Bandung',
                                    'payment_method' => 'BCA',
                                    'subtotal'       => 'Rp. 450.000',
                                    'gift_card'      => null,
                                    'shipping_cost'  => 'Rp. 0',
                                    'total'          => 'Rp. 450.000',
                                ],
                            ];
                        @endphp

                        @foreach ($dummyDoneOrders as $demo)
                            <div class="order-card" data-status="berhasil" data-order='@json($demo)'>
                                <div class="order-card-top">
                                    <div class="order-meta">
                                        <span class="status-badge badge-success">Berhasil</span>
                                        <span class="order-date">{{ $demo['card_date'] }}</span>
                                    </div>
                                    <span class="order-invoice">{{ $demo['id_order'] }}</span>
                                </div>

                                @foreach ($demo['items'] as $d)
                                    <div class="order-card-body">
                                        <div class="order-thumb"></div>
                                        <div class="order-product-info">
                                            <h4>{{ $d['name'] }}</h4>
                                            <p>{{ $d['qty'] }} barang x {{ $d['price'] }}</p>
                                            @if ($d['notes'])
                                                <p class="order-note">{{ $d['notes'] }}</p>
                                            @endif
                                        </div>
                                        <div class="order-price">{{ $d['price'] }}</div>
                                    </div>
                                @endforeach

                                <div class="order-card-footer">
                                    <div class="order-card-payment">
                                        <span>{{ $demo['payment_method'] }} · Lunas</span>
                                        <span class="order-card-sep">|</span>
                                        <strong class="order-card-total">Total: {{ $demo['total'] }}</strong>
                                    </div>

                                    <div class="order-card-buttons">
                                        <button type="button" class="btn-outline-pink btn-open-detail">Lihat Detail Transaksi</button>
                                        <a href="https://wa.me/6281234567890?text={{ rawurlencode('Halo Florea, saya ingin memberi laporan untuk pesanan ' . $demo['id_order'] . '.') }}"
                                           target="_blank" rel="noopener" class="btn-solid-pink btn-wa">Beri Ulasan</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        {{-- ====== SELESAI DATA DUMMY ====== --}}
                        {{-- ====== SELESAI DATA CONTOH ====== --}}
                    </div>
                </div>

                <!-- ================= TAB 3: DAFTAR ALAMAT ================= -->
                <div class="tab-panel" id="tab-alamat">
                    <div class="address-toolbar">
                        <input type="text" id="addressSearchInput" class="address-search" placeholder="Tulis nama alamat / kota / tujuan pengiriman">
                        <button type="button" class="btn-solid-pink" id="btnAddAddress">+ Tambah alamat baru</button>
                    </div>

                    <div class="address-list" id="addressList">
                        @forelse ($addresses as $addr)
                            <div class="address-card"
                                data-id="{{ $addr->id }}"
                                data-utama="{{ $addr->is_primary ? 'true' : 'false' }}"
                                data-label="{{ $addr->label }}"
                                data-phone="{{ $addr->phone }}"
                                data-detail="{{ $addr->address }}">
                                @if ($addr->is_primary)
                                    <span class="status-badge badge-success">Utama</span>
                                @endif
                                <h4 class="address-title">{{ $addr->label }}</h4>
                                <p class="address-phone">{{ $addr->phone }}</p>
                                <div class="address-bottom-row">
                                    <p class="address-detail">{{ $addr->address }}</p>
                                    <div class="address-actions">
                                        <a href="#" class="link-pink btn-edit-address">Ubah alamat</a>
                                        <span class="action-sep">|</span>
                                        <form action="{{ route('address.destroy', $addr->id) }}" method="POST" style="display:inline"
                                            onsubmit="return confirm('Hapus alamat ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="link-danger btn-delete-address"
                                                    style="background:none;border:none;padding:0;cursor:pointer;font:inherit;">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p style="color:#6E5D65; padding:20px 0;">Belum ada alamat tersimpan. Klik "Tambah alamat baru".</p>
                        @endforelse
                    </div>
                </div>
                
            </section>
            
        </div>
    </main>

    <!-- ================= MODAL 1: LACAK PESANAN ================= -->
    <div class="modal-overlay" id="modalLacak">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Lacak Pesanan</h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>

            <div class="modal-body">
                <span class="status-badge badge-warning" id="lacakStatusBadge">Sedang berlangsung</span>

                <div class="modal-meta-list">
                    <div class="modal-meta-row">
                        <span class="meta-label">No Pesanan</span>
                        <span class="meta-value" id="lacakNoPesanan">-</span>
                    </div>
                    <div class="modal-meta-row">
                        <span class="meta-label">Tanggal pembelian</span>
                        <span class="meta-value" id="lacakTglBeli">-</span>
                    </div>
                </div>

                <hr class="modal-divider">

                <h4 class="modal-section-title">Detail produk</h4>
                <div id="lacakProductList"></div>

                <div class="progress-header">
                    <h4 class="modal-section-title" style="margin:0;">Progress pesanan</h4>
                    <span class="progress-percent" id="lacakProgressText">60%</span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" id="lacakProgressBar" style="width: 60%;"></div>
                </div>

                <!-- Timeline Status -->
                <div class="tracking-timeline">
                    <!-- Step 1 -->
                    <div class="timeline-item">
                        <div class="timeline-icon-col">
                            <div class="timeline-circle">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#D81B60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <polyline points="9 15 11 17 15 13"></polyline>
                                </svg>
                            </div>
                            <div class="timeline-line"></div>
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-title-row">
                                <h5>Pesanan Dikonfirmasi</h5>
                                <span class="timeline-time lacak-step-time">-</span>
                            </div>
                            <p>Pesanan dan pembayaran telah dikonfirmasi.</p>
                        </div>
                        <span class="status-badge badge-success">Selesai</span>
                    </div>

                    <!-- Step 2 -->
                    <div class="timeline-item">
                        <div class="timeline-icon-col">
                            <div class="timeline-circle">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#D81B60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M12 2a4 4 0 0 1 4 4c0 1.5-.8 2.8-2 3.5 1.2.7 2 2 2 3.5a4 4 0 0 1-8 0c0-1.5.8-2.8 2-3.5-1.2-.7-2-2-2-3.5a4 4 0 0 1 4-4z"></path>
                                </svg>
                            </div>
                            <div class="timeline-line"></div>
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-title-row">
                                <h5>Bunga Sedang Dirangkai</h5>
                                <span class="timeline-time lacak-step-time">-</span>
                            </div>
                            <p>Florist sedang merangkai buket pesananmu.</p>
                        </div>
                        <span class="status-badge badge-warning" id="lacakStep2Badge">Saat ini</span>
                    </div>

                    <!-- Step 3 -->
                    <div class="timeline-item">
                        <div class="timeline-icon-col">
                            <div class="timeline-circle">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#D81B60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="3" width="15" height="13"></rect>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                </svg>
                            </div>
                            <div class="timeline-line"></div>
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-title-row">
                                <h5>Siap Diambil / Dikirim</h5>
                            </div>
                            <p>Buket siap diserahkan kepada pembeli.</p>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="timeline-item">
                        <div class="timeline-icon-col">
                            <div class="timeline-circle">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#D81B60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                            </div>
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-title-row">
                                <h5>Pesanan Selesai</h5>
                            </div>
                            <p>Buket telah diterima oleh pembeli</p>
                        </div>
                    </div>
                </div>

                <!-- Box Estimasi Selesai -->
                <div class="estimation-banner">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#D81B60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <div>
                        <strong>Estimasi selesai</strong>
                        <span>Hari ini, 15:00 - 16:00 WIB</span>
                    </div>
                </div>

                <div class="modal-footer-actions">
                    <button type="button" class="btn-outline-pink" id="btnSwitchToDetail">Lihat Detail Transaksi</button>
                    <a href="https://wa.me/6281234567890" target="_blank" class="btn-solid-pink" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Chat Penjual</a>
                </div>
            </div>
        </div>
    </div>
    <!-- ================= MODAL 2: DETAIL TRANSAKSI ================= -->
    <div class="modal-overlay" id="modalDetail">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Detail Transaksi</h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>

            <div class="modal-body">
                <span class="status-badge badge-success" id="detailStatusBadge">Pesanan Selesai</span>

                <div class="modal-meta-list">
                    <div class="modal-meta-row">
                        <span class="meta-label">No Pesanan</span>
                        <span class="meta-value" id="detailNoPesanan">-</span>
                    </div>
                    <div class="modal-meta-row">
                        <span class="meta-label">Tanggal pembelian</span>
                        <span class="meta-value" id="detailTglBeli">-</span>
                    </div>
                </div>

                <hr class="modal-divider">

                <h4 class="modal-section-title">Detail produk</h4>
                <div id="detailProductList"></div>

                <hr class="modal-divider">

                <h4 class="modal-section-title">Info pengiriman</h4>
                <div class="shipping-grid">
                    <span class="ship-label">Penerima</span>
                    <span class="ship-colon">:</span>
                    <span class="ship-val" id="detailRecipientName">-</span>

                    <span class="ship-label">Kurir</span>
                    <span class="ship-colon">:</span>
                    <span class="ship-val" id="detailCourier">-</span>

                    <span class="ship-label">No Resi</span>
                    <span class="ship-colon">:</span>
                    <span class="ship-val" id="detailTrackingNo">-</span>

                    <span class="ship-label">Alamat</span>
                    <span class="ship-colon">:</span>
                    <div class="ship-val" id="detailAddress">-</div>
                </div>

                <hr class="modal-divider">

                <h4 class="modal-section-title">Rincian pembayaran</h4>
                <div class="payment-rows">
                    <div class="payment-row">
                        <strong>Metode pembayaran</strong>
                        <span id="detailPaymentMethod">-</span>
                    </div>
                    <div class="payment-row">
                        <span>Subtotal harga produk</span>
                        <span id="detailSubtotal">-</span>
                    </div>
                    <div class="payment-row" id="detailGiftRow" style="display:none;">
                        <span>Kartu ucapan</span>
                        <span id="detailGiftCard">-</span>
                    </div>
                    <div class="payment-row">
                        <span>Ongkos kirim</span>
                        <span id="detailShippingCost">-</span>
                    </div>
                    <div class="payment-row total">
                        <strong>Total belanja</strong>
                        <strong id="detailTotal">-</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= MODAL 3: TAMBAH / UBAH ALAMAT ================= -->
    <div class="modal-overlay" id="modalAlamat">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalAlamatTitle">Tambah Alamat Baru</h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>

            <div class="modal-body">
                <form id="formAlamat" class="address-form" method="POST" action="{{ route('address.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="formAlamatMethod" value="POST">

                    <div class="form-group">
                        <label for="alamatLabel">Label Alamat & Nama Penerima</label>
                        <input type="text" name="label" id="alamatLabel" class="form-control" placeholder="Contoh: Rumah / Kantor" required>
                    </div>
                    <div class="form-group">
                        <label for="alamatPhone">Nomor HP</label>
                        <input type="tel" name="phone" id="alamatPhone" class="form-control" placeholder="Contoh: 6283146998877" required>
                    </div>
                    <div class="form-group">
                        <label for="alamatDetail">Alamat Lengkap</label>
                        <textarea name="address" id="alamatDetail" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_primary" value="1" id="alamatUtama">
                        <label for="alamatUtama">Jadikan sebagai alamat utama</label>
                    </div>
                    <div class="modal-footer-actions">
                        <button type="button" class="btn-outline-pink" data-close-modal>Batal</button>
                        <button type="submit" class="btn-solid-pink">Simpan Alamat</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('modalAlamat');
            const title = document.getElementById('modalAlamatTitle');
            const form = document.getElementById('formAlamat');
            const methodInput = document.getElementById('formAlamatMethod');
            const addressList = document.getElementById('addressList');

            const tab = new URLSearchParams(window.location.search).get('tab');
            if (tab) {
                const btn = document.querySelector(`.tab-btn[data-tab="${tab}"]`);
                if (btn) btn.click();
            }
            
            if (!modal || !form) return;

            const storeUrl = "{{ route('address.store') }}";
            const updateBase = "{{ url('/profile/alamat') }}";

            function openModal(mode, card = null) {
                form.reset();
                if (mode === 'edit' && card) {
                    title.textContent = 'Ubah Alamat';
                    document.getElementById('alamatLabel').value = card.dataset.label || '';
                    document.getElementById('alamatPhone').value = card.dataset.phone || '';
                    document.getElementById('alamatDetail').value = card.dataset.detail || '';
                    document.getElementById('alamatUtama').checked = card.dataset.utama === 'true';
                    form.action = `${updateBase}/${card.dataset.id}`;
                    methodInput.value = 'PUT';
                } else {
                    title.textContent = 'Tambah Alamat Baru';
                    form.action = storeUrl;
                    methodInput.value = 'POST';
                    document.getElementById('alamatUtama').checked =
                        addressList && addressList.querySelectorAll('.address-card').length === 0;
                }
                modal.classList.add('show');
            }

            document.getElementById('btnAddAddress')?.addEventListener('click', () => openModal('add'));
            addressList?.addEventListener('click', (e) => {
                const editBtn = e.target.closest('.btn-edit-address');
                if (editBtn) { e.preventDefault(); openModal('edit', editBtn.closest('.address-card')); }
            });
        });
    </script>

    @include('footer')

</body>
</html>
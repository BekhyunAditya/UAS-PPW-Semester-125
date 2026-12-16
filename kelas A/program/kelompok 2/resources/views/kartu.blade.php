<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tulis Kartu Ucapan - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/kartu.css',
        'resources/js/global.js',
        'resources/js/kartu.js'
    ])
</head>
<body>
    @include('navbarafter')

    <main class="card-page">

        @php
            // Data dummy template kartu, nanti diganti data asli dari backend
            $cardTemplates = [
                ['name' => 'Lilac Lembut', 'bg' => '#EFE7FC', 'text' => '#000000'],
                ['name' => 'Musim Semi', 'bg' => '#FBD9E7', 'text' => '#000000'],
                ['name' => 'Hutan', 'bg' => '#0B8457', 'text' => '#FFFFFF'],
                ['name' => 'Cahaya Matahari', 'bg' => '#FFB020', 'text' => '#000000'],
            ];
        @endphp

        <div class="page-heading">
            <h1 class="page-title">TULIS KARTU UCAPANMU</h1>
            <p class="page-subtitle">Pilih desain untuk kartu ucapanmu dan tuliskan!</p>
        </div>

        <div class="card-layout">

            <div class="card-steps">

                <section class="step-card">
                    <div class="step-header">
                        <span class="step-number">1</span>
                        <h2 class="step-title">PILIH DESAIN</h2>
                    </div>

                    <div class="template-list">
                        @foreach ($cardTemplates as $template)
                            <button type="button"
                                    class="template-option {{ $loop->first ? 'selected' : '' }}"
                                    data-name="{{ $template['name'] }}"
                                    data-bg="{{ $template['bg'] }}"
                                    data-text="{{ $template['text'] }}">
                                <span class="template-swatch" style="background-color: {{ $template['bg'] }};"></span>
                                <span class="template-name">{{ $template['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>

                {{-- Langkah 2: Tulis pesan --}}
                <section class="step-card">
                    <div class="step-header">
                        <span class="step-number">2</span>
                        <h2 class="step-title">TULIS PESAN</h2>
                    </div>

                    <div class="field">
                        <label for="card-to">Penerima</label>
                        <input type="text" id="card-to" class="text-input" placeholder="Untuk kesayanganku,">
                    </div>

                    <div class="message-block">
                        <div class="field">
                            <label for="card-message">Pesan</label>
                            <textarea id="card-message" class="text-input message-input" maxlength="200" placeholder="Tulis secara singkat dan hangat"></textarea>
                        </div>
                        <div class="message-meta">
                            <span>Pesan maksimal 200 karakter</span>
                            <span class="char-count">0/200</span>
                        </div>
                        <p class="field-error message-error is-hidden">Pesan belum diisi.</p>
                    </div>

                    <div class="field">
                        <label for="card-from">Pengirim</label>
                        <input type="text" id="card-from" class="text-input" placeholder="Dengan hangat, [namamu]">
                    </div>
                </section>

            </div>

            {{-- Pratinjau kartu --}}
            <div class="preview-card">
                <h2 class="preview-title">PRATINJAU</h2>
                <hr class="preview-divider">

                <div class="card-preview">
                    <p class="card-preview-to is-placeholder">To my beloved,</p>
                    <p class="card-preview-message is-placeholder">Keep it short, warm, and card-size</p>
                    <p class="card-preview-from is-placeholder">With hugs,</p>
                </div>

                <div class="preview-fee">
                    <span class="preview-fee-label">Biaya Kartu</span>
                    <span class="preview-fee-value">Rp.5.000</span>
                </div>

                <p class="field-error save-error is-hidden"></p>

                <p class='caption'>Kartu akan dicetak ukuran A6 dan diselipkan pada buket</p>
                <button type="button" class="primary-button save-card-button">Simpan Kartu</button>
                <a href="/keranjang" class="ghost-button cancel-card-link">Batal</a>
            </div>
        </div>
    </main>

    @include('footer')

</body>
</html>
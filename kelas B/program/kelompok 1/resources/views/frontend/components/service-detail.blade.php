<main>
    <div class="wadah">
        @include('frontend.components.breadcrumb', [
            'links' => [
                ['label' => 'Beranda', 'url' => 'index.html'],
                ['label' => 'Layanan Kampus', 'url' => 'layananKampus.html'],
            ],
            'current' => $title,
        ])
        <h1 class="page-title">{{ $title }}</h1>
        <p class="page-description">{{ $description }}</p>
    </div>

    <div class="service-details">
        <div class="kiri-akademik">
            <img class="{{ $imageClass }}" src="{{ asset('assets/images/' . $image) }}" alt="">
        </div>
        <div class="kanan-akademik">
            @foreach ($fields as $field)
                <div class="{{ $field['class'] }}">
                    <p class="service-label">{{ $field['label'] }}</p>
                    <p class="service-value">{{ $field['value'] }}</p>
                </div>
            @endforeach
            <div class="isi-kanan-akademik-persyaratan">
                <h3 class="service-requirements-title">Persyaratan / Petunjuk</h3>
                @foreach ($requirements as $requirement)
                    <p class="service-requirement">- {{ $requirement }}</p>
                @endforeach
            </div>
            <div class="service-back-action">
                <a class="service-back-link" href="layananKampus.html">Kembali Ke Layanan</a>
            </div>
        </div>
    </div>
</main>

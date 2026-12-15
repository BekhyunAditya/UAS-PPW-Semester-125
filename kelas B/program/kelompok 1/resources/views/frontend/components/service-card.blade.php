<a href="{{ $href }}" class="layanan">
    <div class="layanan-gambar">
        <img class="{{ $imageClass }}" src="{{ asset('assets/images/' . $image) }}" alt="">
    </div>
    <div class="service-card-category">
        <i class="fa-solid fa-book-open"></i>
        <p class="service-value">{{ $category }}</p>
    </div>
    <div class="service-card-content">
        <h3 class="service-card-title">{{ $title }}</h3>
        <p class="service-label">{{ $description }}</p>
    </div>
    <div class="service-card-location">
        <i class="fas fa-map-marker-alt"></i>
        <p class="service-label">{{ $location }}</p>
    </div>
    <p class="service-card-cta">Klik untuk lihat detail layanan!</p>
</a>

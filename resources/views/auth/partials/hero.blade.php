<!-- Kolom Kanan: Gambar Hero & Testimoni Bergantian (2 kartu per 6 detik) -->
<section class="auth-right">
    <div class="auth-hero anim-kanan delay-3">
        <div class="testimonial-slider">

            <!-- Slide 1: Dayat & Reynaldo -->
            <div class="testimonial-slide active">
                <div class="testimonial-card">
                    <div class="testimonial-avatar">DY</div>
                    <div>
                        <div class="testimonial-name">Dayat</div>
                        <div class="testimonial-handle">@dayat</div>
                        <p class="testimonial-text">
                            Jadwal tugas jadi rapi otomatis, nggak pernah kewalahan lagi pas deadline numpuk.
                        </p>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div class="testimonial-avatar">RY</div>
                    <div>
                        <div class="testimonial-name">Reynaldo</div>
                        <div class="testimonial-handle">@reynaldo</div>
                        <p class="testimonial-text">
                            Tampilannya bersih dan gampang dipakai buat mantau progres tugas tiap hari.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Slide 2: Justin & Nabil -->
            <div class="testimonial-slide">
                <div class="testimonial-card">
                    <div class="testimonial-avatar">JM</div>
                    <div>
                        <div class="testimonial-name">Justin</div>
                        <div class="testimonial-handle">@justin</div>
                        <p class="testimonial-text">
                            Atur waktu luang mingguan jadi simpel, sisa waktu belajar kepakai lebih maksimal.
                        </p>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div class="testimonial-avatar">NR</div>
                    <div>
                        <div class="testimonial-name">Nabil</div>
                        <div class="testimonial-handle">@nabil</div>
                        <p class="testimonial-text">
                            Prioritas tugas langsung kelihatan jelas, jadi tahu mana yang harus dikerjain duluan.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Slide 3: Calvin & Fathi -->
            <div class="testimonial-slide">
                <div class="testimonial-card">
                    <div class="testimonial-avatar">JC</div>
                    <div>
                        <div class="testimonial-name">Calvin</div>
                        <div class="testimonial-handle">@calvin</div>
                        <p class="testimonial-text">
                            Sesi Pomodoro-nya bikin fokus ngerjain tugas jauh lebih konsisten tanpa distraksi.
                        </p>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div class="testimonial-avatar">FF</div>
                    <div>
                        <div class="testimonial-name">Fathi</div>
                        <div class="testimonial-handle">@fathi</div>
                        <p class="testimonial-text">
                            Cocok banget buat mahasiswa yang mau kuliah, proyek, dan istirahat tetap seimbang.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Indikator titik di bawah kartu -->
            <div class="testimonial-dots">
                <button type="button" class="testimonial-dot active" onclick="pilihSlide(0)" aria-label="Slide 1"></button>
                <button type="button" class="testimonial-dot" onclick="pilihSlide(1)" aria-label="Slide 2"></button>
                <button type="button" class="testimonial-dot" onclick="pilihSlide(2)" aria-label="Slide 3"></button>
            </div>

        </div>
    </div>
</section>

<!-- JS sederhana: ganti slide testimoni otomatis setiap 6 detik -->
<script>
    const daftarSlide = document.querySelectorAll('.testimonial-slide');
    const daftarTitik = document.querySelectorAll('.testimonial-dot');
    let slideAktif = 0;

    function pilihSlide(index) {
        daftarSlide[slideAktif].classList.remove('active');
        daftarTitik[slideAktif].classList.remove('active');

        slideAktif = index;

        daftarSlide[slideAktif].classList.add('active');
        daftarTitik[slideAktif].classList.add('active');
    }

    setInterval(function () {
        const berikutnya = (slideAktif + 1) % daftarSlide.length;
        pilihSlide(berikutnya);
    }, 6000);
</script>

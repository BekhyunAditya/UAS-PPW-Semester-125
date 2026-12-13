FROM php:8.3-cli

# Install ekstensi PHP yang umum dipakai aplikasi MVC + MySQL/MariaDB
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    libonig-dev \
    && docker-php-ext-install pdo pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY . /app

# Pastikan folder uploads writable jika ada upload file
RUN mkdir -p /app/public/uploads && chmod -R 775 /app/public/uploads

# Railway menyuntikkan variabel PORT secara otomatis; gunakan 0.0.0.0 agar bisa diakses publik
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8080} -t public public/index.php"]
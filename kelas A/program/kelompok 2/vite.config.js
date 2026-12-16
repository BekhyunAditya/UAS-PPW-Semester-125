import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 
                'resources/js/app.js', 
                'resources/css/global.css',
                'resources/js/global.js',
                'resources/css/beranda.css',
                'resources/js/beranda.js',
                'resources/css/auth.css',
                'resources/js/auth.js',
                'resources/css/katalog.css',
                'resources/js/katalog.js',
                'resources/css/keranjang.css',
                'resources/js/keranjang.js',
                // 'resources/css/pemesanan.css',
                // 'resources/js/pemesanan.js',
                'resources/css/404.css',
                'resources/css/profile.css',
                'resources/js/profile.js',
                'resources/css/custom-buket.css',
                'resources/js/custom-buket.js',
                'resources/css/pembayaran.css',
                // 'resources/js/pembayaran.js',
                'resources/css/kartu.css',
                'resources/js/kartu.js',
                'resources/css/admin.css',
                'resources/css/admin-dashboard.css',
                'resources/css/admin-catalog.css',
                'resources/css/admin-inventory.css',
                'resources/js/admin-inventory.js',
                'resources/css/admin-pricing.css',
                'resources/js/admin-pricing.js',
                'resources/css/admin-orders.css',
                'resources/js/admin-orders.js',
                'resources/css/admin-statistics.css',
                'resources/js/admin-statistics.js',
                'resources/css/s&k.css',
                'resources/css/bantuan-pengiriman.css',
                'resources/css/carapembayaran.css'
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

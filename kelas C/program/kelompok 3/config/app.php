<?php
/**
 * config/app.php — pengaturan aplikasi (buku pengaturan kantor).
 *
 * Nilai khusus komputer Anda (mis. Client ID Google sendiri) taruh di config/app.local.php
 * (tidak ikut Git). Isinya sama-sama `return [...]` dan akan menimpa nilai di sini.
 */
return [
    'nama'  => 'Kleanly',
    'debug' => true,   // true saat pengembangan, false saat dipublikasikan

    // Nomor WhatsApp admin untuk konfirmasi bukti pembayaran (format internasional tanpa +, misal 6281234567890).
    'whatsapp_admin' => '6281234567890',

    // Client ID Google (bukan rahasia, tapi harus mengizinkan origin http://localhost:8000
    // di Google Cloud Console > Credentials > Authorized JavaScript origins).
    'google_client_id' => '552112663707-c5r68gmiev8ec2i84u8bmq3t3sfv00lj.apps.googleusercontent.com',

    // Endpoint verifikasi token Google. Ubah hanya untuk pengujian dengan server tiruan.
    'google_tokeninfo_url' => 'https://oauth2.googleapis.com/tokeninfo',
    'google_userinfo_url'  => 'https://openidconnect.googleapis.com/v1/userinfo',
];

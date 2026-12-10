<?php
namespace App\Core;

/**
 * GoogleAuth — memeriksa access token Google DI SERVER.
 *
 * Browser hanya mengirim access token. Server yang memastikan token itu:
 *   1. benar-benar dikeluarkan Google dan belum kedaluwarsa (tokeninfo),
 *   2. dibuat untuk aplikasi ini (aud/azp sama dengan Client ID kita),
 *   3. milik akun dengan email yang sudah diverifikasi Google (userinfo).
 * Data nama/email diambil dari Google, bukan dari kiriman browser.
 */
class GoogleAuth
{
    /**
     * @return array{google_id:string,email:string,nama:string}|null  null = token tidak valid
     * @throws \RuntimeException jika Google tidak bisa dihubungi (jaringan, SSL, dll.)
     */
    public static function verifikasi(string $accessToken, string $clientId): ?array
    {
        if ($accessToken === '' || $clientId === '' || strlen($accessToken) > 4096) {
            return null;
        }

        $urlInfo = (string) config('google_tokeninfo_url', 'https://oauth2.googleapis.com/tokeninfo');
        $urlUser = (string) config('google_userinfo_url', 'https://openidconnect.googleapis.com/v1/userinfo');

        $info = self::ambilJson($urlInfo . '?access_token=' . rawurlencode($accessToken));
        if ($info === null) {
            return null;
        }

        // Token harus dibuat untuk aplikasi kita, bukan aplikasi lain
        $aud = (string) ($info['aud'] ?? $info['azp'] ?? '');
        if ($aud === '' || !hash_equals($clientId, $aud)) {
            return null;
        }
        if ((int) ($info['expires_in'] ?? 0) <= 0) {
            return null;
        }

        $profil = self::ambilJson($urlUser, $accessToken);
        if ($profil === null) {
            return null;
        }

        $sub      = (string) ($profil['sub'] ?? '');
        $email    = strtolower(trim((string) ($profil['email'] ?? '')));
        $verified = filter_var($profil['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($sub === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$verified) {
            return null;
        }
        if (isset($info['sub']) && (string) $info['sub'] !== $sub) {
            return null;
        }

        $nama = trim((string) ($profil['name'] ?? ''));
        if ($nama === '') {
            $nama = explode('@', $email)[0];
        }

        return ['google_id' => $sub, 'email' => $email, 'nama' => mb_substr($nama, 0, 100)];
    }

    /** GET JSON. null = Google menolak token (4xx / error). Exception = tidak bisa terhubung. */
    private static function ambilJson(string $url, ?string $bearer = null): ?array
    {
        $header = ['Accept: application/json'];
        if ($bearer !== null) {
            $header[] = 'Authorization: Bearer ' . $bearer;
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $header,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            $isi = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if ($isi === false) {
                throw new \RuntimeException('Gagal menghubungi Google: ' . $err);
            }
        } else {
            $ctx = stream_context_create(['http' => [
                'method' => 'GET', 'header' => implode("\r\n", $header),
                'timeout' => 8, 'ignore_errors' => true,
            ]]);
            $isi = @file_get_contents($url, false, $ctx);
            if ($isi === false) {
                throw new \RuntimeException('Gagal menghubungi Google (aktifkan ekstensi openssl atau curl di php.ini)');
            }
        }

        $data = json_decode((string) $isi, true);
        if (!is_array($data) || isset($data['error']) || isset($data['error_description'])) {
            return null;
        }
        return $data;
    }
}

<?php
class ApiController
{
    private $auth;
    private $laporan;
    public function __construct($auth, $laporan) { $this->auth = $auth; $this->laporan = $laporan; }

    public static function json($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function body()
    {
        $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($type === 'application/json') {
            $body = json_decode(file_get_contents('php://input'));
            if (json_last_error() !== JSON_ERROR_NONE || !is_object($body)) { throw new RuntimeException('Body harus berupa object JSON yang valid.', 400); }
            return get_object_vars($body);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($type, ['multipart/form-data', 'application/x-www-form-urlencoded'], true)) { return $_POST; }
        throw new RuntimeException('Gunakan application/json atau POST multipart/form-data.', 415);
    }

    public function run($path)
    {
        $method = $_SERVER['REQUEST_METHOD'];
        if ($path === 'csrf') {
            requireMethod(['GET']);
            self::json(['data' => ['csrf_token' => csrfToken()]]);
        }
        if ($path === 'login' || $path === 'register') {
            requireMethod(['POST']);
            checkCsrf();
            $data = $this->body();
            if ($path === 'register') { self::json(['message' => 'Akun warga berhasil dibuat.', 'data' => ['id_user' => $this->auth->register($data)]], 201); }
            $user = $this->auth->login($data);
            self::json(['data' => $user, 'csrf_token' => csrfToken()]);
        }
        if ($path === 'logout') {
            requireMethod(['POST']);
            checkCsrf();
            $this->auth->logout();
            self::json(['message' => 'Logout berhasil.']);
        }
        $user = $this->auth->user();
        if ($path === 'me') {
            requireMethod(['GET', 'PATCH', 'POST']);
            if ($method === 'GET') { self::json(['data' => $user]); }
            checkCsrf();
            $this->auth->profile($user, $this->body());
            self::json(['message' => 'Profil berhasil diperbarui.', 'data' => $this->auth->user()]);
        }
        if ($path === 'kategori') { requireMethod(['GET']); self::json(['data' => $this->laporan->kategori()]); }
        if ($path === 'laporan') {
            requireMethod(['GET', 'POST']);
            if ($method === 'GET') { self::json(['data' => $this->laporan->daftar($user)]); }
            checkCsrf();
            $id = $this->laporan->create($user, $this->body(), $_FILES);
            header('Location: index.php?path=laporan/' . $id);
            self::json(['message' => 'Laporan berhasil dibuat.', 'data' => $this->laporan->detail($id, $user)], 201);
        }
        if (preg_match('#^laporan/([0-9]+)/status$#', $path, $match)) {
            requireMethod(['PATCH']);
            checkCsrf();
            self::json(['message' => 'Status diperbarui.', 'data' => $this->laporan->updateStatus($match[1], $user, $this->body())]);
        }
        if (preg_match('#^laporan/([0-9]+)$#', $path, $match)) {
            requireMethod(['GET', 'DELETE']);
            if ($method === 'DELETE') {
                checkCsrf();
                $this->laporan->delete($match[1], $user);
                self::json(['message' => 'Laporan berhasil dihapus.']);
            }
            $data = $this->laporan->detail($match[1], $user);
            foreach ($data['foto'] as &$foto) { $foto['url'] = 'index.php?page=foto&id=' . $data['id_laporan'] . '&foto=' . $foto['id_foto']; }
            unset($foto);
            self::json(['data' => $data]);
        }
        throw new RuntimeException('Endpoint tidak ditemukan.', 404);
    }
}

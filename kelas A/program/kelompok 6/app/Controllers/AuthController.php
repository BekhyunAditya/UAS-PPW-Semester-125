<?php
class AuthController
{
    private $model;
    public function __construct($model) { $this->model = $model; }

    public function register($data)
    {
        $data = validateUser($data);
        try {
            // Peran dari request sengaja tidak digunakan.
            return $this->model->create($data, 'warga');
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') { throw new RuntimeException('Username atau email sudah digunakan.', 409); }
            throw $error;
        }
    }

    public function login($data)
    {
        $login = inputText($data, 'login');
        $password = $data['password'] ?? '';
        $role = inputText($data, 'role');
        if ($login === '' || !is_string($password) || $password === '' || strlen($password) > 72) { throw new RuntimeException('Isi username/email dan password.', 422); }
        if (!in_array($role, ['warga', 'pengurus'], true)) { throw new RuntimeException('Peran tidak valid.', 422); }
        $user = $this->model->findForLogin($login);
        if (!$user || !password_verify($password, $user['password']) || $user['role'] !== $role) { throw new RuntimeException('Akun, password, atau pilihan peran tidak sesuai.', 401); }
        session_regenerate_id(true);
        $_SESSION = ['id_user' => $user['id_user'], 'csrf' => bin2hex(random_bytes(32))];
        return $this->model->findById($user['id_user']);
    }

    public function user()
    {
        if (empty($_SESSION['id_user'])) { throw new RuntimeException('Silakan login terlebih dahulu.', 401); }
        $user = $this->model->findById($_SESSION['id_user']);
        if (!$user) { unset($_SESSION['id_user']); throw new RuntimeException('Akun tidak ditemukan. Silakan login kembali.', 401); }
        return $user;
    }

    public function profile($user, $data)
    {
        $data = validateUser($data, false);
        try { $this->model->update($user['id_user'], $data); }
        catch (PDOException $error) {
            if ($error->getCode() === '23000') { throw new RuntimeException('Username atau email sudah digunakan.', 409); }
            throw $error;
        }
    }

    public function logout()
    {
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $params['path'], 'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }
}

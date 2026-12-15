<?php
class ApiController extends Controller
{
    private function kirim(int $kode, string $pesan, $data = null, array $tambahan = []): void
    {
        http_response_code($kode);
        header('Content-Type: application/json; charset=utf-8');

        $isi = ['status' => $kode < 400 ? 'success' : 'error', 'message' => $pesan];
        if ($data !== null) {
            $isi['data'] = $data;
        }
        echo json_encode($isi + $tambahan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    private function aman(callable $isi): void
    {
        ini_set('display_errors', '0');
        try {
            $isi();
        } catch (Throwable $e) {
            $this->kirim(500, 'Terjadi kesalahan pada server. Periksa koneksi database.');
        }
    }

    private function body(): array
    {
        $mentah = (string) file_get_contents('php://input');
        if (trim($mentah) !== '') {
            $json = json_decode($mentah, true);
            if (is_array($json)) {
                return $json;
            }
            if (!empty($_POST)) {
                return $_POST;
            }
            $this->kirim(400, 'Body request harus berupa JSON yang valid.');
        }
        return $_POST;
    }

    private function wajibLoginApi(): void
    {
        if (pengguna() === null) {
            $this->kirim(401, 'Silakan login terlebih dahulu (POST /api/login).');
        }
    }

    private function bentukMenu(array $m): array
    {
        return [
            'id'        => $m['id'],
            'nama'      => $m['nama'],
            'kategori'  => $m['kategori'],
            'harga'     => $m['harga'],
            'tersedia'  => $m['tersedia'],
            'deskripsi' => $m['deskripsi'],
            'foto'      => MenuModel::foto($m),
        ];
    }

    public function daftarMenu(): void
    {
        $this->aman(function () {
            $menu = MenuModel::semua();
            $kategori = trim((string) ($_GET['kategori'] ?? ''));
            if ($kategori !== '') {
                $menu = array_values(array_filter($menu, fn($m) => strcasecmp($m['kategori'], $kategori) === 0));
            }
            $this->kirim(200, 'Daftar menu.', array_map([$this, 'bentukMenu'], $menu));
        });
    }

    public function detailMenu(string $id): void
    {
        $this->aman(function () use ($id) {
            $menu = MenuModel::cari($id);
            if ($menu === null) {
                $this->kirim(404, "Menu dengan id '$id' tidak ditemukan.");
            }
            $this->kirim(200, 'Detail menu.', $this->bentukMenu($menu));
        });
    }

    public function register(): void
    {
        $this->aman(function () {
            $b     = $this->body();
            $nama  = trim((string) ($b['nama'] ?? ''));
            $nim   = trim((string) ($b['nim'] ?? ''));
            $email = strtolower(trim((string) ($b['email'] ?? '')));
            $pw    = (string) ($b['password'] ?? '');

            $errors = [];
            if ($nama === '' || mb_strlen($nama) > 100) {
                $errors['nama'] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
            }
            if (!preg_match('/^\d{6,20}$/', $nim)) {
                $errors['nim'] = 'NIM harus berupa angka (6-20 digit).';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
                $errors['email'] = 'Format email tidak valid.';
            }
            if (strlen($pw) < 8) {
                $errors['password'] = 'Kata sandi minimal 8 karakter.';
            }
            if ($errors) {
                $this->kirim(400, 'Data tidak valid.', null, ['errors' => $errors]);
            }

            if (UserModel::cariByNim($nim)) {
                $errors['nim'] = 'NIM ini sudah terdaftar.';
            }
            if (UserModel::cariByEmail($email)) {
                $errors['email'] = 'Email ini sudah terdaftar.';
            }
            if ($errors) {
                $this->kirim(409, 'Akun sudah terdaftar.', null, ['errors' => $errors]);
            }

            $id = UserModel::buat($nama, $nim, $email, $pw);
            $this->kirim(201, 'Akun berhasil dibuat.', [
                'user_id' => $id, 'nama' => $nama, 'nim' => $nim, 'email' => $email,
            ]);
        });
    }

    public function login(): void
    {
        $this->aman(function () {
            $b         = $this->body();
            $identitas = trim((string) ($b['identitas'] ?? ''));
            $pw        = (string) ($b['password'] ?? '');

            if ($identitas === '' || $pw === '') {
                $this->kirim(400, 'identitas dan password wajib diisi.');
            }
            $user = UserModel::cariByIdentitas($identitas);
            if ($user === null || !password_verify($pw, $user['password'])) {
                $this->kirim(401, 'NIM/email atau kata sandi salah.');
            }

            session_regenerate_id(true);
            $_SESSION['pengguna'] = ['user_id' => $user['user_id'], 'nama' => $user['full_name']];
            $this->kirim(200, 'Login berhasil.', ['user_id' => $user['user_id'], 'nama' => $user['full_name']]);
        });
    }

    public function logout(): void
    {
        $this->aman(function () {
            unset($_SESSION['pengguna'], $_SESSION['keranjang']);
            $this->kirim(200, 'Logout berhasil.');
        });
    }

    public function daftarPesanan(): void
    {
        $this->aman(function () {
            $this->wajibLoginApi();
            $status = strtolower(trim((string) ($_GET['status'] ?? '')));
            if ($status === 'aktif') {
                $daftar = PesananModel::aktif();
            } elseif ($status === 'riwayat') {
                $daftar = PesananModel::riwayat();
            } elseif ($status === '') {
                $daftar = array_merge(PesananModel::aktif(), PesananModel::riwayat());
            } else {
                $this->kirim(400, "Nilai status harus 'aktif' atau 'riwayat'.");
            }
            $this->kirim(200, 'Daftar pesanan.', $daftar);
        });
    }

    public function buatPesanan(): void
    {
        $this->aman(function () {
            $this->wajibLoginApi();
            $b     = $this->body();
            $items = $b['items'] ?? null;

            if (!is_array($items) || count($items) === 0) {
                $this->kirim(400, 'Data tidak valid.', null, [
                    'errors' => ['items' => 'items wajib berupa daftar yang berisi minimal satu menu.'],
                ]);
            }

            $errors = [];
            $jumlah = [];
            foreach (array_values($items) as $i => $it) {
                $id = is_array($it) ? trim((string) ($it['menu_id'] ?? '')) : '';
                $n  = is_array($it) ? ($it['jumlah'] ?? null) : null;

                if ($id === '' || !is_int($n) || $n < 1 || $n > 20) {
                    $errors["items[$i]"] = 'Isi menu_id dan jumlah (angka bulat 1-20).';
                    continue;
                }
                $menu = MenuModel::cari($id);
                if ($menu === null) {
                    $errors["items[$i]"] = "Menu '$id' tidak ditemukan.";
                } elseif (!$menu['tersedia']) {
                    $errors["items[$i]"] = "Menu '$id' sedang tidak tersedia.";
                } else {
                    $jumlah[$id] = min(20, ($jumlah[$id] ?? 0) + $n);
                }
            }
            if ($errors) {
                $this->kirim(400, 'Data tidak valid.', null, ['errors' => $errors]);
            }

            $kode = PesananModel::buat($jumlah);
            if ($kode === null) {
                $this->kirim(500, 'Pesanan gagal dibuat.');
            }
            $this->kirim(201, 'Pesanan berhasil dibuat.', PesananModel::cari($kode));
        });
    }

    public function ubahStatusPesanan(string $kode): void
    {
        $this->aman(function () use ($kode) {
            $this->wajibLoginApi();
            $b      = $this->body();
            $status = strtolower(trim((string) ($b['status'] ?? '')));

            $peta = ['selesai' => PesananModel::SELESAI, 'batal' => PesananModel::DIBATALKAN];
            if (!isset($peta[$status])) {
                $this->kirim(400, 'Data tidak valid.', null, [
                    'errors' => ['status' => "status harus 'selesai' atau 'batal'."],
                ]);
            }

            $pesanan = PesananModel::cari($kode);
            if ($pesanan === null) {
                $this->kirim(404, "Pesanan '$kode' tidak ditemukan.");
            }
            if ($pesanan['status'] !== PesananModel::DIPESAN) {
                $this->kirim(409, 'Pesanan sudah ' . strtolower($pesanan['status']) . ' dan tidak dapat diubah.');
            }

            PesananModel::ubahStatus($kode, $peta[$status]);
            $this->kirim(200, 'Status pesanan diperbarui.', PesananModel::cari($kode));
        });
    }
}

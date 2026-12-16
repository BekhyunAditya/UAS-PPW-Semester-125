<?php
class LaporanController
{
    private $model;
    private $uploadDir;

    public function __construct($model)
    {
        $this->model = $model;
        $this->uploadDir = __DIR__ . '/../../storage/uploads/';
    }

    public function daftar($user) { return $this->model->daftar($user); }
    public function kategori() { return $this->model->kategori(); }

    public function detail($id, $user)
    {
        $laporan = $this->model->detail(positiveId($id), $user);
        if (!$laporan) { throw new RuntimeException('Laporan tidak ditemukan.', 404); }
        return $laporan;
    }

    public function create($user, $data, $files)
    {
        requireRole($user, 'warga');
        $clean = [];
        foreach (['judul' => 150, 'lokasi' => 255, 'keterangan' => 10000] as $key => $max) {
            $clean[$key] = inputText($data, $key);
            if ($clean[$key] === '' || mb_strlen($clean[$key]) > $max) { throw new RuntimeException($key . ' wajib diisi, maksimal ' . $max . ' karakter.', 422); }
        }
        $clean['id_kategori'] = positiveId($data['id_kategori'] ?? '');
        if (!$this->model->kategoriAda($clean['id_kategori'])) { throw new RuntimeException('Kategori tidak ditemukan.', 422); }
        $clean['tanggal_kejadian'] = inputText($data, 'tanggal_kejadian');
        $date = DateTime::createFromFormat('!Y-m-d', $clean['tanggal_kejadian']);
        if (!$date || $date->format('Y-m-d') !== $clean['tanggal_kejadian'] || $clean['tanggal_kejadian'] < '1000-01-01' || $clean['tanggal_kejadian'] > date('Y-m-d')) { throw new RuntimeException('Tanggal kejadian tidak valid atau melebihi hari ini.', 422); }
        $foto = $this->upload($files);
        try { return $this->model->create($user['id_user'], $clean, $foto); }
        catch (Throwable $error) { $this->hapusFile($foto); throw $error; }
    }

    private function upload($files)
    {
        if (!$files) { return []; }
        if (array_diff(array_keys($files), ['foto'])) { throw new RuntimeException('Gunakan field foto[] untuk unggahan.', 422); }
        $file = $files['foto'] ?? [];
        foreach (['name', 'tmp_name', 'error', 'size'] as $key) {
            if (!isset($file[$key]) || !is_array($file[$key])) { throw new RuntimeException('Format foto harus berupa foto[].', 422); }
        }
        if (count($file['name']) > 3) { throw new RuntimeException('Maksimal 3 foto per laporan.', 422); }
        $ready = [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($file['name'] as $index => $name) {
            $error = $file['error'][$index] ?? -1;
            if ($error === UPLOAD_ERR_NO_FILE) { continue; }
            if ($error !== UPLOAD_ERR_OK) { throw new RuntimeException('Foto gagal diunggah. Periksa batas 5 MB dan konfigurasi PHP.', 422); }
            $tmp = $file['tmp_name'][$index] ?? '';
            if (!is_string($name) || !is_string($tmp) || !is_uploaded_file($tmp)) { throw new RuntimeException('Unggahan foto tidak valid.', 422); }
            if (filesize($tmp) <= 0 || filesize($tmp) > 5 * 1024 * 1024) { throw new RuntimeException('Ukuran setiap foto harus 1 byte sampai 5 MB.', 422); }
            $mime = $finfo->file($tmp);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $image = @getimagesize($tmp);
            if (!in_array($ext, ['jpg', 'jpeg', 'png'], true) || !in_array($mime, ['image/jpeg', 'image/png'], true) || !$image || $image['mime'] !== $mime || ($mime === 'image/png' && $ext !== 'png') || ($mime === 'image/jpeg' && !in_array($ext, ['jpg', 'jpeg'], true))) { throw new RuntimeException('Foto harus berupa gambar JPG atau PNG yang valid.', 422); }
            $ready[] = ['tmp' => $tmp, 'name' => bin2hex(random_bytes(16)) . ($mime === 'image/png' ? '.png' : '.jpg')];
        }
        $saved = [];
        try {
            foreach ($ready as $item) {
                if (!move_uploaded_file($item['tmp'], $this->uploadDir . $item['name'])) { throw new RuntimeException('Foto gagal disimpan. Periksa izin folder storage/uploads.', 500); }
                $saved[] = $item['name'];
            }
        } catch (Throwable $error) { $this->hapusFile($saved); throw $error; }
        return $saved;
    }

    private function hapusFile($files)
    {
        foreach ($files as $name) { if (is_file($this->uploadDir . $name)) { unlink($this->uploadDir . $name); } }
    }

    public function updateStatus($id, $user, $data)
    {
        requireRole($user, 'pengurus');
        $laporan = $this->detail($id, $user);
        $status = inputText($data, 'status');
        if (!in_array($status, statusList(), true)) { throw new RuntimeException('Status laporan tidak valid.', 422); }
        $this->model->updateStatus($laporan['id_laporan'], $status);
        return $this->detail($id, $user);
    }

    public function delete($id, $user)
    {
        requireRole($user, 'warga');
        $files = $this->model->delete(positiveId($id), $user);
        if ($files === false) { throw new RuntimeException('Laporan tidak ditemukan.', 404); }
        $this->hapusFile($files);
    }

    public function foto($id, $idFoto, $user)
    {
        $laporan = $this->detail($id, $user);
        $idFoto = positiveId($idFoto);
        foreach ($laporan['foto'] as $foto) {
            if ((int) $foto['id_foto'] !== $idFoto) { continue; }
            $name = $foto['nama_file'];
            if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $name)) { break; }
            $path = $this->uploadDir . $name;
            if (!is_file($path)) { break; }
            header('Content-Type: ' . (substr($name, -4) === '.png' ? 'image/png' : 'image/jpeg'));
            header('Content-Disposition: inline; filename="' . $name . '"');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        }
        throw new RuntimeException('Foto tidak ditemukan.', 404);
    }
}

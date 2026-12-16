<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Lapor RT - Daftar Warga</title>
    <link rel="icon" type="image/x-icon" href="xlogoweb.png">
    <link rel="stylesheet" href="regist.css">
    <link rel="stylesheet" href="backend.css">
</head>

<body>
    <table>
        <tr>
            <th class="brand">
                <img src="xlogoweb.png" alt="Logo"> Lapor RT
            </th>
            <th class="nav">
                <a href="index.php?page=login-warga" class="btn-nav">Kembali</a>
            </th>
        </tr>

        <tr>
            <td colspan="2">
                <div class="card">
                    <h2>Daftar Akun Warga</h2>
                    <p class="isi">Daftarkan diri Anda untuk mulai menyampaikan laporan dan keluhan di lingkungan RT Anda.</p>

                    <?php require __DIR__ . "/messages.php"; ?><form method="post"><?= csrfField() ?>
                        <label>Nama Lengkap <a style="color: red;">*</a></label>
                        <input type="text" placeholder="Masukkan nama lengkap Anda" name="nama_lengkap" maxlength="100" value="<?= e($old['nama_lengkap'] ?? '') ?>" required>

                        <label>Email <a style="color: red;">*</a></label>
                        <input type="email" placeholder="Masukkan email Anda" name="email" maxlength="100" value="<?= e($old['email'] ?? '') ?>" required>

                        <label>No Telepon <a style="color: red;">*</a></label>
                        <input type="tel" placeholder="Masukkan nomor telepon Anda" name="no_telepon" maxlength="15" value="<?= e($old['no_telepon'] ?? '') ?>" required>

                        <label>Username <a style="color: red;">*</a></label>
                        <input type="text" placeholder="Masukkan username Anda" name="username" maxlength="50" value="<?= e($old['username'] ?? '') ?>" required>

                        <label>Password <a style="color: red;">*</a></label>
                        <div class="pass-wrap">
                            <input name="password" minlength="8" maxlength="72" autocomplete="new-password" type="password" id="password" placeholder="Masukkan password Anda" required>
                            <button type="button" class="toggle-pass" id="togglePass">Show</button>
                        </div>

                        <button type="submit" class="btn-daftar">Daftar Sekarang</button>
                    </form>

                    <p class="bottom-text">Sudah punya akun? <a href="index.php?page=login-warga" class="login-link">Login sekarang</a></p>
                </div>
            </td>
        </tr>
    </table>

    <script>
        var passInput = document.getElementById('password');
        var toggleBtn = document.getElementById('togglePass');

        toggleBtn.addEventListener('click', function () {
            if (passInput.type === 'password') {
                passInput.type = 'text';
                toggleBtn.textContent = 'Hide';
            } else {
                passInput.type = 'password';
                toggleBtn.textContent = 'Show';
            }
        });
    </script>
</body>
</html>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor RT - Login Pengurus</title>
    <link rel="icon" type="image/x-icon" href="xlogoweb.png">
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="backend.css">
</head>

<body>
    <table>
        <tr>
            <th class="left">
                <img src="xlogoweb.png" alt="Logo"> Lapor RT
            </th>
            <th class="right"></th>
        </tr>

        <tr>
            <td class="left">
                <div class="main">
                    <div class="main-text">
                        <h1>Lapor RT</h1>
                        <h2>Aman, Nyaman, dan Terpercaya</h2>
                        <p>Ciptakan kesejahteraan yang aman, nyaman, dan terpercaya di lingkungan RT kita. Bersama kita wujudkan lingkungan yang lebih baik.</p>
                    </div>
                    <img class="main-img" src="xilustrasi.png" alt="Ilustrasi">
                </div>
            </td>

            <td class="right">
                <div class="card">
                    <div class="mini-logo">
                        <img src="xlogoweb.png" alt="Logo"> Lapor RT
                    </div>

                    <h3>Login Pengurus RT</h3>
                    <p class="subtitle">Pilih peran dan masuk untuk melanjutkan ke Lapor RT.</p>

                    <div class="tabs">
                    <a href="index.php?page=login-warga" class="tab">Warga</a>
                    <a href="index.php?page=login-pengurus" class="tab active">Pengurus RT</a>
                    </div>

                    <?php require __DIR__ . "/messages.php"; ?><form method="post"><?= csrfField() ?>
                        <label>Username atau Email</label>
                        <input name="login" value="<?= e($old['login'] ?? '') ?>" maxlength="100" autocomplete="username" type="text" placeholder="Masukkan username atau email Anda" required>

                        <label>Password</label>
                        <div class="pass-wrap">
                        <input name="password" maxlength="72" autocomplete="current-password" type="password" id="password" placeholder="Masukkan password Anda" required>
                        <button type="button" class="toggle-pass" id="togglePass">Show</button>
                        </div>

                        <button type="submit" class="btn-login">Masuk ke Akun</button>
                    </form>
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

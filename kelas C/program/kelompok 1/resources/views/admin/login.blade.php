<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin | MainYuk!</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box
    }

    :root {
        --navy: #14305e;
        --navy2: #1b3f78;
        --blue: #1d4fb5;
        --ink: #10224a;
        --bg: #eef2fb;
        --line: #d3ddf2;
        --white: #fff
    }

    body {
        min-height: 100vh;
        font-family: 'Poppins', sans-serif;
        background: var(--bg);
        color: var(--ink);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px
    }

    .card {
        width: 100%;
        max-width: 420px;
        background: var(--white);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 32px 28px;
        box-shadow: 0 12px 32px rgba(20, 48, 94, .08)
    }

    .brand {
        text-align: center;
        margin-bottom: 24px
    }

    .logo {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        margin: 0 auto 10px;
        overflow: hidden
    }

    .logo img {
        width: 100%;
        height: 100%;
        object-fit: cover
    }

    .brand h1 {
        font-size: 22px;
        font-weight: 600;
        color: var(--navy)
    }

    .brand p {
        font-size: 12.5px;
        color: #4b5b80;
        margin-top: 2px
    }

    .alert {
        padding: 10px 14px;
        border-radius: 10px;
        font-size: 12px;
        margin-bottom: 16px
    }

    .alert-bad {
        background: #f9c8ce;
        color: #c0283a
    }

    .alert-ok {
        background: #c9f0d6;
        color: #17743a
    }

    .alert-info {
        background: #cfe0fb;
        color: #1d4fb5
    }

    .field {
        margin-bottom: 16px
    }

    .field label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: var(--navy);
        margin-bottom: 6px
    }

    .field input {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid var(--line);
        border-radius: 10px;
        font: inherit;
        font-size: 13px;
        outline: 0;
        color: var(--ink)
    }

    .field input:focus {
        border-color: var(--blue)
    }

    .btn {
        width: 100%;
        padding: 11px 16px;
        border: 0;
        border-radius: 10px;
        background: var(--navy);
        color: #fff;
        font: 500 13px 'Poppins', sans-serif;
        cursor: pointer;
        margin-top: 4px
    }

    .btn:hover {
        background: var(--navy2)
    }

    .back {
        display: block;
        text-align: center;
        margin-top: 16px;
        font-size: 12px;
        color: var(--blue);
        text-decoration: none
    }

    .back:hover {
        text-decoration: underline
    }
    </style>
</head>

<body>
    <div class="card">
        <div class="brand">
            <div class="logo"><img src="{{ asset('images/admin/logomainyuk.jpeg') }}" alt="Logo MainYuk!"></div>
            <h1>MainYuk! Admin</h1>
            <p>Masuk ke Panel Administrator</p>
        </div>

        @if(session('pesan'))
        <div class="alert alert-info">{{ session('pesan') }}</div>
        @endif
        @if(session('sukses'))
        <div class="alert alert-ok">{{ session('sukses') }}</div>
        @endif
        @if($errors->any())
        <div class="alert alert-bad">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}">
            @csrf
            <div class="field">
                <label for="identity">Username atau Email Admin</label>
                <input type="text" id="identity" name="identity" value="{{ old('identity') }}"
                    placeholder="Contoh: Etmin atau maininaku@mainyuk.me" required autofocus>
            </div>
            <div class="field">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" placeholder="Masukkan kata sandi admin" required>
            </div>
            <button type="submit" class="btn">Masuk ke Panel Admin</button>
        </form>

        <a href="{{ route('home') }}" class="back">← Kembali ke Web Utama</a>
    </div>
</body>

</html>
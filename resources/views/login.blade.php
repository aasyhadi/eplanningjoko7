<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Login | E-Planning</title>
    <link rel="shortcut icon" href="{{ asset('img/logo_joko_new.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ url('app/css/light.css') }}">
    <style>
        body{font-family:Poppins,Arial,sans-serif;background:linear-gradient(135deg,#073b70 0%,#0f76bd 38%,#13a66a 70%,#f4f7fb 70%);min-height:100vh;}
        .login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;}
        .login-card{max-width:980px;width:100%;border:0;border-radius:24px;overflow:hidden;box-shadow:0 20px 60px rgba(15,40,70,.22);}
        .login-left{background:linear-gradient(160deg,#073b70,#0f76bd 55%,#13a66a);color:#fff;padding:48px;} .login-logo{background:#fff;border-radius:16px;padding:10px 14px;width:260px;max-width:100%;box-shadow:0 12px 28px rgba(0,0,0,.12);margin-bottom:28px}.login-logo img{width:100%;height:auto;display:block}
        .login-left h1{font-weight:700;letter-spacing:.3px;}
        .login-badge{display:inline-block;background:rgba(255,255,255,.18);padding:8px 14px;border-radius:999px;margin-bottom:18px;}
        .login-right{background:#fff;padding:48px;}
        .form-control{border-radius:12px;padding:12px 14px;}
        .btn-login{border-radius:12px;padding:12px 14px;font-weight:600;}
        @media(max-width:767px){.login-left{display:none}.login-right{padding:32px 24px}}
    </style>
</head>
<body>
<div class="login-wrap">
    <div class="card login-card">
        <div class="row g-0">
            <div class="col-md-6 login-left d-flex flex-column justify-content-between">
                <div>
                    <span class="login-badge">Aplikasi Internal</span>
                    <h1 class="mb-3 text-white" style="font-size: 2rem;">Sistem Penugasan Staf dan Monitoring SPJ</h1>
                    <p class="mb-0" style="opacity:.7">Kelola data pegawai, penugasan, delegasi, berkas, dan laporan hasil secara tertib.</p>
                </div>
                <div class="mt-5 small" style="opacity:.8">&copy; 2026</div>
            </div>
            <div class="col-md-6 login-right">
                <div class="mb-4">
                    <img src="{{ asset('img/logo_joko_new.svg') }}" alt="JOKOPRIHATIN.COM" style="width:220px;max-width:100%;margin-bottom:18px"><h2 class="fw-bold mb-1">Masuk Sistem</h2>
                    <div class="text-muted">Gunakan akun yang sudah didaftarkan administrator.</div>
                </div>

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <form method="POST" action="{{ url('submit-login') }}">
                    {{ csrf_field() }}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username / Email</label>
                        <input type="text" name="username" class="form-control form-control-lg" placeholder="Masukkan username atau email" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control form-control-lg" placeholder="Masukkan password" required>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="text-muted small">-</span>
                        <a href="{{ url('lupa-password') }}" class="small">Lupa password?</a>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100 btn-login">Login</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="{{ url('js/app.js') }}"></script>
</body>
</html>

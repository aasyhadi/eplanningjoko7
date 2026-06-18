<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password | E-Planning</title>
    <link rel="stylesheet" href="{{ url('app/css/light.css') }}">
    <style>body{background:#f5f7fb}.box{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}.card{max-width:460px;width:100%;border:0;border-radius:18px;box-shadow:0 15px 45px rgba(31,45,61,.12)}</style>
</head>
<body>
<div class="box">
    <div class="card">
        <div class="card-body p-4 p-md-5">
            <h3 class="fw-bold mb-2">Lupa Password</h3>
            <p class="text-muted">Masukkan username/email.</p>
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
            <form method="POST" action="{{ url('lupa-password') }}">
                {{ csrf_field() }}
                <div class="mb-3">
                    <label class="form-label">Username / Email</label>
                    <input type="text" name="identity" class="form-control form-control-lg" required autofocus>
                </div>
                <button class="btn btn-primary w-100 btn-lg" type="submit">Reset Password</button>
                <a href="{{ url('login') }}" class="btn btn-link w-100 mt-2">Kembali ke Login</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>

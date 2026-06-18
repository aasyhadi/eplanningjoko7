@extends('layout')
@section('pagetitle') PROFIL PENGGUNA @endsection

@section('content')
<?php
    $profile = isset($profile) ? $profile : DB::table('users')->where('id', Auth::user()->id)->first();
    $avatar = isset($profile->avatar) && $profile->avatar ? $profile->avatar : 'user.png';
    if (strpos($avatar, 'profile/') === 0) {
        $avatarUrl = asset('storage/'.$avatar);
    } else {
        $avatarUrl = asset('app/img/avatars/'.$avatar);
    }
?>
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">Setting <i class="las la-angle-right"></i> Profil</div>
        <h1>Profil Pengguna</h1>
        <p>Perbarui identitas akun, nomor HP, dan foto profil.</p>
    </div>
    <a href="{{ url('/') }}" class="btn btn-light btn-lg"><i class="las la-arrow-left"></i> Kembali</a>
</div>

@include('components.session-alert')
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<form action="{{ url('profile/update') }}" method="POST" enctype="multipart/form-data">
    {{ csrf_field() }}
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <img src="{{ $avatarUrl }}" class="rounded-circle shadow-sm mb-3" style="width:170px;height:170px;object-fit:cover;" alt="Foto profil">
                    <h5 class="mb-1">{{ $profile->nama_pengguna }}</h5>
                    <div class="text-muted small">{{ $profile->email }}</div>
                    <hr>
                    <label class="form-label d-block text-start">Ganti Foto Profil</label>
                    <input type="file" name="avatar" class="form-control" accept="image/png,image/jpeg,image/jpg">
                    <div class="form-text text-start">Format JPG/PNG, maksimal 2 MB.</div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h5 class="mb-1">Data Akun</h5>
                    <div class="text-muted small">Nomor HP menggunakan field <code>no_hp</code>, bukan <code>telp</code>, agar tidak muncul error.</div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Pengguna</label>
                            <input type="text" name="nama_pengguna" class="form-control" value="{{ old('nama_pengguna', $profile->nama_pengguna) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="{{ $profile->username }}" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $profile->email) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nomor HP / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control" value="{{ old('no_hp', isset($profile->no_hp) ? $profile->no_hp : '-') }}">
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-2">
                    <a href="{{ url('ganti-password') }}" class="btn btn-outline-secondary"><i class="las la-key"></i> Ganti Password</a>
                    <button type="submit" class="btn btn-success"><i class="las la-save"></i> Simpan Profil</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

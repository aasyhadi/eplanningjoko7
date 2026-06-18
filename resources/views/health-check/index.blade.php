@extends('layout')
@section('pagetitle') HEALTH CHECK @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> Health Check</div>
        <h1>Health Check Hosting</h1>
        <p>Pemeriksaan kesiapan aplikasi pada hosting PHP 7.4, storage, database, dan backup.</p>
    </div>
</div>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light"><tr><th>Komponen</th><th>Status</th><th class="text-center">Hasil</th></tr></thead>
                    <tbody>
                    @foreach($checks as $check)
                        <tr>
                            <td>{{ $check['label'] }}</td>
                            <td>{{ $check['value'] }}</td>
                            <td class="text-center">
                                @if($check['ok'])<span class="badge bg-success">OK</span>@else<span class="badge bg-danger">Perlu Cek</span>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-history"></i> Backup Terakhir</h5></div>
            <div class="card-body">
                @if($lastBackup)
                    <div class="mb-2 text-muted small">Tanggal</div><h5>{{ $lastBackup->created_at }}</h5>
                    <div class="mb-2 text-muted small">Jenis</div><h5>{{ $lastBackup->jenis_backup }}</h5>
                    <div class="mb-2 text-muted small">File</div><div class="text-break">{{ $lastBackup->nama_file }}</div>
                    <a href="{{ url('backup-log') }}" class="btn btn-outline-primary mt-3">Lihat Backup Log</a>
                @else
                    <p class="text-muted">Belum ada backup.</p>
                    <a href="{{ url('backup-database') }}" class="btn btn-primary">Mulai Backup</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

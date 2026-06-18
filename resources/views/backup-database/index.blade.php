@extends('layout')
@section('pagetitle') BACKUP DATABASE @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> Backup Database</div>
        <h1>Backup Database</h1>
        <p>Export seluruh database MySQL menjadi file SQL. Aman untuk hosting PHP 7.4 karena tidak bergantung pada perintah terminal.</p>
    </div>
</div>
@include('components.session-alert')
<div class="row g-3">
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-database"></i> Backup Database</h5></div>
            <div class="card-body">
                <div class="mb-3"><div class="text-muted small">Nama Database</div><strong>{{ $dbName }}</strong></div>
                <div class="mb-3"><div class="text-muted small">PHP Version</div><strong>{{ $phpVersion }}</strong></div>
                <div class="mb-3"><div class="text-muted small">Backup Terakhir</div><strong>{{ $lastBackup->created_at ?? 'Belum ada backup' }}</strong></div>
                <form action="{{ url('backup-database/proses') }}" method="POST">
                    {{ csrf_field() }}
                    <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Backup database akan dibuat. Lanjutkan?')">
                        <i class="las la-cloud-download-alt"></i> Backup Database
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-history"></i> Riwayat Backup Database</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light"><tr><th>Tanggal</th><th>Nama File</th><th>Ukuran</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody>
                        @forelse($riwayat as $row)
                            <tr>
                                <td>{{ $row->created_at ?? '-' }}</td>
                                <td class="text-break">{{ $row->nama_file ?? '-' }}</td>
                                <td>{{ $row->ukuran_file ?? '-' }}</td>
                                <td class="text-center"><a href="{{ url('backup-database/download/'.$row->id) }}" class="btn btn-soft-primary btn-sm"><i class="las la-download"></i> Download</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat backup database.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

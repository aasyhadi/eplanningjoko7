@extends('layout')
@section('pagetitle') BACKUP LOG @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> Backup Log</div>
        <h1>Backup Log</h1>
        <p>Riwayat seluruh backup database, berkas, dan backup lengkap sistem.</p>
    </div>
</div>
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light"><tr><th>Tanggal</th><th>User</th><th>Jenis</th><th>Nama File</th><th>Ukuran</th><th class="text-center">Aksi</th></tr></thead>
                <tbody>
                @forelse($riwayat as $row)
                    <tr>
                        <td>{{ $row->created_at ?? '-' }}</td>
                        <td>{{ $row->nama_pengguna ?? '-' }}</td>
                        <td>{{ $row->jenis_backup ?? '-' }}</td>
                        <td class="text-break">{{ $row->nama_file ?? '-' }}</td>
                        <td>{{ $row->ukuran_file ?? '-' }}</td>
                        <td class="text-center"><a href="{{ url('backup-log/download/'.$row->id) }}" class="btn btn-soft-primary btn-sm"><i class="las la-download"></i> Download</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat backup.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if(method_exists($riwayat, 'links'))<div class="card-footer bg-white">{{ $riwayat->links() }}</div>@endif
</div>
@endsection

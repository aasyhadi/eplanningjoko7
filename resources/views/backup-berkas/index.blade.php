@extends('layout')
@section('pagetitle') BACKUP BERKAS @endsection

@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> Backup Berkas</div>
        <h1>Backup Berkas Sistem</h1>
        <p>Backup dokumen penting aplikasi: lampiran surat, berkas hasil, foto profil, dan log sistem.</p>
    </div>
</div>

@include('components.session-alert')

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="las la-cloud-download-alt"></i> Backup Berkas</h5>
                <small class="text-muted">Pilih data berkas yang akan dikemas menjadi file ZIP.</small>
            </div>
            <div class="card-body">
                <form action="{{ url('backup-berkas/proses') }}" method="POST" id="form-backup-berkas">
                    {{ csrf_field() }}
                    <div class="mb-3">
                        @foreach($folderOptions as $key => $item)
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="folder[]" value="{{ $key }}" id="folder_{{ $key }}" checked>
                                <label class="form-check-label fw-semibold" for="folder_{{ $key }}">
                                    {{ $item['label'] }}
                                </label>
                                <div class="text-muted small">Akan masuk ke folder ZIP: <strong>{{ $item['folder'] }}</strong></div>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Backup berkas akan dibuat. Lanjutkan?')">
                        <i class="las la-file-archive"></i> Backup Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="las la-history"></i> Riwayat Backup</h5>
                <small class="text-muted">Daftar backup berkas yang pernah dibuat oleh Super Admin.</small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Nama File</th>
                                <th>Ukuran</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riwayat as $row)
                                <tr>
                                    <td>{{ $row->created_at ?? '-' }}</td>
                                    <td>{{ $row->jenis_backup ?? '-' }}</td>
                                    <td class="text-break">{{ $row->nama_file ?? '-' }}</td>
                                    <td>{{ $row->ukuran_file ?? '-' }}</td>
                                    <td class="text-center">
                                        <a href="{{ url('backup-berkas/download/'.$row->id) }}" class="btn btn-soft-primary btn-sm">
                                            <i class="las la-download"></i> Download
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada riwayat backup berkas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layout')
@section('pagetitle') BACKUP LENGKAP @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> Storage & Backup Center</div>
        <h1>Backup Lengkap Sistem</h1>
        <p>Kelola backup lengkap, limit hosting, retensi backup, dan pantau kapasitas storage agar hosting tidak penuh.</p>
    </div>
</div>
@include('components.session-alert')

@php
    $stats = isset($storageStats) ? $storageStats : array('items'=>array(), 'total_size'=>'0 B', 'limit_size'=>'Belum diset', 'remaining_size'=>'-', 'percent'=>0, 'status'=>'Belum dicek', 'status_class'=>'secondary');
    $settings = isset($storageSettings) ? $storageSettings : array('hosting_limit_gb'=>5,'backup_retention_days'=>30,'storage_warning_percent'=>80,'storage_critical_percent'=>90);
    $maxMb = 1;
    foreach($stats['items'] as $it){ if($it['mb'] > $maxMb) $maxMb = $it['mb']; }
    $percentBar = min(100, max(0, (float)($stats['percent'] ?? 0)));
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Total Hosting</div>
            <h4 class="mb-0">{{ $stats['limit_size'] }}</h4>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Terpakai</div>
            <h4 class="mb-0">{{ $stats['total_size'] }}</h4>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Sisa Estimasi</div>
            <h4 class="mb-0">{{ $stats['remaining_size'] ?? '-' }}</h4>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Status</div>
            <span class="badge bg-{{ $stats['status_class'] }} fs-6">{{ $stats['status'] }}</span>
        </div></div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <strong>Kapasitas Terpakai</strong>
            <span>{{ $stats['percent'] }}%</span>
        </div>
        <div class="progress" style="height: 16px; border-radius: 12px;">
            <div class="progress-bar bg-{{ $stats['status_class'] }}" role="progressbar" style="width: {{ $percentBar }}%;" aria-valuenow="{{ $percentBar }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <small class="text-muted d-block mt-2">Warning {{ $settings['storage_warning_percent'] ?? 80 }}% dan critical {{ $settings['storage_critical_percent'] ?? 90 }}%. Limit dapat diubah pada Pengaturan Storage.</small>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="las la-chart-pie"></i> Analisis Kapasitas Sistem</h5>
                <small class="text-muted">Ukuran aktual dari folder aplikasi</small>
            </div>
            <div class="card-body">
                @foreach($stats['items'] as $item)
                    @php $w = $maxMb > 0 ? max(3, round(($item['mb'] / $maxMb) * 100, 2)) : 0; @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <strong>{{ $item['label'] }}</strong>
                            <span>{{ $item['size'] }}</span>
                        </div>
                        <div class="progress" style="height: 14px; border-radius: 10px;">
                            <div class="progress-bar" role="progressbar" style="width: {{ $w }}%;" aria-valuenow="{{ $w }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="text-muted small text-break">{{ $item['path'] }}</div>
                    </div>
                @endforeach
                <div class="alert alert-light border mb-0 small">
                    <strong>Catatan:</strong> folder backup dikeluarkan dari hitungan aplikasi agar tidak dobel dengan kategori Backup.
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-cog"></i> Pengaturan Storage</h5></div>
            <div class="card-body">
                <form action="{{ url('backup-lengkap/pengaturan') }}" method="POST">
                    {{ csrf_field() }}
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small">Limit Hosting (GB)</label>
                            <input type="number" step="0.01" min="0.1" name="hosting_limit_gb" class="form-control" value="{{ $settings['hosting_limit_gb'] ?? 5 }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Retensi Backup (Hari)</label>
                            <input type="number" min="1" name="backup_retention_days" class="form-control" value="{{ $settings['backup_retention_days'] ?? 30 }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Warning (%)</label>
                            <input type="number" min="1" max="100" name="storage_warning_percent" class="form-control" value="{{ $settings['storage_warning_percent'] ?? 80 }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Critical (%)</label>
                            <input type="number" min="1" max="100" name="storage_critical_percent" class="form-control" value="{{ $settings['storage_critical_percent'] ?? 90 }}">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 mt-3"><i class="las la-save"></i> Simpan Pengaturan</button>
                </form>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-box"></i> Backup Lengkap</h5></div>
            <div class="card-body">
                <p class="mb-2">Isi ZIP:</p>
                <ul class="mb-4 small">
                    <li><strong>database/database.sql</strong></li>
                    <li><strong>files/lampiran-surat</strong></li>
                    <li><strong>files/berkas-hasil</strong></li>
                    <li><strong>files/profile</strong></li>
                    <li><strong>files/logs</strong></li>
                </ul>
                <form action="{{ url('backup-lengkap/proses') }}" method="POST">
                    {{ csrf_field() }}
                    <button type="submit" class="btn btn-primary btn-lg w-100" onclick="return confirm('Backup lengkap sistem akan dibuat. Lanjutkan?')"><i class="las la-file-archive"></i> Backup Lengkap</button>
                </form>
                <form action="{{ url('backup-lengkap/hapus-lama') }}" method="POST" class="mt-2">
                    {{ csrf_field() }}
                    <button type="submit" class="btn btn-outline-danger w-100" onclick="return confirm('Hapus semua backup lengkap yang lebih lama dari {{ $settings['backup_retention_days'] ?? 30 }} hari? Backup terbaru tidak akan dihapus.')"><i class="las la-broom"></i> Hapus Backup &gt; {{ $settings['backup_retention_days'] ?? 30 }} Hari</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="las la-history"></i> Riwayat Backup Lengkap</h5>
        <small class="text-muted">Unduh backup penting, lalu hapus backup lama agar hosting tetap aman.</small>
    </div>
    <form action="{{ url('backup-lengkap/hapus-terpilih') }}" method="POST">
        {{ csrf_field() }}
        <div class="card-body p-0">
            <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                <thead class="table-light"><tr><th style="width:40px;"><input type="checkbox" onclick="document.querySelectorAll('.backup-check').forEach(cb=>cb.checked=this.checked)"></th><th>Tanggal</th><th>Nama File</th><th>Ukuran</th><th>Usia</th><th class="text-center">Aksi</th></tr></thead>
                <tbody>
                @forelse($riwayat as $row)
                @php
                    $ageDays = !empty($row->created_at) ? floor((time() - strtotime($row->created_at)) / 86400) : null;
                    $usia = is_null($ageDays) ? '-' : ($ageDays <= 0 ? 'Hari ini' : $ageDays.' hari');
                @endphp
                <tr>
                    <td><input type="checkbox" class="backup-check" name="backup_ids[]" value="{{ $row->id }}"></td>
                    <td>{{ function_exists('tanggal_jam_indonesia') ? tanggal_jam_indonesia($row->created_at ?? null) : ($row->created_at ?? '-') }}</td>
                    <td class="text-break">{{ $row->nama_file ?? '-' }}</td>
                    <td>{{ $row->ukuran_file ?? '-' }}</td>
                    <td>{{ $usia }}</td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                            <a href="{{ url('backup-lengkap/download/'.$row->id) }}" class="btn btn-soft-primary btn-sm"><i class="las la-download"></i> Download</a>
                            <button type="submit" form="hapus-backup-{{ $row->id }}" class="btn btn-outline-danger btn-sm" onclick="return confirm('Yakin menghapus backup ini? File akan hilang permanen.')"><i class="las la-trash"></i> Delete</button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat backup lengkap.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        @if(count($riwayat) > 0)
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Centang backup yang ingin dihapus.</small>
            <button type="submit" class="btn btn-danger" onclick="return confirm('Hapus backup terpilih? File akan hilang permanen.')"><i class="las la-trash"></i> Hapus Terpilih</button>
        </div>
        @endif
    </form>
</div>

@foreach($riwayat as $row)
<form id="hapus-backup-{{ $row->id }}" action="{{ url('backup-lengkap/hapus/'.$row->id) }}" method="POST" style="display:none;">
    {{ csrf_field() }}
    {{ method_field('DELETE') }}
</form>
@endforeach
@endsection

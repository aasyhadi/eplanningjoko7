@extends('layout')
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">Modul Laporan <i class="las la-angle-right"></i> Penugasan Staf</div>
        <h1>{{ $pagetitle }}</h1>
        <p>{{ $smalltitle }}</p>
    </div>
    <a href="{{ url('laporan/penugasan-staf/cetak?'.http_build_query(request()->all())) }}" target="_blank" class="btn btn-danger btn-lg">
        <i class="las la-file-pdf"></i> Cetak / PDF
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Total Penugasan</span><strong>{{ number_format($stat->total ?? 0,0,',','.') }}</strong><i class="las la-clipboard-list"></i></div></div>
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Aktif</span><strong>{{ number_format($stat->aktif ?? 0,0,',','.') }}</strong><i class="las la-tasks"></i></div></div>
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Menunggu Verifikasi</span><strong>{{ number_format($stat->menunggu ?? 0,0,',','.') }}</strong><i class="las la-hourglass-half"></i></div></div>
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Selesai</span><strong>{{ number_format($stat->selesai ?? 0,0,',','.') }}</strong><i class="las la-check-circle"></i></div></div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ url('laporan/penugasan-staf') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Tanggal Sampai</label>
                <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select name="status_tugas" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach(['Draft','Didelegasikan','Dikerjakan','Menunggu Verifikasi','Ditolak','Selesai'] as $st)
                        <option value="{{ $st }}" {{ request('status_tugas')==$st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nomor surat / uraian / staf">
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary"><i class="las la-filter"></i> Tampilkan</button>
                <a href="{{ url('laporan/penugasan-staf') }}" class="btn btn-outline-secondary"><i class="las la-sync"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm table-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nomor Surat</th>
                        <th>Tanggal</th>
                        <th>Uraian</th>
                        <th>Staf</th>
                        <th>Status</th>
                        <th>Pembuat</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $i => $row)
                    <tr>
                        <td>{{ $data->firstItem()+$i }}</td>
                        <td class="fw-semibold">{{ $row->nomor_surat }}</td>
                        <td>{{ tanggal_indonesia($row->tanggal_surat ?? null, true) }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($row->uraian, 80) }}</td>
                        <td>{{ $row->nama_pegawai_delegasi ?: '-' }}</td>
                        <td><span class="badge bg-{{ ($row->status_tugas ?? '') == 'Selesai' ? 'success' : ((($row->status_tugas ?? '') == 'Menunggu Verifikasi') ? 'warning text-dark' : 'secondary') }}">{{ $row->status_tugas ?: '-' }}</span></td>
                        <td>{{ $row->nama_pembuat ?: '-' }}</td>
                        <td><a href="{{ url('penugasan-staf/view/'.$row->uuid) }}" class="btn btn-soft-primary btn-sm btn-action"><i class="las la-eye"></i><span>Detail</span></a></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data laporan sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $data->appends(request()->all())->links() }}</div>
    </div>
</div>
@endsection

@extends('layout')
@section('pagetitle') NOTIFIKASI @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">Sistem <i class="las la-angle-right"></i> Notifikasi</div>
        <h1>Notifikasi</h1>
        <p>Daftar seluruh notifikasi yang masuk sesuai hak akses akun Anda.</p>
    </div>
</div>

<div class="card border-0 shadow-sm table-card">
    <div class="card-body">
        <form method="GET" action="{{ url('notifikasi') }}" class="row g-2 mb-3 align-items-end">
            <div class="col-md-4 col-lg-3">
                <label class="form-label mb-1">Status Baca</label>
                <select name="status" class="form-control" onchange="this.form.submit()">
                    <option value="semua" {{ $status == 'semua' ? 'selected' : '' }}>Semua</option>
                    <option value="belum" {{ $status == 'belum' ? 'selected' : '' }}>Belum Dibaca</option>
                    <option value="sudah" {{ $status == 'sudah' ? 'selected' : '' }}>Sudah Dibaca</option>
                </select>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Judul</th>
                        <th>Isi</th>
                        <th>Surat</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifikasi as $row)
                        <tr>
                            <td>{{ tanggal_jam_indonesia($row->created_at ?? null) }}</td>
                            <td><strong>{{ $row->judul }}</strong></td>
                            <td>{{ $row->isi }}</td>
                            <td>{{ $row->nomor_surat ?? '-' }}</td>
                            <td>
                                @if((int) $row->dibaca == 1)
                                    <span class="badge bg-success">Sudah Dibaca</span>
                                @else
                                    <span class="badge bg-warning text-dark">Belum Dibaca</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ url('notifikasi/read/'.$row->id) }}" class="btn btn-soft-primary btn-sm btn-action">
                                    <i class="las la-eye"></i><span>Lihat Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada notifikasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $notifikasi->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection

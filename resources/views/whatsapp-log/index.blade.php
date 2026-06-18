@extends('layout')
@section('pagetitle') WHATSAPP LOG @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> WhatsApp Log</div>
        <h1>WhatsApp Log</h1>
        <p>Riwayat pengiriman notifikasi WhatsApp dari sistem.</p>
    </div>
</div>
<!-- <div class="alert alert-info border-0 shadow-sm">
    <strong>Catatan:</strong> Jika sebelumnya log tertulis berhasil tetapi WA tidak masuk, cek kolom <b>HTTP</b> dan tombol <b>Response</b>. Wablas bisa mengembalikan HTTP 200 tetapi body berisi <code>status:false</code>, sehingga patch ini akan mencatatnya sebagai gagal.
</div> -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="semua" {{ $status=='semua'?'selected':'' }}>Semua</option>
                    <option value="berhasil" {{ $status=='berhasil'?'selected':'' }}>Berhasil</option>
                    <option value="gagal" {{ $status=='gagal'?'selected':'' }}>Gagal</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Jenis</label>
                <select name="jenis" class="form-control">
                    <option value="semua" {{ $jenis=='semua'?'selected':'' }}>Semua</option>
                    <option value="delegasi_penugasan" {{ $jenis=='delegasi_penugasan'?'selected':'' }}>Delegasi</option>
                    <option value="upload_hasil" {{ $jenis=='upload_hasil'?'selected':'' }}>Upload Hasil</option>
                    <option value="hasil_disetujui" {{ $jenis=='hasil_disetujui'?'selected':'' }}>Hasil Disetujui</option>
                    <option value="hasil_ditolak" {{ $jenis=='hasil_ditolak'?'selected':'' }}>Hasil Ditolak</option>
                    <option value="reset_password" {{ $jenis=='reset_password'?'selected':'' }}>Reset Password</option>
                    <option value="test_koneksi" {{ $jenis=='test_koneksi'?'selected':'' }}>Test Koneksi</option>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100"><i class="las la-filter"></i> Filter</button></div>
            <div class="col-md-2"><a href="{{ url('whatsapp-log') }}" class="btn btn-light w-100">Reset</a></div>
        </form>
    </div>
</div>
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Penerima</th>
                        <th>Nomor</th>
                        <th>HTTP</th>
                        <th>Status</th>
                        <th>Response</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $row)
                    @php
                        $st = strtolower($row->status_kirim ?? '');
                        $isSuccess = in_array($st, ['berhasil','terkirim','success']);
                        $responseText = $row->response_api ?? ($row->raw_response ?? '-');
                        $modalId = 'modal-response-wa-'.($row->id ?? uniqid());
                    @endphp
                    <tr>
                        <td>{{ $row->created_at ?? '-' }}</td>
                        <td>{{ $row->trigger_event ?? '-' }}</td>
                        <td>{{ $row->nama_penerima ?? '-' }}</td>
                        <td>{{ $row->nomor ?? '-' }}</td>
                        <td>{{ isset($row->http_code) && $row->http_code !== null ? $row->http_code : '-' }}</td>
                        <td>
                            @if($isSuccess)
                                <span class="badge bg-success">Berhasil</span>
                            @else
                                <span class="badge bg-danger">Gagal</span>
                            @endif
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
                                Lihat Response
                            </button>
                            <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Response API WhatsApp</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-2"><strong>HTTP Code:</strong> {{ isset($row->http_code) && $row->http_code !== null ? $row->http_code : '-' }}</div>
                                            <div class="mb-2"><strong>Status Log:</strong> {{ $row->status_kirim ?? '-' }}</div>
                                            <pre class="bg-light p-3 rounded text-break" style="white-space: pre-wrap;">{{ $responseText }}</pre>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada log WhatsApp.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

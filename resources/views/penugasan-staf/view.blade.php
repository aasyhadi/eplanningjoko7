<?php
loadHelper('akses');
$isSuperAdminView = isset($isSuperAdmin) ? $isSuperAdmin : false;
$isAdministratorView = isset($isAdministrator) ? $isAdministrator : false;
$isPenggunaView = isset($isPengguna) ? $isPengguna : false;
$isDelegatedView = isset($isDelegated) ? $isDelegated : !empty($data->pegawai_delegasi);
$canAdminEdit = isset($canAdminEditSurat) ? $canAdminEditSurat : ($isAdministratorView && !$isSuperAdminView && !$isDelegatedView);
$readonlySurat = !$canAdminEdit;
$statusLabel = $data->status_tugas ?? ((!empty($data->pegawai_delegasi)) ? 'Didelegasikan' : 'Draft');
$hasHasilPenugasan = !empty($data->berkas_hasil) || !empty($data->hasil_laporan) || !empty($data->link_berkas_hasil ?? null);
$isBelumDelegasi = !$isDelegatedView;
$isSedangDikerjakan = $isDelegatedView && !$hasHasilPenugasan && !in_array($statusLabel, array('Menunggu Verifikasi','Selesai','Ditolak'));
$isMenungguVerifikasi = $statusLabel == 'Menunggu Verifikasi';
$isPerluRevisi = $statusLabel == 'Ditolak';
$isSelesai = $statusLabel == 'Selesai';
$statusUi = array(
    'class' => $isSelesai ? 'success' : ($isMenungguVerifikasi ? 'warning' : ($isPerluRevisi ? 'danger' : ($isSedangDikerjakan ? 'primary' : 'secondary'))),
    'icon' => $isSelesai ? 'la-check-circle' : ($isMenungguVerifikasi ? 'la-hourglass-half' : ($isPerluRevisi ? 'la-exclamation-circle' : ($isSedangDikerjakan ? 'la-spinner' : 'la-clock'))),
    'title' => $isSelesai ? 'Penugasan Selesai' : ($isMenungguVerifikasi ? 'Menunggu Verifikasi' : ($isPerluRevisi ? 'Perlu Revisi' : ($isSedangDikerjakan ? 'Sedang Dikerjakan' : 'Belum Didelegasikan'))),
    'desc' => $isSelesai ? 'Hasil penugasan telah disetujui dan masuk arsip.' : ($isMenungguVerifikasi ? 'Hasil telah diunggah staf. Silakan periksa dan lakukan verifikasi.' : ($isPerluRevisi ? 'Hasil dikembalikan kepada staf untuk diperbaiki sesuai catatan verifikasi.' : ($isSedangDikerjakan ? 'Penugasan sudah diberikan kepada staf dan sedang dalam proses pengerjaan.' : 'Surat penugasan belum diberikan kepada pegawai.')))
);
$workflowStep = $isSelesai ? 5 : ($isMenungguVerifikasi ? 4 : ($hasHasilPenugasan ? 3 : ($isDelegatedView ? 2 : 1)));
$penggunaBolehUpload = $isPenggunaView && $isDelegatedView && !in_array($statusLabel, array('Menunggu Verifikasi','Selesai'));
$penggunaMenungguVerifikasi = $isPenggunaView && $statusLabel == 'Menunggu Verifikasi';
$penggunaSelesai = $isPenggunaView && $statusLabel == 'Selesai';
$penggunaDitolak = $isPenggunaView && $statusLabel == 'Ditolak';
$linkBerkasHasil = (!empty($data->berkas_hasil)) ? asset('storage/'.$data->berkas_hasil) : null;
$linkBerkasHasilEksternal = !empty($data->link_berkas_hasil ?? null) ? $data->link_berkas_hasil : null;
$hasTopResultCard = (!$isPenggunaView && !$isBelumDelegasi && ($hasHasilPenugasan || $isMenungguVerifikasi || $isSelesai || $isPerluRevisi)) || ($isPenggunaView && $isDelegatedView);
$hasProgressCard = (!$isPenggunaView && $isDelegatedView && !$hasHasilPenugasan);
$noInfo = ($hasTopResultCard || $hasProgressCard) ? '2' : '1';
$noDelegasi = ($hasTopResultCard || $hasProgressCard) ? '3' : '2';
$noRiwayat = ($hasTopResultCard || $hasProgressCard) ? '4' : '3';
?>
@extends('layout')
@section('pagetitle') {{ $pagetitle }} @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">Penugasan Staf <i class="las la-angle-right"></i> Detail Penugasan</div>
        <h1>Detail Penugasan Staf</h1>
        <p>{{ $smalltitle }}</p>
    </div>
    <a href="{{ url('penugasan-staf/aktif') }}" class="btn btn-light btn-lg"><i class="las la-arrow-left"></i> Kembali</a>
</div>

@include('components.session-alert')

<style>
    .pdf-preview-box {
        width: 100%;
        min-height: 480px;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        overflow: hidden;
        background: #f8fafc;
    }
    .pdf-preview-frame {
        width: 100%;
        height: 480px;
        border: 0;
        display: block;
    }
    .berkas-link-control {
        font-size: 12px;
        background: #f8fafc;
    }
    .detail-card-compact .form-control[readonly],
    .detail-card-compact .form-control:disabled {
        min-height: 42px;
    }
    .status-hero {
        border-radius: 18px;
        padding: 18px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        box-shadow: 0 10px 30px rgba(15,23,42,.08);
    }
    .status-hero .status-icon {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255,255,255,.65);
        font-size: 28px;
    }
    .status-meta-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(120px, 1fr));
        gap: 10px;
        margin-top: 12px;
    }
    .status-meta-item {
        background: rgba(255,255,255,.72);
        border-radius: 12px;
        padding: 10px 12px;
    }
    .workflow-tracker {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
    }
    .workflow-step {
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 11px 10px;
        background: #fff;
        text-align: center;
        font-size: 12px;
        min-height: 66px;
    }
    .workflow-step .bubble {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 4px;
        font-weight: 700;
        background: #eef2f7;
        color: #64748b;
    }
    .workflow-step.done .bubble { background: #dcfce7; color: #15803d; }
    .workflow-step.active .bubble { background: #fef3c7; color: #b45309; }
    .workflow-step.done, .workflow-step.active { border-color: #cbd5e1; }
    .summary-tile {
        border: 1px solid #edf2f7;
        border-radius: 14px;
        padding: 14px;
        background: #fff;
        height: 100%;
    }
    .sticky-verification-actions {
        position: sticky;
        bottom: 12px;
        z-index: 20;
        background: rgba(255,255,255,.94);
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 10px;
        box-shadow: 0 12px 28px rgba(15,23,42,.16);
    }
    .notif-timeline {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .notif-item {
        border: 1px solid #eef2f7;
        border-radius: 12px;
        padding: 12px 14px;
        background: #fff;
    }
    @media (max-width: 992px) {
        .pdf-preview-box { min-height: 380px; }
        .pdf-preview-frame { height: 380px; }
    }
    @media (max-width: 768px) {
        .page-title-card { align-items: stretch; }
        .page-title-card .btn { width: 100%; justify-content: center; }
        .card-body { padding: 14px; }
        .status-hero { flex-direction: column; }
        .status-meta-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .workflow-tracker { grid-template-columns: repeat(5, minmax(44px, 1fr)); gap: 5px; }
        .workflow-step { min-height: auto; padding: 8px 4px; font-size: 10px; }
        .workflow-step .label { display: none; }
        .workflow-step .bubble { margin-bottom: 0; }
    }
    @media (max-width: 576px) {
        .pdf-preview-box { display: none; }
        .pdf-mobile-note { display: block !important; }
        .btn { white-space: normal; }
    }
</style>
<!-- @if($isAdministratorView && $isDelegatedView)
    <div class="alert alert-warning">Penugasan sudah didelegasikan ke staf. Informasi surat dan delegasi bersifat read-only.</div>
@endif -->
<!-- @if($isSuperAdminView)
    <div class="alert alert-info">Super Admin hanya melakukan delegasi/delegasi ulang dan monitoring. Verifikasi hasil dilakukan oleh Administrator.</div>
@endif -->

<div class="status-hero mb-3 bg-{{ $statusUi['class'] == 'success' ? 'success' : ($statusUi['class'] == 'warning' ? 'warning' : ($statusUi['class'] == 'danger' ? 'danger' : ($statusUi['class'] == 'primary' ? 'primary' : 'light'))) }} {{ in_array($statusUi['class'], array('success','danger','primary')) ? 'text-white' : '' }}">
    <div class="d-flex gap-3 align-items-start">
        <div class="status-icon"><i class="las {{ $statusUi['icon'] }}"></i></div>
        <div>
            <div class="text-uppercase small fw-bold opacity-75">Status Penugasan</div>
            <h3 class="mb-1">{{ strtoupper($statusUi['title']) }}</h3>
            <div>{{ $statusUi['desc'] }}</div>
            <div class="status-meta-grid">
                <div class="status-meta-item"><div class="small opacity-75">Nomor Surat</div><strong>{{ $data->nomor_surat ?? '-' }}</strong></div>
                <div class="status-meta-item"><div class="small opacity-75">Pegawai</div><strong>{{ $data->nama_pegawai_delegasi ?? $data->nama_pegawai ?? '-' }}</strong></div>
                <div class="status-meta-item"><div class="small opacity-75">Delegasi</div><strong>{{ tanggal_indonesia($data->tanggal_delegasi ?? null) }}</strong></div>
                <div class="status-meta-item"><div class="small opacity-75">Deadline</div><strong>{{ tanggal_indonesia($data->tanggal_sampai ?? null) }}</strong></div>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($isAdministratorView && !$isSuperAdminView && $isBelumDelegasi)
            <a href="#delegasi-card" class="btn btn-light"><i class="las la-user-plus"></i> Delegasikan Sekarang</a>
        @elseif($isAdministratorView && !$isSuperAdminView && $isMenungguVerifikasi && $hasHasilPenugasan)
            <a href="#form-verifikasi-hasil" class="btn btn-light"><i class="las la-check-circle"></i> Verifikasi Hasil</a>
        @elseif($isSelesai)
            <a href="{{ url('arsip/penugasan-staf') }}" class="btn btn-light"><i class="las la-archive"></i> Lihat Arsip</a>
        @endif
    </div>
</div>

<div class="card mb-3 border-0 shadow-sm">
    <div class="card-body">
        <div class="workflow-tracker">
            @php $steps = array('Surat Dibuat','Didelegasikan','Dikerjakan','Verifikasi','Selesai'); @endphp
            @foreach($steps as $idx => $step)
                @php $no = $idx + 1; $cls = $workflowStep > $no ? 'done' : ($workflowStep == $no ? 'active' : ''); @endphp
                <div class="workflow-step {{ $cls }}">
                    <div class="bubble">{!! $workflowStep > $no ? '<i class="las la-check"></i>' : ($workflowStep == $no ? '<i class="las la-hourglass-half"></i>' : $no) !!}</div>
                    <div class="label fw-semibold">{{ $step }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@if($isDelegatedView && !$hasHasilPenugasan && !$isPenggunaView)
<div class="card mb-3 border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-1"><span class="form-section-title mb-0"><span>1</span> Progress Penugasan</span></h5>
        <div class="text-muted small">Staf sudah menerima tugas, tetapi hasil belum diunggah.</div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4"><div class="summary-tile"><div class="text-muted small">Status</div><div class="fw-bold fs-5">Sedang Dikerjakan</div></div></div>
            <div class="col-md-4"><div class="summary-tile"><div class="text-muted small">Pegawai Delegasi</div><div class="fw-bold">{{ $data->nama_pegawai_delegasi ?? '-' }}</div></div></div>
            <div class="col-md-4"><div class="summary-tile"><div class="text-muted small">Batas Waktu</div><div class="fw-bold">{{ tanggal_indonesia($data->tanggal_sampai ?? null) }}</div></div></div>
        </div>
    </div>
</div>
@endif

@if(!$isPenggunaView && !$isBelumDelegasi && ($hasHasilPenugasan || $isMenungguVerifikasi || $isSelesai || $isPerluRevisi))
<div class="card mb-3 border-0 shadow-sm" id="hasil-verifikasi-card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h5 class="card-title mb-1"><span class="form-section-title mb-0"><span>1</span> {{ ($isAdministratorView && !$isSuperAdminView) ? 'Verifikasi Hasil Penugasan' : 'Hasil Penugasan' }}</span></h5>
            <div class="text-muted small">{{ ($isAdministratorView && !$isSuperAdminView) ? 'Area utama Administrator untuk memeriksa hasil. Setelah disetujui status menjadi Selesai; jika ditolak status menjadi Perlu Revisi pada halaman staf.' : 'Ringkasan, link, file, preview, dan status verifikasi hasil penugasan.' }}</div>
        </div>
        <span class="badge bg-secondary">{{ $statusLabel }}</span>
    </div>
    <div class="card-body">
        @if(empty($data->berkas_hasil))
            <div class="alert alert-info mb-0">Pegawai belum mengunggah hasil penugasan.</div>
        @else
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="text-muted small mb-1">Ringkasan Hasil dari Staf</div>
                        <div class="fw-semibold">{{ $data->hasil_laporan ? $data->hasil_laporan : 'Tidak ada ringkasan hasil.' }}</div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small mb-1">Berkas Hasil PDF</div>
                        <div class="fw-semibold mb-2"><i class="las la-file-pdf text-danger"></i> {{ basename($data->berkas_hasil) }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ $linkBerkasHasil }}" target="_blank" class="btn btn-soft-primary btn-sm"><i class="las la-eye"></i> Lihat File</a>
                            <a href="{{ $linkBerkasHasil }}" download class="btn btn-soft-success btn-sm"><i class="las la-download"></i> Download</a>
                        </div>
                    </div>
                </div>
            </div>
            @if($linkBerkasHasilEksternal)
                <div class="mb-3 border rounded p-3 bg-light">
                    <div class="text-muted small mb-1">Link Berkas Hasil dari Staf</div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <input type="text" class="form-control berkas-link-control flex-grow-1" value="{{ $linkBerkasHasilEksternal }}" readonly>
                        <a href="{{ $linkBerkasHasilEksternal }}" target="_blank" class="btn btn-soft-primary btn-sm"><i class="las la-external-link-alt"></i> Buka Link</a>
                    </div>
                    <div class="text-muted small mt-1">Link ini dapat berupa Google Drive, OneDrive, SharePoint, Dropbox, atau penyimpanan cloud lainnya.</div>
                </div>
            @endif
            @if($linkBerkasHasil)
                <div class="mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <div class="fw-bold"><i class="las la-file-pdf text-danger"></i> Preview Berkas Hasil Penugasan</div>
                            <div class="text-muted small">Administrator dapat membaca isi PDF langsung tanpa membuka tab baru.</div>
                        </div>
                    </div>
                    <input type="text" class="form-control berkas-link-control mb-2" value="{{ $linkBerkasHasil }}" readonly>
                    <div class="pdf-preview-box">
                        <iframe src="{{ $linkBerkasHasil }}#toolbar=1&navpanes=0" class="pdf-preview-frame"></iframe>
                    </div>
                    <div class="pdf-mobile-note alert alert-light border d-none mt-2 mb-0">Preview PDF disembunyikan pada layar kecil agar halaman lebih ringan. Gunakan tombol <strong>Lihat File</strong> atau <strong>Download</strong>.</div>
                </div>
            @endif
            @if($statusLabel == 'Selesai')
                @php $lastVerifikasi = isset($riwayatVerifikasi) && count($riwayatVerifikasi) ? $riwayatVerifikasi->first() : null; @endphp
                <div class="alert alert-success border-0 shadow-sm d-flex gap-2 align-items-start">
                    <i class="las la-lock fs-3"></i>
                    <!-- <div><strong>Hasil sudah disetujui.</strong><br>Verifikasi bersifat final. Tombol Setujui/Tolak dinonaktifkan untuk menjaga audit trail.</div> -->
                </div>
                <div class="border rounded p-3 bg-light">
                    <div class="row g-3">
                        <div class="col-md-4"><div class="text-muted small">Status Verifikasi</div><div class="fw-bold text-success">Disetujui / Selesai</div></div>
                        <div class="col-md-4"><div class="text-muted small">Tanggal Verifikasi</div><div class="fw-semibold">{{ tanggal_jam_indonesia($lastVerifikasi->verified_at ?? ($data->verified_at ?? null)) }}</div></div>
                        <div class="col-md-4"><div class="text-muted small">Diverifikasi Oleh</div><div class="fw-semibold">{{ $lastVerifikasi->nama_verifikator ?? '-' }}</div></div>
                        <div class="col-12"><div class="text-muted small">Catatan Verifikasi</div><div class="fw-semibold">{{ $data->catatan_verifikasi ?? ($lastVerifikasi->catatan ?? 'Tidak ada catatan verifikasi.') }}</div></div>
                    </div>
                </div>
            @elseif($isAdministratorView && !$isSuperAdminView)
                <div class="alert alert-light border d-flex gap-2 align-items-start"><i class="las la-info-circle fs-4"></i><div>Gunakan tombol <strong>Setujui Hasil</strong> jika pekerjaan sudah sesuai. Gunakan <strong>Tolak / Minta Revisi</strong> jika staf perlu mengunggah perbaikan.</div></div>
                <form action="{{ url('penugasan-staf/verifikasi/'.$data->uuid) }}" method="POST" class="border rounded p-3 bg-white" id="form-verifikasi-hasil">
                    {{ csrf_field() }}
                    <input type="hidden" name="aksi_verifikasi" id="aksi_verifikasi_value" value="">
                    <div class="mb-3">
                        <label class="form-label">Catatan Verifikasi untuk Staf</label>
                        <textarea name="catatan_verifikasi" class="form-control" rows="4" placeholder="Isi catatan persetujuan atau alasan revisi jika hasil ditolak.">{{ $data->catatan_verifikasi ?? '' }}</textarea>
                        <div class="form-text">Jika ditolak, catatan ini tampil pada halaman pengguna sebagai arahan perbaikan.</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 justify-content-end sticky-verification-actions">
                        <button type="submit" name="aksi" value="tolak" class="btn btn-danger" onclick="document.getElementById('aksi_verifikasi_value').value='tolak'; return confirm('Tolak hasil penugasan dan kembalikan ke pegawai untuk revisi?')"><i class="las la-times-circle"></i> Tolak / Minta Revisi</button>
                        <button type="submit" name="aksi" value="setujui" class="btn btn-success" onclick="document.getElementById('aksi_verifikasi_value').value='setujui'; return confirm('Setujui hasil penugasan ini?')"><i class="las la-check-circle"></i> Setujui Hasil</button>
                    </div>
                </form>
            @else
                @php $lastVerifikasi = isset($riwayatVerifikasi) && count($riwayatVerifikasi) ? $riwayatVerifikasi->first() : null; @endphp
                <div class="border rounded p-3 bg-light">
                    <div class="row g-3">
                        <div class="col-md-4"><div class="text-muted small">Status Verifikasi</div><div class="fw-bold">{{ $lastVerifikasi->status_verifikasi ?? $statusLabel }}</div></div>
                        <div class="col-md-4"><div class="text-muted small">Tanggal Verifikasi</div><div class="fw-semibold">{{ tanggal_jam_indonesia($lastVerifikasi->verified_at ?? ($data->verified_at ?? null)) }}</div></div>
                        <div class="col-md-4"><div class="text-muted small">Diverifikasi Oleh</div><div class="fw-semibold">{{ $lastVerifikasi->nama_verifikator ?? '-' }}</div></div>
                        <div class="col-12"><div class="text-muted small">Catatan Verifikasi</div><div class="fw-semibold">{{ $data->catatan_verifikasi ?? ($lastVerifikasi->catatan ?? 'Belum ada catatan verifikasi.') }}</div></div>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
@endif

@if($isPenggunaView && $isDelegatedView)
<div class="card mb-3 border-0 shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h5 class="card-title mb-1"><span class="form-section-title mb-0"><span>1</span> Hasil Penugasan</span></h5>
            <div class="text-muted small">Area utama pengguna untuk melihat status, link berkas, preview PDF, dan mengirim hasil penugasan.</div>
        </div>
        <span class="badge bg-secondary">{{ $statusLabel }}</span>
    </div>
    <div class="card-body">
        @if($penggunaDitolak)
            <div class="alert alert-warning border-0 shadow-sm"><strong>Perlu Revisi.</strong> Silakan baca catatan Administrator, perbaiki file, lalu unggah kembali hasil penugasan.</div>
        @elseif($penggunaMenungguVerifikasi)
            <div class="alert alert-info border-0 shadow-sm"><strong>Menunggu Verifikasi.</strong> File sudah terkirim dan sedang menunggu pemeriksaan Administrator.</div>
        @elseif($penggunaSelesai)
            <div class="alert alert-success border-0 shadow-sm"><strong>Selesai.</strong> Hasil penugasan sudah disetujui Administrator.</div>
        @else
            <div class="alert alert-light border shadow-sm"><strong>Belum dikirim.</strong> Isi ringkasan hasil dan unggah file PDF untuk mengirim hasil penugasan.</div>
        @endif
        <div class="row g-3 mb-3">
            <div class="col-lg-3">
                <div class="border rounded p-3 h-100 bg-light">
                    <div class="text-muted small mb-1">Status Tugas</div>
                    <div class="fw-bold fs-5">{{ $statusLabel }}</div>
                    <div class="text-muted small mt-2">Status ini menunjukkan posisi hasil penugasan Anda saat ini.</div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small mb-1">Catatan/Ringkasan Hasil</div>
                    <div class="fw-semibold">{{ $data->hasil_laporan ? $data->hasil_laporan : 'Belum ada ringkasan hasil.' }}</div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small mb-1">Link Berkas Hasil</div>
                    @if($linkBerkasHasilEksternal)
                        <div class="d-grid gap-2">
                            <a href="{{ $linkBerkasHasilEksternal }}" target="_blank" class="btn btn-soft-primary btn-sm"><i class="las la-external-link-alt"></i> Buka Link Berkas</a>
                            <input type="text" class="form-control berkas-link-control" value="{{ $linkBerkasHasilEksternal }}" readonly>
                        </div>
                    @else
                        <div class="text-muted">Belum ada link berkas hasil.</div>
                    @endif
                </div>
            </div>
            <div class="col-lg-3">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small mb-1">File Hasil PDF</div>
                    @if(isset($data->berkas_hasil) && $data->berkas_hasil)
                        <div class="fw-semibold mb-2"><i class="las la-file-pdf text-danger"></i> {{ basename($data->berkas_hasil) }}</div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <a href="{{ $linkBerkasHasil }}" target="_blank" class="btn btn-soft-primary btn-sm"><i class="las la-eye"></i> Lihat File</a>
                            <a href="{{ $linkBerkasHasil }}" download class="btn btn-soft-success btn-sm"><i class="las la-download"></i> Download</a>
                        </div>
                        <label class="form-label small text-muted mb-1">Link Berkas</label>
                        <input type="text" class="form-control berkas-link-control" value="{{ $linkBerkasHasil }}" readonly>
                    @else
                        <div class="text-muted">Belum ada file hasil yang diunggah.</div>
                    @endif
                </div>
            </div>
        </div>

        @if($linkBerkasHasil)
            <div class="mb-3">
                <div class="fw-bold mb-2"><i class="las la-file-pdf text-danger"></i> Preview PDF Hasil Penugasan</div>
                <div class="pdf-preview-box">
                    <iframe src="{{ $linkBerkasHasil }}#toolbar=1&navpanes=0" class="pdf-preview-frame"></iframe>
                </div>
            </div>
        @endif

        @if(!empty($data->catatan_verifikasi) && $statusLabel == 'Ditolak')
            <div class="alert alert-warning"><strong>Catatan Revisi Administrator:</strong><br>{{ $data->catatan_verifikasi }}</div>
        @endif

        @if($penggunaMenungguVerifikasi)
            <div class="alert alert-warning mb-0">Upload ulang dikunci sementara karena hasil penugasan sedang menunggu verifikasi Administrator.</div>
        @elseif($penggunaSelesai)
            <div class="alert alert-success mb-0">Hasil penugasan sudah disetujui. Tidak perlu unggah ulang.</div>
        @elseif($penggunaBolehUpload)
            <form action="{{ url('penugasan-staf/upload-hasil/'.$data->uuid) }}" method="POST" enctype="multipart/form-data" class="border rounded p-3 bg-white">
                {{ csrf_field() }}
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Catatan/Ringkasan Hasil Penugasan</label>
                        <textarea name="hasil_laporan" class="form-control" rows="4" placeholder="Tuliskan catatan singkat hasil pekerjaan yang sudah dilakukan agar Administrator mudah memeriksa.">{{ $data->hasil_laporan }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Link Berkas Hasil</label>
                        <input type="url" name="link_berkas_hasil" class="form-control" value="{{ old('link_berkas_hasil', $data->link_berkas_hasil ?? '') }}" placeholder="https://drive.google.com/...">
                        <div class="form-text">Opsional. Isi jika berkas hasil juga tersedia di Google Drive, OneDrive, SharePoint, Dropbox, atau penyimpanan cloud lainnya.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Upload Berkas Hasil PDF</label>
                        <input type="file" name="berkas_hasil" class="form-control" accept="application/pdf" required>
                        <div class="form-text">Format PDF, maksimal 25 MB. Jika status Ditolak, unggah file revisi di sini.</div>
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-success"><i class="las la-upload"></i> Kirim Hasil ke Administrator</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>
@endif

<form action="{{ url('penugasan-staf/update') }}" method="POST" enctype="multipart/form-data">
    {{ csrf_field() }}
    <input type="hidden" name="uuid" value="{{ $data->uuid }}">

    <div class="row g-3 detail-card-compact">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-1"><span class="form-section-title mb-0"><span>{{ $noInfo }}</span> Informasi Surat</span></h5>
                    <div class="text-muted small">Data surat penugasan dari Administrator.</div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nomor Surat</label><input type="text" name="nomor_surat" class="form-control" value="{{ $data->nomor_surat }}" {{ $readonlySurat ? 'readonly' : 'required' }}></div>
                        <div class="col-md-6"><label class="form-label">Tanggal Surat</label>@if($readonlySurat)<input type="text" class="form-control" value="{{ tanggal_indonesia($data->tanggal_surat) }}" readonly><input type="hidden" name="tanggal_surat" value="{{ $data->tanggal_surat }}">@else<input type="date" name="tanggal_surat" class="form-control" value="{{ $data->tanggal_surat }}" required>@endif</div>
                        <div class="col-md-6"><label class="form-label">Tanggal Mulai</label>@if($readonlySurat)<input type="text" class="form-control" value="{{ tanggal_indonesia($data->tanggal_mulai) }}" readonly><input type="hidden" name="tanggal_mulai" value="{{ $data->tanggal_mulai }}">@else<input type="date" name="tanggal_mulai" class="form-control" value="{{ $data->tanggal_mulai }}">@endif</div>
                        <div class="col-md-6"><label class="form-label">Tanggal Sampai</label>@if($readonlySurat)<input type="text" class="form-control" value="{{ tanggal_indonesia($data->tanggal_sampai) }}" readonly><input type="hidden" name="tanggal_sampai" value="{{ $data->tanggal_sampai }}">@else<input type="date" name="tanggal_sampai" class="form-control" value="{{ $data->tanggal_sampai }}">@endif</div>
                        <div class="col-md-6">
                            <label class="form-label">Metode Notifikasi WhatsApp</label>
                            <select name="metode_notif_wa" class="form-control" {{ $readonlySurat ? 'disabled' : '' }}>
                                <option value="wablas" {{ ($data->metode_notif_wa ?? 'wablas') == 'wablas' ? 'selected' : '' }}>Kirim otomatis via Wablas</option>
                                <option value="manual" {{ ($data->metode_notif_wa ?? '') == 'manual' ? 'selected' : '' }}>Siapkan link WA manual</option>
                                <option value="none" {{ ($data->metode_notif_wa ?? '') == 'none' ? 'selected' : '' }}>Tidak kirim WA</option>
                            </select>
                            @if($readonlySurat)<input type="hidden" name="metode_notif_wa" value="{{ $data->metode_notif_wa ?? 'wablas' }}">@endif
                        </div>
                        <div class="col-12"><label class="form-label">Uraian</label><textarea name="uraian" class="form-control" rows="4" {{ $readonlySurat ? 'readonly' : '' }}>{{ $data->uraian }}</textarea></div>
                        @if(isset($data->keterangan) && $data->keterangan)
                        <div class="col-12"><label class="form-label">Catatan/Keterangan Surat</label><textarea class="form-control" rows="3" readonly>{{ $data->keterangan }}</textarea><div class="form-text">Catatan ini berasal dari informasi surat, bukan catatan hasil dari staf.</div></div>
                        @endif
                        <div class="col-12">
                            <label class="form-label">Berkas Administrator / Surat PDF</label>
                            @if(!$readonlySurat)
                                <input type="file" name="berkas_administrator" class="form-control" accept="application/pdf">
                                <div class="form-text">Maksimal 10 MB. File tersimpan di storage public.</div>
                            @endif
                            @if(isset($data->berkas_administrator) && $data->berkas_administrator)
                                <div class="mt-2"><a href="{{ asset('storage/'.$data->berkas_administrator) }}" target="_blank" class="btn btn-soft-primary btn-sm btn-action"><i class="las la-file-pdf"></i><span>Lihat Berkas Admin</span></a></div>
                            @else
                                <div class="text-muted small mt-2">Belum ada berkas admin.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card h-100" id="delegasi-card">
                <div class="card-header">
                    <h5 class="card-title mb-1"><span class="form-section-title mb-0"><span>{{ $noDelegasi }}</span> Delegasi</span></h5>
                    <div class="text-muted small">Pegawai penerima tugas dan instruksi kerja.</div>
                    <div class="mt-2"><span class="badge bg-secondary">Status: {{ $statusLabel }}</span></div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Pegawai Delegasi</label>
                            <select name="pegawai_delegasi" class="form-control" disabled>
                                <option value="">Belum didelegasikan</option>
                                @foreach($pegawaiList as $p)
                                    <option value="{{ $p->id }}" {{ (string)$data->pegawai_delegasi === (string)$p->id ? 'selected' : '' }}>{{ $p->nama }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="pegawai_delegasi" value="{{ $data->pegawai_delegasi }}">
                        </div>
                        <div class="col-12"><label class="form-label">Tanggal Delegasi</label><input type="text" class="form-control" value="{{ tanggal_indonesia($data->tanggal_delegasi) }}" readonly><input type="hidden" name="tanggal_delegasi" value="{{ $data->tanggal_delegasi }}"></div>
                        <div class="col-12"><label class="form-label">Isi Delegasi Penugasan</label><textarea name="isi_delegasi_penugasan" class="form-control" rows="8" readonly>{{ $data->isi_delegasi_penugasan }}</textarea></div>
                    </div>
                </div>
            </div>
        </div>


    </div>
</form>



@if(!$isPenggunaView)
<div class="card mt-3 border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0"><span class="form-section-title mb-0"><span>{{ $noRiwayat }}</span> Timeline Aktivitas</span></h5>
        <div class="text-muted small">Urutan aktivitas penting terkait penugasan ini.</div>
    </div>
    <div class="card-body">
        <div class="notif-timeline">
            @forelse($riwayatNotifikasi ?? [] as $n)
                <div class="notif-item d-flex flex-wrap justify-content-between gap-2 align-items-start">
                    <div>
                        <div class="text-muted small mb-1"><i class="las la-clock"></i> {{ tanggal_jam_indonesia($n->created_at ?? null) }}</div>
                        <div class="fw-bold">{{ $n->judul ?? '-' }}</div>
                        <div class="text-muted small">{{ $n->isi ?? '' }}</div>
                    </div>
                    <span class="badge bg-{{ (isset($n->dibaca) && $n->dibaca) ? 'success' : 'warning text-dark' }}">{{ (isset($n->dibaca) && $n->dibaca) ? 'Dibaca' : 'Belum Dibaca' }}</span>
                </div>
            @empty
                <div class="text-center text-muted py-3">Belum ada timeline aktivitas.</div>
            @endforelse
        </div>
    </div>
</div>
@endif

@endsection

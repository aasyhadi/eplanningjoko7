@extends('layout')
@section('pagetitle')
    DASHBOARD
@endsection

@section('content')
@php
    $user = Auth::user();
    $namaUser = $user ? ($user->nama_pengguna ?? $user->name ?? 'Pengguna') : 'Pengguna';
    $roleUser = ($isSuperAdmin ?? false) ? 'Super Admin' : (($isAdministrator ?? false) ? 'Administrator' : 'Pengguna');
    $jam = (int) date('H');
    $salam = $jam < 11 ? 'Selamat Pagi' : ($jam < 15 ? 'Selamat Siang' : ($jam < 18 ? 'Selamat Sore' : 'Selamat Malam'));
    $perluTindakan = ($totalMenungguVerifikasi ?? 0) + ($totalBelumDelegasi ?? 0) + ($totalWaGagal ?? 0);

    $statusBadgeHome = function($status){
        $s = trim((string) $status);
        $lower = strtolower($s);
        if ($s === '') return '<span class="badge badge-status badge-draft">Belum Ada Status</span>';
        if (strpos($lower, 'selesai') !== false || strpos($lower, 'disetujui') !== false) return '<span class="badge badge-status badge-success-soft">'.$s.'</span>';
        if (strpos($lower, 'verifikasi') !== false) return '<span class="badge badge-status badge-process">'.$s.'</span>';
        if (strpos($lower, 'delegasi') !== false) return '<span class="badge badge-status badge-info-soft">'.$s.'</span>';
        if (strpos($lower, 'tolak') !== false) return '<span class="badge badge-status badge-danger-soft">'.$s.'</span>';
        if (strpos($lower, 'draft') !== false || strpos($lower, 'belum') !== false) return '<span class="badge badge-status badge-waiting">'.$s.'</span>';
        return '<span class="badge badge-status badge-draft">'.$s.'</span>';
    };
@endphp

<div class="dashboard-v2">
    <div class="welcome-card-v2 mb-3">
        <div class="welcome-text">
            <div class="welcome-kicker">JOKOPRIHATIN.COM</div>
            <h1>{{ $salam }}, {{ $namaUser }}</h1>
            <p>{{ $roleUser }} · Ringkasan pekerjaan dan layanan hari ini.</p>
            <div class="welcome-alert">
                <i class="las la-bell"></i>
                <span><strong>{{ number_format($perluTindakan,0,',','.') }}</strong> item perlu perhatian</span>
            </div>
        </div>
        <div class="welcome-icon d-none d-md-flex"><i class="las la-clipboard-check"></i></div>
    </div>

    @if($isPengguna ?? false)
    <div class="kpi-grid-v2 mb-3">
        <a href="{{ url('penugasan-staf/aktif') }}" class="kpi-card-v2">
            <span class="kpi-icon bg-blue"><i class="las la-clipboard-list"></i></span>
            <strong>{{ number_format($totalPenugasan ?? 0,0,',','.') }}</strong>
            <small>Tugas Saya</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif?status_tugas_pengguna=belum_selesai') }}" class="kpi-card-v2 warning">
            <span class="kpi-icon bg-yellow"><i class="las la-envelope"></i></span>
            <strong>{{ number_format($totalBelumDibaca ?? 0,0,',','.') }}</strong>
            <small>Belum Dibaca</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif?status_tugas_pengguna=selesai') }}" class="kpi-card-v2 success">
            <span class="kpi-icon bg-green"><i class="las la-check-circle"></i></span>
            <strong>{{ number_format($totalSelesai ?? 0,0,',','.') }}</strong>
            <small>Selesai</small>
        </a>
        <a href="{{ url('notifikasi') }}" class="kpi-card-v2 info">
            <span class="kpi-icon bg-purple"><i class="las la-bell"></i></span>
            <strong>{{ number_format($totalNotifikasi ?? 0,0,',','.') }}</strong>
            <small>Notifikasi</small>
        </a>
    </div>
    @elseif($isAdministrator ?? false)
    <div class="kpi-grid-v2 mb-3">
        <a href="{{ url('penugasan-staf/aktif') }}" class="kpi-card-v2">
            <span class="kpi-icon bg-blue"><i class="las la-clipboard-list"></i></span>
            <strong>{{ number_format($totalPenugasan ?? 0,0,',','.') }}</strong>
            <small>Penugasan</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif?status=draft') }}" class="kpi-card-v2 warning">
            <span class="kpi-icon bg-yellow"><i class="las la-hourglass-half"></i></span>
            <strong>{{ number_format($totalBelumDelegasi ?? 0,0,',','.') }}</strong>
            <small>Menunggu Delegasi</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif?status_delegasi=sudah') }}" class="kpi-card-v2 info">
            <span class="kpi-icon bg-purple"><i class="las la-user-check"></i></span>
            <strong>{{ number_format($totalDidelegasikan ?? 0,0,',','.') }}</strong>
            <small>Didelegasikan</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif?status=menunggu_verifikasi') }}" class="kpi-card-v2 danger">
            <span class="kpi-icon bg-red"><i class="las la-clipboard-check"></i></span>
            <strong>{{ number_format($totalMenungguVerifikasi ?? 0,0,',','.') }}</strong>
            <small>Perlu Verifikasi</small>
        </a>
    </div>
    @else
    <div class="kpi-grid-v2 mb-3">
        <a href="{{ url('master-pegawai') }}" class="kpi-card-v2">
            <span class="kpi-icon bg-blue"><i class="las la-users"></i></span>
            <strong>{{ number_format($totalPegawai ?? 0,0,',','.') }}</strong>
            <small>Pegawai</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif') }}" class="kpi-card-v2 info">
            <span class="kpi-icon bg-purple"><i class="las la-clipboard-list"></i></span>
            <strong>{{ number_format($totalPenugasan ?? 0,0,',','.') }}</strong>
            <small>Penugasan</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif?status=draft') }}" class="kpi-card-v2 warning">
            <span class="kpi-icon bg-yellow"><i class="las la-hourglass-half"></i></span>
            <strong>{{ number_format($totalBelumDelegasi ?? 0,0,',','.') }}</strong>
            <small>Menunggu Delegasi</small>
        </a>
        <a href="{{ url('penugasan-staf/aktif?status_delegasi=sudah') }}" class="kpi-card-v2 success">
            <span class="kpi-icon bg-green"><i class="las la-user-check"></i></span>
            <strong>{{ number_format($totalDidelegasikan ?? 0,0,',','.') }}</strong>
            <small>Penugasan Aktif</small>
        </a>
        <a href="{{ url('master-pegawai?akun=sudah') }}" class="kpi-card-v2">
            <span class="kpi-icon bg-blue"><i class="las la-user-lock"></i></span>
            <strong>{{ number_format($totalUser ?? 0,0,',','.') }}</strong>
            <small>Total User</small>
        </a>
        <a href="{{ url('notifikasi') }}" class="kpi-card-v2 info">
            <span class="kpi-icon bg-purple"><i class="las la-bell"></i></span>
            <strong>{{ number_format($totalNotifikasi ?? 0,0,',','.') }}</strong>
            <small>Notifikasi</small>
        </a>
        <a href="{{ url('notifikasi?status=belum') }}" class="kpi-card-v2 danger">
            <span class="kpi-icon bg-red"><i class="las la-exclamation-triangle"></i></span>
            <strong>{{ number_format($totalWaGagal ?? 0,0,',','.') }}</strong>
            <small>WA/Notif Cek</small>
        </a>
        <a href="{{ url('backup-lengkap') }}" class="kpi-card-v2 success">
            <span class="kpi-icon bg-green"><i class="las la-cloud-download-alt"></i></span>
            <strong><i class="las la-history"></i></strong>
            <small>Backup Lengkap</small>
        </a>
    </div>
    @endif

    @if(!($isPengguna ?? false))
    <div class="quick-action-card mb-3">
        <div class="section-heading-v2">
            <div>
                <span>Akses Cepat</span>
                <strong>Buka fitur utama tanpa mencari menu</strong>
            </div>
        </div>
        <div class="quick-action-grid">
            <a href="{{ url('penugasan-staf/create') }}"><i class="las la-plus-circle"></i><span>Buat Penugasan</span></a>
            <a href="{{ url('penugasan-staf/aktif') }}"><i class="las la-clipboard-list"></i><span>Monitoring</span></a>
            <a href="{{ url('master-pegawai') }}"><i class="las la-users"></i><span>Data Pegawai</span></a>
            <a href="{{ url('notifikasi') }}"><i class="las la-bell"></i><span>Notifikasi</span></a>
        </div>
    </div>
    @endif

    <div class="attention-card-v2 mb-3">
        <div class="attention-title"><i class="las la-exclamation-circle"></i><span>Perlu Perhatian</span></div>
        <div class="attention-list">
            <a href="{{ url('penugasan-staf/aktif?status=menunggu_verifikasi') }}"><strong>{{ number_format($totalMenungguVerifikasi ?? 0,0,',','.') }}</strong><span>Menunggu Verifikasi</span></a>
            <a href="{{ url('penugasan-staf/aktif?status=draft') }}"><strong>{{ number_format($totalBelumDelegasi ?? 0,0,',','.') }}</strong><span>Menunggu Delegasi</span></a>
            <a href="{{ url('notifikasi?status=belum') }}"><strong>{{ number_format($totalWaGagal ?? 0,0,',','.') }}</strong><span>WA/Notif Perlu Cek</span></a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card card-elevated h-100 dashboard-list-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">{{ ($isPengguna ?? false) ? 'Penugasan Saya' : 'Penugasan Terbaru' }}</h5>
                    <a href="{{ url('penugasan-staf/aktif') }}" class="btn btn-sm btn-soft-primary">Lihat Semua</a>
                </div>
                <div class="card-body p-0">
                    <div class="dashboard-task-list">
                        @forelse(($penugasanTerbaru ?? []) as $row)
                        <a href="{{ url('penugasan-staf/view/'.$row->uuid) }}" class="task-card-mobile">
                            <div class="task-card-icon"><i class="las la-file-alt"></i></div>
                            <div class="task-card-content">
                                <div class="task-card-top">
                                    <strong>{{ $row->nomor_surat ?: 'Tanpa Nomor Surat' }}</strong>
                                    <small>{{ $row->tanggal_surat ?: '-' }}</small>
                                </div>
                                <p>{{ $row->uraian ?: '-' }}</p>
                                <div class="task-card-bottom">
                                    {!! $statusBadgeHome($row->status_tugas ?? '') !!}
                                    <span>Detail <i class="las la-arrow-right"></i></span>
                                </div>
                            </div>
                        </a>
                        @empty
                        <div class="empty-state m-3">
                            <i class="las la-folder-open"></i>
                            <strong>Belum ada penugasan</strong>
                            <span>Klik tombol Buat Penugasan untuk memulai.</span>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card card-elevated h-100 dashboard-list-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">{{ ($isPengguna ?? false) ? 'Notifikasi Saya' : 'Aktivitas / Rencana Terbaru' }}</h5>
                    <a href="{{ ($isPengguna ?? false) ? url('notifikasi') : url('rencana-belanja') }}" class="btn btn-sm btn-soft-primary">Buka</a>
                </div>
                <div class="card-body p-0">
                    <div class="dashboard-task-list">
                        @if($isPengguna ?? false)
                            @forelse(($notifikasiTerbaru ?? []) as $row)
                            <div class="activity-item-v2">
                                <span class="activity-dot bg-blue"></span>
                                <div>
                                    <strong>{{ $row->judul ?? 'Notifikasi' }}</strong>
                                    <p>{{ $row->isi ?? '-' }}</p>
                                    <small>{{ $row->created_at ?? '-' }}</small>
                                </div>
                            </div>
                            @empty
                            <div class="empty-state m-3"><i class="las la-bell-slash"></i><strong>Belum ada notifikasi</strong><span>Semua notifikasi sudah dibaca.</span></div>
                            @endforelse
                        @else
                            @forelse(($rencanaTerbaru ?? []) as $row)
                            <div class="activity-item-v2">
                                <span class="activity-dot bg-green"></span>
                                <div>
                                    <strong>{{ $row->uraian_kegiatan ?? '-' }}</strong>
                                    <p>{{ $row->kode ?? '-' }} · {{ number_format($row->vol ?? 0,0,',','.') }} {{ $row->sat ?? '' }}</p>
                                    <small>Rp {{ number_format($row->total ?? 0,0,',','.') }}</small>
                                </div>
                            </div>
                            @empty
                            <div class="empty-state m-3"><i class="las la-receipt"></i><strong>Belum ada rencana belanja</strong><span>Data terbaru akan tampil di sini.</span></div>
                            @endforelse
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

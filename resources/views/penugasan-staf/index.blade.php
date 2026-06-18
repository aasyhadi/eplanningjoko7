<?php $main_path = Request::segment(1); loadHelper('akses'); ?>
@extends('layout')
@section('pagetitle') {{ strtoupper($pagetitle ?? 'PENUGASAN STAF') }} @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">{{ ($jenisPenugasan ?? 'aktif') == 'arsip' ? 'Modul Arsip' : 'Modul Program Kerja' }} <i class="las la-angle-right"></i> {{ ($jenisPenugasan ?? 'aktif') == 'arsip' ? 'Arsip Penugasan Staf' : 'Penugasan' }}</div>
        <h1>{{ $pagetitle ?? 'Penugasan Staf' }}</h1>
        <p>{{ $smalltitle ?? 'Administrator membuat dan mendelegasikan penugasan staf. Super Admin hanya monitoring.' }}</p>
    </div>
    @if(($jenisPenugasan ?? 'aktif') == 'aktif' && ($isAdministrator ?? false) && !($isSuperAdmin ?? false) && ucc())
        <a href="{{ url('penugasan-staf/create') }}" class="btn btn-success btn-lg"><i class="la la-plus-circle"></i> Tambah Surat</a>
    @endif
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            @if(($jenisPenugasan ?? 'aktif') == 'arsip')
                <strong><i class="las la-archive"></i> Modul Arsip</strong>
                <div class="small text-muted">Arsip hanya berisi penugasan yang sudah selesai dan tidak memerlukan tindakan operasional.</div>
            @else
                <strong><i class="las la-tasks"></i> Modul Penugasan</strong>
                <div class="small text-muted">Penugasan Aktif hanya berisi pekerjaan yang masih perlu diproses.</div>
            @endif
        </div>
        <div>
            @if(($jenisPenugasan ?? 'aktif') == 'arsip')
                <a href="{{ url('penugasan-staf/aktif') }}" class="btn btn-outline-primary"><i class="las la-tasks"></i> Ke Penugasan Aktif</a>
            @else
                <a href="{{ url('arsip/penugasan-staf') }}" class="btn btn-outline-primary"><i class="las la-archive"></i> Ke Arsip Penugasan</a>
            @endif
        </div>
    </div>
</div>

@if(($jenisPenugasan ?? 'aktif') == 'arsip')
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Total Arsip</span><strong>{{ number_format($totalPenugasanList ?? 0,0,',','.') }}</strong><i class="las la-archive"></i></div></div>
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Arsip Bulan Ini</span><strong>{{ number_format($totalArsipBulanIni ?? 0,0,',','.') }}</strong><i class="las la-calendar-check"></i></div></div>
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Arsip Tahun Ini</span><strong>{{ number_format($totalArsipTahunIni ?? 0,0,',','.') }}</strong><i class="las la-calendar"></i></div></div>
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Berkas Hasil</span><strong>{{ number_format($totalArsipBerkasHasil ?? 0,0,',','.') }}</strong><i class="las la-file-pdf"></i></div></div>
</div>
@else
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Total Aktif</span><strong>{{ number_format($totalPenugasanList ?? 0,0,',','.') }}</strong><i class="las la-clipboard-list"></i></div></div>
    @if(($isPengguna ?? false))
        <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Tugas Baru</span><strong>{{ number_format($totalTugasBaruList ?? 0,0,',','.') }}</strong><i class="las la-bell"></i></div></div>
        <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Sedang Dikerjakan</span><strong>{{ number_format($totalDikerjakanList ?? 0,0,',','.') }}</strong><i class="las la-running"></i></div></div>
        <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Menunggu Verifikasi</span><strong>{{ number_format($totalMenungguVerifikasiList ?? 0,0,',','.') }}</strong><i class="las la-hourglass-half"></i></div></div>
    @else
        <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Belum Didelegasikan</span><strong>{{ number_format($totalBelumDelegasiList ?? 0,0,',','.') }}</strong><i class="las la-hourglass-half"></i></div></div>
        <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Sudah Didelegasikan</span><strong>{{ number_format($totalSudahDelegasiList ?? 0,0,',','.') }}</strong><i class="las la-user-check"></i></div></div>
        <div class="col-xl-3 col-md-6 col-12"><div class="stat-card"><span>Menunggu Verifikasi</span><strong>{{ number_format($totalMenungguVerifikasiList ?? 0,0,',','.') }}</strong><i class="las la-clipboard-check"></i></div></div>
    @endif
</div>
@endif
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm table-card">
            <div class="card-body">
                <div class="row g-2 mb-3 align-items-end">
                    @if(($isPengguna ?? false))
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label mb-1">Status Tugas</label>
                        <select id="filter_status_tugas_pengguna" class="form-control">
                            <option value="">Semua Tugas</option>
                            @if(($jenisPenugasan ?? 'aktif') == 'aktif')
                                <option value="belum_selesai">Belum Selesai</option>
                            @else
                                <option value="selesai">Sudah Selesai</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-8 col-lg-9 text-muted small">
                        @if(($jenisPenugasan ?? 'aktif') == 'arsip')
                            Arsip Tugas Saya hanya menampilkan penugasan yang sudah selesai.
                        @else
                            Gunakan filter untuk memisahkan tugas yang sudah selesai dan belum selesai.
                        @endif
                    </div>
                    @else
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label mb-1">Status Delegasi</label>
                        <select id="filter_status_delegasi" class="form-control">
                            <option value="">Semua Delegasi</option>
                            <option value="belum">Belum Didelegasikan</option>
                            <option value="sudah">Sudah Didelegasikan</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label mb-1">Status Penugasan</label>
                        <select id="filter_status_proses" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="draft">Draft / Menunggu Delegasi</option>
                            <option value="didelegasikan">Didelegasikan</option>
                            <option value="dikerjakan">Dikerjakan</option>
                            <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                            <option value="ditolak">Ditolak / Perlu Revisi</option>
                            @if(($jenisPenugasan ?? 'aktif') == 'arsip')
                                <option value="selesai">Selesai</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-4 col-lg-6 text-muted small">
                        @if(($jenisPenugasan ?? 'aktif') == 'arsip')
                            Arsip Penugasan Staf bersifat read-only. Gunakan pencarian tabel untuk nomor surat, perihal, atau staf.
                        @else
                            Gunakan filter untuk melihat surat berdasarkan delegasi dan status proses penugasan.
                        @endif
                    </div>
                    @endif
                </div>
                <table id="datatable" class="table table-hover align-middle" width="100%">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nomor Surat</th>
                            <th>Tanggal</th>
                            <th>Uraian</th>
                            <th>Pegawai</th>
                            @if(($isPengguna ?? false))
                            <th>Status Tugas</th>
                            @endif
                            <th>Tgl Delegasi</th>
                            <th>Detail</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('modal')
@if(($isAdministrator ?? false) && !($isSuperAdmin ?? false) && ucu())
<form id="form-delegasi" action="{{ url('penugasan-staf/update-delegasi') }}" method="POST">
    {{ csrf_field() }}
    {{ Html::mOpenLG('modal-delegasi','Delegasi Penugasan - Administrator') }}
    <input type="hidden" name="uuid" id="uuid">
    <div class="row">
        <div class="col-md-6 mb-3">
            <label>Pegawai Delegasi</label>
            <select name="pegawai_delegasi" id="pegawai_delegasi" class="form-control" required>
                <option value="">Pilih pegawai...</option>
                @foreach($list_group_pegawai as $p)
                    <option value="{{ $p->id }}" data-no_hp="{{ $p->no_hp }}">{{ $p->text }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3"><label>Tanggal Delegasi</label><input type="date" name="tanggal_delegasi" id="tanggal_delegasi" class="form-control" required></div>
        <div class="col-12 mb-3"><label>Isi Delegasi Penugasan</label><textarea name="isi_delegasi_penugasan" id="isi_delegasi_penugasan" class="form-control" rows="5"></textarea></div>
        <div class="col-12 mb-2">
            <label class="d-block">Metode Notifikasi WhatsApp</label>
            <div class="border rounded p-3 bg-light">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="metode_notif_wa" id="notif_wa_wablas" value="wablas" checked>
                    <label class="form-check-label" for="notif_wa_wablas">Kirim otomatis via Wablas</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="metode_notif_wa" id="notif_wa_manual" value="manual">
                    <label class="form-check-label" for="notif_wa_manual">Siapkan link WA manual</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="metode_notif_wa" id="notif_wa_none" value="none">
                    <label class="form-check-label" for="notif_wa_none">Tidak kirim WA</label>
                </div>
                <div class="small text-muted mt-2">Notif menubar tetap dibuat untuk staf. WhatsApp dapat dipilih sesuai kebutuhan Administrator.</div>
            </div>
        </div>
        <div class="col-12"><div id="wa-manual-result" class="alert alert-info d-none mb-0"></div></div>
    </div>
    {{ Html::mCloseSubmitLG('Simpan Delegasi') }}
</form>
@endif
@endsection

@section('js')
<script>
$(function(){
    var initialStatusDelegasi = "{{ request('status_delegasi') }}";
    var initialStatusTugasPengguna = "{{ request('status_tugas_pengguna') }}";
    var initialStatusProses = "{{ request('status') }}";
    if ($('#filter_status_delegasi').length && initialStatusDelegasi !== '') {
        $('#filter_status_delegasi').val(initialStatusDelegasi);
    }
    if ($('#filter_status_tugas_pengguna').length && initialStatusTugasPengguna !== '') {
        $('#filter_status_tugas_pengguna').val(initialStatusTugasPengguna);
    }
    if ($('#filter_status_proses').length && initialStatusProses !== '') {
        $('#filter_status_proses').val(initialStatusProses);
    }

    var tabel = $('#datatable').DataTable({
        processing:false,
        serverSide:true,
        responsive:false,
        ajax:{
            url:"{{ url('penugasan-staf/dt') }}",
            data:function(d){
                d.status_delegasi = $('#filter_status_delegasi').length ? $('#filter_status_delegasi').val() : '';
                d.status_tugas_pengguna = $('#filter_status_tugas_pengguna').length ? $('#filter_status_tugas_pengguna').val() : '';
                d.status = $('#filter_status_proses').length ? $('#filter_status_proses').val() : initialStatusProses;
                d.jenis_penugasan = "{{ $jenisPenugasan ?? 'aktif' }}";
            }
        },
        columns:[
            {data:'DT_RowIndex', orderable:false, searchable:false},
            {data:'nomor_surat'},
            {data:'tanggal_surat'},
            {data:'uraian'},
            {data:'pegawai', orderable:false, searchable:false},
            @if(($isPengguna ?? false))
            {data:'status_tugas_label', orderable:false, searchable:false},
            @endif
            {data:'tanggal_delegasi'},
            {data:'detail', orderable:false, searchable:false},
            {data:'action', orderable:false, searchable:false, className:'text-center'}
        ]
    });

    $('#filter_status_delegasi, #filter_status_tugas_pengguna, #filter_status_proses').on('change', function(){ tabel.ajax.reload(null, true); });

    function notifySuccess(msg){ if (typeof successNotify === 'function') { successNotify(msg); } else { alert(msg); } }
    function notifyError(msg){ if (typeof errorNotify === 'function') { errorNotify(msg); } else { alert(msg); } }

    @if(($isAdministrator ?? false) && !($isSuperAdmin ?? false) && ucu())
    $(document).on('click', '.btn-delegasi-penugasan', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        $('#form-delegasi')[0].reset();
        $('#wa-manual-result').addClass('d-none').html('');
        $('input[name="metode_notif_wa"][value="wablas"]').prop('checked', true);
        $('#form-delegasi #uuid').val(uuid);
        $.get("{{ url('penugasan-staf/get-data') }}/"+uuid, function(res){
            if(res.status){
                $('#form-delegasi #uuid').val(res.data.uuid);
                $('#pegawai_delegasi').val(res.data.pegawai_delegasi);
                $('#tanggal_delegasi').val(res.data.tanggal_delegasi || '{{ date('Y-m-d') }}');
                $('#isi_delegasi_penugasan').val(res.data.isi_delegasi_penugasan);
                var metodeWa = res.data.metode_notif_wa || 'wablas';
                $('input[name="metode_notif_wa"][value="'+metodeWa+'"]').prop('checked', true);
                $('#modal-delegasi').modal('show');
            } else { notifyError(res.message); }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal mengambil data penugasan.'); });
    });

    $('#form-delegasi').on('submit', function(e){
        e.preventDefault();
        var $form = $(this);
        $form.find('button[type=submit]').prop('disabled', true);
        $.ajax({
            url:$form.attr('action'), type:'POST', data:$form.serialize(), dataType:'json',
            success:function(res){
                $form.find('button[type=submit]').prop('disabled', false);
                if(res.status){
                    notifySuccess(res.message);
                    if(res.manual_link){
                        $('#wa-manual-result').removeClass('d-none').html('<strong>Link WA manual siap:</strong> <a href="'+res.manual_link+'" target="_blank" class="btn btn-sm btn-success ms-2"><i class="lab la-whatsapp"></i> Kirim WA Manual</a>');
                    } else {
                        $('#modal-delegasi').modal('hide');
                    }
                    tabel.ajax.reload(null,false);
                }
                else { notifyError(res.message); }
            },
            error:function(xhr){ $form.find('button[type=submit]').prop('disabled', false); console.log(xhr.responseText); notifyError('Gagal menyimpan delegasi.'); }
        });
    });
    @endif

    $(document).on('click', '.btn-delete-penugasan', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        if(!confirm('Apakah data penugasan ini akan dihapus?')){ return; }
        $.post("{{ url('penugasan-staf/delete') }}", {_token:'{{ csrf_token() }}', uuid:uuid}, function(res){
            if(res.status){ notifySuccess(res.message); tabel.ajax.reload(null,false); }
            else { notifyError(res.message); }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal menghapus data.'); });
    });
});
</script>
@endsection

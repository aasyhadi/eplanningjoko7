<?php
$main_path = Request::segment(1);
loadHelper('akses');
$list_status = json_decode(json_encode(array(
    array('value'=>'ASN','text'=>'ASN'),
    array('value'=>'CPNS','text'=>'CPNS'),
    array('value'=>'PPPK','text'=>'PPPK'),
    array('value'=>'NON ASN','text'=>'NON ASN')
)));
?>

@extends('layout')

@section('pagetitle') DATA PEGAWAI @endsection

@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">Data Master <i class="las la-angle-right"></i> Pegawai</div>
        <h1>Data Pegawai</h1>
        <p>Tambah pegawai, kelola data, dan reset password akun pengguna.</p>
    </div>
    @if(ucc())
        {{ Html::btnModal('<i class="la la-plus-circle"></i> Tambah Pegawai','modal-tambah','success') }}
    @endif
</div>
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm table-card">
            <div class="card-header bg-white border-0 d-none">
                <div>
                    <h4 class="card-title mb-1">Data Pegawai</h4>
                    <div class="text-muted">Tambah pegawai, kelola data, dan reset password akun pengguna.</div>
                </div>
                @if(ucc())
                    {{ Html::btnModal('<i class="la la-plus-circle"></i> Tambah Pegawai','modal-tambah','primary') }}
                @endif
            </div>
            <div class="card-body">
                <div class="alert alert-info py-2">
                    <strong>Info:</strong>&nbsp; Data pegawai menjadi master SDM. Akun login dikelola oleh Super Admin melalui tombol &nbsp;<strong>Kelola Akun</strong>.
                </div>
                <table id="datatable" class="table table-hover align-middle" width="100%">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Nama</th>
                            <th>NIP</th>
                            <th>Email / Username</th>
                            <th>No HP</th>
                            <th>Status Pegawai</th>
                            <th>Status Akun</th>
                            <th>Role</th>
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
@if(ucc())
{{ Form::bsOpen('form-tambah', url($main_path.'/insert')) }}
{{ Html::mOpenLG('modal-tambah','Tambah Pegawai') }}
<div class="row">
    {{ Form::bsTextField('Nama','nama','',true,'md-8') }}
    {{ Form::bsTextField('NIP','nip','',false,'md-4') }}
    {{ Form::bsTextField('Email / Username','email','',false,'md-6') }}
    {{ Form::bsTextField('No HP','no_hp','',false,'md-4') }}
    {{ Form::bsSelect2('Status','status',$list_status,'ASN',true,'md-4') }}
</div>
{{ Html::mCloseSubmitLG('Simpan') }}
{{ Form::bsClose() }}
@endif

@if(ucu())
{{ Form::bsOpen('form-edit', url($main_path.'/update')) }}
{{ Html::mOpenLG('modal-edit','Edit Pegawai') }}
<div class="row">
    {{ Form::bsTextField('Nama','nama','',true,'md-8') }}
    {{ Form::bsTextField('NIP','nip','',false,'md-4') }}
    {{ Form::bsTextField('Email / Username','email','',false,'md-6') }}
    {{ Form::bsTextField('No HP','no_hp','',false,'md-4') }}
    {{ Form::bsSelect2('Status','status',$list_status,'ASN',true,'md-4') }}
    {{ Form::bsHidden('uuid','') }}
</div>
{{ Html::mCloseSubmitLG('Simpan') }}
{{ Form::bsClose() }}

{{ Form::bsOpen('form-reset-password', url($main_path.'/reset-password')) }}
{{ Form::bsHidden('uuid','') }}
{{ Form::bsClose() }}

@if(isset($list_role))
<form id="form-kelola-akun" action="{{ url($main_path.'/simpan-akun') }}" method="POST">
    {{ csrf_field() }}
    {{ Html::mOpenLG('modal-kelola-akun','Kelola Akun Pegawai') }}
    <input type="hidden" name="uuid" id="uuid">
    <div class="row">
        <div class="col-md-6 mb-3">
            <label>Nama Pegawai</label>
            <input type="text" id="nama_pegawai_akun" class="form-control" readonly>
        </div>
        <div class="col-md-6 mb-3">
            <label>Username</label>
            <input type="text" name="username" id="username" class="form-control" required>
        </div>
        <div class="col-md-6 mb-3">
            <label>Role</label>
            <select name="id_role" id="id_role" class="form-control" required>
                @foreach($list_role as $role)
                    <option value="{{ $role->value }}">{{ $role->text }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label>Status Akun</label>
            <select name="status_akun" id="status_akun" class="form-control" required>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>
        <div class="col-12">
            <div class="alert alert-warning py-2 mb-0">
                Jika akun belum ada, sistem akan membuat akun baru. Password awal/reset menggunakan 6 digit terakhir NIP, atau 123456 jika NIP tidak tersedia.
            </div>
        </div>
    </div>
    {{ Html::mCloseSubmitLG('Simpan Akun') }}
</form>
@endif
@endif

@if(ucd())
{{ Form::bsOpen('form-delete', url($main_path.'/delete')) }}
{{ Form::bsHidden('uuid','') }}
{{ Form::bsClose() }}
@endif
@endsection

@section('js')
<script>
$(function(){
    var tabel = $('#datatable').DataTable({
        processing:false,
        serverSide:true,
        responsive:false,
        ajax:"{{ url('master-pegawai/dt') }}",
        columns:[
            {data:'DT_RowIndex', orderable:false, searchable:false},
            {data:'nama'},
            {data:'nip'},
            {data:'email'},
            {data:'no_hp'},
            {data:'status'},
            {data:'status_akun_label', orderable:false, searchable:false},
            {data:'role_akun', orderable:false, searchable:false},
            {data:'action', orderable:false, searchable:false, className:'text-center'}
        ]
    });

    function formDataObject(formSelector){
        var data = {};
        $(formSelector).serializeArray().forEach(function(item){ data[item.name] = item.value; });
        return data;
    }

    function openModal(id){
        if ($.fn.modal) { $(id).modal('show'); }
        else {
            var el = document.querySelector(id);
            if (window.bootstrap && bootstrap.Modal) { bootstrap.Modal.getOrCreateInstance(el).show(); }
        }
    }

    function closeModal(id){
        if ($.fn.modal) { $(id).modal('hide'); }
        else {
            var el = document.querySelector(id);
            if (window.bootstrap && bootstrap.Modal) { bootstrap.Modal.getOrCreateInstance(el).hide(); }
        }
    }

    function setField(form, name, value){
        var input = $(form+' [name="'+name+'"]');
        input.val(value || '');
        if(input[0] && input[0].selectize){ input[0].selectize.setValue(value || '', true); }
        input.trigger('change');
    }

    function postAjax(formSelector, onSuccess){
        var $form = $(formSelector);
        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: formDataObject(formSelector),
            dataType: 'json',
            beforeSend:function(){ disableButton(formSelector+' button[type=submit]'); },
            success:function(res){
                enableButton(formSelector+' button[type=submit]');
                if(res.status){ successNotify(res.message || 'Berhasil.'); if(onSuccess){ onSuccess(res); } }
                else{ errorNotify(res.message || 'Proses gagal.'); }
            },
            error:function(xhr){
                enableButton(formSelector+' button[type=submit]');
                errorNotify('Proses gagal. Pastikan koneksi dan data sudah benar.');
            }
        });
    }

    @if(ucc())
    $('#form-tambah').on('submit', function(e){
        e.preventDefault();
        postAjax('#form-tambah', function(){ closeModal('#modal-tambah'); tabel.ajax.reload(null,true); });
    });
    $('#modal-tambah').on('show.bs.modal', function(){
        $('#form-tambah')[0].reset();
        $('#form-tambah .select2').each(function(){ if(this.selectize){ this.selectize.clear(true); } });
        setField('#form-tambah','status','ASN');
    });
    @endif

    @if(ucu())
    $(document).on('click', '.btn-edit-pegawai', function(){
        var uuid = $(this).data('uuid');
        $('#form-edit')[0].reset();
        $('#form-edit .select2').each(function(){ if(this.selectize){ this.selectize.clear(true); } });
        $.ajax({
            url:"{{ url('master-pegawai/get-data') }}/"+uuid,
            type:'GET',
            dataType:'json',
            success:function(res){
                if(res.status){
                    setField('#form-edit','uuid',res.data.uuid);
                    setField('#form-edit','nama',res.data.nama);
                    setField('#form-edit','nip',res.data.nip);
                    setField('#form-edit','email',res.data.email);
                    setField('#form-edit','no_hp',res.data.no_hp);
                    setField('#form-edit','status',res.data.status || 'ASN');
                    openModal('#modal-edit');
                } else { errorNotify(res.message || 'Data pegawai tidak ditemukan.'); }
            },
            error:function(){ errorNotify('Gagal mengambil data pegawai.'); }
        });
    });

    $('#form-edit').on('submit', function(e){
        e.preventDefault();
        postAjax('#form-edit', function(){ closeModal('#modal-edit'); tabel.ajax.reload(null,false); });
    });

    $(document).on('click', '.btn-reset-password', function(){
        var uuid = $(this).data('uuid');
        var runReset = function(){
            setField('#form-reset-password','uuid',uuid);
            postAjax('#form-reset-password', function(){ tabel.ajax.reload(null,false); });
        };
        if(window.$ && $.confirm){
            $.confirm({
                title:'Reset Password?',
                content:'Password akun pegawai ini akan direset menjadi 6 digit terakhir NIP, atau 123456 jika NIP tidak tersedia.',
                buttons:{
                    batal:{ text:'Batal' },
                    ok:{ text:'Reset', btnClass:'btn-warning', action:runReset }
                }
            });
        } else if(confirm('Reset password pegawai ini?')) { runReset(); }
    });

    $(document).on('click', '.btn-kelola-akun', function(){
        var uuid = $(this).data('uuid');
        $.ajax({
            url:"{{ url('master-pegawai/kelola-akun') }}/"+uuid,
            type:'GET',
            dataType:'json',
            success:function(res){
                if(res.status){
                    setField('#form-kelola-akun','uuid',res.data.uuid);
                    $('#nama_pegawai_akun').val(res.data.nama || '-');
                    setField('#form-kelola-akun','username',res.data.username);
                    setField('#form-kelola-akun','id_role',res.data.id_role || 3);
                    setField('#form-kelola-akun','status_akun',res.data.status_akun == 0 ? 0 : 1);
                    openModal('#modal-kelola-akun');
                } else { errorNotify(res.message || 'Data akun tidak ditemukan.'); }
            },
            error:function(){ errorNotify('Gagal mengambil data akun pegawai.'); }
        });
    });

    $('#form-kelola-akun').on('submit', function(e){
        e.preventDefault();
        postAjax('#form-kelola-akun', function(){ closeModal('#modal-kelola-akun'); tabel.ajax.reload(null,false); });
    });
    @endif

    @if(ucd())
    $(document).on('click', '.btn-konfirm-delete', function(){
        var uuid = $(this).data('uuid');
        $.ajax({
            url:"{{ url('master-pegawai/get-data') }}/"+uuid,
            type:'GET',
            dataType:'json',
            success:function(res){
                if(!res.status){ errorNotify(res.message || 'Data tidak ditemukan.'); return; }
                var runDelete = function(){
                    setField('#form-delete','uuid',uuid);
                    postAjax('#form-delete', function(){ tabel.ajax.reload(null,true); });
                };
                if(window.$ && $.confirm){
                    $.confirm({
                        title:'Yakin hapus data?',
                        content:(res.informasi || 'Data pegawai ini')+' akan dihapus permanen.',
                        buttons:{
                            batal:{text:'Batal'},
                            hapus:{text:'Hapus', btnClass:'btn-danger', action:runDelete}
                        }
                    });
                } else if(confirm('Yakin hapus data pegawai ini?')) { runDelete(); }
            },
            error:function(){ errorNotify('Gagal mengambil data pegawai.'); }
        });
    });
    @endif
});
</script>
@endsection

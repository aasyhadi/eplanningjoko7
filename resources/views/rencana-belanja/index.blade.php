<?php
$main_path = Request::segment(1);
loadHelper('akses');
?>

@extends('layout')

@section('pagetitle')
    RENCANA BELANJA
@endsection

@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">Rencana Belanja <i class="las la-angle-right"></i> Daftar Rencana</div>
        <h1>Rencana Belanja</h1>
        <p>Buat dan kelola rencana kegiatan beserta anggarannya.</p>
    </div>
    @if(ucc())
    <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#modal-tambah">
        <i class="la la-plus-circle"></i> Tambah Rencana
    </button>
    @endif
</div>

<div class="d-none">
    <div>
        <div class="page-kicker">e-Planning</div>
        <h1>Rencana Belanja</h1>
        <p>Kelola rencana kegiatan, volume, harga satuan, dan total anggaran secara lebih tertib.</p>
    </div>
    @if(ucc())
    <button class="btn btn-light shadow-sm" data-bs-toggle="modal" data-bs-target="#modal-tambah">
        <i class="la la-plus-circle"></i> Tambah Rencana
    </button>
    @endif
</div>

<div class="info-banner mb-3"><i class="las la-info-circle"></i><span>Pilih kegiatan, akun anggaran dan sumber dana. Sistem akan otomatis menghitung total rencana.</span></div>

<div class="card card-elevated table-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="card-title mb-1">Daftar Rencana Belanja</h5>
            <div class="text-muted small">Data bersumber dari tabel rencana_kegiatan dan dana_sisa.</div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="datatable" class="table table-hover align-middle" width="100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Uraian Kegiatan</th>
                        <th>Rincian Volume</th>
                        <th>Volume</th>
                        <th>Harga Satuan</th>
                        <th>Total</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@section('modal')
@if(ucc())
{{ Form::bsOpen('form-tambah', url($main_path.'/insert')) }}
{{ Html::mOpenLG('modal-tambah','Tambah Rencana Belanja') }}
@include('rencana-belanja.partials.form')
{{ Html::mCloseSubmitLG('Simpan') }}
{{ Form::bsClose() }}
@endif

@if(ucu())
{{ Form::bsOpen('form-edit', url($main_path.'/update')) }}
{{ Html::mOpenLG('modal-edit','Edit Rencana Belanja') }}
@include('rencana-belanja.partials.form')
{{ Form::bsHidden('uuid','') }}
{{ Html::mCloseSubmitLG('Simpan Perubahan') }}
{{ Form::bsClose() }}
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
    function hitungTotal(form){
        let j1 = parseInt(form.find('[name=jumlah_1]').val()) || 0;
        let j2 = parseInt(form.find('[name=jumlah_2]').val()) || 1;
        let j3 = parseInt(form.find('[name=jumlah_3]').val()) || 1;
        let j4 = parseInt(form.find('[name=jumlah_4]').val()) || 1;
        let vol = parseInt(form.find('[name=vol]').val()) || (j1*j2*j3*j4);
        let harga = (form.find('[name=harga_satuan]').val() || '0').replace(/[^0-9]/g,'');
        form.find('[name=vol]').val(vol);
        form.find('.preview-total').text('Rp ' + (vol * (parseInt(harga)||0)).toLocaleString('id-ID'));
    }

    var table = $('#datatable').DataTable({
        processing:false,
        serverSide:true,
        responsive:false,
        ajax:"{{ url($main_path.'/dt') }}",
        columns:[
            {data:'DT_RowIndex', orderable:false, searchable:false},
            {data:'uraian_kegiatan'},
            {data:'volume_rincian', orderable:false, searchable:false},
            {data:'vol'},
            {data:'harga'},
            {data:'total_rupiah'},
            {data:'action', orderable:false, searchable:false, className:'text-center'},
        ],
        drawCallback:function(){ initDelete(); }
    });

    $('.modal').on('input', '[name^=jumlah_], [name=vol], [name=harga_satuan]', function(){ hitungTotal($(this).closest('form')); });

    @if(ucc())
    $('#modal-tambah').on('show.bs.modal', function(){ $('#form-tambah').clearForm(); $('#form-tambah .preview-total').text('Rp 0'); });
    $('#form-tambah').ajaxForm({
        beforeSubmit:function(){ disableButton('#form-tambah button[type=submit]') },
        success:function(res){
            res.status ? ($('#modal-tambah').modal('hide'), successNotify(res.message), table.ajax.reload(null,true)) : errorNotify(res.message);
            enableButton('#form-tambah button[type=submit]');
        }
    });
    @endif

    @if(ucu())
    $('#modal-edit').on('show.bs.modal', function(e){
        let uuid = $(e.relatedTarget).data('uuid');
        let form = $('#form-edit');
        form.clearForm();
        $.get("{{ url($main_path.'/get-data') }}/"+uuid, function(res){
            if(res.status){
                $.each(res.data, function(k,v){ form.find('[name='+k+']').val(v); });
                form.find('[name=uuid]').val(res.data.uuid);
                hitungTotal(form);
            } else errorNotify(res.message);
        });
    });
    $('#form-edit').ajaxForm({
        beforeSubmit:function(){ disableButton('#form-edit button[type=submit]') },
        success:function(res){
            res.status ? ($('#modal-edit').modal('hide'), successNotify(res.message), table.ajax.reload(null,false)) : errorNotify(res.message);
            enableButton('#form-edit button[type=submit]');
        }
    });
    @endif

    @if(ucd())
    $('#form-delete').ajaxForm({ success:function(res){ res.status ? (successNotify(res.message), table.ajax.reload(null,false)) : errorNotify(res.message); } });
    function initDelete(){
        $('.btn-konfirm-delete').off('click').on('click', function(){
            let uuid = $(this).data('uuid');
            $.get("{{ url($main_path.'/get-data') }}/"+uuid, function(res){
                if(!res.status){ errorNotify(res.message); return; }
                $('#form-delete #uuid').val(uuid);
                $.confirm({title:'Hapus rencana belanja?', content:res.informasi, buttons:{cancel:{text:'Batal'}, confirm:{text:'Hapus', btnClass:'btn-danger', action:function(){ $('#form-delete').submit(); }}}});
            });
        });
    }
    @else
    function initDelete(){}
    @endif
});
</script>
@endsection

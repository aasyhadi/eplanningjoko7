<?php
$main_path = Request::segment(1);
loadHelper('akses');
$list_menu = DB::select("select a.id_menu as value, concat(b.nama_menu,' => ', a.nama_menu) as text
from menu as a, menu as b where a.id_menu_induk = b.id_menu and a.id_menu_induk> 0");
?>
@extends('layout')
@section("pagetitle")

@endsection

@section('content')

		<div class="row">
			<div class="col-12">
				<div class="card">
					<div class="card-header">
						<h5 class="card-title">Menu Role:  {{$role->nama_role}}</h5>
						<h6 class="card-subtitle text-muted">Fitur Ini Digunakan Untuk Manajemen Menu dan Hak Ases  [{{$role->nama_role}}] </h6>
					</div>
					<div class="card-body">
						<a href="{{url('setting-role')}}" class="btn btn-secondary"><i class="la la-arrow-left"></i> Kembali</a>
						@if(ucc())
				   		<a href="#" class="btn btn-primary btn-add-setting-role-menu"><i class="la la-plus-circle"></i> Tambah Menu</a>
				   		<hr>
				   		@endif
						<table id="datatable" class="table table-striped table-hover table-sm" style="width:100%">
							<thead>
								<tr>
									<th width="5%">#</th>
									<th>Nama Menu</th>
									<th width="10%">Create</th>
									<th width="10%">Update</th>
									<th width="10%">Delete</th>
									<th width="10%">Aksi</th>
								</tr>
							</thead>
							<tbody>

							</tbody>
						</table>


					</div>
				</div>
			</div>
		</div>

@endsection

@section("modal")

@if(ucc())
<!-- MODAL FORM TAMBAH -->
{{ Form::bsOpen('form-tambah',url($main_path."/insert-menu")) }}
	{{Html::mOpenLG('modal-tambah','Tambah Menu')}}
		{{ Form::bsSelect2('Menu','id_menu',$list_menu,'',true,'md-8')}}
		{{ Form::bsCheckSwitch('User Can Create','ucc','1',true,'md-8') }}
		{{ Form::bsCheckSwitch('User Can Update','ucu','1',true,'md-8') }}
		{{ Form::bsCheckSwitch('User Can Delete','ucd','1',true,'md-8') }}
		{{ Form::bsHidden('id_role',$role->id_role) }}
	{{Html::mCloseSubmitLG('Simpan')}}
{{ Form::bsClose()}}
@endif

@if(ucu())
<!-- MODAL FORM EDIT -->
{{ Form::bsOpen('form-edit',url($main_path."/update-menu")) }}
	{{Html::mOpenLG('modal-edit','Edit Menu')}}
		{{ Form::bsReadOnly('Akses Menu','nama_menu','',true,'md-8') }}
		{{ Form::bsCheckSwitch('User Can Create','ucc','1',true,'md-8') }}
		{{ Form::bsCheckSwitch('User Can Update','ucu','1',true,'md-8') }}
		{{ Form::bsCheckSwitch('User Can Delete','ucd','1',true,'md-8') }}
		{{ Form::bsHidden('uuid','') }}
	{{Html::mCloseSubmitLG('Simpan')}}
{{ Form::bsClose()}}
@endif

@if(ucd())
 <!-- FORM DELETE -->
{{ Form::bsOpen('form-delete',url($main_path."/delete-menu")) }}
	{{ Form::bsHidden('uuid','') }}
{{ Form::bsClose()}}
@endif
@endsection


@section("js")
<script type="text/javascript">
$(document).ready(function(){
    function notifySuccess(msg){ if (typeof successNotify === 'function') { successNotify(msg); } else { alert(msg); } }
    function notifyError(msg){ if (typeof errorNotify === 'function') { errorNotify(msg); } else { alert(msg); } }
    function safeEnable(selector){ if (typeof enableButton === 'function') { enableButton(selector); } else { $(selector).prop('disabled', false); } }
    function safeDisable(selector){ if (typeof disableButton === 'function') { disableButton(selector); } else { $(selector).prop('disabled', true); } }
    function showModal(selector){
        var el = document.querySelector(selector);
        if (window.bootstrap && bootstrap.Modal && el) { bootstrap.Modal.getOrCreateInstance(el).show(); return; }
        if ($.fn.modal) { $(selector).modal('show'); return; }
        $(selector).show().addClass('show').css('display','block');
        $('body').addClass('modal-open');
    }
    function hideModal(selector){
        var el = document.querySelector(selector);
        if (window.bootstrap && bootstrap.Modal && el) { bootstrap.Modal.getOrCreateInstance(el).hide(); return; }
        if ($.fn.modal) { $(selector).modal('hide'); return; }
        $(selector).hide().removeClass('show');
        $('body').removeClass('modal-open');
        $('.modal-backdrop').remove();
    }
    function resetForm(selector){
        var form = $(selector);
        if (!form.length) return;
        if (form[0]) { form[0].reset(); }
        form.find('.is-invalid').removeClass('is-invalid');
        form.find('label.error').remove();
        form.find('select').each(function(){
            if (this.selectize) { this.selectize.clear(true); }
        });
    }
    function postForm(formSelector, modalSelector){
        var form = $(formSelector);
        $.ajax({
            url: form.attr('action'),
            type: form.attr('method') || 'POST',
            data: form.serialize(),
            dataType: 'json',
            beforeSend: function(){ safeDisable(formSelector + ' button[type=submit]'); },
            success: function(res){
                if (res && res.status) {
                    if (modalSelector) { hideModal(modalSelector); }
                    notifySuccess(res.message || 'Data berhasil diproses.');
                    if (typeof $tabel1 !== 'undefined' && $tabel1.ajax) { $tabel1.ajax.reload(null, false); }
                } else {
                    notifyError((res && res.message) ? res.message : 'Data gagal diproses.');
                }
            },
            error: function(xhr){
                console.log(xhr.responseText);
                notifyError('Terjadi kesalahan saat memproses data.');
            },
            complete: function(){ safeEnable(formSelector + ' button[type=submit]'); }
        });
    }

    var $tabel1 = $('#datatable').DataTable({
        processing: false,
        responsive: false,
        fixedHeader: false,
        serverSide: true,
        ajax: "{{url('setting-role/dt-menu/'.$role->id_role)}}",
        iDisplayLength: 10,
        columns: [
            {data:'DT_RowIndex', orderable:false, searchable:false},
            {data:'nama_menu', name:'nama_menu', orderable:false, searchable:false},
            {data:'ucc', name:'ucc', orderable:false, searchable:false, className:'text-center'},
            {data:'ucu', name:'ucu', orderable:false, searchable:false, className:'text-center'},
            {data:'ucd', name:'ucd', orderable:false, searchable:false, className:'text-center'},
            {data:'action', orderable:false, searchable:false, className:'text-center'}
        ]
    });

    $(document).off('click.settingRoleMenuTambah').on('click.settingRoleMenuTambah', '.btn-add-setting-role-menu', function(e){
        e.preventDefault();
        resetForm('#form-tambah');
        safeEnable('#form-tambah button[type=submit]');
        showModal('#modal-tambah');
    });

    $(document).off('click.settingRoleMenuEdit').on('click.settingRoleMenuEdit', '.btn-edit-role-menu', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        resetForm('#form-edit');
        safeDisable('#form-edit button[type=submit]');
        $.get("{{url('setting-role/get-menu')}}/" + uuid, function(res){
            if (res && res.status) {
                $('#form-edit #uuid').val(res.data.uuid);
                $('#form-edit #nama_menu').val(res.data.nama_menu);
                $('#form-edit #ucc').prop('checked', parseInt(res.data.ucc) === 1);
                $('#form-edit #ucu').prop('checked', parseInt(res.data.ucu) === 1);
                $('#form-edit #ucd').prop('checked', parseInt(res.data.ucd) === 1);
                safeEnable('#form-edit button[type=submit]');
                showModal('#modal-edit');
            } else {
                notifyError((res && res.message) ? res.message : 'Data hak akses menu tidak ditemukan.');
                safeEnable('#form-edit button[type=submit]');
            }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal mengambil data hak akses menu.'); safeEnable('#form-edit button[type=submit]'); });
    });

    $(document).off('click.settingRoleMenuDelete').on('click.settingRoleMenuDelete', '.btn-delete-role-menu', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        $.get("{{url('setting-role/get-menu')}}/" + uuid, function(res){
            if (res && res.status) {
                $('#form-delete #uuid').val(res.data.uuid);
                var pesan = 'Apakah Anda yakin ingin menghapus data ini?\n\n' + (res.informasi || '');
                if (confirm(pesan)) { postForm('#form-delete', null); }
            } else {
                notifyError((res && res.message) ? res.message : 'Data hak akses menu tidak ditemukan.');
            }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal mengambil data hak akses menu.'); });
    });

    $(document).off('submit.settingRoleMenuTambah').on('submit.settingRoleMenuTambah', '#form-tambah', function(e){ e.preventDefault(); postForm('#form-tambah', '#modal-tambah'); });
    $(document).off('submit.settingRoleMenuEdit').on('submit.settingRoleMenuEdit', '#form-edit', function(e){ e.preventDefault(); postForm('#form-edit', '#modal-edit'); });
    $(document).off('submit.settingRoleMenuDelete').on('submit.settingRoleMenuDelete', '#form-delete', function(e){ e.preventDefault(); postForm('#form-delete', null); });
});
</script>
@endsection

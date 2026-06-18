<?php
$main_path = Request::segment(1);
loadHelper('akses');

?>
@extends('layout')
@section("pagetitle")
	BERANDALAN
@endsection

@section('content')

		<div class="row">
			<div class="col-12">
				<div class="card">
					<div class="card-header">
						<h5 class="card-title">Pengaturan Role</h5>
						<h6 class="card-subtitle text-muted">Fitur Ini Digunakan Untuk Manajemen Role (Jenis Pengguna) Pada Sistem </h6>
					</div>
					<div class="card-body">
						@if(ucc())
				   		<a href="#" class="btn btn-primary btn-add-setting-role"><i class="la la-plus-circle"></i> Tambah Role</a>
				   		<hr>
				   		@endif
						<table id="datatable" class="table table-striped table-hover table-sm" style="width:100%">
							<thead>
								<tr>
									<th width="5%">#</th>
									<th>Nama Role</th>
									<th width="15%">Menu</th>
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
{{ Form::bsOpen('form-tambah',url($main_path."/insert-role")) }}
	{{Html::mOpenLG('modal-tambah','Tambah Role')}}
		{{ Form::bsTextField('Nama Role','nama_role','',true,'md-8') }}
	{{Html::mCloseSubmitLG('Simpan')}}
{{ Form::bsClose()}}
@endif

@if(ucu())
<!-- MODAL FORM EDIT -->
{{ Form::bsOpen('form-edit',url($main_path."/update-role")) }}
	{{Html::mOpenLG('modal-edit','Edit Role')}}
		{{ Form::bsTextField('Nama Role','nama_role','',true,'md-8') }}
		{{ Form::bsHidden('uuid','') }}
	{{Html::mCloseSubmitLG('Simpan')}}
{{ Form::bsClose()}}
@endif

@if(ucd())
 <!-- FORM DELETE -->
{{ Form::bsOpen('form-delete',url($main_path."/delete-role")) }}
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
        ajax: "{{url('setting-role/dt-role')}}",
        iDisplayLength: 10,
        columns: [
            {data:'DT_RowIndex', orderable:false, searchable:false},
            {data:'nama_role', name:'nama_role', orderable:true, searchable:false},
            {data:'menu', name:'menu', orderable:false, searchable:false},
            {data:'action', orderable:false, searchable:false, className:'text-center'}
        ]
    });

    $(document).off('click.settingRoleTambah').on('click.settingRoleTambah', '.btn-add-setting-role', function(e){
        e.preventDefault();
        resetForm('#form-tambah');
        safeEnable('#form-tambah button[type=submit]');
        showModal('#modal-tambah');
    });

    $(document).off('click.settingRoleEdit').on('click.settingRoleEdit', '.btn-edit-role', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        resetForm('#form-edit');
        safeDisable('#form-edit button[type=submit]');
        $.get("{{url('setting-role/get-role')}}/" + uuid, function(res){
            if (res && res.status) {
                $('#form-edit #uuid').val(res.data.uuid);
                $('#form-edit #nama_role').val(res.data.nama_role);
                safeEnable('#form-edit button[type=submit]');
                showModal('#modal-edit');
            } else {
                notifyError((res && res.message) ? res.message : 'Data role tidak ditemukan.');
                safeEnable('#form-edit button[type=submit]');
            }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal mengambil data role.'); safeEnable('#form-edit button[type=submit]'); });
    });

    $(document).off('click.settingRoleDelete').on('click.settingRoleDelete', '.btn-delete-role', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        $.get("{{url('setting-role/get-role')}}/" + uuid, function(res){
            if (res && res.status) {
                $('#form-delete #uuid').val(res.data.uuid);
                var pesan = 'Apakah Anda yakin ingin menghapus data ini?\n\n' + (res.informasi || '');
                if (confirm(pesan)) { postForm('#form-delete', null); }
            } else {
                notifyError((res && res.message) ? res.message : 'Data role tidak ditemukan.');
            }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal mengambil data role.'); });
    });

    $(document).off('submit.settingRoleTambah').on('submit.settingRoleTambah', '#form-tambah', function(e){ e.preventDefault(); postForm('#form-tambah', '#modal-tambah'); });
    $(document).off('submit.settingRoleEdit').on('submit.settingRoleEdit', '#form-edit', function(e){ e.preventDefault(); postForm('#form-edit', '#modal-edit'); });
    $(document).off('submit.settingRoleDelete').on('submit.settingRoleDelete', '#form-delete', function(e){ e.preventDefault(); postForm('#form-delete', null); });
});
</script>
@endsection

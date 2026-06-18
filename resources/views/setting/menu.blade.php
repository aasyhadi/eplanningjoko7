<?php
$main_path = Request::segment(1);
loadHelper('akses');
$list_group_menu = DB::table('menu')
					->select('id_menu as value','nama_menu as text')
					->where('id_menu_induk','0')->orderby('urutan','asc')->get();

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
						<h5 class="card-title">Pengaturan Menu</h5>
						<h6 class="card-subtitle text-muted">Fitur Ini Digunakan Untuk Manajemen Menu Pada Sistem </h6>
					</div>
					<div class="card-body">
						@if(ucc())
				   		<a href="#" class="btn btn-primary btn-add-setting-menu"><i class="la la-plus-circle"></i> Tambah Menu</a>
				   		<hr>
				   		@endif
						<table id="datatable" class="table table-striped table-hover table-sm" style="width:100%">
							<thead>
								<tr>
									<th>#</th>
									<th>Group Menu</th>
									<th>Nama Menu</th>
									<th>Urutan</th>
									<th>Route</th>
									<th>Aksi</th>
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
{{ Form::bsOpen('form-tambah',url($main_path."/insert")) }}
	{{Html::mOpenLG('modal-tambah','Tambah Menu')}}
		{{ Form::bsSelect2('Group Menu','id_menu_induk',$list_group_menu,'',true,'md-8')}}
		{{ Form::bsTextField('Nama Menu','nama_menu','',true,'md-8') }}
		{{ Form::bsTextField('Path URL (Route)','url','',true,'md-8') }}
		{{ Form::bsNumeric('Urutan','urutan','',true,'md-4') }}
	{{Html::mCloseSubmitLG('Simpan')}}
{{ Form::bsClose()}}
@endif

@if(ucu())
<!-- MODAL FORM EDIT -->
{{ Form::bsOpen('form-edit',url($main_path."/update")) }}
	{{Html::mOpenLG('modal-edit','Edit Menu')}}
		{{ Form::bsSelect2('Group Menu','id_menu_induk',$list_group_menu,'',true,'md-8')}}
		{{ Form::bsTextField('Nama Menu','nama_menu','',true,'md-8') }}
		{{ Form::bsTextField('Path URL (Route)','url','',true,'md-8') }}
		{{ Form::bsNumeric('Urutan','urutan','',true,'md-4') }}
		{{ Form::bsHidden('uuid','') }}
	{{Html::mCloseSubmitLG('Simpan')}}
{{ Form::bsClose()}}
 @endif

@if(ucd())
 <!-- FORM DELETE -->
{{ Form::bsOpen('form-delete',url($main_path."/delete")) }}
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
        ajax: "{{url('setting-menu/dt')}}",
        iDisplayLength: 10,
        columns: [
            {data:'DT_RowIndex', orderable:false, searchable:false},
            {data:'group_menu', name:'group_menu', orderable:true, searchable:false},
            {data:'nama_menu', name:'nama_menu', orderable:false, searchable:false},
            {data:'urutan', name:'urutan', orderable:false, searchable:false},
            {data:'url', name:'url', orderable:false, searchable:false},
            {data:'action', orderable:false, searchable:false, className:'text-center'}
        ]
    });

    $(document).off('click.settingMenuTambah').on('click.settingMenuTambah', '.btn-add-setting-menu', function(e){
        e.preventDefault();
        resetForm('#form-tambah');
        safeEnable('#form-tambah button[type=submit]');
        showModal('#modal-tambah');
    });

    $(document).off('click.settingMenuEdit').on('click.settingMenuEdit', '.btn-edit-menu', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        resetForm('#form-edit');
        safeDisable('#form-edit button[type=submit]');
        $.get("{{url('setting-menu/get-data')}}/" + uuid, function(res){
            if (res && res.status) {
                $('#form-edit #uuid').val(res.data.uuid);
                $('#form-edit #nama_menu').val(res.data.nama_menu);
                $('#form-edit #url').val(res.data.url);
                $('#form-edit #urutan').val(res.data.urutan);
                var select = $('#form-edit #id_menu_induk')[0];
                if (select && select.selectize) { select.selectize.setValue(res.data.id_menu_induk, true); }
                else { $('#form-edit #id_menu_induk').val(res.data.id_menu_induk); }
                safeEnable('#form-edit button[type=submit]');
                showModal('#modal-edit');
            } else {
                notifyError((res && res.message) ? res.message : 'Data menu tidak ditemukan.');
                safeEnable('#form-edit button[type=submit]');
            }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal mengambil data menu.'); safeEnable('#form-edit button[type=submit]'); });
    });

    $(document).off('click.settingMenuDelete').on('click.settingMenuDelete', '.btn-delete-menu', function(e){
        e.preventDefault();
        var uuid = $(this).data('uuid');
        $.get("{{url('setting-menu/get-data')}}/" + uuid, function(res){
            if (res && res.status) {
                $('#form-delete #uuid').val(res.data.uuid);
                var pesan = 'Apakah Anda yakin ingin menghapus data ini?\n\n' + (res.informasi || '');
                if (confirm(pesan)) { postForm('#form-delete', null); }
            } else {
                notifyError((res && res.message) ? res.message : 'Data menu tidak ditemukan.');
            }
        }).fail(function(xhr){ console.log(xhr.responseText); notifyError('Gagal mengambil data menu.'); });
    });

    $(document).off('submit.settingMenuTambah').on('submit.settingMenuTambah', '#form-tambah', function(e){ e.preventDefault(); postForm('#form-tambah', '#modal-tambah'); });
    $(document).off('submit.settingMenuEdit').on('submit.settingMenuEdit', '#form-edit', function(e){ e.preventDefault(); postForm('#form-edit', '#modal-edit'); });
    $(document).off('submit.settingMenuDelete').on('submit.settingMenuDelete', '#form-delete', function(e){ e.preventDefault(); postForm('#form-delete', null); });
});
</script>
@endsection

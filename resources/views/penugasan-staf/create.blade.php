<?php $main_path = Request::segment(1); loadHelper('akses'); ?>
@extends('layout')
@section('pagetitle') TAMBAH SURAT PENUGASAN @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">Modul Program Kerja <i class="las la-angle-right"></i> Penugasan Staf</div>
        <h1>Tambah Surat Penugasan</h1>
        <p>Form input data surat dan berkas. Delegasi staf dilakukan oleh Administrator.</p>
    </div>
    <a href="{{ url('penugasan-staf/aktif') }}" class="btn btn-light btn-lg"><i class="las la-arrow-left"></i> Kembali</a>
</div>

@include('components.session-alert')

<form action="{{ url('penugasan-staf/insert') }}" method="POST" enctype="multipart/form-data">
    {{ csrf_field() }}
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-0">
                    <h5 class="mb-1">Data Surat</h5>
                    <div class="text-muted small">Lengkapi identitas surat penugasan.</div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nomor Surat <span class="text-danger">*</span></label>
                            <input type="text" name="nomor_surat" class="form-control" value="{{ old('nomor_surat') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Surat <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_surat" class="form-control" value="{{ old('tanggal_surat') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai') }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Sampai</label>
                            <input type="date" name="tanggal_sampai" class="form-control" value="{{ old('tanggal_sampai') }}">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Uraian Surat <span class="text-danger">*</span></label>
                            <textarea name="uraian" class="form-control" rows="5" required>{{ old('uraian') }}</textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Upload Berkas Surat PDF <span class="text-muted">maks. 10 MB</span></label>
                            <input type="file" name="berkas_administrator" class="form-control" accept="application/pdf">
                            <small class="text-muted">File disimpan di storage/app/public/penugasan/admin.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-0">
                    <h5 class="mb-1">Status Awal</h5>
                    <div class="text-muted small">Administrator dapat menyimpan draft atau langsung mendelegasikan staf.</div>
                </div>
                <div class="card-body">
                    @if(!($isSuperAdmin ?? false))
                    <div class="mb-3">
                        <label class="form-label">Pegawai yang Ditugaskan</label>
                        <select name="pegawai_delegasi" class="form-control">
                            <option value="">Belum didelegasikan</option>
                            @foreach($list_group_pegawai as $p)
                                <option value="{{ $p->id }}" {{ old('pegawai_delegasi') == $p->id ? 'selected' : '' }}>{{ $p->text }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Delegasi</label>
                        <input type="date" name="tanggal_delegasi" class="form-control" value="{{ old('tanggal_delegasi', date('Y-m-d')) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Isi Delegasi Penugasan</label>
                        <textarea name="isi_delegasi_penugasan" class="form-control" rows="8">{{ old('isi_delegasi_penugasan') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label d-block">Metode Notifikasi WhatsApp</label>
                        <div class="border rounded p-3 bg-light">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="metode_notif_wa" id="metode_notif_wa_wablas" value="wablas" {{ old('metode_notif_wa','wablas') == 'wablas' ? 'checked' : '' }}>
                                <label class="form-check-label" for="metode_notif_wa_wablas">Kirim otomatis via Wablas</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="metode_notif_wa" id="metode_notif_wa_manual" value="manual" {{ old('metode_notif_wa') == 'manual' ? 'checked' : '' }}>
                                <label class="form-check-label" for="metode_notif_wa_manual">Siapkan link WA manual</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="metode_notif_wa" id="metode_notif_wa_none" value="none" {{ old('metode_notif_wa') == 'none' ? 'checked' : '' }}>
                                <label class="form-check-label" for="metode_notif_wa_none">Tidak kirim WA</label>
                            </div>
                            <div class="small text-muted mt-2">Notif menubar tetap dibuat. Pilihan WA ini menjadi default saat surat langsung didelegasikan atau saat dibuka kembali di modal delegasi.</div>
                        </div>
                    </div>
                    <div class="alert alert-info small mb-0">Administrator dapat langsung menyimpan dan mendelegasikan. Notifikasi menubar dan WhatsApp dikirim saat delegasi disimpan.</div>
                    @else
                    <div class="alert alert-warning small mb-0">
                        Super Admin hanya monitoring dan tidak melakukan delegasi operasional.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body d-flex justify-content-end gap-2">
            <a href="{{ url('penugasan-staf/aktif') }}" class="btn btn-light"><i class="las la-times"></i> Batal</a>
            @if(!($isSuperAdmin ?? false))
                <button type="submit" name="action_simpan" value="draft" class="btn btn-outline-secondary"><i class="las la-save"></i> Simpan Belum Didelegasikan</button>
                <button type="submit" name="action_simpan" value="delegasi" class="btn btn-success"><i class="las la-user-check"></i> Simpan & Delegasikan</button>
            @else
                <button type="submit" name="action_simpan" value="draft" class="btn btn-success"><i class="las la-save"></i> Simpan Surat</button>
            @endif
        </div>
    </div>
</form>
@endsection

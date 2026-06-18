@extends('layout')
@section('pagetitle') SETTING API WHATSAPP @endsection
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> API WhatsApp</div>
        <h1>Setting API WhatsApp</h1>
        <p>Konfigurasi Wablas, template notifikasi penugasan, upload hasil, reset password, dan test koneksi.</p>
    </div>
</div>

@include('components.session-alert')

<form action="{{ url('api-wa/simpan') }}" method="POST" id="form-api-wa">
{{ csrf_field() }}
<div class="row g-3">
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-cog"></i> 1. Konfigurasi Wablas</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nomor WhatsApp Admin</label>
                        <input type="text" name="nomor_admin" class="form-control" value="{{ $setting->nomor_admin ?? '' }}" placeholder="62812xxxxxxxx">
                        <small class="text-muted">Dipakai untuk test koneksi dan notifikasi sistem.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status API WA</label>
                        <select name="aktif" class="form-control">
                            <option value="1" {{ (isset($setting->aktif) && $setting->aktif == 1) ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ (!isset($setting->aktif) || $setting->aktif == 0) ? 'selected' : '' }}>Tidak Aktif</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Token/API Key Wablas</label>
                        <input type="text" name="token" class="form-control" value="{{ $setting->token ?? '' }}" placeholder="Token Wablas">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Secret Key Wablas</label>
                        <input type="password" name="secret_key" class="form-control" value="{{ $setting->secret_key ?? '' }}" placeholder="Secret Key Wablas">
                        <small class="text-muted">Untuk akun Wablas yang memakai secret key, sistem mengirim header <code>Authorization: TOKEN.SECRET_KEY</code>.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Domain Server Wablas</label>
                        <input type="text" name="domain" class="form-control" value="{{ $setting->domain ?? 'https://console.wablas.com' }}" placeholder="https://console.wablas.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Endpoint Custom <span class="text-muted">(opsional)</span></label>
                        <input type="text" name="endpoint" class="form-control" value="{{ $setting->endpoint ?? '' }}" placeholder="https://console.wablas.com/api/send-message">
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-tasks"></i> 2. Template Delegasi Penugasan</h5></div>
            <div class="card-body">
                <div class="mb-2 small text-muted">Variabel: <code>{nama_pegawai}</code> <code>{nomor_surat}</code> <code>{tanggal_surat}</code> <code>{uraian}</code> <code>{tanggal_mulai}</code> <code>{tanggal_sampai}</code> <code>{link_detail}</code></div>
                <textarea name="template_delegasi" class="form-control template-wa" data-preview="preview-delegasi" rows="9">{{ $setting->template_delegasi ?? \App\Services\WablasService::defaultTemplate('delegasi') }}</textarea>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-file-upload"></i> 3. Template Upload Hasil</h5></div>
            <div class="card-body">
                <div class="mb-2 small text-muted">Variabel: <code>{nama_pegawai}</code> <code>{nomor_surat}</code> <code>{tanggal_upload}</code> <code>{link_detail}</code></div>
                <textarea name="template_upload_hasil" class="form-control template-wa" data-preview="preview-upload" rows="8">{{ $setting->template_upload_hasil ?? \App\Services\WablasService::defaultTemplate('upload_hasil') }}</textarea>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-redo-alt"></i> 4. Template Upload Revisi</h5></div>
            <div class="card-body">
                <div class="mb-2 small text-muted">Variabel: <code>{nama_admin}</code> <code>{nama_pegawai}</code> <code>{nomor_surat}</code> <code>{tanggal_upload}</code> <code>{link_detail}</code></div>
                <textarea name="template_upload_revisi" class="form-control template-wa" data-preview="preview-revisi" rows="8">{{ $setting->template_upload_revisi ?? \App\Services\WablasService::defaultTemplate('upload_revisi') }}</textarea>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-key"></i> 5. Template Reset Password</h5></div>
            <div class="card-body">
                <div class="mb-2 small text-muted">Variabel: <code>{nama}</code> <code>{username}</code> <code>{password}</code></div>
                <textarea name="template_reset_password" class="form-control template-wa" data-preview="preview-reset" rows="8">{{ $setting->template_reset_password ?? \App\Services\WablasService::defaultTemplate('reset_password') }}</textarea>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-check-circle"></i> 6. Template Hasil Disetujui</h5></div>
            <div class="card-body">
                <div class="mb-2 small text-muted">Variabel: <code>{nama_pegawai}</code> <code>{nomor_surat}</code> <code>{link_detail}</code></div>
                <textarea name="template_hasil_disetujui" class="form-control template-wa" data-preview="preview-disetujui" rows="7">{{ $setting->template_hasil_disetujui ?? \App\Services\WablasService::defaultTemplate('hasil_disetujui') }}</textarea>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-times-circle"></i> 7. Template Hasil Ditolak / Revisi</h5></div>
            <div class="card-body">
                <div class="mb-2 small text-muted">Variabel: <code>{nama_pegawai}</code> <code>{nomor_surat}</code> <code>{catatan_verifikasi}</code> <code>{link_detail}</code></div>
                <textarea name="template_hasil_ditolak" class="form-control template-wa" data-preview="preview-ditolak" rows="8">{{ $setting->template_hasil_ditolak ?? \App\Services\WablasService::defaultTemplate('hasil_ditolak') }}</textarea>
            </div>
        </div>


        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-bell"></i> 8. Template Surat Baru ke Super Admin</h5></div>
            <div class="card-body">
                <div class="mb-2 small text-muted">Variabel: <code>{nama_admin}</code> <code>{nomor_surat}</code> <code>{tanggal_surat}</code> <code>{uraian}</code> <code>{link_detail}</code></div>
                <textarea name="template_surat_baru_superadmin" class="form-control template-wa" data-preview="preview-surat-baru" rows="8">{{ $setting->template_surat_baru_superadmin ?? \App\Services\WablasService::defaultTemplate('surat_baru_superadmin') }}</textarea>
                <div class="form-text">Pesan ini dikirim ke Super Admin saat Administrator menyimpan surat penugasan baru.</div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-clock"></i> 9. Template Reminder Deadline</h5></div>
            <div class="card-body">
                <div class="alert alert-info small">Template ini disiapkan untuk scheduler reminder H-3, H-1, dan penugasan terlambat.</div>
                <label class="form-label">Deadline H-3</label>
                <textarea name="template_deadline_h3" class="form-control template-wa mb-3" data-preview="preview-h3" rows="6">{{ $setting->template_deadline_h3 ?? \App\Services\WablasService::defaultTemplate('deadline_h3') }}</textarea>
                <label class="form-label">Deadline H-1</label>
                <textarea name="template_deadline_h1" class="form-control template-wa mb-3" data-preview="preview-h1" rows="6">{{ $setting->template_deadline_h1 ?? \App\Services\WablasService::defaultTemplate('deadline_h1') }}</textarea>
                <label class="form-label">Terlambat</label>
                <textarea name="template_terlambat" class="form-control template-wa" data-preview="preview-terlambat" rows="6">{{ $setting->template_terlambat ?? \App\Services\WablasService::defaultTemplate('terlambat') }}</textarea>
            </div>
        </div>

        <div class="d-flex gap-2 mb-4">
            <button type="submit" class="btn btn-primary"><i class="las la-save"></i> Simpan Setting</button>
            <button formaction="{{ url('api-wa/test') }}" formmethod="POST" class="btn btn-success" onclick="return confirm('Kirim test WhatsApp ke nomor admin?')"><i class="lab la-whatsapp"></i> Test Koneksi</button>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card border-0 shadow-sm mb-3 sticky-top" style="top:90px; z-index:1;">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-signal"></i> Status Koneksi</h5></div>
            <div class="card-body">
                @if(isset($statusKoneksi['status']) && $statusKoneksi['status'])
                    <div class="alert alert-success mb-0"><i class="las la-check-circle"></i> {{ $statusKoneksi['message'] }}</div>
                @else
                    <div class="alert alert-warning mb-0"><i class="las la-exclamation-triangle"></i> {{ $statusKoneksi['message'] ?? 'Status belum diketahui.' }}</div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-eye"></i> Preview Delegasi</h5></div>
            <div class="card-body"><pre id="preview-delegasi" class="bg-light p-3 rounded small mb-0" style="white-space:pre-wrap;"></pre></div>
        </div>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-eye"></i> Preview Upload Hasil</h5></div>
            <div class="card-body"><pre id="preview-upload" class="bg-light p-3 rounded small mb-0" style="white-space:pre-wrap;"></pre></div>
        </div>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-eye"></i> Preview Upload Revisi</h5></div>
            <div class="card-body"><pre id="preview-revisi" class="bg-light p-3 rounded small mb-0" style="white-space:pre-wrap;"></pre></div>
        </div>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-eye"></i> Preview Reset Password</h5></div>
            <div class="card-body"><pre id="preview-reset" class="bg-light p-3 rounded small mb-0" style="white-space:pre-wrap;"></pre></div>
        </div>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-eye"></i> Preview Hasil Disetujui</h5></div>
            <div class="card-body"><pre id="preview-disetujui" class="bg-light p-3 rounded small mb-0" style="white-space:pre-wrap;"></pre></div>
        </div>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-eye"></i> Preview Hasil Ditolak</h5></div>
            <div class="card-body"><pre id="preview-ditolak" class="bg-light p-3 rounded small mb-0" style="white-space:pre-wrap;"></pre></div>
        </div>
    </div>
</div>
</form>
@endsection

@section('javascript')
<script>
function renderPreview(text){
    var sample = {
        '{nama_pegawai}':'Budi Santoso',
        '{nomor_surat}':'090/123/BPMP-BTN/VI/2026',
        '{tanggal_surat}':'01-06-2026',
        '{tanggal_mulai}':'02-06-2026',
        '{tanggal_sampai}':'03-06-2026',
        '{tanggal_upload}':'01-06-2026 09:30',
        '{uraian}':'Melaksanakan monitoring dan menyusun laporan hasil kegiatan.',
        '{nama_admin}':'Administrator Utama',
        '{nama}':'Budi Santoso',
        '{username}':'budi.santoso',
        '{password}':'123456',
        '{catatan_verifikasi}':'Mohon tambahkan dokumentasi kegiatan.',
        '{link_detail}':'https://eplanning.domain.go.id/penugasan-staf/view/uuid-contoh'
    };
    Object.keys(sample).forEach(function(k){ text = text.split(k).join(sample[k]); });
    return text;
}
function refreshPreview(){
    $('.template-wa').each(function(){
        $('#' + $(this).data('preview')).text(renderPreview($(this).val()));
    });
}
$(document).on('keyup change', '.template-wa', refreshPreview);
$(document).ready(refreshPreview);
</script>
@endsection

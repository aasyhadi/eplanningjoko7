@extends('layout')
@section('content')
<div class="page-title-card mb-3">
    <div>
        <div class="breadcrumb-soft">App Setting <i class="las la-angle-right"></i> Lisensi Sistem</div>
        <h1>Lisensi Sistem</h1>
        <p>Pengaturan lisensi lokal untuk Sistem Penugasan Staf, termasuk status lisensi, feature flag, limit user/storage, dan mode read-only.</p>
    </div>
</div>

@include('components.session-alert')

<div class="row g-3 mb-3">
    <div class="col-xl-4 col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <div class="text-muted small">Status Lisensi</div>
                        <h3 class="mb-1 text-{{ $statusMeta['class'] }}"><i class="las la-{{ $statusMeta['icon'] }}"></i> {{ $statusMeta['label'] }}</h3>
                        <p class="mb-0 small text-muted">{{ $statusMeta['text'] }}</p>
                    </div>
                    <span class="badge bg-{{ $statusMeta['class'] }}">{{ strtoupper($setting->status ?? 'unconfigured') }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">Paket</div><h4 class="mb-0">{{ $setting->package_name ?: '-' }}</h4></div></div>
    </div>
    <div class="col-xl-2 col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">Berlaku s.d.</div><h4 class="mb-0">{{ $setting->expires_at ? tanggal_indonesia($setting->expires_at) : '-' }}</h4></div></div>
    </div>
    <div class="col-xl-2 col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">User</div><h4 class="mb-0">{{ $jumlahUser }} / {{ $setting->max_users > 0 ? $setting->max_users : '∞' }}</h4></div></div>
    </div>
    <div class="col-xl-2 col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">Storage</div><h4 class="mb-0">{{ $setting->max_storage_gb > 0 ? $setting->max_storage_gb.' GB' : '∞' }}</h4></div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <form action="{{ url('lisensi-sistem/simpan') }}" method="POST">
            {{ csrf_field() }}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-key"></i> Konfigurasi Lisensi Client</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Sistem</label>
                            <input type="text" name="system_name" class="form-control" value="{{ $setting->system_name ?: 'Sistem Penugasan Staf' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kode Sistem</label>
                            <select name="system_code" class="form-control">
                                <option value="penugasan_staf" {{ $setting->system_code == 'penugasan_staf' ? 'selected' : '' }}>penugasan_staf - Sistem Penugasan Staf</option>
                                <option value="monitoring_spj" {{ $setting->system_code == 'monitoring_spj' ? 'selected' : '' }}>monitoring_spj - Monitoring SPJ</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">URL Portal Lisensi</label>
                            <input type="url" name="portal_url" class="form-control" value="{{ $setting->portal_url }}" placeholder="https://license.domain.go.id">
                            <small class="text-muted">Digunakan untuk validasi ke endpoint <code>/api/license/validate</code>.</small>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">License Key</label>
                            <input type="text" name="license_key" class="form-control" value="{{ $setting->license_key }}" placeholder="LIC-XXXX-XXXX">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kode Tenant / Instansi</label>
                            <input type="text" name="tenant_code" class="form-control" value="{{ $setting->tenant_code }}" placeholder="BPMP-BANTEN">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mode Expired</label>
                            <select name="expired_mode" class="form-control">
                                <option value="readonly" {{ $setting->expired_mode == 'readonly' ? 'selected' : '' }}>Read-only</option>
                                <option value="grace_period" {{ $setting->expired_mode == 'grace_period' ? 'selected' : '' }}>Grace Period</option>
                                <option value="blocked" {{ $setting->expired_mode == 'blocked' ? 'selected' : '' }}>Blocked</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Domain Binding</label>
                            <input type="text" name="domain_binding" class="form-control" value="{{ $setting->domain_binding ?: request()->getHost() }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Server UUID</label>
                            <input type="text" name="server_uuid" class="form-control" value="{{ $setting->server_uuid }}">
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary"><i class="las la-save"></i> Simpan Konfigurasi</button>
                    <button formaction="{{ url('lisensi-sistem/validasi') }}" formmethod="POST" class="btn btn-success"><i class="las la-sync"></i> Validasi Lisensi</button>
                    <button formaction="{{ url('lisensi-sistem/reset-local') }}" formmethod="POST" class="btn btn-outline-danger" onclick="return confirm('Reset status lisensi lokal?')"><i class="las la-undo"></i> Reset Lokal</button>
                </div>
            </div>
        </form>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-toggle-on"></i> Feature Flag Aktif</h5></div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($features as $key => $enabled)
                        <div class="col-lg-4 col-md-6">
                            <div class="border rounded p-2 h-100 {{ $enabled ? 'bg-light' : '' }}">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="small"><code>{{ $key }}</code></span>
                                    <span class="badge bg-{{ $enabled ? 'success' : 'secondary' }}">{{ $enabled ? 'ON' : 'OFF' }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="alert alert-info mt-3 mb-0 small">Feature flag ini dibaca dari portal lisensi. Saat status expired/read-only, aksi tambah/edit/upload/verifikasi/backup dapat dikunci oleh aplikasi.</div>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-shield-alt"></i> Matrix Read-only</h5></div>
            <div class="card-body">
                @foreach($matrix as $judul => $items)
                    <h6 class="mb-2">{{ $judul }}</h6>
                    <ul class="list-group mb-3">
                        @foreach($items as $item)
                            <li class="list-group-item d-flex align-items-center py-2">
                                <i class="las {{ $judul == 'Tetap bisa dibuka' ? 'la-check-circle text-success' : 'la-lock text-danger' }} me-2"></i> {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="las la-info-circle"></i> Status Terakhir</h5></div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5">Terakhir dicek</dt><dd class="col-7">{{ $setting->last_checked_at ? tanggal_jam_indonesia($setting->last_checked_at) : '-' }}</dd>
                    <dt class="col-5">Pesan</dt><dd class="col-7">{{ $setting->last_message ?: '-' }}</dd>
                    <dt class="col-5">Pegawai</dt><dd class="col-7">{{ $jumlahPegawai }}</dd>
                    <dt class="col-5">App URL</dt><dd class="col-7"><code>{{ url('/') }}</code></dd>
                </dl>
            </div>
        </div>

        <div class="alert alert-warning small">
            <b>Catatan implementasi:</b> menu ini menyiapkan lisensi lokal untuk Sprint 5 Storage Management. Tahap berikutnya adalah memasang middleware/guard agar tombol aksi otomatis berubah menjadi <b>🔒 Lisensi Berakhir</b> ketika mode read-only aktif.
        </div>
    </div>
</div>
@endsection

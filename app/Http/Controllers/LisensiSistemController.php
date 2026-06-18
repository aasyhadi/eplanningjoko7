<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogService;
use App\Services\LicenseClientService;

class LisensiSistemController extends Controller
{
    public function index()
    {
        $this->ensureSuperAdmin();
        $pagetitle = 'Lisensi Sistem';
        $smalltitle = 'Konfigurasi lisensi Sistem Penugasan Staf dan mode read-only';
        $setting = LicenseClientService::getSetting();
        $features = LicenseClientService::features($setting);
        $matrix = LicenseClientService::readOnlyMatrix();
        $jumlahUser = DB::table('users')->count();
        $jumlahPegawai = DB::table('pegawai')->count();
        $statusMeta = $this->statusMeta($setting);
        return view('lisensi-sistem.index', compact('pagetitle','smalltitle','setting','features','matrix','jumlahUser','jumlahPegawai','statusMeta'));
    }

    public function simpan(Request $r)
    {
        $this->ensureSuperAdmin();
        LicenseClientService::saveSetting(array(
            'system_code' => $r->input('system_code', 'penugasan_staf'),
            'system_name' => $r->input('system_name', 'Sistem Penugasan Staf'),
            'portal_url' => $r->input('portal_url'),
            'license_key' => $r->input('license_key'),
            'tenant_code' => $r->input('tenant_code'),
            'domain_binding' => $r->input('domain_binding'),
            'server_uuid' => $r->input('server_uuid'),
            'expired_mode' => $r->input('expired_mode', 'readonly')
        ));
        AuditLogService::log('Update konfigurasi lisensi sistem', 'Lisensi Sistem', 'System code: '.$r->input('system_code', 'penugasan_staf'));
        return redirect('lisensi-sistem')->with('success', 'Konfigurasi lisensi sistem berhasil disimpan. Silakan klik Validasi Lisensi untuk sinkronisasi ke portal lisensi.');
    }

    public function validasi()
    {
        $this->ensureSuperAdmin();
        $hasil = LicenseClientService::validateToPortal();
        AuditLogService::log('Validasi lisensi sistem', 'Lisensi Sistem', $hasil['message']);
        return redirect('lisensi-sistem')->with($hasil['status'] ? 'success' : 'error', $hasil['message']);
    }

    public function resetLocal()
    {
        $this->ensureSuperAdmin();
        DB::table('lisensi_sistem_client')->where('id', 1)->update(array(
            'status' => 'unconfigured',
            'package_name' => 'Belum Diatur',
            'expires_at' => null,
            'max_users' => 0,
            'max_storage_gb' => 0,
            'features_json' => json_encode(LicenseClientService::defaultFeatures()),
            'last_checked_at' => null,
            'last_message' => 'Status lisensi lokal direset.',
            'raw_response' => null,
            'updated_at' => date('Y-m-d H:i:s')
        ));
        AuditLogService::log('Reset status lisensi lokal', 'Lisensi Sistem', 'Status lokal dikembalikan ke unconfigured.');
        return redirect('lisensi-sistem')->with('success', 'Status lisensi lokal berhasil direset.');
    }

    private function statusMeta($setting)
    {
        $status = strtolower((string) $setting->status);
        if (in_array($status, array('active','aktif'))) return array('class'=>'success','icon'=>'check-circle','label'=>'Aktif','text'=>'Lisensi aktif. Fitur berjalan sesuai paket.');
        if ($status == 'grace_period') return array('class'=>'warning','icon'=>'clock','label'=>'Grace Period','text'=>'Lisensi dalam masa tenggang. Segera lakukan perpanjangan.');
        if ($status == 'readonly' || $status == 'expired') return array('class'=>'danger','icon'=>'lock','label'=>'Read Only','text'=>'Aplikasi masuk mode baca saja. Aksi tambah/edit/upload/verifikasi dikunci.');
        if ($status == 'blocked') return array('class'=>'dark','icon'=>'ban','label'=>'Blocked','text'=>'Lisensi diblokir oleh portal lisensi.');
        if ($status == 'offline') return array('class'=>'secondary','icon'=>'wifi','label'=>'Offline','text'=>'Portal lisensi belum dapat dihubungi. Status terakhir dipakai.');
        return array('class'=>'secondary','icon'=>'exclamation-triangle','label'=>'Belum Diatur','text'=>'Lisensi belum dikonfigurasi atau belum divalidasi.');
    }

    private function ensureSuperAdmin()
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Lisensi sistem hanya untuk Super Admin.');
    }

    private function isSuperAdminRole1()
    {
        $user = Auth::user();
        if (!$user) return false;
        $roles = DB::table('user_role')->where('id_user', $user->id)->pluck('id_role')->toArray();
        if (in_array(1, $roles)) return true;
        return DB::table('user_role as ur')
            ->join('role as r', 'r.id_role', '=', 'ur.id_role')
            ->where('ur.id_user', $user->id)
            ->where('r.nama_role', 'Super Admin')
            ->count() > 0;
    }
}

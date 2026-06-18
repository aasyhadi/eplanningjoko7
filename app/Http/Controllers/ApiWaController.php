<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogService;
use App\Services\WablasService;
use Exception;

class ApiWaController extends Controller
{
    public function index()
    {
        $this->ensureSuperAdmin();
        $pagetitle = 'Setting API WhatsApp';
        $smalltitle = 'Konfigurasi Wablas dan template notifikasi WA';
        $setting = $this->getOrCreateSetting();
        $statusKoneksi = WablasService::cekStatus(false);
        return view('api-wa.index', compact('pagetitle', 'smalltitle', 'setting', 'statusKoneksi'));
    }

    public function simpan(Request $r)
    {
        $this->ensureSuperAdmin();
        $this->getOrCreateSetting();

        $data = array(
            'nomor_admin' => trim($r->nomor_admin),
            'token' => trim($r->token),
            'domain' => trim($r->domain),
            'endpoint' => trim($r->endpoint),
            'aktif' => (int) $r->aktif,
            'template_delegasi' => $r->template_delegasi,
            'template_upload_hasil' => $r->template_upload_hasil,
            'template_reset_password' => $r->template_reset_password,
            'template_hasil_disetujui' => $r->template_hasil_disetujui,
            'template_hasil_ditolak' => $r->template_hasil_ditolak,
            'updated_at' => date('Y-m-d H:i:s')
        );

        if ($this->columnExists('setting_whatsapp', 'secret_key')) {
            $data['secret_key'] = trim($r->secret_key);
        }
        if ($this->columnExists('setting_whatsapp', 'template_upload_revisi')) {
            $data['template_upload_revisi'] = $r->template_upload_revisi;
        }
        if ($this->columnExists('setting_whatsapp', 'template_deadline_h3')) {
            $data['template_deadline_h3'] = $r->template_deadline_h3;
        }
        if ($this->columnExists('setting_whatsapp', 'template_deadline_h1')) {
            $data['template_deadline_h1'] = $r->template_deadline_h1;
        }
        if ($this->columnExists('setting_whatsapp', 'template_terlambat')) {
            $data['template_terlambat'] = $r->template_terlambat;
        }
        if ($this->columnExists('setting_whatsapp', 'template_surat_baru_superadmin')) {
            $data['template_surat_baru_superadmin'] = $r->template_surat_baru_superadmin;
        }

        if ((int) $r->aktif == 1) {
            if (trim($r->token) == '' || ($this->columnExists('setting_whatsapp', 'secret_key') && trim($r->secret_key) == '')) {
                return redirect('api-wa')->with('error', 'Token dan Secret Key wajib diisi jika API WhatsApp diaktifkan.');
            }
        }

        DB::table('setting_whatsapp')->where('id', 1)->update($data);
        AuditLogService::log('Mengubah setting API WhatsApp', 'API WhatsApp', 'Konfigurasi dan template WA diperbarui.');
        return redirect('api-wa')->with('success', 'Setting API WhatsApp berhasil disimpan. Konfigurasi Wablas dan template pesan sudah diperbarui.');
    }

    public function test(Request $r)
    {
        $this->ensureSuperAdmin();
        $hasil = WablasService::kirimTestKoneksi();
        $status = isset($hasil['status']) && $hasil['status'];
        return redirect('api-wa')->with($status ? 'success' : 'error', isset($hasil['message']) ? $hasil['message'] : 'Test koneksi selesai.');
    }

    private function getOrCreateSetting()
    {
        if (!$this->tableExists('setting_whatsapp')) {
            return (object) array(
                'id' => 1,
                'nomor_admin' => '',
                'token' => '',
                'secret_key' => '',
                'domain' => 'https://console.wablas.com',
                'endpoint' => '',
                'aktif' => 0,
                'template_delegasi' => WablasService::defaultTemplate('delegasi'),
                'template_upload_hasil' => WablasService::defaultTemplate('upload_hasil'),
                'template_upload_revisi' => WablasService::defaultTemplate('upload_revisi'),
                'template_deadline_h3' => WablasService::defaultTemplate('deadline_h3'),
                'template_deadline_h1' => WablasService::defaultTemplate('deadline_h1'),
                'template_terlambat' => WablasService::defaultTemplate('terlambat'),
                'template_reset_password' => WablasService::defaultTemplate('reset_password'),
                'template_hasil_disetujui' => WablasService::defaultTemplate('hasil_disetujui'),
                'template_hasil_ditolak' => WablasService::defaultTemplate('hasil_ditolak'),
                'template_surat_baru_superadmin' => WablasService::defaultTemplate('surat_baru_superadmin')
            );
        }

        $setting = DB::table('setting_whatsapp')->where('id', 1)->first();
        if (!$setting) {
            $insertSetting = array(
                'id' => 1,
                'nama' => 'Wablas Utama',
                'nomor_admin' => '',
                'token' => '',
                'domain' => 'https://console.wablas.com',
                'endpoint' => '',
                'aktif' => 0,
                'template_delegasi' => WablasService::defaultTemplate('delegasi'),
                'template_upload_hasil' => WablasService::defaultTemplate('upload_hasil'),
                'template_upload_revisi' => WablasService::defaultTemplate('upload_revisi'),
                'template_deadline_h3' => WablasService::defaultTemplate('deadline_h3'),
                'template_deadline_h1' => WablasService::defaultTemplate('deadline_h1'),
                'template_terlambat' => WablasService::defaultTemplate('terlambat'),
                'template_reset_password' => WablasService::defaultTemplate('reset_password'),
                'template_hasil_disetujui' => WablasService::defaultTemplate('hasil_disetujui'),
                'template_hasil_ditolak' => WablasService::defaultTemplate('hasil_ditolak'),
                'template_surat_baru_superadmin' => WablasService::defaultTemplate('surat_baru_superadmin'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            );
            if ($this->columnExists('setting_whatsapp', 'secret_key')) {
                $insertSetting['secret_key'] = '';
            }
            DB::table('setting_whatsapp')->insert($insertSetting);
            $setting = DB::table('setting_whatsapp')->where('id', 1)->first();
        }
        return $setting;
    }

    private function columnExists($table, $column)
    {
        try {
            return DB::getSchemaBuilder()->hasColumn($table, $column);
        } catch (Exception $e) {
            return false;
        }
    }

    private function ensureSuperAdmin()
    {
        if (!$this->isSuperAdminRole1()) {
            abort(403, 'Akses hanya untuk Super Admin.');
        }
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

    private function tableExists($table)
    {
        try {
            return DB::getSchemaBuilder()->hasTable($table);
        } catch (Exception $e) {
            return false;
        }
    }
}

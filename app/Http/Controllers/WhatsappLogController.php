<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class WhatsappLogController extends Controller
{
    public function index(Request $r)
    {
        $this->ensureSuperAdmin();
        $pagetitle = 'WhatsApp Log';
        $smalltitle = 'Riwayat pengiriman notifikasi WhatsApp';
        $status = $r->get('status', 'semua');
        $jenis = $r->get('jenis', 'semua');
        $query = DB::table('log_whatsapp')->orderBy('id', 'desc');
        if ($status == 'berhasil') {
            $query->whereIn('status_kirim', array('berhasil','terkirim','success'));
        } elseif ($status == 'gagal') {
            $query->where(function($q){
                $q->where('status_kirim', 'gagal')->orWhere('status_kirim', 'failed')->orWhere('status_kirim', 'error');
            });
        }
        if ($jenis != 'semua' && $this->columnExists('log_whatsapp', 'trigger_event')) {
            $query->where('trigger_event', $jenis);
        }
        $logs = $query->limit(300)->get();
        return view('whatsapp-log.index', compact('pagetitle','smalltitle','logs','status','jenis'));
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

    private function columnExists($table, $column)
    {
        try {
            return DB::getSchemaBuilder()->hasColumn($table, $column);
        } catch (Exception $e) {
            return false;
        }
    }
}

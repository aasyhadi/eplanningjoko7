<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogService;
use Exception;

class BackupLogController extends Controller
{
    public function index()
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Backup log hanya untuk Super Admin.');
        $pagetitle = 'Backup Log';
        $smalltitle = 'Riwayat backup database, berkas, dan lengkap';
        $riwayat = $this->tableExists('backup_log') ? DB::table('backup_log as b')
            ->leftJoin('users as u','u.id','=','b.user_id')
            ->select('b.*','u.nama_pengguna')
            ->orderBy('b.id','desc')->paginate(25) : collect();
        return view('backup-log.index', compact('pagetitle','smalltitle','riwayat'));
    }

    public function download($id)
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Download backup hanya untuk Super Admin.');
        $data = DB::table('backup_log')->where('id',$id)->first();
        if (!$data) abort(404);
        $fullPath = storage_path('app/public/'.$data->lokasi_file);
        if (!file_exists($fullPath)) return redirect('/backup-log')->with('error','File backup tidak ditemukan.');
        AuditLogService::log('Download backup dari log', 'Backup Log', 'File: '.$data->nama_file);
        return response()->download($fullPath, $data->nama_file);
    }

    private function currentRoleIds(){ $user=Auth::user(); if(!$user) return array(); return DB::table('user_role')->where('id_user',$user->id)->pluck('id_role')->toArray(); }
    private function hasRoleName($name){ $user=Auth::user(); if(!$user) return false; return DB::table('user_role as ur')->join('role as r','r.id_role','=','ur.id_role')->where('ur.id_user',$user->id)->where('r.nama_role',$name)->count()>0; }
    private function isSuperAdminRole1(){ return in_array(1,$this->currentRoleIds()) || $this->hasRoleName('Super Admin'); }
    private function tableExists($table){ try { return DB::table('INFORMATION_SCHEMA.TABLES')->where('TABLE_SCHEMA',DB::raw('DATABASE()'))->where('TABLE_NAME',$table)->count()>0; } catch(Exception $e){ return false; } }
}

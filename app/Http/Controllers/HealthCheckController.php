<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Services\WablasService;

class HealthCheckController extends Controller
{
    public function index()
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Health check hanya untuk Super Admin.');
        $pagetitle = 'Health Check';
        $smalltitle = 'Pemeriksaan kesiapan hosting PHP 7.4';
        $checks = array();
        $checks[] = array('label'=>'PHP Version', 'value'=>PHP_VERSION, 'ok'=>version_compare(PHP_VERSION, '7.4.0', '>='));
        $checks[] = array('label'=>'Laravel Version', 'value'=>app()->version(), 'ok'=>true);
        $checks[] = array('label'=>'Storage Writable', 'value'=>is_writable(storage_path()) ? 'Writable' : 'Not Writable', 'ok'=>is_writable(storage_path()));
        $checks[] = array('label'=>'Public Storage Path', 'value'=>is_dir(storage_path('app/public')) ? 'Ada' : 'Belum Ada', 'ok'=>is_dir(storage_path('app/public')));
        $checks[] = array('label'=>'ZipArchive', 'value'=>class_exists('ZipArchive') ? 'Aktif' : 'Tidak Aktif', 'ok'=>class_exists('ZipArchive'));
        try { DB::select('SELECT 1'); $dbOk = true; } catch (Exception $e) { $dbOk = false; }
        $checks[] = array('label'=>'Database', 'value'=>$dbOk ? 'Connected' : 'Error', 'ok'=>$dbOk);
        $checks[] = array('label'=>'Backup Folder', 'value'=>is_dir(storage_path('app/public/backup')) ? 'Ada' : 'Belum Ada', 'ok'=>is_dir(storage_path('app/public/backup')));
        $waStatus = WablasService::cekStatus(false);
        $checks[] = array('label'=>'WhatsApp API', 'value'=>isset($waStatus['message']) ? $waStatus['message'] : 'Tidak diketahui', 'ok'=>isset($waStatus['status']) && $waStatus['status']);

        $lastBackup = null;
        if ($this->tableExists('backup_log')) $lastBackup = DB::table('backup_log')->orderBy('id','desc')->first();
        return view('health-check.index', compact('pagetitle','smalltitle','checks','lastBackup'));
    }
    private function currentRoleIds(){ $user=Auth::user(); if(!$user) return array(); return DB::table('user_role')->where('id_user',$user->id)->pluck('id_role')->toArray(); }
    private function hasRoleName($name){ $user=Auth::user(); if(!$user) return false; return DB::table('user_role as ur')->join('role as r','r.id_role','=','ur.id_role')->where('ur.id_user',$user->id)->where('r.nama_role',$name)->count()>0; }
    private function isSuperAdminRole1(){ return in_array(1,$this->currentRoleIds()) || $this->hasRoleName('Super Admin'); }
    private function tableExists($table){ try { return DB::table('INFORMATION_SCHEMA.TABLES')->where('TABLE_SCHEMA',DB::raw('DATABASE()'))->where('TABLE_NAME',$table)->count()>0; } catch(Exception $e){ return false; } }
}

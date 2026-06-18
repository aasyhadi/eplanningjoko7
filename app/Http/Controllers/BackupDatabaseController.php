<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogService;
use Exception;

class BackupDatabaseController extends Controller
{
    public function index()
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Backup database hanya untuk Super Admin.');
        $pagetitle = 'Backup Database';
        $smalltitle = 'Backup database MySQL aplikasi';
        $riwayat = $this->backupHistory('Backup Database');
        $lastBackup = $riwayat->first();
        $dbName = DB::getDatabaseName();
        $phpVersion = PHP_VERSION;
        return view('backup-database.index', compact('pagetitle','smalltitle','riwayat','lastBackup','dbName','phpVersion'));
    }

    public function proses(Request $r)
    {
        if (!$this->isSuperAdminRole1()) return redirect('/backup-database')->with('error','Backup database hanya untuk Super Admin.');

        try {
            $backupDir = storage_path('app/public/backup/database');
            if (!is_dir($backupDir)) @mkdir($backupDir, 0775, true);

            $namaFile = 'database_'.date('Ymd_His').'.sql';
            $fullPath = $backupDir.DIRECTORY_SEPARATOR.$namaFile;
            $sql = $this->generateSqlDump();
            file_put_contents($fullPath, $sql);

            $ukuran = $this->formatBytes(file_exists($fullPath) ? filesize($fullPath) : 0);
            $lokasi = 'backup/database/'.$namaFile;
            $this->insertBackupLog('Backup Database', $namaFile, $ukuran, $lokasi);
            AuditLogService::log('Backup database sistem', 'Backup Database', 'File: '.$namaFile.' | Ukuran: '.$ukuran);
            return redirect('/backup-database')->with('success','Backup database berhasil dibuat. File backup tersimpan pada folder backup/database. Nama file: '.$namaFile);
        } catch (Exception $e) {
            AuditLogService::log('Backup database gagal', 'Backup Database', $e->getMessage());
            return redirect('/backup-database')->with('error','Backup database gagal: '.$e->getMessage());
        }
    }

    public function download($id)
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Download backup hanya untuk Super Admin.');
        $data = DB::table('backup_log')->where('id',$id)->where('jenis_backup','Backup Database')->first();
        if (!$data) abort(404);
        $fullPath = storage_path('app/public/'.$data->lokasi_file);
        if (!file_exists($fullPath)) return redirect('/backup-database')->with('error','File backup tidak ditemukan.');
        AuditLogService::log('Download backup database', 'Backup Database', 'File: '.$data->nama_file);
        return response()->download($fullPath, $data->nama_file);
    }

    private function generateSqlDump()
    {
        $dbName = DB::getDatabaseName();
        $output = "-- Backup Database ePlanning Joko\n";
        $output .= "-- Database: `".$dbName."`\n";
        $output .= "-- Generated at: ".date('Y-m-d H:i:s')."\n\n";
        $output .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        $tables = DB::select('SHOW FULL TABLES WHERE Table_type = ?', array('BASE TABLE'));
        $tableKey = 'Tables_in_'.$dbName;
        foreach ($tables as $tableRow) {
            $table = isset($tableRow->$tableKey) ? $tableRow->$tableKey : array_values((array)$tableRow)[0];
            $create = DB::select('SHOW CREATE TABLE `'.$table.'`');
            $createArray = (array) $create[0];
            $createSql = isset($createArray['Create Table']) ? $createArray['Create Table'] : array_values($createArray)[1];

            $output .= "-- ----------------------------\n";
            $output .= "-- Table structure for `".$table."`\n";
            $output .= "-- ----------------------------\n";
            $output .= "DROP TABLE IF EXISTS `".$table."`;\n".$createSql.";\n\n";
            $output .= "-- Records of `".$table."`\n";

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $values = array();
                foreach ((array)$row as $value) $values[] = $this->sqlValue($value);
                $output .= "INSERT INTO `".$table."` VALUES (".implode(',', $values).");\n";
            }
            $output .= "\n";
        }
        $output .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        return $output;
    }

    private function sqlValue($value)
    {
        if (is_null($value)) return 'NULL';
        if (is_bool($value)) return $value ? '1' : '0';
        return "'".str_replace(array('\\', "'", "\r", "\n"), array('\\\\', "\\'", '\\r', '\\n'), (string)$value)."'";
    }

    private function backupHistory($jenis)
    {
        if (!$this->tableExists('backup_log')) return collect();
        return DB::table('backup_log')->where('jenis_backup',$jenis)->orderBy('id','desc')->limit(20)->get();
    }

    private function insertBackupLog($jenis, $namaFile, $ukuran, $lokasi)
    {
        if (!$this->tableExists('backup_log')) return;
        DB::table('backup_log')->insert(array('user_id'=>Auth::check()?Auth::user()->id:null,'jenis_backup'=>$jenis,'nama_file'=>$namaFile,'ukuran_file'=>$ukuran,'lokasi_file'=>$lokasi,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));
    }

    private function formatBytes($bytes)
    {
        $bytes = (float)$bytes;
        if ($bytes >= 1073741824) return number_format($bytes/1073741824,2,',','.').' GB';
        if ($bytes >= 1048576) return number_format($bytes/1048576,2,',','.').' MB';
        if ($bytes >= 1024) return number_format($bytes/1024,2,',','.').' KB';
        return number_format($bytes,0,',','.').' B';
    }

    private function currentRoleIds(){ $user=Auth::user(); if(!$user) return array(); return DB::table('user_role')->where('id_user',$user->id)->pluck('id_role')->toArray(); }
    private function hasRoleName($name){ $user=Auth::user(); if(!$user) return false; return DB::table('user_role as ur')->join('role as r','r.id_role','=','ur.id_role')->where('ur.id_user',$user->id)->where('r.nama_role',$name)->count()>0; }
    private function isSuperAdminRole1(){ return in_array(1,$this->currentRoleIds()) || $this->hasRoleName('Super Admin'); }
    private function tableExists($table){ try { return DB::table('INFORMATION_SCHEMA.TABLES')->where('TABLE_SCHEMA',DB::raw('DATABASE()'))->where('TABLE_NAME',$table)->count()>0; } catch(Exception $e){ return false; } }
}

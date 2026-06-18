<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogService;
use Exception;
use ZipArchive;

class BackupLengkapController extends Controller
{
    public function index()
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Backup lengkap hanya untuk Super Admin.');
        $pagetitle = 'Backup Lengkap';
        $smalltitle = 'Backup database dan berkas dalam satu paket ZIP';
        $riwayat = $this->backupHistory('Backup Lengkap');
        $storageSettings = $this->storageSettings();
        $storageStats = $this->storageStats($storageSettings);
        return view('backup-lengkap.index', compact('pagetitle','smalltitle','riwayat','storageStats','storageSettings'));
    }

    public function proses(Request $r)
    {
        if (!$this->isSuperAdminRole1()) return redirect('/backup-lengkap')->with('error','Backup lengkap hanya untuk Super Admin.');
        if (!class_exists('ZipArchive')) return redirect('/backup-lengkap')->with('error','Ekstensi ZipArchive belum aktif di server PHP 7.4.');

        try {
            $backupDir = storage_path('app/public/backup/full');
            if (!is_dir($backupDir)) @mkdir($backupDir, 0775, true);
            $namaFile = 'backup_lengkap_'.date('Ymd_His').'.zip';
            $fullPath = $backupDir.DIRECTORY_SEPARATOR.$namaFile;

            $zip = new ZipArchive();
            if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                return redirect('/backup-lengkap')->with('error','File ZIP backup lengkap tidak dapat dibuat.');
            }

            $zip->addFromString('database/database.sql', $this->generateSqlDump());
            foreach ($this->folderOptions() as $info) {
                if (file_exists($info['path'])) $this->addPathToZip($zip, $info['path'], 'files/'.$info['folder']);
                else $zip->addFromString('files/'.$info['folder'].'/.folder_tidak_ditemukan.txt', 'Folder belum tersedia: '.$info['path']);
            }
            $zip->close();

            $ukuran = $this->formatBytes(file_exists($fullPath) ? filesize($fullPath) : 0);
            $lokasi = 'backup/full/'.$namaFile;
            $this->insertBackupLog('Backup Lengkap', $namaFile, $ukuran, $lokasi);
            AuditLogService::log('Backup lengkap sistem', 'Backup Lengkap', 'File: '.$namaFile.' | Ukuran: '.$ukuran);
            return redirect('/backup-lengkap')->with('success','Backup lengkap sistem berhasil dibuat. File backup tersimpan pada folder backup/full. Nama file: '.$namaFile);
        } catch (Exception $e) {
            AuditLogService::log('Backup lengkap gagal', 'Backup Lengkap', $e->getMessage());
            return redirect('/backup-lengkap')->with('error','Backup lengkap gagal: '.$e->getMessage());
        }
    }

    public function download($id)
    {
        if (!$this->isSuperAdminRole1()) abort(403, 'Download backup hanya untuk Super Admin.');
        $data = DB::table('backup_log')->where('id',$id)->where('jenis_backup','Backup Lengkap')->first();
        if (!$data) abort(404);
        $fullPath = storage_path('app/public/'.$data->lokasi_file);
        if (!file_exists($fullPath)) return redirect('/backup-lengkap')->with('error','File backup tidak ditemukan.');
        AuditLogService::log('Download backup lengkap', 'Backup Lengkap', 'File: '.$data->nama_file);
        return response()->download($fullPath, $data->nama_file);
    }


    public function simpanPengaturan(Request $r)
    {
        if (!$this->isSuperAdminRole1()) return redirect('/backup-lengkap')->with('error','Pengaturan storage hanya untuk Super Admin.');
        $limitGb = (float) str_replace(',', '.', $r->input('hosting_limit_gb', 5));
        $retensiHari = (int) $r->input('backup_retention_days', 30);
        $warningPercent = (int) $r->input('storage_warning_percent', 80);
        $criticalPercent = (int) $r->input('storage_critical_percent', 90);

        if ($limitGb <= 0) $limitGb = 5;
        if ($retensiHari < 1) $retensiHari = 30;
        if ($warningPercent < 1 || $warningPercent > 100) $warningPercent = 80;
        if ($criticalPercent < 1 || $criticalPercent > 100) $criticalPercent = 90;
        if ($criticalPercent <= $warningPercent) $criticalPercent = min(100, $warningPercent + 10);

        $this->setSetting('hosting_limit_gb', $limitGb);
        $this->setSetting('backup_retention_days', $retensiHari);
        $this->setSetting('storage_warning_percent', $warningPercent);
        $this->setSetting('storage_critical_percent', $criticalPercent);
        AuditLogService::log('Update pengaturan storage', 'Backup Lengkap', 'Limit: '.$limitGb.' GB | Retensi: '.$retensiHari.' hari');
        return redirect('/backup-lengkap')->with('success','Pengaturan storage berhasil disimpan.');
    }

    public function hapus($id)
    {
        if (!$this->isSuperAdminRole1()) return redirect('/backup-lengkap')->with('error','Hapus backup hanya untuk Super Admin.');
        $data = DB::table('backup_log')->where('id',$id)->where('jenis_backup','Backup Lengkap')->first();
        if (!$data) return redirect('/backup-lengkap')->with('error','Data backup tidak ditemukan.');
        return $this->hapusBackupRecord($data, 'Backup lengkap dihapus: ');
    }

    public function hapusTerpilih(Request $r)
    {
        if (!$this->isSuperAdminRole1()) return redirect('/backup-lengkap')->with('error','Hapus backup hanya untuk Super Admin.');
        $ids = $r->input('backup_ids', array());
        if (!is_array($ids) || count($ids) == 0) return redirect('/backup-lengkap')->with('error','Pilih minimal satu backup yang akan dihapus.');
        $rows = DB::table('backup_log')->where('jenis_backup','Backup Lengkap')->whereIn('id', $ids)->get();
        $jumlah = 0; $gagal = 0;
        foreach ($rows as $row) {
            $ok = $this->hapusBackupFileDanLog($row);
            if ($ok) $jumlah++; else $gagal++;
        }
        AuditLogService::log('Hapus backup lengkap terpilih', 'Backup Lengkap', 'Berhasil: '.$jumlah.' | Gagal: '.$gagal);
        return redirect('/backup-lengkap')->with('success','Backup terpilih berhasil dihapus: '.$jumlah.' file.'.($gagal ? ' Gagal: '.$gagal.' file.' : ''));
    }

    public function hapusLama()
    {
        if (!$this->isSuperAdminRole1()) return redirect('/backup-lengkap')->with('error','Hapus backup hanya untuk Super Admin.');
        $settings = $this->storageSettings();
        $days = (int) $settings['backup_retention_days'];
        if ($days < 1) $days = 30;
        $latest = DB::table('backup_log')->where('jenis_backup','Backup Lengkap')->orderBy('created_at','desc')->first();
        $threshold = date('Y-m-d H:i:s', strtotime('-'.$days.' days'));
        $rows = DB::table('backup_log')->where('jenis_backup','Backup Lengkap')->where('created_at','<',$threshold)->get();
        $jumlah = 0; $gagal = 0;
        foreach ($rows as $row) {
            // Jangan hapus backup terbaru walau tanggal server kurang tepat.
            if ($latest && $latest->id == $row->id) continue;
            $ok = $this->hapusBackupFileDanLog($row);
            if ($ok) $jumlah++; else $gagal++;
        }
        AuditLogService::log('Hapus backup lama', 'Backup Lengkap', 'Retensi: '.$days.' hari | Berhasil: '.$jumlah.' | Gagal: '.$gagal);
        return redirect('/backup-lengkap')->with('success','Backup lebih dari '.$days.' hari berhasil dihapus: '.$jumlah.' file.'.($gagal ? ' Gagal: '.$gagal.' file.' : ''));
    }


    private function storageStats($settings = null)
    {
        $items = array(
            array('label'=>'Aplikasi', 'path'=>base_path(), 'exclude'=>array(storage_path('app/public/backup'))),
            array('label'=>'Upload Berkas', 'path'=>storage_path('app/public/penugasan'), 'exclude'=>array()),
            array('label'=>'Backup', 'path'=>storage_path('app/public/backup'), 'exclude'=>array()),
            array('label'=>'Public File', 'path'=>public_path(), 'exclude'=>array()),
            array('label'=>'Log Sistem', 'path'=>storage_path('logs'), 'exclude'=>array())
        );
        $data = array();
        $total = 0;
        foreach ($items as $item) {
            $bytes = $this->folderSize($item['path'], $item['exclude']);
            $total += $bytes;
            $data[] = array(
                'label' => $item['label'],
                'path' => $item['path'],
                'bytes' => $bytes,
                'size' => $this->formatBytes($bytes),
                'mb' => round($bytes / 1048576, 2)
            );
        }
        if (!$settings) $settings = $this->storageSettings();
        $hostingLimitGb = isset($settings['hosting_limit_gb']) ? (float) $settings['hosting_limit_gb'] : 0;
        $warningPercent = isset($settings['storage_warning_percent']) ? (int) $settings['storage_warning_percent'] : 80;
        $criticalPercent = isset($settings['storage_critical_percent']) ? (int) $settings['storage_critical_percent'] : 90;
        $limitBytes = $hostingLimitGb > 0 ? ((float) $hostingLimitGb * 1073741824) : 0;
        $percent = $limitBytes > 0 ? round(($total / $limitBytes) * 100, 2) : 0;
        $remainingBytes = $limitBytes > 0 ? max(0, $limitBytes - $total) : 0;
        $status = 'Aman';
        $statusClass = 'success';
        if ($limitBytes > 0 && $percent >= $criticalPercent) { $status = 'Hampir Penuh'; $statusClass = 'danger'; }
        elseif ($limitBytes > 0 && $percent >= $warningPercent) { $status = 'Perhatian'; $statusClass = 'warning'; }
        return array(
            'items' => $data,
            'total_bytes' => $total,
            'total_size' => $this->formatBytes($total),
            'limit_gb' => $hostingLimitGb,
            'limit_size' => $limitBytes > 0 ? $this->formatBytes($limitBytes) : 'Belum diset',
            'remaining_size' => $limitBytes > 0 ? $this->formatBytes($remainingBytes) : '-',
            'percent' => $percent,
            'status' => $limitBytes > 0 ? $status : 'Limit belum diset',
            'status_class' => $limitBytes > 0 ? $statusClass : 'secondary'
        );
    }

    private function folderSize($path, $exclude = array())
    {
        if (!file_exists($path)) return 0;
        if (is_file($path)) return filesize($path);
        $total = 0;
        try {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                $real = $file->getRealPath();
                $skip = false;
                foreach ($exclude as $ex) {
                    if ($ex && strpos($real, $ex) === 0) { $skip = true; break; }
                }
                if (!$skip && $file->isFile()) $total += $file->getSize();
            }
        } catch (Exception $e) { return 0; }
        return $total;
    }


    private function storageSettings()
    {
        $defaults = array(
            'hosting_limit_gb' => env('HOSTING_LIMIT_GB', 5),
            'backup_retention_days' => 30,
            'storage_warning_percent' => 80,
            'storage_critical_percent' => 90
        );
        if (!$this->tableExists('setting_sistem')) return $defaults;
        try {
            $rows = DB::table('setting_sistem')->whereIn('nama_setting', array_keys($defaults))->get();
            foreach ($rows as $row) {
                $defaults[$row->nama_setting] = $row->nilai_setting;
            }
        } catch (Exception $e) {}
        return $defaults;
    }

    private function setSetting($key, $value)
    {
        if (!$this->tableExists('setting_sistem')) return;
        $now = date('Y-m-d H:i:s');
        $exists = DB::table('setting_sistem')->where('nama_setting',$key)->count();
        if ($exists) {
            DB::table('setting_sistem')->where('nama_setting',$key)->update(array('nilai_setting'=>(string)$value,'updated_at'=>$now));
        } else {
            DB::table('setting_sistem')->insert(array('nama_setting'=>$key,'nilai_setting'=>(string)$value,'keterangan'=>'Pengaturan storage dan backup','created_at'=>$now,'updated_at'=>$now));
        }
    }

    private function hapusBackupRecord($data, $prefix)
    {
        $ok = $this->hapusBackupFileDanLog($data);
        if ($ok) {
            AuditLogService::log('Hapus backup lengkap', 'Backup Lengkap', $prefix.$data->nama_file);
            return redirect('/backup-lengkap')->with('success','Backup berhasil dihapus: '.$data->nama_file);
        }
        return redirect('/backup-lengkap')->with('error','File backup gagal dihapus atau tidak ditemukan: '.$data->nama_file);
    }

    private function hapusBackupFileDanLog($data)
    {
        if (!$data || empty($data->lokasi_file)) return false;
        $fullPath = storage_path('app/public/'.$data->lokasi_file);
        $fileOk = true;
        if (file_exists($fullPath)) $fileOk = @unlink($fullPath);
        if ($fileOk) DB::table('backup_log')->where('id',$data->id)->delete();
        return $fileOk;
    }

    private function usiaBackup($createdAt)
    {
        if (!$createdAt) return '-';
        $days = floor((time() - strtotime($createdAt)) / 86400);
        if ($days <= 0) return 'Hari ini';
        return $days.' hari';
    }


    private function folderOptions()
    {
        return array(
            array('folder'=>'lampiran-surat', 'path'=>storage_path('app/public/penugasan/admin')),
            array('folder'=>'berkas-hasil', 'path'=>storage_path('app/public/penugasan/hasil')),
            array('folder'=>'profile', 'path'=>storage_path('app/public/profile')),
            array('folder'=>'logs', 'path'=>storage_path('logs'))
        );
    }

    private function addPathToZip($zip, $path, $zipPath)
    {
        if (is_file($path)) { $zip->addFile($path, $zipPath.'/'.basename($path)); return; }
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
        foreach ($files as $file) {
            $filePath = $file->getRealPath();
            $relativePath = trim(str_replace($path, '', $filePath), DIRECTORY_SEPARATOR);
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            $targetPath = trim($zipPath.'/'.$relativePath, '/');
            if ($file->isDir()) $zip->addEmptyDir($targetPath); else $zip->addFile($filePath, $targetPath);
        }
    }

    private function generateSqlDump()
    {
        $dbName = DB::getDatabaseName();
        $output = "-- Backup Lengkap ePlanning Joko\n-- Database: `".$dbName."`\n-- Generated at: ".date('Y-m-d H:i:s')."\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
        $tables = DB::select('SHOW FULL TABLES WHERE Table_type = ?', array('BASE TABLE'));
        $tableKey = 'Tables_in_'.$dbName;
        foreach ($tables as $tableRow) {
            $table = isset($tableRow->$tableKey) ? $tableRow->$tableKey : array_values((array)$tableRow)[0];
            $create = DB::select('SHOW CREATE TABLE `'.$table.'`');
            $createArray = (array)$create[0];
            $createSql = isset($createArray['Create Table']) ? $createArray['Create Table'] : array_values($createArray)[1];
            $output .= "DROP TABLE IF EXISTS `".$table."`;\n".$createSql.";\n\n";
            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $values = array(); foreach ((array)$row as $value) $values[] = $this->sqlValue($value);
                $output .= "INSERT INTO `".$table."` VALUES (".implode(',', $values).");\n";
            }
            $output .= "\n";
        }
        return $output."SET FOREIGN_KEY_CHECKS = 1;\n";
    }
    private function sqlValue($value){ if(is_null($value)) return 'NULL'; if(is_bool($value)) return $value?'1':'0'; return "'".str_replace(array('\\',"'","\r","\n"), array('\\\\',"\\'",'\\r','\\n'), (string)$value)."'"; }
    private function backupHistory($jenis){ if(!$this->tableExists('backup_log')) return collect(); return DB::table('backup_log')->where('jenis_backup',$jenis)->orderBy('id','desc')->limit(20)->get(); }
    private function insertBackupLog($jenis,$namaFile,$ukuran,$lokasi){ if(!$this->tableExists('backup_log')) return; DB::table('backup_log')->insert(array('user_id'=>Auth::check()?Auth::user()->id:null,'jenis_backup'=>$jenis,'nama_file'=>$namaFile,'ukuran_file'=>$ukuran,'lokasi_file'=>$lokasi,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s'))); }
    private function formatBytes($bytes){ $bytes=(float)$bytes; if($bytes>=1073741824)return number_format($bytes/1073741824,2,',','.').' GB'; if($bytes>=1048576)return number_format($bytes/1048576,2,',','.').' MB'; if($bytes>=1024)return number_format($bytes/1024,2,',','.').' KB'; return number_format($bytes,0,',','.').' B'; }
    private function currentRoleIds(){ $user=Auth::user(); if(!$user) return array(); return DB::table('user_role')->where('id_user',$user->id)->pluck('id_role')->toArray(); }
    private function hasRoleName($name){ $user=Auth::user(); if(!$user) return false; return DB::table('user_role as ur')->join('role as r','r.id_role','=','ur.id_role')->where('ur.id_user',$user->id)->where('r.nama_role',$name)->count()>0; }
    private function isSuperAdminRole1(){ return in_array(1,$this->currentRoleIds()) || $this->hasRoleName('Super Admin'); }
    private function tableExists($table){ try { return DB::table('INFORMATION_SCHEMA.TABLES')->where('TABLE_SCHEMA',DB::raw('DATABASE()'))->where('TABLE_NAME',$table)->count()>0; } catch(Exception $e){ return false; } }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditLogService;
use Exception;
use ZipArchive;

class BackupBerkasController extends Controller
{
    public function index()
    {
        if (!$this->isSuperAdminRole1()) {
            abort(403, 'Halaman backup berkas hanya untuk Super Admin.');
        }

        $pagetitle = 'Backup Berkas';
        $smalltitle = 'Backup dokumen dan arsip sistem';
        $riwayat = collect();
        if ($this->tableExists('backup_log')) {
            $riwayat = DB::table('backup_log')
                ->orderBy('id', 'desc')
                ->limit(20)
                ->get();
        }

        $folderOptions = $this->folderOptions();
        return view('backup-berkas.index', compact('pagetitle','smalltitle','riwayat','folderOptions'));
    }

    public function proses(Request $r)
    {
        if (!$this->isSuperAdminRole1()) {
            return redirect('/backup-berkas')->with('error', 'Backup berkas hanya untuk Super Admin.');
        }

        if (!class_exists('ZipArchive')) {
            return redirect('/backup-berkas')->with('error', 'Ekstensi ZipArchive belum aktif di server. Aktifkan extension=zip pada PHP 7.4.');
        }

        $pilihan = $r->input('folder', array());
        if (!is_array($pilihan) || count($pilihan) == 0) {
            return redirect('/backup-berkas')->with('error', 'Pilih minimal satu jenis berkas yang akan dibackup.');
        }

        $options = $this->folderOptions();
        $selected = array();
        foreach ($pilihan as $key) {
            if (isset($options[$key])) {
                $selected[$key] = $options[$key];
            }
        }

        if (count($selected) == 0) {
            return redirect('/backup-berkas')->with('error', 'Pilihan folder tidak valid.');
        }

        $backupDir = storage_path('app/public/backup/files');
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0775, true);
        }

        $namaFile = 'backup_berkas_'.date('Ymd_His').'.zip';
        $fullPath = $backupDir.DIRECTORY_SEPARATOR.$namaFile;
        $zip = new ZipArchive();
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return redirect('/backup-berkas')->with('error', 'File ZIP backup tidak dapat dibuat.');
        }

        foreach ($selected as $key => $info) {
            $absolutePath = $info['path'];
            $labelFolder = $info['folder'];
            if (file_exists($absolutePath)) {
                $this->addPathToZip($zip, $absolutePath, $labelFolder);
            } else {
                $zip->addFromString($labelFolder.'/.folder_tidak_ditemukan.txt', 'Folder belum tersedia pada server: '.$absolutePath);
            }
        }
        $zip->close();

        $ukuranBytes = file_exists($fullPath) ? filesize($fullPath) : 0;
        $ukuran = $this->formatBytes($ukuranBytes);
        $lokasi = 'backup/files/'.$namaFile;

        if ($this->tableExists('backup_log')) {
            DB::table('backup_log')->insert(array(
                'user_id' => Auth::check() ? Auth::user()->id : null,
                'jenis_backup' => 'Backup Berkas',
                'nama_file' => $namaFile,
                'ukuran_file' => $ukuran,
                'lokasi_file' => $lokasi,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));
        }

        AuditLogService::log('Backup berkas sistem', 'Backup Berkas', 'File: '.$namaFile.' | Ukuran: '.$ukuran);
        return redirect('/backup-berkas')->with('success', 'Backup berkas berhasil dibuat. File backup tersimpan pada folder backup/files. Nama file: '.$namaFile);
    }

    public function download($id)
    {
        if (!$this->isSuperAdminRole1()) {
            abort(403, 'Download backup hanya untuk Super Admin.');
        }
        if (!$this->tableExists('backup_log')) {
            abort(404);
        }
        $data = DB::table('backup_log')->where('id', $id)->first();
        if (!$data) {
            abort(404, 'Data backup tidak ditemukan.');
        }
        $lokasi = isset($data->lokasi_file) ? $data->lokasi_file : null;
        $fullPath = storage_path('app/public/'.$lokasi);
        if (!$lokasi || !file_exists($fullPath)) {
            return redirect('/backup-berkas')->with('error', 'File backup tidak ditemukan di storage.');
        }
        AuditLogService::log('Download backup berkas', 'Backup Berkas', 'File: '.$data->nama_file);
        return response()->download($fullPath, $data->nama_file);
    }

    private function addPathToZip($zip, $path, $zipPath)
    {
        if (is_file($path)) {
            $zip->addFile($path, $zipPath.'/'.basename($path));
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $file) {
            $filePath = $file->getRealPath();
            $relativePath = trim(str_replace($path, '', $filePath), DIRECTORY_SEPARATOR);
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            $targetPath = trim($zipPath.'/'.$relativePath, '/');
            if ($file->isDir()) {
                $zip->addEmptyDir($targetPath);
            } else {
                $zip->addFile($filePath, $targetPath);
            }
        }
    }

    private function folderOptions()
    {
        return array(
            'lampiran' => array(
                'label' => 'Lampiran Surat Penugasan',
                'folder' => 'lampiran-surat',
                'path' => storage_path('app/public/penugasan/admin')
            ),
            'berkas_administrator' => array(
                'label' => 'Berkas Administrator',
                'folder' => 'berkas-administrator',
                'path' => storage_path('app/public/penugasan/admin')
            ),
            'berkas_hasil' => array(
                'label' => 'Berkas Hasil Pegawai',
                'folder' => 'berkas-hasil',
                'path' => storage_path('app/public/penugasan/hasil')
            ),
            'foto_profile' => array(
                'label' => 'Foto Profil',
                'folder' => 'foto-profile',
                'path' => storage_path('app/public/profile')
            ),
            'log_wa' => array(
                'label' => 'Log WhatsApp',
                'folder' => 'log-whatsapp',
                'path' => storage_path('logs')
            ),
            'audit_log' => array(
                'label' => 'Audit Log Laravel',
                'folder' => 'audit-log',
                'path' => storage_path('logs')
            )
        );
    }

    private function formatBytes($bytes)
    {
        $bytes = (float) $bytes;
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2, ',', '.') . ' KB';
        }
        return number_format($bytes, 0, ',', '.') . ' B';
    }

    private function currentRoleIds()
    {
        $user = Auth::user();
        if (!$user) return array();
        return DB::table('user_role')->where('id_user', $user->id)->pluck('id_role')->toArray();
    }

    private function hasRoleName($name)
    {
        $user = Auth::user();
        if (!$user) return false;
        return DB::table('user_role as ur')
            ->join('role as r', 'r.id_role', '=', 'ur.id_role')
            ->where('ur.id_user', $user->id)
            ->where('r.nama_role', $name)
            ->count() > 0;
    }

    private function isSuperAdminRole1()
    {
        $roles = $this->currentRoleIds();
        return in_array(1, $roles) || $this->hasRoleName('Super Admin');
    }

    private function tableExists($table)
    {
        try {
            return DB::table('INFORMATION_SCHEMA.TABLES')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $table)
                ->count() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}

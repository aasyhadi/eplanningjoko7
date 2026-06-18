<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class AuditLogService
{
    public static function log($aktivitas, $modul = null, $keterangan = null)
    {
        try {
            if (!self::tableExists('audit_log')) {
                return false;
            }

            DB::table('audit_log')->insert(array(
                'user_id' => Auth::check() ? Auth::user()->id : null,
                'aktivitas' => $aktivitas,
                'modul' => $modul,
                'keterangan' => $keterangan,
                'ip_address' => request() ? request()->ip() : null,
                'user_agent' => request() ? substr((string) request()->userAgent(), 0, 255) : null,
                'created_at' => date('Y-m-d H:i:s')
            ));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    private static function tableExists($table)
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

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Exception;

class LicenseClientService
{
    public static function getSetting()
    {
        self::ensureTable();
        $setting = DB::table('lisensi_sistem_client')->where('id', 1)->first();
        if (!$setting) {
            DB::table('lisensi_sistem_client')->insert(array(
                'id' => 1,
                'system_code' => 'penugasan_staf',
                'system_name' => 'Sistem Penugasan Staf',
                'portal_url' => '',
                'license_key' => '',
                'tenant_code' => '',
                'domain_binding' => request() ? request()->getHost() : '',
                'server_uuid' => self::serverUuid(),
                'status' => 'unconfigured',
                'expired_mode' => 'readonly',
                'package_name' => 'Belum Diatur',
                'max_users' => 0,
                'max_storage_gb' => 0,
                'features_json' => json_encode(self::defaultFeatures()),
                'last_message' => 'Lisensi belum dikonfigurasi.',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));
            $setting = DB::table('lisensi_sistem_client')->where('id', 1)->first();
        }
        return $setting;
    }

    public static function saveSetting($data)
    {
        self::ensureTable();
        self::getSetting();
        DB::table('lisensi_sistem_client')->where('id', 1)->update(array(
            'system_code' => isset($data['system_code']) ? $data['system_code'] : 'penugasan_staf',
            'system_name' => isset($data['system_name']) ? $data['system_name'] : 'Sistem Penugasan Staf',
            'portal_url' => rtrim(isset($data['portal_url']) ? $data['portal_url'] : '', '/'),
            'license_key' => isset($data['license_key']) ? $data['license_key'] : '',
            'tenant_code' => isset($data['tenant_code']) ? $data['tenant_code'] : '',
            'domain_binding' => isset($data['domain_binding']) ? $data['domain_binding'] : (request() ? request()->getHost() : ''),
            'server_uuid' => isset($data['server_uuid']) && trim($data['server_uuid']) != '' ? trim($data['server_uuid']) : self::serverUuid(),
            'expired_mode' => isset($data['expired_mode']) ? $data['expired_mode'] : 'readonly',
            'updated_at' => date('Y-m-d H:i:s')
        ));
        return self::getSetting();
    }

    public static function validateToPortal()
    {
        $setting = self::getSetting();
        if (!$setting->portal_url || !$setting->license_key) {
            self::updateLocalStatus('unconfigured', 'readonly', 'Portal URL dan License Key belum diisi.', null);
            return array('status' => false, 'message' => 'Portal URL dan License Key belum diisi.');
        }

        $payload = array(
            'license_key' => $setting->license_key,
            'system_code' => $setting->system_code,
            'tenant_code' => $setting->tenant_code,
            'domain' => $setting->domain_binding,
            'server_uuid' => $setting->server_uuid,
            'app_url' => url('/'),
            'checked_at' => date('Y-m-d H:i:s')
        );

        $endpoint = rtrim($setting->portal_url, '/').'/api/license/validate';
        $response = self::postJson($endpoint, $payload);

        if (!$response['ok']) {
            self::updateLocalStatus('offline', 'readonly', $response['message'], null);
            return array('status' => false, 'message' => $response['message']);
        }

        $json = json_decode($response['body'], true);
        if (!is_array($json)) {
            self::updateLocalStatus('invalid', 'readonly', 'Response portal lisensi tidak valid.', null);
            return array('status' => false, 'message' => 'Response portal lisensi tidak valid.');
        }

        $isValid = isset($json['valid']) ? (bool) $json['valid'] : (isset($json['status']) && in_array($json['status'], array('active','aktif')));
        $status = isset($json['license']['status']) ? $json['license']['status'] : (isset($json['status']) ? $json['status'] : ($isValid ? 'active' : 'invalid'));
        $expiredMode = isset($json['license']['expired_mode']) ? $json['license']['expired_mode'] : (isset($json['expired_mode']) ? $json['expired_mode'] : $setting->expired_mode);
        $features = isset($json['license']['features']) ? $json['license']['features'] : (isset($json['features']) ? $json['features'] : null);
        $package = isset($json['license']['package']) ? $json['license']['package'] : (isset($json['package']) ? $json['package'] : $setting->package_name);
        $expiresAt = isset($json['license']['expires_at']) ? $json['license']['expires_at'] : (isset($json['expires_at']) ? $json['expires_at'] : null);
        $maxUsers = isset($json['license']['limits']['max_users']) ? (int)$json['license']['limits']['max_users'] : $setting->max_users;
        $maxStorageGb = isset($json['license']['limits']['max_storage_gb']) ? (float)$json['license']['limits']['max_storage_gb'] : $setting->max_storage_gb;

        DB::table('lisensi_sistem_client')->where('id', 1)->update(array(
            'status' => $status,
            'expired_mode' => $expiredMode,
            'package_name' => $package,
            'expires_at' => $expiresAt,
            'max_users' => $maxUsers,
            'max_storage_gb' => $maxStorageGb,
            'features_json' => is_array($features) ? json_encode($features) : $setting->features_json,
            'last_checked_at' => date('Y-m-d H:i:s'),
            'last_message' => isset($json['message']) ? $json['message'] : ($isValid ? 'Lisensi valid.' : 'Lisensi tidak valid.'),
            'raw_response' => $response['body'],
            'updated_at' => date('Y-m-d H:i:s')
        ));

        return array('status' => $isValid, 'message' => $isValid ? 'Validasi lisensi berhasil.' : 'Lisensi tidak valid.');
    }

    public static function features($setting = null)
    {
        if (!$setting) $setting = self::getSetting();
        $features = json_decode($setting->features_json, true);
        return is_array($features) ? $features : self::defaultFeatures();
    }

    public static function hasFeature($feature)
    {
        $setting = self::getSetting();
        if (self::isReadonly()) return false;
        $features = self::features($setting);
        if (isset($features['*']) && $features['*']) return true;
        return isset($features[$feature]) && (bool) $features[$feature];
    }

    public static function isReadonly()
    {
        $setting = self::getSetting();
        if (in_array($setting->status, array('expired','readonly','blocked','invalid'))) return true;
        if ($setting->expires_at && strtotime($setting->expires_at) < strtotime(date('Y-m-d'))) return true;
        return false;
    }

    public static function defaultFeatures()
    {
        return array(
            'penugasan_create' => true,
            'penugasan_update' => true,
            'penugasan_delete' => false,
            'delegasi_staf' => true,
            'upload_hasil' => true,
            'verifikasi_hasil' => true,
            'wa_notification' => true,
            'laporan_pdf' => true,
            'backup_system' => true,
            'storage_management' => true,
            'audit_trail' => true,
            'export_excel' => false
        );
    }

    public static function readOnlyMatrix()
    {
        return array(
            'Tetap bisa dibuka' => array('Login', 'Dashboard', 'Penugasan Aktif', 'Detail Penugasan', 'Arsip', 'Laporan layar', 'Profil pengguna'),
            'Dikunci saat read-only' => array('Tambah surat', 'Edit surat', 'Hapus data', 'Delegasi staf', 'Upload hasil', 'Verifikasi hasil', 'Kirim WA otomatis', 'Cetak/export', 'Backup dan restore', 'Setting API')
        );
    }

    private static function updateLocalStatus($status, $mode, $message, $features)
    {
        $data = array('status'=>$status, 'expired_mode'=>$mode, 'last_checked_at'=>date('Y-m-d H:i:s'), 'last_message'=>$message, 'updated_at'=>date('Y-m-d H:i:s'));
        if (is_array($features)) $data['features_json'] = json_encode($features);
        DB::table('lisensi_sistem_client')->where('id', 1)->update($data);
    }

    private static function postJson($url, $payload)
    {
        try {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Accept: application/json'));
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                $body = curl_exec($ch);
                $err = curl_error($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($body === false) return array('ok'=>false, 'message'=>'Gagal menghubungi portal lisensi: '.$err, 'body'=>'');
                if ($code >= 400) return array('ok'=>false, 'message'=>'Portal lisensi mengembalikan HTTP '.$code, 'body'=>$body);
                return array('ok'=>true, 'message'=>'OK', 'body'=>$body);
            }
            return array('ok'=>false, 'message'=>'Ekstensi cURL belum aktif di server.', 'body'=>'');
        } catch (Exception $e) {
            return array('ok'=>false, 'message'=>$e->getMessage(), 'body'=>'');
        }
    }

    public static function serverUuid()
    {
        $file = storage_path('app/license_server_uuid.txt');
        if (file_exists($file)) return trim(file_get_contents($file));
        $uuid = 'srv-'.sha1(gethostname().'|'.base_path().'|'.time().'|'.rand(1000,9999));
        @file_put_contents($file, $uuid);
        return $uuid;
    }

    private static function ensureTable()
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('lisensi_sistem_client')) {
                DB::statement("CREATE TABLE IF NOT EXISTS `lisensi_sistem_client` (`id` int NOT NULL AUTO_INCREMENT, `system_code` varchar(100) DEFAULT 'penugasan_staf', `system_name` varchar(150) DEFAULT 'Sistem Penugasan Staf', `portal_url` varchar(255) NULL, `license_key` varchar(255) NULL, `tenant_code` varchar(120) NULL, `domain_binding` varchar(255) NULL, `server_uuid` varchar(255) NULL, `status` varchar(30) DEFAULT 'unconfigured', `expired_mode` varchar(30) DEFAULT 'readonly', `package_name` varchar(120) NULL, `expires_at` date NULL, `max_users` int DEFAULT 0, `max_storage_gb` decimal(10,2) DEFAULT 0, `features_json` longtext NULL, `last_checked_at` datetime NULL, `last_message` text NULL, `raw_response` longtext NULL, `created_at` datetime NULL, `updated_at` datetime NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
        } catch (Exception $e) {
            // silent fallback; SQL patch should create the table.
        }
    }
}

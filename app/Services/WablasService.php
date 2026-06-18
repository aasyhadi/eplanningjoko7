<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Exception;

class WablasService
{
    public static function kirimPenugasan($pegawai, $penugasan, $trigger = 'delegasi_penugasan')
    {
        $vars = array(
            'nama_pegawai' => isset($pegawai->nama) ? $pegawai->nama : '-',
            'nomor_surat' => isset($penugasan->nomor_surat) ? $penugasan->nomor_surat : '-',
            'tanggal_surat' => isset($penugasan->tanggal_surat) ? $penugasan->tanggal_surat : '-',
            'tanggal_mulai' => isset($penugasan->tanggal_mulai) ? $penugasan->tanggal_mulai : '-',
            'tanggal_sampai' => isset($penugasan->tanggal_sampai) ? $penugasan->tanggal_sampai : '-',
            'uraian' => isset($penugasan->uraian) ? $penugasan->uraian : '-',
            'catatan_delegasi' => isset($penugasan->isi_delegasi_penugasan) ? $penugasan->isi_delegasi_penugasan : '-',
            'link_detail' => ($penugasan && isset($penugasan->uuid)) ? url('penugasan-staf/view/'.$penugasan->uuid) : url('/')
        );
        return self::sendToPegawai($pegawai, 'delegasi', $vars, $penugasan, $trigger);
    }

    public static function kirimSuratBaruSuperAdmin($penerima, $penugasan, $adminUser = null)
    {
        $vars = array(
            'nama_admin' => $adminUser && isset($adminUser->nama_pengguna) ? $adminUser->nama_pengguna : 'Administrator',
            'nomor_surat' => isset($penugasan->nomor_surat) ? $penugasan->nomor_surat : '-',
            'tanggal_surat' => isset($penugasan->tanggal_surat) ? $penugasan->tanggal_surat : '-',
            'uraian' => isset($penugasan->uraian) ? $penugasan->uraian : '-',
            'link_detail' => ($penugasan && isset($penugasan->uuid)) ? url('penugasan-staf/view/'.$penugasan->uuid) : url('/'),
            'nama_aplikasi' => config('app.name', 'E-Planning & Penugasan Staf')
        );
        return self::sendToPegawai($penerima, 'surat_baru_superadmin', $vars, $penugasan, 'surat_baru_superadmin');
    }

    public static function kirimUploadHasil($pegawai, $penugasan, $adminUser = null)
    {
        $nomor = null;
        $nama = 'Administrator';
        if ($adminUser) {
            $nomor = isset($adminUser->no_hp) ? $adminUser->no_hp : null;
            $nama = isset($adminUser->nama_pengguna) ? $adminUser->nama_pengguna : $nama;
        }
        if (!$nomor && $penugasan && isset($penugasan->created_by) && $penugasan->created_by) {
            $u = DB::table('users')->where('id', $penugasan->created_by)->first();
            if ($u) {
                $nomor = isset($u->no_hp) ? $u->no_hp : null;
                $nama = isset($u->nama_pengguna) ? $u->nama_pengguna : $nama;
            }
        }
        $penerima = (object) array('nama' => $nama, 'no_hp' => $nomor);
        $vars = array(
            'nama_pegawai' => isset($pegawai->nama) ? $pegawai->nama : '-',
            'nomor_surat' => isset($penugasan->nomor_surat) ? $penugasan->nomor_surat : '-',
            'tanggal_upload' => date('d-m-Y H:i'),
            'link_detail' => ($penugasan && isset($penugasan->uuid)) ? url('penugasan-staf/view/'.$penugasan->uuid) : url('/')
        );
        return self::sendToPegawai($penerima, 'upload_hasil', $vars, $penugasan, 'upload_hasil');
    }


    public static function kirimUploadRevisi($pegawai, $penugasan, $adminUser = null)
    {
        $nomor = null;
        $nama = 'Administrator';
        if ($adminUser) {
            $nomor = isset($adminUser->no_hp) ? $adminUser->no_hp : null;
            $nama = isset($adminUser->nama_pengguna) ? $adminUser->nama_pengguna : $nama;
        }
        if (!$nomor && $penugasan && isset($penugasan->created_by) && $penugasan->created_by) {
            $u = DB::table('users')->where('id', $penugasan->created_by)->first();
            if ($u) {
                $nomor = isset($u->no_hp) ? $u->no_hp : null;
                $nama = isset($u->nama_pengguna) ? $u->nama_pengguna : $nama;
            }
        }
        $penerima = (object) array('nama' => $nama, 'no_hp' => $nomor);
        $vars = array(
            'nama_admin' => $nama,
            'nama_pegawai' => isset($pegawai->nama) ? $pegawai->nama : '-',
            'nomor_surat' => isset($penugasan->nomor_surat) ? $penugasan->nomor_surat : '-',
            'tanggal_upload' => date('d-m-Y H:i'),
            'link_detail' => ($penugasan && isset($penugasan->uuid)) ? url('penugasan-staf/view/'.$penugasan->uuid) : url('/')
        );
        return self::sendToPegawai($penerima, 'upload_revisi', $vars, $penugasan, 'upload_revisi');
    }

    public static function kirimResetPassword($pegawai, $user, $password)
    {
        $vars = array(
            'nama' => isset($pegawai->nama) ? $pegawai->nama : (isset($user->nama_pengguna) ? $user->nama_pengguna : '-'),
            'username' => isset($user->username) ? $user->username : '-',
            'password' => $password
        );
        return self::sendToPegawai($pegawai, 'reset_password', $vars, null, 'reset_password');
    }

    public static function kirimHasilDisetujui($pegawai, $penugasan)
    {
        $vars = array(
            'nama_pegawai' => isset($pegawai->nama) ? $pegawai->nama : '-',
            'nomor_surat' => isset($penugasan->nomor_surat) ? $penugasan->nomor_surat : '-',
            'link_detail' => ($penugasan && isset($penugasan->uuid)) ? url('penugasan-staf/view/'.$penugasan->uuid) : url('/')
        );
        return self::sendToPegawai($pegawai, 'hasil_disetujui', $vars, $penugasan, 'hasil_disetujui');
    }

    public static function kirimHasilDitolak($pegawai, $penugasan, $catatan)
    {
        $vars = array(
            'nama_pegawai' => isset($pegawai->nama) ? $pegawai->nama : '-',
            'nomor_surat' => isset($penugasan->nomor_surat) ? $penugasan->nomor_surat : '-',
            'catatan_verifikasi' => $catatan ? $catatan : '-',
            'link_detail' => ($penugasan && isset($penugasan->uuid)) ? url('penugasan-staf/view/'.$penugasan->uuid) : url('/')
        );
        return self::sendToPegawai($pegawai, 'hasil_ditolak', $vars, $penugasan, 'hasil_ditolak');
    }

    public static function kirimTestKoneksi()
    {
        $setting = self::getSetting();
        if (!$setting['ok']) return array('status'=>false,'message'=>$setting['message']);
        $s = $setting['data'];
        if (empty($s->nomor_admin)) {
            return array('status'=>false,'message'=>'Nomor WhatsApp Admin belum diisi.');
        }
        $penerima = (object) array('nama'=>'Admin', 'no_hp'=>$s->nomor_admin);
        $vars = array('tanggal'=>date('d-m-Y H:i'));
        $message = "✅ Test koneksi API WhatsApp berhasil.\n\nWaktu: {tanggal}";
        return self::sendPrepared($penerima, self::renderTemplate($message, $vars), null, 'test_koneksi');
    }

    public static function cekStatus($sendTest = false)
    {
        $setting = self::getSetting(false);
        if (!$setting['ok']) return array('status'=>false,'message'=>$setting['message']);
        $s = $setting['data'];
        if ((int) $s->aktif != 1) return array('status'=>false,'message'=>'API WA nonaktif.');
        if (empty($s->token)) return array('status'=>false,'message'=>'Token kosong.');
        if (self::columnExists('setting_whatsapp', 'secret_key') && empty($s->secret_key)) return array('status'=>false,'message'=>'Secret Key kosong.');
        if (empty($s->domain) && empty($s->endpoint)) return array('status'=>false,'message'=>'Endpoint/domain kosong.');
        if ($sendTest) return self::kirimTestKoneksi();
        return array('status'=>true,'message'=>'Setting API WA aktif dan lengkap.');
    }

    private static function sendToPegawai($pegawai, $templateKey, $vars, $penugasan = null, $trigger = null)
    {
        if (!$pegawai || empty($pegawai->no_hp)) {
            return array('status'=>false,'message'=>'Nomor HP/WA penerima kosong.');
        }
        $setting = self::getSetting();
        if (!$setting['ok']) {
            self::simpanLog($pegawai, $penugasan, '', 'gagal', $setting['message'], $trigger ? $trigger : $templateKey);
            return array('status'=>false,'message'=>$setting['message']);
        }
        $template = self::getTemplateFromSetting($setting['data'], $templateKey);
        $pesan = self::renderTemplate($template, $vars);
        return self::sendPrepared($pegawai, $pesan, $penugasan, $trigger ? $trigger : $templateKey);
    }

    private static function sendPrepared($penerima, $pesan, $penugasan = null, $trigger = 'manual')
    {
        $setting = self::getSetting();
        if (!$setting['ok']) {
            self::simpanLog($penerima, $penugasan, $pesan, 'gagal', $setting['message'], $trigger, null, null);
            return array('status'=>false,'message'=>$setting['message'], 'http_code'=>null, 'raw_response'=>$setting['message']);
        }

        $s = $setting['data'];
        $nomor = self::normalisasiNomor(isset($penerima->no_hp) ? $penerima->no_hp : '');
        if ($nomor == '') {
            self::simpanLog($penerima, $penugasan, $pesan, 'gagal', 'Nomor HP/WA tidak valid.', $trigger, null, null);
            return array('status'=>false,'message'=>'Nomor HP/WA tidak valid.', 'http_code'=>null, 'raw_response'=>'Nomor HP/WA tidak valid.');
        }

        $url = self::buildEndpoint($s);
        $payload = array('phone'=>$nomor, 'message'=>$pesan);
        $response = self::postCurl($url, self::buildAuthorization($s), $payload);

        // Jangan anggap berhasil hanya karena HTTP 200.
        // Banyak API mengembalikan HTTP 200 tetapi body berisi status=false / error.
        $parsed = self::parseWablasResponse($response['body'], $response['http_code'], $response['curl_error']);
        $statusKirim = $parsed['success'] ? 'berhasil' : 'gagal';
        $pesanStatus = $parsed['message'];

        self::simpanLog(
            $penerima,
            $penugasan,
            $pesan,
            $statusKirim,
            $response['body'],
            $trigger,
            $nomor,
            $response['http_code']
        );

        return array(
            'status' => $parsed['success'],
            'message' => $pesanStatus,
            'http_code' => $response['http_code'],
            'raw_response' => $response['body']
        );
    }

    private static function getSetting($mustActive = true)
    {
        if (!self::tableExists('setting_whatsapp')) {
            return array('ok'=>false,'message'=>'Tabel setting_whatsapp belum tersedia. Jalankan SQL patch API WA.', 'data'=>null);
        }
        $q = DB::table('setting_whatsapp')->orderBy('id', 'asc');
        $s = $q->first();
        if (!$s) return array('ok'=>false,'message'=>'Setting WhatsApp belum tersedia.', 'data'=>null);
        if ($mustActive && (int) $s->aktif != 1) return array('ok'=>false,'message'=>'API WhatsApp sedang nonaktif.', 'data'=>$s);
        if (empty($s->token) || (empty($s->domain) && empty($s->endpoint))) return array('ok'=>false,'message'=>'Token/domain API WhatsApp belum lengkap.', 'data'=>$s);
        if (self::columnExists('setting_whatsapp', 'secret_key') && empty($s->secret_key)) return array('ok'=>false,'message'=>'Secret Key API WhatsApp belum diisi.', 'data'=>$s);
        return array('ok'=>true,'message'=>'OK','data'=>$s);
    }

    private static function getTemplateFromSetting($s, $key)
    {
        if ($key == 'delegasi' && isset($s->template_delegasi) && trim($s->template_delegasi) != '') return $s->template_delegasi;
        if ($key == 'upload_hasil' && isset($s->template_upload_hasil) && trim($s->template_upload_hasil) != '') return $s->template_upload_hasil;
        if ($key == 'upload_revisi' && isset($s->template_upload_revisi) && trim($s->template_upload_revisi) != '') return $s->template_upload_revisi;
        if ($key == 'reset_password' && isset($s->template_reset_password) && trim($s->template_reset_password) != '') return $s->template_reset_password;
        if ($key == 'hasil_disetujui' && isset($s->template_hasil_disetujui) && trim($s->template_hasil_disetujui) != '') return $s->template_hasil_disetujui;
        if ($key == 'hasil_ditolak' && isset($s->template_hasil_ditolak) && trim($s->template_hasil_ditolak) != '') return $s->template_hasil_ditolak;
        if ($key == 'deadline_h3' && isset($s->template_deadline_h3) && trim($s->template_deadline_h3) != '') return $s->template_deadline_h3;
        if ($key == 'deadline_h1' && isset($s->template_deadline_h1) && trim($s->template_deadline_h1) != '') return $s->template_deadline_h1;
        if ($key == 'terlambat' && isset($s->template_terlambat) && trim($s->template_terlambat) != '') return $s->template_terlambat;
        if ($key == 'surat_baru_superadmin' && isset($s->template_surat_baru_superadmin) && trim($s->template_surat_baru_superadmin) != '') return $s->template_surat_baru_superadmin;
        return self::defaultTemplate($key);
    }

    public static function defaultTemplate($key)
    {
        if ($key == 'deadline_h3') {
            return "⏰ PENGINGAT DEADLINE H-3\n\nYth. {nama_pegawai}\n\nPenugasan Anda akan jatuh tempo dalam 3 hari.\n\nNomor Surat:\n{nomor_surat}\n\nBatas Waktu:\n{tanggal_sampai}\n\nSilakan selesaikan melalui tautan berikut:\n{link_detail}";
        }
        if ($key == 'deadline_h1') {
            return "⏰ PENGINGAT DEADLINE H-1\n\nYth. {nama_pegawai}\n\nPenugasan Anda akan jatuh tempo besok.\n\nNomor Surat:\n{nomor_surat}\n\nBatas Waktu:\n{tanggal_sampai}\n\nSilakan selesaikan melalui tautan berikut:\n{link_detail}";
        }
        if ($key == 'terlambat') {
            return "⚠️ PENUGASAN TERLAMBAT\n\nYth. {nama_pegawai}\n\nPenugasan berikut telah melewati batas waktu.\n\nNomor Surat:\n{nomor_surat}\n\nBatas Waktu:\n{tanggal_sampai}\n\nMohon segera ditindaklanjuti:\n{link_detail}";
        }
        if ($key == 'surat_baru_superadmin') {
            return "📌 SURAT PENUGASAN BARU\n\nAdministrator:\n{nama_admin}\n\ntelah membuat surat penugasan baru.\n\nNomor Surat:\n{nomor_surat}\n\nTanggal:\n{tanggal_surat}\n\nUraian:\n{uraian}\n\nSilakan lakukan delegasi staf melalui tautan berikut:\n{link_detail}";
        }
        if ($key == 'upload_hasil') {
            return "📌 HASIL PENUGASAN\n\nPegawai:\n{nama_pegawai}\n\nTelah mengunggah hasil penugasan.\n\nNomor Surat:\n{nomor_surat}\n\nTanggal Upload:\n{tanggal_upload}\n\nLihat detail hasil penugasan:\n{link_detail}";
        }
        if ($key == 'upload_revisi') {
            return "📌 REVISI HASIL PENUGASAN\n\nYth. {nama_admin}\n\n{nama_pegawai} telah mengirim ulang revisi hasil penugasan.\n\nNomor Surat:\n{nomor_surat}\n\nTanggal Upload Revisi:\n{tanggal_upload}\n\nSilakan periksa kembali melalui tautan berikut:\n{link_detail}";
        }
        if ($key == 'hasil_disetujui') {
            return "📌 HASIL PENUGASAN DISETUJUI\n\nYth. {nama_pegawai}\n\nHasil penugasan Anda telah disetujui.\n\nNomor Surat:\n{nomor_surat}\n\nLihat detail:\n{link_detail}\n\nTerima kasih.";
        }
        if ($key == 'hasil_ditolak') {
            return "📌 REVISI PENUGASAN\n\nYth. {nama_pegawai}\n\nHasil penugasan perlu diperbaiki.\n\nNomor Surat:\n{nomor_surat}\n\nCatatan:\n{catatan_verifikasi}\n\nSilakan login aplikasi untuk melakukan perbaikan.\n\n{link_detail}";
        }
        if ($key == 'reset_password') {
            return "📌 INFORMASI AKUN\n\nYth. {nama}\n\nAkun Anda telah dibuat / direset.\n\nUsername:\n{username}\n\nPassword:\n{password}\n\nSilakan login dan segera ubah password Anda.";
        }
        return "📌 PENUGASAN BARU\n\nYth. {nama_pegawai}\n\nAnda mendapatkan penugasan baru.\n\nNomor Surat:\n{nomor_surat}\n\nTanggal:\n{tanggal_surat}\n\nUraian:\n{uraian}\n\nLihat detail penugasan:\n{link_detail}";
    }

    public static function renderTemplate($template, $vars)
    {
        foreach ($vars as $k => $v) {
            $template = str_replace('{'.$k.'}', $v, $template);
        }
        return $template;
    }

    private static function buildEndpoint($s)
    {
        if (isset($s->endpoint) && trim($s->endpoint) != '') return trim($s->endpoint);
        $domain = rtrim($s->domain, '/');
        return $domain . '/api/send-message';
    }

    private static function buildAuthorization($s)
    {
        $token = isset($s->token) ? trim($s->token) : '';
        $secretKey = (isset($s->secret_key) && trim($s->secret_key) != '') ? trim($s->secret_key) : '';

        // Wablas pada banyak akun menggunakan format Authorization: TOKEN.SECRET_KEY.
        // Jika secret key belum tersedia, tetap kembalikan token agar kompatibel dengan patch lama/nonaktif.
        if ($secretKey != '') {
            return $token . '.' . $secretKey;
        }

        return $token;
    }

    private static function normalisasiNomor($nomor)
    {
        $nomor = preg_replace('/[^0-9]/', '', (string) $nomor);
        if ($nomor == '' || $nomor == '-') return '';
        if (substr($nomor, 0, 1) == '0') return '62' . substr($nomor, 1);
        return $nomor;
    }

    private static function postCurl($url, $authorization, $payload)
    {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Authorization: ' . $authorization,
                'Content-Type: application/x-www-form-urlencoded'
            ));
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $body = curl_exec($ch);
            $error = curl_error($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($body === false) {
                $body = '';
            }

            return array(
                'success' => false, // success final ditentukan oleh parseWablasResponse()
                'body' => $body,
                'http_code' => $httpCode,
                'curl_error' => $error
            );
        } catch (Exception $e) {
            return array(
                'success' => false,
                'body' => $e->getMessage(),
                'http_code' => null,
                'curl_error' => $e->getMessage()
            );
        }
    }

    private static function parseWablasResponse($body, $httpCode = null, $curlError = null)
    {
        if ($curlError) {
            return array('success'=>false, 'message'=>'CURL error: '.$curlError);
        }

        if ($httpCode === null || (int) $httpCode < 200 || (int) $httpCode >= 300) {
            return array('success'=>false, 'message'=>'HTTP '.$httpCode.' - '.$body);
        }

        $json = json_decode($body, true);

        // Jika bukan JSON, jangan otomatis berhasil. Ini agar tidak muncul berhasil palsu.
        if (!is_array($json)) {
            $plain = strtolower(trim((string) $body));
            if ($plain == 'success' || $plain == 'ok' || strpos($plain, 'success') !== false) {
                return array('success'=>true, 'message'=>$body);
            }
            return array('success'=>false, 'message'=>'Response API tidak valid: '.$body);
        }

        // Format umum Wablas: {"status": true, "message": "..."}
        if (array_key_exists('status', $json)) {
            $st = $json['status'];
            if ($st === true || $st === 1 || $st === '1' || strtolower((string) $st) == 'true' || strtolower((string) $st) == 'success') {
                return array('success'=>true, 'message'=>isset($json['message']) ? $json['message'] : $body);
            }
            return array('success'=>false, 'message'=>isset($json['message']) ? $json['message'] : $body);
        }

        // Format alternatif: {"success": true}
        if (array_key_exists('success', $json)) {
            $st = $json['success'];
            if ($st === true || $st === 1 || $st === '1' || strtolower((string) $st) == 'true') {
                return array('success'=>true, 'message'=>isset($json['message']) ? $json['message'] : $body);
            }
            return array('success'=>false, 'message'=>isset($json['message']) ? $json['message'] : $body);
        }

        // Format batch kadang memiliki data/messages dengan status per pesan.
        if (isset($json['data']) && is_array($json['data'])) {
            $flat = json_encode($json['data']);
            if (stripos($flat, 'invalid') !== false || stripos($flat, 'failed') !== false || stripos($flat, 'error') !== false) {
                return array('success'=>false, 'message'=>$body);
            }
        }

        return array('success'=>false, 'message'=>'Response API tidak memuat status sukses yang jelas: '.$body);
    }

    private static function simpanLog($penerima, $penugasan, $pesan, $status, $response, $trigger, $nomor = null, $httpCode = null)
    {
        if (!self::tableExists('log_whatsapp')) return;
        $insert = array(
            'nomor' => $nomor ? $nomor : (isset($penerima->no_hp) ? $penerima->no_hp : null),
            'nama_penerima' => isset($penerima->nama) ? $penerima->nama : null,
            'pesan' => $pesan,
            'status_kirim' => $status,
            'response_api' => $response,
            'ref_table' => $penugasan ? 'penugasan' : null,
            'ref_id' => ($penugasan && isset($penugasan->id)) ? $penugasan->id : null,
            'trigger_event' => $trigger,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );

        if (self::columnExists('log_whatsapp', 'http_code')) {
            $insert['http_code'] = $httpCode;
        }

        // Kompatibel dengan patch database yang memakai nama kolom lain.
        if (self::columnExists('log_whatsapp', 'raw_response')) {
            $insert['raw_response'] = $response;
        }

        DB::table('log_whatsapp')->insert($insert);
    }

    private static function tableExists($table)
    {
        try { return DB::getSchemaBuilder()->hasTable($table); } catch (Exception $e) { return false; }
    }

    private static function columnExists($table, $column)
    {
        try { return DB::getSchemaBuilder()->hasColumn($table, $column); } catch (Exception $e) { return false; }
    }
}


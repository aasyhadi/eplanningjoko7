<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogService;
use Exception;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        $pagetitle = 'Notifikasi';
        $smalltitle = 'Daftar seluruh notifikasi yang masuk';
        $status = $r->status ? $r->status : 'semua';

        $query = $this->baseQuery();
        if ($status == 'belum') {
            $query->where('n.dibaca', 0);
        } elseif ($status == 'sudah') {
            $query->where('n.dibaca', 1);
        }

        $notifikasi = $query->orderBy('n.id', 'desc')->paginate(15);
        return view('notifikasi.index', compact('pagetitle', 'smalltitle', 'notifikasi', 'status'));
    }

    public function read($id)
    {
        $notif = $this->baseQuery()->where('n.id', $id)->first();
        if (!$notif) {
            return redirect('/notifikasi')->with('error', 'Notifikasi tidak ditemukan atau bukan milik Anda.');
        }

        $updateRead = array('dibaca' => 1);
        if ($this->columnExists('notifikasi', 'dibaca_pada')) {
            $updateRead['dibaca_pada'] = date('Y-m-d H:i:s');
        }
        if ($this->columnExists('notifikasi', 'updated_at')) {
            $updateRead['updated_at'] = date('Y-m-d H:i:s');
        }
        DB::table('notifikasi')->where('id', $id)->update($updateRead);

        AuditLogService::log('Membaca notifikasi', 'Notifikasi', 'ID notifikasi: '.$id);

        if (isset($notif->link) && $notif->link) {
            return redirect($notif->link);
        }
        if (isset($notif->penugasan_uuid) && $notif->penugasan_uuid) {
            return redirect('penugasan-staf/view/'.$notif->penugasan_uuid);
        }
        return redirect('/notifikasi');
    }

    private function baseQuery()
    {
        $query = DB::table('notifikasi as n')
            ->leftJoin('penugasan as p', 'p.id', '=', 'n.id_penugasan')
            ->select(
                'n.*',
                'p.uuid as penugasan_uuid',
                'p.nomor_surat',
                'p.uraian as uraian_penugasan'
            );

        $user = Auth::user();
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->isSuperAdminRole1()) {
            // Super Admin hanya monitoring dashboard. Notifikasi operasional diarahkan ke Administrator/Pengguna.
            $query->where('n.id_user', $user->id);
            return $query;
        }

        if ($this->isAdministratorRole2()) {
            // Administrator melihat notifikasi yang ditujukan kepadanya atau terkait surat yang ia buat.
            $query->where(function ($q) use ($user) {
                $q->where('n.id_user', $user->id);
                if ($this->columnExists('notifikasi', 'id_role')) {
                    $q->orWhere(function($sub) use ($user) {
                        $sub->where('n.id_role', 2);
                        if ($this->columnExists('penugasan', 'created_by')) {
                            $sub->where('p.created_by', $user->id);
                        }
                    });
                } elseif ($this->columnExists('penugasan', 'created_by')) {
                    $q->orWhere('p.created_by', $user->id);
                }
            });
            return $query;
        }

        $pegawai = $this->getPegawaiLogin();
        if ($pegawai) {
            $query->where(function ($q) use ($user, $pegawai) {
                $q->where('n.id_user', $user->id);
                if ($this->columnExists('notifikasi', 'id_pegawai')) {
                    $q->orWhere('n.id_pegawai', $pegawai->id);
                }
                if ($this->columnExists('notifikasi', 'id_role')) {
                    $q->orWhere(function($sub) use ($pegawai) {
                        $sub->where('n.id_role', 3);
                        if ($this->columnExists('notifikasi', 'id_pegawai')) {
                            $sub->where('n.id_pegawai', $pegawai->id);
                        }
                    });
                }
            });
        } else {
            $query->where('n.id_user', $user->id);
        }
        return $query;
    }

    private function getPegawaiLogin()
    {
        $user = Auth::user();
        if (!$user) return null;
        if ($this->columnExists('pegawai', 'id_user')) {
            $pegawai = DB::table('pegawai')->where('id_user', $user->id)->first();
            if ($pegawai) return $pegawai;
        }
        return DB::table('pegawai')->where(function ($q) use ($user) {
            $q->where('email', $user->email)->orWhere('email', $user->username)->orWhere('nama', $user->nama_pengguna);
        })->first();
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
        return DB::table('user_role as ur')->join('role as r', 'r.id_role', '=', 'ur.id_role')
            ->where('ur.id_user', $user->id)->where('r.nama_role', $name)->count() > 0;
    }

    private function isSuperAdminRole1()
    {
        $roles = $this->currentRoleIds();
        return in_array(1, $roles) || $this->hasRoleName('Super Admin');
    }

    private function isAdministratorRole2()
    {
        $roles = $this->currentRoleIds();
        return in_array(2, $roles) || $this->hasRoleName('Administrator');
    }

    private function columnExists($table, $column)
    {
        try {
            return DB::table('INFORMATION_SCHEMA.COLUMNS')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $table)
                ->where('COLUMN_NAME', $column)
                ->count() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}

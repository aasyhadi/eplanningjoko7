<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class LaporanController extends Controller
{
    public function index()
    {
        return redirect('laporan/penugasan-staf');
    }

    public function penugasanStaf(Request $r)
    {
        $pagetitle = 'Laporan Penugasan Staf';
        $smalltitle = 'Ringkasan laporan penugasan staf sesuai hak akses role.';
        $data = $this->queryPenugasan($r)->paginate(25);
        $stat = $this->statistikPenugasan($r);
        $isSuperAdmin = $this->isSuperAdminRole1();
        $isAdministrator = $this->isAdministratorRole2();
        $isPengguna = $this->isPenggunaRole();

        return view('laporan.penugasan-staf', compact(
            'pagetitle', 'smalltitle', 'data', 'stat', 'isSuperAdmin', 'isAdministrator', 'isPengguna'
        ));
    }

    public function cetakPenugasanStaf(Request $r)
    {
        $pagetitle = 'Cetak Laporan Penugasan Staf';
        $smalltitle = 'Dokumen cetak laporan penugasan staf.';
        $data = $this->queryPenugasan($r)->get();
        $stat = $this->statistikPenugasan($r);
        $periode = $this->periodeLabel($r);

        return view('laporan.penugasan-staf-cetak', compact('pagetitle', 'smalltitle', 'data', 'stat', 'periode'));
    }

    private function queryPenugasan(Request $r)
    {
        $q = DB::table('penugasan as p')
            ->leftJoin('pegawai as pg', 'pg.id', '=', 'p.pegawai_delegasi')
            ->leftJoin('users as u', 'u.id', '=', 'p.created_by')
            ->select('p.*', 'pg.nama as nama_pegawai_delegasi', 'u.nama_pengguna as nama_pembuat')
            ->orderBy('p.tanggal_surat', 'desc')
            ->orderBy('p.id', 'desc');

        $this->applyRoleScope($q);

        if ($r->filled('tanggal_mulai')) {
            $q->whereDate('p.tanggal_surat', '>=', $r->tanggal_mulai);
        }
        if ($r->filled('tanggal_sampai')) {
            $q->whereDate('p.tanggal_surat', '<=', $r->tanggal_sampai);
        }
        if ($r->filled('status_tugas') && $this->columnExists('penugasan', 'status_tugas')) {
            $q->where('p.status_tugas', $r->status_tugas);
        }
        if ($r->filled('q')) {
            $keyword = $r->q;
            $q->where(function ($sub) use ($keyword) {
                $sub->where('p.nomor_surat', 'like', '%'.$keyword.'%')
                    ->orWhere('p.uraian', 'like', '%'.$keyword.'%')
                    ->orWhere('pg.nama', 'like', '%'.$keyword.'%');
            });
        }

        return $q;
    }

    private function statistikPenugasan(Request $r)
    {
        $base = DB::table('penugasan as p')
            ->leftJoin('pegawai as pg', 'pg.id', '=', 'p.pegawai_delegasi');
        $this->applyRoleScope($base);

        if ($r->filled('tanggal_mulai')) {
            $base->whereDate('p.tanggal_surat', '>=', $r->tanggal_mulai);
        }
        if ($r->filled('tanggal_sampai')) {
            $base->whereDate('p.tanggal_surat', '<=', $r->tanggal_sampai);
        }
        if ($r->filled('q')) {
            $keyword = $r->q;
            $base->where(function ($sub) use ($keyword) {
                $sub->where('p.nomor_surat', 'like', '%'.$keyword.'%')
                    ->orWhere('p.uraian', 'like', '%'.$keyword.'%')
                    ->orWhere('pg.nama', 'like', '%'.$keyword.'%');
            });
        }

        $total = (clone $base)->count();
        $selesai = $this->columnExists('penugasan', 'status_tugas')
            ? (clone $base)->where('p.status_tugas', 'Selesai')->count()
            : (clone $base)->whereNotNull('p.berkas_hasil')->where('p.berkas_hasil', '<>', '')->count();
        $menunggu = $this->columnExists('penugasan', 'status_tugas')
            ? (clone $base)->where('p.status_tugas', 'Menunggu Verifikasi')->count()
            : 0;
        $aktif = $this->columnExists('penugasan', 'status_tugas')
            ? (clone $base)->where(function ($q) { $q->whereNull('p.status_tugas')->orWhere('p.status_tugas', '<>', 'Selesai'); })->count()
            : (clone $base)->where(function ($q) { $q->whereNull('p.berkas_hasil')->orWhere('p.berkas_hasil', ''); })->count();

        return (object) array(
            'total' => $total,
            'aktif' => $aktif,
            'menunggu' => $menunggu,
            'selesai' => $selesai,
        );
    }

    private function applyRoleScope($q)
    {
        if ($this->isPenggunaRole()) {
            $pegawai = $this->getPegawaiLogin();
            if ($pegawai) {
                $q->where('p.pegawai_delegasi', $pegawai->id);
            } else {
                $q->whereRaw('1 = 0');
            }
        } elseif ($this->isAdministratorRole2() && !$this->isSuperAdminRole1() && $this->columnExists('penugasan', 'created_by')) {
            $q->where('p.created_by', Auth::user()->id);
        }
    }

    private function periodeLabel(Request $r)
    {
        if ($r->filled('tanggal_mulai') && $r->filled('tanggal_sampai')) {
            return tanggal_indonesia($r->tanggal_mulai, true).' s.d. '.tanggal_indonesia($r->tanggal_sampai, true);
        }
        if ($r->filled('tanggal_mulai')) {
            return 'Mulai '.tanggal_indonesia($r->tanggal_mulai, true);
        }
        if ($r->filled('tanggal_sampai')) {
            return 'Sampai '.tanggal_indonesia($r->tanggal_sampai, true);
        }
        return 'Semua Periode';
    }

    private function getPegawaiLogin()
    {
        $user = Auth::user();
        if (!$user) return null;

        if ($this->columnExists('pegawai', 'id_user')) {
            $byUser = DB::table('pegawai')->where('id_user', $user->id)->first();
            if ($byUser) return $byUser;
        }

        return DB::table('pegawai')
            ->where(function ($q) use ($user) {
                $q->where('email', $user->email)
                  ->orWhere('email', $user->username)
                  ->orWhere('nama', $user->nama_pengguna);
            })
            ->first();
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

    private function isAdministratorRole2()
    {
        $roles = $this->currentRoleIds();
        return in_array(2, $roles) || $this->hasRoleName('Administrator');
    }

    private function isPenggunaRole()
    {
        $roles = $this->currentRoleIds();
        if (in_array(1, $roles) || in_array(2, $roles) || $this->hasRoleName('Super Admin') || $this->hasRoleName('Administrator')) {
            return false;
        }
        return in_array(3, $roles) || $this->hasRoleName('Pengguna');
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

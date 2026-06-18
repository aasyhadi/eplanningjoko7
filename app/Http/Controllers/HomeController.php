<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class HomeController extends Controller
{
    public function index()
    {
        $pagetitle = 'Beranda';
        $pegawai = $this->getPegawaiLogin();
        $isSuperAdmin = $this->isSuperAdminRole1();
        $isAdministrator = $this->isAdministratorRole2();
        $isPengguna = $this->isPenggunaRole();

        $totalPegawai = DB::table('pegawai')->count();
        $totalUser = $this->tableExists('users') ? DB::table('users')->count() : 0;
        $totalWaGagal = 0;
        if ($this->tableExists('log_whatsapp')) {
            $totalWaGagal = DB::table('log_whatsapp')->where(function($q){
                $q->where('status_kirim', 'like', '%gagal%')->orWhere('status_kirim', 'like', '%failed%')->orWhere('status_kirim', 'like', '%error%');
            })->count();
        }
        $totalRencana = DB::table('rencana_kegiatan')->count();
        $totalSisaAnggaran = DB::table('dana_sisa')->sum('sisa_anggaran');
        $totalRencanaAnggaran = DB::table('rencana_kegiatan')->sum('total');
        $totalAnggaran = $totalRencanaAnggaran;

        $hasStatusTugas = $this->columnExists('penugasan', 'status_tugas');
        $basePenugasan = DB::table('penugasan');
        if ($isPengguna) {
            if ($pegawai) {
                $basePenugasan->where('pegawai_delegasi', $pegawai->id);
            } else {
                $basePenugasan->whereRaw('1 = 0');
            }
        } elseif ($isAdministrator && !$isSuperAdmin && $this->columnExists('penugasan', 'created_by')) {
            $basePenugasan->where('created_by', Auth::user()->id);
        }

        $totalPenugasan = (clone $basePenugasan)->count();
        $totalBelumDelegasiQuery = (clone $basePenugasan)->where(function($q) use ($hasStatusTugas) {
            $q->whereNull('pegawai_delegasi')->orWhere('pegawai_delegasi', '');
            if ($hasStatusTugas) {
                $q->orWhere('status_tugas', 'Belum Didelegasikan')->orWhere('status_tugas', 'Draft');
            }
        });
        $totalBelumDelegasi = $totalBelumDelegasiQuery->count();
        $totalDidelegasikan = (clone $basePenugasan)->whereNotNull('pegawai_delegasi')->where('pegawai_delegasi', '<>', '')->count();
        $totalSelesai = (clone $basePenugasan)->where(function($q) use ($hasStatusTugas) {
            if ($hasStatusTugas) {
                $q->where('status_tugas', 'Selesai')->orWhereNotNull('berkas_hasil');
            } else {
                $q->whereNotNull('berkas_hasil');
            }
        })->count();
        $totalBelumDibaca = $this->columnExists('penugasan', 'dibaca_pada') ? (clone $basePenugasan)->whereNotNull('pegawai_delegasi')->whereNull('dibaca_pada')->count() : 0;
        $totalMenungguVerifikasi = $hasStatusTugas ? (clone $basePenugasan)->where('status_tugas', 'Menunggu Verifikasi')->count() : 0;

        $penugasanTerbaru = DB::table('penugasan')
            ->select('id','uraian','nomor_surat','tanggal_surat', DB::raw('CAST(uuid AS CHAR) as uuid'))
            ->addSelect($hasStatusTugas ? 'status_tugas' : DB::raw('NULL as status_tugas'));
        if ($isPengguna) {
            if ($pegawai) $penugasanTerbaru->where('pegawai_delegasi', $pegawai->id);
            else $penugasanTerbaru->whereRaw('1 = 0');
        } elseif ($isAdministrator && !$isSuperAdmin && $this->columnExists('penugasan', 'created_by')) {
            $penugasanTerbaru->where('created_by', Auth::user()->id);
        }
        $penugasanTerbaru = $penugasanTerbaru->orderBy('id', 'desc')->limit(5)->get();

        $notifikasiTerbaru = collect();
        $totalNotifikasi = 0;
        if ($this->tableExists('notifikasi')) {
            $notif = DB::table('notifikasi');
            if ($isPengguna && $pegawai && $this->columnExists('notifikasi', 'id_pegawai')) {
                $notif->where('id_pegawai', $pegawai->id);
            } elseif ($isPengguna) {
                $notif->whereRaw('1 = 0');
            }
            $totalNotifikasi = (clone $notif)->where('dibaca', 0)->count();
            $notifikasiTerbaru = $notif->orderBy('id', 'desc')->limit(5)->get();
        }

        $rencanaTerbaru = collect();
        if (!$isPengguna) {
            $rencanaTerbaru = DB::table('rencana_kegiatan as rk')
                ->leftJoin('dana_sisa as ds', function ($join) {
                    $join->on(DB::raw('ds.uuid COLLATE utf8mb4_unicode_ci'), '=', DB::raw('rk.id_dana_sisa COLLATE utf8mb4_unicode_ci'));
                })
                ->select('rk.uraian_kegiatan','rk.vol','rk.sat','rk.total','rk.created_at','ds.kode','ds.uraian')
                ->orderBy('rk.id', 'desc')
                ->limit(5)
                ->get();
        }

        return view('home.index', compact(
            'pagetitle','totalPegawai','totalUser','totalWaGagal','totalPenugasan','totalRencana','totalSisaAnggaran','totalRencanaAnggaran','totalAnggaran',
            'penugasanTerbaru','rencanaTerbaru','isSuperAdmin','isAdministrator','isPengguna',
            'totalBelumDelegasi','totalDidelegasikan','totalSelesai','totalBelumDibaca','totalMenungguVerifikasi','totalNotifikasi','notifikasiTerbaru'
        ));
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

    private function isPenggunaRole()
    {
        $roles = $this->currentRoleIds();
        if ($this->isSuperAdminRole1() || $this->isAdministratorRole2()) return false;
        return in_array(3, $roles) || $this->hasRoleName('Pengguna');
    }

    private function tableExists($table)
    {
        try {
            return DB::table('INFORMATION_SCHEMA.TABLES')->where('TABLE_SCHEMA', DB::raw('DATABASE()'))->where('TABLE_NAME', $table)->count() > 0;
        } catch (Exception $e) { return false; }
    }

    private function columnExists($table, $column)
    {
        try {
            return DB::table('INFORMATION_SCHEMA.COLUMNS')->where('TABLE_SCHEMA', DB::raw('DATABASE()'))->where('TABLE_NAME', $table)->where('COLUMN_NAME', $column)->count() > 0;
        } catch (Exception $e) { return false; }
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Services\WablasService;
use App\Services\AuditLogService;
use Exception;

class PenugasanStafController extends Controller
{
    public function index()
    {
        return $this->indexByJenis('aktif');
    }

    public function aktif()
    {
        return $this->indexByJenis('aktif');
    }

    public function arsip()
    {
        return $this->indexByJenis('arsip');
    }

    public function arsipPenugasanStaf()
    {
        return $this->indexByJenis('arsip');
    }

    private function indexByJenis($jenis = 'aktif')
    {
        $jenisPenugasan = $jenis == 'arsip' ? 'arsip' : 'aktif';
        $pagetitle = $jenisPenugasan == 'arsip' ? "Arsip Penugasan Staf" : "Penugasan Aktif";
        $smalltitle = $jenisPenugasan == 'arsip' ? "Daftar penugasan yang sudah selesai" : "Daftar penugasan yang masih berjalan";
        $list_group_pegawai = DB::table('pegawai')->select('id', 'nama as text', 'no_hp')->orderBy('nama', 'asc')->get();
        $isSuperAdmin = $this->isSuperAdminRole1();
        $isAdministrator = $this->isAdministratorRole2();
        $isPengguna = $this->isPenggunaRole();
        $pegawaiLogin = $this->getPegawaiLogin();
        $statQuery = DB::table('penugasan');
        if ($isPengguna) {
            if ($pegawaiLogin) {
                $statQuery->where('pegawai_delegasi', $pegawaiLogin->id);
            } else {
                $statQuery->whereRaw('1 = 0');
            }
        } elseif ($isAdministrator && !$isSuperAdmin && $this->columnExists('penugasan','created_by')) {
            $statQuery->where('created_by', Auth::user()->id);
        }
        if ($jenisPenugasan == 'aktif') {
            $statQuery = $this->applyStatusPenugasanAktif($statQuery);
        } else {
            $statQuery = $this->applyStatusPenugasanArsip($statQuery);
        }
        $totalPenugasanList = (clone $statQuery)->count();
        $totalBelumDelegasiList = (clone $statQuery)->where(function($q){ $q->whereNull('pegawai_delegasi')->orWhere('pegawai_delegasi',''); })->count();
        $totalSudahDelegasiList = (clone $statQuery)->whereNotNull('pegawai_delegasi')->where('pegawai_delegasi','<>','')->count();
        $totalTugasBaruList = $this->columnExists('penugasan','status_tugas') ? (clone $statQuery)->where('status_tugas','Didelegasikan')->count() : (clone $statQuery)->whereNotNull('pegawai_delegasi')->where('pegawai_delegasi','<>','')->count();
        $totalDikerjakanList = $this->columnExists('penugasan','status_tugas') ? (clone $statQuery)->where('status_tugas','Dikerjakan')->count() : 0;
        $totalMenungguVerifikasiList = $this->columnExists('penugasan','status_tugas') ? (clone $statQuery)->where('status_tugas','Menunggu Verifikasi')->count() : 0;
        $totalPerluRevisiList = $this->columnExists('penugasan','status_tugas') ? (clone $statQuery)->where('status_tugas','Ditolak')->count() : 0;
        $totalSelesaiList = $jenisPenugasan == 'arsip'
            ? (clone $statQuery)->where(function($q){ $q->whereNotNull('berkas_hasil')->where('berkas_hasil','<>',''); if ($this->columnExists('penugasan','status_tugas')) { $q->orWhere('status_tugas','Selesai'); } })->count()
            : 0;

        $totalArsipBulanIni = 0;
        $totalArsipTahunIni = 0;
        $totalArsipBerkasHasil = 0;
        if ($jenisPenugasan == 'arsip') {
            $kolomTanggalArsip = $this->columnExists('penugasan', 'tanggal_verifikasi') ? 'tanggal_verifikasi' : 'updated_at';
            $totalArsipBulanIni = (clone $statQuery)
                ->whereYear($kolomTanggalArsip, date('Y'))
                ->whereMonth($kolomTanggalArsip, date('m'))
                ->count();
            $totalArsipTahunIni = (clone $statQuery)
                ->whereYear($kolomTanggalArsip, date('Y'))
                ->count();
            $totalArsipBerkasHasil = (clone $statQuery)
                ->whereNotNull('berkas_hasil')
                ->where('berkas_hasil', '<>', '')
                ->count();
        }

        return view('penugasan-staf.index', compact('pagetitle','smalltitle','list_group_pegawai','isSuperAdmin','isAdministrator','isPengguna','jenisPenugasan','totalPenugasanList','totalBelumDelegasiList','totalSudahDelegasiList','totalTugasBaruList','totalDikerjakanList','totalMenungguVerifikasiList','totalPerluRevisiList','totalSelesaiList','totalArsipBulanIni','totalArsipTahunIni','totalArsipBerkasHasil'));
    }

    public function create()
    {
        // Surat penugasan dibuat dan didelegasikan oleh Administrator. Super Admin hanya monitoring.
        if (!$this->ucc() || !$this->isAdministratorRole2() || $this->isSuperAdminRole1()) {
            return redirect('penugasan-staf/aktif')->with('error', 'Tambah surat hanya dapat dilakukan oleh Administrator.');
        }

        $pagetitle = "Tambah Surat Penugasan";
        $smalltitle = "Form input surat penugasan staf";
        $list_group_pegawai = DB::table('pegawai')->select('id', 'nama as text', 'no_hp')->orderBy('nama', 'asc')->get();
        $isSuperAdmin = $this->isSuperAdminRole1();
        return view('penugasan-staf.create', compact('pagetitle', 'smalltitle', 'list_group_pegawai', 'isSuperAdmin'));
    }

    public function datatable(Request $r)
    {
        $pegawai = $this->getPegawaiLogin();

        $data = DB::table('penugasan as p')
            ->leftJoin('pegawai as pg', 'pg.id', '=', 'p.pegawai_delegasi')
            ->select('p.*', 'pg.nama as nama_pegawai_delegasi')
            ->orderBy('p.id', 'desc');

        // Role Pengguna hanya melihat tugas sesuai pegawai login.
        if ($this->isPenggunaRole() && $pegawai) {
            $data->where('p.pegawai_delegasi', $pegawai->id);
        } elseif ($this->isPenggunaRole()) {
            $data->whereRaw('1 = 0');
        }

        // Pisahkan halaman Penugasan Aktif dan Arsip Penugasan.
        // Aktif = semua status selain Selesai. Arsip = hanya status Selesai.
        $jenisPenugasan = $r->jenis_penugasan == 'arsip' ? 'arsip' : 'aktif';
        if ($jenisPenugasan == 'aktif') {
            $data = $this->applyStatusPenugasanAktif($data, 'p');
        } else {
            $data = $this->applyStatusPenugasanArsip($data, 'p');
        }

        // Filter status delegasi: semua | belum | sudah.
        if ($r->status_delegasi == 'belum') {
            $data->where(function ($q) {
                $q->whereNull('p.pegawai_delegasi')->orWhere('p.pegawai_delegasi', '');
            });
        } elseif ($r->status_delegasi == 'sudah') {
            $data->whereNotNull('p.pegawai_delegasi')->where('p.pegawai_delegasi', '<>', '');
        }

        // Filter status proses dari KPI dashboard, misalnya status=draft atau status=menunggu_verifikasi.
        if ($this->columnExists('penugasan', 'status_tugas') && $r->status) {
            $statusMap = array(
                'draft' => 'Draft',
                'belum_didelegasikan' => 'Draft',
                'didelegasikan' => 'Didelegasikan',
                'dikerjakan' => 'Dikerjakan',
                'menunggu_verifikasi' => 'Menunggu Verifikasi',
                'ditolak' => 'Ditolak',
                'selesai' => 'Selesai'
            );
            if (isset($statusMap[$r->status])) {
                $data->where('p.status_tugas', $statusMap[$r->status]);
            }
        }

        // Filter khusus Pengguna: semua | belum_selesai | selesai.
        if ($this->isPenggunaRole()) {
            if ($r->status_tugas_pengguna == 'belum_selesai') {
                $data->where(function ($q) {
                    $q->whereNull('p.berkas_hasil')->orWhere('p.berkas_hasil', '');
                });
                if ($this->columnExists('penugasan', 'status_tugas')) {
                    $data->where(function ($q) {
                        $q->whereNull('p.status_tugas')->orWhere('p.status_tugas', '<>', 'Selesai');
                    });
                }
            } elseif ($r->status_tugas_pengguna == 'selesai') {
                $data->where(function ($q) {
                    $q->whereNotNull('p.berkas_hasil')->where('p.berkas_hasil', '<>', '');
                    if ($this->columnExists('penugasan', 'status_tugas')) {
                        $q->orWhere('p.status_tugas', 'Selesai');
                    }
                });
            }
        }

        return datatables()->of($data)
            ->addIndexColumn()
            ->editColumn('tanggal_surat', function ($q) { return tanggal_indonesia($q->tanggal_surat, true); })
            ->editColumn('tanggal_delegasi', function ($q) { return tanggal_indonesia($q->tanggal_delegasi, true); })
            ->editColumn('uraian', function ($q) {
                $uraian = $q->uraian ? $q->uraian : '-';
                return strlen($uraian) > 80 ? substr($uraian, 0, 80).'...' : $uraian;
            })
            ->addColumn('pegawai', function ($q) {
                if ($q->nama_pegawai_delegasi) {
                    return $q->nama_pegawai_delegasi;
                }
                return '<span class="badge bg-warning text-dark">Belum Didelegasikan</span>';
            })
            ->addColumn('status_tugas_label', function ($q) {
                return $this->renderStatusTugasPengguna($q);
            })
            ->addColumn('detail', function ($q) {
                return '<a href="'.url('penugasan-staf/view/'.$q->uuid).'" class="btn btn-soft-primary btn-sm btn-action"><i class="las la-eye"></i><span>Detail</span></a>';
            })
            ->addColumn('action', function ($q) {
                $btn = '';
                $belumDelegasi = $this->isBelumDidelegasikan($q);

                // Super Admin hanya monitoring. Delegasi staf hanya dilakukan oleh Administrator.
                if ($this->isSuperAdminRole1()) {
                    $btn .= '<span class="badge bg-info"><i class="las la-eye"></i> Monitoring</span>';
                } elseif ($this->isAdministratorRole2()) {
                    $statusTugas = isset($q->status_tugas) ? $q->status_tugas : '';
                    if ($statusTugas == 'Selesai') {
                        $btn .= '<span class="badge bg-success"><i class="las la-check-circle"></i> Sudah Selesai</span>';
                    } elseif ($statusTugas == 'Menunggu Verifikasi') {
                        $btn .= '<span class="badge bg-warning text-dark"><i class="las la-hourglass-half"></i> Menunggu Verifikasi</span>';
                    } elseif ($statusTugas == 'Ditolak') {
                        $btn .= '<span class="badge bg-danger"><i class="las la-redo-alt"></i> Menunggu Revisi</span>';
                    } elseif ($this->ucu()) {
                        $labelDelegasi = $belumDelegasi ? 'Delegasikan' : 'Delegasi Ulang';
                        $btn .= '<button data-uuid="'.$q->uuid.'" class="btn btn-soft-success btn-sm btn-action btn-delegasi-penugasan me-1" type="button"><i class="las la-user-check"></i><span>'.$labelDelegasi.'</span></button>';
                        if ($this->ucd() && $belumDelegasi) {
                            $btn .= '<button data-uuid="'.$q->uuid.'" class="btn btn-soft-danger btn-sm btn-action btn-delete-penugasan" type="button"><i class="las la-trash"></i><span>Hapus</span></button>';
                        }
                    } elseif ($this->ucd()) {
                        $btn .= '<button class="btn btn-soft-secondary btn-sm btn-action" type="button" disabled title="Penugasan sudah didelegasikan dan tidak dapat dihapus"><i class="las la-trash"></i><span>Hapus</span></button>';
                    }
                }
                return $btn ? $btn : '<span class="text-muted">-</span>';
            })
            ->rawColumns(array('pegawai','status_tugas_label','detail','action'))
            ->make(true);
    }

    public function view($uuid)
    {
        $data = DB::table('penugasan')->where('uuid', $uuid)->first();
        if (!$data) {
            abort(404, 'Data penugasan tidak ditemukan');
        }

        $pegawai = $this->getPegawaiLogin();
        if ($this->isPenggunaRole()) {
            if (!$pegawai || (string) $data->pegawai_delegasi !== (string) $pegawai->id) {
                abort(403, 'Anda tidak berhak membuka penugasan ini.');
            }

            $updateBaca = array();
            if ($this->columnExists('penugasan', 'dibaca_pada') && empty($data->dibaca_pada)) {
                $updateBaca['dibaca_pada'] = date('Y-m-d H:i:s');
            }
            if ($this->columnExists('penugasan', 'status_tugas')) {
                $statusSekarang = isset($data->status_tugas) ? $data->status_tugas : '';
                if ($statusSekarang == '' || $statusSekarang == 'Didelegasikan') {
                    $updateBaca['status_tugas'] = 'Dikerjakan';
                }
            }
            if (count($updateBaca) > 0) {
                DB::table('penugasan')->where('uuid', $uuid)->update($updateBaca);
                AuditLogService::log('Membaca penugasan', 'Penugasan Staf', 'Nomor surat: '.$data->nomor_surat);
                $data = DB::table('penugasan')->where('uuid', $uuid)->first();
            }
            if ($this->tableExists('notifikasi') && $pegawai && $this->columnExists('notifikasi', 'id_penugasan')) {
                $updateNotif = array('dibaca' => 1);
                if ($this->columnExists('notifikasi', 'dibaca_pada')) {
                    $updateNotif['dibaca_pada'] = date('Y-m-d H:i:s');
                }
                DB::table('notifikasi')
                    ->where('id_penugasan', $data->id)
                    ->where(function ($q) use ($pegawai) {
                        $q->where('id_pegawai', $pegawai->id);
                        if (Auth::check()) {
                            $q->orWhere('id_user', Auth::user()->id);
                        }
                    })
                    ->update($updateNotif);
            }
        }

        $pegawaiList = DB::table('pegawai')->select('id','nama')->orderBy('nama')->get();
        $pagetitle = "Detail Penugasan Staf";
        $smalltitle = "Nomor Surat: ".$data->nomor_surat;
        $isSuperAdmin = $this->isSuperAdminRole1();
        $isAdministrator = $this->isAdministratorRole2();
        $isPengguna = $this->isPenggunaRole();
        $isDelegated = !$this->isBelumDidelegasikan($data);
        $canAdminEditSurat = $isAdministrator && !$isSuperAdmin && !$isDelegated;
        $riwayatWhatsapp = $this->getRiwayatWhatsapp($data->id);
        $riwayatNotifikasi = $this->getRiwayatNotifikasi($data->id);
        $riwayatVerifikasi = $this->getRiwayatVerifikasi($data->id);
        $canVerifyHasil = $isAdministrator && !$isSuperAdmin && !empty($data->berkas_hasil) && in_array($statusLabel = (isset($data->status_tugas) ? $data->status_tugas : ''), array('Menunggu Verifikasi','Ditolak','Selesai'));
        return view('penugasan-staf.view', compact('data','pagetitle','smalltitle','pegawaiList','isSuperAdmin','isAdministrator','isPengguna','isDelegated','canAdminEditSurat','riwayatWhatsapp','riwayatNotifikasi','riwayatVerifikasi','canVerifyHasil'));
    }

    public function get_data($uuid)
    {
        $data = DB::table('penugasan')->where('uuid', $uuid)->first();
        if (!$data) {
            return response()->json(array('status'=>false,'message'=>'Data tidak ditemukan'));
        }

        $pegawai = $this->getPegawaiLogin();
        if ($this->isPenggunaRole()) {
            if (!$pegawai || (string) $data->pegawai_delegasi !== (string) $pegawai->id) {
                return response()->json(array('status'=>false,'message'=>'Akses ditolak.'));
            }
        }

        return response()->json(array('status'=>true,'data'=>$data,'informasi'=>'Nomor Surat: '.$data->nomor_surat));
    }

    public function submit_insert(Request $r)
    {
        if (!$this->ucc() || !$this->isAdministratorRole2() || $this->isSuperAdminRole1()) {
            return $this->insertResponse($r, false, 'Tambah surat hanya dapat dilakukan oleh Administrator.');
        }

        $validator = Validator::make($r->all(), array(
            'nomor_surat' => 'required|max:100',
            'tanggal_surat' => 'required|date',
            'uraian' => 'required|max:255',
            'berkas_administrator' => 'nullable|file|mimes:pdf|max:10240',
            'metode_notif_wa' => 'nullable|in:none,manual,wablas'
        ));

        if ($validator->fails()) {
            return $this->insertResponse($r, false, $validator->errors()->first());
        }

        // Administrator dapat menyimpan sebagai draft atau langsung mendelegasikan.
        // Super Admin tidak melakukan delegasi operasional.
        if ($this->isSuperAdminRole1() || $r->action_simpan == 'draft') {
            $r->merge(array(
                'pegawai_delegasi' => null,
                'tanggal_delegasi' => null,
                'isi_delegasi_penugasan' => null
            ));
        }

        $fileAdmin = null;
        if ($r->hasFile('berkas_administrator')) {
            $fileAdmin = $r->file('berkas_administrator')->store('penugasan/admin', 'public');
        }

        $uuid = (string) $this->genUUID();

        $insert = array(
            'uraian' => $r->uraian,
            'nomor_surat' => $r->nomor_surat,
            'tanggal_surat' => $r->tanggal_surat,
            'tanggal_mulai' => $r->tanggal_mulai,
            'tanggal_sampai' => $r->tanggal_sampai,
            'isi_delegasi_penugasan' => $r->isi_delegasi_penugasan,
            'pegawai_delegasi' => $r->pegawai_delegasi,
            'tanggal_delegasi' => $r->pegawai_delegasi ? ($r->tanggal_delegasi ? $r->tanggal_delegasi : date('Y-m-d')) : null,
            'berkas_administrator' => $fileAdmin,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'uuid' => $uuid
        );
        if ($this->columnExists('penugasan', 'metode_notif_wa')) {
            $insert['metode_notif_wa'] = $r->metode_notif_wa ? $r->metode_notif_wa : 'wablas';
        }

        if ($this->columnExists('penugasan', 'created_by')) {
            $insert['created_by'] = Auth::user()->id;
        }
        if ($this->columnExists('penugasan', 'updated_by')) {
            $insert['updated_by'] = Auth::user()->id;
        }
        if ($this->columnExists('penugasan', 'status_tugas')) {
            $insert['status_tugas'] = $r->pegawai_delegasi ? 'Didelegasikan' : 'Draft';
        }
        if ($this->columnExists('penugasan', 'delegasi_oleh') && $r->pegawai_delegasi) {
            $insert['delegasi_oleh'] = Auth::user()->id;
        }
        if ($this->columnExists('penugasan', 'delegasi_pada') && $r->pegawai_delegasi) {
            $insert['delegasi_pada'] = date('Y-m-d H:i:s');
        }

        $idPenugasan = DB::table('penugasan')->insertGetId($insert);

        AuditLogService::log('Membuat surat penugasan', 'Penugasan Staf', 'Nomor surat: '.$r->nomor_surat);

        $penugasanBaru = DB::table('penugasan')->where('id', $idPenugasan)->first();
        $waInfo = '';
        if (!empty($r->pegawai_delegasi)) {
            $this->buatNotifikasiPenugasan($penugasanBaru, 'Penugasan baru', 'Anda mendapatkan penugasan baru.');
            $metodeNotifWa = $r->metode_notif_wa ? $r->metode_notif_wa : 'wablas';
            if ($metodeNotifWa == 'wablas') {
                $waInfo = $this->kirimWaPenugasan($penugasanBaru, 'penugasan_baru');
            } elseif ($metodeNotifWa == 'manual') {
                $linkManual = $this->buatLinkWaManualPenugasan($penugasanBaru);
                $waInfo = $linkManual ? ' Link WA manual telah disiapkan. Silakan kirim melalui tombol/tautan WhatsApp manual.' : ' Link WA manual belum dapat dibuat karena nomor HP pegawai belum valid.';
            } else {
                $waInfo = ' Notifikasi WA tidak dikirim sesuai pilihan Administrator.';
            }
        } else {
            // Tidak ada notifikasi operasional ke Super Admin karena Super Admin hanya monitoring.
            $waInfo = '';
        }

        $message = 'Surat penugasan berhasil dibuat. Surat telah masuk ke daftar penugasan dan menunggu delegasi oleh Administrator.' . $waInfo;
        if ($r->ajax() || $r->wantsJson()) {
            return response()->json(array('status'=>true, 'message'=>$message, 'redirect'=>url('penugasan-staf/aktif')));
        }
        return redirect('penugasan-staf/aktif')->with('success', $message);
    }

    public function submit_update(Request $r)
    {
        $data = DB::table('penugasan')->where('uuid', $r->uuid)->first();
        if (!$data) {
            return redirect('penugasan-staf/aktif')->with('error','Data tidak ditemukan.');
        }

        // Tombol Simpan Perubahan hanya untuk Administrator dan hanya sebelum didelegasikan.
        if (!$this->isAdministratorRole2() || $this->isSuperAdminRole1()) {
            return redirect('penugasan-staf/view/'.$r->uuid)->with('error','Simpan perubahan hanya dapat dilakukan oleh Administrator.');
        }
        if (!$this->isBelumDidelegasikan($data)) {
            return redirect('penugasan-staf/view/'.$r->uuid)->with('error','Penugasan sudah dikirim/didelegasikan ke staf sehingga data menjadi read-only.');
        }

        $validator = Validator::make($r->all(), array(
            'nomor_surat' => 'required|max:100',
            'tanggal_surat' => 'required|date',
            'uraian' => 'required|max:255',
            'berkas_administrator' => 'nullable|file|mimes:pdf|max:10240',
            'metode_notif_wa' => 'nullable|in:none,manual,wablas'
        ));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $record = array(
            'uraian' => $r->uraian,
            'nomor_surat' => $r->nomor_surat,
            'tanggal_surat' => $r->tanggal_surat,
            'tanggal_mulai' => $r->tanggal_mulai,
            'tanggal_sampai' => $r->tanggal_sampai,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($this->columnExists('penugasan', 'metode_notif_wa')) {
            $record['metode_notif_wa'] = $r->metode_notif_wa ? $r->metode_notif_wa : 'wablas';
        }
        if ($this->columnExists('penugasan', 'updated_by')) {
            $record['updated_by'] = Auth::user()->id;
        }

        if ($r->hasFile('berkas_administrator')) {
            if ($data->berkas_administrator) Storage::disk('public')->delete($data->berkas_administrator);
            $record['berkas_administrator'] = $r->file('berkas_administrator')->store('penugasan/admin', 'public');
        }

        DB::table('penugasan')->where('uuid', $r->uuid)->update($record);
        AuditLogService::log('Mengubah surat penugasan', 'Penugasan Staf', 'Nomor surat: '.$data->nomor_surat);
        return redirect('penugasan-staf/view/'.$r->uuid)->with('success','Perubahan surat penugasan berhasil disimpan. Data surat telah diperbarui dan masih berstatus belum didelegasikan.');
    }

    public function submit_updatedelegasi(Request $r)
    {
        if (!$this->isAdministratorRole2() || $this->isSuperAdminRole1() || !$this->ucu()) {
            return response()->json(array('status'=>false,'message'=>'Delegasi hanya dapat dilakukan oleh Administrator. Super Admin hanya monitoring.'));
        }

        $dataLama = DB::table('penugasan')->where('uuid', $r->uuid)->first();
        if ($dataLama && isset($dataLama->status_tugas) && $dataLama->status_tugas == 'Selesai') {
            return response()->json(array('status'=>false,'message'=>'Penugasan sudah selesai dan tidak dapat didelegasikan ulang.'));
        }

        $validator = Validator::make($r->all(), array(
            'uuid' => 'required',
            'pegawai_delegasi' => 'required',
            'tanggal_delegasi' => 'required|date',
            'isi_delegasi_penugasan' => 'nullable',
            'metode_notif_wa' => 'nullable|in:none,manual,wablas'
        ));
        if ($validator->fails()) {
            return response()->json(array('status'=>false,'message'=>$validator->errors()->first()));
        }

        $updateDelegasi = array(
            'pegawai_delegasi' => $r->pegawai_delegasi,
            'tanggal_delegasi' => $r->tanggal_delegasi,
            'isi_delegasi_penugasan' => $r->isi_delegasi_penugasan,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($this->columnExists('penugasan', 'status_tugas')) {
            $updateDelegasi['status_tugas'] = 'Didelegasikan';
        }
        if ($this->columnExists('penugasan', 'delegasi_oleh')) {
            $updateDelegasi['delegasi_oleh'] = Auth::user()->id;
        }
        if ($this->columnExists('penugasan', 'delegasi_pada')) {
            $updateDelegasi['delegasi_pada'] = date('Y-m-d H:i:s');
        }
        if ($this->columnExists('penugasan', 'updated_by')) {
            $updateDelegasi['updated_by'] = Auth::user()->id;
        }
        if ($this->columnExists('penugasan', 'metode_notif_wa')) {
            $updateDelegasi['metode_notif_wa'] = $r->metode_notif_wa ? $r->metode_notif_wa : (isset($dataLama->metode_notif_wa) && $dataLama->metode_notif_wa ? $dataLama->metode_notif_wa : 'wablas');
        }

        DB::table('penugasan')->where('uuid', $r->uuid)->update($updateDelegasi);
        AuditLogService::log('Mendelegasikan penugasan', 'Penugasan Staf', 'UUID penugasan: '.$r->uuid.' ke pegawai ID '.$r->pegawai_delegasi);

        $waInfo = '';
        $manualLink = null;
        if (!empty($r->pegawai_delegasi)) {
            $penugasan = DB::table('penugasan')->where('uuid', $r->uuid)->first();
            $this->buatNotifikasiPenugasan($penugasan, 'Penugasan Baru', 'Anda menerima penugasan baru dari Administrator. Klik Lihat Detail untuk membuka tugas.');

            $metodeNotifWa = $r->metode_notif_wa ? $r->metode_notif_wa : 'wablas';
            if ($metodeNotifWa == 'wablas') {
                $waInfo = $this->kirimWaPenugasan($penugasan, 'delegasi_penugasan');
            } elseif ($metodeNotifWa == 'manual') {
                $manualLink = $this->buatLinkWaManualPenugasan($penugasan);
                $waInfo = ' Link WA manual telah disiapkan. Klik tombol Kirim WA Manual setelah delegasi berhasil.';
            } else {
                $waInfo = ' Notifikasi WA tidak dikirim sesuai pilihan Administrator.';
            }
        }

        return response()->json(array(
            'status'=>true,
            'message'=>'Delegasi berhasil disimpan.' . $waInfo,
            'manual_link'=>$manualLink
        ));
    }

    public function upload_hasil(Request $r, $uuid)
    {
        $data = DB::table('penugasan')->where('uuid', $uuid)->first();
        if (!$data) {
            return redirect('penugasan-staf/aktif')->with('error', 'Data tidak ditemukan.');
        }

        $pegawai = $this->getPegawaiLogin();
        if ($this->isPenggunaRole()) {
            if (!$pegawai || (string) $data->pegawai_delegasi !== (string) $pegawai->id) {
                return redirect('penugasan-staf/aktif')->with('error', 'Akses ditolak.');
            }
        }

        $statusSaatIni = isset($data->status_tugas) ? $data->status_tugas : '';
        if (in_array($statusSaatIni, array('Menunggu Verifikasi', 'Selesai'))) {
            return redirect('penugasan-staf/view/'.$uuid)->with('error', 'Hasil sudah dikirim dan sedang/selesai diverifikasi. Upload ulang hanya dapat dilakukan jika hasil ditolak untuk revisi.');
        }

        $validator = Validator::make($r->all(), array(
            'hasil_laporan' => 'nullable',
            'link_berkas_hasil' => 'nullable|url|max:500',
            'berkas_hasil' => 'required|file|mimes:pdf|max:25600'
        ));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        if ($data->berkas_hasil) {
            Storage::disk('public')->delete($data->berkas_hasil);
        }
        $path = $r->file('berkas_hasil')->store('penugasan/hasil', 'public');

        $updateHasil = array(
            'hasil_laporan' => $r->hasil_laporan,
            'berkas_hasil' => $path,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($this->columnExists('penugasan', 'link_berkas_hasil')) {
            $updateHasil['link_berkas_hasil'] = $r->link_berkas_hasil;
        }
        if ($this->columnExists('penugasan', 'status_tugas')) {
            $updateHasil['status_tugas'] = 'Menunggu Verifikasi';
        }
        if ($this->columnExists('penugasan', 'selesai_pada')) {
            $updateHasil['selesai_pada'] = date('Y-m-d H:i:s');
        }
        DB::table('penugasan')->where('uuid', $uuid)->update($updateHasil);
        AuditLogService::log('Upload hasil penugasan', 'Penugasan Staf', 'Nomor surat: '.$data->nomor_surat);
        $dataTerbaru = DB::table('penugasan')->where('uuid', $uuid)->first();
        $isRevisiUpload = in_array($statusSaatIni, array('Ditolak', 'Perlu Revisi'));
        $this->buatNotifikasiHasilUntukAdministrator($dataTerbaru, $isRevisiUpload);
        $waInfo = '';
        try {
            $adminUser = null;
            if ($dataTerbaru && isset($dataTerbaru->created_by) && $dataTerbaru->created_by) {
                $adminUser = DB::table('users')->where('id', $dataTerbaru->created_by)->first();
            }
            $hasilWa = $isRevisiUpload ? WablasService::kirimUploadRevisi($pegawai, $dataTerbaru, $adminUser) : WablasService::kirimUploadHasil($pegawai, $dataTerbaru, $adminUser);
            if (isset($hasilWa['status']) && $hasilWa['status']) {
                $waInfo = ' Notifikasi WA ke Administrator berhasil dikirim.';
            } else {
                $waInfo = ' Notifikasi WA ke Administrator tidak terkirim: '.(isset($hasilWa['message']) ? $hasilWa['message'] : 'gagal');
            }
        } catch (Exception $e) {
            $waInfo = ' Notifikasi WA error: '.$e->getMessage();
        }

        $pesanUpload = ($isRevisiUpload)
            ? 'Revisi hasil penugasan berhasil dikirim. Status tugas kembali menjadi Menunggu Verifikasi Administrator. Silakan menunggu hasil pemeriksaan.'
            : 'Hasil penugasan berhasil dikirim. Status tugas berubah menjadi Menunggu Verifikasi Administrator. Silakan menunggu hasil pemeriksaan.';
        return redirect('penugasan-staf/view/'.$uuid)->with('success', $pesanUpload.$waInfo);
    }

    public function verifikasi_hasil(Request $r, $uuid)
    {
        $data = DB::table('penugasan')->where('uuid', $uuid)->first();
        if (!$data) {
            return redirect('penugasan-staf/aktif')->with('error', 'Data penugasan tidak ditemukan.');
        }

        if (!$this->isAdministratorRole2() || $this->isSuperAdminRole1()) {
            return redirect('penugasan-staf/view/'.$uuid)->with('error', 'Verifikasi hasil hanya dapat dilakukan oleh Administrator.');
        }

        if ($this->columnExists('penugasan', 'created_by') && !empty($data->created_by) && (int) $data->created_by !== (int) Auth::user()->id) {
            return redirect('penugasan-staf/view/'.$uuid)->with('error', 'Anda hanya dapat memverifikasi penugasan yang Anda buat.');
        }

        if (isset($data->status_tugas) && $data->status_tugas == 'Selesai') {
            return redirect('penugasan-staf/view/'.$uuid)->with('error', 'Penugasan sudah selesai. Verifikasi bersifat final dan tidak dapat diubah.');
        }

        if (empty($data->berkas_hasil)) {
            return redirect('penugasan-staf/view/'.$uuid)->with('error', 'Hasil penugasan belum diunggah oleh pegawai.');
        }

        // Ambil aksi verifikasi secara aman.
        // Beberapa browser/plugin DataTables/template dapat tidak mengirim value button submit
        // jika form ter-intercept JavaScript, sehingga disiapkan fallback dari field `aksi`.
        $aksi = strtolower(trim((string) $r->input('aksi_verifikasi', $r->input('aksi', ''))));

        // Normalisasi beberapa kemungkinan value dari view lama/baru.
        if (in_array($aksi, array('approve', 'approved', 'selesai', 'disetujui', 'setuju'))) {
            $aksi = 'setujui';
        } elseif (in_array($aksi, array('reject', 'rejected', 'revisi', 'minta_revisi', 'ditolak'))) {
            $aksi = 'tolak';
        }

        if (!in_array($aksi, array('setujui', 'tolak'))) {
            return redirect('penugasan-staf/view/'.$uuid)->with('error', 'Aksi verifikasi tidak valid. Silakan klik ulang tombol Setujui Hasil atau Tolak / Minta Revisi.');
        }
        if ($aksi == 'tolak' && trim($r->catatan_verifikasi) == '') {
            return redirect('penugasan-staf/view/'.$uuid)->with('error', 'Catatan verifikasi wajib diisi jika hasil ditolak.');
        }

        $statusBaru = $aksi == 'setujui' ? 'Selesai' : 'Ditolak';
        $catatan = trim($r->catatan_verifikasi);

        if ($this->tableExists('verifikasi_penugasan')) {
            DB::table('verifikasi_penugasan')->insert(array(
                'id_penugasan' => $data->id,
                'status_verifikasi' => $statusBaru,
                'catatan' => $catatan,
                'verified_by' => Auth::user()->id,
                'verified_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));
        }

        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if ($this->columnExists('penugasan', 'status_tugas')) {
            $update['status_tugas'] = $statusBaru;
        }
        if ($this->columnExists('penugasan', 'catatan_verifikasi')) {
            $update['catatan_verifikasi'] = $catatan;
        }
        if ($this->columnExists('penugasan', 'verified_by')) {
            $update['verified_by'] = Auth::user()->id;
        }
        if ($this->columnExists('penugasan', 'verified_at')) {
            $update['verified_at'] = date('Y-m-d H:i:s');
        }
        if ($this->columnExists('penugasan', 'updated_by')) {
            $update['updated_by'] = Auth::user()->id;
        }
        DB::table('penugasan')->where('uuid', $uuid)->update($update);

        AuditLogService::log($aksi == 'setujui' ? 'Menyetujui hasil penugasan' : 'Menolak hasil penugasan', 'Penugasan Staf', 'Nomor surat: '.$data->nomor_surat.'. Catatan: '.$catatan);

        $dataTerbaru = DB::table('penugasan')->where('uuid', $uuid)->first();
        $pegawaiTujuan = null;
        if (!empty($dataTerbaru->pegawai_delegasi)) {
            $pegawaiTujuan = DB::table('pegawai')->where('id', $dataTerbaru->pegawai_delegasi)->first();
        }
        if ($pegawaiTujuan) {
            $judul = $aksi == 'setujui' ? 'Hasil penugasan disetujui' : 'Hasil penugasan perlu revisi';
            $isi = $aksi == 'setujui' ? 'Hasil penugasan Anda telah disetujui.' : 'Hasil penugasan Anda perlu diperbaiki. Catatan: '.$catatan;
            $this->buatNotifikasiPenugasan($dataTerbaru, $judul, $isi);
            try {
                if ($aksi == 'setujui') {
                    WablasService::kirimHasilDisetujui($pegawaiTujuan, $dataTerbaru);
                } else {
                    WablasService::kirimHasilDitolak($pegawaiTujuan, $dataTerbaru, $catatan);
                }
            } catch (Exception $e) {
                // Verifikasi tidak boleh gagal hanya karena WhatsApp gagal.
            }
        }

        $pesanVerifikasi = $aksi == 'setujui'
            ? 'Hasil penugasan berhasil disetujui. Status tugas berubah menjadi Selesai dan data telah dikunci.'
            : 'Hasil penugasan dikembalikan untuk revisi. Pegawai telah menerima catatan perbaikan melalui notifikasi.';
        return redirect('penugasan-staf/view/'.$uuid)->with('success', $pesanVerifikasi);
    }

    public function submit_delete(Request $r)
    {
        if (!$this->ucd() || !$this->isAdministratorRole2() || $this->isSuperAdminRole1()) {
            return response()->json(array('status'=>false,'message'=>'Hapus penugasan hanya dapat dilakukan Administrator.'));
        }
        $data = DB::table('penugasan')->where('uuid', $r->uuid)->first();
        if (!$data) {
            return response()->json(array('status'=>false,'message'=>'Data tidak ditemukan.'));
        }
        if (!$this->isBelumDidelegasikan($data)) {
            return response()->json(array('status'=>false,'message'=>'Penugasan sudah didelegasikan dan tidak dapat dihapus.'));
        }
        DB::table('penugasan')->where('uuid', $r->uuid)->delete();
        AuditLogService::log('Menghapus surat penugasan', 'Penugasan Staf', 'Nomor surat: '.$data->nomor_surat);
        return response()->json(array('status'=>true,'message'=>'Data berhasil dihapus.'));
    }

    private function insertResponse(Request $r, $status, $message)
    {
        if ($r->ajax() || $r->wantsJson()) {
            return response()->json(array('status'=>$status, 'message'=>$message));
        }
        return redirect()->back()->with($status ? 'success' : 'error', $message)->withInput();
    }

    private function getPegawaiLogin()
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $query = DB::table('pegawai');
        if ($this->columnExists('pegawai', 'id_user')) {
            $byUser = (clone $query)->where('id_user', $user->id)->first();
            if ($byUser) {
                return $byUser;
            }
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
        if (!$user) {
            return array();
        }
        return DB::table('user_role')->where('id_user', $user->id)->pluck('id_role')->toArray();
    }

    private function hasRoleName($name)
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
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

    private function applyStatusPenugasanAktif($query, $alias = null)
    {
        $prefix = $alias ? $alias.'.' : '';

        if ($this->columnExists('penugasan', 'status_tugas')) {
            return $query->where(function ($q) use ($prefix) {
                $q->whereNull($prefix.'status_tugas')
                  ->orWhere($prefix.'status_tugas', '<>', 'Selesai');
            });
        }

        return $query->where(function ($q) use ($prefix) {
            $q->whereNull($prefix.'berkas_hasil')
              ->orWhere($prefix.'berkas_hasil', '');
        });
    }

    private function applyStatusPenugasanArsip($query, $alias = null)
    {
        $prefix = $alias ? $alias.'.' : '';

        if ($this->columnExists('penugasan', 'status_tugas')) {
            return $query->where($prefix.'status_tugas', 'Selesai');
        }

        return $query->whereNotNull($prefix.'berkas_hasil')
                     ->where($prefix.'berkas_hasil', '<>', '');
    }

    private function renderStatusTugasPengguna($q)
    {
        $status = isset($q->status_tugas) && $q->status_tugas ? $q->status_tugas : 'Didelegasikan';
        $labels = array(
            'Draft' => array('label' => 'Menunggu Delegasi', 'class' => 'secondary'),
            'Didelegasikan' => array('label' => 'Tugas Baru', 'class' => 'primary'),
            'Dikerjakan' => array('label' => 'Sedang Dikerjakan', 'class' => 'info'),
            'Menunggu Verifikasi' => array('label' => 'Menunggu Verifikasi', 'class' => 'warning text-dark'),
            'Ditolak' => array('label' => 'Perlu Revisi', 'class' => 'danger'),
            'Selesai' => array('label' => 'Selesai', 'class' => 'success')
        );
        $item = isset($labels[$status]) ? $labels[$status] : array('label' => $status, 'class' => 'secondary');
        return '<span class="badge bg-'.$item['class'].'">'.$item['label'].'</span>';
    }

    private function isBelumDidelegasikan($q)
    {
        $status = isset($q->status_tugas) ? $q->status_tugas : '';
        $pegawai = isset($q->pegawai_delegasi) ? $q->pegawai_delegasi : null;
        return empty($pegawai) || $status == 'Belum Didelegasikan' || $status == 'Draft';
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

    private function buatLinkWaManualPenugasan($penugasan)
    {
        try {
            if (!$penugasan || empty($penugasan->pegawai_delegasi)) {
                return null;
            }
            $pegawai = DB::table('pegawai')->where('id', $penugasan->pegawai_delegasi)->first();
            if (!$pegawai || empty($pegawai->no_hp)) {
                return null;
            }
            $nomor = preg_replace('/[^0-9]/', '', $pegawai->no_hp);
            if (substr($nomor, 0, 1) == '0') {
                $nomor = '62'.substr($nomor, 1);
            }
            $pesan = "📌 PENUGASAN BARU

";
            $pesan .= "Yth. ".($pegawai->nama ?? 'Pegawai')."

";
            $pesan .= "Anda mendapatkan penugasan baru.

";
            $pesan .= "Nomor Surat:
".($penugasan->nomor_surat ?? '-')."

";
            $pesan .= "Uraian:
".($penugasan->uraian ?? '-')."

";
            $pesan .= "Lihat detail:
".url('penugasan-staf/view/'.$penugasan->uuid)."

";
            $pesan .= "Silakan login aplikasi untuk melihat detail penugasan.";
            return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
        } catch (Exception $e) {
            return null;
        }
    }

    private function kirimWaPenugasan($penugasan, $trigger)
    {
        try {
            if (!$penugasan || empty($penugasan->pegawai_delegasi)) {
                return ' Notifikasi WA tidak dikirim karena pegawai delegasi belum dipilih.';
            }

            $pegawai = DB::table('pegawai')->where('id', $penugasan->pegawai_delegasi)->first();
            if (!$pegawai) {
                return ' Notifikasi WA tidak dikirim karena data pegawai tidak ditemukan.';
            }

            $hasil = WablasService::kirimPenugasan($pegawai, $penugasan, $trigger);
            if (isset($hasil['status']) && $hasil['status']) {
                return ' Notifikasi WA berhasil dikirim.';
            }

            $pesan = isset($hasil['message']) ? $hasil['message'] : 'Gagal mengirim WA.';
            return ' Notifikasi WA belum terkirim: ' . $pesan;
        } catch (Exception $e) {
            return ' Notifikasi WA error: ' . $e->getMessage();
        }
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

    private function badgeStatusPenugasan($q)
    {
        $status = isset($q->status_tugas) && $q->status_tugas ? $q->status_tugas : '';
        if ($status == '') {
            $status = !empty($q->pegawai_delegasi) ? 'Didelegasikan' : 'Draft';
        }

        $class = 'secondary';
        if ($status == 'Didelegasikan') $class = 'primary';
        if ($status == 'Dibaca') $class = 'info';
        if ($status == 'Dikerjakan') $class = 'warning text-dark';
        if ($status == 'Selesai') $class = 'success';

        return '<span class="badge bg-'.$class.'">'.$status.'</span>';
    }

    private function buatNotifikasiHasilUntukAdministrator($penugasan, $isRevisiUpload = false)
    {
        try {
            if (!$penugasan || !$this->tableExists('notifikasi')) {
                return false;
            }
            $idUserTujuan = null;
            if ($this->columnExists('penugasan', 'created_by') && !empty($penugasan->created_by)) {
                $idUserTujuan = $penugasan->created_by;
            }
            if (!$idUserTujuan) {
                return false;
            }
            $insert = array(
                'id_user' => $idUserTujuan,
                'judul' => $isRevisiUpload ? 'Revisi Hasil Penugasan Masuk' : 'Hasil Penugasan Masuk',
                'isi' => $isRevisiUpload ? 'Staf telah mengirim ulang revisi hasil penugasan nomor surat: '.$penugasan->nomor_surat.'. Klik Lihat Detail untuk periksa ulang.' : 'Staf telah mengunggah hasil penugasan nomor surat: '.$penugasan->nomor_surat.'. Klik Lihat Detail untuk verifikasi.',
                'dibaca' => 0,
                'created_at' => date('Y-m-d H:i:s')
            );
            if ($this->columnExists('notifikasi', 'id_penugasan')) {
                $insert['id_penugasan'] = $penugasan->id;
            }
            if ($this->columnExists('notifikasi', 'jenis')) {
                $insert['jenis'] = $isRevisiUpload ? 'upload_revisi' : 'upload_hasil';
            }
            if ($this->columnExists('notifikasi', 'id_role')) {
                $insert['id_role'] = 2;
            }
            if ($this->columnExists('notifikasi', 'link')) {
                $insert['link'] = url('penugasan-staf/view/'.$penugasan->uuid);
            }
            DB::table('notifikasi')->insert($insert);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    private function buatNotifikasiPenugasan($penugasan, $judul, $isi)
    {
        try {
            if (!$penugasan || !$this->tableExists('notifikasi')) {
                return false;
            }

            $idPegawai = !empty($penugasan->pegawai_delegasi) ? $penugasan->pegawai_delegasi : null;
            if (!$idPegawai) {
                return false;
            }

            $insert = array(
                'judul' => $judul,
                'isi' => $isi.' Nomor surat: '.$penugasan->nomor_surat.'. Link detail tersedia pada tombol Lihat Detail.',
                'dibaca' => 0,
                'created_at' => date('Y-m-d H:i:s')
            );
            if ($this->columnExists('notifikasi', 'link')) {
                $insert['link'] = url('penugasan-staf/view/'.$penugasan->uuid);
            }
            if ($this->columnExists('notifikasi', 'jenis')) {
                $insert['jenis'] = 'penugasan';
            }
            if ($this->columnExists('notifikasi', 'id_role')) {
                $insert['id_role'] = 3;
            }

            if ($this->columnExists('notifikasi', 'id_pegawai')) {
                $insert['id_pegawai'] = $idPegawai;
            }
            if ($this->columnExists('notifikasi', 'id_penugasan')) {
                $insert['id_penugasan'] = $penugasan->id;
            }
            if ($this->columnExists('notifikasi', 'id_user')) {
                $pegawaiTujuan = DB::table('pegawai')->where('id', $idPegawai)->first();
                $insert['id_user'] = ($pegawaiTujuan && isset($pegawaiTujuan->id_user) && $pegawaiTujuan->id_user) ? $pegawaiTujuan->id_user : Auth::user()->id;
            }

            DB::table('notifikasi')->insert($insert);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }


    private function buatNotifikasiSuratBaruUntukSuperAdmin($penugasan)
    {
        try {
            if (!$penugasan || !$this->tableExists('notifikasi')) {
                return false;
            }

            $superAdmins = DB::table('users as u')
                ->join('user_role as ur', 'ur.id_user', '=', 'u.id')
                ->where('ur.id_role', 1)
                ->select('u.id')
                ->distinct()
                ->get();

            foreach ($superAdmins as $user) {
                $insert = array(
                    'id_user' => $user->id,
                    'judul' => 'Surat penugasan baru menunggu delegasi',
                    'isi' => 'Administrator membuat surat baru nomor: '.$penugasan->nomor_surat.'. Silakan lakukan delegasi staf.',
                    'dibaca' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                );
                if ($this->columnExists('notifikasi', 'id_penugasan')) {
                    $insert['id_penugasan'] = $penugasan->id;
                }
                if ($this->columnExists('notifikasi', 'jenis')) {
                    $insert['jenis'] = 'surat_baru_superadmin';
                }
                if ($this->columnExists('notifikasi', 'id_role')) {
                    $insert['id_role'] = 1;
                }
                if ($this->columnExists('notifikasi', 'link')) {
                    $insert['link'] = url('penugasan-staf/view/'.$penugasan->uuid);
                }
                DB::table('notifikasi')->insert($insert);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    private function kirimWaSuratBaruUntukSuperAdmin($penugasan)
    {
        try {
            if (!$penugasan) {
                return '';
            }
            if (!$this->tableExists('setting_whatsapp')) {
                return ' Notifikasi WA ke Super Admin tidak dikirim karena setting WhatsApp belum tersedia.';
            }
            $setting = DB::table('setting_whatsapp')->orderBy('id', 'asc')->first();
            if (!$setting || empty($setting->nomor_admin)) {
                return ' Notifikasi WA ke Super Admin tidak dikirim karena Nomor Admin belum diisi di API WhatsApp.';
            }
            $penerima = (object) array(
                'nama' => 'Super Admin',
                'no_hp' => $setting->nomor_admin
            );
            $hasil = WablasService::kirimSuratBaruSuperAdmin($penerima, $penugasan, Auth::user());
            if (isset($hasil['status']) && $hasil['status']) {
                return ' Notifikasi WA ke Super Admin berhasil dikirim.';
            }
            return ' Notifikasi WA ke Super Admin belum terkirim: '.(isset($hasil['message']) ? $hasil['message'] : 'gagal');
        } catch (Exception $e) {
            return ' Notifikasi WA ke Super Admin error: '.$e->getMessage();
        }
    }


    private function getRiwayatWhatsapp($idPenugasan)
    {
        if (!$this->tableExists('log_whatsapp')) return collect();
        $q = DB::table('log_whatsapp');
        if ($this->columnExists('log_whatsapp', 'ref_id')) {
            $q->where('ref_id', $idPenugasan);
        } elseif ($this->columnExists('log_whatsapp', 'id_penugasan')) {
            $q->where('id_penugasan', $idPenugasan);
        } else {
            return collect();
        }
        return $q->orderBy('created_at', 'desc')->limit(10)->get();
    }

    private function getRiwayatNotifikasi($idPenugasan)
    {
        if (!$this->tableExists('notifikasi') || !$this->columnExists('notifikasi', 'id_penugasan')) return collect();
        return DB::table('notifikasi')->where('id_penugasan', $idPenugasan)->orderBy('created_at', 'desc')->limit(10)->get();
    }

    private function getRiwayatVerifikasi($idPenugasan)
    {
        if (!$this->tableExists('verifikasi_penugasan')) return collect();
        return DB::table('verifikasi_penugasan as v')
            ->leftJoin('users as u', 'u.id', '=', 'v.verified_by')
            ->where('v.id_penugasan', $idPenugasan)
            ->select('v.*', 'u.nama_pengguna as nama_verifikator')
            ->orderBy('v.verified_at', 'desc')
            ->get();
    }

}

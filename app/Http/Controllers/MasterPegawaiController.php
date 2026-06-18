<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use DataTables;
use App\Services\AuditLogService;
use App\Services\WablasService;

class MasterPegawaiController extends Controller
{
    public function index()
    {
        $pagetitle = "Data Pegawai";
        $smalltitle = "Manajemen Data Pegawai";
        $list_role = DB::table('role')->select('id_role as value', 'nama_role as text')->orderBy('id_role')->get();
        return view('pegawai.index', compact('pagetitle','smalltitle','list_role'));
    }

    public function datatable(Request $r)
    {
        $hasIdUser = $this->columnExists('pegawai', 'id_user');
        $hasStatusAkun = $this->columnExists('users', 'status_akun');

        $query = DB::table('pegawai as p');
        if ($hasIdUser) {
            $query->leftJoin('users as u', 'u.id', '=', 'p.id_user');
        } else {
            $query->leftJoin('users as u', function ($join) {
                $join->on('u.email', '=', 'p.email')->orOn('u.username', '=', 'p.email');
            });
        }

        $select = array('p.id','p.nama','p.nip','p.email','p.no_hp','p.status','p.uuid','p.created_at', 'u.id as id_user_akun', 'u.username', 'u.nama_pengguna');
        if ($hasStatusAkun) {
            $select[] = 'u.status_akun';
        }
        $query->select($select)->orderBy('p.id', 'desc');

        return DataTables::of($query)
            ->filter(function ($query) use ($r) {
                $keyword = trim(strtolower($r->input('search.value')));
                if ($keyword !== '') {
                    $query->where(function ($q) use ($keyword) {
                        $like = '%'.$keyword.'%';
                        $q->whereRaw('LOWER(p.nama) LIKE ?', array($like))
                          ->orWhereRaw('LOWER(p.nip) LIKE ?', array($like))
                          ->orWhereRaw('LOWER(p.email) LIKE ?', array($like))
                          ->orWhereRaw('LOWER(p.no_hp) LIKE ?', array($like))
                          ->orWhereRaw('LOWER(p.status) LIKE ?', array($like));
                    });
                }
            })
            ->addColumn('status_akun_label', function ($q) {
                if (empty($q->id_user_akun)) {
                    return '<span class="badge bg-secondary">Belum Ada Akun</span>';
                }
                $aktif = isset($q->status_akun) ? (int) $q->status_akun : 1;
                return $aktif == 1 ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->addColumn('role_akun', function ($q) {
                if (empty($q->id_user_akun)) {
                    return '-';
                }
                $roles = DB::table('user_role as ur')
                    ->join('role as r', 'r.id_role', '=', 'ur.id_role')
                    ->where('ur.id_user', $q->id_user_akun)
                    ->pluck('r.nama_role')
                    ->toArray();
                return count($roles) ? implode(', ', $roles) : '-';
            })
            ->addColumn('action', function ($q) {
                $edit = '';
                $delete = '';
                $kelola = '';

                if ($this->ucu()) {
                    $edit = '<button data-uuid="'.$q->uuid.'" class="btn btn-soft-primary btn-sm me-1 btn-edit-pegawai btn-action" type="button" title="Edit Data Pegawai"><i class="las la-pen"></i><span>Edit</span></button>';
                }
                if ($this->isSuperAdminRole1()) {
                    $kelola = '<button data-uuid="'.$q->uuid.'" class="btn btn-soft-warning btn-sm me-1 btn-kelola-akun btn-action" type="button" title="Kelola Akun"><i class="las la-user-cog"></i><span>Kelola Akun</span></button>';
                }
                if ($this->ucd()) {
                    $delete = '<button data-uuid="'.$q->uuid.'" class="btn btn-soft-danger btn-sm btn-konfirm-delete btn-action" type="button" title="Hapus Data Pegawai"><i class="las la-trash"></i><span>Hapus</span></button>';
                }

                $action = $edit.$kelola.$delete;
                return $action != '' ? $action : '<i class="la la-lock text-muted"></i>';
            })
            ->addIndexColumn()
            ->rawColumns(['action','status_akun_label'])
            ->make(true);
    }

    public function get_data($uuid)
    {
        $pegawai = DB::table('pegawai')->where('uuid', $uuid)->first();
        if ($pegawai) {
            return response()->json(array(
                'status' => true,
                'data' => $pegawai,
                'informasi' => 'Pegawai: '.$pegawai->nama
            ));
        }
        return response()->json(array('status'=>false,'message'=>'Data pegawai tidak ditemukan.'));
    }

    public function submit_insert(Request $r)
    {
        if (!$this->ucc()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.'));
        }

        $validator = Validator::make($r->all(), array(
            'nama' => 'required|max:100',
            'nip' => 'nullable|max:30|unique:pegawai,nip',
            'email' => 'nullable|email|max:100',
            'no_hp' => 'nullable|max:20',
            'status' => 'required|in:ASN,CPNS,PPPK,NON ASN'
        ));

        if ($validator->fails()) {
            return response()->json(array('status'=>false,'message'=>$validator->errors()->first()));
        }

        DB::beginTransaction();
        try {
            $uuid = (string) $this->genUUID();
            $insertPegawai = array(
                'nama' => trim($r->nama),
                'nip' => trim($r->nip) != '' ? trim($r->nip) : null,
                'email' => trim($r->email) != '' ? trim($r->email) : null,
                'no_hp' => trim($r->no_hp) != '' ? trim($r->no_hp) : null,
                'status' => $r->status,
                'uuid' => $uuid,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            );
            $idPegawaiBaru = DB::table('pegawai')->insertGetId($insertPegawai);

            // Jika email diisi, otomatis siapkan akun pengguna agar bisa menerima/lihat penugasan.
            if ($r->email) {
                $user = DB::table('users')->where('username', trim($r->email))->orWhere('email', trim($r->email))->first();
                if (!$user) {
                    $nextUserId = ((int) DB::table('users')->max('id')) + 1;
                    $insertUser = array(
                        'id' => $nextUserId,
                        'username' => trim($r->email),
                        'password' => Hash::make('123456'),
                        'nama_pengguna' => trim($r->nama),
                        'email' => trim($r->email),
                        'no_hp' => trim($r->no_hp) ?: '-',
                        'remember_token' => null,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'uuid' => (string) $this->genUUID(),
                        'avatar' => 'avatar.jpg'
                    );
                    if ($this->columnExists('users', 'status_akun')) {
                        $insertUser['status_akun'] = 1;
                    }
                    DB::table('users')->insert($insertUser);
                    if ($this->columnExists('pegawai', 'id_user')) {
                        DB::table('pegawai')->where('id', $idPegawaiBaru)->update(array('id_user' => $nextUserId));
                    }

                    $rolePengguna = DB::table('role')->where('nama_role', 'Pengguna')->value('id_role');
                    if ($rolePengguna) {
                        $nextUserRoleId = ((int) DB::table('user_role')->max('id_user_role')) + 1;
                        DB::table('user_role')->insert(array(
                            'id_user_role' => $nextUserRoleId,
                            'id_organisasi' => 0,
                            'id_role' => $rolePengguna,
                            'id_user' => $nextUserId,
                            'uuid' => (string) $this->genUUID()
                        ));
                    }
                }
            }

            DB::commit();
            AuditLogService::log('Tambah pegawai', 'Data Pegawai', 'Nama: '.trim($r->nama));
            return response()->json(array('status'=>true,'message'=>'Pegawai berhasil ditambahkan. Password awal akun pengguna: 123456'));
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(array('status'=>false,'message'=>'Gagal menyimpan pegawai: '.$e->getMessage()));
        }
    }

    public function submit_update(Request $r)
    {
        if (!$this->ucu()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.'));
        }

        $pegawai = DB::table('pegawai')->where('uuid', $r->uuid)->first();
        if (!$pegawai) {
            return response()->json(array('status'=>false,'message'=>'Data pegawai tidak ditemukan.'));
        }

        $validator = Validator::make($r->all(), array(
            'nama' => 'required|max:100',
            'nip' => 'nullable|max:30|unique:pegawai,nip,'.$pegawai->id.',id',
            'email' => 'nullable|email|max:100',
            'no_hp' => 'nullable|max:20',
            'status' => 'required|in:ASN,CPNS,PPPK,NON ASN'
        ));

        if ($validator->fails()) {
            return response()->json(array('status'=>false,'message'=>$validator->errors()->first()));
        }

        DB::table('pegawai')->where('uuid', $r->uuid)->update(array(
            'nama' => trim($r->nama),
            'nip' => trim($r->nip) != '' ? trim($r->nip) : null,
            'email' => trim($r->email) != '' ? trim($r->email) : null,
            'no_hp' => trim($r->no_hp) != '' ? trim($r->no_hp) : null,
            'status' => $r->status,
            'updated_at' => date('Y-m-d H:i:s')
        ));

        AuditLogService::log('Edit pegawai', 'Data Pegawai', 'Nama: '.trim($r->nama));
        return response()->json(array('status'=>true,'message'=>'Data pegawai berhasil diperbarui.'));
    }

    public function reset_password(Request $r)
    {
        if (!$this->isSuperAdminRole1()) {
            return response()->json(array('status'=>false,'message'=>'Reset password hanya dapat dilakukan oleh Super Admin.'));
        }

        $pegawai = DB::table('pegawai')->where('uuid', $r->uuid)->first();
        if (!$pegawai) {
            return response()->json(array('status'=>false,'message'=>'Data pegawai tidak ditemukan.'));
        }

        $user = $this->findUserByPegawai($pegawai);
        if (!$user) {
            return response()->json(array('status'=>false,'message'=>'Akun login untuk pegawai ini belum ditemukan.'));
        }

        $passwordDefault = $this->defaultPasswordPegawai($pegawai);
        DB::table('users')->where('id', $user->id)->update(array(
            'password' => Hash::make($passwordDefault),
            'updated_at' => date('Y-m-d H:i:s')
        ));

        AuditLogService::log('Reset password pegawai', 'Kelola Akun', 'Pegawai: '.$pegawai->nama);
        $waInfo = '';
        try {
            $hasilWa = WablasService::kirimResetPassword($pegawai, $user, $passwordDefault);
            if (isset($hasilWa['status']) && $hasilWa['status']) {
                $waInfo = ' Notifikasi WA reset password berhasil dikirim.';
            } else {
                $waInfo = ' Notifikasi WA tidak terkirim: '.(isset($hasilWa['message']) ? $hasilWa['message'] : 'gagal');
            }
        } catch (\Exception $e) {
            $waInfo = ' Notifikasi WA error: '.$e->getMessage();
        }
        return response()->json(array('status'=>true,'message'=>'Password berhasil direset menjadi: '.$passwordDefault.'.'.$waInfo));
    }

    public function kelola_akun($uuid)
    {
        if (!$this->isSuperAdminRole1()) {
            return response()->json(array('status'=>false,'message'=>'Kelola akun hanya dapat dilakukan oleh Super Admin.'));
        }

        $pegawai = DB::table('pegawai')->where('uuid', $uuid)->first();
        if (!$pegawai) {
            return response()->json(array('status'=>false,'message'=>'Data pegawai tidak ditemukan.'));
        }

        $user = $this->findUserByPegawai($pegawai);
        if (!$user) {
            return response()->json(array(
                'status'=>true,
                'data'=>array(
                    'uuid'=>$pegawai->uuid,
                    'nama'=>$pegawai->nama,
                    'username'=>$pegawai->email ? $pegawai->email : $pegawai->nip,
                    'id_role'=>3,
                    'status_akun'=>1,
                    'punya_akun'=>0
                )
            ));
        }

        $role = DB::table('user_role')->where('id_user', $user->id)->orderBy('id_user_role')->first();
        return response()->json(array(
            'status'=>true,
            'data'=>array(
                'uuid'=>$pegawai->uuid,
                'nama'=>$pegawai->nama,
                'username'=>$user->username,
                'id_role'=>$role ? $role->id_role : 3,
                'status_akun'=>isset($user->status_akun) ? $user->status_akun : 1,
                'punya_akun'=>1
            )
        ));
    }

    public function simpan_akun(Request $r)
    {
        if (!$this->isSuperAdminRole1()) {
            return response()->json(array('status'=>false,'message'=>'Kelola akun hanya dapat dilakukan oleh Super Admin.'));
        }

        $pegawai = DB::table('pegawai')->where('uuid', $r->uuid)->first();
        if (!$pegawai) {
            return response()->json(array('status'=>false,'message'=>'Data pegawai tidak ditemukan.'));
        }

        $validator = Validator::make($r->all(), array(
            'username' => 'required|max:120',
            'id_role' => 'required',
            'status_akun' => 'required|in:0,1'
        ));
        if ($validator->fails()) {
            return response()->json(array('status'=>false,'message'=>$validator->errors()->first()));
        }

        DB::beginTransaction();
        try {
            $user = $this->findUserByPegawai($pegawai);
            $passwordDefault = $this->defaultPasswordPegawai($pegawai);
            if (!$user) {
                $nextUserId = ((int) DB::table('users')->max('id')) + 1;
                $insertUser = array(
                    'id' => $nextUserId,
                    'username' => trim($r->username),
                    'password' => Hash::make($passwordDefault),
                    'nama_pengguna' => $pegawai->nama,
                    'email' => $pegawai->email ? $pegawai->email : (trim($r->username).'@local.id'),
                    'no_hp' => $pegawai->no_hp ? $pegawai->no_hp : '-',
                    'remember_token' => null,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'uuid' => (string) $this->genUUID(),
                    'avatar' => 'avatar.jpg'
                );
                if ($this->columnExists('users', 'status_akun')) {
                    $insertUser['status_akun'] = (int) $r->status_akun;
                }
                DB::table('users')->insert($insertUser);
                $idUser = $nextUserId;
            } else {
                $updateUser = array(
                    'username' => trim($r->username),
                    'nama_pengguna' => $pegawai->nama,
                    'email' => $pegawai->email ? $pegawai->email : $user->email,
                    'no_hp' => $pegawai->no_hp ? $pegawai->no_hp : '-',
                    'updated_at' => date('Y-m-d H:i:s')
                );
                if ($this->columnExists('users', 'status_akun')) {
                    $updateUser['status_akun'] = (int) $r->status_akun;
                }
                DB::table('users')->where('id', $user->id)->update($updateUser);
                $idUser = $user->id;
            }

            if ($this->columnExists('pegawai', 'id_user')) {
                DB::table('pegawai')->where('id', $pegawai->id)->update(array('id_user' => $idUser));
            }

            DB::table('user_role')->where('id_user', $idUser)->delete();
            $nextUserRoleId = ((int) DB::table('user_role')->max('id_user_role')) + 1;
            DB::table('user_role')->insert(array(
                'id_user_role' => $nextUserRoleId,
                'id_organisasi' => 0,
                'id_role' => (int) $r->id_role,
                'id_user' => $idUser,
                'uuid' => (string) $this->genUUID()
            ));

            DB::commit();
            AuditLogService::log('Simpan akun pegawai', 'Kelola Akun', 'Pegawai: '.$pegawai->nama);
            return response()->json(array('status'=>true,'message'=>'Akun pegawai berhasil disimpan. Password awal/reset: '.$passwordDefault));
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(array('status'=>false,'message'=>'Gagal menyimpan akun: '.$e->getMessage()));
        }
    }

    public function toggle_akun(Request $r)
    {
        if (!$this->isSuperAdminRole1()) {
            return response()->json(array('status'=>false,'message'=>'Aktif/nonaktif akun hanya dapat dilakukan oleh Super Admin.'));
        }
        if (!$this->columnExists('users', 'status_akun')) {
            return response()->json(array('status'=>false,'message'=>'Kolom status_akun belum tersedia. Jalankan SQL patch terlebih dahulu.'));
        }
        $pegawai = DB::table('pegawai')->where('uuid', $r->uuid)->first();
        $user = $pegawai ? $this->findUserByPegawai($pegawai) : null;
        if (!$user) {
            return response()->json(array('status'=>false,'message'=>'Akun pegawai belum ditemukan.'));
        }
        $status = (int) $r->status_akun;
        DB::table('users')->where('id', $user->id)->update(array('status_akun'=>$status, 'updated_at'=>date('Y-m-d H:i:s')));
        AuditLogService::log($status == 1 ? 'Aktifkan akun pegawai' : 'Nonaktifkan akun pegawai', 'Kelola Akun', 'Pegawai: '.$pegawai->nama);
        return response()->json(array('status'=>true,'message'=>$status == 1 ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.'));
    }

    private function findUserByPegawai($pegawai)
    {
        if (!$pegawai) return null;
        if ($this->columnExists('pegawai', 'id_user') && isset($pegawai->id_user) && $pegawai->id_user) {
            $user = DB::table('users')->where('id', $pegawai->id_user)->first();
            if ($user) return $user;
        }
        if (!empty($pegawai->email)) {
            return DB::table('users')->where('username', $pegawai->email)->orWhere('email', $pegawai->email)->first();
        }
        return null;
    }

    private function defaultPasswordPegawai($pegawai)
    {
        $nip = preg_replace('/[^0-9]/', '', isset($pegawai->nip) ? $pegawai->nip : '');
        if (strlen($nip) >= 6) {
            return substr($nip, -6);
        }
        return '123456';
    }

    private function currentRoleIds()
    {
        $user = auth()->user();
        if (!$user) return array();
        return DB::table('user_role')->where('id_user', $user->id)->pluck('id_role')->toArray();
    }

    private function hasRoleName($name)
    {
        $user = auth()->user();
        if (!$user) return false;
        return DB::table('user_role as ur')->join('role as r', 'r.id_role', '=', 'ur.id_role')
            ->where('ur.id_user', $user->id)->where('r.nama_role', $name)->count() > 0;
    }

    private function isSuperAdminRole1()
    {
        $roles = $this->currentRoleIds();
        return in_array(1, $roles) || $this->hasRoleName('Super Admin');
    }

    private function columnExists($table, $column)
    {
        try {
            return DB::table('INFORMATION_SCHEMA.COLUMNS')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $table)
                ->where('COLUMN_NAME', $column)
                ->count() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function submit_delete(Request $r)
    {
        if (!$this->ucd()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.'));
        }

        $pegawai = DB::table('pegawai')->where('uuid', $r->uuid)->first();
        if (!$pegawai) {
            return response()->json(array('status'=>false,'message'=>'Data pegawai tidak ditemukan.'));
        }

        $dipakaiPenugasan = 0;
        if ($this->tableExists('penugasan')) {
            $cekPenugasan = DB::table('penugasan');
            $cekPenugasan->where(function ($q) use ($pegawai) {
                if ($this->columnExists('penugasan', 'id_pegawai')) {
                    $q->where('id_pegawai', $pegawai->id);
                    $q->orWhere('pegawai_delegasi', $pegawai->id);
                } else {
                    $q->where('pegawai_delegasi', $pegawai->id);
                }
            });
            $dipakaiPenugasan = $cekPenugasan->count();
        }

        if ($dipakaiPenugasan > 0) {
            return response()->json(array(
                'status'=>false,
                'message'=>'Data pegawai tidak dapat dihapus karena sudah digunakan pada '.$dipakaiPenugasan.' data penugasan. Untuk menjaga integritas arsip, silakan ubah status/akun pegawai menjadi Nonaktif.'
            ));
        }

        DB::table('pegawai')->where('uuid', $r->uuid)->delete();
        AuditLogService::log('Hapus pegawai', 'Data Pegawai', 'Nama: '.$pegawai->nama);
        return response()->json(array('status'=>true,'message'=>'Pegawai berhasil dihapus.'));
    }

    private function tableExists($table)
    {
        try {
            return DB::table('INFORMATION_SCHEMA.TABLES')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $table)
                ->count() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use DataTables;

class SettingRoleController extends Controller
{
    public function index()
    {
        $pagetitle = "Pengaturan Role";
        $smalltitle = "Pengaturan Role dan Akses Menu";
        return view('setting.role', compact('pagetitle', 'smalltitle'));
    }

    public function datatable_role(Request $r)
    {
        $query = DB::table('role as a')
            ->leftJoin('role_menu as b', 'a.id_role', '=', 'b.id_role')
            ->where('a.id_role', '>', 0)
            ->groupBy('a.id_role', 'a.nama_role', 'a.uuid')
            ->orderBy('a.id_role', 'asc')
            ->select(
                'a.nama_role',
                'a.uuid',
                DB::raw('COUNT(b.id_menu) as jumlah_menu')
            );

        return DataTables::of($query)
            ->filter(function ($query) use ($r) {
                $keyword = $r->input('search.value');
                if (!empty($keyword)) {
                    $query->where('a.nama_role', 'like', '%' . $keyword . '%');
                }
            })
            ->addColumn('action', function ($query) {
                $edit = '';
                $delete = '';

                if ($this->ucu()) {
                    $edit = '<button data-uuid="'.$query->uuid.'" class="btn btn-soft-primary btn-sm btn-edit-role btn-action" type="button"><i class="las la-pen"></i><span>Edit</span></button>';
                }
                if ($this->ucd()) {
                    $delete = '<button data-uuid="'.$query->uuid.'" class="btn btn-soft-danger btn-sm btn-delete-role btn-action" type="button"><i class="las la-trash"></i><span>Hapus</span></button>';
                }

                $action = trim($edit.' '.$delete);
                return $action !== '' ? $action : '<a href="#" class="act"><i class="la la-lock"></i></a>';
            })
            ->addColumn('menu', function ($query) {
                return '<a href="'.url('setting-role/menu/'.$query->uuid).'" class="btn btn-outline-secondary btn-sm">'.$query->jumlah_menu.' Menu</a>';
            })
            ->addIndexColumn()
            ->rawColumns(['action', 'menu'])
            ->make(true);
    }

    public function get_data_role($uuid)
    {
        $data = DB::table('role')->where('uuid', $uuid)->first();
        if ($data) {
            return response()->json(array(
                'status' => true,
                'data' => $data,
                'informasi' => 'Nama Role: '.$data->nama_role
            ));
        }

        return response()->json(array('status'=>false,'message'=>'Data role tidak ditemukan.'));
    }

    public function submit_insert_role(Request $r)
    {
        if (!$this->ucc()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $namaRole = trim($r->nama_role);
        if ($namaRole === '') {
            return response()->json(array('status'=>false,'message'=>'Nama role wajib diisi.', '_token'=>csrf_token()));
        }

        $exists = DB::table('role')->where('nama_role', $namaRole)->count();
        if ($exists > 0) {
            return response()->json(array('status'=>false,'message'=>'Nama role sudah ada.', '_token'=>csrf_token()));
        }

        $nextId = ((int) DB::table('role')->max('id_role')) + 1;
        DB::table('role')->insert(array(
            'id_role' => $nextId,
            'nama_role' => $namaRole,
            'akses_global' => 0,
            'uuid' => (string) $this->genUUID()
        ));

        return response()->json(array('status'=>true,'message'=>'Role berhasil ditambahkan.', '_token'=>csrf_token()));
    }

    public function submit_update_role(Request $r)
    {
        if (!$this->ucu()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $role = DB::table('role')->where('uuid', $r->uuid)->first();
        if (!$role) {
            return response()->json(array('status'=>false,'message'=>'Data role tidak ditemukan.', '_token'=>csrf_token()));
        }

        $namaRole = trim($r->nama_role);
        if ($namaRole === '') {
            return response()->json(array('status'=>false,'message'=>'Nama role wajib diisi.', '_token'=>csrf_token()));
        }

        $exists = DB::table('role')
            ->where('nama_role', $namaRole)
            ->where('id_role', '<>', $role->id_role)
            ->count();
        if ($exists > 0) {
            return response()->json(array('status'=>false,'message'=>'Nama role sudah digunakan.', '_token'=>csrf_token()));
        }

        DB::table('role')->where('uuid', $r->uuid)->update(array('nama_role' => $namaRole));

        return response()->json(array('status'=>true,'message'=>'Data role berhasil disimpan.', '_token'=>csrf_token()));
    }

    public function submit_delete_role(Request $r)
    {
        if (!$this->ucd()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $role = DB::table('role')->where('uuid', $r->uuid)->first();
        if (!$role) {
            return response()->json(array('status'=>false,'message'=>'Data role tidak ditemukan.', '_token'=>csrf_token()));
        }

        $usedByUser = DB::table('user_role')->where('id_role', $role->id_role)->count();
        if ($usedByUser > 0) {
            return response()->json(array('status'=>false,'message'=>'Role tidak dapat dihapus karena masih digunakan oleh user.', '_token'=>csrf_token()));
        }

        DB::table('role_menu')->where('id_role', $role->id_role)->delete();
        DB::table('role')->where('id_role', $role->id_role)->delete();

        return response()->json(array('status'=>true,'message'=>'Data role berhasil dihapus.', '_token'=>csrf_token()));
    }

    public function menu_role($uuid)
    {
        $role = DB::table('role')->where('uuid', $uuid)->first();
        if (!$role) {
            abort(404, 'Data role tidak ditemukan');
        }

        $pagetitle = "Pengaturan Menu Role";
        $smalltitle = "Pengaturan Role dan Akses Menu";
        return view('setting.role-menu', compact('pagetitle', 'smalltitle', 'role'));
    }

    public function datatable_menu($id_role)
    {
        $role = DB::table('role')->where('id_role', (int) $id_role)->first();
        if (!$role) {
            return DataTables::of(collect())->make(true);
        }

        $query = DB::table('role_menu as a')
            ->join('menu as b', 'a.id_menu', '=', 'b.id_menu')
            ->leftJoin('menu as c', 'b.id_menu_induk', '=', 'c.id_menu')
            ->where('a.id_role', $role->id_role)
            ->select(
                DB::raw("CONCAT(COALESCE(c.nama_menu, 'Menu'), ' => ', b.nama_menu) as nama_menu"),
                'a.uuid',
                'a.ucc',
                'a.ucu',
                'a.ucd'
            )
            ->orderBy('c.urutan', 'asc')
            ->orderBy('b.urutan', 'asc');

        return DataTables::of($query)
            ->filter(function ($query) {
                $keyword = request('search.value');
                if (!empty($keyword)) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('b.nama_menu', 'like', '%' . $keyword . '%')
                          ->orWhere('c.nama_menu', 'like', '%' . $keyword . '%');
                    });
                }
            })
            ->addColumn('action', function ($query) {
                $edit = '';
                $delete = '';
                if ($this->ucu()) {
                    $edit = '<button data-uuid="'.$query->uuid.'" class="btn btn-soft-primary btn-sm btn-edit-role-menu btn-action" type="button"><i class="las la-pen"></i><span>Edit</span></button>';
                }
                if ($this->ucd()) {
                    $delete = '<button data-uuid="'.$query->uuid.'" class="btn btn-soft-danger btn-sm btn-delete-role-menu btn-action" type="button"><i class="las la-trash"></i><span>Hapus</span></button>';
                }
                $action = trim($edit.' '.$delete);
                return $action !== '' ? $action : '<a href="#" class="act"><i class="la la-lock"></i></a>';
            })
            ->editColumn('ucc', function ($q) {
                return ((int) $q->ucc === 1) ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-danger">No</span>';
            })
            ->editColumn('ucu', function ($q) {
                return ((int) $q->ucu === 1) ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-danger">No</span>';
            })
            ->editColumn('ucd', function ($q) {
                return ((int) $q->ucd === 1) ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-danger">No</span>';
            })
            ->addIndexColumn()
            ->rawColumns(['action', 'ucc', 'ucu', 'ucd'])
            ->make(true);
    }

    public function get_data_menu($uuid)
    {
        $data = DB::table('role_menu')->where('uuid', $uuid)->first();
        if (!$data) {
            return response()->json(array('status'=>false,'message'=>'Data hak akses menu tidak ditemukan.'));
        }

        $menu = DB::table('menu')->where('id_menu', $data->id_menu)->first();
        $data->nama_menu = $menu ? $menu->nama_menu : '-';

        return response()->json(array(
            'status' => true,
            'data' => $data,
            'informasi' => 'Akses Menu: '.$data->nama_menu
        ));
    }

    public function submit_insert_menu(Request $r)
    {
        if (!$this->ucc()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $exists = DB::table('role_menu')
            ->where('id_role', (int) $r->id_role)
            ->where('id_menu', (int) $r->id_menu)
            ->count();

        if ($exists > 0) {
            return response()->json(array('status'=>false,'message'=>'Menu tersebut sudah ada pada role ini.', '_token'=>csrf_token()));
        }

        $nextId = ((int) DB::table('role_menu')->max('id_role_menu')) + 1;
        DB::table('role_menu')->insert(array(
            'id_role_menu' => $nextId,
            'id_role' => (int) $r->id_role,
            'id_menu' => (int) $r->id_menu,
            'ucc' => (int) $r->ucc,
            'ucd' => (int) $r->ucd,
            'ucu' => (int) $r->ucu,
            'uuid' => (string) $this->genUUID()
        ));

        return response()->json(array('status'=>true,'message'=>'Hak akses menu berhasil ditambahkan.', '_token'=>csrf_token()));
    }

    public function submit_update_menu(Request $r)
    {
        if (!$this->ucu()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $data = DB::table('role_menu')->where('uuid', $r->uuid)->first();
        if (!$data) {
            return response()->json(array('status'=>false,'message'=>'Data hak akses menu tidak ditemukan.', '_token'=>csrf_token()));
        }

        DB::table('role_menu')->where('uuid', $r->uuid)->update(array(
            'ucc' => (int) $r->ucc,
            'ucd' => (int) $r->ucd,
            'ucu' => (int) $r->ucu
        ));

        return response()->json(array('status'=>true,'message'=>'Hak akses menu berhasil disimpan.', '_token'=>csrf_token()));
    }

    public function submit_delete_menu(Request $r)
    {
        if (!$this->ucd()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $data = DB::table('role_menu')->where('uuid', $r->uuid)->first();
        if (!$data) {
            return response()->json(array('status'=>false,'message'=>'Data hak akses menu tidak ditemukan.', '_token'=>csrf_token()));
        }

        DB::table('role_menu')->where('uuid', $r->uuid)->delete();

        return response()->json(array('status'=>true,'message'=>'Hak akses menu berhasil dihapus.', '_token'=>csrf_token()));
    }
}

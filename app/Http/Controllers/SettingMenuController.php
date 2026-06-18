<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use DataTables;

class SettingMenuController extends Controller
{
    public function index()
    {
        $pagetitle = "Pengaturan Menu";
        $smalltitle = "Pengaturan Menu Aplikasi";
        $list_group_menu = DB::table('menu')
            ->where('id_menu_induk', 0)
            ->select('id_menu', 'nama_menu')
            ->orderBy('urutan', 'asc')
            ->get();

        return view('setting.menu', compact('pagetitle', 'smalltitle', 'list_group_menu'));
    }

    public function datatable(Request $r)
    {
        $query = DB::table('menu as a')
            ->leftJoin('menu as b', 'a.id_menu_induk', '=', 'b.id_menu')
            ->where('a.id_menu_induk', '>', 0)
            ->select(
                'a.nama_menu',
                'a.url',
                'a.uuid',
                'a.urutan',
                'b.nama_menu as group_menu'
            )
            ->orderBy('a.id_menu_induk', 'asc')
            ->orderBy('a.urutan', 'asc');

        return DataTables::of($query)
            ->filter(function ($query) use ($r) {
                $keyword = $r->input('search.value');
                if (!empty($keyword)) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('a.nama_menu', 'like', '%' . $keyword . '%')
                          ->orWhere('b.nama_menu', 'like', '%' . $keyword . '%')
                          ->orWhere('a.url', 'like', '%' . $keyword . '%');
                    });
                }
            })
            ->addColumn('action', function ($query) {
                $edit = '';
                $delete = '';

                if ($this->ucu()) {
                    $edit = '<button data-uuid="'.$query->uuid.'" class="btn btn-soft-primary btn-sm btn-edit-menu btn-action" type="button"><i class="las la-pen"></i><span>Edit</span></button>';
                }
                if ($this->ucd()) {
                    $delete = '<button data-uuid="'.$query->uuid.'" class="btn btn-soft-danger btn-sm btn-delete-menu btn-action" type="button"><i class="las la-trash"></i><span>Hapus</span></button>';
                }

                $action = trim($edit.' '.$delete);
                return $action !== '' ? $action : '<a href="#" class="act"><i class="la la-lock"></i></a>';
            })
            ->addIndexColumn()
            ->rawColumns(['action'])
            ->make(true);
    }

    public function get_data($uuid)
    {
        $menu = DB::table('menu')->where('uuid', $uuid)->first();
        if ($menu) {
            return response()->json(array(
                'status' => true,
                'data' => $menu,
                'informasi' => 'Nama Menu: '.$menu->nama_menu
            ));
        }

        return response()->json(array('status'=>false,'message'=>'Data menu tidak ditemukan.'));
    }

    public function submit_insert(Request $r)
    {
        if (!$this->ucc()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $record = array(
            'id_menu_induk' => (int) $r->id_menu_induk,
            'nama_menu' => trim($r->nama_menu),
            'url' => trim($r->url),
            'urutan' => (int) $r->urutan,
            'uuid' => (string) $this->genUUID()
        );

        DB::table('menu')->insert($record);

        return response()->json(array('status'=>true,'message'=>'Menu berhasil ditambahkan.', '_token'=>csrf_token()));
    }

    public function submit_update(Request $r)
    {
        if (!$this->ucu()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $menu = DB::table('menu')->where('uuid', $r->uuid)->first();
        if (!$menu) {
            return response()->json(array('status'=>false,'message'=>'Data menu tidak ditemukan.', '_token'=>csrf_token()));
        }

        DB::table('menu')->where('uuid', $r->uuid)->update(array(
            'id_menu_induk' => (int) $r->id_menu_induk,
            'nama_menu' => trim($r->nama_menu),
            'url' => trim($r->url),
            'urutan' => (int) $r->urutan
        ));

        return response()->json(array('status'=>true,'message'=>'Data menu berhasil disimpan.', '_token'=>csrf_token()));
    }

    public function submit_delete(Request $r)
    {
        if (!$this->ucd()) {
            return response()->json(array('status'=>false,'message'=>'Akses ditolak.', '_token'=>csrf_token()));
        }

        $menu = DB::table('menu')->where('uuid', $r->uuid)->first();
        if (!$menu) {
            return response()->json(array('status'=>false,'message'=>'Data menu tidak ditemukan.', '_token'=>csrf_token()));
        }

        $existRole = DB::table('role_menu')->where('id_menu', $menu->id_menu)->count();
        $existChild = DB::table('menu')->where('id_menu_induk', $menu->id_menu)->count();

        if ($existRole > 0 || $existChild > 0) {
            return response()->json(array(
                'status' => false,
                'message' => 'Menu tidak dapat dihapus karena masih digunakan pada role atau masih memiliki submenu.',
                '_token' => csrf_token()
            ));
        }

        DB::table('menu')->where('uuid', $r->uuid)->delete();

        return response()->json(array('status'=>true,'message'=>'Data menu berhasil dihapus.', '_token'=>csrf_token()));
    }
}

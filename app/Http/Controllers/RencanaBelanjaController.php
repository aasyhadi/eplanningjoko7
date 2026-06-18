<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use DataTables;
use Validator;

class RencanaBelanjaController extends Controller
{
    public function index()
    {
        $pagetitle = 'Rencana Belanja';
        $smalltitle = 'Manajemen rencana kegiatan dan penggunaan sisa anggaran';

        $dana = DB::table('dana_sisa')
            ->select('uuid', 'kode', 'uraian', 'sisa_anggaran')
            ->orderBy('kode')
            ->get();

        // Dipakai oleh partial form. Penyebab error sebelumnya: variabel ini belum dikirim ke view.
        $list_dana_sisa = $dana->map(function ($row) {
            return (object) [
                'value' => $row->uuid,
                'text' => $row->kode . ' - ' . $row->uraian . ' | Sisa Rp ' . number_format((int) $row->sisa_anggaran, 0, ',', '.')
            ];
        });

        return view('rencana-belanja.index', compact('pagetitle', 'smalltitle', 'dana', 'list_dana_sisa'));
    }

    public function datatable(Request $request)
    {
        $keyword = '';
        if ($request->has('search')) {
            $search = $request->get('search');
            $keyword = isset($search['value']) ? trim(strtolower($search['value'])) : '';
        }

        $query = DB::table('rencana_kegiatan as rk')
            ->leftJoin('dana_sisa as ds', function ($join) {
                $join->on(DB::raw('ds.uuid COLLATE utf8mb4_unicode_ci'), '=', DB::raw('rk.id_dana_sisa COLLATE utf8mb4_unicode_ci'));
            })
            ->select(
                'rk.id', 'rk.id_dana_sisa', 'rk.uraian_kegiatan',
                'rk.jumlah_1', 'rk.satuan_1', 'rk.jumlah_2', 'rk.satuan_2',
                'rk.jumlah_3', 'rk.satuan_3', 'rk.jumlah_4', 'rk.satuan_4',
                'rk.vol', 'rk.sat', 'rk.harga_satuan', 'rk.total', 'rk.uuid', 'rk.created_at',
                'ds.kode as kode_anggaran', 'ds.uraian as uraian_anggaran', 'ds.sisa_anggaran'
            );

        if (strlen($keyword) >= 3) {
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(rk.uraian_kegiatan) LIKE ?', ['%' . $keyword . '%'])
                  ->orWhereRaw('LOWER(ds.kode) LIKE ?', ['%' . $keyword . '%'])
                  ->orWhereRaw('LOWER(ds.uraian) LIKE ?', ['%' . $keyword . '%']);
            });
        }

        $query->orderBy('rk.id', 'desc');

        return DataTables::of($query)
            ->addColumn('anggaran', function ($q) {
                $kode = e($q->kode_anggaran ?: '-');
                $uraian = e($q->uraian_anggaran ?: '-');
                $sisa = number_format((int) $q->sisa_anggaran, 0, ',', '.');
                return '<div class="fw-semibold">' . $kode . '</div><small class="text-muted d-block">' . $uraian . '</small><span class="badge bg-light text-dark border mt-1">Sisa Rp ' . $sisa . '</span>';
            })
            ->addColumn('volume_rincian', function ($q) {
                $items = [];
                for ($i = 1; $i <= 4; $i++) {
                    $jumlah = (int) $q->{'jumlah_' . $i};
                    $satuan = $q->{'satuan_' . $i};
                    if ($jumlah > 0 && $satuan != '') {
                        $items[] = $jumlah . ' ' . e($satuan);
                    }
                }
                $rincian = count($items) ? implode(' × ', $items) : '-';
                return '<div>' . $rincian . '</div><small class="text-muted">Volume: ' . number_format((int) $q->vol, 0, ',', '.') . ' ' . e($q->sat ?: '') . '</small>';
            })
            ->addColumn('harga', function ($q) {
                return '<div class="text-nowrap">Rp ' . number_format((int) $q->harga_satuan, 0, ',', '.') . '</div>';
            })
            ->addColumn('total_rupiah', function ($q) {
                return '<strong class="text-primary text-nowrap">Rp ' . number_format((int) $q->total, 0, ',', '.') . '</strong>';
            })
            ->addColumn('action', function ($q) {
                $edit = '';
                $delete = '';
                if ($this->ucu()) {
                    $edit = '<button data-bs-toggle="modal" data-uuid="' . e($q->uuid) . '" data-bs-target="#modal-edit" class="btn btn-soft-primary btn-sm btn-action" type="button" title="Edit"><i class="las la-pen"></i><span>Edit</span></button>';
                }
                if ($this->ucd()) {
                    $delete = '<button data-uuid="' . e($q->uuid) . '" class="btn btn-soft-danger btn-sm btn-konfirm-delete btn-action" type="button" title="Hapus"><i class="las la-trash"></i><span>Hapus</span></button>';
                }
                $action = trim($edit . ' ' . $delete);
                return $action ?: '<span class="text-muted"><i class="la la-lock"></i></span>';
            })
            ->addIndexColumn()
            ->rawColumns(['anggaran', 'volume_rincian', 'harga', 'total_rupiah', 'action'])
            ->make(true);
    }

    public function get_data($uuid)
    {
        $data = DB::table('rencana_kegiatan as rk')
            ->leftJoin('dana_sisa as ds', function ($join) {
                $join->on(DB::raw('ds.uuid COLLATE utf8mb4_unicode_ci'), '=', DB::raw('rk.id_dana_sisa COLLATE utf8mb4_unicode_ci'));
            })
            ->select('rk.*', 'ds.kode as kode_anggaran', 'ds.uraian as uraian_anggaran', 'ds.sisa_anggaran')
            ->where('rk.uuid', $uuid)
            ->first();

        if (!$data) {
            return response()->json(['status' => false, 'message' => 'Data tidak ditemukan.']);
        }

        return response()->json([
            'status' => true,
            'data' => $data,
            'informasi' => 'Rencana: ' . $data->uraian_kegiatan,
        ]);
    }

    public function submit_insert(Request $request)
    {
        if (!$this->ucc()) {
            return response()->json(['status' => false, 'message' => 'Akses ditolak.']);
        }

        $validator = $this->validator($request);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()]);
        }

        $record = $this->buildRecord($request);
        $record['uuid'] = $this->genUUID();
        $record['created_at'] = now();
        $record['updated_at'] = now();

        DB::table('rencana_kegiatan')->insert($record);

        return response()->json(['status' => true, 'message' => 'Rencana belanja berhasil ditambahkan.']);
    }

    public function submit_update(Request $request)
    {
        if (!$this->ucu()) {
            return response()->json(['status' => false, 'message' => 'Akses ditolak.']);
        }

        $validator = $this->validator($request, true);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()]);
        }

        $cek = DB::table('rencana_kegiatan')->where('uuid', $request->uuid)->first();
        if (!$cek) {
            return response()->json(['status' => false, 'message' => 'Data tidak ditemukan.']);
        }

        $record = $this->buildRecord($request);
        $record['updated_at'] = now();

        DB::table('rencana_kegiatan')->where('uuid', $request->uuid)->update($record);

        return response()->json(['status' => true, 'message' => 'Rencana belanja berhasil diperbarui.']);
    }

    public function submit_delete(Request $request)
    {
        if (!$this->ucd()) {
            return response()->json(['status' => false, 'message' => 'Akses ditolak.']);
        }

        DB::table('rencana_kegiatan')->where('uuid', $request->uuid)->delete();

        return response()->json(['status' => true, 'message' => 'Rencana belanja berhasil dihapus.']);
    }

    private function validator(Request $request, $isUpdate = false)
    {
        $rules = [
            'id_dana_sisa' => 'required',
            'uraian_kegiatan' => 'required|max:255',
            'jumlah_1' => 'nullable|numeric|min:0',
            'jumlah_2' => 'nullable|numeric|min:0',
            'jumlah_3' => 'nullable|numeric|min:0',
            'jumlah_4' => 'nullable|numeric|min:0',
            'vol' => 'nullable|numeric|min:0',
            'harga_satuan' => 'required|numeric|min:0',
        ];

        if ($isUpdate) {
            $rules['uuid'] = 'required';
        }

        return Validator::make($request->all(), $rules, [
            'id_dana_sisa.required' => 'Sumber dana harus dipilih.',
            'uraian_kegiatan.required' => 'Uraian kegiatan harus diisi.',
            'harga_satuan.required' => 'Harga satuan harus diisi.',
        ]);
    }

    private function buildRecord(Request $request)
    {
        $jumlah1 = (int) $request->jumlah_1;
        $jumlah2 = (int) $request->jumlah_2;
        $jumlah3 = (int) $request->jumlah_3;
        $jumlah4 = (int) $request->jumlah_4;

        $vol = (int) $request->vol;
        if ($vol <= 0) {
            $faktor = [$jumlah1, $jumlah2, $jumlah3, $jumlah4];
            $vol = 1;
            $adaFaktor = false;
            foreach ($faktor as $nilai) {
                if ($nilai > 0) {
                    $vol *= $nilai;
                    $adaFaktor = true;
                }
            }
            $vol = $adaFaktor ? $vol : 0;
        }

        $hargaSatuan = (int) $request->harga_satuan;
        $total = $vol * $hargaSatuan;

        return [
            'id_dana_sisa' => $request->id_dana_sisa,
            'uraian_kegiatan' => $request->uraian_kegiatan,
            'jumlah_1' => $jumlah1,
            'satuan_1' => $request->satuan_1,
            'kali_1' => 'x',
            'jumlah_2' => $jumlah2,
            'satuan_2' => $request->satuan_2,
            'kali_2' => 'x',
            'jumlah_3' => $jumlah3,
            'satuan_3' => $request->satuan_3,
            'kali_3' => 'x',
            'jumlah_4' => $jumlah4,
            'satuan_4' => $request->satuan_4,
            'vol' => $vol,
            'sat' => $request->sat,
            'harga_satuan' => $hargaSatuan,
            'total' => $total,
        ];
    }
}

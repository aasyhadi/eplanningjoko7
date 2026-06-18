<?php

namespace App\Http\Middleware;

use Closure;
use Auth;
use DB;
use Session;

class AuthMenu
{
    /**
     * Middleware otorisasi menu.
     *
     * Perbaikan Sprint Route Hardening:
     * - Mendukung URL 1 segmen dan bertingkat, contoh:
     *   penugasan-staf/aktif, arsip/penugasan-staf, laporan/penugasan-staf.
     * - Tetap kompatibel dengan data menu lama yang hanya berisi segmen pertama.
     * - Menggunakan query builder agar lebih aman dari error quoting/injection.
     */
    public function handle($request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->guest('/home');
        }

        $path = trim($request->segment(1), '/');
        $fullPath = trim($request->path(), '/');

        if ($path == 'beranda' || $path == '' || $path == 'user-guide' || $path == 'akun-saya') {
            return $next($request);
        }

        // Route operasional/detail berikut mengikuti hak akses menu induknya.
        $fallbackPath = $path;
        if ($path == 'penugasan-staf') {
            $fallbackPath = 'penugasan-staf/aktif';
        }

        $allowedUrls = array_values(array_unique(array_filter(array(
            $path,
            $fullPath,
            $fallbackPath,
            $path == 'arsip' ? 'arsip/penugasan-staf' : null,
            $path == 'laporan' ? 'laporan/penugasan-staf' : null,
        ))));

        $id_user = Auth::user()->id;

        $cek_menu = DB::table('menu as a')
            ->join('role_menu as b', 'a.id_menu', '=', 'b.id_menu')
            ->join('user_role as c', 'b.id_role', '=', 'c.id_role')
            ->where('c.id_user', $id_user)
            ->whereIn('a.url', $allowedUrls)
            ->selectRaw('count(a.id_menu) as akses, sum(b.ucc) as a_create, sum(b.ucu) as a_update, sum(b.ucd) as a_delete')
            ->first();

        if (!$cek_menu || (int) $cek_menu->akses <= 0) {
            return redirect()->guest('/');
        }

        $crud_akses = array(
            'update' => $cek_menu->a_update,
            'create' => $cek_menu->a_create,
            'delete' => $cek_menu->a_delete,
        );

        Session::put('uxa894-'.$path, json_encode($crud_akses));
        Session::put('uxa894-'.$fullPath, json_encode($crud_akses));

        return $next($request);
    }
}

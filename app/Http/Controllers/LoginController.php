<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\Encryption\DecryptException;
use App\Services\AuditLogService;

class LoginController extends Controller
{
    public function page_login()
    {
        return view('login');
    }

    public function forgot_password()
    {
        return view('auth.forgot-password');
    }

    public function submit_forgot_password(Request $r)
    {
        $identity = trim($r->identity);
        if ($identity == '') {
            return redirect('lupa-password')->with('error', 'Username atau email wajib diisi.');
        }

        $user = DB::table('users')
            ->where('username', $identity)
            ->orWhere('email', $identity)
            ->first();

        if (!$user) {
            return redirect('lupa-password')->with('error', 'Akun tidak ditemukan. Hubungi administrator jika data belum tersedia.');
        }

        DB::table('users')->where('id', $user->id)->update(array(
            'password' => Hash::make('123456'),
            'updated_at' => date('Y-m-d H:i:s')
        ));

        AuditLogService::log('Reset password lupa password', 'Akun', 'Reset password untuk username/email: '.$identity);
        return redirect('login')->with('success', 'Password berhasil direset menjadi 123456. Silakan login lalu ganti password.');
    }

    public function ganti_password()
    {
        $pagetitle = "Ganti Password";
        $smalltitle = "";
        return view('setting.ganti-password', compact('pagetitle','smalltitle'));
    }

    public function submit_update_password(Request $r)
    {
        $password1 = $r->password1;
        $password2 = $r->password2;
        $password3 = $r->password3;

        $user = Auth::user();
        if (Hash::check($password1, $user->password)) {
            if ($password2 == $password3) {
                if (strlen($password2) >= 5) {
                    DB::table('users')->where('id', $user->id)->update(array(
                        'password' => Hash::make($password2),
                        'updated_at' => date('Y-m-d H:i:s')
                    ));
                    AuditLogService::log('Mengubah password sendiri', 'Akun', 'User mengganti password');
                    Session::flash('success', 'Password berhasil diubah.');
                } else {
                    Session::flash('error', 'Password minimal 5 karakter.');
                }
            } else {
                Session::flash('error', 'Konfirmasi password baru tidak sama.');
            }
        } else {
            Session::flash('error', 'Password lama salah.');
        }

        return redirect('ganti-password');
    }

    public function submit_login(Request $r)
    {
        $username = trim($r->username);
        $password = $r->password;

        if (Auth::attempt(array('username' => $username, 'password' => $password))) {
            $userLogin = Auth::user();
            $userRow = DB::table('users')->where('id', $userLogin->id)->first();
            if ($userRow && isset($userRow->status_akun) && (int) $userRow->status_akun !== 1) {
                Auth::logout();
                Session::flush();
                return redirect('login')->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin.');
            }
            if ($this->columnExists('users', 'last_login_at')) {
                DB::table('users')->where('id', $userLogin->id)->update(array('last_login_at' => date('Y-m-d H:i:s')));
            }
            AuditLogService::log('Login', 'Autentikasi', 'Login berhasil');
            $this->generate_user_menu();
            return redirect()->intended('');
        }

        return redirect('login')->with('error', 'Username dan password tidak sesuai.');
    }

    public function generate_user_menu()
    {
        $id_user = Auth::user()->id;
        $menu_user = array();

        $menu_induk = DB::select("select d.*
            from user_role as a, role_menu as b, menu as c, menu as d
            where a.id_role = b.id_role and c.id_menu = b.id_menu and c.id_menu_induk = d.id_menu
            and a.id_user = ?
            group by d.id_menu, d.nama_menu, d.url, d.id_menu_induk, d.urutan, d.icon, d.uuid
            order by d.urutan", array($id_user));

        foreach ($menu_induk as $mni) {
            $menu_user[$mni->id_menu]['id_menu'] = $mni->id_menu;
            $menu_user[$mni->id_menu]['url'] = $mni->url;
            $menu_user[$mni->id_menu]['icon'] = $mni->icon;
            $menu_user[$mni->id_menu]['nama_menu'] = $mni->nama_menu;

            $menu_anak = DB::select("select c.nama_menu, c.id_menu, c.url, c.urutan, c.id_menu_induk
                from user_role as a, role_menu as b, menu as c, menu as d
                where a.id_role = b.id_role and c.id_menu = b.id_menu and c.id_menu_induk = d.id_menu
                and a.id_user = ? and c.id_menu_induk = ?
                group by c.nama_menu, c.id_menu, c.url, c.urutan, c.id_menu_induk
                order by c.id_menu_induk, c.urutan", array($id_user, $mni->id_menu));

            $temp_anak = array();
            foreach ($menu_anak as $mna) {
                $temp_anak[] = array('id_menu'=>$mna->id_menu, 'url'=>$mna->url, 'nama_menu'=>$mna->nama_menu);
            }
            $menu_user[$mni->id_menu]['child'] = $temp_anak;
        }

        Session::put('menu7890_2386', json_encode($menu_user));
    }

    public function logout()
    {
        AuditLogService::log('Logout', 'Autentikasi', 'Keluar dari aplikasi');
        Auth::logout();
        Session::flush();
        setcookie('buker_cookie', '', time() + 1, '/');
        return redirect('/');
    }

    public function profile_user()
    {
        $pagetitle = 'Profil';
        $smalltitle = 'Kelola data profil, nomor HP, dan foto akun';
        $profile = DB::table('users')
            ->where('id', Auth::user()->id)
            ->first();

        return view('setting.profile', compact('pagetitle','smalltitle','profile'));
    }

    public function submit_update_profile(Request $r)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect('login');
        }

        $validator = Validator::make($r->all(), array(
            'nama_pengguna' => 'required|max:100',
            'email' => 'required|email|max:100',
            'no_hp' => 'nullable|max:30',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ));

        if ($validator->fails()) {
            return redirect('profile')->with('error', $validator->errors()->first())->withInput();
        }

        $update = array(
            'nama_pengguna' => $r->nama_pengguna,
            'email' => $r->email,
            'no_hp' => $r->no_hp ? $r->no_hp : '-',
            'updated_at' => date('Y-m-d H:i:s')
        );

        if ($r->hasFile('avatar')) {
            $old = DB::table('users')->where('id', $user->id)->value('avatar');
            if ($old && strpos($old, 'profile/') === 0) {
                Storage::disk('public')->delete($old);
            }
            $update['avatar'] = $r->file('avatar')->store('profile', 'public');
        }

        DB::table('users')->where('id', $user->id)->update($update);

        return redirect('profile')->with('success', 'Profil berhasil diperbarui. Perubahan data akun Anda sudah tersimpan.');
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

}

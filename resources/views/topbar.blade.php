<?php
    $user = Auth::user();
    $roleIds = array();
    $roleNames = array();
    $pegawaiLogin = null;

    $tableExists = function($table){
        try {
            return DB::table('INFORMATION_SCHEMA.TABLES')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $table)->count() > 0;
        } catch (Exception $e) { return false; }
    };
    $columnExists = function($table, $column){
        try {
            return DB::table('INFORMATION_SCHEMA.COLUMNS')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $table)
                ->where('COLUMN_NAME', $column)->count() > 0;
        } catch (Exception $e) { return false; }
    };

    if ($user) {
        $roleIds = DB::table('user_role')->where('id_user', $user->id)->pluck('id_role')->toArray();
        $roleNames = DB::table('user_role as ur')
            ->join('role as r', 'r.id_role', '=', 'ur.id_role')
            ->where('ur.id_user', $user->id)
            ->pluck('r.nama_role')->toArray();

        $pegawaiQuery = DB::table('pegawai');
        if ($columnExists('pegawai', 'id_user')) {
            $pegawaiLogin = (clone $pegawaiQuery)->where('id_user', $user->id)->first();
        }
        if (!$pegawaiLogin) {
            $pegawaiLogin = DB::table('pegawai')
                ->where(function($q) use ($user){
                    $q->where('email', $user->email)
                      ->orWhere('email', $user->username)
                      ->orWhere('nama', $user->nama_pengguna);
                })
                ->first();
        }
    }

    $isSuperAdmin = in_array(1, $roleIds) || in_array('Super Admin', $roleNames);
    $isAdministrator = in_array(2, $roleIds) || in_array('Administrator', $roleNames);
    $isPengguna = !$isSuperAdmin && !$isAdministrator && (in_array(3, $roleIds) || in_array('Pengguna', $roleNames));

    $notifikasiNavbar = collect();
    $totalNotif = 0;
    if ($user && $tableExists('notifikasi')) {
        $notifQuery = DB::table('notifikasi as n')
            ->leftJoin('penugasan as p', 'p.id', '=', 'n.id_penugasan')
            ->select('n.*', 'p.uuid as penugasan_uuid', 'p.nomor_surat')
            ->where('n.dibaca', 0);

        if ($isSuperAdmin) {
            // Super Admin hanya monitoring dashboard. Notifikasi operasional delegasi/verifikasi tidak diarahkan ke role ini.
            $notifQuery->where('n.id_user', $user->id);
        } elseif ($isAdministrator) {
            $notifQuery->where(function($q) use ($user, $columnExists){
                $q->where('n.id_user', $user->id);
                if ($columnExists('notifikasi', 'id_role')) {
                    $q->orWhere(function($sub) use ($user, $columnExists){
                        $sub->where('n.id_role', 2);
                        if ($columnExists('penugasan', 'created_by')) {
                            $sub->where('p.created_by', $user->id);
                        }
                    });
                } elseif ($columnExists('penugasan', 'created_by')) {
                    $q->orWhere('p.created_by', $user->id);
                }
            });
        } elseif ($pegawaiLogin) {
            $notifQuery->where(function($q) use ($user, $pegawaiLogin, $columnExists){
                $q->where('n.id_user', $user->id);
                if ($columnExists('notifikasi', 'id_pegawai')) {
                    $q->orWhere('n.id_pegawai', $pegawaiLogin->id);
                }
                if ($columnExists('notifikasi', 'id_role')) {
                    $q->orWhere(function($sub) use ($pegawaiLogin, $columnExists){
                        $sub->where('n.id_role', 3);
                        if ($columnExists('notifikasi', 'id_pegawai')) {
                            $sub->where('n.id_pegawai', $pegawaiLogin->id);
                        }
                    });
                }
            });
        } else {
            $notifQuery->where('n.id_user', $user->id);
        }

        $totalNotif = (clone $notifQuery)->count();
        $notifikasiNavbar = $notifQuery->orderBy('n.id', 'desc')->limit(5)->get();
    }

    $avatar = $user && isset($user->avatar) && $user->avatar ? $user->avatar : 'avatar.jpg';
    $avatarUrl = (strpos($avatar, 'profile/') === 0) ? asset('storage/'.$avatar) : asset('app/img/avatars/'.$avatar);
?>

<li class="nav-item dropdown topbar-notification">
    <a class="nav-icon dropdown-toggle" href="#" id="notificationsDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
        <div class="position-relative">
            <i class="align-middle" data-feather="bell"></i>
            @if($totalNotif > 0)
                <span class="indicator">{{ $totalNotif > 9 ? '9+' : $totalNotif }}</span>
            @endif
        </div>
    </a>
    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end py-0 notification-menu" aria-labelledby="notificationsDropdown">
        <div class="notification-header">
            <div>
                <strong>Notifikasi</strong>
                <small>{{ $totalNotif }} belum dibaca</small>
            </div>
            <a href="{{ url('notifikasi') }}">Lihat Semua</a>
        </div>
        <div class="list-group list-group-flush">
            @forelse($notifikasiNavbar as $notif)
                <a href="{{ url('notifikasi/read/'.$notif->id) }}" class="list-group-item notification-item">
                    <span class="notification-icon bg-blue"><i class="las la-bell"></i></span>
                    <span>
                        <strong>{{ $notif->judul }}</strong>
                        <small>{{ $notif->isi }}</small>
                    </span>
                </a>
            @empty
                <div class="list-group-item notification-item text-muted">
                    <span class="notification-icon bg-green"><i class="las la-check"></i></span>
                    <span>
                        <strong>Tidak ada notifikasi baru</strong>
                        <small>Semua notifikasi sudah dibaca.</small>
                    </span>
                </div>
            @endforelse
        </div>
        <div class="notification-footer">
            <a href="{{ url('notifikasi') }}">Buka halaman notifikasi</a>
        </div>
    </div>
</li>

<li class="nav-item dropdown">
    <a class="nav-icon dropdown-toggle d-inline-block d-sm-none" href="#" data-bs-toggle="dropdown">
        <i class="align-middle" data-feather="settings"></i>
    </a>
    <a class="nav-link dropdown-toggle d-none d-sm-inline-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
        <img src="{{ $avatarUrl }}" class="avatar img-fluid rounded-circle" alt="Nama Pengguna" />
        <span class="text-dark fw-semibold">{{ $user ? $user->nama_pengguna : 'Admin' }}</span>
    </a>
    <div class="dropdown-menu dropdown-menu-end user-menu-soft">
        <a class="dropdown-item" href="{{url('/profile')}}"><i class="align-middle me-1" data-feather="user"></i> Profil</a>
        <a class="dropdown-item" href="{{url('/ganti-password')}}"><i class="align-middle me-1" data-feather="lock"></i> Ganti Password</a>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item text-danger" href="{{url('logout')}}"><i class="align-middle me-1" data-feather="log-out"></i> Keluar</a>
    </div>
</li>

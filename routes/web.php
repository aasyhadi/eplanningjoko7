<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/passwd', function () {
    return Hash::make('123456');
});

Route::get('/login','LoginController@page_login');
Route::post('/submit-login','LoginController@submit_login');
Route::get('/lupa-password','LoginController@forgot_password');
Route::post('/lupa-password','LoginController@submit_forgot_password');
Route::get('/logout','LoginController@logout');
Route::get('/ganti-password','LoginController@ganti_password');
Route::post('/update-password','LoginController@submit_update_password');
Route::get('/profile','LoginController@profile_user');
Route::post('/profile/update','LoginController@submit_update_profile');

Route::get('/uuid', function () {
	list($usec, $sec) = explode(" ", microtime());
    $time = ((float)$usec + (float)$sec);
    $time = str_replace(".", "-", $time);
    $panjang = strlen($time);
    $sisa = substr($time, -1*($panjang-5));
    return Uuid::generate(3,rand(10,99).rand(0,9).substr($time, 0,5).'-'.rand(0,9).rand(0,9)."-".$sisa,Uuid::NS_DNS);
});


Route::group(["middleware"=>['auth.login','auth.menu']], function(){
	Route::get('/', 'HomeController@index');

	//setting-menu
	Route::group(['prefix'=>'setting-menu'], function(){
		Route::get('/', 'SettingMenuController@index');
		Route::get('/dt', 'SettingMenuController@datatable');
		Route::get('/get-data/{uuid}', 'SettingMenuController@get_data');
		Route::post('/insert', 'SettingMenuController@submit_insert');
		Route::post('/update', 'SettingMenuController@submit_update');
		Route::post('/delete', 'SettingMenuController@submit_delete');
	});

	//setting-role
	Route::group(['prefix'=>'setting-role'], function(){
		Route::get('/', 'SettingRoleController@index');
		Route::get('/dt-role', 'SettingRoleController@datatable_role');
		Route::get('/dt-menu/{id_role}', 'SettingRoleController@datatable_menu');//menu per role
		Route::get('/menu/{uuid}', 'SettingRoleController@menu_role');//tampilkan menu by role
		Route::get('/get-role/{uuid}', 'SettingRoleController@get_data_role');
		Route::get('/get-menu/{uuid}', 'SettingRoleController@get_data_menu');
		Route::post('/insert-role', 'SettingRoleController@submit_insert_role');
		Route::post('/update-role', 'SettingRoleController@submit_update_role');
		Route::post('/delete-role', 'SettingRoleController@submit_delete_role');
		Route::post('/insert-menu', 'SettingRoleController@submit_insert_menu');
		Route::post('/update-menu', 'SettingRoleController@submit_update_menu');
		Route::post('/delete-menu', 'SettingRoleController@submit_delete_menu');
	});

	//Menu baru
	Route::group(['prefix'=>'menu-baru'], function(){
		Route::get('/', 'SettingRoleController@index');
		Route::get('/dt-role', 'SettingRoleController@datatable_role');
		Route::get('/dt-menu/{id_role}', 'SettingRoleController@datatable_menu');//menu per role
		Route::get('/menu/{uuid}', 'SettingRoleController@menu_role');//tampilkan menu by role
		Route::get('/get-role/{uuid}', 'SettingRoleController@get_data_role');
		Route::get('/get-menu/{uuid}', 'SettingRoleController@get_data_menu');
		Route::post('/insert-role', 'SettingRoleController@submit_insert_role');
		Route::post('/update-role', 'SettingRoleController@submit_update_role');
		Route::post('/delete-role', 'SettingRoleController@submit_delete_role');
		Route::post('/insert-menu', 'SettingRoleController@submit_insert_menu');
		Route::post('/update-menu', 'SettingRoleController@submit_update_menu');
		Route::post('/delete-menu', 'SettingRoleController@submit_delete_menu');
	});

    //master-pegawai
	Route::group(['prefix'=>'master-pegawai'], function(){
		Route::get('/', 'MasterPegawaiController@index');
		Route::get('/dt', 'MasterPegawaiController@datatable');
		Route::get('/get-data/{uuid}', 'MasterPegawaiController@get_data');
		Route::post('/insert', 'MasterPegawaiController@submit_insert');
		Route::post('/update', 'MasterPegawaiController@submit_update');
		Route::post('/delete', 'MasterPegawaiController@submit_delete');
		Route::post('/reset-password', 'MasterPegawaiController@reset_password');
		Route::get('/kelola-akun/{uuid}', 'MasterPegawaiController@kelola_akun');
		Route::post('/simpan-akun', 'MasterPegawaiController@simpan_akun');
		Route::post('/toggle-akun', 'MasterPegawaiController@toggle_akun');
	});









    //lisensi-sistem - konfigurasi lisensi aplikasi client khusus Super Admin
    Route::group(['prefix'=>'lisensi-sistem'], function(){
        Route::get('/', 'LisensiSistemController@index');
        Route::post('/simpan', 'LisensiSistemController@simpan');
        Route::post('/validasi', 'LisensiSistemController@validasi');
        Route::post('/reset-local', 'LisensiSistemController@resetLocal');
    });

    //api-wa - setting API WhatsApp terpusat khusus Super Admin
    Route::group(['prefix'=>'api-wa'], function(){
        Route::get('/', 'ApiWaController@index');
        Route::post('/simpan', 'ApiWaController@simpan');
        Route::post('/test', 'ApiWaController@test');
    });

    //whatsapp-log - monitoring kirim WA khusus Super Admin
    Route::group(['prefix'=>'whatsapp-log'], function(){
        Route::get('/', 'WhatsappLogController@index');
    });

    //backup-berkas - khusus Super Admin
    Route::group(['prefix'=>'backup-berkas'], function(){
        Route::get('/', 'BackupBerkasController@index');
        Route::post('/proses', 'BackupBerkasController@proses');
        Route::get('/download/{id}', 'BackupBerkasController@download');
    });



    //backup-database - khusus Super Admin
    Route::group(['prefix'=>'backup-database'], function(){
        Route::get('/', 'BackupDatabaseController@index');
        Route::post('/proses', 'BackupDatabaseController@proses');
        Route::get('/download/{id}', 'BackupDatabaseController@download');
    });

    //backup-lengkap - khusus Super Admin
    Route::group(['prefix'=>'backup-lengkap'], function(){
        Route::get('/', 'BackupLengkapController@index');
        Route::post('/proses', 'BackupLengkapController@proses');
        Route::post('/pengaturan', 'BackupLengkapController@simpanPengaturan');
        Route::get('/download/{id}', 'BackupLengkapController@download');
        Route::delete('/hapus/{id}', 'BackupLengkapController@hapus');
        Route::post('/hapus-terpilih', 'BackupLengkapController@hapusTerpilih');
        Route::post('/hapus-lama', 'BackupLengkapController@hapusLama');
    });

    //backup-log - khusus Super Admin
    Route::group(['prefix'=>'backup-log'], function(){
        Route::get('/', 'BackupLogController@index');
        Route::get('/download/{id}', 'BackupLogController@download');
    });

    //health-check - khusus Super Admin
    Route::get('/health-check', 'HealthCheckController@index');

    //notifikasi
    Route::group(['prefix'=>'notifikasi'], function(){
        Route::get('/', 'NotificationController@index');
        Route::get('/read/{id}', 'NotificationController@read');
    });

    //arsip - modul arsip terpisah dari penugasan aktif
    Route::group(['prefix'=>'arsip'], function(){
        Route::get('/', function(){ return redirect('arsip/penugasan-staf'); })->name('arsip.index');
        Route::get('/penugasan-staf', 'PenugasanStafController@arsipPenugasanStaf')->name('arsip.penugasan-staf');
    });

    //laporan - tersedia untuk semua role sesuai scope data masing-masing
    Route::group(['prefix'=>'laporan'], function(){
        Route::get('/', 'LaporanController@index')->name('laporan.index');
        Route::get('/penugasan-staf', 'LaporanController@penugasanStaf')->name('laporan.penugasan-staf');
        Route::get('/penugasan-staf/cetak', 'LaporanController@cetakPenugasanStaf')->name('laporan.penugasan-staf.cetak');
    });

    //penugasan-staf
	Route::group(['prefix'=>'penugasan-staf'], function(){
		Route::get('/', function(){ return redirect('penugasan-staf/aktif'); })->name('penugasan-staf.index');
        Route::get('/aktif', 'PenugasanStafController@aktif')->name('penugasan-staf.aktif');
        Route::get('/arsip', function(){ return redirect('arsip/penugasan-staf'); })->name('penugasan-staf.arsip-redirect');
		Route::get('/dt', 'PenugasanStafController@datatable')->name('penugasan-staf.dt');
        Route::get('/create', 'PenugasanStafController@create')->name('penugasan-staf.create');
		Route::get('/get-data/{uuid}', 'PenugasanStafController@get_data')->name('penugasan-staf.get-data');
		Route::post('/insert', 'PenugasanStafController@submit_insert')->name('penugasan-staf.insert');
		Route::post('/update', 'PenugasanStafController@submit_update')->name('penugasan-staf.update');
        Route::post('/update-delegasi', 'PenugasanStafController@submit_updatedelegasi')->name('penugasan-staf.update-delegasi');
		Route::post('/delete', 'PenugasanStafController@submit_delete')->name('penugasan-staf.delete');
        Route::post('/upload-hasil/{uuid}', 'PenugasanStafController@upload_hasil')->name('penugasan-staf.upload-hasil');
        Route::post('/verifikasi/{uuid}', 'PenugasanStafController@verifikasi_hasil')->name('penugasan-staf.verifikasi');
        Route::get('/view/{uuid}', 'PenugasanStafController@view')->name('penugasan-staf.view');
	});

    //rencana-belanja
	Route::group(['prefix'=>'rencana-belanja'], function(){
		Route::get('/', 'RencanaBelanjaController@index');
		Route::get('/dt', 'RencanaBelanjaController@datatable');
		Route::get('/get-data/{uuid}', 'RencanaBelanjaController@get_data');
		Route::post('/insert', 'RencanaBelanjaController@submit_insert');
		Route::post('/update', 'RencanaBelanjaController@submit_update');
		Route::post('/delete', 'RencanaBelanjaController@submit_delete');
	});



});

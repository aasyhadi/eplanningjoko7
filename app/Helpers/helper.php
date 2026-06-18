<?php
//fungsi Loading file helper
function loadHelper($str){
	$c=explode(",",$str);
	if($c){
		foreach($c as $v){
			$file= __DIR__ . "/../Helpers/$v".".php";
			if(file_exists($file)) {
				require_once $file;
			}
		}
	}
}

function loadClass($str){
	$c=explode(",",$str);
	if($c){
		foreach($c as $v){
			$file= __DIR__ . "/../Library/$v".".php";
			if(file_exists($file)) {
				require_once $file;
			}
		}
	}
}





if (! function_exists('tanggal_indonesia')) {
    function tanggal_indonesia($tanggal, $withZero = false)
    {
        if (!$tanggal || $tanggal == '0000-00-00' || $tanggal == '0000-00-00 00:00:00') return '-';
        $timestamp = strtotime($tanggal);
        if (!$timestamp) return '-';
        $bulan = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        $hari = $withZero ? date('d', $timestamp) : (int) date('d', $timestamp);
        return $hari.' '.$bulan[(int) date('m', $timestamp)].' '.date('Y', $timestamp);
    }
}

if (! function_exists('tanggal_indonesia_lengkap')) {
    function tanggal_indonesia_lengkap($tanggal)
    {
        if (!$tanggal || $tanggal == '0000-00-00' || $tanggal == '0000-00-00 00:00:00') return '-';
        $timestamp = strtotime($tanggal);
        if (!$timestamp) return '-';
        $hari = array('Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu');
        return $hari[(int) date('w', $timestamp)].', '.tanggal_indonesia($tanggal, true);
    }
}

if (! function_exists('tanggal_jam_indonesia')) {
    function tanggal_jam_indonesia($tanggal)
    {
        if (!$tanggal || $tanggal == '0000-00-00' || $tanggal == '0000-00-00 00:00:00') return '-';
        $timestamp = strtotime($tanggal);
        if (!$timestamp) return '-';
        return tanggal_indonesia($tanggal, true).' '.date('H:i', $timestamp).' WIB';
    }
}

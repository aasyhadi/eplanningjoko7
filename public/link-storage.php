<?php

$target = realpath(__DIR__ . '/../storage/app/public');
$link = __DIR__ . '/storage';

if (!$target || !is_dir($target)) {
    exit('Folder target tidak ditemukan.');
}

if (is_link($link)) {
    exit('Symbolic link sudah ada.');
}

if (file_exists($link)) {
    exit('Path public/storage sudah ada dan bukan symbolic link.');
}

if (symlink($target, $link)) {
    echo 'Symbolic link berhasil dibuat.';
} else {
    echo 'Symbolic link gagal dibuat. Pastikan fungsi symlink aktif.';
}

# ePlanningJoko6

## Sistem Penugasan Staf dan Monitoring SPJ

ePlanningJoko6 adalah aplikasi berbasis web yang digunakan untuk mengelola penugasan staf, monitoring pelaksanaan tugas, pengelolaan dokumen hasil penugasan, monitoring SPJ, serta pelaporan kinerja secara terintegrasi.

Aplikasi dirancang untuk kebutuhan instansi pemerintah, BLUD, perguruan tinggi, dan organisasi yang memerlukan sistem monitoring pekerjaan yang transparan, terdokumentasi, dan mudah diaudit.

---

# Tujuan Aplikasi

Aplikasi ini dibuat untuk:

* Mengelola penugasan staf secara digital
* Memonitor progres pekerjaan
* Mengelola dokumen hasil penugasan
* Mengelola monitoring SPJ
* Mempermudah pelaporan pimpinan
* Menyediakan audit trail aktivitas pengguna
* Mengurangi penggunaan dokumen manual
* Mendukung tata kelola pemerintahan yang akuntabel

---

# Fitur Utama

## Dashboard

Menampilkan ringkasan:

* Total Penugasan
* Penugasan Berjalan
* Penugasan Selesai
* Penugasan Ditolak
* Monitoring SPJ
* Statistik Pengguna

---

## Penugasan Staf

Fitur:

* Tambah Penugasan
* Edit Penugasan
* Delegasi Penugasan
* Monitoring Status
* Lampiran Dokumen
* Riwayat Aktivitas

Status:

* Draft
* Ditugaskan
* Dikerjakan
* Diverifikasi
* Selesai
* Ditolak

---

## Hasil Penugasan

Pengguna dapat:

* Upload Hasil Penugasan
* Upload Dokumen Pendukung
* Menambahkan Link Berkas
* Menambahkan Catatan

Administrator dapat:

* Melakukan Verifikasi
* Memberikan Catatan Revisi
* Menyetujui Hasil

---

## Monitoring SPJ

Digunakan untuk:

* Monitoring SPJ Kegiatan
* Monitoring Dokumen Pendukung
* Monitoring Status Verifikasi
* Monitoring Kelengkapan Berkas

---

## Arsip Penugasan

Semua penugasan yang telah selesai akan dipindahkan ke modul arsip.

Fitur:

* Pencarian Arsip
* Filter Arsip
* Cetak Arsip
* Download Dokumen

---

## Manajemen Pengguna

Fitur:

* Kelola Akun
* Reset Password
* Aktivasi Akun
* Nonaktifkan Akun

---

## Role dan Hak Akses

Role bawaan:

* Super Admin
* Administrator
* Pimpinan
* Pengguna

Hak akses dapat disesuaikan melalui menu pengaturan.

---

## Notifikasi

Mendukung:

* Notifikasi Sistem
* Notifikasi WhatsApp
* Notifikasi Email (opsional)

---

## Audit Log

Mencatat seluruh aktivitas:

* Login
* Logout
* Tambah Data
* Ubah Data
* Hapus Data
* Verifikasi Data

---

## Backup Sistem

Fitur:

* Backup Database
* Backup Dokumen
* Backup Lengkap Sistem
* Restore Backup

---

## API WhatsApp

Digunakan untuk:

* Pengiriman Notifikasi
* Pengingat Tugas
* Pengingat SPJ

---

## Lisensi Sistem

Aplikasi dilengkapi modul lisensi untuk:

* Validasi Domain
* Validasi Localhost
* Validasi Machine Fingerprint
* Monitoring Aktivasi
* Sinkronisasi Lisensi

Jika lisensi berakhir maka aplikasi akan masuk ke mode Read Only.

---

# Teknologi

* PHP 7.4+
* Laravel 8
* MySQL
* Bootstrap
* jQuery
* DataTables
* SweetAlert2

---

# Persyaratan Sistem

## Server

* Apache / Nginx
* PHP 7.4 atau lebih tinggi
* MySQL 5.7+
* Composer

## Extension PHP

* OpenSSL
* PDO MySQL
* MBString
* JSON
* FileInfo

---

# Instalasi

## Clone Repository

```bash
git clone https://repository-url.git
```

## Install Dependency

```bash
composer install
```

## Konfigurasi Environment

```bash
cp .env.example .env
```

## Generate Application Key

```bash
php artisan key:generate
```

## Migrasi Database

```bash
php artisan migrate
```

## Jalankan Seeder

```bash
php artisan db:seed
```

## Jalankan Aplikasi

```bash
php artisan serve
```

---

# Struktur Role

| Role          | Fungsi                     |
| ------------- | -------------------------- |
| Super Admin   | Pengaturan Sistem          |
| Administrator | Kelola Penugasan           |
| Pimpinan      | Monitoring dan Persetujuan |
| Pengguna      | Pelaksanaan Tugas          |

---

# Roadmap

## Versi 6

* Dashboard Eksekutif
* Monitoring SPJ
* Arsip Penugasan
* WhatsApp Gateway
* Lisensi Sistem

## Versi 7

* Mobile Friendly
* QR Code Dokumen
* Tanda Tangan Elektronik
* Integrasi SSO
* Integrasi SATUSEHAT / API Eksternal

---

# Copyright

ePlanningJoko6

Sistem Penugasan Staf dan Monitoring SPJ

Copyright © 2026
All Rights Reserved.

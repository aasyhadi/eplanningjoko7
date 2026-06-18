-- PATCH SPRINT 1A: Modul Arsip Penugasan Staf
-- Tujuan:
-- 1. Penugasan Aktif tetap berada pada modul PENUGASAN dengan URL: penugasan-staf/aktif
-- 2. Arsip Penugasan Staf dipindahkan ke modul ARSIP dengan URL: arsip/penugasan-staf
-- 3. Route lama penugasan-staf/arsip tetap disediakan sebagai redirect agar link lama tidak rusak.
--
-- Catatan penting:
-- Struktur tabel menu pada aplikasi ini memakai tabel `menu` dan role access pada tabel `role_menu`.
-- Karena ID menu dan ID role bisa berbeda di setiap instalasi, SQL di bawah bersifat panduan aman.

-- A. Pastikan menu induk ARSIP tersedia.
-- Sesuaikan urutan jika diperlukan.
-- INSERT INTO menu (id_menu_induk, nama_menu, url, urutan, icon, uuid)
-- SELECT 0, 'ARSIP', '#', 50, 'archive', UUID()
-- WHERE NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu = 'ARSIP' AND id_menu_induk = 0);

-- B. Ubah menu Penugasan Staf lama menjadi Penugasan Aktif.
-- UPDATE menu
-- SET nama_menu = 'Penugasan Aktif', url = 'penugasan-staf/aktif'
-- WHERE url IN ('penugasan-staf', 'penugasan-staf/', 'penugasan-staf/aktif');

-- C. Tambahkan submenu Arsip Penugasan Staf di bawah induk ARSIP.
-- INSERT INTO menu (id_menu_induk, nama_menu, url, urutan, icon, uuid)
-- SELECT mi.id_menu, 'Arsip Penugasan Staf', 'arsip/penugasan-staf', 1, 'archive', UUID()
-- FROM menu mi
-- WHERE mi.nama_menu = 'ARSIP'
--   AND mi.id_menu_induk = 0
--   AND NOT EXISTS (SELECT 1 FROM menu WHERE url = 'arsip/penugasan-staf');

-- D. Berikan akses role ke menu Arsip Penugasan Staf.
-- Jalankan sesuai role yang boleh melihat arsip.
-- Umumnya: Super Admin, Administrator, dan Pengguna.
--
-- Contoh jika tabel role bernama `role` dan memiliki kolom `nama_role`:
-- INSERT INTO role_menu (id_role, id_menu, a_create, a_update, a_delete, a_print)
-- SELECT r.id_role, m.id_menu, 0, 0, 0, 1
-- FROM role r
-- JOIN menu m ON m.url = 'arsip/penugasan-staf'
-- WHERE LOWER(r.nama_role) IN ('super admin', 'superadmin', 'administrator', 'pengguna')
--   AND NOT EXISTS (
--       SELECT 1 FROM role_menu rm WHERE rm.id_role = r.id_role AND rm.id_menu = m.id_menu
--   );

-- E. Setelah update menu/role, logout dan login kembali agar session menu diperbarui.

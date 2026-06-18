-- PATCH SPRINT 1: Menu Penugasan Aktif dan Arsip Penugasan
-- Jalankan hanya jika aplikasi memakai menu dari tabel setting_menu/menu database.
-- Sesuaikan nama tabel/kolom jika struktur menu di database berbeda.

-- Opsi cepat tanpa mengubah database menu:
-- 1. Akses Penugasan Aktif melalui /penugasan-staf/aktif
-- 2. Akses Arsip Penugasan melalui /penugasan-staf/arsip
-- 3. Route lama /penugasan-staf otomatis diarahkan sebagai Penugasan Aktif.

-- Contoh update menu lama agar mengarah ke Penugasan Aktif:
-- UPDATE setting_menu SET nama_menu = 'Penugasan Aktif', url = 'penugasan-staf/aktif'
-- WHERE url = 'penugasan-staf';

-- Contoh tambah submenu Arsip Penugasan jika tabel memakai struktur id_menu, parent_id, nama_menu, url, urutan, status:
-- INSERT INTO setting_menu (parent_id, nama_menu, url, urutan, status, created_at, updated_at)
-- SELECT parent_id, 'Arsip Penugasan', 'penugasan-staf/arsip', urutan + 1, status, NOW(), NOW()
-- FROM setting_menu
-- WHERE url IN ('penugasan-staf', 'penugasan-staf/aktif')
-- LIMIT 1;

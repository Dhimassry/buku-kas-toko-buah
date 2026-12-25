# Buku Kas Toko Buah — Santi Surya Abadi

Aplikasi web pembukuan harian ringan berbasis **PHP + MySQL** untuk mencatat arus kas toko buah, memantau hutang/piutang, melihat estimasi laba rugi, dan mengekspor laporan rapi ke **Microsoft Excel (`.xlsx`)**.

## Fitur Utama
- **Beranda (Dashboard):** Ringkasan Estimasi Laba/Rugi bulan ini, Total Uang Masuk & Keluar, grafik arus kas, pengingat jatuh tempo, dan Aksi Cepat.
- **Catat Transaksi:** Pencatatan cepat uang masuk & keluar dengan kategori zero-jargon, metode bayar (Tunai/Transfer/QRIS), dan riwayat hari ini.
- **Hutang & Piutang:** Pencatatan hutang agen, piutang pembeli, dan kasbon pegawai lengkap dengan cicilan, progress bar pelunasan, dan pengingat WhatsApp.
- **Laporan & Export Excel (`.xlsx`):** Rekap harian, mingguan, bulanan, dan semua data; ekspor langsung ke file Excel 5-sheet tanpa library eksternal, serta bagikan ringkasan ke WhatsApp.
- **Keamanan Login:** Halaman masuk dengan sesi terenkripsi (`password_hash`), proteksi CSRF, *rate limit*, fitur *Ingat Saya (30 hari)*, dan ganti akun/password langsung di dalam web.

## Cara Menjalankan di Lokal (XAMPP)
1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Import `database.sql` (dengan data contoh) atau `database_bersih.sql` (kosong siap pakai) melalui **phpMyAdmin**.
3. Pastikan konfigurasi database di `config.php` sesuai dengan MySQL lokal kamu.
4. Salin folder project ke `C:\xampp\htdocs\toko-buah` dan buka `http://localhost/toko-buah`.

## Akun Default Awal
- **Username:** `admin`
- **Password:** `santi123`

> Segera ubah username dan password melalui menu akun di pojok kanan atas setelah pertama kali login.

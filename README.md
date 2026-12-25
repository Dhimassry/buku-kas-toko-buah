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

## Docker deployment on a VPS

Use Docker Engine 28 or later with the Docker Compose plugin to keep the loopback port restricted to the host.

### CI and image publishing

The Dockerfile builds the application image with PHP 8.4 and Apache. It includes the PHP source, logo, Apache and PHP configuration, and the extensions needed for MySQL and Excel exports. Apache runs as `www-data` and listens on port `8080` inside the container.

Pull requests targeting `main` and pushes to `main` run the CI checks. The runner builds the image, checks PHP syntax and required extensions, then starts Compose and checks the login page against a temporary MySQL database. It creates a temporary environment file from `.env.example` with test passwords.

To publish a release, create and push a `vMAJOR.MINOR.PATCH` Git tag on the commit you want to release.

```sh
git tag -a v1.0.0 -m "Release v1.0.0"
git push origin v1.0.0
```

Pushing `v1.0.0` runs the same checks against the tagged commit. If they pass, the `publish` job pushes a multi-platform image for `linux/amd64` and `linux/arm64` to GHCR with the tags `v1.0.0`, `sha-<commit>`, and `latest`. The `latest` tag points to the most recently published release.

### Environment variables

Place `docker-compose.yaml`, `database_bersih.sql`, and `.env.example` in the same directory on the VPS. Create `.env` from the example and restrict access to it.

```sh
cp -n .env.example .env
chmod 600 .env
```

Set two different random passwords in `.env`. Hexadecimal passwords avoid escaping issues during initialization. Git ignores `.env`. When run from the project directory, Compose reads the variables from `.env` and stops if a required value is missing or empty.

| Variable | Purpose |
| --- | --- |
| `DB_HOST` | MySQL hostname on the Compose network. Keep `tokobuah-mysql` for this stack. |
| `MYSQL_DATABASE` | Database created by MySQL and passed to PHP as `DB_NAME`. |
| `MYSQL_USER` | Database account created by MySQL and passed to PHP as `DB_USER`. |
| `MYSQL_PASSWORD` | Password for that account, passed to PHP as `DB_PASSWORD`. |
| `MYSQL_ROOT_HOST` | MySQL root account host. Keep `localhost` to restrict root access to the MySQL container. |
| `MYSQL_ROOT_PASSWORD` | MySQL administrator password. Only the MySQL container receives it. |

The web login uses the application account in the `pengguna` table. For an existing deployment, copy any missing settings from `.env.example` into your `.env` and retain the database name, account, and passwords already in use. To rotate a database password, update the account in MySQL and set the matching value in `.env`.

### Ports, networking, and data

- `127.0.0.1:8585:8080` maps the VPS loopback port `8585` to port `8080` in `tokobuah-app`. This is the stack's only published host port.
- Both services use `tokobuah-network`. PHP connects to `tokobuah-mysql` on port `3306` over this network.
- `./data:/var/lib/mysql` stores the database files on the VPS. Compose mounts `database_bersih.sql` as a read-only configuration file. MySQL imports it when initializing an empty data directory. Recreating the container with the same directory reuses the existing database.
- The MySQL health check reads the `kategori_keuangan` table with the application database account. `depends_on` waits for MySQL to become healthy before starting the application. The application health check requests the logo from Apache. The CI login-page check exercises PHP and its database connection.

### Resource limits

| Service | CPU | RAM | Processes and threads |
| --- | ---: | ---: | ---: |
| `tokobuah-app` | 0.5 | 512 MiB | 32 |
| `tokobuah-mysql` | 1 | 768 MiB | 128 |

Both services rotate logs with a `10m` limit per file and retain up to three files. The application has a read-only root filesystem and a 64 MiB `/tmp` mount for sessions and temporary exports. MySQL data in `./data` uses space on the VPS filesystem.

### Starting and updating the stack

Compose pulls `ghcr.io/dhimassry/buku-kas-toko-buah:latest`. To pin a release, replace `:latest` in Compose with a published version tag such as `:v1.0.0`. If you publish from a fork, update the image name in Compose. For a private package, sign in to `ghcr.io` with an account that can read the package and a token with the `read:packages` scope.

```sh
docker compose config --quiet
docker compose pull
docker compose up -d --wait
```

`config --quiet` validates the configuration without printing passwords. `pull` fetches the images. `up -d --wait` applies the configuration and waits for both services to become healthy. To update just the application image, run `docker compose pull tokobuah-app`, then `docker compose up -d --wait`.

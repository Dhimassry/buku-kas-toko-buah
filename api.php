<?php
header('Content-Type: application/json');
require_once __DIR__ . '/auth.php';
requireAuthApi($pdo);

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($action) {
        // 1. DATA BERANDA
        case 'dashboard':
            $bulanIni = date('Y-m-01 00:00:00');
            $bulanDepan = date('Y-m-01 00:00:00', strtotime('+1 month'));

            $stmt = $pdo->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN t.tipe = 'pemasukan' THEN t.nominal ELSE 0 END), 0) AS total_masuk,
                    COALESCE(SUM(CASE WHEN t.tipe = 'pengeluaran' THEN t.nominal ELSE 0 END), 0) AS total_keluar,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'pendapatan' THEN t.nominal ELSE 0 END), 0) AS total_pendapatan,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'hpp_kulakan' THEN t.nominal ELSE 0 END), 0) AS total_kulakan,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'operasional' THEN t.nominal ELSE 0 END), 0) AS total_operasional,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'penyusutan' THEN t.nominal ELSE 0 END), 0) AS total_buah_busuk,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'pendapatan' THEN t.nominal ELSE 0 END), 0)
                    - COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi IN ('hpp_kulakan', 'operasional', 'penyusutan') THEN t.nominal ELSE 0 END), 0) AS estimasi_laba
                FROM transaksi t
                JOIN kategori_keuangan k ON t.id_kategori = k.id_kategori
                WHERE t.tanggal >= ? AND t.tanggal < ?
            ");
            $stmt->execute([$bulanIni, $bulanDepan]);
            $ringkasan = $stmt->fetch();

            $pengingat = $pdo->query("
                SELECT hp.*, k.nama, k.no_hp
                FROM hutang_piutang hp
                JOIN kontak k ON hp.id_kontak = k.id_kontak
                WHERE hp.status != 'lunas'
                ORDER BY hp.tanggal_jatuh_tempo ASC
                LIMIT 5
            ")->fetchAll();

            echo json_encode(['ringkasan' => $ringkasan, 'pengingat' => $pengingat]);
            break;

        // 2. DAFTAR KATEGORI UNTUK FORM CATAT
        case 'kategori':
            $data = $pdo->query("SELECT * FROM kategori_keuangan WHERE tampil_di_form = 1 ORDER BY id_kategori ASC")->fetchAll();
            echo json_encode($data);
            break;

        // 3. SIMPAN TRANSAKSI BARU
        case 'tambah_transaksi':
            $stmt = $pdo->prepare("
                INSERT INTO transaksi (tanggal, id_kategori, tipe, nominal, metode_bayar, keterangan)
                VALUES (NOW(), ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $input['id_kategori'],
                $input['tipe'],
                $input['nominal'],
                $input['metode_bayar'] ?? 'tunai',
                $input['keterangan'] ?? ''
            ]);
            echo json_encode(['status' => 'ok', 'pesan' => 'Catatan berhasil disimpan!']);
            break;

        // 4. HAPUS TRANSAKSI
        case 'hapus_transaksi':
            $stmt = $pdo->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
            $stmt->execute([$input['id_transaksi']]);
            echo json_encode(['status' => 'ok', 'pesan' => 'Catatan dihapus']);
            break;

        // 5. DAFTAR HUTANG / PIUTANG
        case 'hutang_piutang':
            $jenis = $_GET['jenis'] ?? 'hutang_dagang';
            $stmt = $pdo->prepare("
                SELECT hp.*, k.nama, k.no_hp
                FROM hutang_piutang hp
                JOIN kontak k ON hp.id_kontak = k.id_kontak
                WHERE hp.jenis = ?
                ORDER BY FIELD(hp.status, 'belum_lunas', 'cicilan', 'lunas'), hp.tanggal_jatuh_tempo ASC
            ");
            $stmt->execute([$jenis]);
            echo json_encode($stmt->fetchAll());
            break;

        // 6. TAMBAH HUTANG / PIUTANG BARU
        case 'tambah_hutang':
            $pdo->beginTransaction();
            $jenisKontak = ($input['jenis'] === 'hutang_dagang') ? 'pemasok' : (($input['jenis'] === 'piutang_dagang') ? 'pelanggan' : 'pegawai');

            $stmtKontak = $pdo->prepare("INSERT INTO kontak (nama, jenis_kontak, no_hp) VALUES (?, ?, ?)");
            $stmtKontak->execute([$input['nama'], $jenisKontak, $input['no_hp'] ?? '']);
            $idKontak = $pdo->lastInsertId();

            $stmtHp = $pdo->prepare("
                INSERT INTO hutang_piutang (id_kontak, jenis, tanggal_catat, tanggal_jatuh_tempo, total_nominal, sisa_nominal, status, keterangan)
                VALUES (?, ?, CURDATE(), ?, ?, ?, 'belum_lunas', ?)
            ");
            $stmtHp->execute([
                $idKontak,
                $input['jenis'],
                $input['tanggal_jatuh_tempo'],
                $input['total_nominal'],
                $input['total_nominal'],
                $input['keterangan'] ?? ''
            ]);
            $pdo->commit();
            echo json_encode(['status' => 'ok', 'pesan' => 'Data hutang/piutang tersimpan!']);
            break;

        // 7. CATAT CICILAN / PELUNASAN (OTOMATIS MASUK ARUS KAS)
        case 'bayar_hutang':
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT hp.*, k.nama FROM hutang_piutang hp JOIN kontak k ON hp.id_kontak = k.id_kontak WHERE hp.id_hp = ?");
            $stmt->execute([$input['id_hp']]);
            $hp = $stmt->fetch();

            if (!$hp) throw new Exception('Data tidak ditemukan');
            $bayar = (float)$input['nominal_bayar'];
            if ($bayar <= 0 || $bayar > (float)$hp['sisa_nominal']) {
                throw new Exception('Nominal bayar melebihi sisa tagihan');
            }

            // Tentukan tipe & kategori otomatis
            if ($hp['jenis'] === 'hutang_dagang') {
                $tipe = 'pengeluaran'; $idKat = 9; $ket = "Bayar hutang agen: {$hp['nama']}";
            } elseif ($hp['jenis'] === 'piutang_dagang') {
                $tipe = 'pemasukan'; $idKat = 8; $ket = "Terima bayar piutang: {$hp['nama']}";
            } else {
                $tipe = 'pemasukan'; $idKat = 10; $ket = "Pengembalian kasbon: {$hp['nama']}";
            }

            // 1) Catat di tabel transaksi
            $stmtTrx = $pdo->prepare("INSERT INTO transaksi (tanggal, id_kategori, id_kontak, tipe, nominal, metode_bayar, keterangan) VALUES (NOW(), ?, ?, ?, ?, 'tunai', ?)");
            $stmtTrx->execute([$idKat, $hp['id_kontak'], $tipe, $bayar, $ket]);
            $idTrx = $pdo->lastInsertId();

            // 2) Catat di tabel pembayaran_hutang_piutang
            $stmtPay = $pdo->prepare("INSERT INTO pembayaran_hutang_piutang (id_hp, id_transaksi, nominal_bayar) VALUES (?, ?, ?)");
            $stmtPay->execute([$hp['id_hp'], $idTrx, $bayar]);

            // 3) Perbarui sisa & status
            $sisaBaru = (float)$hp['sisa_nominal'] - $bayar;
            $statusBaru = ($sisaBaru <= 0) ? 'lunas' : 'cicilan';
            $stmtUpd = $pdo->prepare("UPDATE hutang_piutang SET sisa_nominal = ?, status = ? WHERE id_hp = ?");
            $stmtUpd->execute([$sisaBaru, $statusBaru, $hp['id_hp']]);

            $pdo->commit();
            echo json_encode(['status' => 'ok', 'pesan' => 'Pembayaran tercatat & arus kas diperbarui!']);
            break;

        // 8. LAPORAN LABA RUGI OTOMATIS
        case 'laporan':
            $periode = $_GET['periode'] ?? 'bulan';
            $whereSql = 'WHERE t.tanggal BETWEEN ? AND ?';
            $params = [];
            if ($periode === 'hari') {
                $params = [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')];
            } elseif ($periode === 'minggu') {
                $params = [date('Y-m-d 00:00:00', strtotime('monday this week')), date('Y-m-d 23:59:59')];
            } elseif ($periode === 'semua') {
                $whereSql = '';
            } else {
                $params = [date('Y-m-01 00:00:00'), date('Y-m-t 23:59:59')];
            }

            $stmt = $pdo->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'pendapatan' THEN t.nominal ELSE 0 END), 0) AS total_pendapatan,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'hpp_kulakan' THEN t.nominal ELSE 0 END), 0) AS total_kulakan,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'operasional' THEN t.nominal ELSE 0 END), 0) AS total_operasional,
                    COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'penyusutan' THEN t.nominal ELSE 0 END), 0) AS total_buah_busuk
                FROM transaksi t
                JOIN kategori_keuangan k ON t.id_kategori = k.id_kategori
                $whereSql
            ");
            $stmt->execute($params);
            $lap = $stmt->fetch();
            $lap['laba_rugi_bersih'] = $lap['total_pendapatan'] - ($lap['total_kulakan'] + $lap['total_operasional'] + $lap['total_buah_busuk']);

            $stmtList = $pdo->prepare("
                SELECT t.*, k.nama_kategori
                FROM transaksi t
                JOIN kategori_keuangan k ON t.id_kategori = k.id_kategori
                $whereSql
                ORDER BY t.tanggal DESC
                LIMIT 50
            ");
            $stmtList->execute($params);

            echo json_encode(['laporan' => $lap, 'riwayat' => $stmtList->fetchAll()]);
            break;

        // 9. GANTI USERNAME / PASSWORD AKUN
        case 'ganti_password':
            $passLama = (string)($input['password_lama'] ?? '');
            $passBaru = (string)($input['password_baru'] ?? '');
            $usernameBaru = trim((string)($input['username_baru'] ?? ''));

            if ($passLama === '') {
                throw new Exception('Masukkan password saat ini untuk konfirmasi.');
            }
            if ($passBaru !== '' && strlen($passBaru) < 4) {
                throw new Exception('Password baru minimal 4 karakter.');
            }
            if ($usernameBaru !== '' && !preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $usernameBaru)) {
                throw new Exception('Username hanya boleh huruf, angka, titik, atau garis bawah (3-40 karakter).');
            }

            $stmtUser = $pdo->prepare("SELECT * FROM pengguna WHERE id_pengguna = ? LIMIT 1");
            $stmtUser->execute([$_SESSION['user_id']]);
            $user = $stmtUser->fetch();

            if (!$user || !password_verify($passLama, $user['password_hash'])) {
                throw new Exception('Password saat ini tidak sesuai.');
            }

            $finalUser = $usernameBaru !== '' ? $usernameBaru : $user['username'];
            $finalHash = $passBaru !== '' ? password_hash($passBaru, PASSWORD_DEFAULT) : $user['password_hash'];

            $stmtUpd = $pdo->prepare("UPDATE pengguna SET username = ?, password_hash = ? WHERE id_pengguna = ?");
            $stmtUpd->execute([$finalUser, $finalHash, $_SESSION['user_id']]);
            $_SESSION['username'] = $finalUser;

            // Cabut token remember-me perangkat lain bila password berubah
            if ($passBaru !== '') {
                $pdo->prepare("DELETE FROM pengguna_token WHERE id_pengguna = ?")->execute([$_SESSION['user_id']]);
                if (!empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
                    createRememberToken($pdo, (int)$_SESSION['user_id']);
                }
            }

            echo json_encode(['status' => 'ok', 'pesan' => 'Akun & password berhasil diperbarui!', 'username' => $finalUser]);
            break;

        default:
            echo json_encode(['error' => 'Aksi tidak dikenali']);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}

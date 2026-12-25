<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

define('REMEMBER_COOKIE_NAME', 'tokobuah_remember');
define('REMEMBER_DAYS', 30);

/**
 * Pastikan tabel autentikasi tersedia dan punya akun default jika masih kosong.
 */
function ensureAuthTables(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pengguna (
            id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            nama_tampilan VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pengguna_token (
            id_token BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_pengguna INT NOT NULL,
            selector VARCHAR(32) NOT NULL UNIQUE,
            validator_hash VARCHAR(64) NOT NULL,
            kadaluarsa DATETIME NOT NULL,
            FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $count = (int)$pdo->query("SELECT COUNT(*) FROM pengguna")->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare("INSERT INTO pengguna (username, nama_tampilan, password_hash) VALUES (?, ?, ?)");
        $stmt->execute([
            'admin',
            'Owner Toko Buah',
            password_hash('santi123', PASSWORD_DEFAULT)
        ]);
    }
}

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function setRememberCookie(string $value, int $expiresTs): void {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    setcookie(REMEMBER_COOKIE_NAME, $value, [
        'expires' => $expiresTs,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function createRememberToken(PDO $pdo, int $userId): void {
    // Bersihkan token kadaluarsa
    $pdo->exec("DELETE FROM pengguna_token WHERE kadaluarsa < NOW()");

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $validatorHash = hash('sha256', $validator);
    $expiresTs = time() + (REMEMBER_DAYS * 86400);
    $expiresAt = date('Y-m-d H:i:s', $expiresTs);

    $stmt = $pdo->prepare("INSERT INTO pengguna_token (id_pengguna, selector, validator_hash, kadaluarsa) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $selector, $validatorHash, $expiresAt]);

    setRememberCookie($selector . ':' . $validator, $expiresTs);
}

function revokeCurrentRememberToken(PDO $pdo): void {
    if (!empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
        $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME], 2);
        if (count($parts) === 2 && $parts[0] !== '') {
            $stmt = $pdo->prepare("DELETE FROM pengguna_token WHERE selector = ?");
            $stmt->execute([$parts[0]]);
        }
    }
    setRememberCookie('', time() - 3600);
    unset($_COOKIE[REMEMBER_COOKIE_NAME]);
}

function tryLoginFromRememberCookie(PDO $pdo): bool {
    if (empty($_COOKIE[REMEMBER_COOKIE_NAME])) return false;

    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME], 2);
    if (count($parts) !== 2) {
        setRememberCookie('', time() - 3600);
        return false;
    }

    [$selector, $validator] = $parts;
    $stmt = $pdo->prepare("
        SELECT t.id_token, t.validator_hash, t.kadaluarsa, p.id_pengguna, p.username, p.nama_tampilan
        FROM pengguna_token t
        JOIN pengguna p ON t.id_pengguna = p.id_pengguna
        WHERE t.selector = ?
        LIMIT 1
    ");
    $stmt->execute([$selector]);
    $row = $stmt->fetch();

    if (!$row || strtotime($row['kadaluarsa']) < time()) {
        revokeCurrentRememberToken($pdo);
        return false;
    }

    if (!hash_equals($row['validator_hash'], hash('sha256', $validator))) {
        // Kemungkinan token dimanipulasi — hapus dari DB
        $pdo->prepare("DELETE FROM pengguna_token WHERE id_token = ?")->execute([$row['id_token']]);
        setRememberCookie('', time() - 3600);
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$row['id_pengguna'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['nama_tampilan'] = $row['nama_tampilan'];
    return true;
}

function isLoggedIn(PDO $pdo): bool {
    ensureAuthTables($pdo);
    if (!empty($_SESSION['user_id'])) {
        return true;
    }
    return tryLoginFromRememberCookie($pdo);
}

function requireAuthPage(PDO $pdo): void {
    if (!isLoggedIn($pdo)) {
        header('Location: login.php');
        exit;
    }
}

function requireAuthApi(PDO $pdo): void {
    if (!isLoggedIn($pdo)) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'error' => 'Sesi sudah berakhir. Silakan masuk kembali.',
            'auth_required' => true
        ]);
        exit;
    }
}

function logoutUser(PDO $pdo): void {
    ensureAuthTables($pdo);
    revokeCurrentRememberToken($pdo);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

<?php
require_once __DIR__ . '/auth.php';

if (isLoggedIn($pdo)) {
    header('Location: index.php');
    exit;
}

$errorMsg = '';
$usernameVal = '';

// Rate limiting sederhana di sesi (maks 5 kali gagal per 5 menit)
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}
$now = time();
$_SESSION['login_attempts'] = array_values(array_filter(
    $_SESSION['login_attempts'],
    fn($ts) => ($now - $ts) < 300
));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $usernameVal = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if (!verifyCsrfToken($csrf)) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif (count($_SESSION['login_attempts']) >= 5) {
        $sisaDetik = 300 - ($now - $_SESSION['login_attempts'][0]);
        $sisaMenit = max(1, (int)ceil($sisaDetik / 60));
        $errorMsg = "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisaMenit} menit.";
    } elseif ($usernameVal === '' || $password === '') {
        $errorMsg = 'Masukkan username dan password terlebih dahulu.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE username = ? LIMIT 1");
        $stmt->execute([$usernameVal]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['login_attempts'] = [];
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id_pengguna'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_tampilan'] = $user['nama_tampilan'];

            if ($remember) {
                createRememberToken($pdo, (int)$user['id_pengguna']);
            } else {
                revokeCurrentRememberToken($pdo);
            }

            header('Location: index.php');
            exit;
        } else {
            $_SESSION['login_attempts'][] = $now;
            $errorMsg = 'Username atau password salah. Silakan periksa kembali.';
        }
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — Buku Kas Toko Buah Santi Surya Abadi</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@600;700&family=Alata&display=swap" rel="stylesheet">
<style>
  :root {
    --primary: #006037;
    --primary-container: #1F7A4C;
    --on-primary: #FFFFFF;
    --surface: #F7FBEF;
    --on-surface: #181D16;
    --on-surface-variant: #3F4941;
    --outline-variant: #BEC9BF;
    --error: #BA1A1A;
    --error-container: #FFDAD5;
    --on-error-container: #930009;
    --font-display: "Instrument Sans", "Segoe UI", -apple-system, BlinkMacSystemFont, sans-serif;
    --font-body: "Alata", "Segoe UI", -apple-system, BlinkMacSystemFont, sans-serif;
    --ease-out: cubic-bezier(0.2, 0, 0, 1);
  }

  * { box-sizing: border-box; }

  html, body {
    margin: 0;
    padding: 0;
    min-height: 100vh;
    font-family: var(--font-body);
    color: var(--on-surface);
    background: linear-gradient(135deg, #0A5E2B 0%, #167A39 55%, #238E43 100%);
    -webkit-font-smoothing: antialiased;
  }

  @keyframes raysSpin {
    from { transform: translate(-50%, -50%) rotate(0deg); }
    to   { transform: translate(-50%, -50%) rotate(360deg); }
  }

  @keyframes bgBluePhase {
    0%, 42%   { opacity: 0; }
    52%, 88%  { opacity: 1; }
    98%, 100% { opacity: 0; }
  }

  @keyframes fruitTintShift {
    0%, 42%   { color: #DCFFA6; }
    52%, 88%  { color: #BEEBFF; }
    98%, 100% { color: #DCFFA6; }
  }

  @keyframes fruitBobA {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(-4deg); }
    50%      { transform: translate3d(0, -12px, 0) rotate(5deg); }
  }

  @keyframes fruitBobB {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(5deg); }
    50%      { transform: translate3d(6px, -10px, 0) rotate(-4deg); }
  }

  @keyframes fruitSpin {
    0%   { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }

  @keyframes cardEnter {
    from { opacity: 0; transform: translateY(18px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
  }

  @keyframes shake {
    0%, 100% { transform: translateX(0); }
    20%      { transform: translateX(-6px); }
    40%      { transform: translateX(6px); }
    60%      { transform: translateX(-4px); }
    80%      { transform: translateX(4px); }
  }

  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
      animation-duration: 0.01ms !important;
      transition-duration: 0.01ms !important;
    }
  }

  .login-stage {
    position: relative;
    min-height: 100vh;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 28px 18px;
  }

  .bg-phase {
    position: fixed;
    inset: 0;
    background: linear-gradient(135deg, #0A4E78 0%, #126C9E 55%, #1E84B5 100%);
    opacity: 0;
    pointer-events: none;
    z-index: 0;
    animation: bgBluePhase 22s ease-in-out infinite;
  }

  .bg-rays {
    position: fixed;
    left: 50%;
    top: 62%;
    width: 2200px;
    height: 2200px;
    pointer-events: none;
    z-index: 1;
    background: repeating-conic-gradient(
      from 0deg,
      rgba(255, 255, 255, 0.11) 0deg 8deg,
      rgba(255, 255, 255, 0) 8deg 20deg
    );
    -webkit-mask-image: radial-gradient(circle, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.4) 48%, transparent 74%);
    mask-image: radial-gradient(circle, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.4) 48%, transparent 74%);
    animation: raysSpin 60s linear infinite;
  }

  .fruits-backdrop {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 1;
    color: #DCFFA6;
    animation: fruitTintShift 22s ease-in-out infinite;
  }

  .f-item {
    position: absolute;
    opacity: 0.40;
  }
  .f-soft { opacity: 0.22; filter: blur(1.2px); }
  .f-svg { width: 100%; height: 100%; display: block; }
  .bob-a { animation: fruitBobA 6.8s ease-in-out infinite; }
  .bob-b { animation: fruitBobB 8.2s ease-in-out infinite; }
  .spin  { animation: fruitSpin 28s linear infinite; }

  /* Liquid Glass Login Card */
  .login-card {
    position: relative;
    z-index: 5;
    width: 100%;
    max-width: 430px;
    border-radius: 26px;
    padding: 36px 32px 30px;
    background: linear-gradient(
      180deg,
      rgba(255, 255, 255, 0.92) 0%,
      rgba(247, 251, 239, 0.86) 100%
    );
    backdrop-filter: blur(26px) saturate(190%);
    -webkit-backdrop-filter: blur(26px) saturate(190%);
    border: 1.5px solid rgba(255, 255, 255, 0.92);
    box-shadow:
      0 24px 60px rgba(0, 38, 20, 0.30),
      0 2px 10px rgba(0, 0, 0, 0.10),
      inset 0 2px 2px rgba(255, 255, 255, 0.95);
    animation: cardEnter 360ms var(--ease-out) both;
  }

  .login-card.has-error {
    animation: shake 380ms ease-in-out;
  }

  .brand-header {
    text-align: center;
    margin-bottom: 26px;
  }

  .logo-badge {
    width: 82px;
    height: 82px;
    margin: 0 auto 14px;
    border-radius: 22px;
    background: #FFFFFF;
    padding: 8px;
    border: 1px solid rgba(190, 201, 191, 0.6);
    box-shadow: 0 10px 26px rgba(0, 96, 55, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .logo-badge img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
  }

  .brand-header h1 {
    margin: 0;
    font-family: var(--font-display);
    font-size: 24px;
    font-weight: 700;
    color: var(--on-surface);
    letter-spacing: -0.3px;
  }

  .brand-header p {
    margin: 5px 0 0;
    font-size: 14px;
    color: var(--on-surface-variant);
  }

  .alert-error {
    background: var(--error-container);
    color: var(--on-error-container);
    border: 1px solid rgba(186, 26, 26, 0.22);
    border-radius: 14px;
    padding: 12px 14px;
    font-size: 13px;
    font-family: var(--font-display);
    font-weight: 600;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .form-group {
    margin-bottom: 16px;
  }

  .form-label {
    display: block;
    font-family: var(--font-display);
    font-size: 13px;
    font-weight: 700;
    color: var(--on-surface);
    margin-bottom: 7px;
  }

  .input-wrap {
    position: relative;
  }

  .input-field {
    width: 100%;
    padding: 13px 15px;
    border: 1.5px solid var(--outline-variant);
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.94);
    color: var(--on-surface);
    font-family: var(--font-body);
    font-size: 15px;
    outline: none;
    transition: border-color 140ms ease-out, box-shadow 140ms ease-out;
  }

  .input-field.has-toggle {
    padding-right: 46px;
  }

  .input-field:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(0, 96, 55, 0.12);
  }

  .toggle-pass {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 34px;
    height: 34px;
    border: none;
    background: transparent;
    color: var(--on-surface-variant);
    border-radius: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 120ms ease-out, color 120ms ease-out;
  }

  .toggle-pass:hover {
    background: rgba(0, 96, 55, 0.08);
    color: var(--primary);
  }

  .remember-row {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 6px 0 22px;
    font-size: 14px;
    color: var(--on-surface-variant);
    cursor: pointer;
    user-select: none;
  }

  .remember-row input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: var(--primary);
    cursor: pointer;
  }

  .btn-login {
    width: 100%;
    min-height: 50px;
    border: 1px solid rgba(174, 255, 201, 0.35);
    border-radius: 9999px;
    background: linear-gradient(180deg, #1A8851 0%, #006037 100%);
    color: #FFFFFF;
    font-family: var(--font-display);
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    box-shadow:
      0 10px 22px rgba(0, 96, 55, 0.28),
      inset 0 1.5px 1.5px rgba(255, 255, 255, 0.45);
    transition: transform 140ms ease-out, filter 140ms ease-out, box-shadow 140ms ease-out;
  }

  .btn-login:hover {
    transform: translateY(-1px);
    filter: brightness(1.04);
    box-shadow: 0 14px 28px rgba(0, 96, 55, 0.34), inset 0 1.5px 1.5px rgba(255, 255, 255, 0.5);
  }

  .btn-login:active {
    transform: scale(0.98);
  }

  .footer-note {
    text-align: center;
    margin-top: 20px;
    font-size: 12px;
    color: var(--on-surface-variant);
  }

  @media (max-width: 480px) {
    .login-card { padding: 28px 22px 24px; border-radius: 22px; }
  }
</style>
</head>
<body>
<div class="login-stage">
  <div class="bg-phase" aria-hidden="true"></div>
  <div class="bg-rays" aria-hidden="true"></div>

  <!-- Floating Fruit Silhouettes -->
  <div class="fruits-backdrop" aria-hidden="true">
    <div class="f-item" style="left:8%; top:12%; width:92px; height:92px;">
      <svg class="f-svg spin" viewBox="0 0 100 100" fill="none">
        <circle cx="50" cy="50" r="45" fill="currentColor"/>
        <circle cx="50" cy="50" r="39" fill="#FFFFFF" opacity="0.65"/>
        <g fill="currentColor">
          <path d="M52 15 A35 35 0 0 1 73 24 L53 46 Z"/>
          <path d="M76 27 A35 35 0 0 1 85 48 L55 48 Z"/>
          <path d="M85 52 A35 35 0 0 1 76 73 L55 52 Z"/>
          <path d="M73 76 A35 35 0 0 1 52 85 L52 55 Z"/>
          <path d="M48 85 A35 35 0 0 1 27 76 L48 55 Z"/>
          <path d="M24 73 A35 35 0 0 1 15 52 L45 52 Z"/>
          <path d="M15 48 A35 35 0 0 1 24 27 L45 48 Z"/>
          <path d="M27 24 A35 35 0 0 1 48 15 L48 46 Z"/>
        </g>
        <circle cx="50" cy="50" r="5" fill="#FFFFFF" opacity="0.85"/>
      </svg>
    </div>

    <div class="f-item" style="right:10%; top:14%; width:96px; height:96px;">
      <svg class="f-svg bob-a" viewBox="0 0 100 100" fill="none">
        <path d="M49 28 C48 20 44 14 39 11" stroke="rgba(0,35,20,0.35)" stroke-width="5" stroke-linecap="round"/>
        <path d="M51 26 C52 14 63 8 76 11 C73 23 62 28 51 26 Z" fill="#FFFFFF" opacity="0.72"/>
        <path d="M50 31 C40 24 22 28 19 46 C16 66 28 87 40 87 C45 87 47 83 50 83 C53 83 55 87 60 87 C72 87 84 66 81 46 C78 28 60 24 50 31 Z" fill="currentColor"/>
        <path d="M29 45 C27 52 28 59 31 64" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" opacity="0.6"/>
      </svg>
    </div>

    <div class="f-item f-soft" style="left:14%; bottom:12%; width:112px; height:112px;">
      <svg class="f-svg bob-b" viewBox="0 0 100 100" fill="none">
        <path d="M8 34 A42 42 0 0 0 92 34 Z" fill="rgba(0,40,22,0.28)"/>
        <path d="M14 34 A36 36 0 0 0 86 34 Z" fill="#FFFFFF" opacity="0.7"/>
        <path d="M19 34 A31 31 0 0 0 81 34 Z" fill="currentColor"/>
      </svg>
    </div>

    <div class="f-item f-soft" style="right:12%; bottom:14%; width:94px; height:94px;">
      <svg class="f-svg bob-a" style="animation-delay:-2.5s;" viewBox="0 0 100 100" fill="none">
        <path d="M75 18 C79 38 69 65 44 79 C31 86 19 85 15 81 C13 78 16 74 21 72 C41 65 59 47 65 21 C66 16 74 14 75 18 Z" fill="currentColor"/>
        <path d="M69 24 C67 45 54 64 31 75" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" opacity="0.55"/>
      </svg>
    </div>
  </div>

  <main class="login-card <?php echo $errorMsg ? 'has-error' : ''; ?>">
    <div class="brand-header">
      <div class="logo-badge">
        <img src="assets/logo.png" alt="Logo Santi Surya Abadi">
      </div>
      <h1>Buku Kas Toko Buah</h1>
      <p>Santi Surya Abadi &bull; Silakan masuk untuk melanjutkan</p>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert-error" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" autocomplete="on">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

      <div class="form-group">
        <label class="form-label" for="username">Username</label>
        <input
          type="text"
          id="username"
          name="username"
          class="input-field"
          placeholder="Masukkan username"
          value="<?php echo htmlspecialchars($usernameVal, ENT_QUOTES, 'UTF-8'); ?>"
          autocomplete="username"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password / PIN</label>
        <div class="input-wrap">
          <input
            type="password"
            id="password"
            name="password"
            class="input-field has-toggle"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          >
          <button type="button" class="toggle-pass" id="btn-eye" onclick="togglePass()" aria-label="Tampilkan password" title="Tampilkan / Sembunyikan Password">
            <svg id="ico-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <label class="remember-row">
        <input type="checkbox" name="remember" value="1" checked>
        <span>Ingat saya di perangkat ini (30 hari)</span>
      </label>

      <button type="submit" class="btn-login">Masuk ke Buku Kas</button>
    </form>

    <div class="footer-note">
      Catatan keuangan terlindungi &bull; Khusus pemilik toko
    </div>
  </main>
</div>

<script>
function togglePass() {
  const inp = document.getElementById('password');
  const ico = document.getElementById('ico-eye');
  if (inp.type === 'password') {
    inp.type = 'text';
    ico.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>';
  } else {
    inp.type = 'password';
    ico.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
  }
}
</script>
</body>
</html>

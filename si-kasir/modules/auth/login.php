<?php

session_start();
require_once __DIR__ . '/../../includes/auth_helper.php';

if (isset($_SESSION['id_user'])) {
    if (($_SESSION['role'] ?? '') === 'Admin') {
        header('Location: /index.php');
        exit;
    }

    if (($_SESSION['role'] ?? '') === 'Kasir') {
        header('Location: /modules/transaksi/index.php');
        exit;
    }
}

$pdo = require __DIR__ . '/../../config/database.php';

$errorMessage = '';
$successMessage = '';
$usernameValue = '';
$lockUntil = $_SESSION['login_lock_until'] ?? 0;
$currentTime = time();

if ($lockUntil > $currentTime) {
    $remainingSeconds = $lockUntil - $currentTime;
    $remainingMinutes = (int) ceil($remainingSeconds / 60);
    $errorMessage = 'Terlalu banyak percobaan, tunggu 5 menit.';
} elseif ($lockUntil > 0 && $lockUntil <= $currentTime) {
    unset($_SESSION['login_lock_until'], $_SESSION['login_attempts']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameValue = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($lockUntil > $currentTime) {
        $errorMessage = 'Terlalu banyak percobaan, tunggu 5 menit.';
    } elseif ($usernameValue === '' || $password === '') {
        $errorMessage = 'Username dan Password wajib diisi!';
    } else {
        $stmt = $pdo->prepare('SELECT id_user, username, password, role FROM m_user WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $usernameValue]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $isValidPassword = $user && password_verify($password, $user['password']);

        if ($isValidPassword) {
            session_regenerate_id(true);

            $_SESSION['id_user'] = (int) $user['id_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);

            if ($user['role'] === 'Admin') {
                header('Location: /index.php');
                exit;
            }

            header('Location: /modules/transaksi/index.php');
            exit;
        }

        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;

        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_lock_until'] = time() + (5 * 60);
            $errorMessage = 'Terlalu banyak percobaan, tunggu 5 menit.';
        } else {
            $errorMessage = 'Username atau Password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Login</title>
    <style>
        :root {
            --bg-1: #0f172a;
            --bg-2: #111827;
            --card: rgba(15, 23, 42, 0.72);
            --card-border: rgba(255, 255, 255, 0.08);
            --text: #e5eefc;
            --muted: #9fb0c8;
            --primary: #38bdf8;
            --primary-2: #22c55e;
            --danger: #fb7185;
            --shadow: 0 24px 80px rgba(0, 0, 0, 0.35);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(56, 189, 248, 0.22), transparent 28%),
                radial-gradient(circle at bottom right, rgba(34, 197, 94, 0.18), transparent 26%),
                linear-gradient(135deg, var(--bg-1), var(--bg-2));
            display: grid;
            place-items: center;
            padding: 24px;
            overflow: hidden;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(10px);
            opacity: 0.35;
            pointer-events: none;
            animation: float 8s ease-in-out infinite;
        }

        .orb.one {
            width: 220px;
            height: 220px;
            background: rgba(56, 189, 248, 0.45);
            top: 8%;
            left: 8%;
        }

        .orb.two {
            width: 180px;
            height: 180px;
            background: rgba(34, 197, 94, 0.42);
            bottom: 10%;
            right: 10%;
            animation-delay: -2s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) translateX(0px); }
            50% { transform: translateY(-18px) translateX(10px); }
        }

        .shell {
            width: min(100%, 1080px);
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 0;
            border: 1px solid var(--card-border);
            border-radius: 28px;
            overflow: hidden;
            background: var(--card);
            backdrop-filter: blur(18px);
            box-shadow: var(--shadow);
        }

        .hero {
            padding: 56px;
            background:
                linear-gradient(145deg, rgba(56, 189, 248, 0.16), rgba(34, 197, 94, 0.12)),
                linear-gradient(180deg, rgba(255,255,255,0.03), rgba(255,255,255,0.01));
            position: relative;
            overflow: hidden;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.12);
            background: rgba(255,255,255,0.04);
            font-size: 0.9rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #dbeafe;
        }

        .brand-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-2));
            box-shadow: 0 0 0 6px rgba(56, 189, 248, 0.14);
        }

        .hero h1 {
            margin: 28px 0 14px;
            font-size: clamp(2.3rem, 5vw, 4.6rem);
            line-height: 1;
            letter-spacing: -0.04em;
        }

        .hero p {
            margin: 0;
            max-width: 34rem;
            color: var(--muted);
            font-size: 1.02rem;
            line-height: 1.7;
        }

        .form-panel {
            padding: 56px 48px;
            background: rgba(15, 23, 42, 0.55);
        }

        .form-panel h2 {
            margin: 0 0 10px;
            font-size: 2rem;
        }

        .form-panel .subtitle {
            margin: 0 0 28px;
            color: var(--muted);
            line-height: 1.6;
        }

        .alert {
            padding: 14px 16px;
            border-radius: 14px;
            margin-bottom: 18px;
            font-size: 0.95rem;
            border: 1px solid transparent;
        }

        .alert.error {
            color: #ffd7de;
            background: rgba(251, 113, 133, 0.14);
            border-color: rgba(251, 113, 133, 0.25);
        }

        .field {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.95rem;
            color: #dbeafe;
        }

        input {
            width: 100%;
            border: 1px solid rgba(255,255,255,0.12);
            background: rgba(255,255,255,0.04);
            color: var(--text);
            border-radius: 14px;
            padding: 15px 16px;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus {
            border-color: rgba(56, 189, 248, 0.8);
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.12);
            transform: translateY(-1px);
        }

        .button {
            width: 100%;
            border: none;
            border-radius: 14px;
            padding: 15px 18px;
            cursor: pointer;
            font-weight: 700;
            font-size: 1rem;
            color: #06111f;
            background: linear-gradient(135deg, #7dd3fc, #4ade80);
            box-shadow: 0 18px 34px rgba(34, 197, 94, 0.18);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 22px 40px rgba(34, 197, 94, 0.24);
            filter: saturate(1.08);
        }

        .footer-note {
            margin-top: 24px;
            color: var(--muted);
            font-size: 0.88rem;
            line-height: 1.7;
            text-align: center;
        }

        @media (max-width: 920px) {
            .shell {
                grid-template-columns: 1fr;
            }

            .hero,
            .form-panel {
                padding: 32px 24px;
            }
        }

        @media (max-width: 560px) {
            .hero h1 {
                font-size: 2.2rem;
            }
        }
    </style>
</head>
<body>
    <div class="orb one"></div>
    <div class="orb two"></div>

    <main class="shell">
        <section class="hero">
            <div class="brand-badge"><span class="brand-dot"></span> SI-KASIR</div>
            <h1>Masuk ke pusat kendali kasir yang cepat, rapi, dan aman.</h1>

        </section>

        <section class="form-panel">
            <h2>Login Pengguna</h2>
            <p class="subtitle">Silakan masuk menggunakan username dan password Anda.</p>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert error"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($usernameValue, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="username" required>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>

                <button type="submit" class="button">Masuk Sekarang</button>
            </form>

            <div class="footer-note">
                Dibuat untuk SI-KASIR oleh Matthew Sebastian - 202301110072
            </div>
        </section>
    </main>
</body>
</html>
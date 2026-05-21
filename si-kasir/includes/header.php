<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentRole = $_SESSION['role'] ?? '';
$currentUser = $_SESSION['username'] ?? 'Guest';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';

if (!function_exists('siHeaderActiveClass')) {
    function siHeaderActiveClass(string $needle, string $currentPath): string
    {
        return strpos($currentPath, $needle) !== false ? 'active' : '';
    }
}
?>
<style>
    .si-app-frame {
        max-width: 1240px;
        margin: 18px auto 0;
        padding: 0 18px;
    }

    .si-app-header {
        background: linear-gradient(135deg, #0f172a, #111827);
        color: #e2e8f0;
        border-radius: 24px;
        padding: 18px 20px;
        box-shadow: 0 18px 48px rgba(15, 23, 42, 0.18);
    }

    .si-app-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    .si-brand {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .si-brand-title {
        font-size: 1.4rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        color: #ffffff;
    }

    .si-brand-subtitle {
        color: #94a3b8;
        font-size: 0.95rem;
    }

    .si-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 16px;
    }

    .si-nav a {
        text-decoration: none;
        color: #e2e8f0;
        background: rgba(255, 255, 255, 0.06);
        padding: 10px 14px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, 0.08);
        transition: transform 0.2s ease, background 0.2s ease, color 0.2s ease;
    }

    .si-nav a:hover {
        background: rgba(255, 255, 255, 0.12);
        transform: translateY(-1px);
    }

    .si-nav a.active {
        background: linear-gradient(135deg, #38bdf8, #22c55e);
        color: #06111f;
        border-color: transparent;
        font-weight: 700;
    }

    .si-page-shell {
        padding: 18px 0 0;
    }

    @media (max-width: 640px) {
        .si-app-header {
            padding: 16px;
        }
    }
</style>
<div class="si-app-frame">
    <header class="si-app-header">
        <div class="si-app-top">
            <div class="si-brand">
                <div class="si-brand-title">SI-KASIR</div>
                <div class="si-brand-subtitle">Sistem Informasi Kasir Terintegrasi</div>
            </div>
        </div>

        <nav class="si-nav" aria-label="Navigasi utama">
            <?php if ($currentRole === 'Admin'): ?>
                <a class="<?php echo siHeaderActiveClass('/index.php', $currentPath); ?>" href="/index.php">Dashboard</a>
                <a class="<?php echo siHeaderActiveClass('/modules/produk/index.php', $currentPath); ?>" href="/modules/produk/index.php">Master Produk</a>
                <a class="<?php echo siHeaderActiveClass('/modules/laporan/penjualan.php', $currentPath); ?>" href="/modules/laporan/penjualan.php">Laporan Penjualan</a>
                <a class="<?php echo siHeaderActiveClass('/modules/laporan/best_seller.php', $currentPath); ?>" href="/modules/laporan/best_seller.php">Best Seller</a>
                <a class="<?php echo siHeaderActiveClass('/modules/laporan/riwayat_stok.php', $currentPath); ?>" href="/modules/laporan/riwayat_stok.php">Mutasi Stok</a>
                <a href="/modules/auth/logout.php">Logout</a>
            <?php elseif ($currentRole === 'Kasir'): ?>
                <a class="<?php echo siHeaderActiveClass('/modules/transaksi/index.php', $currentPath); ?>" href="/modules/transaksi/index.php">Transaksi</a>
                <a href="/modules/auth/logout.php">Logout</a>
            <?php else: ?>
                <a href="/modules/auth/login.php">Login</a>
            <?php endif; ?>
        </nav>
    </header>
    <div class="si-page-shell">
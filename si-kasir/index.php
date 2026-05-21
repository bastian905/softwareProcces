<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/auth_helper.php';
requireLogin();

if (($_SESSION['role'] ?? '') === 'Kasir') {
    header('Location: /modules/transaksi/index.php');
    exit;
}

$pdo = require __DIR__ . '/config/database.php';

$todayStart = date('Y-m-d 00:00:00');
$tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

$stmtTotalProduk = $pdo->prepare('SELECT COUNT(*) FROM m_produk');
$stmtTotalProduk->execute();
$totalProduk = (int) $stmtTotalProduk->fetchColumn();

$stmtTransaksiHariIni = $pdo->prepare('SELECT COUNT(*) FROM t_penjualan WHERE tgl_transaksi >= :start_date AND tgl_transaksi < :end_date');
$stmtTransaksiHariIni->execute([
    ':start_date' => $todayStart,
    ':end_date' => $tomorrowStart,
]);
$totalTransaksiHariIni = (int) $stmtTransaksiHariIni->fetchColumn();

$stmtPendapatanHariIni = $pdo->prepare('SELECT COALESCE(SUM(total_bayar), 0) FROM t_penjualan WHERE tgl_transaksi >= :start_date AND tgl_transaksi < :end_date');
$stmtPendapatanHariIni->execute([
    ':start_date' => $todayStart,
    ':end_date' => $tomorrowStart,
]);
$totalPendapatanHariIni = (float) $stmtPendapatanHariIni->fetchColumn();

$stmtStokKritis = $pdo->prepare('SELECT COUNT(*) FROM m_produk WHERE stok < 5');
$stmtStokKritis->execute();
$produkStokKritis = (int) $stmtStokKritis->fetchColumn();

function rupiahDashboard(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Dashboard Admin</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --line: #e5e7eb;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #2563eb;
            --success: #16a34a;
            --warning: #f59e0b;
            --danger: #ef4444;
            --shadow: 0 18px 48px rgba(15, 23, 42, 0.08);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top right, rgba(37, 99, 235, 0.12), transparent 25%),
                radial-gradient(circle at bottom left, rgba(22, 163, 74, 0.10), transparent 22%),
                var(--bg);
        }

        .wrap {
            max-width: 1240px;
            margin: 0 auto;
            padding: 28px 18px 48px;
        }

        .hero {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .hero h1 {
            margin: 0 0 6px;
            font-size: clamp(1.8rem, 4vw, 2.6rem);
        }

        .hero p {
            margin: 0;
            color: var(--muted);
            line-height: 1.6;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .card {
            background: var(--card);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 22px;
            box-shadow: var(--shadow);
            padding: 20px;
            min-height: 148px;
        }

        .card .label {
            color: var(--muted);
            font-size: 0.95rem;
            margin-bottom: 10px;
        }

        .card .value {
            font-size: clamp(1.7rem, 4vw, 2.6rem);
            font-weight: 800;
            line-height: 1.1;
        }

        .card .hint {
            margin-top: 12px;
            color: var(--muted);
            line-height: 1.5;
        }

        .accent-primary { border-top: 5px solid var(--primary); }
        .accent-success { border-top: 5px solid var(--success); }
        .accent-warning { border-top: 5px solid var(--warning); }
        .accent-danger { border-top: 5px solid var(--danger); }

        .quick-links {
            margin-top: 22px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            border: 0;
            border-radius: 14px;
            padding: 12px 16px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary { background: var(--primary); color: #fff; }
        .btn-secondary { background: #e5e7eb; color: #111827; }

        @media (max-width: 1024px) {
            .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 640px) {
            .grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
    <div class="wrap">
        <div class="hero">
            <div>
                <h1>Dashboard Admin SI-KASIR</h1>
                <p>Ringkasan operasional harian untuk memantau produk, transaksi, pendapatan, dan stok kritis.</p>
            </div>
        </div>

        <div class="grid">
            <div class="card accent-primary">
                <div class="label">Total Produk</div>
                <div class="value"><?php echo $totalProduk; ?></div>
                <div class="hint">Jumlah seluruh produk yang terdaftar di master inventory.</div>
            </div>

            <div class="card accent-success">
                <div class="label">Transaksi Hari Ini</div>
                <div class="value"><?php echo $totalTransaksiHariIni; ?></div>
                <div class="hint">Total nota penjualan yang tercatat hari ini.</div>
            </div>

            <div class="card accent-warning">
                <div class="label">Pendapatan Hari Ini</div>
                <div class="value"><?php echo htmlspecialchars(rupiahDashboard($totalPendapatanHariIni), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="hint">Akumulasi total bayar dari transaksi hari ini.</div>
            </div>

            <div class="card accent-danger">
                <div class="label">Produk Stok Kritis</div>
                <div class="value"><?php echo $produkStokKritis; ?></div>
                <div class="hint">Produk dengan stok di bawah 5 item.</div>
            </div>
        </div>

        <div class="quick-links">
            <a class="btn btn-primary" href="/modules/produk/index.php">Kelola Produk</a>
            <a class="btn btn-secondary" href="/modules/laporan/penjualan.php">Laporan Penjualan</a>
            <a class="btn btn-secondary" href="/modules/laporan/best_seller.php">Best Seller</a>
            <a class="btn btn-secondary" href="/modules/laporan/riwayat_stok.php">Riwayat Stok</a>
            <a class="btn btn-secondary" href="/modules/auth/logout.php">Logout</a>
        </div>
    </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
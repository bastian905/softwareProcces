<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireKasir();

$pdo = require __DIR__ . '/../../config/database.php';

if (isset($_GET['baru'])) {
    unset($_SESSION['cart'], $_SESSION['last_receipt']);
    header('Location: /modules/transaksi/index.php');
    exit;
}

$nota = trim($_GET['nota'] ?? '');

if ($nota === '') {
    $_SESSION['flash_error'] = 'Nota transaksi tidak ditemukan.';
    header('Location: /modules/transaksi/index.php');
    exit;
}

$stmtHeader = $pdo->prepare('SELECT p.id_penjualan, p.nomor_nota, p.tgl_transaksi, p.total_bayar, u.username FROM t_penjualan p INNER JOIN m_user u ON u.id_user = p.id_user WHERE p.nomor_nota = :nota LIMIT 1');
$stmtHeader->execute([':nota' => $nota]);
$header = $stmtHeader->fetch(PDO::FETCH_ASSOC);

if (!$header) {
    $_SESSION['flash_error'] = 'Nota transaksi tidak ditemukan.';
    header('Location: /modules/transaksi/index.php');
    exit;
}

$stmtDetail = $pdo->prepare('SELECT d.qty, d.subtotal, p.nama_produk, p.harga_jual FROM t_penjualan_detail d INNER JOIN m_produk p ON p.id_produk = d.id_produk WHERE d.id_penjualan = :id_penjualan ORDER BY d.id_detail ASC');
$stmtDetail->execute([':id_penjualan' => (int) $header['id_penjualan']]);
$detailList = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

$receipt = $_SESSION['last_receipt'] ?? [];
$bayar = 0.0;
$kembalian = 0.0;

if (($receipt['nota'] ?? '') === $nota) {
    $bayar = (float) $receipt['bayar'];
    $kembalian = (float) $receipt['kembalian'];
}

function formatRupiahNota(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Nota Penjualan</title>
    <style>
        :root {
            --bg: #f3f7fb;
            --card: #ffffff;
            --line: #e5e7eb;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #2563eb;
            --danger: #ef4444;
            --shadow: 0 18px 48px rgba(15, 23, 42, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background: var(--bg);
        }

        .wrap {
            max-width: 960px;
            margin: 0 auto;
            padding: 28px 18px 48px;
        }

        .card {
            background: var(--card);
            border: 1px solid rgba(255,255,255,0.8);
            border-radius: 22px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .header {
            padding: 22px 24px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .header h1 {
            margin: 0 0 6px;
            font-size: 1.8rem;
        }

        .header p {
            margin: 0;
            color: var(--muted);
        }

        .body {
            padding: 24px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 22px;
        }

        .meta-box {
            background: #f8fafc;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 14px 16px;
        }

        .meta-box span {
            display: block;
            color: var(--muted);
            font-size: 0.92rem;
            margin-bottom: 5px;
        }

        .meta-box strong {
            font-size: 1rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid var(--line);
            text-align: left;
        }

        th {
            background: #f8fafc;
            color: #334155;
        }

        .summary {
            margin-top: 18px;
            display: grid;
            gap: 10px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px dashed var(--line);
        }

        .summary-row.total strong {
            font-size: 1.25rem;
            color: var(--primary);
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
        }

        .btn {
            border: 0;
            border-radius: 14px;
            padding: 13px 16px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #111827;
        }

        .note {
            margin-top: 14px;
            color: var(--muted);
            line-height: 1.7;
        }

        .empty {
            padding: 24px 0;
            text-align: center;
            color: var(--muted);
        }

        .print-only {
            display: block;
        }

        @media print {
            body {
                background: #fff;
            }

            .actions, .print-only {
                display: none !important;
            }

            .card {
                box-shadow: none;
                border: 0;
            }
        }

        @media (max-width: 720px) {
            .meta-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="card">
            <div class="header">
                <div>
                    <h1>Nota Penjualan</h1>
                    <p>SI-KASIR - Bukti transaksi digital</p>
                </div>
                <div class="print-only">
                    <strong><?php echo htmlspecialchars($header['nomor_nota'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            </div>

            <div class="body">
                <div class="meta-grid">
                    <div class="meta-box">
                        <span>No. Nota</span>
                        <strong><?php echo htmlspecialchars($header['nomor_nota'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="meta-box">
                        <span>Tanggal</span>
                        <strong><?php echo htmlspecialchars(date('d-m-Y H:i:s', strtotime($header['tgl_transaksi'])), ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="meta-box">
                        <span>Kasir</span>
                        <strong><?php echo htmlspecialchars($header['username'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="meta-box">
                        <span>Status</span>
                        <strong>Lunas</strong>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Harga Satuan</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($detailList)): ?>
                            <tr>
                                <td colspan="4" class="empty">Tidak ada detail transaksi.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($detailList as $detail): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($detail['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars(formatRupiahNota((float) $detail['harga_jual']), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int) $detail['qty']; ?></td>
                                    <td><?php echo htmlspecialchars(formatRupiahNota((float) $detail['subtotal']), ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="summary">
                    <div class="summary-row total">
                        <span>Total</span>
                        <strong><?php echo htmlspecialchars(formatRupiahNota((float) $header['total_bayar']), ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Bayar</span>
                        <strong><?php echo htmlspecialchars(formatRupiahNota($bayar), ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Kembalian</span>
                        <strong><?php echo htmlspecialchars(formatRupiahNota($kembalian), ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak</button>
                    <a class="btn btn-secondary" href="/modules/transaksi/nota.php?baru=1">Transaksi Baru</a>
                </div>

                <div class="note">
                    Simpan nota ini sebagai bukti transaksi penjualan.
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
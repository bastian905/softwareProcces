<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireAdmin();

$pdo = require __DIR__ . '/../../config/database.php';

$stmt = $pdo->prepare(
    'SELECT
        pr.id_produk,
        pr.nama_produk,
        SUM(d.qty) AS total_terjual,
        SUM(d.subtotal) AS total_nilai_penjualan
     FROM t_penjualan_detail d
     INNER JOIN m_produk pr ON pr.id_produk = d.id_produk
     INNER JOIN t_penjualan pj ON pj.id_penjualan = d.id_penjualan
     GROUP BY pr.id_produk, pr.nama_produk
     ORDER BY total_terjual DESC, total_nilai_penjualan DESC, pr.nama_produk ASC'
);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

function rupiahBestSeller(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Best Seller</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --line: #e5e7eb;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #2563eb;
            --shadow: 0 18px 48px rgba(15, 23, 42, 0.08);
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: var(--text); background: var(--bg); }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 28px 18px 48px; }
        .topbar { display: flex; justify-content: space-between; gap: 16px; align-items: center; flex-wrap: wrap; margin-bottom: 22px; }
        .topbar h1 { margin: 0 0 6px; font-size: clamp(1.8rem, 4vw, 2.4rem); }
        .topbar p { margin: 0; color: var(--muted); }
        .card { background: var(--card); border-radius: 22px; box-shadow: var(--shadow); border: 1px solid rgba(255,255,255,0.8); overflow: hidden; }
        .card-header { padding: 18px 20px; border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .card-body { padding: 20px; }
        .btn { border: 0; border-radius: 14px; padding: 12px 16px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 14px 16px; border-bottom: 1px solid var(--line); }
        th { background: #f8fafc; color: #334155; }
        .rank {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
            font-weight: 800;
        }
        .summary { margin-top: 18px; display: flex; justify-content: space-between; gap: 12px; align-items: center; padding: 16px 18px; border-radius: 18px; background: rgba(37, 99, 235, 0.08); border: 1px solid rgba(37, 99, 235, 0.12); }
        .empty { padding: 24px 0; text-align: center; color: var(--muted); }
        @media (max-width: 820px) { .summary { flex-direction: column; align-items: flex-start; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="topbar">
            <div>
                <h1>Best Seller</h1>
                <p>Produk paling laku berdasarkan jumlah qty terjual dan nilai penjualan.</p>
            </div>
            <a class="btn btn-secondary" href="/index.php">Dashboard</a>
        </div>

        <div class="card">
            <div class="card-header">
                <strong>Daftar Produk Terlaris</strong>
                <span style="color: var(--muted);">Data dihitung dari detail transaksi penjualan.</span>
            </div>
            <div class="card-body">
                <table>
                    <thead>
                        <tr>
                            <th>Peringkat</th>
                            <th>Nama Produk</th>
                            <th>Total Qty Terjual</th>
                            <th>Total Nilai Penjualan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td class="empty" colspan="4">Belum ada data penjualan untuk ditampilkan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $index => $row): ?>
                                <tr>
                                    <td><span class="rank"><?php echo $index + 1; ?></span></td>
                                    <td><?php echo htmlspecialchars($row['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int) $row['total_terjual']; ?></td>
                                    <td><?php echo htmlspecialchars(rupiahBestSeller((float) $row['total_nilai_penjualan']), ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="summary">
                    <span>Total Produk Terjual Unik</span>
                    <strong><?php echo count($rows); ?></strong>
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
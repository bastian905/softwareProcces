<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireAdmin();

$pdo = require __DIR__ . '/../../config/database.php';

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate = $_GET['to_date'] ?? date('Y-m-d');

$stmt = $pdo->prepare(
    'SELECT
        pj.nomor_nota,
        pj.tgl_transaksi,
        pj.total_bayar,
        u.username
     FROM t_penjualan pj
     INNER JOIN m_user u ON u.id_user = pj.id_user
     WHERE pj.tgl_transaksi >= :from_date
       AND pj.tgl_transaksi < :to_date_next
     ORDER BY pj.tgl_transaksi DESC, pj.id_penjualan DESC'
);

$stmt->execute([
    ':from_date' => $fromDate . ' 00:00:00',
    ':to_date_next' => date('Y-m-d 00:00:00', strtotime($toDate . ' +1 day')),
]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalKeseluruhan = 0.0;

function rupiahLaporan(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Laporan Penjualan</title>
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

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background: var(--bg);
        }

        .wrap {
            max-width: 1240px;
            margin: 0 auto;
            padding: 28px 18px 48px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .topbar h1 {
            margin: 0 0 6px;
            font-size: clamp(1.8rem, 4vw, 2.4rem);
        }

        .topbar p {
            margin: 0;
            color: var(--muted);
        }

        .card {
            background: var(--card);
            border-radius: 22px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.8);
            overflow: hidden;
        }

        .card-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .card-body {
            padding: 20px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            align-items: end;
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
        }

        input {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 14px;
            padding: 12px 14px;
            background: #fff;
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

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
        }

        th {
            background: #f8fafc;
            color: #334155;
        }

        .summary {
            margin-top: 18px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center;
            padding: 16px 18px;
            border-radius: 18px;
            background: rgba(37, 99, 235, 0.08);
            border: 1px solid rgba(37, 99, 235, 0.12);
        }

        .empty {
            padding: 24px 0;
            text-align: center;
            color: var(--muted);
        }

        @media (max-width: 820px) {
            .filter-form { grid-template-columns: 1fr; }
            .summary { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="topbar">
            <div>
                <h1>Laporan Penjualan</h1>
                <p>Ringkasan transaksi penjualan berdasarkan rentang tanggal.</p>
            </div>
            <div>
                <a class="btn btn-secondary" href="/index.php">Dashboard</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <strong>Filter Tanggal</strong>
                <span style="color: var(--muted);">Gunakan rentang dari-sampai untuk menampilkan laporan.</span>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="filter-form">
                    <div class="field">
                        <label for="from_date">Dari Tanggal</label>
                        <input type="date" id="from_date" name="from_date" value="<?php echo htmlspecialchars($fromDate, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="field">
                        <label for="to_date">Sampai Tanggal</label>
                        <input type="date" id="to_date" name="to_date" value="<?php echo htmlspecialchars($toDate, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="field">
                        <button class="btn btn-primary" type="submit">Tampilkan</button>
                        <a class="btn btn-secondary" href="/modules/laporan/penjualan.php">Reset</a>
                    </div>
                </form>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No. Nota</th>
                                <th>Tanggal</th>
                                <th>Kasir</th>
                                <th>Total Bayar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr>
                                    <td class="empty" colspan="4">Tidak ada transaksi pada rentang tanggal ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rows as $row): ?>
                                    <?php $totalKeseluruhan += (float) $row['total_bayar']; ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['nomor_nota'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars(date('d-m-Y H:i:s', strtotime($row['tgl_transaksi'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars(rupiahLaporan((float) $row['total_bayar']), ENT_QUOTES, 'UTF-8'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="summary">
                    <span>Total Keseluruhan</span>
                    <strong><?php echo htmlspecialchars(rupiahLaporan($totalKeseluruhan), ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
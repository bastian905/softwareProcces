<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireAdmin();

$pdo = require __DIR__ . '/../../config/database.php';

$selectedProduct = $_GET['id_produk'] ?? 'all';

$stmtProducts = $pdo->prepare('SELECT id_produk, nama_produk FROM m_produk ORDER BY nama_produk ASC');
$stmtProducts->execute();
$products = $stmtProducts->fetchAll(PDO::FETCH_ASSOC);

$sql = 'SELECT l.waktu_log, p.nama_produk, l.tipe, l.jumlah, l.keterangan
        FROM t_log_stok l
        INNER JOIN m_produk p ON p.id_produk = l.id_produk';
$params = [];

if ($selectedProduct !== 'all' && filter_var($selectedProduct, FILTER_VALIDATE_INT)) {
    $sql .= ' WHERE l.id_produk = :id_produk';
    $params[':id_produk'] = (int) $selectedProduct;
}

$sql .= ' ORDER BY l.waktu_log DESC, l.id_log DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Riwayat Stok</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --line: #e5e7eb;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #2563eb;
            --success: #16a34a;
            --danger: #ef4444;
            --shadow: 0 18px 48px rgba(15, 23, 42, 0.08);
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: var(--text); background: var(--bg); }
        .wrap { max-width: 1240px; margin: 0 auto; padding: 28px 18px 48px; }
        .topbar { display: flex; justify-content: space-between; gap: 16px; align-items: center; flex-wrap: wrap; margin-bottom: 22px; }
        .topbar h1 { margin: 0 0 6px; font-size: clamp(1.8rem, 4vw, 2.4rem); }
        .topbar p { margin: 0; color: var(--muted); }
        .card { background: var(--card); border-radius: 22px; box-shadow: var(--shadow); border: 1px solid rgba(255,255,255,0.8); overflow: hidden; }
        .card-header { padding: 18px 20px; border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .card-body { padding: 20px; }
        .filter-form { display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: end; margin-bottom: 18px; }
        .field label { display: block; margin-bottom: 8px; font-weight: 700; }
        input, select { width: 100%; border: 1px solid #d1d5db; border-radius: 14px; padding: 12px 14px; background: #fff; }
        .btn { border: 0; border-radius: 14px; padding: 12px 16px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 14px 16px; border-bottom: 1px solid var(--line); }
        th { background: #f8fafc; color: #334155; }
        .badge { display: inline-flex; align-items: center; padding: 6px 10px; border-radius: 999px; font-weight: 700; }
        .badge-in { background: rgba(22, 163, 74, 0.12); color: var(--success); }
        .badge-out { background: rgba(239, 68, 68, 0.12); color: var(--danger); }
        .empty { padding: 24px 0; text-align: center; color: var(--muted); }
        @media (max-width: 820px) { .filter-form { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="topbar">
            <div>
                <h1>Riwayat Stok</h1>
                <p>Laporan mutasi stok berdasarkan log perubahan barang.</p>
            </div>
            <a class="btn btn-secondary" href="/index.php">Dashboard</a>
        </div>

        <div class="card">
            <div class="card-header">
                <strong>Filter Produk</strong>
                <span style="color: var(--muted);">Pilih satu produk atau tampilkan semua mutasi stok.</span>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="filter-form">
                    <div class="field">
                        <label for="id_produk">Produk</label>
                        <select id="id_produk" name="id_produk">
                            <option value="all" <?php echo $selectedProduct === 'all' ? 'selected' : ''; ?>>Semua Produk</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo (int) $product['id_produk']; ?>" <?php echo (string) $selectedProduct === (string) $product['id_produk'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($product['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <button class="btn btn-primary" type="submit">Tampilkan</button>
                        <a class="btn btn-secondary" href="/modules/laporan/riwayat_stok.php">Reset</a>
                    </div>
                </form>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Nama Produk</th>
                                <th>Tipe</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr>
                                    <td class="empty" colspan="5">Tidak ada data mutasi stok.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(date('d-m-Y H:i:s', strtotime($row['waktu_log'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <?php if ($row['tipe'] === 'Masuk'): ?>
                                                <span class="badge badge-in">Masuk</span>
                                            <?php else: ?>
                                                <span class="badge badge-out">Keluar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo (int) $row['jumlah']; ?></td>
                                        <td><?php echo htmlspecialchars($row['keterangan'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
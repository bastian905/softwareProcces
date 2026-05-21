<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireAdmin();

$pdo = require __DIR__ . '/../../config/database.php';

$keyword = trim($_GET['q'] ?? '');
$sql = 'SELECT id_produk, nama_produk, harga_jual, stok FROM m_produk';
$params = [];

if ($keyword !== '') {
    $sql .= ' WHERE nama_produk LIKE :keyword';
    $params[':keyword'] = '%' . $keyword . '%';
}

$sql .= ' ORDER BY nama_produk ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produkList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Master Produk</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #1f2937;
        }
        .wrap {
            max-width: 1180px;
            margin: 0 auto;
            padding: 32px 20px 48px;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }
        .title h1 {
            margin: 0 0 6px;
            font-size: 2rem;
        }
        .title p {
            margin: 0;
            color: #6b7280;
        }
        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            text-decoration: none;
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform .15s ease, opacity .15s ease;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn-primary { background: #2563eb; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        .panel {
            background: white;
            border-radius: 20px;
            box-shadow: 0 14px 40px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            padding: 18px 20px;
            border-bottom: 1px solid #e5e7eb;
        }
        .searchbox {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .searchbox input {
            min-width: 280px;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            outline: none;
        }
        .searchbox input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }
        .flash {
            margin-bottom: 16px;
            padding: 14px 16px;
            border-radius: 14px;
            font-weight: 600;
        }
        .flash.success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .flash.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 16px;
            border-bottom: 1px solid #eef2f7;
            text-align: left;
            vertical-align: middle;
        }
        th {
            background: #f8fafc;
            color: #334155;
            font-size: 0.95rem;
        }
        tr:hover td {
            background: #fbfdff;
        }
        .critical {
            color: #b91c1c;
            font-weight: 700;
            background: #fee2e2;
            padding: 6px 10px;
            border-radius: 999px;
            display: inline-block;
        }
        .empty {
            padding: 28px 20px;
            color: #6b7280;
            text-align: center;
        }
        .aksi {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .small {
            padding: 9px 12px;
            border-radius: 10px;
            font-size: 0.92rem;
        }
        @media (max-width: 700px) {
            table, thead, tbody, th, td, tr { display: block; }
            thead { display: none; }
            tr { border-bottom: 1px solid #e5e7eb; }
            td { border: 0; padding: 10px 16px; }
            td::before {
                content: attr(data-label) ": ";
                font-weight: 700;
                color: #475569;
            }
            .searchbox input { min-width: 100%; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="topbar">
            <div class="title">
                <h1>Master Produk</h1>
                <p>Inventory Control SI-KASIR untuk Admin</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="/modules/laporan/penjualan.php">Kembali</a>
                <a class="btn btn-primary" href="/modules/produk/tambah.php">+ Tambah Produk</a>
            </div>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="flash success"><?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="flash error"><?php echo htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="panel">
            <div class="toolbar">
                <form class="searchbox" method="GET" action="">
                    <input type="text" name="q" placeholder="Cari nama produk..." value="<?php echo htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="btn btn-primary" type="submit">Cari</button>
                    <a class="btn btn-secondary" href="/modules/produk/index.php">Reset</a>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$produkList): ?>
                        <tr>
                            <td class="empty" colspan="5">Belum ada data produk.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produkList as $produk): ?>
                            <tr>
                                <td data-label="ID"><?php echo (int) $produk['id_produk']; ?></td>
                                <td data-label="Nama Produk"><?php echo htmlspecialchars($produk['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td data-label="Harga">Rp <?php echo number_format((float) $produk['harga_jual'], 2, ',', '.'); ?></td>
                                <td data-label="Stok">
                                    <?php if ((int) $produk['stok'] < 5): ?>
                                        <span class="critical">Stok Kritis: <?php echo (int) $produk['stok']; ?></span>
                                    <?php else: ?>
                                        <?php echo (int) $produk['stok']; ?>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Aksi">
                                    <div class="aksi">
                                        <a class="btn btn-warning small" href="/modules/produk/edit.php?id=<?php echo (int) $produk['id_produk']; ?>">Edit</a>
                                        <form method="POST" action="/modules/produk/hapus.php" onsubmit="return confirm('Yakin ingin menghapus produk ini?');" style="display:inline;">
                                            <input type="hidden" name="id_produk" value="<?php echo (int) $produk['id_produk']; ?>">
                                            <button class="btn btn-danger small" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
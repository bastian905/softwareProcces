<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireKasir();

$pdo = require __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function formatRupiah(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = (string) $_POST['action'];

    if ($action === 'add_cart') {
        $idProduk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
        $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);

        if (!$idProduk || !$qty || $qty < 1) {
            $_SESSION['flash_error'] = 'Data produk tidak lengkap!';
            header('Location: /modules/transaksi/index.php');
            exit;
        }

        $stmtProduk = $pdo->prepare('SELECT id_produk, nama_produk, harga_jual, stok FROM m_produk WHERE id_produk = :id_produk LIMIT 1');
        $stmtProduk->execute([':id_produk' => $idProduk]);
        $produk = $stmtProduk->fetch(PDO::FETCH_ASSOC);

        if (!$produk) {
            $_SESSION['flash_error'] = 'Data produk tidak lengkap!';
            header('Location: /modules/transaksi/index.php');
            exit;
        }

        $existingQty = (int) ($_SESSION['cart'][$idProduk]['qty'] ?? 0);
        $newQty = $existingQty + (int) $qty;

        if ($newQty > (int) $produk['stok']) {
            $_SESSION['flash_error'] = 'Stok ' . $produk['nama_produk'] . ' tidak mencukupi untuk transaksi ini.';
            header('Location: /modules/transaksi/index.php');
            exit;
        }

        $_SESSION['cart'][$idProduk] = [
            'id_produk' => (int) $produk['id_produk'],
            'nama_produk' => $produk['nama_produk'],
            'harga_jual' => (float) $produk['harga_jual'],
            'qty' => $newQty,
        ];

        $_SESSION['flash_success'] = 'Produk berhasil ditambahkan ke keranjang.';
        header('Location: /modules/transaksi/index.php');
        exit;
    }

    if ($action === 'remove_item') {
        $idProduk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);

        if ($idProduk && isset($_SESSION['cart'][$idProduk])) {
            unset($_SESSION['cart'][$idProduk]);
            $_SESSION['flash_success'] = 'Item berhasil dihapus dari keranjang.';
        }

        header('Location: /modules/transaksi/index.php');
        exit;
    }
}

$stmtDaftarProduk = $pdo->query('SELECT id_produk, nama_produk, harga_jual, stok FROM m_produk ORDER BY nama_produk ASC');
$daftarProduk = $stmtDaftarProduk->fetchAll(PDO::FETCH_ASSOC);

$totalBelanja = 0.0;
foreach ($_SESSION['cart'] as $item) {
    $totalBelanja += (float) $item['harga_jual'] * (int) $item['qty'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-KASIR | Transaksi Penjualan</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --line: #e5e7eb;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --danger: #ef4444;
            --warning: #f59e0b;
            --shadow: 0 18px 50px rgba(15, 23, 42, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top right, rgba(37, 99, 235, 0.12), transparent 25%),
                radial-gradient(circle at bottom left, rgba(245, 158, 11, 0.12), transparent 25%),
                var(--bg);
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
            margin-bottom: 24px;
        }

        .topbar h1 {
            margin: 0 0 6px;
            font-size: clamp(1.8rem, 4vw, 2.5rem);
        }

        .topbar p {
            margin: 0;
            color: var(--muted);
        }

        .badge-role {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary-dark);
            border: 1px solid rgba(37, 99, 235, 0.18);
            border-radius: 999px;
            padding: 10px 14px;
            font-weight: 700;
        }

        .grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 20px;
        }

        .card {
            background: var(--card);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 22px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.15rem;
        }

        .card-body {
            padding: 20px;
        }

        .flash {
            margin-bottom: 16px;
            padding: 14px 16px;
            border-radius: 14px;
            font-weight: 700;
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

        .field {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
        }

        input, select {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 14px;
            padding: 13px 14px;
            font-size: 1rem;
            outline: none;
            background: #fff;
        }

        input:focus, select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }

        .search-box {
            margin-bottom: 12px;
        }

        .row {
            display: grid;
            grid-template-columns: 1fr 140px auto;
            gap: 12px;
            align-items: end;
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
            transition: transform .15s ease, opacity .15s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-warning {
            background: var(--warning);
            color: #fff;
        }

        .btn-danger {
            background: var(--danger);
            color: #fff;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #111827;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            vertical-align: middle;
        }

        th {
            background: #f8fafc;
            color: #334155;
            font-size: 0.95rem;
        }

        .critical {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 999px;
            background: #fee2e2;
            color: #b91c1c;
            font-weight: 700;
        }

        .aksi {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 16px 18px;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.08), rgba(245, 158, 11, 0.08));
            border: 1px solid rgba(37, 99, 235, 0.12);
            margin-top: 18px;
        }

        .cart-total strong {
            font-size: 1.25rem;
        }

        .checkout-box {
            display: grid;
            gap: 14px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            font-size: 1rem;
            padding: 8px 0;
        }

        .summary-row strong {
            font-size: 1.1rem;
        }

        .empty {
            padding: 24px 16px;
            text-align: center;
            color: var(--muted);
        }

        .small-btn {
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 0.92rem;
        }

        .note {
            color: var(--muted);
            font-size: 0.92rem;
            line-height: 1.6;
        }

        @media (max-width: 1024px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 720px) {
            .row {
                grid-template-columns: 1fr;
            }

            .summary-row, .cart-total, .topbar, .card-header {
                align-items: flex-start;
                flex-direction: column;
            }

            th, td {
                padding: 12px 10px;
            }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="topbar">
            <div>
                <h1>Transaksi Penjualan</h1>
            </div>
            <div class="badge-role">Kasir Aktif: <?php echo htmlspecialchars($_SESSION['username'] ?? 'Kasir', ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="flash success"><?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="flash error"><?php echo htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="grid">
            <section class="card">
                <div class="card-header">
                    <h2>Keranjang Penjualan</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="" autocomplete="off">
                        <input type="hidden" name="action" value="add_cart">
                        <div class="field">
                            <label for="search_produk">Dropdown/Search Produk</label>
                            <input type="text" id="search_produk" class="search-box" placeholder="Cari nama produk, stok, atau harga..." oninput="filterProduk()">
                        </div>

                        <div class="row">
                            <div class="field" style="margin-bottom:0;">
                                <label for="id_produk">Pilih Produk</label>
                                <select id="id_produk" name="id_produk" required>
                                    <option value="">-- Pilih Produk --</option>
                                    <?php foreach ($daftarProduk as $produk): ?>
                                        <?php
                                            $searchData = strtolower($produk['nama_produk'] . ' ' . $produk['stok'] . ' ' . number_format((float) $produk['harga_jual'], 2, '.', ''));
                                            $labelProduk = $produk['nama_produk'] . ' | Stok: ' . $produk['stok'] . ' | ' . formatRupiah((float) $produk['harga_jual']);
                                        ?>
                                        <option value="<?php echo (int) $produk['id_produk']; ?>" data-search="<?php echo htmlspecialchars($searchData, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($labelProduk, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field" style="margin-bottom:0;">
                                <label for="qty">Qty</label>
                                <input type="number" id="qty" name="qty" min="1" value="1" required>
                            </div>

                            <button class="btn btn-primary" type="submit">Tambah ke Keranjang</button>
                        </div>
                    </form>

                    <div style="margin-top:22px;" class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Barang</th>
                                    <th>Harga Satuan</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($_SESSION['cart'])): ?>
                                    <tr>
                                        <td colspan="5" class="empty">Keranjang masih kosong.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($_SESSION['cart'] as $item): ?>
                                        <?php $subtotal = (float) $item['harga_jual'] * (int) $item['qty']; ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(formatRupiah((float) $item['harga_jual']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo (int) $item['qty']; ?></td>
                                            <td><?php echo htmlspecialchars(formatRupiah($subtotal), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <form method="POST" action="" onsubmit="return confirm('Hapus item ini dari keranjang?');">
                                                    <input type="hidden" name="action" value="remove_item">
                                                    <input type="hidden" name="id_produk" value="<?php echo (int) $item['id_produk']; ?>">
                                                    <button type="submit" class="btn btn-danger small-btn">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="cart-total">
                        <span>Total Belanja</span>
                        <strong><?php echo htmlspecialchars(formatRupiah($totalBelanja), ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                </div>
            </section>

            <aside class="card">
                <div class="card-header">
                    <h2>Pembayaran</h2>
                    <span class="note">Pastikan uang bayar mencukupi sebelum transaksi diselesaikan.</span>
                </div>
                <div class="card-body">
                    <div class="checkout-box">
                        <div class="summary-row">
                            <span>Jumlah Item</span>
                            <strong><?php echo array_sum(array_map(static fn ($item) => (int) $item['qty'], $_SESSION['cart'])); ?></strong>
                        </div>

                        <div class="summary-row">
                            <span>Total Tagihan</span>
                            <strong><?php echo htmlspecialchars(formatRupiah($totalBelanja), ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>

                        <form method="POST" action="/modules/transaksi/simpan.php">
                            <div class="field">
                                <label for="uang_bayar">Nominal Uang Bayar</label>
                                <input type="text" id="uang_bayar" name="uang_bayar" inputmode="numeric" placeholder="Masukkan nominal dari pelanggan" required>
                            </div>

                            <button type="submit" class="btn btn-primary" <?php echo empty($_SESSION['cart']) ? 'disabled' : ''; ?>>Selesaikan Transaksi</button>
                        </form>

                        <div class="note">
                            Validasi otomatis akan menolak transaksi jika stok tidak cukup atau uang bayar kurang dari total tagihan.
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script>
        function filterProduk() {
            const query = document.getElementById('search_produk').value.toLowerCase().trim();
            const select = document.getElementById('id_produk');
            const options = select.options;

            for (let i = 1; i < options.length; i++) {
                const option = options[i];
                const searchable = option.dataset.search || '';
                option.hidden = query !== '' && !searchable.includes(query);
            }

            if (select.selectedOptions.length > 0 && select.selectedOptions[0].hidden) {
                select.value = '';
            }
        }
    </script>
</body>
</html>
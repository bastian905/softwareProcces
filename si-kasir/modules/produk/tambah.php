<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireAdmin();

$pdo = require __DIR__ . '/../../config/database.php';

$errorMessage = '';
$namaProduk = '';
$hargaJual = '';
$stokAwal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaProduk = trim($_POST['nama_produk'] ?? '');
    $hargaInput = trim($_POST['harga_jual'] ?? '');
    $stokAwal = trim($_POST['stok_awal'] ?? '');

    $hargaSanitized = preg_replace('/[^0-9]/', '', $hargaInput);
    $stokValid = filter_var($stokAwal, FILTER_VALIDATE_INT);

    if ($namaProduk === '' || $hargaInput === '' || $stokAwal === '') {
        $errorMessage = 'Data produk tidak lengkap!';
    } elseif ($hargaSanitized === '' || (float) $hargaSanitized < 0) {
        $errorMessage = 'Harga harus berupa angka positif!';
    } elseif ($stokValid === false || $stokValid < 0) {
        $errorMessage = 'Data produk tidak lengkap!';
    } else {
        try {
            $pdo->beginTransaction();

            $stmtProduk = $pdo->prepare('INSERT INTO m_produk (nama_produk, harga_jual, stok) VALUES (:nama_produk, :harga_jual, :stok)');
            $stmtProduk->execute([
                ':nama_produk' => $namaProduk,
                ':harga_jual' => (float) $hargaSanitized,
                ':stok' => (int) $stokValid,
            ]);

            $idProduk = (int) $pdo->lastInsertId();

            $stmtLog = $pdo->prepare('INSERT INTO t_log_stok (id_produk, jumlah, tipe, keterangan) VALUES (:id_produk, :jumlah, :tipe, :keterangan)');
            $stmtLog->execute([
                ':id_produk' => $idProduk,
                ':jumlah' => (int) $stokValid,
                ':tipe' => 'Masuk',
                ':keterangan' => 'Stok awal produk baru',
            ]);

            $pdo->commit();

            $_SESSION['flash_success'] = 'Produk berhasil ditambahkan.';
            header('Location: /modules/produk/index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errorMessage = 'Gagal menyimpan produk: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; color: #111827; }
        .wrap { max-width: 760px; margin: 0 auto; padding: 32px 20px 48px; }
        .card { background: #fff; border-radius: 20px; box-shadow: 0 14px 40px rgba(15,23,42,.08); padding: 24px; }
        h1 { margin: 0 0 18px; }
        .alert { padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; }
        .error { background: #fee2e2; color: #991b1b; }
        .field { margin-bottom: 16px; }
        label { display: block; margin-bottom: 8px; font-weight: 700; }
        input { width: 100%; padding: 12px 14px; border-radius: 12px; border: 1px solid #d1d5db; box-sizing: border-box; }
        .row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        .btn { border: 0; border-radius: 12px; padding: 12px 16px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-block; }
        .primary { background: #2563eb; color: #fff; }
        .secondary { background: #e5e7eb; color: #111827; }
        @media (max-width: 640px) { .row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="card">
            <h1>Tambah Produk</h1>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert error"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="field">
                    <label for="nama_produk">Nama Produk</label>
                    <input type="text" id="nama_produk" name="nama_produk" value="<?php echo htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="row">
                    <div class="field">
                        <label for="harga_jual">Harga Jual</label>
                        <input type="text" id="harga_jual" name="harga_jual" value="<?php echo htmlspecialchars($hargaJual, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Contoh: 15000">
                    </div>
                    <div class="field">
                        <label for="stok_awal">Stok Awal</label>
                        <input type="number" id="stok_awal" name="stok_awal" min="0" value="<?php echo htmlspecialchars($stokAwal, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div class="actions">
                    <button class="btn primary" type="submit">Simpan</button>
                    <a class="btn secondary" href="/modules/produk/index.php">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
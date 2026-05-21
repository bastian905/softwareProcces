<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireAdmin();

$pdo = require __DIR__ . '/../../config/database.php';

$idProduk = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idProduk === false || $idProduk === null) {
    $idProduk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
}

if (!$idProduk) {
    $_SESSION['flash_error'] = 'Produk tidak ditemukan.';
    header('Location: /modules/produk/index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id_produk, nama_produk, harga_jual, stok FROM m_produk WHERE id_produk = :id_produk LIMIT 1');
$stmt->execute([':id_produk' => $idProduk]);
$produk = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produk) {
    $_SESSION['flash_error'] = 'Produk tidak ditemukan.';
    header('Location: /modules/produk/index.php');
    exit;
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hargaInput = trim($_POST['harga_jual'] ?? '');
    $stokInput = trim($_POST['stok'] ?? '');

    $hargaSanitized = preg_replace('/[^0-9]/', '', $hargaInput);
    $stokBaru = filter_var($stokInput, FILTER_VALIDATE_INT);

    if ($hargaInput === '' || $stokInput === '') {
        $errorMessage = 'Data produk tidak lengkap!';
    } elseif ($hargaSanitized === '' || (float) $hargaSanitized < 0) {
        $errorMessage = 'Harga harus berupa angka positif!';
    } elseif ($stokBaru === false || $stokBaru < 0) {
        $errorMessage = 'Data produk tidak lengkap!';
    } else {
        try {
            $pdo->beginTransaction();

            $stmtUpdate = $pdo->prepare('UPDATE m_produk SET harga_jual = :harga_jual, stok = :stok WHERE id_produk = :id_produk');
            $stmtUpdate->execute([
                ':harga_jual' => (float) $hargaSanitized,
                ':stok' => (int) $stokBaru,
                ':id_produk' => $idProduk,
            ]);

            $stokLama = (int) $produk['stok'];
            $selisih = (int) $stokBaru - $stokLama;

            if ($selisih !== 0) {
                $stmtLog = $pdo->prepare('INSERT INTO t_log_stok (id_produk, jumlah, tipe, keterangan) VALUES (:id_produk, :jumlah, :tipe, :keterangan)');
                $stmtLog->execute([
                    ':id_produk' => $idProduk,
                    ':jumlah' => abs($selisih),
                    ':tipe' => $selisih > 0 ? 'Masuk' : 'Keluar',
                    ':keterangan' => 'Penyesuaian stok manual (Stock Opname)',
                ]);
            }

            $pdo->commit();

            $_SESSION['flash_success'] = 'Produk berhasil diperbarui.';
            header('Location: /modules/produk/index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errorMessage = 'Gagal memperbarui produk: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; color: #111827; }
        .wrap { max-width: 760px; margin: 0 auto; padding: 32px 20px 48px; }
        .card { background: #fff; border-radius: 20px; box-shadow: 0 14px 40px rgba(15,23,42,.08); padding: 24px; }
        h1 { margin: 0 0 8px; }
        .meta { color: #6b7280; margin-bottom: 18px; }
        .alert { padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; }
        .error { background: #fee2e2; color: #991b1b; }
        .field { margin-bottom: 16px; }
        label { display: block; margin-bottom: 8px; font-weight: 700; }
        input { width: 100%; padding: 12px 14px; border-radius: 12px; border: 1px solid #d1d5db; box-sizing: border-box; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        .btn { border: 0; border-radius: 12px; padding: 12px 16px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-block; }
        .primary { background: #2563eb; color: #fff; }
        .secondary { background: #e5e7eb; color: #111827; }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="wrap">
        <div class="card">
            <h1>Edit Produk</h1>
            <div class="meta"><?php echo htmlspecialchars($produk['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></div>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert error"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="id_produk" value="<?php echo (int) $produk['id_produk']; ?>">

                <div class="field">
                    <label for="nama_produk">Nama Produk</label>
                    <input type="text" id="nama_produk" value="<?php echo htmlspecialchars($produk['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
                </div>

                <div class="field">
                    <label for="harga_jual">Harga Jual</label>
                    <input type="text" id="harga_jual" name="harga_jual" value="<?php echo htmlspecialchars((string) $produk['harga_jual'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="field">
                    <label for="stok">Stok (Stock Opname)</label>
                    <input type="number" id="stok" name="stok" min="0" value="<?php echo (int) $produk['stok']; ?>">
                </div>

                <div class="actions">
                    <button class="btn primary" type="submit">Simpan Perubahan</button>
                    <a class="btn secondary" href="/modules/produk/index.php">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
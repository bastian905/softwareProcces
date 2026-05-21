<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireKasir();

$pdo = require __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /modules/transaksi/index.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['flash_error'] = 'Keranjang masih kosong.';
    header('Location: /modules/transaksi/index.php');
    exit;
}

$bayarInput = trim($_POST['uang_bayar'] ?? '');
$bayarSanitized = preg_replace('/[^0-9]/', '', $bayarInput);
$uangBayar = $bayarSanitized === '' ? 0.0 : (float) $bayarSanitized;

$cart = $_SESSION['cart'];
$totalBelanja = 0.0;
foreach ($cart as $item) {
    $totalBelanja += (float) $item['harga_jual'] * (int) $item['qty'];
}

if ($uangBayar < $totalBelanja) {
    $_SESSION['flash_error'] = 'Uang bayar kurang dari total tagihan.';
    header('Location: /modules/transaksi/index.php');
    exit;
}

function generateNomorNota(PDO $pdo): string
{
    for ($i = 0; $i < 10; $i++) {
        $nomorNota = 'PJN' . date('Ymd') . random_int(1000, 9999);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM t_penjualan WHERE nomor_nota = :nomor_nota');
        $stmt->execute([':nomor_nota' => $nomorNota]);

        if ((int) $stmt->fetchColumn() === 0) {
            return $nomorNota;
        }
    }

    throw new RuntimeException('Transaksi sudah diproses sebelumnya.');
}

try {
    $pdo->beginTransaction();

    $cartTerkunci = [];

    foreach ($cart as $item) {
        $stmtProduk = $pdo->prepare('SELECT id_produk, nama_produk, harga_jual, stok FROM m_produk WHERE id_produk = :id_produk LIMIT 1 FOR UPDATE');
        $stmtProduk->execute([':id_produk' => $item['id_produk']]);
        $produk = $stmtProduk->fetch(PDO::FETCH_ASSOC);

        if (!$produk) {
            throw new RuntimeException('Data produk tidak ditemukan.');
        }

        $qtyDiminta = (int) $item['qty'];

        if ((int) $produk['stok'] < $qtyDiminta) {
            throw new RuntimeException('Stok ' . $produk['nama_produk'] . ' tidak mencukupi untuk transaksi ini.');
        }

        $cartTerkunci[] = [
            'id_produk' => (int) $produk['id_produk'],
            'nama_produk' => $produk['nama_produk'],
            'harga_jual' => (float) $item['harga_jual'],
            'qty' => $qtyDiminta,
        ];
    }

    $nomorNota = generateNomorNota($pdo);
    $tglTransaksi = date('Y-m-d H:i:s');

    $stmtHeader = $pdo->prepare('INSERT INTO t_penjualan (nomor_nota, tgl_transaksi, total_bayar, id_user) VALUES (:nomor_nota, :tgl_transaksi, :total_bayar, :id_user)');
    $stmtHeader->execute([
        ':nomor_nota' => $nomorNota,
        ':tgl_transaksi' => $tglTransaksi,
        ':total_bayar' => $totalBelanja,
        ':id_user' => (int) $_SESSION['id_user'],
    ]);

    $idPenjualan = (int) $pdo->lastInsertId();

    foreach ($cartTerkunci as $item) {
        $subtotal = (float) $item['harga_jual'] * (int) $item['qty'];

        $stmtDetail = $pdo->prepare('INSERT INTO t_penjualan_detail (id_penjualan, id_produk, qty, subtotal) VALUES (:id_penjualan, :id_produk, :qty, :subtotal)');
        $stmtDetail->execute([
            ':id_penjualan' => $idPenjualan,
            ':id_produk' => $item['id_produk'],
            ':qty' => $item['qty'],
            ':subtotal' => $subtotal,
        ]);

        $stmtUpdate = $pdo->prepare('UPDATE m_produk SET stok = stok - :qty WHERE id_produk = :id_produk');
        $stmtUpdate->execute([
            ':qty' => $item['qty'],
            ':id_produk' => $item['id_produk'],
        ]);

        $stmtLog = $pdo->prepare('INSERT INTO t_log_stok (id_produk, jumlah, tipe, keterangan) VALUES (:id_produk, :jumlah, :tipe, :keterangan)');
        $stmtLog->execute([
            ':id_produk' => $item['id_produk'],
            ':jumlah' => $item['qty'],
            ':tipe' => 'Keluar',
            ':keterangan' => 'Penjualan Nota #' . $nomorNota,
        ]);
    }

    $pdo->commit();

    $kembalian = $uangBayar - $totalBelanja;
    $_SESSION['last_receipt'] = [
        'nota' => $nomorNota,
        'bayar' => $uangBayar,
        'kembalian' => $kembalian,
    ];

    unset($_SESSION['cart']);

    header('Location: /modules/transaksi/nota.php?nota=' . urlencode($nomorNota));
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $message = $e->getMessage();

    if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
        $message = 'Transaksi sudah diproses sebelumnya.';
    }

    $_SESSION['flash_error'] = $message;
    header('Location: /modules/transaksi/index.php');
    exit;
}
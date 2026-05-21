<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth_helper.php';
requireAdmin();

$pdo = require __DIR__ . '/../../config/database.php';

$idProduk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);

if (!$idProduk) {
    $_SESSION['flash_error'] = 'Produk tidak ditemukan.';
    header('Location: /modules/produk/index.php');
    exit;
}

try {
    $stmtRiwayat = $pdo->prepare('SELECT COUNT(*) FROM t_penjualan_detail WHERE id_produk = :id_produk');
    $stmtRiwayat->execute([':id_produk' => $idProduk]);

    $sudahDipakai = (int) $stmtRiwayat->fetchColumn();

    if ($sudahDipakai > 0) {
        $_SESSION['flash_error'] = 'Produk tidak dapat dihapus karena sudah ada dalam riwayat transaksi.';
        header('Location: /modules/produk/index.php');
        exit;
    }

    $stmtDelete = $pdo->prepare('DELETE FROM m_produk WHERE id_produk = :id_produk');
    $stmtDelete->execute([':id_produk' => $idProduk]);

    $_SESSION['flash_success'] = 'Produk berhasil dihapus.';
    header('Location: /modules/produk/index.php');
    exit;
} catch (Throwable $e) {
    $_SESSION['flash_error'] = 'Gagal menghapus produk: ' . $e->getMessage();
    header('Location: /modules/produk/index.php');
    exit;
}
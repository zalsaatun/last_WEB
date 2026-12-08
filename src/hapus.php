<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

Database::startSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Database::setFlash('warning', 'Penghapusan jadwal hanya dapat dilakukan melalui permintaan POST.');
    header('Location: index.php');
    exit;
}

if (!Database::verifyCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Permintaan Ditolak — Klinik Kampus Unhas</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
      <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
      <header class="navigasi">
        <a class="navigasi__merek" href="index.php">Klinik Kampus Unhas</a>
        <nav aria-label="Navigasi utama">
          <ul class="navigasi__daftar">
            <li><a class="navigasi__tautan" href="index.php">Beranda</a></li>
            <li><a class="navigasi__tautan" href="item-form.php">Tambah Jadwal</a></li>
            <li><a class="navigasi__tautan" href="transaksi.php">Buat Janji</a></li>
            <li><a class="navigasi__tautan" href="riwayat.php">Riwayat</a></li>
          </ul>
        </nav>
      </header>
      <div class="wadah-halaman">
        <div class="alert alert-danger" role="alert">
          <h1 class="h5 fw-bold mb-2">403 — Token CSRF Tidak Valid</h1>
          <p class="mb-3">Permintaan penghapusan ditolak karena token keamanan tidak sesuai. Tidak ada data jadwal yang berubah.</p>
          <a href="index.php" class="btn btn-primary btn-sm">Kembali ke Beranda</a>
        </div>
      </div>
    </body>
    </html>
    <?php
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    Database::setFlash('danger', 'ID jadwal praktik tidak valid.');
    header('Location: index.php');
    exit;
}

try {
    $pdo = (new Database())->getConnection();

    // Pastikan jadwal ada
    $stmtCheck = $pdo->prepare('SELECT id, nama_jadwal FROM jadwal_praktik WHERE id = ?');
    $stmtCheck->execute([$id]);
    $jadwal = $stmtCheck->fetch();

    if (!$jadwal) {
        Database::setFlash('danger', 'Jadwal praktik tidak ditemukan.');
        header('Location: index.php');
        exit;
    }

    // Tolak penghapusan bila jadwal masih memiliki transaksi janji temu
    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM janji_temu WHERE jadwal_id = ?');
    $stmtCount->execute([$id]);
    $jumlahTransaksi = (int) $stmtCount->fetchColumn();

    if ($jumlahTransaksi > 0) {
        Database::setFlash(
            'danger',
            'Jadwal "' . $jadwal['nama_jadwal'] . '" tidak dapat dihapus karena masih memiliki '
            . $jumlahTransaksi . ' riwayat janji temu.'
        );
        header('Location: index.php');
        exit;
    }

    $stmtDel = $pdo->prepare('DELETE FROM jadwal_praktik WHERE id = ?');
    $stmtDel->execute([$id]);
    Database::setFlash('success', 'Jadwal praktik "' . $jadwal['nama_jadwal'] . '" berhasil dihapus.');
} catch (PDOException $e) {
    // Pengaman lapis kedua dari constraint FOREIGN KEY ON DELETE RESTRICT
    Database::setFlash('danger', 'Jadwal tidak dapat dihapus karena masih terhubung dengan data janji temu.');
}

header('Location: index.php');
exit;

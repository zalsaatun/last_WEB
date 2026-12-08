<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

Database::startSession();
$csrf = Database::csrfToken();
$flash = Database::getFlash();

$errors = [];
$riwayat = [];
$totalAktif = 0;
$totalSelesai = 0;

try {
    $pdo = (new Database())->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!Database::verifyCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            http_response_code(403);
            $errors[] = 'Token CSRF tidak valid. Status janji temu tidak diubah.';
        } else {
            $janjiId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($janjiId === false || $janjiId === null || $janjiId <= 0) {
                $errors[] = 'ID janji temu tidak valid.';
            } else {
                $stmtCek = $pdo->prepare('SELECT id, status FROM janji_temu WHERE id = ?');
                $stmtCek->execute([$janjiId]);
                $dataJanji = $stmtCek->fetch();

                if (!$dataJanji) {
                    $errors[] = 'Data janji temu tidak ditemukan.';
                } elseif ($dataJanji['status'] === 'selesai') {
                    $errors[] = 'Janji temu ini sudah berstatus selesai.';
                } else {
                    // Ubah status menjadi selesai; kuota sesi tidak dikembalikan karena sesi pemeriksaan telah terpakai
                    $stmtSelesai = $pdo->prepare(
                        "UPDATE janji_temu SET status = 'selesai' WHERE id = ? AND status = 'aktif'"
                    );
                    $stmtSelesai->execute([$janjiId]);
                    Database::setFlash('success', 'Janji temu #' . $janjiId . ' telah ditandai selesai diperiksa.');
                    header('Location: riwayat.php');
                    exit;
                }
            }
        }
    }

    // Query INNER JOIN antara janji_temu, jadwal_praktik, poli, dan mahasiswa
    $stmt = $pdo->prepare(
        'SELECT jt.id, jt.tanggal_daftar, jt.keluhan, jt.status,
                m.nim, m.nama AS nama_mahasiswa, m.prodi,
                jp.nama_jadwal, jp.nama_dokter,
                p.nama_poli
         FROM janji_temu AS jt
         INNER JOIN jadwal_praktik AS jp ON jt.jadwal_id = jp.id
         INNER JOIN poli AS p ON jp.poli_id = p.id
         INNER JOIN mahasiswa AS m ON jt.mahasiswa_id = m.id
         ORDER BY jt.tanggal_daftar DESC, jt.id DESC'
    );
    $stmt->execute();
    $riwayat = $stmt->fetchAll();

    foreach ($riwayat as $row) {
        if ($row['status'] === 'aktif') {
            $totalAktif++;
        } elseif ($row['status'] === 'selesai') {
            $totalSelesai++;
        }
    }
} catch (Throwable $e) {
    $errors[] = 'Gagal memuat riwayat janji temu dari basis data.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat Janji Temu — Klinik Kampus Unhas</title>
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
        <li><a class="navigasi__tautan navigasi__tautan--aktif" href="riwayat.php">Riwayat</a></li>
      </ul>
    </nav>
  </header>

  <div class="wadah-halaman">
    <div class="tata-letak">
      <aside class="panel-samping">
        <section class="kotak-panel">
          <h2 class="kotak-panel__judul">Ringkasan Riwayat</h2>
          <ul class="ringkasan">
            <li class="ringkasan__baris">
              <span>Total Janji</span>
              <span class="ringkasan__nilai"><?= count($riwayat) ?></span>
            </li>
            <li class="ringkasan__baris">
              <span>Sedang Berjalan</span>
              <span class="ringkasan__nilai"><?= $totalAktif ?></span>
            </li>
            <li class="ringkasan__baris">
              <span>Selesai Diperiksa</span>
              <span class="ringkasan__nilai"><?= $totalSelesai ?></span>
            </li>
          </ul>
          <div class="d-grid gap-2 mt-3">
            <a href="transaksi.php" class="btn btn-primary btn-sm">+ Buat Janji Baru</a>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Beranda</a>
          </div>
        </section>
      </aside>

      <main class="konten-utama">
        <?php if ($flash !== null): ?>
          <div class="alert alert-<?= Database::e($flash['type']) ?> mb-0" role="alert">
            <?= Database::e($flash['message']) ?>
          </div>
        <?php endif; ?>

        <?php if (count($errors) > 0): ?>
          <div class="alert alert-danger mb-0" role="alert">
            <?php foreach ($errors as $err): ?>
              <div><?= Database::e($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <section class="kotak-panel">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h1 class="h4 fw-bold mb-0">Riwayat Janji Temu Klinik</h1>
            <a href="transaksi.php" class="btn btn-primary btn-sm">+ Catat Janji</a>
          </div>

          <?php if (count($riwayat) === 0): ?>
            <p class="text-muted mb-0">Belum ada data janji temu yang tercatat.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>#</th>
                    <th>Tanggal</th>
                    <th>Mahasiswa</th>
                    <th>Jadwal &amp; Poli</th>
                    <th>Keluhan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($riwayat as $row): ?>
                    <?php
                    $statusRaw = (string) $row['status'];
                    $labelStatus = match ($statusRaw) {
                        'aktif' => 'Sedang berjalan',
                        'selesai' => 'Selesai diperiksa',
                        default => 'Tidak diketahui',
                    };
                    $kelasBadge = match ($statusRaw) {
                        'aktif' => 'text-bg-primary',
                        'selesai' => 'text-bg-success',
                        default => 'text-bg-secondary',
                    };
                    ?>
                    <tr>
                      <td><?= (int) $row['id'] ?></td>
                      <td class="small text-nowrap"><?= Database::e((string) $row['tanggal_daftar']) ?></td>
                      <td>
                        <div class="fw-semibold"><?= Database::e((string) $row['nama_mahasiswa']) ?></div>
                        <div class="small text-muted"><?= Database::e((string) $row['nim']) ?> &middot; <?= Database::e((string) $row['prodi']) ?></div>
                      </td>
                      <td>
                        <div class="fw-semibold"><?= Database::e((string) $row['nama_jadwal']) ?></div>
                        <div class="small text-muted"><?= Database::e((string) $row['nama_poli']) ?> &middot; <?= Database::e((string) $row['nama_dokter']) ?></div>
                      </td>
                      <td class="small"><?= Database::e((string) $row['keluhan']) ?></td>
                      <td>
                        <span class="badge <?= $kelasBadge ?>"><?= Database::e($labelStatus) ?></span>
                      </td>
                      <td class="text-end text-nowrap">
                        <?php if ($statusRaw === 'aktif'): ?>
                          <form method="post" action="riwayat.php" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= Database::e($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Selesaikan</button>
                          </form>
                        <?php else: ?>
                          <span class="text-muted small">Selesai</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </main>
    </div>
  </div>

  <footer class="kaki">
    Klinik Kampus Unhas &middot; Final Project Pemrograman Website &middot; Zalsabila Tun N (D121241082)
  </footer>
</body>
</html>

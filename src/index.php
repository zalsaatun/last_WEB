<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Item.php';

Database::startSession();
$csrf = Database::csrfToken();
$flash = Database::getFlash();

$q = trim((string) ($_GET['q'] ?? ''));
$items = [];
$ringkasan = [
    'total_jadwal' => 0,
    'total_kuota' => 0,
    'janji_aktif' => 0,
];
$dbError = null;

try {
    $pdo = (new Database())->getConnection();

    // Statistik ringkas untuk panel samping
    $stmtStatJadwal = $pdo->prepare('SELECT COUNT(*) AS total_jadwal, COALESCE(SUM(kuota), 0) AS total_kuota FROM jadwal_praktik');
    $stmtStatJadwal->execute();
    $statJadwal = $stmtStatJadwal->fetch();

    $stmtStatAktif = $pdo->prepare("SELECT COUNT(*) AS janji_aktif FROM janji_temu WHERE status = 'aktif'");
    $stmtStatAktif->execute();
    $statAktif = $stmtStatAktif->fetch();
    if ($statJadwal) {
        $ringkasan['total_jadwal'] = (int) $statJadwal['total_jadwal'];
        $ringkasan['total_kuota'] = (int) $statJadwal['total_kuota'];
    }
    if ($statAktif) {
        $ringkasan['janji_aktif'] = (int) $statAktif['janji_aktif'];
    }

    // Daftar jadwal dengan pencarian LIKE memakai prepared statement
    if ($q !== '') {
        $stmt = $pdo->prepare(
            'SELECT jp.id, jp.poli_id, jp.nama_jadwal, jp.nama_dokter, jp.hari_jam, jp.kuota, jp.gambar, p.nama_poli
             FROM jadwal_praktik AS jp
             INNER JOIN poli AS p ON jp.poli_id = p.id
             WHERE jp.nama_jadwal LIKE :q1 OR jp.nama_dokter LIKE :q2 OR p.nama_poli LIKE :q3
             ORDER BY jp.id ASC'
        );
        $like = '%' . $q . '%';
        $stmt->execute([
            ':q1' => $like,
            ':q2' => $like,
            ':q3' => $like,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT jp.id, jp.poli_id, jp.nama_jadwal, jp.nama_dokter, jp.hari_jam, jp.kuota, jp.gambar, p.nama_poli
             FROM jadwal_praktik AS jp
             INNER JOIN poli AS p ON jp.poli_id = p.id
             ORDER BY jp.id ASC'
        );
        $stmt->execute();
    }

    foreach ($stmt->fetchAll() as $row) {
        $items[] = Item::fromRow($row);
    }
} catch (Throwable $e) {
    $dbError = 'Gagal terhubung ke basis data. Pastikan layanan MySQL aktif dan konfigurasi di Database.php sudah benar.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beranda — Janji Temu Klinik Kampus</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="navigasi">
    <a class="navigasi__merek" href="index.php">Klinik Kampus Unhas</a>
    <nav aria-label="Navigasi utama">
      <ul class="navigasi__daftar">
        <li><a class="navigasi__tautan navigasi__tautan--aktif" href="index.php">Beranda</a></li>
        <li><a class="navigasi__tautan" href="item-form.php">Tambah Jadwal</a></li>
        <li><a class="navigasi__tautan" href="transaksi.php">Buat Janji</a></li>
        <li><a class="navigasi__tautan" href="riwayat.php">Riwayat</a></li>
      </ul>
    </nav>
  </header>

  <div class="wadah-halaman">
    <div class="tata-letak">
      <aside class="panel-samping">
        <section class="kotak-panel">
          <h2 class="kotak-panel__judul">Cari Jadwal Praktik</h2>
          <form method="get" action="index.php" class="d-grid gap-2">
            <label for="q" class="form-label small mb-0">Nama jadwal, dokter, atau poli</label>
            <input
              type="search"
              id="q"
              name="q"
              class="form-control form-control-sm"
              placeholder="Contoh: Gigi, Umum, Ahmad"
              value="<?= Database::e($q) ?>"
            >
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Cari</button>
              <?php if ($q !== ''): ?>
                <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset</a>
              <?php endif; ?>
            </div>
          </form>
        </section>

        <section class="kotak-panel">
          <h2 class="kotak-panel__judul">Ringkasan Layanan</h2>
          <ul class="ringkasan">
            <li class="ringkasan__baris">
              <span>Total Jadwal</span>
              <span class="ringkasan__nilai"><?= $ringkasan['total_jadwal'] ?></span>
            </li>
            <li class="ringkasan__baris">
              <span>Total Kuota Sisa</span>
              <span class="ringkasan__nilai"><?= $ringkasan['total_kuota'] ?></span>
            </li>
            <li class="ringkasan__baris">
              <span>Janji Aktif</span>
              <span class="ringkasan__nilai"><?= $ringkasan['janji_aktif'] ?></span>
            </li>
            <li class="ringkasan__baris">
              <span>Batas / Mahasiswa</span>
              <span class="ringkasan__nilai"><?= Database::MAX_JANJI_AKTIF ?> aktif</span>
            </li>
          </ul>
          <div class="d-grid gap-2 mt-3">
            <a href="transaksi.php" class="btn btn-primary btn-sm">+ Buat Janji Temu</a>
            <a href="item-form.php" class="btn btn-outline-primary btn-sm">+ Tambah Jadwal</a>
          </div>
        </section>
      </aside>

      <main class="konten-utama">
        <?php if ($flash !== null): ?>
          <div class="alert alert-<?= Database::e($flash['type']) ?> mb-0" role="alert">
            <?= Database::e($flash['message']) ?>
          </div>
        <?php endif; ?>

        <?php if ($dbError !== null): ?>
          <div class="alert alert-danger mb-0" role="alert">
            <?= Database::e($dbError) ?>
          </div>
        <?php endif; ?>

        <section class="hero">
          <picture>
            <source media="(min-width: 768px)" srcset="media/hero-desktop.webp" type="image/webp">
            <source media="(max-width: 767px)" srcset="media/hero-mobile.webp" type="image/webp">
            <img
              src="media/hero-fallback.jpg"
              alt="Ruang resepsionis dan ruang tunggu Klinik Kampus Universitas Hasanuddin"
              class="hero__gambar"
              width="1200"
              height="420"
            >
          </picture>
          <div class="hero__lapisan">
            <h1 class="hero__judul">Layanan Janji Temu Klinik Kampus</h1>
            <p class="hero__subjudul">
              Kelola jadwal praktik dokter, catat janji temu atas nama mahasiswa (maksimal <?= Database::MAX_JANJI_AKTIF ?> janji aktif per mahasiswa), dan pantau riwayat pemeriksaan.
            </p>
          </div>
        </section>

        <section class="media-layanan">
          <h2 class="media-layanan__judul">Panduan Singkat Alur Layanan Klinik</h2>
          <p class="media-layanan__deskripsi">
            Simak ringkasan alur pendaftaran janji temu di Poli Umum, Poli Gigi, serta Poli Kesehatan Mental &amp; Konseling.
          </p>
          <video controls preload="metadata" class="media-layanan__pemutar">
            <source src="media/info-klinik.mp4" type="video/mp4">
            <source src="media/info-klinik.webm" type="video/webm">
            Peramban Anda belum mendukung pemutar video HTML5.
          </video>
        </section>

        <section>
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0">
              Daftar Jadwal Praktik
              <?php if ($q !== ''): ?>
                <span class="text-muted fw-normal fs-6">— hasil untuk &ldquo;<?= Database::e($q) ?>&rdquo;</span>
              <?php endif; ?>
            </h2>
            <span class="badge text-bg-light border text-dark"><?= count($items) ?> jadwal ditemukan</span>
          </div>

          <?php if (count($items) === 0): ?>
            <div class="alert alert-warning mb-0" role="alert">
              Tidak ada jadwal praktik yang cocok dengan kata kunci <strong><?= Database::e($q) ?></strong>.
            </div>
          <?php else: ?>
            <div class="daftar-kartu">
              <?php foreach ($items as $item): ?>
                <?php
                $kelasKartu = $item->isHabis() ? 'kartu kartu--habis' : 'kartu';
                ?>
                <article class="<?= $kelasKartu ?>">
                  <img
                    src="media/<?= Database::e($item->getGambar()) ?>"
                    alt="Ilustrasi ruang <?= Database::e($item->getNamaPoli()) ?>"
                    class="kartu__gambar"
                    loading="lazy"
                    width="600"
                    height="400"
                  >
                  <div class="kartu__isi">
                    <span class="kartu__poli"><?= Database::e($item->getNamaPoli()) ?></span>
                    <h3 class="kartu__judul"><?= Database::e($item->getNamaJadwal()) ?></h3>
                    <p class="kartu__meta"><strong>Dokter:</strong> <?= Database::e($item->getNamaDokter()) ?></p>
                    <p class="kartu__meta"><strong>Jadwal:</strong> <?= Database::e($item->getHariJam()) ?></p>
                    <p class="kartu__kuota">
                      <?php if ($item->isHabis()): ?>
                        Kuota habis (0 tersisa)
                      <?php else: ?>
                        Sisa kuota: <?= $item->getKuota() ?> pasien
                      <?php endif; ?>
                    </p>
                    <div class="kartu__aksi">
                      <?php if ($item->isHabis()): ?>
                        <button type="button" class="btn btn-secondary btn-sm" disabled>Penuh</button>
                      <?php else: ?>
                        <a href="transaksi.php?jadwal_id=<?= $item->getId() ?>" class="btn btn-primary btn-sm">Buat Janji</a>
                      <?php endif; ?>
                      <a href="item-form.php?id=<?= $item->getId() ?>" class="btn btn-outline-primary btn-sm">Ubah</a>
                      <form method="post" action="hapus.php" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus jadwal ini?');">
                        <input type="hidden" name="csrf_token" value="<?= Database::e($csrf) ?>">
                        <input type="hidden" name="id" value="<?= $item->getId() ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                      </form>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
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

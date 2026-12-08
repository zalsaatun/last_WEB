<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

Database::startSession();
$csrf = Database::csrfToken();
$flash = Database::getFlash();

$errors = [];
$mahasiswaList = [];
$jadwalList = [];

$selectedMahasiswa = (int) ($_POST['mahasiswa_id'] ?? 0);
$selectedJadwal = (int) ($_POST['jadwal_id'] ?? ($_GET['jadwal_id'] ?? 0));
$keluhan = trim((string) ($_POST['keluhan'] ?? ''));

try {
    $pdo = (new Database())->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!Database::verifyCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            http_response_code(403);
            $errors[] = 'Token CSRF tidak valid. Transaksi ditolak dan tidak ada data yang berubah.';
        } else {
            if ($selectedMahasiswa <= 0) {
                $errors[] = 'Mahasiswa wajib dipilih.';
            }
            if ($selectedJadwal <= 0) {
                $errors[] = 'Jadwal praktik wajib dipilih.';
            }
            if ($keluhan === '' || mb_strlen($keluhan) > 255) {
                $errors[] = 'Keluhan singkat wajib diisi (maksimal 255 karakter).';
            }

            if (count($errors) === 0) {
                // Pastikan mahasiswa benar-benar ada
                $stmtMhs = $pdo->prepare('SELECT id, nim, nama FROM mahasiswa WHERE id = ?');
                $stmtMhs->execute([$selectedMahasiswa]);
                $mhs = $stmtMhs->fetch();
                if (!$mhs) {
                    $errors[] = 'Data mahasiswa yang dipilih tidak ditemukan.';
                }
            }

            if (count($errors) === 0) {
                // Transaksi atomik: cek kuota & aturan N=4, simpan janji_temu, kurangi kuota jadwal
                $pdo->beginTransaction();
                try {
                    $stmtJadwalLock = $pdo->prepare(
                        'SELECT id, nama_jadwal, kuota FROM jadwal_praktik WHERE id = ? FOR UPDATE'
                    );
                    $stmtJadwalLock->execute([$selectedJadwal]);
                    $jadwal = $stmtJadwalLock->fetch();

                    if (!$jadwal) {
                        throw new RuntimeException('Jadwal praktik yang dipilih tidak ditemukan.');
                    }

                    $kuotaSebelum = (int) $jadwal['kuota'];
                    if ($kuotaSebelum <= 0) {
                        throw new RuntimeException(
                            'Transaksi ditolak: kuota jadwal "' . $jadwal['nama_jadwal'] . '" sudah habis (0).'
                        );
                    }

                    $stmtCekAktif = $pdo->prepare(
                        "SELECT COUNT(*) FROM janji_temu WHERE mahasiswa_id = ? AND status = 'aktif'"
                    );
                    $stmtCekAktif->execute([$selectedMahasiswa]);
                    $jumlahAktif = (int) $stmtCekAktif->fetchColumn();

                    if ($jumlahAktif >= Database::MAX_JANJI_AKTIF) {
                        throw new RuntimeException(
                            'Transaksi ditolak: ' . $mhs['nama'] . ' (' . $mhs['nim'] . ') sudah memiliki '
                            . $jumlahAktif . ' janji aktif (maksimal ' . Database::MAX_JANJI_AKTIF . ' janji aktif per mahasiswa).'
                        );
                    }

                    $stmtInsert = $pdo->prepare(
                        "INSERT INTO janji_temu (jadwal_id, mahasiswa_id, keluhan, status) VALUES (?, ?, ?, 'aktif')"
                    );
                    $stmtInsert->execute([$selectedJadwal, $selectedMahasiswa, $keluhan]);

                    $stmtUpdateKuota = $pdo->prepare(
                        'UPDATE jadwal_praktik SET kuota = kuota - 1 WHERE id = ?'
                    );
                    $stmtUpdateKuota->execute([$selectedJadwal]);

                    $pdo->commit();

                    $kuotaSesudah = $kuotaSebelum - 1;
                    Database::setFlash(
                        'success',
                        'Janji temu berhasil disimpan untuk ' . $mhs['nama'] . ' (' . $mhs['nim']
                        . ') pada jadwal "' . $jadwal['nama_jadwal']
                        . '". Kuota jadwal berkurang dari ' . $kuotaSebelum . ' menjadi ' . $kuotaSesudah . '.'
                    );
                    header('Location: transaksi.php?jadwal_id=' . $selectedJadwal);
                    exit;
                } catch (Throwable $txErr) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = $txErr instanceof RuntimeException
                        ? $txErr->getMessage()
                        : 'Gagal menyimpan janji temu. Seluruh perubahan dibatalkan (rollback).';
                }
            }
        }
    }

    // Muat daftar mahasiswa beserta jumlah janji aktifnya
    $stmtMhsList = $pdo->prepare(
        "SELECT m.id, m.nim, m.nama, m.prodi,
                COUNT(jt.id) AS janji_aktif
         FROM mahasiswa AS m
         LEFT JOIN janji_temu AS jt ON m.id = jt.mahasiswa_id AND jt.status = 'aktif'
         GROUP BY m.id, m.nim, m.nama, m.prodi
         ORDER BY m.id ASC"
    );
    $stmtMhsList->execute();
    $mahasiswaList = $stmtMhsList->fetchAll();

    // Muat daftar jadwal praktik terbaru beserta sisa kuota
    $stmtJadwalList = $pdo->prepare(
        'SELECT jp.id, jp.nama_jadwal, jp.nama_dokter, jp.hari_jam, jp.kuota, p.nama_poli
         FROM jadwal_praktik AS jp
         INNER JOIN poli AS p ON jp.poli_id = p.id
         ORDER BY jp.id ASC'
    );
    $stmtJadwalList->execute();
    $jadwalList = $stmtJadwalList->fetchAll();
} catch (Throwable $e) {
    $errors[] = 'Gagal memuat data dari basis data.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buat Janji Temu — Klinik Kampus Unhas</title>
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
        <li><a class="navigasi__tautan navigasi__tautan--aktif" href="transaksi.php">Buat Janji</a></li>
        <li><a class="navigasi__tautan" href="riwayat.php">Riwayat</a></li>
      </ul>
    </nav>
  </header>

  <div class="wadah-halaman">
    <div class="tata-letak">
      <aside class="panel-samping">
        <section class="kotak-panel">
          <h2 class="kotak-panel__judul">Aturan Janji Temu</h2>
          <ul class="small text-secondary ps-3 mb-3">
            <li>Setiap mahasiswa maksimal memiliki <strong><?= Database::MAX_JANJI_AKTIF ?> janji aktif</strong> secara bersamaan (<code>N = 4</code>).</li>
            <li>Saat janji disimpan, kuota jadwal otomatis <strong>berkurang 1</strong> dalam satu transaksi atomik.</li>
            <li>Jadwal dengan kuota <strong>0</strong> tidak dapat dipilih.</li>
          </ul>
          <a href="riwayat.php" class="btn btn-outline-primary btn-sm w-100">Lihat Riwayat Janji</a>
        </section>

        <section class="kotak-panel">
          <h2 class="kotak-panel__judul">Status Janji Mahasiswa</h2>
          <ul class="ringkasan">
            <?php foreach ($mahasiswaList as $m): ?>
              <li class="ringkasan__baris">
                <span class="text-truncate me-2" title="<?= Database::e((string) $m['nama']) ?>">
                  <?= Database::e((string) $m['nama']) ?>
                </span>
                <span class="ringkasan__nilai"><?= (int) $m['janji_aktif'] ?>/<?= Database::MAX_JANJI_AKTIF ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      </aside>

      <main class="konten-utama">
        <?php if ($flash !== null): ?>
          <div class="alert alert-<?= Database::e($flash['type']) ?> mb-0" role="alert">
            <?= Database::e($flash['message']) ?>
          </div>
        <?php endif; ?>

        <section class="kotak-panel">
          <h1 class="h4 fw-bold mb-3">Formulir Pendaftaran Janji Temu Klinik</h1>

          <?php if (count($errors) > 0): ?>
            <div class="alert alert-danger" role="alert">
              <strong class="d-block mb-1">Pendaftaran janji temu gagal:</strong>
              <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                  <li><?= Database::e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="transaksi.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= Database::e($csrf) ?>">

            <div class="mb-3">
              <label for="mahasiswa_id" class="form-label fw-semibold">Mahasiswa</label>
              <select id="mahasiswa_id" name="mahasiswa_id" class="form-select" required>
                <option value="">-- Pilih Mahasiswa --</option>
                <?php foreach ($mahasiswaList as $m): ?>
                  <option
                    value="<?= (int) $m['id'] ?>"
                    <?= $selectedMahasiswa === (int) $m['id'] ? 'selected' : '' ?>
                  >
                    <?= Database::e((string) $m['nim']) ?> — <?= Database::e((string) $m['nama']) ?> (Janji aktif: <?= (int) $m['janji_aktif'] ?>/<?= Database::MAX_JANJI_AKTIF ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label for="jadwal_id" class="form-label fw-semibold">Jadwal Praktik</label>
              <select id="jadwal_id" name="jadwal_id" class="form-select" required>
                <option value="">-- Pilih Jadwal Praktik --</option>
                <?php foreach ($jadwalList as $j): ?>
                  <option
                    value="<?= (int) $j['id'] ?>"
                    <?= $selectedJadwal === (int) $j['id'] ? 'selected' : '' ?>
                  >
                    <?= Database::e((string) $j['nama_jadwal']) ?> — <?= Database::e((string) $j['nama_poli']) ?> (<?= Database::e((string) $j['nama_dokter']) ?> | Sisa kuota: <?= (int) $j['kuota'] ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-4">
              <label for="keluhan" class="form-label fw-semibold">Keluhan Singkat</label>
              <textarea
                id="keluhan"
                name="keluhan"
                class="form-control"
                rows="3"
                maxlength="255"
                required
                placeholder="Tuliskan keluhan atau keperluan konsultasi mahasiswa..."
              ><?= Database::e($keluhan) ?></textarea>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">Simpan Janji Temu</button>
              <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
          </form>
        </section>

        <section class="kotak-panel">
          <h2 class="h6 fw-bold mb-3">Ketersediaan Kuota Jadwal Praktik Saat Ini</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Jadwal</th>
                  <th>Poli</th>
                  <th>Dokter</th>
                  <th class="text-center">Sisa Kuota</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($jadwalList as $j): ?>
                  <tr>
                    <td class="fw-semibold"><?= Database::e((string) $j['nama_jadwal']) ?></td>
                    <td><?= Database::e((string) $j['nama_poli']) ?></td>
                    <td><?= Database::e((string) $j['nama_dokter']) ?></td>
                    <td class="text-center">
                      <?php if ((int) $j['kuota'] <= 0): ?>
                        <span class="badge text-bg-danger">Habis (0)</span>
                      <?php else: ?>
                        <span class="badge text-bg-success"><?= (int) $j['kuota'] ?> tersedia</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
  </div>

  <footer class="kaki">
    Klinik Kampus Unhas &middot; Final Project Pemrograman Website &middot; Zalsabila Tun N (D121241082)
  </footer>
</body>
</html>

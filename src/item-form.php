<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Item.php';

Database::startSession();
$csrf = Database::csrfToken();

$allowedImages = [
    'poli-umum.webp' => 'Ruang Poli Umum',
    'poli-gigi.webp' => 'Ruang Poli Gigi',
    'poli-konseling.webp' => 'Ruang Poli Konseling',
];

$errors = [];
$poliList = [];
$isEdit = false;
$form = [
    'id' => 0,
    'poli_id' => 0,
    'nama_jadwal' => '',
    'nama_dokter' => '',
    'hari_jam' => '',
    'kuota' => '5',
    'gambar' => 'poli-umum.webp',
];

try {
    $pdo = (new Database())->getConnection();
    $stmtPoliList = $pdo->prepare('SELECT id, nama_poli, gedung, lantai FROM poli ORDER BY id ASC');
    $stmtPoliList->execute();
    $poliList = $stmtPoliList->fetchAll();

    // Cek apakah mode ubah (edit)
    $editId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($postId !== false && $postId !== null && $postId > 0) {
            $editId = $postId;
        }
    }

    if ($editId !== false && $editId !== null && $editId > 0) {
        $stmt = $pdo->prepare(
            'SELECT id, poli_id, nama_jadwal, nama_dokter, hari_jam, kuota, gambar
             FROM jadwal_praktik WHERE id = ?'
        );
        $stmt->execute([$editId]);
        $existing = $stmt->fetch();
        if ($existing) {
            $isEdit = true;
            $item = Item::fromRow($existing);
            $form = [
                'id' => $item->getId(),
                'poli_id' => $item->getPoliId(),
                'nama_jadwal' => $item->getNamaJadwal(),
                'nama_dokter' => $item->getNamaDokter(),
                'hari_jam' => $item->getHariJam(),
                'kuota' => (string) $item->getKuota(),
                'gambar' => $item->getGambar(),
            ];
        } else {
            Database::setFlash('danger', 'Jadwal praktik yang ingin diubah tidak ditemukan.');
            header('Location: index.php');
            exit;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $form['poli_id'] = (int) ($_POST['poli_id'] ?? 0);
        $form['nama_jadwal'] = trim((string) ($_POST['nama_jadwal'] ?? ''));
        $form['nama_dokter'] = trim((string) ($_POST['nama_dokter'] ?? ''));
        $form['hari_jam'] = trim((string) ($_POST['hari_jam'] ?? ''));
        $form['kuota'] = trim((string) ($_POST['kuota'] ?? ''));
        $form['gambar'] = trim((string) ($_POST['gambar'] ?? 'poli-umum.webp'));

        if (!Database::verifyCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            http_response_code(403);
            $errors[] = 'Token CSRF tidak valid. Permintaan ditolak dan tidak ada data yang berubah.';
        } else {
            // Validasi poli_id benar-benar ada di tabel poli
            $stmtPoli = $pdo->prepare('SELECT COUNT(*) FROM poli WHERE id = ?');
            $stmtPoli->execute([$form['poli_id']]);
            if ($form['poli_id'] <= 0 || (int) $stmtPoli->fetchColumn() === 0) {
                $errors[] = 'Poli yang dipilih tidak valid.';
            }

            if ($form['nama_jadwal'] === '' || mb_strlen($form['nama_jadwal']) > 120) {
                $errors[] = 'Nama jadwal wajib diisi (maksimal 120 karakter).';
            }

            if ($form['nama_dokter'] === '' || mb_strlen($form['nama_dokter']) > 100) {
                $errors[] = 'Nama dokter wajib diisi (maksimal 100 karakter).';
            }

            if ($form['hari_jam'] === '' || mb_strlen($form['hari_jam']) > 80) {
                $errors[] = 'Hari dan jam praktik wajib diisi (maksimal 80 karakter).';
            }

            if (!preg_match('/^\d+$/', $form['kuota'])) {
                $errors[] = 'Kuota harus berupa bilangan bulat yang valid.';
            } else {
                $kuotaInt = (int) $form['kuota'];
                if (!$isEdit && $kuotaInt <= 0) {
                    $errors[] = 'Kuota awal untuk jadwal baru harus angka positif (minimal 1).';
                } elseif ($isEdit && $kuotaInt < 0) {
                    $errors[] = 'Kuota tidak boleh bernilai negatif.';
                }
            }

            if (!array_key_exists($form['gambar'], $allowedImages)) {
                $errors[] = 'Pilihan gambar ruangan tidak valid.';
            }

            if (count($errors) === 0) {
                $kuotaInt = (int) $form['kuota'];
                if ($isEdit) {
                    $stmtUpd = $pdo->prepare(
                        'UPDATE jadwal_praktik
                         SET poli_id = ?, nama_jadwal = ?, nama_dokter = ?, hari_jam = ?, kuota = ?, gambar = ?
                         WHERE id = ?'
                    );
                    $stmtUpd->execute([
                        $form['poli_id'],
                        $form['nama_jadwal'],
                        $form['nama_dokter'],
                        $form['hari_jam'],
                        $kuotaInt,
                        $form['gambar'],
                        $form['id'],
                    ]);
                    Database::setFlash('success', 'Jadwal praktik "' . $form['nama_jadwal'] . '" berhasil diperbarui.');
                } else {
                    $stmtIns = $pdo->prepare(
                        'INSERT INTO jadwal_praktik (poli_id, nama_jadwal, nama_dokter, hari_jam, kuota, gambar)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmtIns->execute([
                        $form['poli_id'],
                        $form['nama_jadwal'],
                        $form['nama_dokter'],
                        $form['hari_jam'],
                        $kuotaInt,
                        $form['gambar'],
                    ]);
                    Database::setFlash('success', 'Jadwal praktik "' . $form['nama_jadwal'] . '" berhasil ditambahkan.');
                }

                header('Location: index.php');
                exit;
            }
        }
    }
} catch (Throwable $e) {
    $errors[] = 'Terjadi kesalahan saat memproses data basis data.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $isEdit ? 'Ubah Jadwal Praktik' : 'Tambah Jadwal Praktik' ?> — Klinik Kampus Unhas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="navigasi">
    <a class="navigasi__merek" href="index.php">Klinik Kampus Unhas</a>
    <nav aria-label="Navigasi utama">
      <ul class="navigasi__daftar">
        <li><a class="navigasi__tautan" href="index.php">Beranda</a></li>
        <li><a class="navigasi__tautan navigasi__tautan--aktif" href="item-form.php">Tambah Jadwal</a></li>
        <li><a class="navigasi__tautan" href="transaksi.php">Buat Janji</a></li>
        <li><a class="navigasi__tautan" href="riwayat.php">Riwayat</a></li>
      </ul>
    </nav>
  </header>

  <div class="wadah-halaman">
    <div class="tata-letak">
      <aside class="panel-samping">
        <section class="kotak-panel">
          <h2 class="kotak-panel__judul">Panduan Pengisian</h2>
          <p class="small text-secondary mb-2">
            Isi seluruh data jadwal praktik dokter secara lengkap. Seluruh masukan divalidasi di server dan dilindungi token CSRF.
          </p>
          <ul class="small text-secondary ps-3 mb-3">
            <li>Pilih poli yang tersedia.</li>
            <li>Kuota jadwal baru wajib angka positif (&ge; 1).</li>
            <li>Set kuota ke 0 pada mode ubah untuk menandai jadwal penuh.</li>
          </ul>
          <a href="index.php" class="btn btn-outline-secondary btn-sm w-100">&larr; Kembali ke Beranda</a>
        </section>
      </aside>

      <main class="konten-utama">
        <section class="kotak-panel">
          <h1 class="h4 fw-bold mb-3"><?= $isEdit ? 'Ubah Data Jadwal Praktik' : 'Tambah Jadwal Praktik Baru' ?></h1>

          <?php if (count($errors) > 0): ?>
            <div class="alert alert-danger" role="alert">
              <strong class="d-block mb-1">Permintaan tidak dapat diproses:</strong>
              <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                  <li><?= Database::e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="item-form.php<?= $isEdit ? '?id=' . $form['id'] : '' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= Database::e($csrf) ?>">
            <?php if ($isEdit): ?>
              <input type="hidden" name="id" value="<?= $form['id'] ?>">
            <?php endif; ?>

            <div class="mb-3">
              <label for="poli_id" class="form-label fw-semibold">Poli</label>
              <select id="poli_id" name="poli_id" class="form-select" required>
                <option value="">-- Pilih Poli --</option>
                <?php foreach ($poliList as $poli): ?>
                  <option
                    value="<?= (int) $poli['id'] ?>"
                    <?= $form['poli_id'] === (int) $poli['id'] ? 'selected' : '' ?>
                  >
                    <?= Database::e((string) $poli['nama_poli']) ?> (<?= Database::e((string) $poli['gedung']) ?>, <?= Database::e((string) $poli['lantai']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label for="nama_jadwal" class="form-label fw-semibold">Nama Jadwal Praktik</label>
              <input
                type="text"
                id="nama_jadwal"
                name="nama_jadwal"
                class="form-control"
                maxlength="120"
                required
                placeholder="Contoh: Konsultasi Umum Sore"
                value="<?= Database::e($form['nama_jadwal']) ?>"
              >
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="nama_dokter" class="form-label fw-semibold">Nama Dokter / Psikolog</label>
                <input
                  type="text"
                  id="nama_dokter"
                  name="nama_dokter"
                  class="form-control"
                  maxlength="100"
                  required
                  placeholder="Contoh: dr. Siti Aminah"
                  value="<?= Database::e($form['nama_dokter']) ?>"
                >
              </div>
              <div class="col-md-6">
                <label for="hari_jam" class="form-label fw-semibold">Hari &amp; Jam Praktik</label>
                <input
                  type="text"
                  id="hari_jam"
                  name="hari_jam"
                  class="form-control"
                  maxlength="80"
                  required
                  placeholder="Contoh: Senin &amp; Rabu, 08:00 - 11:00"
                  value="<?= Database::e($form['hari_jam']) ?>"
                >
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label for="kuota" class="form-label fw-semibold">Kuota Pasien</label>
                <input
                  type="number"
                  id="kuota"
                  name="kuota"
                  class="form-control"
                  min="<?= $isEdit ? '0' : '1' ?>"
                  required
                  value="<?= Database::e($form['kuota']) ?>"
                >
              </div>
              <div class="col-md-6">
                <label for="gambar" class="form-label fw-semibold">Foto Ruangan Poli</label>
                <select id="gambar" name="gambar" class="form-select" required>
                  <?php foreach ($allowedImages as $file => $label): ?>
                    <option value="<?= Database::e($file) ?>" <?= $form['gambar'] === $file ? 'selected' : '' ?>>
                      <?= Database::e($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Jadwal' ?></button>
              <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
          </form>
        </section>
      </main>
    </div>
  </div>

  <footer class="kaki">
    Klinik Kampus Unhas &middot; Final Project Pemrograman Website &middot; Zalsabila Tun N (D121241082)
  </footer>
</body>
</html>

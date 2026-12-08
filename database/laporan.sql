-- Query Laporan Basis Data — Janji Temu Klinik (db_fp_D121241082)
-- Mahasiswa: Zalsabila Tun N (D121241082)

-- =====================================================================
-- 1. Riwayat Transaksi dengan INNER JOIN ke item (jadwal_praktik),
--    poli (induk), dan mahasiswa
-- =====================================================================
SELECT
    jt.id AS id_janji,
    jt.tanggal_daftar,
    m.nim,
    m.nama AS nama_mahasiswa,
    m.prodi,
    p.nama_poli,
    jp.nama_jadwal,
    jp.nama_dokter,
    jt.keluhan,
    jt.status
FROM janji_temu AS jt
INNER JOIN jadwal_praktik AS jp ON jt.jadwal_id = jp.id
INNER JOIN poli AS p ON jp.poli_id = p.id
INNER JOIN mahasiswa AS m ON jt.mahasiswa_id = m.id
ORDER BY jt.tanggal_daftar DESC, jt.id DESC;

-- =====================================================================
-- 2. Semua Item (jadwal_praktik) beserta transaksinya dengan LEFT JOIN,
--    sehingga jadwal yang belum pernah ditransaksikan (mis. id = 6,
--    Konsultasi Ortodonti Dasar) tetap muncul dengan kolom transaksi NULL
-- =====================================================================
SELECT
    jp.id AS id_jadwal,
    p.nama_poli,
    jp.nama_jadwal,
    jp.nama_dokter,
    jp.hari_jam,
    jp.kuota,
    jt.id AS id_janji,
    m.nim,
    m.nama AS nama_mahasiswa,
    jt.tanggal_daftar,
    jt.status
FROM jadwal_praktik AS jp
INNER JOIN poli AS p ON jp.poli_id = p.id
LEFT JOIN janji_temu AS jt ON jp.id = jt.jadwal_id
LEFT JOIN mahasiswa AS m ON jt.mahasiswa_id = m.id
ORDER BY jp.id ASC, jt.id ASC;

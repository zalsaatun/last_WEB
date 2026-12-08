# Catatan Normalisasi Basis Data — Janji Temu Klinik

**Nama:** Zalsabila Tun N  
**NIM:** D121241082  
**Domain:** Janji Temu Klinik (`db_fp_D121241082`)

---

## 1. Bentuk Tidak Ternormalisasi (UNF)

Sebelum dinormalisasi, seluruh data poli, jadwal dokter, identitas mahasiswa, dan daftar janji temu disimpan dalam satu tabel besar dengan atribut berulang (*repeating groups*) pada kolom daftar janji temu per mahasiswa:

| nim | nama_mahasiswa | prodi | daftar_janji (nama_jadwal, nama_dokter, hari_jam, nama_poli, gedung, lantai, kuota, keluhan, tanggal_daftar, status) |
| :--- | :--- | :--- | :--- |
| D121241082 | Zalsabila Tun N | Teknik Informatika | (1) Konsultasi Umum Pagi, dr. Ahmad Fauzi, Senin & Rabu 08:00-11:00, Poli Umum, Gedung Klinik A, Lantai 1, 5, Demam ringan, 2026-12-01 08:30, aktif; <br> (2) Pemeriksaan & Scaling Gigi, drg. Nurul Hidayah, Senin & Kamis 09:00-12:00, Poli Gigi, Gedung Klinik A, Lantai 2, 3, Karang gigi, 2026-12-02 09:15, aktif |
| D121241015 | Muhammad Fajar | Teknik Informatika | (1) Pemeriksaan Umum Siang, dr. Ratna Sari, Selasa & Kamis 13:00-16:00, Poli Umum, Gedung Klinik A, Lantai 1, 4, Batuk dan flu, 2026-12-03 13:20, aktif |
| D121241071 | Nadia Putri | Teknik Sipil | (1) Konsultasi Umum Pagi, dr. Ahmad Fauzi, Senin & Rabu 08:00-11:00, Poli Umum, Gedung Klinik A, Lantai 1, 5, Cek tensi rutin, 2026-12-07 09:00, selesai |

---

## 2. Alasan Pemecahan Menjadi 4 Tabel (3NF)

1. **Menuju 1NF (Atomisitas):** Kolom `daftar_janji` dipecah sehingga setiap baris hanya menyimpan satu janji temu bernilai atomik. Namun, bentuk 1NF masih menimbulkan redundansi berat karena data poli (`nama_poli`, `gedung`, `lantai`), jadwal dokter, dan identitas mahasiswa terus diulang pada setiap transaksi.
2. **Menuju 2NF (Menghilangkan Ketergantungan Parsial):** Atribut yang hanya bergantung pada mahasiswa (`nim`, `nama`, `prodi`) dipisahkan ke tabel **`mahasiswa`**, sedangkan atribut transaksi spesifik (`keluhan`, `tanggal_daftar`, `status`) dipisahkan ke tabel **`janji_temu`** yang merujuk pada `mahasiswa(id)` dan `jadwal_praktik(id)`. Dengan pemisahan ini, perubahan nama prodi mahasiswa atau kuota jadwal cukup diperbarui di satu baris saja (mencegah *update anomaly*).
3. **Menuju 3NF (Menghilangkan Ketergantungan Transitif):** Pada data jadwal, atribut `gedung` dan `lantai` bergantung pada `poli`, bukan langsung pada `jadwal_praktik`. Oleh karena itu, informasi poli dipisahkan ke tabel induk **`poli`**, dan **`jadwal_praktik`** cukup menyimpan kunci tamu `poli_id`. Hal ini juga menghilangkan *insertion anomaly* (poli atau jadwal baru tetap bisa dicatat meski belum ada mahasiswa yang mendaftar, seperti *Konsultasi Ortodonti Dasar*) serta *deletion anomaly*. Relasi kunci tamu dari `janji_temu` ke `jadwal_praktik` dan `mahasiswa` menggunakan **`ON DELETE RESTRICT`** agar riwayat pemeriksaan klinik tidak terhapus berantai secara tidak sengaja.

### Ringkasan 4 Tabel 3NF

- **`poli`**(`id` PK, `nama_poli`, `gedung`, `lantai`)
- **`jadwal_praktik`**(`id` PK, `poli_id` FK → `poli.id`, `nama_jadwal`, `nama_dokter`, `hari_jam`, `kuota`, `gambar`)
- **`mahasiswa`**(`id` PK, `nim` UNIQUE, `nama`, `prodi`)
- **`janji_temu`**(`id` PK, `jadwal_id` FK → `jadwal_praktik.id`, `mahasiswa_id` FK → `mahasiswa.id`, `keluhan`, `tanggal_daftar`, `status`)

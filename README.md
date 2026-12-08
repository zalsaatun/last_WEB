# Final Project Pemrograman Website — Aplikasi Layanan Janji Temu Klinik Kampus

- **Nama:** Zalsabila Tun N
- **NIM:** D121241082
- **Departemen:** Teknik Informatika, Fakultas Teknik, Universitas Hasanuddin

---

## 1. Perhitungan Parameter dari NIM (`D121241082`)

Dari NIM **`D121241082`**, diperoleh digit-digit terakhir:
- Digit terakhir (**d1**) = `2`
- Digit kedua dari belakang (**d2**) = `8`
- Digit ketiga dari belakang (**d3**) = `0`
- Empat digit terakhir = `1082`

| Kode | Parameter | Rumus / Aturan | Hasil |
| :--- | :--- | :--- | :--- |
| **P1** | Domain aplikasi | `d1 = 2` | **Janji Temu Klinik** (tabel: `poli`, `jadwal_praktik`, `mahasiswa`, `janji_temu`) |
| **P2** | Angka batas `N` | `N = (d2 mod 3) + 2 = (8 mod 3) + 2 = 2 + 2` | **`N = 4`** (maksimal **4 janji aktif** per mahasiswa; kuota jadwal berkurang 1 saat transaksi dibuat) |
| **P3** | Warna utama | `d3 = 0` | **Biru `#1D4ED8`** (diterapkan pada header navigasi dan tombol utama) |
| **P4** | Basis data dan akun | `db_fp_<NIM>` & `fp_<4 digit>` | Basis data **`db_fp_D121241082`**, akun **`fp_1082`** |

---

## 2. Cara Menjalankan Aplikasi

### a. Membuat Basis Data dan Impor SQL
1. Jalankan MySQL / MariaDB (misalnya lewat Laragon atau XAMPP), lalu buka phpMyAdmin atau terminal MySQL.
2. Buat basis data kosong bernama `db_fp_D121241082`:
   ```sql
   CREATE DATABASE db_fp_D121241082 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Pilih basis data `db_fp_D121241082`, lalu impor berkas **`database/final_project.sql`** (mengandung DDL 4 tabel InnoDB dengan `PRIMARY KEY`, `FOREIGN KEY ... ON DELETE RESTRICT`, `NOT NULL`, serta data uji 3 poli, 8 jadwal praktik, 5 mahasiswa, dan 8 janji temu).
4. Untuk menguji dua query laporan (`INNER JOIN` dan `LEFT JOIN`), jalankan berkas **`database/laporan.sql`** pada basis data `db_fp_D121241082`.

### b. Membuat Akun Basis Data Berhak Terbatas (`fp_1082`)
Jalankan perintah berikut sebagai administrator/root MySQL agar aplikasi **tidak** terhubung memakai `root`:

```sql
CREATE USER IF NOT EXISTS 'fp_1082'@'localhost' IDENTIFIED BY 'ganti_dengan_sandi';
CREATE USER IF NOT EXISTS 'fp_1082'@'127.0.0.1' IDENTIFIED BY 'ganti_dengan_sandi';
GRANT SELECT, INSERT, UPDATE, DELETE ON `db_fp_D121241082`.* TO 'fp_1082'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `db_fp_D121241082`.* TO 'fp_1082'@'127.0.0.1';
FLUSH PRIVILEGES;
```

### c. Konfigurasi Sandi dan Menjalankan Server Lokal
1. Buka `src/Database.php` dan ganti `'ganti_dengan_sandi'` dengan kata sandi akun `fp_1082` yang dibuat pada langkah sebelumnya (atau atur variabel lingkungan `FP_DB_PASS`).
2. Jalankan server PHP bawaan dari folder proyek:
   ```bash
   php -S localhost:8000 -t src
   ```
   *(atau salin folder `src/` ke direktori `www`/`htdocs` Laragon/XAMPP).*
3. Buka halaman aplikasi melalui peramban:
   - **Beranda & pencarian jadwal:** `http://localhost:8000/index.php`
   - **Tambah / ubah jadwal praktik:** `http://localhost:8000/item-form.php`
   - **Formulir buat janji temu:** `http://localhost:8000/transaksi.php`
   - **Riwayat & tombol Selesaikan:** `http://localhost:8000/riwayat.php`
   - **Endpoint hapus jadwal (POST):** `http://localhost:8000/hapus.php`

---

## 3. Bukti Enam Uji (`screenshot/`)

| No | Skenario Uji | Berkas Tangkapan Layar | Hasil |
| :--- | :--- | :--- | :--- |
| 1 | Transaksi dengan data valid (Zalsabila Tun N → Konsultasi Umum Pagi) | `screenshot/01-transaksi-valid.png` | Janji tersimpan dan kuota berkurang dari 5 menjadi 4 |
| 2 | Transaksi ke-5 (`N+1`) untuk mahasiswa yang sama | `screenshot/02-batas-n-ditolak.png` | Ditolak dengan pesan jelas batas maksimal 4 janji aktif |
| 3 | Kirim formulir dengan token CSRF diubah lewat DevTools | `screenshot/03-csrf-ditolak.png` | Ditolak (HTTP 403), jumlah baris `janji_temu` tidak berubah |
| 4 | Ketik `' OR '1'='1` di kolom pencarian | `screenshot/04-sqli-pencarian.png` | 0 jadwal ditampilkan, tidak membocorkan seluruh data |
| 5 | Simpan nama jadwal `<script>alert(1)</script>` | `screenshot/05-xss-escaped.png` | Tampil sebagai teks biasa, skrip tidak dijalankan |
| 6 | Beranda di lebar `375px` dan `1280px` | `screenshot/06-responsif-375px.png`, `screenshot/06-responsif-1280px.png` | 1 kolom di ponsel (`375px`), 2 kolom + kartu berjajar di desktop (`1280px`) |

---

## 4. Jawaban Tiga Pertanyaan

### 1. Mengapa penyimpanan transaksi dan perubahan item harus berada dalam satu `beginTransaction`? Apa yang terjadi bila server mati di antara keduanya tanpa transaksi?

Pada `src/transaksi.php`, penyimpanan baris baru ke tabel `janji_temu` (`INSERT INTO janji_temu ...`) dan pengurangan kuota pada tabel `jadwal_praktik` (`UPDATE jadwal_praktik SET kuota = kuota - 1 WHERE id = ?`) merupakan satu kesatuan logika bisnis yang harus bersifat **atomik** (*all-or-nothing*). Dengan membungkus pengecekan kuota (`SELECT ... FOR UPDATE`), pengecekan batas 4 janji aktif, perintah `INSERT`, dan perintah `UPDATE` di antara `$pdo->beginTransaction()` dan `$pdo->commit()` (serta `$pdo->rollBack()` pada blok `catch`), kedua perubahan tersebut hanya akan permanen bila seluruh langkah sukses.

Bila server mati, koneksi terputus, atau terjadi galat tepat setelah `INSERT INTO janji_temu` berhasil tetapi sebelum `UPDATE jadwal_praktik` sempat dijalankan tanpa transaksi, basis data akan berada dalam keadaan **tidak konsisten**: janji temu mahasiswa sudah tercatat di `janji_temu`, namun angka `kuota` di `jadwal_praktik` tidak berkurang. Akibatnya, slot dokter bisa terpesan melebihi kapasitas sebenarnya (*overbooking*), misalnya jadwal "Konsultasi Umum Pagi" tetap terbaca memiliki 5 kuota padahal 1 slot sudah terpakai. Dengan transaksi InnoDB, kegagalan di tengah jalan membuat MySQL membatalkan `INSERT` secara otomatis sehingga data tetap sinkron.

### 2. Bagaimana prepared statement di kolom pencarian Anda mencegah `' OR '1'='1` bekerja?

Pada `src/index.php`, pencarian jadwal menggunakan *prepared statement* asli MySQL (`PDO::ATTR_EMULATE_PREPARES => false`) dengan kueri `WHERE jp.nama_jadwal LIKE :q1 OR jp.nama_dokter LIKE :q2 OR p.nama_poli LIKE :q3`, lalu nilai `'%' . $q . '%'` dikirim terpisah lewat `$stmt->execute([...])`. Pada tahap `prepare()`, server MySQL terlebih dahulu mem-parsing dan mengompilasi struktur SQL (*execution plan*) sebelum menerima masukan pengguna, sehingga posisi operator `WHERE`, `LIKE`, dan `OR` sudah terkunci.

Ketika pengguna mengetikkan `' OR '1'='1`, masukan tersebut tidak pernah digabung sebagai string SQL melainkan dikirim sebagai data murni (*bound parameter*) ke dalam placeholder `:q1`, `:q2`, dan `:q3`. Oleh karena itu, MySQL mencari jadwal yang nama jadwal, nama dokter, atau nama polinya secara harfiah mengandung potongan teks `' OR '1'='1`, bukan menafsirkan `OR '1'='1` sebagai kondisi logika bernilai benar. Hasilnya, kueri aman mengembalikan 0 baris dan tidak membocorkan seluruh isi tabel `jadwal_praktik`.

### 3. Hitung spesifisitas gaya dasar dan modifier BEM Anda. Mengapa modifier menang tanpa `!important`?

Pada `src/css/style.css`, gaya dasar kartu ditulis dengan selektor satu kelas `.kartu` (`background-color: #FFFFFF; border: 1px solid #CBD5E1; color: #0F172A;`), sedangkan modifier BEM untuk jadwal yang kuotanya habis ditulis sebagai `.kartu.kartu--habis` (`background-color: #E2E8F0; border-color: #94A3B8; color: #475569;`). Perhitungan spesifisitasnya dalam format `(ID, kelas/atribut/pseudo-class, elemen)` adalah:

- Gaya dasar `.kartu` → **`(0, 1, 0)`** (1 selektor kelas).
- Modifier BEM `.kartu.kartu--habis` → **`(0, 2, 0)`** (2 selektor kelas).

Karena nilai kolom kelas pada `.kartu.kartu--habis` (`0, 2, 0`) lebih tinggi daripada `.kartu` (`0, 1, 0`)—dan dideklarasikan lebih akhir di berkas CSS—aturan modifier otomatis menimpa warna latar belakang, warna bingkai, dan warna teks kartu dasar pada elemen `<article class="kartu kartu--habis">` (seperti jadwal "Cek Kesehatan & Surat Sehat" yang kuotanya 0) secara bersih mengikuti aturan *cascade* CSS tanpa memerlukan `!important`.

---

## 5. Catatan Penggunaan Alat Bantu AI

Pengembangan proyek ini memanfaatkan alat bantu AI (**Antigravity**) sebagai asisten untuk membantu merancang struktur basis data, menyusun kode PHP/CSS, membuat aset media uji, serta menjalankan verifikasi otomatis. Seluruh struktur tabel, alur transaksi, mekanisme keamanan (prepared statements, CSRF `hash_equals`, validasi server, `htmlspecialchars`), serta tata letak responsif telah diperiksa dan dipahami agar siap dijelaskan saat evaluasi.

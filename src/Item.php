<?php

declare(strict_types=1);

class Item
{
    public function __construct(
        private int $id,
        private int $poliId,
        private string $namaJadwal,
        private string $namaDokter,
        private string $hariJam,
        private int $kuota,
        private string $gambar,
        private string $namaPoli = ''
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPoliId(): int
    {
        return $this->poliId;
    }

    public function getNamaJadwal(): string
    {
        return $this->namaJadwal;
    }

    public function getNamaDokter(): string
    {
        return $this->namaDokter;
    }

    public function getHariJam(): string
    {
        return $this->hariJam;
    }

    public function getKuota(): int
    {
        return $this->kuota;
    }

    public function getGambar(): string
    {
        return $this->gambar;
    }

    public function getNamaPoli(): string
    {
        return $this->namaPoli;
    }

    public function isHabis(): bool
    {
        return $this->kuota <= 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            poliId: (int) $row['poli_id'],
            namaJadwal: (string) $row['nama_jadwal'],
            namaDokter: (string) $row['nama_dokter'],
            hariJam: (string) $row['hari_jam'],
            kuota: (int) $row['kuota'],
            gambar: (string) ($row['gambar'] ?? 'poli-umum.webp'),
            namaPoli: (string) ($row['nama_poli'] ?? '')
        );
    }
}

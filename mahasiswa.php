<?php
// Latihan 1 - Class dan Object
class Mahasiswa
{
    private $nim;
    private $nama;
    private $programStudi;

    public function __construct($nim, $nama, $programStudi)
    {
        $this->nim = $nim;
        $this->nama = $nama;
        $this->programStudi = $programStudi;
    }

    public function ubahProgramStudi($programStudiBaru)
    {
        $this->programStudi = $programStudiBaru;
    }

    public function tampilkanData()
    {
        echo "NIM: " . htmlspecialchars($this->nim) . "<br>";
        echo "Nama: " . htmlspecialchars($this->nama) . "<br>";
        echo "Program Studi: " . htmlspecialchars($this->programStudi) . "<br><br>";
    }
}

$m1 = new Mahasiswa("312510141", "Fajar Dwi Santoso", "Teknik Informatika");
$m2 = new Mahasiswa("312510001", "Budi Santoso", "Sistem Informasi");
$m3 = new Mahasiswa("312510002", "Ani Lestari", "Teknik Industri");

echo "<h3>Data awal</h3>";
$m1->tampilkanData();
$m2->tampilkanData();
$m3->tampilkanData();

// Membuktikan object bersifat independen: hanya $m2 yang diubah.
$m2->ubahProgramStudi("Teknik Informatika");
echo "<h3>Setelah program studi mahasiswa kedua diubah</h3>";
$m1->tampilkanData();
$m2->tampilkanData();
$m3->tampilkanData();

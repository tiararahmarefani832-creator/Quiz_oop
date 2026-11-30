<?php
session_start();

class Tugas {
    protected $matkul;
    protected $judul;
    private $selesai = false;

    public function __construct($matkul, $judul) {
        $this->matkul = $matkul;
        $this->judul = $judul;
    }

    public function getMatkul() { return $this->matkul; }
    public function getJudul() { return $this->judul; }
    public function isSelesai() { return $this->selesai; }

    public function ubah($matkul, $judul) {
        $this->matkul = $matkul;
        $this->judul = $judul;
    }

    public function tandaiSelesai() {
        $this->selesai = !$this->selesai;
    }

    public function info() {
        $status = $this->selesai ? "Selesai" : "Belum";
        return $this->matkul . " - " . $this->judul . " (" . $status . ")";
    }
}

class TugasKelompok extends Tugas {
    private $anggota;

    public function __construct($matkul, $judul, $anggota) {
        parent::__construct($matkul, $judul);
        $this->anggota = $anggota;
    }

    public function getAnggota() {
        return $this->anggota;
    }

    public function ubahAnggota($anggota) {
        $this->anggota = $anggota;
    }

    public function info() {
        $status = $this->isSelesai() ? "Selesai" : "Belum";
        return $this->matkul . " - " . $this->judul . " [Tim: " . $this->anggota . "] (" . $status . ")";
    }
}

class DaftarTugas {
    private $data = [];

    public function __construct() {
        if (!isset($_SESSION['tugas'])) {
            $_SESSION['tugas'] = [
                new Tugas("PBO", "Latihan Class"),
                new TugasKelompok("Statistika", "Survei Kos", "Dina, Aldi")
            ];
        }
        $this->data = &$_SESSION['tugas'];
    }

    public static function totalSelesai($list) {
        $jml = 0;
        foreach ($list as $t) {
            if ($t->isSelesai()) $jml++;
        }
        return $jml;
    }

    public function tambah($t) { $this->data[] = $t; }
    public function semua() { return $this->data; }

    public function edit($i, $matkul, $judul, $anggota = "") {
        if (!isset($this->data[$i])) return;
        $this->data[$i]->ubah($matkul, $judul);
        if ($this->data[$i] instanceof TugasKelompok && $anggota != "") {
            $this->data[$i]->ubahAnggota($anggota);
        }
    }

    public function gantiStatus($i) {
        if (isset($this->data[$i])) $this->data[$i]->tandaiSelesai();
    }

    public function hapus($i) {
        if (isset($this->data[$i])) {
            unset($this->data[$i]);
            $this->data = array_values($this->data);
        }
    }
}

$daftar = new DaftarTugas();

$aksi = $_POST['aksi'] ?? '';
$i = $_POST['i'] ?? -1;

if ($aksi == 'tambah') {
    $matkul = $_POST['matkul'] ?? '';
    $judul = $_POST['judul'] ?? '';
    $anggota = $_POST['anggota'] ?? '';

    if ($matkul != '' && $judul != '') {
        if ($anggota != '') {
            $daftar->tambah(new TugasKelompok($matkul, $judul, $anggota));
        } else {
            $daftar->tambah(new Tugas($matkul, $judul));
        }
    }
} elseif ($aksi == 'edit' && $i >= 0) {
    $daftar->edit($i, $_POST['matkul'] ?? '', $_POST['judul'] ?? '', $_POST['anggota'] ?? '');
} elseif ($aksi == 'status' && $i >= 0) {
    $daftar->gantiStatus($i);
} elseif ($aksi == 'hapus' && $i >= 0) {
    $daftar->hapus($i);
}

$list = $daftar->semua();
?>

<h3>Catatan Tugas</h3>
<p>Selesai: <?= DaftarTugas::totalSelesai($list) ?> / <?= count($list) ?></p>

<!-- Tambah -->
<form method="POST">
    <input type="hidden" name="aksi" value="tambah">
    <input type="text" name="matkul" placeholder="Matkul" required>
    <input type="text" name="judul" placeholder="Judul" required>
    <input type="text" name="anggota" placeholder="Anggota (kosongkan jika individu)">
    <button type="submit">Tambah</button>
</form>
<br>

<!-- Tabel -->
<table border="1" cellpadding="5">
    <tr>
        <th>No</th>
        <th>Tugas</th>
        <th>Ubah Judul/Matkul</th>
        <th>Aksi</th>
    </tr>
    <?php foreach ($list as $i => $t): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= $t->info() ?></td>
        <td>
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="i" value="<?= $i ?>">
                <input type="text" name="matkul" value="<?= $t->getMatkul() ?>">
                <input type="text" name="judul" value="<?= $t->getJudul() ?>">
                <?php if ($t instanceof TugasKelompok): ?>
                    <input type="text" name="anggota" placeholder="Anggota baru">
                <?php endif; ?>
                <button type="submit">Simpan</button>
            </form>
        </td>
        <td>
            <form method="POST">
                <input type="hidden" name="aksi" value="status">
                <input type="hidden" name="i" value="<?= $i ?>">
                <button type="submit">Status</button>
            </form>
            <form method="POST">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="i" value="<?= $i ?>">
                <button type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
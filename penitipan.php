<?php
session_start();
require_once 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi->set_charset('utf8mb4');

function aman($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($v) { return 'Rp ' . number_format((float)$v, 2, ',', '.'); }

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$input = [
    'id_penitipan'           => '',
    'id_hewan'               => '',
    'id_kandang'             => '',
    'id_petugas'             => '',
    'tanggal_masuk'          => '',
    'tanggal_rencana_keluar' => '',
    'biaya_penitipan'        => ''
];
$message = '';
$edit = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id   = trim((string)($_POST['id_penitipan'] ?? ''));

    try {
        if ($id === '' || strlen($id) > 4) {
            throw new RuntimeException('ID penitipan tidak valid (maksimal 4 karakter).');
        }

        if ($aksi === 'delete') {
            $stmt = $koneksi->prepare('DELETE FROM tbl_penitipan_1019 WHERE id_penitipan = ?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            header('Location: penitipan.php?success=3');
            exit;
        }

        if (!in_array($aksi, ['create', 'update'], true)) {
            throw new RuntimeException('Aksi tidak valid.');
        }

        $edit = ($aksi === 'update');
        foreach ($input as $k => $v) {
            $input[$k] = trim((string)($_POST[$k] ?? ''));
        }

        $hew    = $input['id_hewan'];
        $kan    = $input['id_kandang'];
        $pet    = $input['id_petugas'];
        $masuk  = $input['tanggal_masuk'];
        $keluar = $input['tanggal_rencana_keluar'];
        $biaya_raw = $input['biaya_penitipan'];

        $d_masuk  = DateTime::createFromFormat('!Y-m-d', $masuk);
        $d_keluar = DateTime::createFromFormat('!Y-m-d', $keluar);

        if ($hew === '' || $kan === '' || $pet === '' ||
            !$d_masuk || $d_masuk->format('Y-m-d') !== $masuk ||
            !$d_keluar || $d_keluar->format('Y-m-d') !== $keluar) {
            throw new RuntimeException('Lengkapi data penitipan dengan benar.');
        }

        if ($d_keluar < $d_masuk) {
            throw new RuntimeException('Tanggal rencana keluar tidak boleh sebelum tanggal masuk.');
        }

        // Jika biaya kosong, hitung otomatis dari tarif kandang * jumlah hari
        if ($biaya_raw === '') {
            $stmt = $koneksi->prepare('SELECT tarif_per_hari FROM tbl_kandang_1019 WHERE id_kandang = ?');
            $stmt->bind_param('s', $kan);
            $stmt->execute();
            $master = $stmt->get_result()->fetch_assoc();
            if (!$master) {
                throw new RuntimeException('Kandang tidak ditemukan.');
            }
            $hari  = max(1, (int)$d_masuk->diff($d_keluar)->days);
            $biaya = round((float)$master['tarif_per_hari'] * $hari, 2);
        } else {
            if (!is_numeric($biaya_raw)) {
                throw new RuntimeException('Biaya penitipan harus berupa angka yang valid.');
            }
            $biaya = round((float)$biaya_raw, 2);
        }

        if ($biaya < 0 || $biaya > 999999.99) {
            throw new RuntimeException('Biaya penitipan tidak valid (maksimal Rp 999.999,99).');
        }

        if ($edit) {
            $stmt = $koneksi->prepare('SELECT id_penitipan FROM tbl_penitipan_1019 WHERE id_penitipan = ?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('Data penitipan tidak ditemukan.');
            }

            $stmt = $koneksi->prepare(
                'UPDATE tbl_penitipan_1019 SET id_hewan = ?, id_kandang = ?, id_petugas = ?, tanggal_masuk = ?, tanggal_rencana_keluar = ?, biaya_penitipan = ? WHERE id_penitipan = ?'
            );
            $stmt->bind_param('sssssds', $hew, $kan, $pet, $masuk, $keluar, $biaya, $id);
        } else {
            $stmt = $koneksi->prepare(
                'INSERT INTO tbl_penitipan_1019 (id_penitipan, id_hewan, id_kandang, id_petugas, tanggal_masuk, tanggal_rencana_keluar, biaya_penitipan) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssssssd', $id, $hew, $kan, $pet, $masuk, $keluar, $biaya);
        }

        $stmt->execute();
        header('Location: penitipan.php?success=' . ($edit ? '2' : '1'));
        exit;

    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $message = match ($e->getCode()) {
            1062    => 'ID penitipan sudah terdaftar.',
            1452    => 'Data hewan, kandang, atau petugas tidak ditemukan.',
            1451    => 'Data penitipan tidak dapat dihapus karena masih digunakan pada detail layanan atau pembayaran.',
            default => 'Operasi database gagal.'
        };
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $stmt = $koneksi->prepare('SELECT * FROM tbl_penitipan_1019 WHERE id_penitipan = ?');
    $id = (string)$_GET['edit'];
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Data penitipan tidak ditemukan.';
    }
}

$hewan = $koneksi->query(
    'SELECT id_hewan, nama_hewan FROM tbl_hewan_1019 ORDER BY id_hewan ASC'
)->fetch_all(MYSQLI_ASSOC);

$kandang = $koneksi->query(
    'SELECT id_kandang, CONCAT(kode_kandang, " - ", kategori) AS label_kandang, tarif_per_hari
     FROM tbl_kandang_1019
     ORDER BY id_kandang ASC'
)->fetch_all(MYSQLI_ASSOC);

$petugas = $koneksi->query(
    'SELECT id_petugas, nama_petugas FROM tbl_petugas_1019 ORDER BY id_petugas ASC'
)->fetch_all(MYSQLI_ASSOC);

$result = $koneksi->query(
    'SELECT p.*, h.nama_hewan, k.kode_kandang, k.kategori, t.nama_petugas
     FROM tbl_penitipan_1019 p
     JOIN tbl_hewan_1019 h ON h.id_hewan = p.id_hewan
     JOIN tbl_kandang_1019 k ON k.id_kandang = p.id_kandang
     JOIN tbl_petugas_1019 t ON t.id_petugas = p.id_petugas
     ORDER BY p.id_penitipan ASC'
);

$success = $_GET['success'] ?? '';
$pesan_sukses = [
    '1' => 'Data penitipan berhasil ditambahkan!',
    '2' => 'Data penitipan berhasil diperbarui!',
    '3' => 'Data penitipan berhasil dihapus!'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penitipan - Petshop</title>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@400;500;600;700&family=Baloo+2:wght@400;500;600&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="style.css" />
</head>
<body>
    <header>
        <h1>Happy Paws <i class="fa-solid fa-paw"></i></h1>
        <nav>
            <ul>
                <li><a href="index_project1_pbd.php">Home</a></li>
                <li><a href="pemilik.php">Data Pemilik</a></li>
                <li><a href="petugas.php">Data Petugas</a></li>
                <li><a href="hewan.php">Data Hewan</a></li>
                <li><a href="kandang.php">Data Kandang</a></li>
                <li><a href="penitipan.php">Data Penitipan</a></li>
                <li><a href="layanan.php">Data Layanan</a></li>
                <li><a href="detail_layanan.php">Data Detail Layanan</a></li>
                <li><a href="pembayaran.php">Data Pembayaran</a></li>
            </ul>
        </nav>
    </header>

    <div class="sidebar">
        <h2>🐾 PETSHOP</h2>
        <a href="index_project1_pbd.php">🏠 Dashboard</a>
        <a href="pemilik.php">👤 Data Pemilik</a>
        <a href="petugas.php">🧑‍⚕️ Data Petugas</a>
        <a href="hewan.php">🐶 Data Hewan</a>
        <a href="kandang.php">🏠 Data Kandang</a>
        <a href="penitipan.php" class="active">📋 Data Penitipan</a>
        <a href="layanan.php">✂️ Data Layanan</a>
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>📋 Data Penitipan Hewan</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]) ?></div>
        <?php endif; ?>
        <?php if (!$hewan || !$kandang || !$petugas): ?>
            <div class="alert error">Isi data hewan, kandang, dan petugas terlebih dahulu.</div>
        <?php endif; ?>

        <form method="POST" action="penitipan.php">
            <h3><?= $edit ? '✏️ Edit Data Penitipan' : '➕ Tambah Data Penitipan' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create' ?>">

            <label>ID Penitipan:</label>
            <input type="text"
                   name="id_penitipan"
                   maxlength="4"
                   placeholder="Contoh: N001"
                   value="<?= aman($input['id_penitipan']) ?>"
                   <?= $edit ? 'readonly' : '' ?>
                   required>

            <?php foreach ([
                ['id_hewan', 'Hewan', $hewan, 'nama_hewan'],
                ['id_kandang', 'Kandang', $kandang, 'label_kandang'],
                ['id_petugas', 'Petugas', $petugas, 'nama_petugas']
            ] as [$key, $label, $rows, $nama]): ?>
                <label for="<?= $key ?>"><?= $label ?>:</label>
                <select id="<?= $key ?>" name="<?= $key ?>" required>
                    <option value="">-- Pilih <?= $label ?> --</option>
                    <?php foreach ($rows as $r): ?>
                        <option value="<?= aman($r[$key]) ?>"
                                data-tarif="<?= aman($r['tarif_per_hari'] ?? '') ?>"
                                <?= $input[$key] === $r[$key] ? 'selected' : '' ?>>
                            <?= aman($r[$key] . ' - ' . $r[$nama]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endforeach; ?>

            <label for="tanggal_masuk">Tanggal Masuk:</label>
            <input type="date"
                   id="tanggal_masuk"
                   name="tanggal_masuk"
                   value="<?= aman($input['tanggal_masuk']) ?>"
                   required>

            <label for="tanggal_rencana_keluar">Tanggal Rencana Keluar:</label>
            <input type="date"
                   id="tanggal_rencana_keluar"
                   name="tanggal_rencana_keluar"
                   value="<?= aman($input['tanggal_rencana_keluar']) ?>"
                   required>

            <label for="biaya_penitipan">Biaya Penitipan (Rp):</label>
            <input type="number"
                   id="biaya_penitipan"
                   name="biaya_penitipan"
                   step="0.01"
                   min="0"
                   max="999999.99"
                   placeholder="Otomatis terhitung atau isi manual"
                   value="<?= aman($input['biaya_penitipan']) ?>"
                   required>

            <button type="submit" <?= (!$hewan || !$kandang || !$petugas) ? 'disabled' : '' ?>>
                <?= $edit ? '💾 Update' : '✅ Tambah' ?>
            </button>
            <?php if ($edit): ?>
                <a href="penitipan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Penitipan Hewan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Penitipan</th>
                    <th>Hewan</th>
                    <th>Kandang</th>
                    <th>Petugas</th>
                    <th>Tgl Masuk</th>
                    <th>Tgl Rencana Keluar</th>
                    <th>Biaya Penitipan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$result->num_rows): ?>
                <tr>
                    <td colspan="8" style="text-align:center;">Belum ada data penitipan.</td>
                </tr>
            <?php endif; ?>
            <?php while ($r = $result->fetch_assoc()): ?>
                <tr>
                    <?php foreach ([
                        $r['id_penitipan'],
                        $r['id_hewan'] . ' - ' . $r['nama_hewan'],
                        $r['id_kandang'] . ' (' . $r['kode_kandang'] . ' - ' . $r['kategori'] . ')',
                        $r['id_petugas'] . ' - ' . $r['nama_petugas'],
                        $r['tanggal_masuk'],
                        $r['tanggal_rencana_keluar'],
                        rupiah($r['biaya_penitipan'])
                    ] as $v): ?>
                        <td><?= aman($v) ?></td>
                    <?php endforeach; ?>
                    <td>
                        <a class="btn-edit" href="penitipan.php?edit=<?= urlencode($r['id_penitipan']) ?>">Edit</a>
                        <form method="POST"
                              action="penitipan.php"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus data penitipan ini?');">
                            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="aksi" value="delete">
                            <input type="hidden" name="id_penitipan" value="<?= aman($r['id_penitipan']) ?>">
                            <button class="btn-delete" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <a class="btn-back" href="index_project1_pbd.php">⬅️ Kembali ke Dashboard</a>
    </div>

    <script>
        const kandang = document.getElementById('id_kandang');
        const masuk   = document.getElementById('tanggal_masuk');
        const keluar  = document.getElementById('tanggal_rencana_keluar');
        const biaya   = document.getElementById('biaya_penitipan');

        function hitungBiaya() {
            const pilihan = kandang.selectedOptions[0];
            const tarif   = pilihan?.dataset.tarif;

            if (tarif && masuk.value && keluar.value) {
                const t1 = new Date(masuk.value);
                const t2 = new Date(keluar.value);
                const selisih = Math.round((t2 - t1) / (1000 * 60 * 60 * 24));
                const hari = selisih > 0 ? selisih : 1;
                biaya.value = (Number(tarif) * hari).toFixed(2);
            }
        }

        kandang.addEventListener('change', hitungBiaya);
        masuk.addEventListener('change', hitungBiaya);
        keluar.addEventListener('change', hitungBiaya);
    </script>

    <footer>
        <p>&copy; 2026 Happy Paws <i class="fa-solid fa-paw"></i> Website. All rights reserved.</p>
        <p>
            <a href="https://www.instagram.com/angealcd?igsh=MWFhOXIzeWY1YWwzbQ==" target="_blank">
                <i class="fa-brands fa-instagram"></i> Instagram
            </a>
            <a href="https://www.tiktok.com/@loavbyu?_r=1&_t=ZS-973bvavwx8i" target="_blank">
                <i class="fa-brands fa-tiktok"></i> Tiktok
            </a>
            <a href="https://www.youtube.com/@angealcd" target="_blank">
                <i class="fa-brands fa-youtube"></i> YouTube
            </a>
        </p>
        <p>
            Contact: <a href="mailto:2559201019@umko.ac.id"><i class="fa-solid fa-envelope"></i> 2559201019@umko.ac.id</a>
        </p>
    </footer>
</body>
</html>
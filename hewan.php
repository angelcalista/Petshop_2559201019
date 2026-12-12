<?php
session_start();
require_once 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi->set_charset('utf8mb4');

function aman($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$input = [
    'id_hewan'    => '',
    'id_pemilik'  => '',
    'jenis_hewan' => '',
    'nama_hewan'  => '',
    'ras'         => '',
    'umur'        => ''
];
$message = '';
$edit = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id   = trim((string)($_POST['id_hewan'] ?? ''));

    try {
        if ($id === '' || strlen($id) > 4) {
            throw new RuntimeException('ID hewan tidak valid (maksimal 4 karakter).');
        }

        if ($aksi === 'delete') {
            $stmt = $koneksi->prepare('DELETE FROM tbl_hewan_1019 WHERE id_hewan = ?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            header('Location: hewan.php?success=3');
            exit;
        }

        if (!in_array($aksi, ['create', 'update'], true)) {
            throw new RuntimeException('Aksi tidak valid.');
        }

        $edit = ($aksi === 'update');
        foreach ($input as $k => $v) {
            $input[$k] = trim((string)($_POST[$k] ?? ''));
        }

        $pemilik = $input['id_pemilik'];
        $jenis   = $input['jenis_hewan'];
        $nama    = $input['nama_hewan'];
        $ras     = $input['ras'];
        $umur    = filter_var($input['umur'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 99]
        ]);

        if ($pemilik === '' || strlen($pemilik) > 4 ||
            $jenis === '' || mb_strlen($jenis) > 20 ||
            $nama === '' || mb_strlen($nama) > 25 ||
            $ras === '' || mb_strlen($ras) > 20 ||
            $umur === false) {
            throw new RuntimeException('Lengkapi data hewan dengan benar.');
        }

        if ($edit) {
            $stmt = $koneksi->prepare('SELECT id_hewan FROM tbl_hewan_1019 WHERE id_hewan = ?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('Data hewan tidak ditemukan.');
            }

            $stmt = $koneksi->prepare(
                'UPDATE tbl_hewan_1019 SET id_pemilik = ?, jenis_hewan = ?, nama_hewan = ?, ras = ?, umur = ? WHERE id_hewan = ?'
            );
            $stmt->bind_param('ssssis', $pemilik, $jenis, $nama, $ras, $umur, $id);
        } else {
            $stmt = $koneksi->prepare(
                'INSERT INTO tbl_hewan_1019 (id_hewan, id_pemilik, jenis_hewan, nama_hewan, ras, umur) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sssssi', $id, $pemilik, $jenis, $nama, $ras, $umur);
        }

        $stmt->execute();
        header('Location: hewan.php?success=' . ($edit ? '2' : '1'));
        exit;

    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $message = match ($e->getCode()) {
            1062    => 'ID hewan sudah terdaftar.',
            1452    => 'Data pemilik tidak ditemukan.',
            1451    => 'Data hewan tidak dapat dihapus karena masih digunakan pada tabel penitipan.',
            default => 'Operasi database gagal.'
        };
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $stmt = $koneksi->prepare('SELECT * FROM tbl_hewan_1019 WHERE id_hewan = ?');
    $id = (string)$_GET['edit'];
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Data hewan tidak ditemukan.';
    }
}

$pemilik_list = $koneksi->query(
    'SELECT id_pemilik, nama_pemilik FROM tbl_pemilik_1019 ORDER BY id_pemilik ASC'
)->fetch_all(MYSQLI_ASSOC);

$result = $koneksi->query(
    'SELECT h.*, p.nama_pemilik
     FROM tbl_hewan_1019 h
     LEFT JOIN tbl_pemilik_1019 p ON h.id_pemilik = p.id_pemilik
     ORDER BY h.id_hewan ASC'
);

$success = $_GET['success'] ?? '';
$pesan_sukses = [
    '1' => 'Data hewan berhasil ditambahkan!',
    '2' => 'Data hewan berhasil diperbarui!',
    '3' => 'Data hewan berhasil dihapus!'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Hewan - Petshop</title>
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
        <a href="hewan.php" class="active">🐶 Data Hewan</a>
        <a href="kandang.php">🏠 Data Kandang</a>
        <a href="penitipan.php">📋 Data Penitipan</a>
        <a href="layanan.php">✂️ Data Layanan</a>
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>🐶 Data Hewan Peliharaan</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]) ?></div>
        <?php endif; ?>
        <?php if (!$pemilik_list): ?>
            <div class="alert error">Isi data pemilik terlebih dahulu.</div>
        <?php endif; ?>

        <form method="POST" action="hewan.php">
            <h3><?= $edit ? '✏️ Edit Data Hewan' : '➕ Tambah Data Hewan' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create' ?>">

            <label>ID Hewan:</label>
            <input type="text"
                   name="id_hewan"
                   maxlength="4"
                   placeholder="Contoh: H001"
                   value="<?= aman($input['id_hewan']) ?>"
                   <?= $edit ? 'readonly' : '' ?>
                   required>

            <label for="id_pemilik">Pemilik:</label>
            <select id="id_pemilik" name="id_pemilik" required>
                <option value="">-- Pilih Pemilik --</option>
                <?php foreach ($pemilik_list as $p): ?>
                    <option value="<?= aman($p['id_pemilik']) ?>"
                            <?= $input['id_pemilik'] === $p['id_pemilik'] ? 'selected' : '' ?>>
                        <?= aman($p['id_pemilik'] . ' - ' . $p['nama_pemilik']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Jenis Hewan:</label>
            <input type="text"
                   name="jenis_hewan"
                   maxlength="20"
                   placeholder="Contoh: Kucing, Anjing, Kelinci"
                   value="<?= aman($input['jenis_hewan']) ?>"
                   required>

            <label>Nama Hewan:</label>
            <input type="text"
                   name="nama_hewan"
                   maxlength="25"
                   placeholder="Masukkan Nama Hewan"
                   value="<?= aman($input['nama_hewan']) ?>"
                   required>

            <label>Ras:</label>
            <input type="text"
                   name="ras"
                   maxlength="20"
                   placeholder="Contoh: Persia, Golden Retriever"
                   value="<?= aman($input['ras']) ?>"
                   required>

            <label>Umur (Tahun):</label>
            <input type="number"
                   name="umur"
                   min="0"
                   max="99"
                   placeholder="Contoh: 2"
                   value="<?= aman($input['umur']) ?>"
                   required>

            <button type="submit" <?= !$pemilik_list ? 'disabled' : '' ?>>
                <?= $edit ? '💾 Update' : '✅ Tambah' ?>
            </button>
            <?php if ($edit): ?>
                <a href="hewan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Hewan Peliharaan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Hewan</th>
                    <th>Pemilik</th>
                    <th>Jenis Hewan</th>
                    <th>Nama Hewan</th>
                    <th>Ras</th>
                    <th>Umur</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$result->num_rows): ?>
                <tr>
                    <td colspan="7" style="text-align:center;">Belum ada data hewan.</td>
                </tr>
            <?php endif; ?>
            <?php while ($r = $result->fetch_assoc()): ?>
                <tr>
                    <?php foreach ([
                        $r['id_hewan'],
                        $r['id_pemilik'] . (!empty($r['nama_pemilik']) ? ' - ' . $r['nama_pemilik'] : ''),
                        $r['jenis_hewan'],
                        $r['nama_hewan'],
                        $r['ras'],
                        $r['umur'] . ' Tahun'
                    ] as $v): ?>
                        <td><?= aman($v) ?></td>
                    <?php endforeach; ?>
                    <td>
                        <a class="btn-edit" href="hewan.php?edit=<?= urlencode($r['id_hewan']) ?>">Edit</a>
                        <form method="POST"
                              action="hewan.php"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus data hewan ini?');">
                            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="aksi" value="delete">
                            <input type="hidden" name="id_hewan" value="<?= aman($r['id_hewan']) ?>">
                            <button class="btn-delete" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <a class="btn-back" href="index_project1_pbd.php">⬅️ Kembali ke Dashboard</a>
    </div>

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
<?php
session_start();
require_once 'koneksi.php';
if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}
if (!isset($koneksi) && isset($mysqli)) {
    $koneksi = $mysqli;
}
if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php");
}
$koneksi->set_charset("utf8mb4");

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_detail = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'create') {
            $id_detail    = trim($_POST['id_detail'] ?? '');
            $id_penitipan = trim($_POST['id_penitipan'] ?? '');
            $id_layanan   = trim($_POST['id_layanan'] ?? '');
            $jumlah       = trim($_POST['jumlah'] ?? '');

            if ($id_detail === '' || $id_penitipan === '' || $id_layanan === '' || $jumlah === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_detail) > 4 ||
                strlen($id_penitipan) > 4 ||
                strlen($id_layanan) > 4
            ) {
                $message = "Panjang ID maksimal 4 karakter!";
            } elseif (!ctype_digit($jumlah) || (int)$jumlah <= 0) {
                $message = "Jumlah harus berupa angka bulat lebih dari 0!";
            } else {
                $jumlah_int = (int)$jumlah;

                $cek = $koneksi->prepare(
                    "SELECT id_detail FROM tbl_detail_layanan_1019 WHERE id_detail = ?"
                );
                $cek->bind_param("s", $id_detail);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID Detail sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_detail_layanan_1019 (id_detail, id_penitipan, id_layanan, jumlah) VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param("sssi", $id_detail, $id_penitipan, $id_layanan, $jumlah_int);
                    $stmt->execute();
                    $stmt->close();
                    header("Location: detail_layanan.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }

        if ($aksi === 'update') {
            $id_detail    = trim($_POST['id_detail'] ?? '');
            $id_penitipan = trim($_POST['id_penitipan'] ?? '');
            $id_layanan   = trim($_POST['id_layanan'] ?? '');
            $jumlah       = trim($_POST['jumlah'] ?? '');

            if ($id_detail === '' || $id_penitipan === '' || $id_layanan === '' || $jumlah === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_detail) > 4 ||
                strlen($id_penitipan) > 4 ||
                strlen($id_layanan) > 4
            ) {
                $message = "Panjang ID maksimal 4 karakter!";
            } elseif (!ctype_digit($jumlah) || (int)$jumlah <= 0) {
                $message = "Jumlah harus berupa angka bulat lebih dari 0!";
            } else {
                $jumlah_int = (int)$jumlah;

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_detail_layanan_1019 SET id_penitipan = ?, id_layanan = ?, jumlah = ? WHERE id_detail = ?"
                );
                $stmt->bind_param("ssis", $id_penitipan, $id_layanan, $jumlah_int, $id_detail);
                $stmt->execute();
                $stmt->close();
                header("Location: detail_layanan.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_detail = trim($_POST['id_detail'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_detail_layanan_1019 WHERE id_detail = ?"
            );
            $stmt->bind_param("s", $id_detail);
            $stmt->execute();
            $stmt->close();
            header("Location: detail_layanan.php?success=3");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1452) {
            $message = "ID Penitipan atau ID Layanan tidak ditemukan di tabel referensi.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Detail sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit'])) {
    $id_detail = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_detail_layanan_1019 WHERE id_detail = ?"
    );
    $stmt->bind_param("s", $id_detail);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_detail = $result_edit->fetch_assoc();
    $stmt->close();
    if (!$edit_detail) {
        $message = "Data detail layanan tidak ditemukan!";
    }
}

$list_penitipan = $koneksi->query(
    "SELECT id_penitipan, id_hewan FROM tbl_penitipan_1019 ORDER BY id_penitipan ASC"
);
$list_layanan = $koneksi->query(
    "SELECT id_layanan, nama_layanan, tarif_layanan FROM tbl_layanan_1019 ORDER BY id_layanan ASC"
);

$result = $koneksi->query(
    "SELECT d.id_detail, d.id_penitipan, d.id_layanan, l.nama_layanan, d.jumlah
     FROM tbl_detail_layanan_1019 d
     LEFT JOIN tbl_layanan_1019 l ON d.id_layanan = l.id_layanan
     ORDER BY d.id_detail ASC"
);

$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);

$pesan_sukses = [
    '1' => 'Data detail layanan berhasil ditambahkan!',
    '2' => 'Data detail layanan berhasil diperbarui!',
    '3' => 'Data detail layanan berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Detail Layanan - Petshop</title>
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
        <a href="penitipan.php">📋 Data Penitipan</a>
        <a href="layanan.php">✂️ Data Layanan</a>
        <a href="detail_layanan.php" class="active">📑 Detail Layanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>📑 Data Detail Layanan</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error">
                <?= aman($message); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success">
                <?= aman($pesan_sukses[$success]); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="detail_layanan.php">
            <h3>
                <?= $edit_detail ? "✏️ Edit Data Detail Layanan" : "➕ Tambah Data Detail Layanan"; ?>
            </h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit_detail ? 'update' : 'create'; ?>">

            <label>ID Detail:</label>
            <input type="text"
                   name="id_detail"
                   maxlength="4"
                   placeholder="Contoh: D001"
                   value="<?= aman($edit_detail['id_detail'] ?? ''); ?>"
                   <?= $edit_detail ? 'readonly' : ''; ?>
                   required>

            <label>ID Penitipan:</label>
            <select name="id_penitipan" required>
                <option value="">-- Pilih Penitipan --</option>
                <?php if ($list_penitipan && $list_penitipan->num_rows > 0): ?>
                    <?php while ($pn = $list_penitipan->fetch_assoc()): ?>
                        <option value="<?= aman($pn['id_penitipan']); ?>"
                            <?= (($edit_detail['id_penitipan'] ?? '') === $pn['id_penitipan']) ? 'selected' : ''; ?>>
                            <?= aman($pn['id_penitipan'] . ' (Hewan: ' . $pn['id_hewan'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label>Layanan:</label>
            <select name="id_layanan" required>
                <option value="">-- Pilih Layanan --</option>
                <?php if ($list_layanan && $list_layanan->num_rows > 0): ?>
                    <?php while ($ly = $list_layanan->fetch_assoc()): ?>
                        <option value="<?= aman($ly['id_layanan']); ?>"
                            <?= (($edit_detail['id_layanan'] ?? '') === $ly['id_layanan']) ? 'selected' : ''; ?>>
                            <?= aman($ly['id_layanan'] . ' - ' . $ly['nama_layanan']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label>Jumlah:</label>
            <input type="number"
                   name="jumlah"
                   min="1"
                   max="99"
                   placeholder="Contoh: 1"
                   value="<?= aman($edit_detail['jumlah'] ?? ''); ?>"
                   required>

            <button type="submit">
                <?= $edit_detail ? "💾 Update" : "✅ Tambah"; ?>
            </button>
            <?php if ($edit_detail): ?>
                <a href="detail_layanan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Detail Layanan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Detail</th>
                    <th>ID Penitipan</th>
                    <th>Layanan</th>
                    <th>Jumlah</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_detail']); ?></td>
                        <td><?= aman($row['id_penitipan']); ?></td>
                        <td>
                            <?= aman($row['id_layanan']); ?>
                            <?= !empty($row['nama_layanan']) ? ' - ' . aman($row['nama_layanan']) : ''; ?>
                        </td>
                        <td><?= aman($row['jumlah']); ?></td>
                        <td>
                            <a href="detail_layanan.php?edit=<?= urlencode($row['id_detail']); ?>" class="btn-edit">Edit</a>
                            <form method="POST"
                                  action="detail_layanan.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data detail layanan ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_detail" value="<?= aman($row['id_detail']); ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">Belum ada data detail layanan.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
        <a href="index_project1_pbd.php" class="btn-back">⬅️ Kembali ke Dashboard</a>
    </div>

    <footer>
        <p>&copy; 2026 Happy Paws <i class="fa-solid fa-paw"></i> Website. All rights reserved.</p>
        <p>
            <a
            href="https://www.instagram.com/angealcd?igsh=MWFhOXIzeWY1YWwzbQ=="
            target="_blank"><i class="fa-brands fa-instagram"></i> Instagram</a>
            <a
            href="https://www.tiktok.com/@loavbyu?_r=1&_t=ZS-973bvavwx8i"
            target="_blank"><i class="fa-brands fa-tiktok"></i> Tiktok</a>
            <a
            href="https://www.youtube.com/@angealcd"
            target="_blank"><i class="fa-brands fa-youtube"></i> YouTube</a>
        </p>
        <p> Contact: <a href="mailto:2559201019@umko.ac.id"><i class="fa-solid fa-envelope"></i> 2559201019@umko.ac.id</a></p>
    </footer>
</body>
</html>
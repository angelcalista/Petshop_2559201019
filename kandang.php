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
$edit_kandang = null;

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
            $id_kandang     = trim($_POST['id_kandang'] ?? '');
            $kode_kandang   = trim($_POST['kode_kandang'] ?? '');
            $kategori       = trim($_POST['kategori'] ?? '');
            $kapasitas      = trim($_POST['kapasitas'] ?? '');
            $tarif_per_hari = trim($_POST['tarif_per_hari'] ?? '');

            if ($id_kandang === '' || $kode_kandang === '' || $kategori === '' || $kapasitas === '' || $tarif_per_hari === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_kandang) > 4 ||
                strlen($kode_kandang) > 4 ||
                mb_strlen($kategori) > 20
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!ctype_digit($kapasitas) || (int)$kapasitas <= 0) {
                $message = "Kapasitas harus berupa angka bulat lebih dari 0!";
            } elseif (!is_numeric($tarif_per_hari) || (float)$tarif_per_hari < 0 || (float)$tarif_per_hari > 999999.99) {
                $message = "Tarif per hari tidak valid (maksimal 999999.99)!";
            } else {
                $kapasitas_int = (int)$kapasitas;
                $tarif_float   = (float)$tarif_per_hari;

                $cek = $koneksi->prepare(
                    "SELECT id_kandang FROM tbl_kandang_1019 WHERE id_kandang = ?"
                );
                $cek->bind_param("s", $id_kandang);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID Kandang sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_kandang_1019 (id_kandang, kode_kandang, kategori, kapasitas, tarif_per_hari) VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param("sssid", $id_kandang, $kode_kandang, $kategori, $kapasitas_int, $tarif_float);
                    $stmt->execute();
                    $stmt->close();
                    header("Location: kandang.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }

        if ($aksi === 'update') {
            $id_kandang     = trim($_POST['id_kandang'] ?? '');
            $kode_kandang   = trim($_POST['kode_kandang'] ?? '');
            $kategori       = trim($_POST['kategori'] ?? '');
            $kapasitas      = trim($_POST['kapasitas'] ?? '');
            $tarif_per_hari = trim($_POST['tarif_per_hari'] ?? '');

            if ($id_kandang === '' || $kode_kandang === '' || $kategori === '' || $kapasitas === '' || $tarif_per_hari === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_kandang) > 4 ||
                strlen($kode_kandang) > 4 ||
                mb_strlen($kategori) > 20
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!ctype_digit($kapasitas) || (int)$kapasitas <= 0) {
                $message = "Kapasitas harus berupa angka bulat lebih dari 0!";
            } elseif (!is_numeric($tarif_per_hari) || (float)$tarif_per_hari < 0 || (float)$tarif_per_hari > 999999.99) {
                $message = "Tarif per hari tidak valid (maksimal 999999.99)!";
            } else {
                $kapasitas_int = (int)$kapasitas;
                $tarif_float   = (float)$tarif_per_hari;

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_kandang_1019 SET kode_kandang = ?, kategori = ?, kapasitas = ?, tarif_per_hari = ? WHERE id_kandang = ?"
                );
                $stmt->bind_param("ssids", $kode_kandang, $kategori, $kapasitas_int, $tarif_float, $id_kandang);
                $stmt->execute();
                $stmt->close();
                header("Location: kandang.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_kandang = trim($_POST['id_kandang'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_kandang_1019 WHERE id_kandang = ?"
            );
            $stmt->bind_param("s", $id_kandang);
            $stmt->execute();
            $stmt->close();
            header("Location: kandang.php?success=3");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data kandang tidak dapat dihapus karena masih digunakan pada tabel penitipan.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Kandang sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit'])) {
    $id_kandang = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_kandang_1019 WHERE id_kandang = ?"
    );
    $stmt->bind_param("s", $id_kandang);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_kandang = $result_edit->fetch_assoc();
    $stmt->close();
    if (!$edit_kandang) {
        $message = "Data kandang tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT id_kandang, kode_kandang, kategori, kapasitas, tarif_per_hari 
     FROM tbl_kandang_1019 
     ORDER BY id_kandang ASC"
);

$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);

$pesan_sukses = [
    '1' => 'Data kandang berhasil ditambahkan!',
    '2' => 'Data kandang berhasil diperbarui!',
    '3' => 'Data kandang berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kandang - Petshop</title>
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
        <a href="kandang.php" class="active">🏠 Data Kandang</a>
        <a href="penitipan.php">📋 Data Penitipan</a>
        <a href="layanan.php">✂️ Data Layanan</a>
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>🏠 Data Kandang Petshop</h2>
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

        <form method="POST" action="kandang.php">
            <h3>
                <?= $edit_kandang ? "✏️ Edit Data Kandang" : "➕ Tambah Data Kandang"; ?>
            </h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit_kandang ? 'update' : 'create'; ?>">

            <label>ID Kandang:</label>
            <input type="text"
                   name="id_kandang"
                   maxlength="4"
                   placeholder="Contoh: K001"
                   value="<?= aman($edit_kandang['id_kandang'] ?? ''); ?>"
                   <?= $edit_kandang ? 'readonly' : ''; ?>
                   required>

            <label>Kode Kandang:</label>
            <input type="text"
                   name="kode_kandang"
                   maxlength="4"
                   placeholder="Contoh: A01"
                   value="<?= aman($edit_kandang['kode_kandang'] ?? ''); ?>"
                   required>

            <label>Kategori:</label>
            <input type="text"
                   name="kategori"
                   maxlength="20"
                   placeholder="Contoh: Kucing, Anjing Kecil, Kelinci"
                   value="<?= aman($edit_kandang['kategori'] ?? ''); ?>"
                   required>

            <label>Kapasitas (Ekor):</label>
            <input type="number"
                   name="kapasitas"
                   min="1"
                   max="99"
                   placeholder="Contoh: 2"
                   value="<?= aman($edit_kandang['kapasitas'] ?? ''); ?>"
                   required>

            <label>Tarif per Hari (Rp):</label>
            <input type="number"
                   name="tarif_per_hari"
                   step="0.01"
                   min="0"
                   max="999999.99"
                   placeholder="Contoh: 35000"
                   value="<?= aman($edit_kandang['tarif_per_hari'] ?? ''); ?>"
                   required>

            <button type="submit">
                <?= $edit_kandang ? "💾 Update" : "✅ Tambah"; ?>
            </button>
            <?php if ($edit_kandang): ?>
                <a href="kandang.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Kandang</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Kandang</th>
                    <th>Kode Kandang</th>
                    <th>Kategori</th>
                    <th>Kapasitas</th>
                    <th>Tarif per Hari</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_kandang']); ?></td>
                        <td><?= aman($row['kode_kandang']); ?></td>
                        <td><?= aman($row['kategori']); ?></td>
                        <td><?= aman($row['kapasitas']); ?> Ekor</td>
                        <td>Rp <?= number_format((float)$row['tarif_per_hari'], 2, ',', '.'); ?></td>
                        <td>
                            <a href="kandang.php?edit=<?= urlencode($row['id_kandang']); ?>" class="btn-edit">Edit</a>
                            <form method="POST"
                                  action="kandang.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data kandang ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_kandang" value="<?= aman($row['id_kandang']); ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;">Belum ada data kandang.</td>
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
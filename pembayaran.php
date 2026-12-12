<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once 'koneksi.php';
$koneksi->set_charset('utf8mb4');

function aman($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rp($v)
{
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

function satu($db, $sql, $id)
{
    $s = $db->prepare($sql);
    $s->bind_param('s', $id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    return $r;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$edit = false;
$input = [
    'id_bayar'      => '',
    'id_penitipan'  => '',
    'tanggal_bayar' => '',
    'metode_bayar'  => '',
    'status_bayar'  => ''
];

$metode = ['Cash', 'Qris', 'Transfer', 'E-wallet'];
$status = ['Menunggu', 'Berhasil', 'Gagal'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id   = trim((string)($_POST['id_bayar'] ?? ''));
    $tx   = false;

    try {
        if (!in_array($aksi, ['create', 'update', 'delete'], true) || $id === '' || strlen($id) > 4) {
            throw new RuntimeException('ID Bayar atau aksi tidak valid (maksimal 4 karakter).');
        }

        $edit = ($aksi === 'update');

        if ($aksi !== 'delete') {
            foreach ($input as $key => $v) {
                $input[$key] = trim((string)($_POST[$key] ?? ''));
            }
            $pn = $input['id_penitipan'];
            $m  = $input['metode_bayar'];
            $st = $input['status_bayar'];

            $raw_tgl = $input['tanggal_bayar'];
            if (strlen($raw_tgl) === 16) {
                $raw_tgl .= ':00';
            }
            $dt = DateTime::createFromFormat('!Y-m-d\TH:i:s', $raw_tgl);

            if (
                !$dt || $dt->format('Y-m-d\TH:i:s') !== $raw_tgl ||
                !in_array($m, $metode, true) ||
                !in_array($st, $status, true) ||
                $pn === '' || strlen($pn) > 4
            ) {
                throw new RuntimeException('Lengkapi data pembayaran dengan benar.');
            }
            $tanggal = $dt->format('Y-m-d H:i:s');
        } else {
            $lama = satu($koneksi, 'SELECT id_penitipan FROM tbl_pembayaran_1019 WHERE id_bayar = ?', $id);
            if (!$lama) {
                throw new RuntimeException('Data pembayaran tidak ditemukan.');
            }
            $pn = $lama['id_penitipan'];
        }

        $koneksi->begin_transaction();
        $tx = true;

        $induk = satu($koneksi, 'SELECT id_penitipan FROM tbl_penitipan_1019 WHERE id_penitipan = ? FOR UPDATE', $pn);
        if (!$induk) {
            throw new RuntimeException('Data penitipan tidak ditemukan.');
        }

        $lama = satu($koneksi, 'SELECT * FROM tbl_pembayaran_1019 WHERE id_bayar = ? FOR UPDATE', $id);
        if ($aksi !== 'create' && (!$lama || $lama['id_penitipan'] !== $pn)) {
            throw new RuntimeException('Data pembayaran tidak ditemukan atau penitipan tidak boleh diganti.');
        }

        if ($aksi === 'delete') {
            $s = $koneksi->prepare('DELETE FROM tbl_pembayaran_1019 WHERE id_bayar = ?');
            $s->bind_param('s', $id);
        } elseif ($aksi === 'create') {
            $s = $koneksi->prepare(
                'INSERT INTO tbl_pembayaran_1019 (id_bayar, id_penitipan, metode_bayar, tanggal_bayar, status_bayar) VALUES (?, ?, ?, ?, ?)'
            );
            $s->bind_param('sssss', $id, $pn, $m, $tanggal, $st);
        } else {
            $s = $koneksi->prepare(
                'UPDATE tbl_pembayaran_1019 SET metode_bayar = ?, tanggal_bayar = ?, status_bayar = ? WHERE id_bayar = ?'
            );
            $s->bind_param('ssss', $m, $tanggal, $st, $id);
        }

        $s->execute();
        $s->close();
        $koneksi->commit();
        $tx = false;

        header('Location: pembayaran.php?success=' . ($aksi === 'delete' ? '3' : ($edit ? '2' : '1')));
        exit;
    } catch (Throwable $e) {
        if ($tx) {
            $koneksi->rollback();
        }
        if ($e instanceof mysqli_sql_exception) {
            error_log($e->getMessage());
            $message = match ($e->getCode()) {
                1062    => 'ID Bayar sudah terdaftar!',
                1452    => 'Data penitipan tidak valid.',
                1451    => 'Data pembayaran tidak dapat dihapus karena masih digunakan.',
                default => 'Operasi database gagal. Periksa struktur tabel.'
            };
        } else {
            $message = $e instanceof RuntimeException ? $e->getMessage() : 'Operasi gagal.';
        }
    }
}

if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $data = satu($koneksi, 'SELECT * FROM tbl_pembayaran_1019 WHERE id_bayar = ?', (string)$_GET['edit']);
    if ($data) {
        $input = $data;
        $input['tanggal_bayar'] = date('Y-m-d\TH:i:s', strtotime($data['tanggal_bayar']));
        $edit = true;
    } else {
        $message = 'Data pembayaran tidak ditemukan.';
    }
}

$asal = $edit ? satu($koneksi, 'SELECT * FROM tbl_pembayaran_1019 WHERE id_bayar = ?', $input['id_bayar']) : null;

$penitipan = $koneksi->query(
    "SELECT p.id_penitipan,
            p.biaya_penitipan,
            GREATEST(1, DATEDIFF(p.tanggal_rencana_keluar, p.tanggal_masuk)) AS lama_penitipan,
            h.nama_hewan,
            pm.nama_pemilik,
            COALESCE(dl.biaya_layanan, 0) AS biaya_layanan,
            (p.biaya_penitipan + COALESCE(dl.biaya_layanan, 0)) AS total_tagihan,
            IF(COALESCE(pb.sudah_lunas, 0) > 0, (p.biaya_penitipan + COALESCE(dl.biaya_layanan, 0)), 0) AS total_bayar
     FROM tbl_penitipan_1019 p
     JOIN tbl_hewan_1019 h ON h.id_hewan = p.id_hewan
     JOIN tbl_pemilik_1019 pm ON pm.id_pemilik = h.id_pemilik
     LEFT JOIN (
         SELECT d.id_penitipan, SUM(d.jumlah * l.tarif_layanan) AS biaya_layanan
         FROM tbl_detail_layanan_1019 d
         JOIN tbl_layanan_1019 l ON l.id_layanan = d.id_layanan
         GROUP BY d.id_penitipan
     ) dl ON dl.id_penitipan = p.id_penitipan
     LEFT JOIN (
         SELECT id_penitipan, COUNT(*) AS sudah_lunas
         FROM tbl_pembayaran_1019
         WHERE status_bayar = 'Berhasil'
         GROUP BY id_penitipan
     ) pb ON pb.id_penitipan = p.id_penitipan
     ORDER BY p.id_penitipan ASC"
)->fetch_all(MYSQLI_ASSOC);

$result = $koneksi->query(
    "SELECT b.id_bayar,
            b.id_penitipan,
            b.metode_bayar,
            b.tanggal_bayar,
            b.status_bayar,
            h.nama_hewan,
            pm.nama_pemilik,
            t.nama_petugas,
            p.biaya_penitipan,
            COALESCE(dl.biaya_layanan, 0) AS biaya_layanan,
            (p.biaya_penitipan + COALESCE(dl.biaya_layanan, 0)) AS total_tagihan,
            IF(b.status_bayar = 'Berhasil', (p.biaya_penitipan + COALESCE(dl.biaya_layanan, 0)), 0) AS total_dibayar,
            IF(b.status_bayar = 'Berhasil', 0, (p.biaya_penitipan + COALESCE(dl.biaya_layanan, 0))) AS sisa_tagihan
     FROM tbl_pembayaran_1019 b
     JOIN tbl_penitipan_1019 p ON p.id_penitipan = b.id_penitipan
     JOIN tbl_hewan_1019 h ON h.id_hewan = p.id_hewan
     JOIN tbl_pemilik_1019 pm ON pm.id_pemilik = h.id_pemilik
     JOIN tbl_petugas_1019 t ON t.id_petugas = p.id_petugas
     LEFT JOIN (
         SELECT d.id_penitipan, SUM(d.jumlah * l.tarif_layanan) AS biaya_layanan
         FROM tbl_detail_layanan_1019 d
         JOIN tbl_layanan_1019 l ON l.id_layanan = d.id_layanan
         GROUP BY d.id_penitipan
     ) dl ON dl.id_penitipan = p.id_penitipan
     ORDER BY b.tanggal_bayar DESC, b.id_bayar ASC"
);

$pesan_sukses = [
    '1' => 'Data pembayaran berhasil ditambahkan!',
    '2' => 'Data pembayaran berhasil diperbarui!',
    '3' => 'Data pembayaran berhasil dihapus!'
];
$success = (string)($_GET['success'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembayaran - Petshop</title>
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
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php" class="active">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>💳 Data Pembayaran</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]) ?></div>
        <?php endif; ?>
        <?php if (!$penitipan): ?>
            <div class="alert error">Isi data penitipan terlebih dahulu.</div>
        <?php endif; ?>

        <form method="POST" action="pembayaran.php">
            <h3><?= $edit ? '✏️ Edit Data Pembayaran' : '➕ Tambah Data Pembayaran' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create' ?>">

            <label for="id_bayar">ID Bayar:</label>
            <input type="text"
                   id="id_bayar"
                   name="id_bayar"
                   maxlength="4"
                   placeholder="Contoh: B001"
                   value="<?= aman($input['id_bayar']) ?>"
                   <?= $edit ? 'readonly' : '' ?>
                   required>

            <label for="id_penitipan">Penitipan Hewan:</label>
            <select id="id_penitipan" name="id_penitipan" <?= $edit ? 'disabled' : '' ?> required>
                <option value="">-- Pilih Penitipan --</option>
                <?php foreach ($penitipan as $p):
                    $selected = $p['id_penitipan'] === ($asal['id_penitipan'] ?? $input['id_penitipan']); ?>
                    <option value="<?= aman($p['id_penitipan']) ?>"
                            data-lama="<?= aman($p['lama_penitipan']) ?>"
                            data-biaya="<?= aman($p['biaya_penitipan']) ?>"
                            data-layanan="<?= aman($p['biaya_layanan']) ?>"
                            data-tagihan="<?= aman($p['total_tagihan']) ?>"
                            data-bayar="<?= aman($p['total_bayar']) ?>"
                            <?= $selected ? 'selected' : '' ?>>
                        <?= aman($p['id_penitipan'] . ' - ' . $p['nama_hewan'] . ' (' . $p['nama_pemilik'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($edit): ?>
                <input type="hidden" name="id_penitipan" value="<?= aman($asal['id_penitipan'] ?? $input['id_penitipan']) ?>">
            <?php endif; ?>

            <label>Lama Penitipan (hari):</label>
            <input type="text" id="lama" readonly>

            <label>Biaya Penitipan:</label>
            <input type="text" id="biaya" readonly>

            <label>Biaya Layanan Selesai:</label>
            <input type="text" id="layanan" readonly>

            <label>Total Tagihan:</label>
            <input type="text" id="tagihan" readonly>

            <label>Total Bayar Sebelumnya:</label>
            <input type="text" id="dibayar" readonly>

            <label>Sisa Tagihan:</label>
            <input type="text" id="sisa" readonly>

            <label for="tanggal_bayar">Tanggal Bayar:</label>
            <input type="datetime-local"
                   id="tanggal_bayar"
                   name="tanggal_bayar"
                   step="1"
                   value="<?= aman($input['tanggal_bayar']) ?>"
                   required>

            <label for="metode_bayar">Metode Bayar:</label>
            <select id="metode_bayar" name="metode_bayar" required>
                <option value="">-- Pilih Metode --</option>
                <?php foreach ($metode as $m): ?>
                    <option value="<?= aman($m) ?>" <?= $input['metode_bayar'] === $m ? 'selected' : '' ?>>
                        <?= aman($m) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="status_bayar">Status Bayar:</label>
            <select id="status_bayar" name="status_bayar" required>
                <option value="">-- Pilih Status --</option>
                <?php foreach ($status as $st): ?>
                    <option value="<?= aman($st) ?>" <?= $input['status_bayar'] === $st ? 'selected' : '' ?>>
                        <?= aman($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <br><br>

            <button type="submit" <?= !$penitipan ? 'disabled' : '' ?>>
                <?= $edit ? '💾 Update' : '✅ Tambah' ?>
            </button>
            <?php if ($edit): ?>
                <a class="btn-cancel" href="pembayaran.php">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Pembayaran</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Bayar</th>
                    <th>Penitipan</th>
                    <th>Hewan</th>
                    <th>Pemilik</th>
                    <th>Petugas</th>
                    <th>Tanggal Bayar</th>
                    <th>Metode</th>
                    <th>Biaya Kandang</th>
                    <th>Biaya Layanan</th>
                    <th>Total Tagihan</th>
                    <th>Total Dibayar</th>
                    <th>Sisa</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$result->num_rows): ?>
                    <tr>
                        <td colspan="14" style="text-align:center;">Belum ada data pembayaran.</td>
                    </tr>
                <?php endif; ?>
                <?php while ($r = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($r['id_bayar']) ?></td>
                        <td><?= aman($r['id_penitipan']) ?></td>
                        <td><?= aman($r['nama_hewan']) ?></td>
                        <td><?= aman($r['nama_pemilik']) ?></td>
                        <td><?= aman($r['nama_petugas']) ?></td>
                        <td><?= aman(date('d-m-Y H:i:s', strtotime($r['tanggal_bayar']))) ?></td>
                        <td><?= aman($r['metode_bayar']) ?></td>
                        <td><?= aman(rp($r['biaya_penitipan'])) ?></td>
                        <td><?= aman(rp($r['biaya_layanan'])) ?></td>
                        <td><?= aman(rp($r['total_tagihan'])) ?></td>
                        <td><?= aman(rp($r['total_dibayar'])) ?></td>
                        <td><?= aman(rp($r['sisa_tagihan'])) ?></td>
                        <td><?= aman($r['status_bayar']) ?></td>
                        <td>
                            <a class="btn-edit" href="pembayaran.php?edit=<?= urlencode($r['id_bayar']) ?>">Edit</a>
                            <form method="POST"
                                  action="pembayaran.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data pembayaran ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_bayar" value="<?= aman($r['id_bayar']) ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <a href="index_project1_pbd.php" class="btn-back">⬅️ Kembali ke Dashboard</a>
    </div>

    <script>
        const pn = document.getElementById('id_penitipan');
        const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');

        function hitung() {
            const o = pn.selectedOptions[0];
            const d = o?.dataset || {};
            const tag = Number(d.tagihan || 0),
                bayar = Number(d.bayar || 0),
                sisa = Math.max(0, tag - bayar);
            const rincian = {
                lama: d.lama || 0,
                biaya: rupiah(Number(d.biaya || 0)),
                layanan: rupiah(Number(d.layanan || 0)),
                tagihan: rupiah(tag),
                dibayar: rupiah(bayar),
                sisa: rupiah(sisa)
            };
            for (const [id, v] of Object.entries(rincian)) {
                document.getElementById(id).value = v;
            }
        }

        pn.addEventListener('change', hitung);
        hitung();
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

<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";
$error = "";

$status_valid = [
    "Menunggu",
    "Diproses",
    "Selesai",
    "Dibatalkan"
];

// Tambah pesanan
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["tambah"])) {
    $nama_pemesan = trim($_POST["nama_pemesan"] ?? "");
    $menu_id = (int) ($_POST["menu_id"] ?? 0);
    $jumlah = (int) ($_POST["jumlah"] ?? 0);

    if ($nama_pemesan === "" || $menu_id < 1 || $jumlah < 1) {
        $error = "Nama pemesan, menu, dan jumlah wajib diisi.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            // Kunci data menu agar stok tidak dipesan melebihi persediaan
            $stmt = mysqli_prepare(
                $conn,
                "SELECT nama, harga, stok FROM menu WHERE id = ? FOR UPDATE"
            );
            mysqli_stmt_bind_param($stmt, "i", $menu_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $menu = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$menu) {
                throw new Exception("Menu tidak ditemukan.");
            }

            if ($jumlah > (int) $menu["stok"]) {
                throw new Exception(
                    "Stok tidak mencukupi. Tersedia: " . (int) $menu["stok"]
                );
            }

            $total_harga = (int) $menu["harga"] * $jumlah;

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO pesanan
                (nama_pemesan, menu_id, jumlah, total_harga, status)
                VALUES (?, ?, ?, ?, 'Menunggu')"
            );
            mysqli_stmt_bind_param(
                $stmt,
                "siii",
                $nama_pemesan,
                $menu_id,
                $jumlah,
                $total_harga
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE menu SET stok = stok - ? WHERE id = ? AND stok >= ?"
            );
            mysqli_stmt_bind_param($stmt, "iii", $jumlah, $menu_id, $jumlah);

            if (!mysqli_stmt_execute($stmt) ||
                mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new Exception("Stok gagal diperbarui.");
            }
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            header("Location: index.php?berhasil=tambah");
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                mysqli_stmt_close($stmt);
            }
            $error = $e->getMessage();
        }
    }
}

// Ubah status pesanan
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ubah_status"])) {
    $id = (int) ($_POST["id"] ?? 0);
    $status = $_POST["status"] ?? "";

    if ($id < 1 || !in_array($status, $status_valid, true)) {
        $error = "ID pesanan atau status tidak valid.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pesanan SET status = ? WHERE id = ?"
        );

        if (!$stmt) {
            $error = "Gagal menyiapkan query: " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "si", $status, $id);

            if (mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_affected_rows($stmt) >= 0) {
                    mysqli_stmt_close($stmt);
                    header("Location: index.php?berhasil=status");
                    exit;
                }
            }

            $error = "Gagal mengubah status: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

// Pesan setelah redirect
if (($_GET["berhasil"] ?? "") === "tambah") {
    $pesan = "Pesanan berhasil ditambahkan.";
} elseif (($_GET["berhasil"] ?? "") === "status") {
    $pesan = "Status pesanan berhasil diperbarui.";
}

// Ambil menu tersedia
$daftar_menu = mysqli_query(
    $conn,
    "SELECT id, nama, harga, stok
     FROM menu
     WHERE stok > 0
     ORDER BY nama"
);

if (!$daftar_menu) {
    die("Gagal mengambil menu: " . mysqli_error($conn));
}

// Ambil seluruh pesanan, termasuk jika data menu sudah tidak tersedia
$daftar_pesanan = mysqli_query(
    $conn,
    "SELECT p.id, p.nama_pemesan, p.menu_id, p.jumlah,
            p.total_harga, p.status, p.waktu_pesan,
            m.nama AS nama_menu
     FROM pesanan p
     LEFT JOIN menu m ON p.menu_id = m.id
     ORDER BY p.waktu_pesan DESC, p.id DESC"
);

if (!$daftar_pesanan) {
    die("Gagal mengambil pesanan: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pemesanan - Kantin Digital</title>
<style>
*{box-sizing:border-box}
body{margin:0;padding:24px;background:#f1f5f9;color:#1e293b;font-family:Arial,sans-serif}
.container{max-width:1200px;margin:auto}
.header,.panel{background:#fff;padding:24px;margin-bottom:22px;border-radius:12px;box-shadow:0 4px 14px #00000008}
h1,h2{margin-top:0}
.kembali{display:inline-block;margin-bottom:16px;color:#2563eb;text-decoration:none}
.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
label{display:block;margin-bottom:8px;font-weight:bold;font-size:14px}
input,select{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:7px;background:white}
button,.btn{border:0;padding:10px 14px;border-radius:7px;cursor:pointer;color:white;background:#2563eb;font-size:14px}
.tambah{margin-top:18px}
.sukses,.gagal{padding:12px;border-radius:7px;margin:12px 0}
.sukses{background:#dcfce7;color:#166534}
.gagal{background:#fee2e2;color:#991b1b}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:950px}
th,td{padding:12px;text-align:left;border-bottom:1px solid #e2e8f0}
th{background:#eff6ff;color:#1e40af}
.status-form{display:flex;gap:7px;min-width:230px}
.status-form select{min-width:130px;padding:8px}
.status-form button{padding:8px;background:#0f766e}
.status{display:inline-block;padding:5px 9px;border-radius:20px;background:#e2e8f0;font-size:12px}
@media(max-width:700px){body{padding:12px}.header,.panel{padding:16px}.form-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">

<section class="header">
<a class="kembali" href="../dashboard/index.php">← Kembali ke Dashboard</a>
<h1>🛒 Pemesanan Kantin Digital</h1>
<p>Tambah pesanan dan kelola status pesanan.</p>
</section>

<section class="panel">
<h2>Tambah Pesanan</h2>

<?php if ($pesan !== ""): ?>
<div class="sukses"><?= htmlspecialchars($pesan) ?></div>
<?php endif; ?>

<?php if ($error !== ""): ?>
<div class="gagal"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST">
<div class="form-grid">
<div>
<label for="nama_pemesan">Nama Pemesan</label>
<input id="nama_pemesan" type="text" name="nama_pemesan"
maxlength="100" placeholder="Nama pemesan" required>
</div>
<div>
<label for="menu_id">Pilih Menu</label>
<select id="menu_id" name="menu_id" required>
<option value="">-- Pilih Menu --</option>
<?php while ($m = mysqli_fetch_assoc($daftar_menu)): ?>
<option value="<?= (int)$m["id"] ?>">
<?= htmlspecialchars($m["nama"]) ?> —
Rp <?= number_format((int)$m["harga"], 0, ",", ".") ?>
(Stok: <?= (int)$m["stok"] ?>)
</option>
<?php endwhile; ?>
</select>
</div>
<div>
<label for="jumlah">Jumlah</label>
<input id="jumlah" type="number" name="jumlah" min="1"
placeholder="Jumlah pesanan" required>
</div>
</div>
<button class="tambah" type="submit" name="tambah">+ Simpan Pesanan</button>
</form>
</section>

<section class="panel">
<h2>Daftar Pesanan</h2>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>No.</th>
<th>ID</th>
<th>Nama Pemesan</th>
<th>Menu</th>
<th>Jumlah</th>
<th>Total Harga</th>
<th>Waktu Pesan</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php if (mysqli_num_rows($daftar_pesanan) > 0): ?>
<?php $no = 1; ?>
<?php while ($p = mysqli_fetch_assoc($daftar_pesanan)): ?>
<tr>
<td><?= $no++ ?></td>
<td><?= (int)$p["id"] ?></td>
<td><?= htmlspecialchars($p["nama_pemesan"]) ?></td>
<td><?= htmlspecialchars($p["nama_menu"] ?? "Menu tidak tersedia") ?></td>
<td><?= (int)$p["jumlah"] ?></td>
<td>Rp <?= number_format((int)$p["total_harga"], 0, ",", ".") ?></td>
<td><?= htmlspecialchars($p["waktu_pesan"] ?? "-") ?></td>
<td>
<form method="POST" class="status-form">
<input type="hidden" name="id" value="<?= (int)$p["id"] ?>">
<select name="status" aria-label="Status pesanan">
<?php foreach ($status_valid as $s): ?>
<option value="<?= htmlspecialchars($s) ?>"
<?= ($p["status"] === $s) ? "selected" : "" ?>>
<?= htmlspecialchars($s) ?>
</option>
<?php endforeach; ?>
</select>
<button type="submit" name="ubah_status">Simpan</button>
</form>
</td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="8">Belum ada pesanan.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</section>

</div>
</body>
</html>

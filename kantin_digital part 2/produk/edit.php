
<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$id = (int) ($_GET["id"] ?? 0);
$pesan = "";

// Ambil data menu
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, kategori, harga, stok
     FROM menu WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$menu = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$menu) {
    exit("Menu tidak ditemukan.");
}

// Proses perubahan data
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $kategori = trim($_POST["kategori"] ?? "");
    $harga = (int) ($_POST["harga"] ?? 0);
    $stok = (int) ($_POST["stok"] ?? -1);

    if (
        $nama === "" ||
        $kategori === "" ||
        $harga < 1 ||
        $stok < 0
    ) {
        $pesan = "Semua data harus diisi dengan benar.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE menu
             SET nama = ?, kategori = ?, harga = ?, stok = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssiii",
            $nama,
            $kategori,
            $harga,
            $stok,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: index.php");
            exit;
        } else {
            $pesan = "Gagal mengubah data menu.";
            mysqli_stmt_close($stmt);
        }
    }

    // Tampilkan kembali data yang baru diisi
    $menu["nama"] = $nama;
    $menu["kategori"] = $kategori;
    $menu["harga"] = $harga;
    $menu["stok"] = $stok;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Menu - Kantin Digital</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 450px;
            margin: 30px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px #00000015;
        }

        h2 {
            color: #1e293b;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            margin-top: 6px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
        }

        button {
            width: 100%;
            margin-top: 20px;
            padding: 12px;
            color: white;
            background: #2563eb;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .pesan {
            color: #dc2626;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Edit Menu</h2>

    <?php if ($pesan !== ""): ?>
        <p class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </p>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Menu</label>
        <input
            type="text"
            name="nama"
            value="<?= htmlspecialchars($menu["nama"]) ?>"
            required
        >

        <label>Kategori</label>
        <input
            type="text"
            name="kategori"
            value="<?= htmlspecialchars($menu["kategori"]) ?>"
            required
        >

        <label>Harga (Rp)</label>
        <input
            type="number"
            name="harga"
            min="1"
            value="<?= (int) $menu["harga"] ?>"
            required
        >

        <label>Stok</label>
        <input
            type="number"
            name="stok"
            min="0"
            value="<?= (int) $menu["stok"] ?>"
            required
        >

        <button type="submit">Simpan Perubahan</button>
    </form>

    <p><a href="index.php">← Kembali ke Data Menu</a></p>
</div>

</body>
</html>

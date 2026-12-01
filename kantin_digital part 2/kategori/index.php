
<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";

// Tambah kategori
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["tambah"])) {
    $nama = trim($_POST["nama_kategori"] ?? "");

    if ($nama === "") {
        $pesan = "Nama kategori wajib diisi.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO kategori (nama_kategori) VALUES (?)"
        );

        mysqli_stmt_bind_param($stmt, "s", $nama);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: index.php");
            exit;
        } else {
            $pesan = "Gagal menambah kategori. Nama mungkin sudah digunakan.";
            mysqli_stmt_close($stmt);
        }
    }
}

// Hapus kategori
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["hapus_id"])) {
    $id = (int) $_POST["hapus_id"];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM kategori WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: index.php");
        exit;
    } else {
        $pesan = "Kategori gagal dihapus. Periksa apakah kategori digunakan oleh data lain.";
        mysqli_stmt_close($stmt);
    }
}

// Ambil data kategori
$result = mysqli_query(
    $conn,
    "SELECT id, nama_kategori FROM kategori ORDER BY id DESC"
);

if (!$result) {
    die("Gagal mengambil kategori: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kategori - Kantin Digital</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        .container {
            max-width: 850px;
            margin: auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
        }

        input {
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
        }

        button {
            padding: 10px 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: white;
        }

        .tambah {
            background: #2563eb;
        }

        .hapus {
            background: #dc2626;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th, td {
            border: 1px solid #e2e8f0;
            padding: 12px;
            text-align: left;
        }

        th {
            background: #e2e8f0;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        .pesan {
            color: #dc2626;
        }
    </style>
</head>

<body>
<div class="container">
    <h2>Data Kategori</h2>

    <p><a href="../dashboard/index.php">← Kembali ke Dashboard</a></p>

    <?php if ($pesan !== ""): ?>
        <p class="pesan"><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input
            type="text"
            name="nama_kategori"
            placeholder="Masukkan nama kategori"
            maxlength="100"
            required
        >

        <button class="tambah" type="submit" name="tambah">
            Tambah Kategori
        </button>
    </form>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Kategori</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row["nama_kategori"]) ?></td>
                    <td>
                        <form method="POST"
                              onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                            <input
                                type="hidden"
                                name="hapus_id"
                                value="<?= (int) $row["id"] ?>"
                            >
                            <button class="hapus" type="submit">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="3">Belum ada kategori.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>


<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

$pesan = "";
$error = "";

$detail_id = (int) ($_GET["detail"] ?? 0);


/*
|--------------------------------------------------------------------------
| FUNGSI BANTU
|--------------------------------------------------------------------------
*/

function h($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        "UTF-8"
    );
}

function rupiah($angka)
{
    return "Rp " . number_format(
        (float) $angka,
        0,
        ",",
        "."
    );
}

function ikonKategori($kategori)
{
    $kategori = strtolower((string) $kategori);

    if (strpos($kategori, "minum") !== false) {
        return "🥤";
    }

    if (strpos($kategori, "snack") !== false) {
        return "🍟";
    }

    if (strpos($kategori, "ringan") !== false) {
        return "🍪";
    }

    if (strpos($kategori, "mie") !== false) {
        return "🍜";
    }

    if (strpos($kategori, "dessert") !== false) {
        return "🍰";
    }

    return "🍽️";
}


/*
|--------------------------------------------------------------------------
| TAMBAH PRODUK KE KERANJANG
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["tambah_keranjang"])
) {
    $menu_id = (int) ($_POST["menu_id"] ?? 0);
    $jumlah = (int) ($_POST["jumlah"] ?? 0);

    if ($menu_id <= 0 || $jumlah <= 0) {
        $error = "Pilih produk dan jumlah yang benar.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, nama, harga, stok
             FROM menu
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $menu_id
        );

        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $produk = mysqli_fetch_assoc($hasil);

        mysqli_stmt_close($stmt);

        if (!$produk) {
            $error = "Produk tidak ditemukan.";
        } elseif ($produk["stok"] <= 0) {
            $error = "Maaf, stok produk sedang habis.";
        } elseif (
            $jumlah
            + (int) ($_SESSION["keranjang"][$menu_id] ?? 0)
            > (int) $produk["stok"]
        ) {
            $error = "Jumlah pesanan melebihi stok yang tersedia.";
        } else {
            $_SESSION["keranjang"][$menu_id] =
                $jumlah
                + (int) ($_SESSION["keranjang"][$menu_id] ?? 0);

            header("Location: index.php?keranjang=1");
            exit;
        }
    }
}


/*
|--------------------------------------------------------------------------
| UBAH JUMLAH PRODUK DI KERANJANG
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["ubah_jumlah"])
) {
    $menu_id = (int) ($_POST["menu_id"] ?? 0);
    $jumlah = (int) ($_POST["jumlah"] ?? 0);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT stok
         FROM menu
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $menu_id
    );

    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$produk) {
        unset($_SESSION["keranjang"][$menu_id]);
        $error = "Produk sudah tidak tersedia.";
    } elseif ($jumlah <= 0) {
        unset($_SESSION["keranjang"][$menu_id]);
    } elseif ($jumlah > (int) $produk["stok"]) {
        $error = "Jumlah melebihi stok yang tersedia.";
    } else {
        $_SESSION["keranjang"][$menu_id] = $jumlah;
    }

    header("Location: index.php?keranjang=1");
    exit;
}


/*
|--------------------------------------------------------------------------
| HAPUS PRODUK DARI KERANJANG
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["hapus_keranjang"])
) {
    $menu_id = (int) ($_POST["menu_id"] ?? 0);

    unset($_SESSION["keranjang"][$menu_id]);

    header("Location: index.php?keranjang=1");
    exit;
}


/*
|--------------------------------------------------------------------------
| PROSES CHECKOUT
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["checkout"])
) {
    $nama_pemesan = trim(
        $_POST["nama_pemesan"] ?? ""
    );

    $keranjang = $_SESSION["keranjang"];

    if ($nama_pemesan === "") {
        $error = "Nama pemesan wajib diisi.";
    } elseif (empty($keranjang)) {
        $error = "Keranjang masih kosong.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            foreach ($keranjang as $menu_id => $jumlah) {
                $menu_id = (int) $menu_id;
                $jumlah = (int) $jumlah;

                if ($menu_id <= 0 || $jumlah <= 0) {
                    throw new Exception(
                        "Data keranjang tidak valid."
                    );
                }

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id, harga, stok
                     FROM menu
                     WHERE id = ?
                     FOR UPDATE"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $menu_id
                );

                mysqli_stmt_execute($stmt);

                $hasil = mysqli_stmt_get_result($stmt);
                $produk = mysqli_fetch_assoc($hasil);

                mysqli_stmt_close($stmt);

                if (!$produk) {
                    throw new Exception(
                        "Ada produk yang tidak ditemukan."
                    );
                }

                if ($jumlah > (int) $produk["stok"]) {
                    throw new Exception(
                        "Stok produk tidak mencukupi."
                    );
                }

                $total_harga =
                    (float) $produk["harga"] * $jumlah;

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO pesanan
                        (
                            nama_pemesan,
                            menu_id,
                            jumlah,
                            total_harga,
                            status
                        )
                     VALUES (?, ?, ?, ?, 'Menunggu')"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "siid",
                    $nama_pemesan,
                    $menu_id,
                    $jumlah,
                    $total_harga
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(
                        "Gagal menyimpan pesanan."
                    );
                }

                mysqli_stmt_close($stmt);

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE menu
                     SET stok = stok - ?
                     WHERE id = ?
                       AND stok >= ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "iii",
                    $jumlah,
                    $menu_id,
                    $jumlah
                );

                if (
                    !mysqli_stmt_execute($stmt)
                    || mysqli_stmt_affected_rows($stmt) !== 1
                ) {
                    mysqli_stmt_close($stmt);

                    throw new Exception(
                        "Gagal memperbarui stok produk."
                    );
                }

                mysqli_stmt_close($stmt);
            }

            mysqli_commit($conn);

            $_SESSION["keranjang"] = [];

            header("Location: index.php?pesanan=berhasil");
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);

            $error = $e->getMessage();
        }
    }
}


/*
|--------------------------------------------------------------------------
| AMBIL DAFTAR PRODUK
|--------------------------------------------------------------------------
*/

$result_produk = mysqli_query(
    $conn,
    "SELECT id, nama, kategori, harga, stok
     FROM menu
     ORDER BY id DESC"
);

$daftar_produk = [];

if ($result_produk) {
    while ($row = mysqli_fetch_assoc($result_produk)) {
        $daftar_produk[] = $row;
    }
}


/*
|--------------------------------------------------------------------------
| AMBIL DETAIL PRODUK
|--------------------------------------------------------------------------
*/

$detail_produk = null;

if ($detail_id > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, nama, kategori, harga, stok
         FROM menu
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $detail_id
    );

    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $detail_produk = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);
}


/*
|--------------------------------------------------------------------------
| HITUNG ISI KERANJANG
|--------------------------------------------------------------------------
*/

$jumlah_keranjang = array_sum(
    array_map(
        "intval",
        $_SESSION["keranjang"]
    )
);

$total_keranjang = 0;
$daftar_keranjang = [];

if (!empty($_SESSION["keranjang"])) {
    $ids = array_map(
        "intval",
        array_keys($_SESSION["keranjang"])
    );

    $ids = array_filter(
        $ids,
        fn($id) => $id > 0
    );

    if (!empty($ids)) {
        $id_sql = implode(",", $ids);

        $result_keranjang = mysqli_query(
            $conn,
            "SELECT id, nama, harga, stok
             FROM menu
             WHERE id IN ($id_sql)"
        );

        while (
            $result_keranjang
            && $row = mysqli_fetch_assoc($result_keranjang)
        ) {
            $row["jumlah"] =
                (int) $_SESSION["keranjang"][$row["id"]];

            $row["subtotal"] =
                (float) $row["harga"] * $row["jumlah"];

            $total_keranjang += $row["subtotal"];

            $daftar_keranjang[] = $row;
        }
    }
}

if (isset($_GET["pesanan"]) && $_GET["pesanan"] === "berhasil") {
    $pesan = "Pesanan berhasil dibuat!";
}

if (isset($_GET["keranjang"])) {
    $pesan = "Keranjang belanja kamu.";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Menu Kantin Digital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8fafc;
            color: #1e293b;
        }

        .navbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 18px 7%;
            background: #ffffff;
            box-shadow: 0 2px 12px #0000000a;
        }

        .brand {
            color: #ea580c;
            font-size: 22px;
            font-weight: bold;
            text-decoration: none;
        }

        .nav-cart {
            padding: 11px 16px;
            background: #ea580c;
            color: #ffffff;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
        }

        .hero {
            padding: 55px 7%;
            background: linear-gradient(120deg, #fff7ed, #ffedd5);
        }

        .hero h1 {
            max-width: 650px;
            margin: 0 0 12px;
            font-size: clamp(28px, 5vw, 44px);
            line-height: 1.2;
        }

        .hero p {
            max-width: 580px;
            color: #64748b;
            line-height: 1.7;
        }

        .container {
            width: 86%;
            max-width: 1200px;
            margin: 35px auto;
        }

        .judul {
            margin-bottom: 22px;
        }

        .produk-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(220px, 1fr)
            );
            gap: 22px;
        }

        .produk-card {
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .produk-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px #0000000d;
        }

        .produk-ikon {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 155px;
            background: #fff7ed;
            font-size: 70px;
        }

        .produk-info {
            padding: 18px;
        }

        .kategori {
            display: inline-block;
            padding: 5px 9px;
            background: #ffedd5;
            color: #c2410c;
            border-radius: 20px;
            font-size: 12px;
        }

        .produk-info h3 {
            margin: 12px 0 8px;
        }

        .harga {
            margin: 8px 0;
            color: #ea580c;
            font-size: 20px;
            font-weight: bold;
        }

        .stok {
            margin: 10px 0 16px;
            color: #64748b;
            font-size: 13px;
        }

        .btn {
            display: inline-block;
            padding: 11px 15px;
            border: none;
            border-radius: 9px;
            background: #ea580c;
            color: #ffffff;
            text-align: center;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }

        .btn:hover {
            background: #c2410c;
        }

        .btn-full {
            display: block;
            width: 100%;
        }

        .btn-abu {
            background: #475569;
        }

        .btn-abu:hover {
            background: #334155;
        }

        .panel {
            margin-bottom: 25px;
            padding: 24px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
        }

        .detail-layout {
            display: grid;
            grid-template-columns: 0.8fr 1.2fr;
            gap: 30px;
        }

        .detail-gambar {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 280px;
            background: #fff7ed;
            border-radius: 14px;
            font-size: 110px;
        }

        .detail-info h1 {
            margin: 12px 0;
        }

        .detail-harga {
            color: #ea580c;
            font-size: 28px;
            font-weight: bold;
        }

        .jumlah-control {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0;
        }

        .jumlah-control button {
            width: 42px;
            height: 42px;
            border: none;
            border-radius: 10px;
            background: #ffedd5;
            color: #c2410c;
            font-size: 22px;
            cursor: pointer;
        }

        .jumlah-control input {
            width: 90px;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            text-align: center;
            font-size: 17px;
        }

        .total-preview {
            margin: 18px 0;
            padding: 16px;
            background: #fff7ed;
            border-radius: 10px;
        }

        .total-preview strong {
            display: block;
            margin-top: 6px;
            color: #ea580c;
            font-size: 23px;
        }

        .pesan,
        .error {
            margin-bottom: 20px;
            padding: 14px;
            border-radius: 10px;
        }

        .pesan {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #fff7ed;
        }

        .checkout-form {
            display: grid;
            gap: 12px;
            max-width: 450px;
            margin-top: 22px;
        }

        .checkout-form input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
        }

        .footer {
            margin-top: 50px;
            padding: 25px;
            background: #1e293b;
            color: #ffffff;
            text-align: center;
        }

        @media (max-width: 700px) {
            .navbar {
                padding: 15px 5%;
            }

            .hero {
                padding: 40px 6%;
            }

            .container {
                width: 90%;
            }

            .detail-layout {
                grid-template-columns: 1fr;
            }

            .detail-gambar {
                min-height: 220px;
            }

            .panel {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">

    <a href="index.php" class="brand">
        🍊 Kantin Digital
    </a>

    <a
        href="index.php?keranjang=1"
        class="nav-cart"
    >
        🛒 Keranjang (<?= $jumlah_keranjang ?>)
    </a>

</nav>


<header class="hero">

    <h1>
        Lapar? Temukan Menu Favoritmu! 🍜
    </h1>

    <p>
        Pilih makanan dan minuman favoritmu, tentukan jumlahnya,
        lalu pesan dengan mudah melalui Kantin Digital.
    </p>

    <a href="#daftar-produk" class="btn">
        Lihat Menu
    </a>

</header>


<main class="container">

    <?php if ($pesan !== ""): ?>
        <div class="pesan">
            <?= h($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= h($error) ?>
        </div>
    <?php endif; ?>


    <?php if (isset($_GET["keranjang"])): ?>

        <!-- HALAMAN KERANJANG -->

        <section class="panel">

            <h1>🛒 Keranjang Belanja</h1>

            <p>
                Periksa pesananmu sebelum checkout.
            </p>

            <?php if (!empty($daftar_keranjang)): ?>

                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($daftar_keranjang as $item): ?>

                                <tr>

                                    <td>
                                        <?= h($item["nama"]) ?>
                                    </td>

                                    <td>
                                        <?= rupiah($item["harga"]) ?>
                                    </td>

                                    <td>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="menu_id"
                                                value="<?= (int) $item["id"] ?>"
                                            >

                                            <input
                                                type="number"
                                                name="jumlah"
                                                min="0"
                                                max="<?= (int) $item["stok"] ?>"
                                                value="<?= (int) $item["jumlah"] ?>"
                                                required
                                                style="width: 75px; padding: 7px;"
                                            >

                                            <button
                                                type="submit"
                                                name="ubah_jumlah"
                                                value="1"
                                                class="btn"
                                            >
                                                Ubah
                                            </button>

                                        </form>

                                    </td>

                                    <td>
                                        <?= rupiah($item["subtotal"]) ?>
                                    </td>

                                    <td>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="menu_id"
                                                value="<?= (int) $item["id"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus_keranjang"
                                                value="1"
                                                class="btn btn-abu"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <div class="total-preview">

                    Total Belanja

                    <strong>
                        <?= rupiah($total_keranjang) ?>
                    </strong>

                </div>

                <form method="POST" class="checkout-form">

                    <h2>Checkout Pesanan</h2>

                    <label for="nama_pemesan">
                        Nama Pemesan
                    </label>

                    <input
                        type="text"
                        id="nama_pemesan"
                        name="nama_pemesan"
                        placeholder="Masukkan nama kamu"
                        maxlength="100"
                        required
                    >

                    <button
                        type="submit"
                        name="checkout"
                        value="1"
                        class="btn"
                    >
                        Pesan Sekarang
                    </button>

                </form>

            <?php else: ?>

                <p>
                    Keranjang kamu masih kosong.
                </p>

                <a href="index.php" class="btn">
                    Pilih Produk
                </a>

            <?php endif; ?>

        </section>


    <?php elseif ($detail_id > 0): ?>

        <!-- HALAMAN DETAIL PRODUK -->

        <?php if ($detail_produk): ?>

            <section class="panel">

                <a href="index.php">
                    &larr; Kembali ke Daftar Produk
                </a>

                <div class="detail-layout" style="margin-top: 25px;">

                    <div class="detail-gambar">
                        <?= ikonKategori($detail_produk["kategori"]) ?>
                    </div>

                    <div class="detail-info">

                        <span class="kategori">
                            <?= h($detail_produk["kategori"]) ?>
                        </span>

                        <h1>
                            <?= h($detail_produk["nama"]) ?>
                        </h1>

                        <div class="detail-harga">
                            <?= rupiah($detail_produk["harga"]) ?>
                        </div>

                        <p>
                            Produk pilihan kantin yang bisa kamu pesan
                            sesuai jumlah yang kamu inginkan.
                        </p>

                        <p>
                            Stok tersedia:
                            <strong>
                                <?= (int) $detail_produk["stok"] ?>
                            </strong>
                        </p>

                        <?php if ((int) $detail_produk["stok"] > 0): ?>

                            <form method="POST" id="formProduk">

                                <input
                                    type="hidden"
                                    name="menu_id"
                                    value="<?= (int) $detail_produk["id"] ?>"
                                >

                                <label for="jumlah">
                                    Berapa yang ingin kamu pesan?
                                </label>

                                <div class="jumlah-control">

                                    <button
                                        type="button"
                                        onclick="ubahJumlah(-1)"
                                    >
                                        −
                                    </button>

                                    <input
                                        type="number"
                                        id="jumlah"
                                        name="jumlah"
                                        value="1"
                                        min="1"
                                        max="<?= (int) $detail_produk["stok"] ?>"
                                        required
                                    >

                                    <button
                                        type="button"
                                        onclick="ubahJumlah(1)"
                                    >
                                        +
                                    </button>

                                </div>

                                <div class="total-preview">

                                    Total Harga

                                    <strong id="totalHarga">
                                        <?= rupiah($detail_produk["harga"]) ?>
                                    </strong>

                                </div>

                                <button
                                    type="submit"
                                    name="tambah_keranjang"
                                    value="1"
                                    class="btn btn-full"
                                >
                                    🛒 Tambah ke Keranjang
                                </button>

                            </form>

                        <?php else: ?>

                            <div class="error">
                                Maaf, produk ini sedang habis.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

            <script>
                const inputJumlah = document.getElementById("jumlah");

                const hargaProduk = <?= (float) $detail_produk["harga"] ?>;

                const stokProduk = <?= (int) $detail_produk["stok"] ?>;

                function ubahJumlah(perubahan) {
                    let jumlah = parseInt(inputJumlah.value) || 1;

                    jumlah += perubahan;

                    if (jumlah < 1) {
                        jumlah = 1;
                    }

                    if (jumlah > stokProduk) {
                        jumlah = stokProduk;
                    }

                    inputJumlah.value = jumlah;

                    perbaruiTotal();
                }

                function perbaruiTotal() {
                    let jumlah = parseInt(inputJumlah.value) || 1;

                    if (jumlah < 1) {
                        jumlah = 1;
                    }

                    if (jumlah > stokProduk) {
                        jumlah = stokProduk;
                    }

                    inputJumlah.value = jumlah;

                    document.getElementById("totalHarga").textContent =
                        "Rp " + (hargaProduk * jumlah).toLocaleString("id-ID");
                }

                inputJumlah.addEventListener("input", perbaruiTotal);
            </script>

        <?php else: ?>

            <section class="panel">

                <h2>Produk tidak ditemukan</h2>

                <a href="index.php" class="btn">
                    Kembali ke Produk
                </a>

            </section>

        <?php endif; ?>


    <?php else: ?>

        <!-- DAFTAR PRODUK -->

        <section id="daftar-produk">

            <div class="judul">

                <h2>🍽️ Menu Pilihan</h2>

                <p>
                    Klik kartu produk untuk memilih jumlah pesanan.
                </p>

            </div>

            <?php if (!empty($daftar_produk)): ?>

                <div class="produk-grid">

                    <?php foreach ($daftar_produk as $produk): ?>

                        <a
                            href="index.php?detail=<?= (int) $produk["id"] ?>"
                            style="color: inherit; text-decoration: none;"
                        >

                            <article class="produk-card">

                                <div class="produk-ikon">
                                    <?= ikonKategori($produk["kategori"]) ?>
                                </div>

                                <div class="produk-info">

                                    <span class="kategori">
                                        <?= h($produk["kategori"]) ?>
                                    </span>

                                    <h3>
                                        <?= h($produk["nama"]) ?>
                                    </h3>

                                    <div class="harga">
                                        <?= rupiah($produk["harga"]) ?>
                                    </div>

                                    <p class="stok">
                                        Stok tersedia:
                                        <?= (int) $produk["stok"] ?>
                                    </p>

                                    <?php if ((int) $produk["stok"] > 0): ?>

                                        <span class="btn btn-full">
                                            Lihat Detail &amp; Pesan →
                                        </span>

                                    <?php else: ?>

                                        <span
                                            class="btn btn-full btn-abu"
                                        >
                                            Stok Habis
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </article>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <section class="panel">
                    Belum ada produk yang tersedia.
                </section>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>


<footer class="footer">

    <p>
        &copy; <?= date("Y") ?> Kantin Digital.
        Pesan makanan jadi lebih mudah!
    </p>

</footer>

</body>
</html>

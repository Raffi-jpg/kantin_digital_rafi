
<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";
$error = "";


/*
|--------------------------------------------------------------------------
| CETAK STRUK TRANSAKSI
|--------------------------------------------------------------------------
*/

if (isset($_GET["cetak"])) {
    $transaksi_id = (int) $_GET["cetak"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            t.id AS transaksi_id,
            t.metode_pembayaran,
            t.total_bayar,
            t.status_pembayaran,
            t.waktu_transaksi,
            p.nama_pemesan,
            p.menu_id,
            p.jumlah,
            m.nama AS nama_menu,
            m.harga
         FROM transaksi t
         INNER JOIN pesanan p
            ON t.pesanan_id = p.id
         LEFT JOIN menu m
            ON p.menu_id = m.id
         WHERE t.id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $transaksi_id);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$data) {
        die("Data transaksi tidak ditemukan.");
    }

    function aman($teks)
    {
        return htmlspecialchars(
            (string) $teks,
            ENT_QUOTES,
            "UTF-8"
        );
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

        <title>Struk Transaksi</title>

        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 30px;
                color: #222;
            }

            .struk {
                max-width: 420px;
                margin: auto;
                padding: 20px;
                border: 1px dashed #555;
            }

            h2,
            p {
                text-align: center;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            td {
                padding: 8px 0;
                vertical-align: top;
            }

            .garis {
                border-top: 1px dashed #555;
                margin: 12px 0;
            }

            .kanan {
                text-align: right;
            }

            .tombol {
                display: block;
                margin: 20px auto;
                padding: 10px 18px;
                cursor: pointer;
            }

            @media print {
                .tombol {
                    display: none;
                }

                body {
                    margin: 0;
                }

                .struk {
                    border: none;
                }
            }
        </style>
    </head>

    <body>

        <div class="struk">

            <h2>KANTIN DIGITAL</h2>

            <p>Struk Pembayaran</p>

            <div class="garis"></div>

            <table>
                <tr>
                    <td>Nomor Transaksi</td>
                    <td class="kanan">
                        <?= aman($data["transaksi_id"]) ?>
                    </td>
                </tr>

                <tr>
                    <td>Nama Pemesan</td>
                    <td class="kanan">
                        <?= aman($data["nama_pemesan"]) ?>
                    </td>
                </tr>

                <tr>
                    <td>Menu</td>
                    <td class="kanan">
                        <?= aman($data["nama_menu"] ?? "-") ?>
                    </td>
                </tr>

                <tr>
                    <td>Jumlah</td>
                    <td class="kanan">
                        <?= aman($data["jumlah"]) ?>
                    </td>
                </tr>

                <tr>
                    <td>Harga Satuan</td>
                    <td class="kanan">
                        Rp <?= number_format(
                            (float) $data["harga"],
                            0,
                            ",",
                            "."
                        ) ?>
                    </td>
                </tr>
            </table>

            <div class="garis"></div>

            <table>
                <tr>
                    <td><strong>Total Bayar</strong></td>
                    <td class="kanan">
                        <strong>
                            Rp <?= number_format(
                                (float) $data["total_bayar"],
                                0,
                                ",",
                                "."
                            ) ?>
                        </strong>
                    </td>
                </tr>

                <tr>
                    <td>Metode Pembayaran</td>
                    <td class="kanan">
                        <?= aman($data["metode_pembayaran"]) ?>
                    </td>
                </tr>

                <tr>
                    <td>Status</td>
                    <td class="kanan">
                        <?= aman($data["status_pembayaran"]) ?>
                    </td>
                </tr>

                <tr>
                    <td>Waktu Transaksi</td>
                    <td class="kanan">
                        <?= aman($data["waktu_transaksi"]) ?>
                    </td>
                </tr>
            </table>

            <div class="garis"></div>

            <p>Terima kasih sudah berbelanja!</p>

        </div>

        <button
            class="tombol"
            onclick="window.print()"
        >
            Cetak Struk
        </button>

    </body>

    </html>

    <?php
    exit;
}


/*
|--------------------------------------------------------------------------
| SIMPAN TRANSAKSI PEMBAYARAN
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["bayar"])
) {
    $pesanan_id = (int) ($_POST["pesanan_id"] ?? 0);
    $metode = trim($_POST["metode_pembayaran"] ?? "");

    $metode_valid = [
        "Tunai",
        "QRIS",
        "Transfer"
    ];

    if ($pesanan_id <= 0) {
        $error = "Pesanan tidak valid.";
    } elseif (!in_array($metode, $metode_valid, true)) {
        $error = "Metode pembayaran tidak valid.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id, total_harga, status
                 FROM pesanan
                 WHERE id = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $pesanan_id
            );

            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);
            $pesanan = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($stmt);

            if (!$pesanan) {
                throw new Exception(
                    "Pesanan tidak ditemukan."
                );
            }

            if ($pesanan["status"] === "Dibatalkan") {
                throw new Exception(
                    "Pesanan yang dibatalkan tidak bisa dibayar."
                );
            }

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id
                 FROM transaksi
                 WHERE pesanan_id = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $pesanan_id
            );

            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);
            $transaksi_lama = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($stmt);

            if ($transaksi_lama) {
                throw new Exception(
                    "Pesanan ini sudah memiliki transaksi."
                );
            }

            $total_bayar = (float) $pesanan["total_harga"];
            $status_pembayaran = "Lunas";

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO transaksi
                    (
                        pesanan_id,
                        metode_pembayaran,
                        total_bayar,
                        status_pembayaran
                    )
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isds",
                $pesanan_id,
                $metode,
                $total_bayar,
                $status_pembayaran
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(
                    "Gagal menyimpan transaksi."
                );
            }

            $transaksi_baru = mysqli_insert_id($conn);

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            header(
                "Location: index.php?berhasil="
                . $transaksi_baru
            );

            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}


/*
|--------------------------------------------------------------------------
| PESAN NOTIFIKASI
|--------------------------------------------------------------------------
*/

if (isset($_GET["berhasil"])) {
    $pesan = "Transaksi berhasil disimpan.";

    $id_berhasil = (int) $_GET["berhasil"];

    if ($id_berhasil > 0) {
        $pesan .= " Nomor transaksi: " . $id_berhasil;
    }
}


/*
|--------------------------------------------------------------------------
| AMBIL PESANAN YANG BELUM MEMILIKI TRANSAKSI
|--------------------------------------------------------------------------
*/

$sql_pesanan = "
    SELECT
        p.id,
        p.nama_pemesan,
        p.total_harga,
        p.status
    FROM pesanan p
    LEFT JOIN transaksi t
        ON t.pesanan_id = p.id
    WHERE t.id IS NULL
        AND p.status <> 'Dibatalkan'
    ORDER BY p.id DESC
";

$result_pesanan = mysqli_query(
    $conn,
    $sql_pesanan
);


/*
|--------------------------------------------------------------------------
| AMBIL RIWAYAT TRANSAKSI
|--------------------------------------------------------------------------
*/

$sql_transaksi = "
    SELECT
        t.id,
        t.pesanan_id,
        t.metode_pembayaran,
        t.total_bayar,
        t.status_pembayaran,
        t.waktu_transaksi,
        p.nama_pemesan
    FROM transaksi t
    LEFT JOIN pesanan p
        ON t.pesanan_id = p.id
    ORDER BY t.id DESC
";

$result_transaksi = mysqli_query(
    $conn,
    $sql_transaksi
);


/*
|--------------------------------------------------------------------------
| FUNGSI FORMAT RUPIAH DAN HTML
|--------------------------------------------------------------------------
*/

function rupiah($angka)
{
    return "Rp " . number_format(
        (float) $angka,
        0,
        ",",
        "."
    );
}

function h($teks)
{
    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        "UTF-8"
    );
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

    <title>Transaksi - Kantin Digital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #1f2937;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        h1 {
            margin-bottom: 8px;
        }

        .deskripsi {
            margin-bottom: 24px;
            color: #64748b;
        }

        .kartu {
            margin-bottom: 24px;
            padding: 22px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 3px 12px #0000000d;
        }

        .pesan {
            padding: 12px;
            margin-bottom: 16px;
            border-radius: 8px;
            background: #dcfce7;
            color: #166534;
        }

        .error {
            padding: 12px;
            margin-bottom: 16px;
            border-radius: 8px;
            background: #fee2e2;
            color: #991b1b;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        select {
            width: 100%;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
        }

        button,
        .tombol {
            display: inline-block;
            padding: 10px 15px;
            border: none;
            border-radius: 7px;
            background: #2563eb;
            color: #ffffff;
            text-decoration: none;
            cursor: pointer;
        }

        button:hover,
        .tombol:hover {
            background: #1d4ed8;
        }

        .tombol-laporan {
            background: #0f766e;
        }

        .tombol-cetak {
            padding: 7px 10px;
            background: #475569;
            font-size: 13px;
        }

        .tabel-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #f8fafc;
        }

        .kosong {
            padding: 20px;
            color: #64748b;
            text-align: center;
        }

        .aksi {
            margin-bottom: 18px;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .kartu {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Transaksi Kantin Digital</h1>

    <p class="deskripsi">
        Kelola pembayaran dan cetak struk transaksi.
    </p>

    <div class="aksi">
        <a
            href="laporan.php"
            class="tombol tombol-laporan"
        >
            Lihat Laporan Transaksi
        </a>
    </div>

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


    <!-- FORM PEMBAYARAN -->

    <section class="kartu">

        <h2>Pesanan Belum Dibayar</h2>

        <?php if ($result_pesanan && mysqli_num_rows($result_pesanan) > 0): ?>

            <form method="POST" action="index.php">

                <div class="form-group">

                    <label for="pesanan_id">
                        Pilih Pesanan
                    </label>

                    <select
                        name="pesanan_id"
                        id="pesanan_id"
                        required
                    >

                        <option value="">
                            -- Pilih Pesanan --
                        </option>

                        <?php while ($row = mysqli_fetch_assoc($result_pesanan)): ?>

                            <option value="<?= (int) $row["id"] ?>">
                                Pesanan #<?= (int) $row["id"] ?>
                                -
                                <?= h($row["nama_pemesan"]) ?>
                                -
                                <?= rupiah($row["total_harga"]) ?>
                                (<?= h($row["status"]) ?>)
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="metode_pembayaran">
                        Metode Pembayaran
                    </label>

                    <select
                        name="metode_pembayaran"
                        id="metode_pembayaran"
                        required
                    >

                        <option value="">
                            -- Pilih Metode --
                        </option>

                        <option value="Tunai">
                            Tunai
                        </option>

                        <option value="QRIS">
                            QRIS
                        </option>

                        <option value="Transfer">
                            Transfer
                        </option>

                    </select>

                </div>

                <button
                    type="submit"
                    name="bayar"
                    value="1"
                >
                    Simpan Transaksi
                </button>

            </form>

        <?php else: ?>

            <p class="kosong">
                Tidak ada pesanan yang menunggu transaksi.
            </p>

        <?php endif; ?>

    </section>


    <!-- RIWAYAT TRANSAKSI -->

    <section class="kartu">

        <h2>Riwayat Transaksi</h2>

        <div class="tabel-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Pemesan</th>
                        <th>ID Pesanan</th>
                        <th>Metode</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                        <th>Waktu Transaksi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($result_transaksi && mysqli_num_rows($result_transaksi) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result_transaksi)): ?>

                            <tr>
                                <td>
                                    <?= $no++ ?>
                                </td>

                                <td>
                                    <?= h($row["nama_pemesan"] ?? "-") ?>
                                </td>

                                <td>
                                    #<?= (int) $row["pesanan_id"] ?>
                                </td>

                                <td>
                                    <?= h($row["metode_pembayaran"]) ?>
                                </td>

                                <td>
                                    <?= rupiah($row["total_bayar"]) ?>
                                </td>

                                <td>
                                    <?= h($row["status_pembayaran"]) ?>
                                </td>

                                <td>
                                    <?= h($row["waktu_transaksi"]) ?>
                                </td>

                                <td>
                                    <a
                                        href="index.php?cetak=<?= (int) $row["id"] ?>"
                                        class="tombol tombol-cetak"
                                        target="_blank"
                                    >
                                        Cetak Struk
                                    </a>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td
                                colspan="8"
                                class="kosong"
                            >
                                Belum ada transaksi.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

</body>
</html>

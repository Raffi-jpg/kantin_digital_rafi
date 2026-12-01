
<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";


/*
|--------------------------------------------------------------------------
| FILTER TANGGAL
|--------------------------------------------------------------------------
*/

$tanggal_awal = $_GET["awal"] ?? date("Y-m-01");
$tanggal_akhir = $_GET["akhir"] ?? date("Y-m-d");

$format_awal = preg_match(
    '/^\d{4}-\d{2}-\d{2}$/',
    $tanggal_awal
);

$format_akhir = preg_match(
    '/^\d{4}-\d{2}-\d{2}$/',
    $tanggal_akhir
);

$valid_awal = false;
$valid_akhir = false;

if ($format_awal) {
    $valid_awal = checkdate(
        (int) substr($tanggal_awal, 5, 2),
        (int) substr($tanggal_awal, 8, 2),
        (int) substr($tanggal_awal, 0, 4)
    );
}

if ($format_akhir) {
    $valid_akhir = checkdate(
        (int) substr($tanggal_akhir, 5, 2),
        (int) substr($tanggal_akhir, 8, 2),
        (int) substr($tanggal_akhir, 0, 4)
    );
}

if (
    !$valid_awal ||
    !$valid_akhir ||
    $tanggal_awal > $tanggal_akhir
) {
    $tanggal_awal = date("Y-m-01");
    $tanggal_akhir = date("Y-m-d");
}


/*
|--------------------------------------------------------------------------
| AMBIL DATA TRANSAKSI
|--------------------------------------------------------------------------
*/

$sql = "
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
        ON p.id = t.pesanan_id
    WHERE DATE(t.waktu_transaksi) BETWEEN ? AND ?
    ORDER BY t.waktu_transaksi DESC
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ss",
    $tanggal_awal,
    $tanggal_akhir
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$daftar = [];
$total_pemasukan = 0;
$jumlah_transaksi = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $daftar[] = $row;

    if ($row["status_pembayaran"] === "Lunas") {
        $total_pemasukan += (float) $row["total_bayar"];
        $jumlah_transaksi++;
    }
}

mysqli_stmt_close($stmt);


/*
|--------------------------------------------------------------------------
| FUNGSI BANTU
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

    <title>Laporan Transaksi - Kantin Digital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        .panel {
            padding: 22px;
            margin-bottom: 20px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 14px #00000008;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        .filter {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            align-items: end;
        }

        .form-group {
            min-width: 180px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input,
        button {
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button {
            background: #2563eb;
            color: #ffffff;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .cards {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .stat {
            flex: 1;
            min-width: 210px;
            padding: 18px;
            background: #eff6ff;
            border-radius: 8px;
        }

        .stat strong {
            display: block;
            margin-top: 8px;
            font-size: 22px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #eff6ff;
        }

        .cetak {
            display: inline-block;
            padding: 7px 10px;
            background: #047857;
            color: #ffffff;
            border-radius: 5px;
        }

        .cetak:hover {
            background: #065f46;
        }

        .kosong {
            padding: 20px;
            text-align: center;
            color: #64748b;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
                background: #ffffff;
            }

            .panel {
                box-shadow: none;
                padding: 10px;
            }

            table {
                min-width: 0;
            }

            th,
            td {
                padding: 7px;
                font-size: 11px;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .panel {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- JUDUL DAN FILTER TANGGAL -->

    <section class="panel no-print">

        <a href="../dashboard/kasir.php">
            &larr; Kembali ke Dashboard Kasir
        </a>

        <h1>Laporan Transaksi</h1>

        <form method="GET" class="filter">

            <div class="form-group">

                <label for="awal">
                    Tanggal Awal
                </label>

                <input
                    type="date"
                    id="awal"
                    name="awal"
                    value="<?= h($tanggal_awal) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="akhir">
                    Tanggal Akhir
                </label>

                <input
                    type="date"
                    id="akhir"
                    name="akhir"
                    value="<?= h($tanggal_akhir) ?>"
                    required
                >

            </div>

            <button type="submit">
                Tampilkan
            </button>

            <button
                type="button"
                onclick="window.print()"
            >
                Cetak Laporan
            </button>

        </form>

    </section>


    <!-- RINGKASAN PENJUALAN -->

    <section class="panel">

        <h2>Ringkasan Penjualan</h2>

        <p>
            Periode:
            <?= h($tanggal_awal) ?>
            sampai
            <?= h($tanggal_akhir) ?>
        </p>

        <div class="cards">

            <div class="stat">
                Transaksi Lunas

                <strong>
                    <?= $jumlah_transaksi ?>
                </strong>
            </div>

            <div class="stat">
                Total Pemasukan

                <strong>
                    <?= rupiah($total_pemasukan) ?>
                </strong>
            </div>

        </div>

    </section>


    <!-- RINCIAN TRANSAKSI -->

    <section class="panel">

        <h2>Rincian Transaksi</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>ID Pesanan</th>
                        <th>Nama Pemesan</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Waktu</th>
                        <th class="no-print">Struk</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($daftar) > 0): ?>

                        <?php foreach ($daftar as $t): ?>

                            <tr>

                                <td>
                                    <?= (int) $t["id"] ?>
                                </td>

                                <td>
                                    #<?= (int) $t["pesanan_id"] ?>
                                </td>

                                <td>
                                    <?= h($t["nama_pemesan"] ?? "-") ?>
                                </td>

                                <td>
                                    <?= h($t["metode_pembayaran"]) ?>
                                </td>

                                <td>
                                    <?= rupiah($t["total_bayar"]) ?>
                                </td>

                                <td>
                                    <?= h($t["status_pembayaran"]) ?>
                                </td>

                                <td>
                                    <?= h($t["waktu_transaksi"]) ?>
                                </td>

                                <td class="no-print">

                                    <a
                                        class="cetak"
                                        href="index.php?cetak=<?= (int) $t["id"] ?>"
                                        target="_blank"
                                    >
                                        Cetak Struk
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td
                                colspan="8"
                                class="kosong"
                            >
                                Tidak ada transaksi pada periode ini.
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

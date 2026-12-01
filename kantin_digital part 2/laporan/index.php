
<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

// Ringkasan pesanan
$sql_pesanan = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS jumlah_pesanan,
        COALESCE(SUM(CASE
            WHEN status = 'Selesai' THEN 1
            ELSE 0
        END), 0) AS pesanan_selesai,
        COALESCE(SUM(CASE
            WHEN status = 'Menunggu' THEN 1
            ELSE 0
        END), 0) AS pesanan_menunggu,
        COALESCE(SUM(CASE
            WHEN status = 'Dibatalkan' THEN 1
            ELSE 0
        END), 0) AS pesanan_dibatalkan
     FROM pesanan"
);

if (!$sql_pesanan) {
    die("Gagal mengambil laporan pesanan: " . mysqli_error($conn));
}

$ringkasan = mysqli_fetch_assoc($sql_pesanan);

// Ringkasan transaksi yang sudah lunas
$sql_transaksi = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total_bayar), 0) AS total_pendapatan
     FROM transaksi
     WHERE status_pembayaran = 'Lunas'"
);

if (!$sql_transaksi) {
    die("Gagal mengambil laporan transaksi: " . mysqli_error($conn));
}

$data_transaksi = mysqli_fetch_assoc($sql_transaksi);

// Sepuluh transaksi terbaru
$sql_riwayat = mysqli_query(
    $conn,
    "SELECT
        t.id,
        t.pesanan_id,
        t.metode_pembayaran,
        t.total_bayar,
        t.status_pembayaran,
        t.waktu_transaksi,
        p.nama_pemesan
     FROM transaksi t
     LEFT JOIN pesanan p ON p.id = t.pesanan_id
     ORDER BY t.id DESC
     LIMIT 10"
);

if (!$sql_riwayat) {
    die("Gagal mengambil riwayat: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Penjualan - Kantin Digital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            color: #1e293b;
            background: #f1f5f9;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        .panel {
            padding: 25px;
            margin-bottom: 22px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 14px #00000008;
        }

        .kembali {
            display: inline-block;
            margin-bottom: 18px;
            color: #2563eb;
            text-decoration: none;
        }

        .ringkasan {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 22px;
        }

        .kartu {
            padding: 22px;
            background: white;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 14px #00000008;
        }

        .kartu p {
            margin: 0 0 12px;
            color: #64748b;
            font-size: 14px;
        }

        .kartu h2 {
            margin: 0;
            font-size: 26px;
            overflow-wrap: anywhere;
        }

        .biru {
            border-top: 4px solid #2563eb;
        }

        .hijau {
            border-top: 4px solid #059669;
        }

        .ungu {
            border-top: 4px solid #7c3aed;
        }

        .statistik {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
        }

        .statistik div {
            padding: 15px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .statistik p {
            margin-bottom: 7px;
            color: #64748b;
            font-size: 13px;
        }

        .statistik strong {
            font-size: 20px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #eff6ff;
            color: #1e40af;
        }

        .status {
            color: #047857;
            font-weight: bold;
        }

        .cetak {
            display: inline-block;
            padding: 11px 16px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        @media print {
            body {
                padding: 0;
                background: white;
            }

            .kembali, .cetak {
                display: none;
            }

            .panel, .kartu {
                box-shadow: none;
                break-inside: avoid;
            }
        }

        @media (max-width: 750px) {
            body {
                padding: 12px;
            }

            .panel {
                padding: 17px;
            }

            .ringkasan {
                grid-template-columns: 1fr;
            }

            .statistik {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <section class="panel">
        <a class="kembali" href="../dashboard/index.php">
            ← Kembali ke Dashboard
        </a>

        <h1>📊 Laporan Penjualan</h1>
        <p>Ringkasan pesanan dan pembayaran Kantin Digital.</p>

        <button class="cetak" onclick="window.print()">
            Cetak / Simpan PDF
        </button>
    </section>

    <section class="ringkasan">
        <div class="kartu biru">
            <p>Total Pesanan</p>
            <h2>
                <?= number_format((int)$ringkasan["jumlah_pesanan"], 0, ",", ".") ?>
            </h2>
        </div>

        <div class="kartu hijau">
            <p>Total Pendapatan Lunas</p>
            <h2>
                Rp <?= number_format((int)$data_transaksi["total_pendapatan"], 0, ",", ".") ?>
            </h2>
        </div>

        <div class="kartu ungu">
            <p>Transaksi Lunas</p>
            <h2>
                <?= number_format((int)$data_transaksi["jumlah_transaksi"], 0, ",", ".") ?>
            </h2>
        </div>
    </section>

    <section class="panel">
        <h2>Status Pesanan</h2>

        <div class="statistik">
            <div>
                <p>Pesanan Selesai</p>
                <strong>
                    <?= (int)$ringkasan["pesanan_selesai"] ?>
                </strong>
            </div>

            <div>
                <p>Menunggu</p>
                <strong>
                    <?= (int)$ringkasan["pesanan_menunggu"] ?>
                </strong>
            </div>

            <div>
                <p>Dibatalkan</p>
                <strong>
                    <?= (int)$ringkasan["pesanan_dibatalkan"] ?>
                </strong>
            </div>
        </div>
    </section>

    <section class="panel">
        <h2>10 Transaksi Terbaru</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>ID Pesanan</th>
                        <th>Nama Pemesan</th>
                        <th>Metode</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (mysqli_num_rows($sql_riwayat) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($sql_riwayat)): ?>
                        <tr>
                            <td><?= (int)$row["id"] ?></td>
                            <td>#<?= (int)$row["pesanan_id"] ?></td>
                            <td>
                                <?= htmlspecialchars($row["nama_pemesan"] ?? "-") ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row["metode_pembayaran"]) ?>
                            </td>
                            <td>
                                Rp <?= number_format((int)$row["total_bayar"], 0, ",", ".") ?>
                            </td>
                            <td class="status">
                                <?= htmlspecialchars($row["status_pembayaran"]) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row["waktu_transaksi"] ?? "-") ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Belum ada transaksi.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>
</body>
</html>

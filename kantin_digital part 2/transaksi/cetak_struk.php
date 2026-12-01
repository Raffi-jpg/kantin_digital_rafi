<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit("ID transaksi tidak valid.");
}

$stmt = mysqli_prepare(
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
     WHERE t.id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$transaksi = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$transaksi) {
    http_response_code(404);
    exit("Transaksi tidak ditemukan.");
}

function rupiah($angka)
{
    return "Rp " . number_format((int) $angka, 0, ",", ".");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk Transaksi #<?= (int) $transaksi["id"] ?></title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #111827;
        }

        .struk {
            width: 100%;
            max-width: 380px;
            margin: 0 auto;
            padding: 25px;
            background: white;
            border: 1px dashed #94a3b8;
        }

        h2, .center { text-align: center; }
        h2 { margin-bottom: 5px; }
        .muted { color: #64748b; font-size: 13px; }
        .line {
            border: 0;
            border-top: 1px dashed #94a3b8;
            margin: 18px 0;
        }

        .item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 12px 0;
        }

        .total {
            font-size: 18px;
            font-weight: bold;
        }

        .actions {
            max-width: 380px;
            margin: 18px auto;
            display: flex;
            gap: 10px;
        }

        .actions a, .actions button {
            flex: 1;
            text-align: center;
            padding: 11px 8px;
            border: 0;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .print { background: #2563eb; color: white; }
        .back { background: #e2e8f0; color: #1e293b; }

        @media print {
            body { padding: 0; background: white; }
            .struk { border: 0; margin: 0 auto; padding: 10px; }
            .actions { display: none; }
        }
    </style>
</head>

<body>
<div class="struk">
    <h2>KANTIN DIGITAL</h2>
    <p class="center muted">Bukti Pembayaran</p>

    <hr class="line">

    <div class="item">
        <span>No. Transaksi</span>
        <strong>#<?= (int) $transaksi["id"] ?></strong>
    </div>

    <div class="item">
        <span>No. Pesanan</span>
        <span>#<?= (int) $transaksi["pesanan_id"] ?></span>
    </div>

    <div class="item">
        <span>Nama Pemesan</span>
        <span><?= htmlspecialchars($transaksi["nama_pemesan"] ?? "-") ?></span>
    </div>

    <div class="item">
        <span>Tanggal</span>
        <span><?= htmlspecialchars($transaksi["waktu_transaksi"]) ?></span>
    </div>

    <hr class="line">

    <div class="item">
        <span>Metode Pembayaran</span>
        <span><?= htmlspecialchars($transaksi["metode_pembayaran"]) ?></span>
    </div>

    <div class="item">
        <span>Status</span>
        <strong><?= htmlspecialchars($transaksi["status_pembayaran"]) ?></strong>
    </div>

    <hr class="line">

    <div class="item total">
        <span>Total Bayar</span>
        <span><?= rupiah($transaksi["total_bayar"]) ?></span>
    </div>

    <hr class="line">

    <p class="center">Terima kasih telah berbelanja!</p>
    <p class="center muted">Simpan struk ini sebagai bukti pembayaran.</p>
</div>

<div class="actions">
    <button class="print" onclick="window.print()">Cetak Struk</button>
    <a class="back" href="laporan.php">Kembali</a>
</div>
</body>
</html>

<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "kasir") {
    header("Location: index.php");
    exit;
}

$nama = $_SESSION["nama"] ?? "Kasir";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Kasir - Kantin Digital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        header {
            background: #1e40af;
            color: white;
            padding: 22px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        header h1 {
            font-size: 23px;
            margin: 0 0 6px;
        }

        header p {
            margin: 0;
            color: #dbeafe;
        }

        .logout {
            background: #dc2626;
            color: white;
            padding: 10px 14px;
            border-radius: 7px;
            text-decoration: none;
        }

        main {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px #00000005;
        }

        .card h2 {
            color: #1e40af;
            margin-top: 0;
        }

        .card p {
            line-height: 1.6;
            color: #64748b;
        }

        .btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 11px 15px;
            border-radius: 7px;
            text-decoration: none;
            margin-top: 8px;
        }

        .btn:hover {
            opacity: 0.85;
        }

        .btn-hijau {
            background: #047857;
        }

        .btn-ungu {
            background: #7c3aed;
        }

        @media (max-width: 600px) {
            header {
                padding: 18px 5%;
                flex-wrap: wrap;
            }

            header h1 {
                font-size: 18px;
            }

            .grid {
                grid-template-columns: 1fr;
            }

            main {
                width: 92%;
                margin: 24px auto;
            }
        }
    </style>
</head>

<body>

<header>
    <div>
        <h1>🍽️ Kantin Digital - Kasir</h1>
        <p>
            Login sebagai:
            <?= htmlspecialchars($nama, ENT_QUOTES, "UTF-8") ?>
        </p>
    </div>

    <a class="logout"
       href="../auth/logout.php"
       onclick="return confirm('Yakin ingin logout?')">
        Logout
    </a>
</header>

<main>
    <h2>Dashboard Kasir</h2>
    <p>Selamat bekerja. Pilih layanan yang ingin digunakan.</p>

    <section class="grid">

        <article class="card">
            <h2>🛒 Pemesanan</h2>
            <p>Lihat dan kelola pesanan kantin.</p>
            <a class="btn" href="../pemesanan/index.php">
                Buka Pemesanan
            </a>
        </article>

        <article class="card">
            <h2>💳 Transaksi</h2>
            <p>Catat pembayaran dan lihat riwayat transaksi.</p>
            <a class="btn" href="../transaksi/index.php">
                Buka Transaksi
            </a>
        </article>

        <article class="card">
            <h2>📊 Laporan Transaksi</h2>
            <p>
                Lihat jumlah transaksi lunas dan total pemasukan
                berdasarkan periode tanggal.
            </p>
            <a class="btn btn-hijau" href="../transaksi/laporan.php">
                Buka Laporan
            </a>
        </article>

        <article class="card">
            <h2>🧾 Cetak Struk</h2>
            <p>
                Buka riwayat transaksi, pilih transaksi,
                lalu cetak bukti pembayaran.
            </p>
            <a class="btn btn-ungu" href="../transaksi/index.php">
                Pilih Transaksi
            </a>
        </article>

    </section>
</main>

</body>
</html>

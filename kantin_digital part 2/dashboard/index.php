
<?php
session_start();

// Periksa login
if (!isset($_SESSION["id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Periksa hak akses
if (($_SESSION["role"] ?? "") !== "admin") {
    if (($_SESSION["role"] ?? "") === "kasir") {
        header("Location: kasir.php");
    } else {
        session_destroy();
        header("Location: ../auth/login.php");
    }
    exit;
}

$nama = $_SESSION["nama"] ?? "Admin";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Admin - Kantin Digital</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
        }

        .header {
            background: #1e40af;
            color: white;
            padding: 20px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            box-shadow: 0 3px 12px #00000015;
        }

        .brand h1 {
            font-size: 25px;
            margin-bottom: 5px;
        }

        .brand p {
            font-size: 13px;
            color: #dbeafe;
        }

        .role {
            display: inline-block;
            margin-top: 8px;
            padding: 5px 10px;
            background: #dbeafe;
            color: #1e40af;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .logout {
            color: white;
            text-decoration: none;
            background: #dc2626;
            padding: 10px 16px;
            border-radius: 7px;
            font-size: 14px;
            white-space: nowrap;
        }

        .logout:hover {
            background: #b91c1c;
        }

        .container {
            max-width: 1200px;
            width: 90%;
            margin: 35px auto;
        }

        .welcome {
            margin-bottom: 28px;
        }

        .welcome h2 {
            font-size: 27px;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #64748b;
            font-size: 15px;
            line-height: 1.6;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px #00000008;
            border: 1px solid #e2e8f0;
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 22px #00000012;
        }

        .icon {
            width: 48px;
            height: 48px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #dbeafe;
            border-radius: 10px;
            font-size: 25px;
            margin-bottom: 18px;
        }

        .card h3 {
            font-size: 19px;
            margin-bottom: 10px;
            color: #1e40af;
        }

        .card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 22px;
            flex-grow: 1;
        }

        .btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 7px;
            font-size: 14px;
            font-weight: bold;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        .footer {
            text-align: center;
            color: #94a3b8;
            padding: 25px 15px;
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .header {
                padding: 18px 5%;
            }

            .brand h1 {
                font-size: 20px;
            }

            .brand p {
                font-size: 11px;
            }

            .logout {
                padding: 9px 11px;
                font-size: 12px;
            }

            .container {
                width: 92%;
                margin: 25px auto;
            }

            .welcome h2 {
                font-size: 23px;
            }

            .menu-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<header class="header">
    <div class="brand">
        <h1>🍽️ Kantin Digital</h1>
        <p>Sistem Informasi Kantin Sekolah</p>
        <span class="role">ADMIN</span>
    </div>

    <a class="logout"
       href="../auth/logout.php"
       onclick="return confirm('Yakin ingin keluar dari akun?')">
        Logout ↗
    </a>
</header>

<main class="container">
    <section class="welcome">
        <h2>Selamat datang, <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>!</h2>
        <p>
            Dashboard Admin Kantin Digital.
            Pilih menu pengelolaan kantin yang ingin kamu buka.
        </p>
    </section>

    <section class="menu-grid">

        <article class="card">
            <div class="icon">🍱</div>
            <h3>Data Menu</h3>
            <p>Kelola daftar makanan dan minuman, harga, serta stok kantin.</p>
            <a class="btn" href="../produk/index.php">Buka Menu →</a>
        </article>

        <article class="card">
            <div class="icon">📂</div>
            <h3>Kategori</h3>
            <p>Kelola kategori makanan dan minuman agar data lebih teratur.</p>
            <a class="btn" href="../kategori/index.php">Buka Kategori →</a>
        </article>

        <article class="card">
            <div class="icon">🛒</div>
            <h3>Pemesanan</h3>
            <p>Lihat dan kelola pesanan pelanggan kantin.</p>
            <a class="btn" href="../pemesanan/index.php">Buka Pemesanan →</a>
        </article>

        <article class="card">
            <div class="icon">💳</div>
            <h3>Transaksi</h3>
            <p>Kelola pembayaran dan status transaksi pesanan.</p>
            <a class="btn" href="../transaksi/index.php">Buka Transaksi →</a>
        </article>

        <article class="card">
            <div class="icon">📊</div>
            <h3>Laporan</h3>
            <p>Lihat rekap penjualan dan laporan aktivitas kantin.</p>
            <a class="btn" href="../laporan/index.php">Buka Laporan →</a>
        </article>

    </section>
</main>

<footer class="footer">
    &copy; <?= date("Y") ?> Kantin Digital. Sistem Informasi Kantin Sekolah.
</footer>

</body>
</html>

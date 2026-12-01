
<?php
require_once __DIR__ . "/config/koneksi.php";

$nama = "Pelanggan Kantin";
$username = "user";
$password = "User12345";
$role = "user";

// Pastikan kolom role tersedia
$cek_kolom = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role'");

if (!$cek_kolom || mysqli_num_rows($cek_kolom) === 0) {
    exit("Kolom role belum tersedia di tabel users. Tambahkan kolom role terlebih dahulu.");
}

// Cek apakah username sudah digunakan
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM users WHERE username = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($hasil) > 0) {
    mysqli_stmt_close($stmt);

    // Pastikan akun yang sudah ada memiliki role user
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE users SET role = 'user' WHERE username = ?"
    );
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    exit("Akun user sudah ada dan role telah diatur menjadi user. Username: user");
}

mysqli_stmt_close($stmt);

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users (nama, username, password, role)
     VALUES (?, ?, ?, ?)"
);
mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $nama,
    $username,
    $hash,
    $role
);

if (mysqli_stmt_execute($stmt)) {
    echo "Akun pelanggan berhasil dibuat!<br>";
    echo "Username: user<br>";
    echo "Password: User12345<br>";
    echo "Silakan login menggunakan akun pelanggan.";
} else {
    echo "Gagal membuat akun: " . htmlspecialchars(mysqli_stmt_error($stmt));
}

mysqli_stmt_close($stmt);
?>

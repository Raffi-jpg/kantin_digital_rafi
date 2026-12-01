
<?php
require_once __DIR__ . "/config/koneksi.php";

$akun = [
    [
        "nama" => "Administrator",
        "username" => "admin",
        "password" => "Admin12345",
        "role" => "admin"
    ],
    [
        "nama" => "Kasir",
        "username" => "kasir",
        "password" => "Kasir12345",
        "role" => "kasir"
    ]
];

foreach ($akun as $data) {
    $cek = mysqli_prepare(
        $conn,
        "SELECT id FROM users WHERE username = ?"
    );

    mysqli_stmt_bind_param($cek, "s", $data["username"]);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) > 0) {
        echo "Username " . htmlspecialchars($data["username"]) .
             " sudah ada. Akun tidak diubah.<br>";
        mysqli_stmt_close($cek);
        continue;
    }

    mysqli_stmt_close($cek);

    $hash = password_hash($data["password"], PASSWORD_DEFAULT);

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO users (nama, username, password, role)
         VALUES (?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $data["nama"],
        $data["username"],
        $hash,
        $data["role"]
    );

    if (mysqli_stmt_execute($stmt)) {
        echo "Akun " . htmlspecialchars($data["username"]) .
             " berhasil dibuat sebagai " .
             htmlspecialchars($data["role"]) . ".<br>";
    } else {
        echo "Gagal membuat akun " .
             htmlspecialchars($data["username"]) . ".<br>";
    }

    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
?>

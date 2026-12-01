
<?php
require_once __DIR__ . "/config/koneksi.php";

$akun = [
    [
        "nama" => "Admin Kantin",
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

foreach ($akun as $a) {
    $username = $a["username"];
    $nama = $a["nama"];
    $password = password_hash($a["password"], PASSWORD_DEFAULT);
    $role = $a["role"];

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE users
         SET nama = ?, password = ?, role = ?
         WHERE username = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $nama,
        $password,
        $role,
        $username
    );

    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) >= 0) {
        echo htmlspecialchars($username) . " berhasil diproses.<br>";
    }

    mysqli_stmt_close($stmt);
}
?>

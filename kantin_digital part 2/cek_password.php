
<?php
require_once __DIR__ . "/config/koneksi.php";

$username = "teslogin27";
$password = "kantin12345";

$stmt = mysqli_prepare(
    $conn,
    "SELECT username, password FROM users WHERE username = ?"
);

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    echo "USERNAME TIDAK DITEMUKAN";
} else {
    if (password_verify($password, $user["password"])) {
        echo "PASSWORD COCOK";
    } else {
        echo "PASSWORD TIDAK COCOK";
    }
}

mysqli_stmt_close($stmt);
?>

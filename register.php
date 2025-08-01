<?php
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'buyer'; // Default role
    if (isset($_POST['role']) && $_POST['role'] == 'seller') {
        $role = 'seller'; // Role seller jika dipilih
    }
    $name = $_POST['name'];
    $address = $_POST['address'];

    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo "Username atau email sudah terdaftar.";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, name, address) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $username, $email, $password, $role, $name, $address);
        if ($stmt->execute()) {
            echo "Registrasi berhasil. Tunggu verifikasi admin (jika Anda penjual).";
        } else {
            echo "Error: " . $stmt->error;
        }
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Registrasi</title>
    <link rel="stylesheet" href="css/register.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>

<body>
    <h2>Registrasi</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required><br>
        <input type="email" name="email" placeholder="Email" required><br>
        <input type="password" name="password" placeholder="Password" required><br>

        <input type="text" name="name" placeholder="Nama Lengkap" required><br>
        <textarea name="address" placeholder="Alamat" required></textarea><br>
        <button type="submit">Daftar</button>
    </form>
    <p>Kembali ke halaman<a href="login.php">Login</a></p>

</body>

</html>
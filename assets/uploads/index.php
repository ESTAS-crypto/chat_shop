<?php
session_start();
require_once 'includes/db.php';

// Redirect ke login jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Periksa apakah profil sudah lengkap
$user = $conn->query("SELECT profile_complete FROM users WHERE id = $user_id")->fetch_assoc();
if ($user['profile_complete'] == 0) {
    header("Location: profile.php");
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Marketplace Barang Bekas</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <h2>Daftar Produk</h2>
    <form method="GET">
        <input type="text" name="search" placeholder="Cari produk...">
        <select name="category">
            <option value="">Semua Kategori</option>
            <?php
            $cat_result = $conn->query("SELECT * FROM categories");
            if ($cat_result === false) {
                echo "<option>Error: " . $conn->error . "</option>";
            } else {
                while ($row = $cat_result->fetch_assoc()) {
                    echo "<option value='{$row['id']}'>{$row['name']}</option>";
                }
            }
            ?>
        </select>
        <input type="text" name="location" placeholder="Lokasi">
        <input type="number" name="max_price" placeholder="Harga Maks">
        <select name="condition">
            <option value="">Semua Kondisi</option>
            <option value="baru">Baru</option>
            <option value="bekas_baik">Bekas Baik</option>
            <option value="bekas_rusak">Bekas Rusak</option>
        </select>
        <button type="submit">Cari</button>
    </form>

    <?php
    $sql = "SELECT p.*, u.username FROM products p JOIN users u ON p.seller_id = u.id WHERE 1=1";
    if (!empty($_GET['search'])) {
        $search = $conn->real_escape_string($_GET['search']);
        $sql .= " AND p.title LIKE '%$search%'";
    }
    if (!empty($_GET['category'])) {
        $category = $conn->real_escape_string($_GET['category']);
        $sql .= " AND p.category_id = '$category'";
    }
    if (!empty($_GET['location'])) {
        $location = $conn->real_escape_string($_GET['location']);
        $sql .= " AND p.location LIKE '%$location%'";
    }
    if (!empty($_GET['max_price'])) {
        $max_price = $conn->real_escape_string($_GET['max_price']);
        $sql .= " AND p.price <= '$max_price'";
    }
    if (!empty($_GET['condition'])) {
        $condition = $conn->real_escape_string($_GET['condition']);
        $sql .= " AND p.condition = '$condition'";
    }

    $result = $conn->query($sql);
    if ($result === false) {
        echo "<p>Error menjalankan query: " . $conn->error . "</p>";
    } else {
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<div>";
                echo "<img src='assets/uploads/{$row['photo']}' width='100'>";
                echo "<h3><a href='chat.php?user_id={$row['seller_id']}'>{$row['title']}</a></h3>";
                echo "<p>Rp {$row['price']} - {$row['condition']}</p>";
                echo "<p>Lokasi: {$row['location']}</p>";
                echo "<p>Penjual: <a href='chat.php?user_id={$row['seller_id']}'>{$row['username']}</a></p>";
                echo "</div>";
            }
        } else {
            echo "<p>Tidak ada produk yang ditemukan.</p>";
        }
    }
    ?>
    <?php include 'includes/footer.php'; ?>
</body>

</html>
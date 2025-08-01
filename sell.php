<?php
session_start();
require_once 'includes/db.php';

// Redirect ke login jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Periksa apakah profil pengguna sudah lengkap
$user = $conn->query("SELECT profile_complete FROM users WHERE id = $user_id")->fetch_assoc();
if ($user['profile_complete'] == 0) {
    header("Location: profile.php");
    exit();
}

// Proses penghapusan produk
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $check_sql = "SELECT seller_id, photo FROM products WHERE id = ? AND seller_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $delete_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $product = $check_result->fetch_assoc();
        
        $delete_reviews_sql = "DELETE FROM reviews WHERE product_id = ?";
        $delete_reviews_stmt = $conn->prepare($delete_reviews_sql);
        $delete_reviews_stmt->bind_param("i", $delete_id);
        $delete_reviews_stmt->execute();
        $delete_reviews_stmt->close();
        
        $photo_path = "assets/uploads/" . $product['photo'];
        if (file_exists($photo_path)) {
            unlink($photo_path);
        }
        $delete_sql = "DELETE FROM products WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $delete_id);
        if ($delete_stmt->execute()) {
            $_SESSION['message'] = "Produk berhasil dihapus.";
            header("Location: sell.php");
            exit();
        } else {
            $_SESSION['message'] = "Gagal menghapus produk: " . $delete_stmt->error;
        }
        $delete_stmt->close();
    } else {
        $_SESSION['message'] = "Anda tidak memiliki izin untuk menghapus produk ini.";
    }
    $check_stmt->close();
}

// Proses form ketika data dikirim melalui POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $photo = $_FILES['photo']['name'];
    $price = $_POST['price'];
    $condition = $_POST['condition'];
    $location = $_POST['location'];
    $category_id = $_POST['category_id'];
    $seller_id = $user_id;

    $target_dir = "assets/uploads/";
    if (!file_exists($target_dir)) {
        if (!mkdir($target_dir, 0777, true)) {
            die("Gagal membuat direktori 'assets/uploads/'. Pastikan server memiliki izin untuk membuat direktori.");
        }
    }

    $target = $target_dir . basename($photo);

    if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
        $sql = "INSERT INTO products (title, photo, price, `condition`, location, category_id, seller_id, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssiis", $title, $photo, $price, $condition, $location, $category_id, $seller_id, $description);

        try {
            if ($stmt->execute()) {
                $_SESSION['message'] = "Produk berhasil diupload.";
                header("Location: index.php");
                exit();
            } else {
                $_SESSION['message'] = "Error menyimpan data ke database: " . $stmt->error;
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1452) {
                $_SESSION['message'] = "Error: ID penjual tidak valid. Silakan login kembali.";
                unset($_SESSION['user_id']);
                header("Location: login.php");
                exit();
            } else {
                $_SESSION['message'] = "Error database: " . $e->getMessage();
            }
        }
        $stmt->close();
    } else {
        $_SESSION['message'] = "Gagal mengunggah foto. Pastikan direktori 'assets/uploads/' ada dan server memiliki izin untuk menulis di dalamnya.";
    }
}

// Ambil data kategori untuk dropdown
$category_result = $conn->query("SELECT * FROM categories");
if ($category_result === false) {
    die("Gagal mengambil data kategori: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jual Barang - Marketplace Barang Bekas</title>
    <link rel="stylesheet" href="assets/css/sell.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1 class="page-title">Jual Barang Anda</h1>

        <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="sell-form">
            <div class="form-group">
                <label for="title">Judul Produk</label>
                <input type="text" id="title" name="title" placeholder="Masukkan judul produk" required
                    class="form-control">
            </div>
            <div class="form-group">
                <label for="price">Harga (Rp)</label>
                <input type="number" id="price" name="price" placeholder="Masukkan harga" step="0.01" required
                    class="form-control">
            </div>
            <div class="form-group full-width">
                <label for="description">Deskripsi Produk</label>
                <textarea id="description" name="description" placeholder="Masukkan deskripsi produk" required
                    class="form-control"></textarea>
            </div>
            <div class="form-group">
                <label for="photo">Foto Produk</label>
                <input type="file" id="photo" name="photo" required class="form-control-file">
            </div>
            <div class="form-group">
                <label for="condition">Kondisi</label>
                <select id="condition" name="condition" required class="form-control">
                    <option value="">Pilih Kondisi</option>
                    <option value="baru">Baru</option>
                    <option value="bekas_baik">Bekas Baik</option>
                    <option value="bekas_rusak">Bekas Rusak</option>
                </select>
            </div>
            <div class="form-group">
                <label for="location">Lokasi</label>
                <input type="text" id="location" name="location" placeholder="Masukkan lokasi" required
                    class="form-control">
            </div>
            <div class="form-group">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id" required class="form-control">
                    <option value="">Pilih Kategori</option>
                    <?php
                    if ($category_result->num_rows > 0) {
                        while ($row = $category_result->fetch_assoc()) {
                            echo "<option value='{$row['id']}'>" . htmlspecialchars($row['name']) . "</option>";
                        }
                    } else {
                        echo "<option value=''>Tidak ada kategori tersedia</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="form-actions full-width">
                <button type="submit" class="btn btn-primary">Jual Sekarang</button>
                <a href="index.php" class="btn btn-secondary">Kembali</a>
            </div>
        </form>

        <section class="product-list">
            <h2 class="section-title">Daftar Produk Anda</h2>
            <div class="product-grid">
                <?php
                $sql = "SELECT * FROM products WHERE seller_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<div class='product-card'>";
                        echo "<img src='assets/uploads/" . htmlspecialchars($row['photo']) . "' alt='" . htmlspecialchars($row['title']) . "' class='product-image'>";
                        echo "<div class='product-details'>";
                        echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
                        echo "<p class='description'>" . htmlspecialchars($row['description']) . "</p>";
                        echo "<p class='price'>Rp " . number_format((float)$row['price'], 2, ',', '.') . "</p>";
                        echo "<p class='condition'>" . htmlspecialchars($row['condition']) . "</p>";
                        echo "<p class='location'>" . htmlspecialchars($row['location']) . "</p>";
                        echo "<a href='sell.php?delete_id={$row['id']}' class='btn btn-danger' onclick='return confirm(\"Apakah Anda yakin ingin menghapus produk ini?\")'>Hapus</a>";
                        echo "</div>";
                        echo "</div>";
                    }
                } else {
                    echo "<p class='no-products'>Anda belum menambahkan produk.</p>";
                }
                $stmt->close();
                ?>
            </div>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>

</html>

<?php $conn->close(); ?>
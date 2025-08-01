<?php
session_start();
require_once 'includes/db.php';

// Redirect ke login jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$product_id = $_GET['product_id'] ?? null;
$buyer_id = $_SESSION['user_id'];

if (!$product_id) {
    echo "Error: ID produk tidak ditemukan.";
    exit();
}

// Ambil informasi produk
$product_sql = "SELECT p.title, u.username FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ?";
$product_stmt = $conn->prepare($product_sql);
$product_stmt->bind_param("i", $product_id);
$product_stmt->execute();
$product = $product_stmt->get_result()->fetch_assoc();
$product_stmt->close();

// Ambil semua review untuk produk ini
$review_sql = "SELECT r.*, u.username FROM reviews r JOIN users u ON r.buyer_id = u.id WHERE r.product_id = ?";
$review_stmt = $conn->prepare($review_sql);
$review_stmt->bind_param("i", $product_id);
$review_stmt->execute();
$reviews = $review_stmt->get_result();
$review_stmt->close();

// Proses form review
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];
    $seller_id = $conn->query("SELECT seller_id FROM products WHERE id = $product_id")->fetch_assoc()['seller_id'];

    $stmt = $conn->prepare("INSERT INTO reviews (product_id, buyer_id, seller_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiis", $product_id, $buyer_id, $seller_id, $rating, $comment);
    if ($stmt->execute()) {
        header("Location: review.php?product_id=$product_id");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Review Produk - <?php echo htmlspecialchars($product['title']); ?></title>
    <link rel="stylesheet" href="css/review.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h2>Review untuk <?php echo htmlspecialchars($product['title']); ?></h2>
        <p>Penjual: <?php echo htmlspecialchars($product['username']); ?></p>

        <!-- Daftar Review -->
        <div class="reviews-container">
            <?php if ($reviews->num_rows > 0): ?>
            <?php while ($row = $reviews->fetch_assoc()): ?>
            <div class="review-card">
                <strong><?php echo htmlspecialchars($row['username']); ?></strong>
                <span class="rating">Rating: <?php echo $row['rating']; ?>/5</span>
                <p class="comment"><?php echo htmlspecialchars($row['comment']); ?></p>
                <small class="date"><?php echo $row['created_at']; ?></small>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <p class="no-reviews">Belum ada review untuk produk ini.</p>
            <?php endif; ?>
        </div>

        <!-- Form Review -->
        <h3>Tulis Review</h3>
        <form method="POST" class="review-form">
            <label>Rating:</label><br>
            <select name="rating" required>
                <option value="1">1</option>
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4">4</option>
                <option value="5">5</option>
            </select><br>
            <label>Komentar:</label><br>
            <textarea name="comment" placeholder="Tulis komentar Anda" required></textarea><br>
            <button type="submit">Kirim Review</button>
        </form>
        <button class="back-button"><a href="index.php">Kembali</a></button>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>

</html>
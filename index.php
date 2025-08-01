<?php
session_start();
require_once 'includes/db.php';

// Pengecekan sesi lebih ketat sebelum ada output
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$user = $conn->query("SELECT profile_complete, role FROM users WHERE id = $user_id")->fetch_assoc();
if (!$user) {
    die("Error: Pengguna tidak ditemukan di database.");
}

if ($user['profile_complete'] == 0) {
    header("Location: profile.php");
    exit();
}

$banned_stmt = $conn->prepare("SELECT * FROM bans WHERE user_id = ? AND is_active = 1");
$banned_stmt->bind_param("i", $user_id);
$banned_stmt->execute();
$banned_result = $banned_stmt->get_result();
$banned = $banned_result->fetch_assoc();
$banned_stmt->close();

if ($banned) {
    $is_banned = false;
    if ($banned['ban_type'] == 'permanent') {
        $duration_text = 'Permanen';
        $is_banned = true;
    } else {
        $ban_end_time = strtotime($banned['created_at']) + ($banned['duration'] * 60);
        $current_time = time();
        $remaining_seconds = $ban_end_time - $current_time;
        if ($remaining_seconds > 0) {
            $days = floor($remaining_seconds / 86400);
            $hours = floor(($remaining_seconds % 86400) / 3600);
            $minutes = floor(($remaining_seconds % 3600) / 60);
            $duration_text = ($days > 0 ? "$days hari " : '') . ($hours > 0 ? "$hours jam " : '') . "$minutes menit";
            $is_banned = true;
        } else {
            $duration_text = 'Sudah berakhir';
            $update_stmt = $conn->prepare("UPDATE bans SET is_active = 0 WHERE id = ?");
            $update_stmt->bind_param("i", $banned['id']);
            $update_stmt->execute();
            $update_stmt->close();
        }
    }
    if ($is_banned) {
        echo "<div class='banned-notice'>";
        echo "<p>Akun Anda telah dibanned. Alasan: {$banned['reason']}. Durasi: $duration_text</p>";
        echo "</div>";
        exit();
    }
}

$unread_stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM chats WHERE receiver_id = ? AND is_read = 0");
$unread_stmt->bind_param("i", $user_id);
$unread_stmt->execute();
$unread_count = $unread_stmt->get_result()->fetch_assoc()['unread_count'];
$unread_stmt->close();

$warning_stmt = $conn->prepare("SELECT reason FROM warnings WHERE user_id = ?");
$warning_stmt->bind_param("i", $user_id);
$warning_stmt->execute();
$warning_result = $warning_stmt->get_result();
$warnings = [];
while ($row = $warning_result->fetch_assoc()) {
    $warnings[] = $row['reason'];
}
$warning_stmt->close();

$testimonial_stmt = $conn->prepare("
    SELECT r.comment, r.rating, u.username
    FROM reviews r
    JOIN users u ON r.buyer_id = u.id
    ORDER BY r.created_at DESC
    LIMIT 3
");
$testimonial_stmt->execute();
$testimonials = $testimonial_stmt->get_result();
$testimonial_stmt->close();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <title>ChatShop - Marketplace Barang Bekas & Baru</title>
    <link rel="stylesheet" href="css/index.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>

<body class="light-theme">
    <?php include 'includes/header.php'; ?>
    <main>
        <div class="text-right">
            <a href="messages.php" class="message-link">
                Pesan
                <?php if ($unread_count > 0): ?>
                <span class="unread-count"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
            <?php if ($user && ($user['role'] == 'admin' || $user['role'] == 'owner')): ?>
            | <a href="admin/dashboard.php" class="admin-dashboard-link">Admin Dashboard</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($warnings)): ?>
        <div class="notification">
            <p>Anda memiliki peringatan:</p>
            <ul>
                <?php foreach ($warnings as $warning): ?>
                <li><?php echo htmlspecialchars($warning); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="carousel">
            <div class="carousel-inner">
                <?php
                $ad_result = $conn->query("SELECT * FROM ads WHERE is_active = 1");
                if ($ad_result->num_rows > 0) {
                    while ($ad = $ad_result->fetch_assoc()) {
                        echo "<div class='carousel-item'>";
                        if ($ad['is_photo'] && $ad['photo_url']) {
                            echo "<img src='{$ad['photo_url']}' alt='Iklan' loading='lazy'>";
                        } else {
                            echo "<p class='ad-content'>{$ad['content']}</p>";
                        }
                        echo "<div class='carousel-caption'>";
                        echo "<h3>{$ad['title']}</h3>";
                        if ($ad['link']) {
                            echo "<a href='{$ad['link']}' target='_blank' class='view-ad-btn'>Lihat Detail</a>";
                        } else {
                            echo "<button class='view-ad-btn' disabled>Tidak Ada Detail</button>";
                        }
                        echo "</div>";
                        echo "</div>";
                    }
                } else {
                    echo "<div class='carousel-item'><p>Tidak ada iklan aktif.</p></div>";
                }
                ?>
            </div>
            <button class="carousel-control prev">&#10094;</button>
            <button class="carousel-control next">&#10095;</button>
        </div>

        <button id="theme-switcher">Ganti Tema</button>

        <h2>Daftar Produk</h2>
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="Cari produk..." class="search-input">
            <select name="category" class="search-select">
                <option value="">Semua Kategori</option>
                <?php
                $cat_result = $conn->query("SELECT * FROM categories");
                while ($row = $cat_result->fetch_assoc()) {
                    echo "<option value='{$row['id']}'>{$row['name']}</option>";
                }
                ?>
            </select>
            <input type="text" name="location" placeholder="Lokasi" class="search-input">
            <input type="number" name="max_price" placeholder="Harga Maks" class="search-input">
            <select name="condition" class="search-select">
                <option value="">Semua Kondisi</option>
                <option value="baru">Baru</option>
                <option value="bekas_baik">Bekas Baik</option>
                <option value="bekas_rusak">Bekas Rusak</option>
            </select>
            <button type="submit" class="search-btn">Cari</button>
        </form>

        <div class="product-grid">
            <?php
            $sql = "SELECT p.*, u.username, u.is_verified FROM products p JOIN users u ON p.seller_id = u.id WHERE 1=1";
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
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    echo "<div class='product-card'>";
                    echo "<img src='assets/uploads/{$row['photo']}' alt='{$row['title']}' loading='lazy' class='product-image'>";
                    echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
                    echo "<p class='price'>Rp " . number_format((float)$row['price'], 2, ',', '.') . "</p>";
                    echo "<p class='condition'>" . htmlspecialchars($row['condition']) . "</p>";
                    echo "<p class='location'>Lokasi: " . htmlspecialchars($row['location']) . "</p>";
                    echo "<p class='seller'>Penjual: " . htmlspecialchars($row['username']) . ($row['is_verified'] ? " <span class='verified-badge'>✓</span>" : "") . "</p>";
                    echo "<div class='product-actions'>";
                    echo "<a href='chat.php?user_id={$row['seller_id']}' class='chat-btn'>Chat</a>";
                    echo "<a href='review.php?product_id={$row['id']}' class='review-btn'>Review</a>";
                    echo "<button class='wishlist-btn' data-id='{$row['id']}'>❤️</button>";
                    echo "</div>";
                    echo "<span class='badge " . ($row['condition'] == 'baru' ? 'new' : 'used') . "'>" . ($row['condition'] == 'baru' ? 'Baru' : 'Bekas') . "</span>";
                    echo "</div>";
                }
            } else {
                echo "<p class='no-products'>Tidak ada produk yang ditemukan.</p>";
            }
            ?>
        </div>

        <section class="testimonials">
            <h2>Ulasan Pengguna</h2>
            <div class="testimonial-grid">
                <?php if ($testimonials->num_rows > 0): ?>
                <?php while ($row = $testimonials->fetch_assoc()): ?>
                <div class="testimonial-card">
                    <p>"<?php echo htmlspecialchars($row['comment']); ?>" -
                        <?php echo htmlspecialchars($row['username']); ?></p>
                    <span class="rating">
                        <?php
                        $rating = $row['rating'];
                        echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                        ?>
                    </span>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <p>Belum ada ulasan yang tersedia.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
    <div id="quick-view-modal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <img id="modal-image" src="" alt="Product Image">
            <h3 id="modal-title"></h3>
            <p id="modal-price"></p>
            <p id="modal-condition"></p>
            <p id="modal-location"></p>
            <p id="modal-seller"></p>
        </div>
    </div>
    <script src="script/script.js"></script>
    <script>
    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('click', (e) => {
            if (e.target.tagName !== 'A' && e.target.tagName !== 'BUTTON') {
                const img = card.querySelector('.product-image').src;
                const title = card.querySelector('h3').textContent;
                const price = card.querySelector('.price').textContent;
                const condition = card.querySelector('.condition').textContent;
                const location = card.querySelector('.location').textContent;
                const seller = card.querySelector('.seller').textContent;

                document.getElementById('modal-image').src = img;
                document.getElementById('modal-title').textContent = title;
                document.getElementById('modal-price').textContent = price;
                document.getElementById('modal-condition').textContent = condition;
                document.getElementById('modal-location').textContent = location;
                document.getElementById('modal-seller').textContent = seller;
                document.getElementById('quick-view-modal').style.display = 'block';
            }
        });
    });

    document.querySelector('.close').addEventListener('click', () => {
        document.getElementById('quick-view-modal').style.display = 'none';
    });

    window.onclick = (event) => {
        const modal = document.getElementById('quick-view-modal');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    };

    document.querySelectorAll('.wishlist-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const productId = btn.getAttribute('data-id');
            btn.classList.toggle('active');
            alert(`Produk dengan ID ${productId} ditambahkan ke wishlist!`);
        });
    });
    </script>
</body>

</html>
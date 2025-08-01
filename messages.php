<?php
session_start();
require_once 'includes/db.php';

// Redirect ke login jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Tandai semua pesan sebagai dibaca
$update_sql = "UPDATE chats SET is_read = 1 WHERE receiver_id = ? AND is_read = 0";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("i", $user_id);
$update_stmt->execute();
$update_stmt->close();

// Ambil daftar percakapan unik dengan pesan terakhir dan jumlah pesan belum dibaca
$sql = "
    SELECT u.id, u.username, u.profile_picture, 
           (SELECT message FROM chats WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT COUNT(*) FROM chats WHERE receiver_id = ? AND sender_id = u.id AND is_read = 0) as unread_count
    FROM users u
    WHERE u.id IN (
        SELECT DISTINCT IF(sender_id = ?, receiver_id, sender_id)
        FROM chats
        WHERE sender_id = ? OR receiver_id = ?
    )
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan</title>
    <link rel="stylesheet" href="css/message.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <main class="messages-container">
        <h2>Pesan Anda</h2>
        <div class="search-bar">
            <input type="text" id="search-input" placeholder="Cari pengguna...">
        </div>
        <?php if ($result->num_rows > 0): ?>
        <ul class="message-list">
            <?php while ($row = $result->fetch_assoc()): ?>
            <li>
                <a href="chat.php?user_id=<?php echo htmlspecialchars($row['id']); ?>" class="chat-link">
                    <div class="user-info">
                        <?php if ($row['profile_picture']): ?>
                        <img src="assets/uploads/<?php echo htmlspecialchars($row['profile_picture']); ?>" alt="Avatar"
                            class="avatar">
                        <?php else: ?>
                        <span
                            class="avatar-placeholder"><?php echo strtoupper(substr($row['username'], 0, 1)); ?></span>
                        <?php endif; ?>
                        <div class="user-details">
                            <span class="username"><?php echo htmlspecialchars($row['username']); ?></span>
                            <span
                                class="last-message"><?php echo $row['last_message'] ? htmlspecialchars(substr($row['last_message'], 0, 50)) . (strlen($row['last_message']) > 50 ? '...' : '') : 'Tidak ada pesan'; ?></span>
                        </div>
                    </div>
                    <?php if ($row['unread_count'] > 0): ?>
                    <span class="unread-badge"><?php echo $row['unread_count']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endwhile; ?>
        </ul>
        <?php else: ?>
        <p class="no-messages">Tidak ada pesan.</p>
        <?php endif; ?>
        <button class="back-button"><a href="index.php">Kembali</a></button>
    </main>
    <?php include 'includes/footer.php'; ?>
    <script>
    // Fungsi pencarian
    document.getElementById('search-input').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const messageItems = document.querySelectorAll('.message-list li');
        messageItems.forEach(item => {
            const username = item.querySelector('.username').textContent.toLowerCase();
            if (username.includes(searchTerm)) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });
    </script>
</body>

</html>
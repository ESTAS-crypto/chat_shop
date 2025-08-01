<?php
session_start();
require_once 'includes/db.php';

// Redirect ke login jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$receiver_id = $_GET['user_id'] ?? null;

// Ambil daftar percakapan unik
$sql_messages = "SELECT DISTINCT u.id, u.username, u.profile_picture 
        FROM chats c 
        JOIN users u ON u.id = IF(c.sender_id = ?, c.receiver_id, c.sender_id) 
        WHERE c.sender_id = ? OR c.receiver_id = ?";
$stmt_messages = $conn->prepare($sql_messages);
$stmt_messages->bind_param("iii", $user_id, $user_id, $user_id);
$stmt_messages->execute();
$result_messages = $stmt_messages->get_result();

// Proses pengiriman pesan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $receiver_id) {
    $message = $_POST['message'];
    $location = $_POST['location'];
    $photo = $_FILES['photo']['name'] ?? null;
    if ($photo) {
        $target = "assets/uploads/" . basename($photo);
        move_uploaded_file($_FILES['photo']['tmp_name'], $target);
    }

    $stmt = $conn->prepare("INSERT INTO chats (sender_id, receiver_id, message, photo, location) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $user_id, $receiver_id, $message, $photo, $location);
    $stmt->execute();
    $stmt->close();
    
    header("Location: chat.php?user_id=" . $receiver_id);
    exit();
}

// Ambil pesan chat jika receiver_id ada
$chat_messages = [];
$receiver_username = '';
if ($receiver_id) {
    $sql_chat = "SELECT c.*, u.username, u.is_verified, u.profile_picture 
                 FROM chats c 
                 JOIN users u ON u.id = c.sender_id 
                 WHERE (c.sender_id = ? AND c.receiver_id = ?) OR (c.sender_id = ? AND c.receiver_id = ?) 
                 ORDER BY c.created_at";
    $stmt_chat = $conn->prepare($sql_chat);
    $stmt_chat->bind_param("iiii", $user_id, $receiver_id, $receiver_id, $user_id);
    $stmt_chat->execute();
    $result_chat = $stmt_chat->get_result();
    while ($row = $result_chat->fetch_assoc()) {
        $chat_messages[] = $row;
        $receiver_username = $row['username'];
    }
    $stmt_chat->close();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat</title>
    <link rel="stylesheet" href="css/chat.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <main class="chat-container">
        <!-- Daftar Percakapan (Kiri) -->
        <aside class="chat-list">
            <h3>Daftar Percakapan</h3>
            <ul>
                <?php while ($row = $result_messages->fetch_assoc()): ?>
                <li class="<?php echo $receiver_id == $row['id'] ? 'active' : ''; ?>">
                    <a href="?user_id=<?php echo htmlspecialchars($row['id']); ?>" class="chat-link">
                        <?php if ($row['profile_picture']): ?>
                        <img src="assets/uploads/<?php echo htmlspecialchars($row['profile_picture']); ?>" alt="Avatar"
                            class="avatar">
                        <?php else: ?>
                        <span
                            class="avatar-placeholder"><?php echo strtoupper(substr($row['username'], 0, 1)); ?></span>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($row['username']); ?></span>
                    </a>
                </li>
                <?php endwhile; ?>
            </ul>
        </aside>

        <!-- Jendela Chat (Kanan) -->
        <section class="chat-window">
            <?php if ($receiver_id): ?>
            <h2>Chat dengan <?php echo htmlspecialchars($receiver_username); ?></h2>
            <div class="chat-messages">
                <?php foreach ($chat_messages as $message): ?>
                <div
                    class="message <?php echo $message['sender_id'] == $user_id ? 'message-sent' : 'message-received'; ?>">
                    <?php if ($message['profile_picture']): ?>
                    <img src="assets/uploads/<?php echo htmlspecialchars($message['profile_picture']); ?>" alt="Avatar"
                        class="message-avatar">
                    <?php else: ?>
                    <span
                        class="message-avatar-placeholder"><?php echo strtoupper(substr($message['username'], 0, 1)); ?></span>
                    <?php endif; ?>
                    <div class="message-content">
                        <strong><?php echo htmlspecialchars($message['username']) . ($message['is_verified'] ? " <span class='verified-badge'>✓</span>" : ""); ?>:</strong>
                        <p><?php echo htmlspecialchars($message['message']); ?></p>
                        <?php if ($message['photo']): ?>
                        <img src="assets/uploads/<?php echo htmlspecialchars($message['photo']); ?>" alt="Foto"
                            class="message-photo">
                        <?php endif; ?>
                        <?php if ($message['location']): ?>
                        <p>Lokasi: <a
                                href="https://www.openstreetmap.org/?mlat=<?php echo explode(',', $message['location'])[0]; ?>&mlon=<?php echo explode(',', $message['location'])[1]; ?>&zoom=15"
                                target="_blank">Lihat di OpenStreetMap</a></p>
                        <?php endif; ?>
                        <span class="timestamp"><?php echo date('H:i', strtotime($message['created_at'])); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <form method="POST" enctype="multipart/form-data" class="chat-form" id="chat-form">
                <div class="input-group">
                    <textarea name="message" placeholder="Ketik pesan..." required></textarea>
                    <input type="text" name="location" id="location-input" placeholder="Bagikan Lokasi" readonly>
                    <input type="file" name="photo" id="photo-upload">
                    <button type="submit">Kirim</button>
                </div>
                <div id="map"></div>
            </form>
            <?php else: ?>
            <p class="no-chat">Silakan pilih percakapan dari daftar di sebelah kiri.</p>
            <?php endif; ?>
        </section>
    </main>
    <?php include 'includes/footer.php'; ?>
    <script>
    // Auto-scroll ke pesan terbaru
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // Geolocation API untuk lokasi
    document.getElementById('location-input').addEventListener('click', function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const location = `${lat},${lng}`;
                document.getElementById('location-input').value = location;

                // Inisialisasi Leaflet.js dan OpenStreetMap
                const map = L.map('map').setView([lat, lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                L.marker([lat, lng]).addTo(map).bindPopup('Lokasi Anda').openPopup();
            }, function(error) {
                alert('Error getting location: ' + error.message);
            });
        } else {
            alert('Geolocation is not supported by this browser.');
        }
    });

    // Event listener untuk link
    document.querySelectorAll('.chat-link').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = link.getAttribute('href');
        });
    });

    // Fungsi untuk mengirim pesan dengan Enter dan baris baru dengan Shift+Enter
    const textarea = document.querySelector('textarea[name="message"]');
    const form = document.getElementById('chat-form');

    if (textarea && form) {
        textarea.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.submit();
            }
        });

        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    }
    </script>
</body>

</html>
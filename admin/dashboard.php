<?php
session_start();
require_once '../includes/db.php';

// Pastikan zona waktu benar
date_default_timezone_set('Asia/Jakarta');

// Redirect ke login jika belum login atau bukan admin/owner
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'owner'])) {
    header("Location: ../login.php");
    exit();
}

// Fungsi untuk menampilkan notifikasi
function showNotification($message, $type = 'success') {
    return "<div class='notification $type'>$message</div>";
}

// Proses semua aksi POST dengan notifikasi
$notification = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['verify'])) {
        $user_id = $_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET is_verified = 1, profile_complete = 1 WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $notification = showNotification("Pengguna dengan ID $user_id berhasil diverifikasi.", 'success');
        } else {
            $notification = showNotification("Gagal memverifikasi pengguna: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['warn'])) {
        $user_id = $_POST['user_id'];
        $reason = $_POST['reason'];
        $stmt = $conn->prepare("INSERT INTO warnings (user_id, reason) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $reason);
        if ($stmt->execute()) {
            $notification = showNotification("Peringatan berhasil diberikan ke pengguna ID $user_id.", 'success');
        } else {
            $notification = showNotification("Gagal memberikan peringatan: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['ban'])) {
        $user_id = $_POST['user_id'];
        $reason = $_POST['reason'];
        $ban_type_key = 'ban_type_' . $user_id;
        $duration_key = 'duration_' . $user_id;
        $unit_key = 'unit_' . $user_id;
        $ban_type = isset($_POST[$ban_type_key]) ? $_POST[$ban_type_key] : 'temporary';

        if ($ban_type == 'temporary') {
            $duration = isset($_POST[$duration_key]) ? (int)$_POST[$duration_key] : 0;
            $unit = isset($_POST[$unit_key]) ? $_POST[$unit_key] : 'minutes';
            if ($unit == 'minutes') {
                $duration_minutes = $duration;
            } elseif ($unit == 'hours') {
                $duration_minutes = $duration * 60;
            } elseif ($unit == 'days') {
                $duration_minutes = $duration * 1440;
            }
            if ($duration_minutes <= 0) {
                $duration_minutes = 1440; // Default 1 hari
            }
        } else {
            $duration_minutes = null; // Ban permanen
        }

        $stmt = $conn->prepare("INSERT INTO bans (user_id, reason, duration, ban_type, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("isis", $user_id, $reason, $duration_minutes, $ban_type);
        if ($stmt->execute()) {
            $notification = showNotification("Pengguna ID $user_id berhasil diban ($ban_type).", 'success');
        } else {
            $notification = showNotification("Gagal memban pengguna: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['unban'])) {
        $user_id = $_POST['user_id'];
        $stmt = $conn->prepare("UPDATE bans SET is_active = 0 WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $notification = showNotification("Pengguna ID $user_id berhasil di-unban.", 'success');
        } else {
            $notification = showNotification("Gagal meng-unban pengguna: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['add_ad'])) {
        $title = $_POST['title'];
        $content = $_POST['content'];
        $link = $_POST['link'] ?? null;
        $is_photo = isset($_POST['is_photo']) ? 1 : 0;
        $photo_url = null;

        if ($is_photo && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $upload_dir = '../assets/uploads/ads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $photo_name = uniqid() . '_' . basename($_FILES['photo']['name']);
            $photo_path = $upload_dir . $photo_name;
            move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
            $photo_url = 'assets/uploads/ads/' . $photo_name;
        }

        $stmt = $conn->prepare("INSERT INTO ads (title, content, photo_url, is_photo, link, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("sssis", $title, $content, $photo_url, $is_photo, $link);
        if ($stmt->execute()) {
            $notification = showNotification("Iklan baru berhasil ditambahkan.", 'success');
        } else {
            $notification = showNotification("Gagal menambahkan iklan: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['deactivate_ad'])) {
        $ad_id = $_POST['ad_id'];
        $stmt = $conn->prepare("UPDATE ads SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $ad_id);
        if ($stmt->execute()) {
            $notification = showNotification("Iklan dengan ID $ad_id berhasil dinonaktifkan.", 'success');
        } else {
            $notification = showNotification("Gagal menonaktifkan iklan: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['add_category'])) {
        $category_name = $_POST['category_name'];
        $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $category_name);
        if ($stmt->execute()) {
            $notification = showNotification("Kategori '$category_name' berhasil ditambahkan.", 'success');
        } else {
            $notification = showNotification("Gagal menambahkan kategori: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['verify_whatsapp'])) {
        $user_id = $_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET is_whatsapp_verified = 1 WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $notification = showNotification("Nomor WhatsApp untuk user ID $user_id telah diverifikasi.", 'success');
        } else {
            $notification = showNotification("Gagal memverifikasi WhatsApp: " . $conn->error, 'error');
        }
        $stmt->close();
    } elseif (isset($_POST['delete_whatsapp'])) {
        $user_id = $_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET whatsapp_number = NULL, is_whatsapp_verified = 0 WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $notification = showNotification("Nomor WhatsApp untuk user ID $user_id telah dihapus.", 'success');
        } else {
            $notification = showNotification("Gagal menghapus WhatsApp: " . $conn->error, 'error');
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <style>
    .notification {
        padding: 10px;
        margin: 10px 0;
        text-align: center;
        border-radius: 5px;
    }

    .notification.success {
        background-color: #d4edda;
        color: #155724;
    }

    .notification.error {
        background-color: #f8d7da;
        color: #721c24;
    }
    </style>
</head>

<body>
    <h2>Admin Dashboard</h2>
    <?php echo $notification; ?>

    <!-- Kelola Pengguna -->
    <h3>Kelola Pengguna</h3>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Verified</th>
            <th>Profile Complete</th>
            <th>WhatsApp</th>
            <th>WhatsApp Verified</th>
            <th>Joined</th>
            <th>Actions</th>
        </tr>
        <?php
        $result = $conn->query("SELECT * FROM users");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$row['id']}</td>";
                echo "<td>{$row['username']}</td>";
                echo "<td>{$row['role']}</td>";
                echo "<td>" . ($row['is_verified'] ? 'Yes' : 'No') . "</td>";
                echo "<td>" . ($row['profile_complete'] ? 'Yes' : 'No') . "</td>";
                echo "<td>" . ($row['whatsapp_number'] ?? 'Tidak ada') . "</td>";
                echo "<td>" . ($row['is_whatsapp_verified'] ? 'Yes' : 'No') . "</td>";
                echo "<td>{$row['created_at']}</td>";
                echo "<td>";
                if (!$row['is_verified']) {
                    echo "<form method='POST' style='display:inline;'><input type='hidden' name='user_id' value='{$row['id']}'><button name='verify'>Verifikasi</button></form>";
                }
                if ($row['whatsapp_number'] && !$row['is_whatsapp_verified']) {
                    echo "<form method='POST' style='display:inline;'><input type='hidden' name='user_id' value='{$row['id']}'><button name='verify_whatsapp'>Verifikasi WhatsApp</button></form>";
                }
                if ($row['whatsapp_number']) {
                    echo "<form method='POST' style='display:inline;'><input type='hidden' name='user_id' value='{$row['id']}'><button name='delete_whatsapp'>Hapus WhatsApp</button></form>";
                }
                echo "<form method='POST' style='display:inline;'><input type='hidden' name='user_id' value='{$row['id']}'><input type='text' name='reason' placeholder='Alasan'><button name='warn'>Peringatan</button></form>";
                echo "<form method='POST' style='display:inline;'><input type='hidden' name='user_id' value='{$row['id']}'><input type='text' name='reason' placeholder='Alasan'>";
                echo "<select name='ban_type_{$row['id']}' onchange='toggleDuration(this, {$row['id']})'><option value='temporary'>Sementara</option><option value='permanent'>Permanen</option></select>";
                echo "<div id='duration_{$row['id']}' style='display:block;'>";
                echo "<input type='number' name='duration_{$row['id']}' placeholder='Waktu' min='1'>";
                echo "<select name='unit_{$row['id']}'><option value='minutes'>Menit</option><option value='hours'>Jam</option><option value='days'>Hari</option></select>";
                echo "</div>";
                echo "<button name='ban'>Ban</button></form>";

                $banned_stmt = $conn->prepare("SELECT * FROM bans WHERE user_id = ? AND is_active = 1");
                $banned_stmt->bind_param("i", $row['id']);
                $banned_stmt->execute();
                if ($banned_stmt->get_result()->num_rows > 0) {
                    echo "<form method='POST' style='display:inline;'><input type='hidden' name='user_id' value='{$row['id']}'><button name='unban'>Unban</button></form>";
                }
                $banned_stmt->close();
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='9'>Gagal mengambil data pengguna: " . $conn->error . "</td></tr>";
        }
        ?>
    </table>

    <!-- Kelola Kategori -->
    <h3>Kelola Kategori</h3>
    <form method="POST">
        <input type="text" name="category_name" placeholder="Nama Kategori" required>
        <button type="submit" name="add_category">Tambah Kategori</button>
    </form>

    <h4>Daftar Kategori</h4>
    <ul>
        <?php
        $category_result = $conn->query("SELECT * FROM categories");
        if ($category_result->num_rows > 0) {
            while ($category = $category_result->fetch_assoc()) {
                echo "<li>{$category['name']}</li>";
            }
        } else {
            echo "<li>Tidak ada kategori tersedia.</li>";
        }
        ?>
    </ul>

    <!-- Kelola Iklan -->
    <h3>Kelola Iklan</h3>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="add_ad" value="1">
        <input type="text" name="title" placeholder="Judul Iklan" required>
        <input type="text" name="content" placeholder="Teks Iklan" required>
        <input type="file" name="photo" accept="image/*">
        <label><input type="checkbox" name="is_photo" value="1"> Gunakan Foto</label>
        <input type="text" name="link" placeholder="Link Detail (opsional)">
        <button type="submit">Tambah Iklan</button>
    </form>

    <h4>Iklan Aktif</h4>
    <?php
    $ad_result = $conn->query("SELECT * FROM ads WHERE is_active = 1");
    if ($ad_result->num_rows > 0) {
        while ($ad = $ad_result->fetch_assoc()) {
            echo "<div>";
            if ($ad['is_photo'] && $ad['photo_url']) {
                echo "<img src='../{$ad['photo_url']}' width='100' alt='Iklan'>";
            } else {
                echo "<p>{$ad['content']}</p>";
            }
            echo "<p>Judul: {$ad['title']}</p>";
            echo "<p>Link: " . ($ad['link'] ? $ad['link'] : 'Tidak ada') . "</p>";
            echo "<form method='POST'><input type='hidden' name='ad_id' value='{$ad['id']}'><button name='deactivate_ad'>Nonaktifkan</button></form>";
            echo "</div>";
        }
    } else {
        echo "<p>Tidak ada iklan aktif.</p>";
    }
    ?>

    <button><a href="../index.php">Kembali</a></button>
    <script>
    function toggleDuration(select, userId) {
        var durationDiv = document.getElementById('duration_' + userId);
        if (select.value == 'temporary') {
            durationDiv.style.display = 'block';
        } else {
            durationDiv.style.display = 'none';
        }
    }
    </script>
</body>

</html>
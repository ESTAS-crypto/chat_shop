<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
// Menggunakan prepared statement untuk keamanan
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $whatsapp_number = $conn->real_escape_string($_POST['whatsapp_number']);
    $photo_url = null;

    // Proses upload foto profil
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = 'assets/uploads/profile/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $photo_name = uniqid() . '_' . basename($_FILES['profile_photo']['name']);
        $photo_path = $upload_dir . $photo_name;
        move_uploaded_file($_FILES['profile_photo']['tmp_name'], $photo_path);
        $photo_url = 'assets/uploads/profile/' . $photo_name;
    } else {
        // Jika tidak ada foto baru, gunakan foto yang ada
        $photo_url = $user['profile_photo'];
    }

    $stmt = $conn->prepare("UPDATE users SET username = ?, whatsapp_number = ?, profile_photo = ?, profile_complete = 1 WHERE id = ?");
    $stmt->bind_param("sssi", $username, $whatsapp_number, $photo_url, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: profile.php");
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Profil Pengguna</title>
    <link rel="stylesheet" href="css/profile.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <main>
        <div class="profile-container">
            <h2>Profil
                <?php echo htmlspecialchars($user['username']) . ($user['is_verified'] ? " <span class='verified-badge' title='Akun terverifikasi'>✓</span>" : ""); ?>
            </h2>
            <?php if ($user['profile_complete'] == 0): ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="profile-photo-upload">
                    <label for="profile_photo">Foto Profil:</label>
                    <input type="file" name="profile_photo" id="profile_photo" accept="image/*">
                </div>
                <input type="text" name="username" placeholder="Username" required
                    value="<?php echo htmlspecialchars($user['username']); ?>">
                <input type="text" name="whatsapp_number" placeholder="Nomor WhatsApp" required
                    value="<?php echo htmlspecialchars($user['whatsapp_number']); ?>">
                <button type="submit">Simpan Profil</button>
            </form>
            <?php else: ?>
            <div class="profile-info">
                <?php if ($user['profile_photo']): ?>
                <img src="<?php echo $user['profile_photo']; ?>" alt="Foto Profil" class="profile-photo">
                <?php else: ?>
                <div class="profile-photo placeholder">Tidak Ada Foto</div>
                <?php endif; ?>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Nomor WhatsApp:</strong> <?php echo htmlspecialchars($user['whatsapp_number']); ?></p>
                <a href="edit_profile.php" class="edit-profile-btn">Edit Profil</a>
            </div>
            <?php endif; ?>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>

</html>
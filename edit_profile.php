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
    $photo_url = $user['profile_photo']; // Default ke foto yang ada

    // Proses upload foto profil
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = 'assets/uploads/profile/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Batas ukuran file maksimum (2MB)
        $max_file_size = 2 * 1024 * 1024; // 2MB dalam byte
        if ($_FILES['profile_photo']['size'] > $max_file_size) {
            die("Error: Ukuran file melebihi batas 2MB.");
        }

        // Pemeriksaan dimensi gambar (maksimum 500x500 piksel)
        list($width, $height) = getimagesize($_FILES['profile_photo']['tmp_name']);
        $max_dimension = 500;
        if ($width > $max_dimension || $height > $max_dimension) {
            // Ubah ukuran gambar menggunakan library GD
            $source_image = imagecreatefromstring(file_get_contents($_FILES['profile_photo']['tmp_name']));
            $ratio = min($max_dimension / $width, $max_dimension / $height);
            $new_width = $width * $ratio;
            $new_height = $height * $ratio;
            $resized_image = imagecreatetruecolor($new_width, $new_height);
            imagecopyresampled($resized_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
            $photo_name = uniqid() . '_' . basename($_FILES['profile_photo']['name']);
            $photo_path = $upload_dir . $photo_name;
            imagejpeg($resized_image, $photo_path, 90); // Simpan gambar yang diubah ukuran dengan kualitas 90%
            imagedestroy($source_image);
            imagedestroy($resized_image);
            $photo_url = 'assets/uploads/profile/' . $photo_name;
        } else {
            // Jika dimensi gambar sudah sesuai, simpan langsung
            $photo_name = uniqid() . '_' . basename($_FILES['profile_photo']['name']);
            $photo_path = $upload_dir . $photo_name;
            move_uploaded_file($_FILES['profile_photo']['tmp_name'], $photo_path);
            $photo_url = 'assets/uploads/profile/' . $photo_name;
        }
    }

    // Perbarui data pengguna di database
    $stmt = $conn->prepare("UPDATE users SET username = ?, whatsapp_number = ?, profile_photo = ? WHERE id = ?");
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
    <title>Edit Profil</title>
    <link rel="stylesheet" href="css/profile.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <main>
        <div class="profile-container">
            <h2>Edit Profil</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="profile-photo-upload">
                    <label for="profile_photo">Foto Profil:</label>
                    <input type="file" name="profile_photo" id="profile_photo" accept="image/*">
                    <?php if ($user['profile_photo']): ?>
                    <img src="<?php echo $user['profile_photo']; ?>" alt="Foto Profil Saat Ini"
                        class="current-profile-photo">
                    <?php endif; ?>
                </div>
                <input type="text" name="username" placeholder="Username" required
                    value="<?php echo htmlspecialchars($user['username']); ?>">
                <input type="text" name="whatsapp_number" placeholder="Nomor WhatsApp" required
                    value="<?php echo htmlspecialchars($user['whatsapp_number']); ?>">
                <button type="submit">Simpan Perubahan</button>
            </form>
            <p><a href="profile.php">Kembali ke Profil</a></p>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>

</html>
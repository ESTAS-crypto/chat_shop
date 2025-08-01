<?php
session_start();
require_once 'includes/db.php';

// Pastikan zona waktu benar
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $banned_stmt = $conn->prepare("SELECT * FROM bans WHERE user_id = ? AND is_active = 1");
        $banned_stmt->bind_param("i", $user['id']);
        $banned_stmt->execute();
        $banned_result = $banned_stmt->get_result();

        if ($banned_result->num_rows > 0) {
            $banned = $banned_result->fetch_assoc();
            $ban_type = $banned['ban_type'];
            $is_banned = false;

            if ($ban_type == 'permanent') {
                $is_banned = true;
                $duration_text = 'Permanen';
            } else {
                $ban_created = new DateTime($banned['created_at']);
                $duration_minutes = (int)$banned['duration'];
                $ban_end_time = clone $ban_created;
                $ban_end_time->modify("+$duration_minutes minutes");
                $current_time = new DateTime();
                $remaining_seconds = $ban_end_time->getTimestamp() - $current_time->getTimestamp();

                if ($remaining_seconds > 0) {
                    $is_banned = true;
                } else {
                    $update_stmt = $conn->prepare("UPDATE bans SET is_active = 0 WHERE id = ?");
                    $update_stmt->bind_param("i", $banned['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    $remaining_seconds = 0;
                }
            }

            if ($is_banned) {
                $reason = htmlspecialchars($banned['reason'] ?? 'Tidak ada alasan yang diberikan');
                echo "<div style='background-color: red; color: white; padding: 10px; margin: 10px 0;'>";
                echo "Akun Anda telah dibanned. Alasan: $reason. ";
                if ($ban_type == 'permanent') {
                    echo "Durasi: Permanen";
                } else {
                    echo "Sisa Waktu: <span id='countdown'></span>";
                    echo "<script>var remainingSeconds = $remaining_seconds;</script>";
                }
                echo "</div>";
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        function updateCountdown() {
                            var countdownElement = document.getElementById('countdown');
                            if (!countdownElement || remainingSeconds <= 0) {
                                countdownElement.innerHTML = 'Ban telah selesai. Silakan coba login ulang.';
                                return;
                            }
                            var days = Math.floor(remainingSeconds / 86400);
                            var hours = Math.floor((remainingSeconds % 86400) / 3600);
                            var minutes = Math.floor((remainingSeconds % 3600) / 60);
                            var seconds = remainingSeconds % 60;
                            var countdownText = '';
                            if (days > 0) countdownText += days + ' hari ';
                            if (hours > 0) countdownText += hours + ' jam ';
                            if (minutes > 0) countdownText += minutes + ' menit ';
                            countdownText += seconds + ' detik';
                            countdownElement.innerHTML = countdownText;
                            remainingSeconds--;
                            setTimeout(updateCountdown, 1000);
                        }
                        updateCountdown();
                    });
                </script>";
                exit();
            }
        }

        // Set sesi dengan benar
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true; // Tambahan untuk pengecekan lebih ketat
        header("Location: loading.php");
        exit();
    } else {
        echo "<div style='background-color: red; color: white; padding: 10px; margin: 10px 0;'>Login gagal. Username atau password salah.</div>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Login</title>
    <link rel="stylesheet" href="css/login.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>

<body>
    <h2>Login</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <button type="submit">Login</button>
        <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
    </form>
</body>

</html>
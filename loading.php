<?php
session_start();

// Pengecekan sesi untuk memastikan pengguna sudah login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loading...</title>
    <link rel="stylesheet" href="css/loading.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <meta http-equiv="refresh" content="3;url=index.php">
</head>

<body>
    <div class="loading-container">
        <p class="loading-text">Logging in, please wait...</p>
        <div class="animation-area">
            <div class="cloud-bg">
                <div class="cloud cloud1"></div>
                <div class="cloud cloud2"></div>
            </div>
            <div class="shopping-bag">
                <div class="glow"></div>
                <div class="ripple"></div>
                <div class="ripple ripple2"></div>
                <div class="ripple ripple3"></div>
            </div>
            <div class="item item1 item-blue star"></div>
            <div class="item item2 item-dark"></div>
            <div class="item item3 item-white star"></div>
            <div class="item item4 item-blue"></div>
            <div class="item item5 item-dark star"></div>
            <div class="particles">
                <span class="particle1"></span>
                <span class="particle2"></span>
                <span class="particle3"></span>
                <span class="particle4"></span>
                <span class="particle5"></span>
                <span class="particle6"></span>
                <span class="particle7"></span>
                <span class="particle8"></span>
            </div>
        </div>
    </div>
</body>

</html>
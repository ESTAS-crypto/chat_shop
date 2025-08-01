<?php

?>

<head>
    <link rel="stylesheet" href="css/index.css">
</head>
<header>
    <h1>Marketplace Barang Bekas</h1>
    <nav>
        <a href="index.php">Home</a>
        <?php if (isset($_SESSION['user_id'])): ?>
        <a href="profile.php">Profil</a>
        <a href="sell.php">Jual Barang</a>
        <a href="logout.php">Logout</a>
        <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
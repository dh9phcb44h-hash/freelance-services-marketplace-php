<?php

// includes/header.php

// common header used across pages
$pageTitle = $pageTitle ?? "BaselHub";
$active    = $active ?? "";
$q         = $q ?? "";

// user session data
$role     = $_SESSION['user']['role'] ?? 'Guest';
$userName = $_SESSION['user']['name'] ?? 'Guest';

// cart items count for clients only
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = count($_SESSION['cart']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="page">

        <header class="header">
            <div class="header-inner">
                <!-- brand / logo -->
                <div class="brand">
                    <a href="index.php">
                        BaselHub</a>
                </div>
                <!-- search form -->
                <div class="header-search">
                    <form action="services.php" method="GET">
                        <input type="text" name="q" placeholder="Search services..." value="<?= htmlspecialchars($q) ?>">
                        <button class="btn btn-secondary" type="submit">Search</button>
                    </form>
                </div>
                <!-- right side auth / user / cart -->
                <div class="header-right">
                    <?php if ($role === 'Guest'): ?>
                        <a class="btn btn-primary" href="login.php">Login</a>
                        <a class="btn btn-secondary" href="register.php">Sign Up</a>
                    <?php else: ?>
                        <!-- logged in user card -->
                        <a class="user-card <?= ($role === 'Client') ? 'role-client' : 'role-freelancer' ?>" href="profile.php">
                            <div class="user-photo"></div>
                            <div class="user-meta">
                                <strong><?= htmlspecialchars($userName) ?></strong>
                                <span><?= htmlspecialchars($role) ?></span>
                            </div>
                        </a>
                        <!-- cart icon clients only -->
                        <?php if ($role === 'Client'): ?>
                            <a class="cart" href="cart.php" aria-label="Shopping Cart">
                                🛒
                                <?php if ($cartCount > 0): ?>
                                    <span class="cart-badge"><?= (int)$cartCount ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>

                        <a class="btn btn-secondary" href="logout.php">Logout</a>
                    <?php endif; ?>
                </div>

            </div>
        </header>
        <div class="content">
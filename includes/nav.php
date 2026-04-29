<?php

// includes/nav.php
// navigation bar component

// current user role and active page
$role   = $_SESSION['user']['role'] ?? 'Guest';
$active = $active ?? '';
?>
<nav class="nav">

    <?php if ($role === 'Guest'): ?>
        <!-- guest navigation -->
        <a class="<?= ($active === 'home') ? 'active' : '' ?>" href="index.php">Home</a>
        <a class="<?= ($active === 'services') ? 'active' : '' ?>" href="services.php">Browse Services</a>
        <a class="<?= ($active === 'login') ? 'active' : '' ?>" href="login.php">Login</a>
        <a class="<?= ($active === 'register') ? 'active' : '' ?>" href="register.php">Sign Up</a>

    <?php elseif ($role === 'Client'): ?>
        <!-- client navigation -->
        <a class="<?= ($active === 'home') ? 'active' : '' ?>" href="index.php">Home</a>
        <a class="<?= ($active === 'services') ? 'active' : '' ?>" href="services.php">Browse Services</a>
        <a class="<?= ($active === 'cart') ? 'active' : '' ?>" href="cart.php">Shopping Cart</a>
        <a class="<?= ($active === 'orders') ? 'active' : '' ?>" href="my_orders.php">My Orders</a>
        <a class="<?= ($active === 'profile') ? 'active' : '' ?>" href="profile.php">My Profile</a>
        <a href="logout.php">Logout</a>

    <?php else:  ?>
        <!-- freelancer navigation -->
        <a class="<?= ($active === 'home') ? 'active' : '' ?>" href="index.php">Home</a>
        <a class="<?= ($active === 'services') ? 'active' : '' ?>" href="services.php">Browse Services</a>
        <a class="<?= ($active === 'create_service') ? 'active' : '' ?>" href="create_service.php">Create Service</a>
        <a class="<?= ($active === 'my_services') ? 'active' : '' ?>" href="my_services.php">My Services</a>
        <a class="<?= ($active === 'orders') ? 'active' : '' ?>" href="my_orders.php">My Orders</a>
        <a class="<?= ($active === 'profile') ? 'active' : '' ?>" href="profile.php">My Profile</a>
        <a href="logout.php">Logout</a>
    <?php endif; ?>

</nav>
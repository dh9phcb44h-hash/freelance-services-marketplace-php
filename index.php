<?php

// home page after login

// initialize session and database connection
require_once "includes/init.php";

// must be logged in
// ensure user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Page settings and active navigation state
$pageTitle = "Home | BaselHub";
$active = "home";

// get logged in user info
$userName = $_SESSION['user']['name'] ?? 'User';
$role     = $_SESSION['user']['role'] ?? '';

// cart count clients only
$cartCount = 0;
// only for clients
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = count($_SESSION['cart']);
}

// include navigation bar and header
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- home page main content -->
<main class="main">
    <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
            <h2 style="margin:0;">Welcome</h2>
            <p style="margin:6px 0 0 0;">
                Hi <b><?= htmlspecialchars($userName) ?></b> (<?= htmlspecialchars($role) ?>)
            </p>
        </div>
        <!-- quick service search form -->
        <form action="services.php" method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <input type="text" name="q" placeholder="Search services..." />
            <button class="btn btn-secondary" type="submit">Search</button>
            <!-- cart link for clients -->
            <?php if ($role === 'Client'): ?>
                <a class="btn btn-secondary" href="cart.php">
                    Cart<?= $cartCount > 0 ? " ({$cartCount})" : "" ?>
                </a>
            <?php endif; ?>
        </form>
    </div>
    <!-- role based message -->
    <div class="card">
        <?php if ($role === 'Client'): ?>
            <p>You can browse services, add to cart, and place orders.</p>
        <?php elseif ($role === 'Freelancer'): ?>
            <p>You can manage your services and handle orders.</p>
        <?php else: ?>
            <p>Role not recognized.</p>
        <?php endif; ?>
    </div>
</main>

<?php
// Include common footer
require_once "includes/footer.php"; ?>
<?php

// login page ui

// initialize session and database connection
require_once "includes/init.php";

// redirect logged in users to home page
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

// page settings and active navigation state
$active = 'login';
$pageTitle = "Login | BaselHub";

// optional search query parameter
$q = trim($_GET['q'] ?? '');

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- login page main content -->
<main class="main">
    <h2>Login</h2>
    <!-- display login error message -->
    <?php if (isset($_GET['error'])): ?>
        <div class="msg error"><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>
    <!-- display registration success message -->
    <?php if (isset($_SESSION['register_success'])): ?>
        <div class="msg success"><?= htmlspecialchars($_SESSION['register_success']) ?></div>
        <?php unset($_SESSION['register_success']); ?>
    <?php endif; ?>

    <div class="card">
        <!-- login form -->
        <form action="login_process.php" method="POST">
            <div class="form-row">
                <label for="email">Email *</label>
                <input id="email" type="email" name="email" required>
            </div>
            <!-- password input field -->
            <div class="form-row">
                <label for="password">Password *</label>
                <input id="password" type="password" name="password" required>
            </div>
            <!-- submit login credentials -->
            <button class="btn btn-primary" type="submit">Login</button>
        </form>
    </div>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
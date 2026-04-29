<?php

// privacy policy page

// initialize session and database connection
require_once "includes/init.php";

// page title and active navigation state
$pageTitle = "Privacy Policy | BaselHub";
$active = "";

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- privacy policy main content -->
<main class="main">
    <!-- page heading -->
    <h2>Privacy Policy</h2>

    <!-- privacy policy information -->
    <div class="card">
        <!-- data collection and password security -->
        <p>
            We collect basic account information (name, email, phone, etc.) to provide our services.
            Passwords are stored securely using hashing.
        </p>
        <!-- data usage and user privacy assurance -->
        <p>
            We do not sell your personal information. Data is used only for platform functionality and improving user experience.
        </p>
    </div>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
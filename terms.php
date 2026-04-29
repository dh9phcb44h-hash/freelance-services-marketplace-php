<?php

// terms of service page

// initialize session and database connection
require_once "includes/init.php";

// page title and active navigation state
$pageTitle = "Terms of Service | BaselHub";
$active = "";

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- terms of service main content -->
<main class="main">
    <!-- page heading -->
    <h2>Terms of Service</h2>
    <!-- terms and conditions text -->
    <div class="card">
        <p>
            By using BaselHub, you agree to use the platform responsibly and not violate any applicable laws.
            Users are responsible for the content they publish and any transactions they perform.
        </p>
        <p>
            BaselHub may update these terms at any time. Continued use of the website means you accept the updated terms.
        </p>
    </div>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
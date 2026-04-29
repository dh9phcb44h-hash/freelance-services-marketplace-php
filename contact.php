<?php

// contact us page static content

// initialize session and configuration
require_once "includes/init.php";

// page settings
$pageTitle = "Contact Us | BaselHub";
$active = "";

// include navigation bar and header
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<main class="main">
    <!-- contact information card -->
    <h2>Contact Us</h2>
    <div class="card">
        <p>If you need help, reach out to us using the info below:</p>
        <ul>
            <li><strong>Email:</strong> support@baselhub.com</li>
            <li><strong>Phone:</strong> +970 59 000 0000</li>
            <li><strong>Location:</strong> Palestine</li>
        </ul>
    </div>
</main>

<?php
// Include common footer
require_once "includes/footer.php"; ?>
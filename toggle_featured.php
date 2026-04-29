<?php

// toggle_featured.php

// this script toggles the featured status of a service for a freelancer.

// include initialization file
require_once "includes/init.php";

// check if user is logged in and is a Freelancer
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// only freelancers can toggle featured status
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// get service ID from query parameter
$serviceId = (int)($_GET['id'] ?? 0);
if ($serviceId <= 0) {
    header("Location: my_services.php");
    exit;
}

// fetch current featured status
$freelancerId = (int)$_SESSION['user']['user_id'];

// prepare and execute the select statement
$stmt = $pdo->prepare("SELECT featured_status FROM services WHERE service_id=? AND freelancer_id=? LIMIT 1");
$stmt->execute([$serviceId, $freelancerId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

// if service not found or does not belong to the freelancer, redirect
if (!$row) {
    header("Location: my_services.php");
    exit;
}

// toggle the featured status
$newVal = ($row['featured_status'] === 'Yes') ? 'No' : 'Yes';

// update the featured status in the database
$upd = $pdo->prepare("UPDATE services SET featured_status=? WHERE service_id=? AND freelancer_id=?");
$upd->execute([$newVal, $serviceId, $freelancerId]);

// redirect back to the freelancers services page
header("Location: my_services.php");
exit;

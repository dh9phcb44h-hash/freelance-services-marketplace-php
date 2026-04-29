<?php

// toggles service active or inactive status

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in and is a Freelancer
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// allow freelancers only
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// get freelancer and service ids
$freelancerId = (string)$_SESSION['user']['user_id'];
$serviceId = (string)($_GET['id'] ?? '');

// validate service id format
if ($serviceId === '' || !preg_match('/^\d{10}$/', $serviceId)) {
    header("Location: my_services.php");
    exit;
}

// fetch current service status
$stmt = $pdo->prepare("
  SELECT status
  FROM services
  WHERE service_id = :sid AND freelancer_id = :fid
  LIMIT 1
");

// execute and fetch
$stmt->execute([':sid' => $serviceId, ':fid' => $freelancerId]);
$row = $stmt->fetch();

// if service not found redirect
if (!$row) {
    header("Location: my_services.php");
    exit;
}

// toggle service status
$newStatus = ($row['status'] === 'Active') ? 'Inactive' : 'Active';

// update service status in database
$upd = $pdo->prepare("
  UPDATE services
  SET status = :st
  WHERE service_id = :sid AND freelancer_id = :fid
");

// execute update
$upd->execute([':st' => $newStatus, ':sid' => $serviceId, ':fid' => $freelancerId]);

// redirect back to my services page
header("Location: my_services.php");
exit;

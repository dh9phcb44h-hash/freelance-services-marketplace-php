<?php

// toggle service status Active / Inactive for freelancer services

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// restrict access to freelancers only
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// get freelancer ID from session and service ID from request
$freelancerId = (string)($_SESSION['user']['user_id'] ?? '');
$serviceId    = (string)($_GET['id'] ?? '');

// validate service ID format 10digit number
if (!preg_match('/^\d{10}$/', $serviceId)) {
    header("Location: my_services.php");
    exit;
}

// fetch current service status ownership check
$stmt = $pdo->prepare("
  SELECT status
  FROM services
  WHERE service_id = :sid AND freelancer_id = :fid
  LIMIT 1
");
$stmt->execute([':sid' => $serviceId, ':fid' => $freelancerId]);
$row = $stmt->fetch();

// redirect if service not found or not owned by freelancer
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
$upd->execute([':st' => $newStatus, ':sid' => $serviceId, ':fid' => $freelancerId]);

// redirect back to services list
header("Location: my_services.php");
exit;

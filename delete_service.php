<?php

// soft delete service set status to Inactive  Freelancer only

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
$fid = (string)($_SESSION['user']['user_id'] ?? '');
$sid = (string)($_GET['id'] ?? '');

// validate service ID
if ($sid === '' || !preg_match('/^\d+$/', $sid)) {
    header("Location: my_services.php");
    exit;
}

// soft delete: mark service as Inactive instead of deleting

// update service status to Inactive
$stmt = $pdo->prepare("
  UPDATE services
  SET status = 'Inactive'
  WHERE service_id = :sid AND freelancer_id = :fid
  LIMIT 1
");
$stmt->execute([':sid' => $sid, ':fid' => $fid]);

// redirect back to freelancer services list
header("Location: my_services.php");
exit;

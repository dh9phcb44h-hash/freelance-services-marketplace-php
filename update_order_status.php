<?php

// updates order status by freelancer

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in and is a freelancer
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit;
}

// allow freelancers only
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
  header("Location: index.php");
  exit;
}

// allow post requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: my_orders.php");
  exit;
}

// get order id and new status from form

// validate order id format
$orderId      = (string)($_POST['order_id'] ?? '');
$newStatus    = (string)($_POST['status'] ?? '');
$freelancerId = (string)($_SESSION['user']['user_id'] ?? '');

// define allowed statuses
if ($orderId === '' || !preg_match('/^\d{10}$/', $orderId)) {
  header("Location: my_orders.php");
  exit;
}

// validate new status
$allowed = ['Pending', 'In Progress', 'Completed'];
if (!in_array($newStatus, $allowed, true)) {
  header("Location: my_orders.php");
  exit;
}

// fetch current order status
$stmt = $pdo->prepare("
    SELECT status
    FROM orders
    WHERE order_id = :oid AND freelancer_id = :fid
    LIMIT 1
");

// execute and fetch
$stmt->execute([':oid' => $orderId, ':fid' => $freelancerId]);
$row = $stmt->fetch();

// order not found or not assigned to this freelancer
if (!$row) {
  header("Location: my_orders.php");
  exit;
}

// get current status
$current = (string)($row['status'] ?? '');

// define allowed status transitions
$transitions = [
  'Pending'            => ['Pending', 'In Progress'],
  'In Progress'        => ['In Progress', 'Completed'],
  'Completed'          => ['Completed'],
  'Revision Requested' => ['In Progress'],
];

// update order status in database
if (!isset($transitions[$current]) || !in_array($newStatus, $transitions[$current], true)) {
  header("Location: my_orders.php");
  exit;
}

// prepare update statement
if ($newStatus === 'Completed') {
  $upd = $pdo->prepare("
        UPDATE orders
        SET status = :st, completion_date = NOW()
        WHERE order_id = :oid AND freelancer_id = :fid
    ");
  // set completion date if marking as completed
} else {
  $upd = $pdo->prepare("
        UPDATE orders
        SET status = :st
        WHERE order_id = :oid AND freelancer_id = :fid
    ");
}

// execute updates
$upd->execute([':st' => $newStatus, ':oid' => $orderId, ':fid' => $freelancerId]);

// redirect back to orders page
header("Location: my_orders.php");
exit;

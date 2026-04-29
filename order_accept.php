<?php

// accept order request freelancer only

// initialize session and database connection
require_once "includes/init.php";


// ensure user is logged in and is a freelancer
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit;
}

// restrict access to freelancers only
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
  header("Location: index.php");
  exit;
}

// allow access only via post request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: my_orders.php");
  exit;
}

// get order id from request and freelancer id from session
$orderId      = (string)($_POST['order_id'] ?? '');
$freelancerId = (string)($_SESSION['user']['user_id'] ?? '');

// validate order id format
if ($orderId === '' || !preg_match('/^\d{10}$/', $orderId)) {
  header("Location: my_orders.php");
  exit;
}

// ensure order belongs to freelancer and fetch current status
$chk = $pdo->prepare("
  SELECT status
  FROM orders
  WHERE order_id = :oid AND freelancer_id = :fid
  LIMIT 1
");
$chk->execute([':oid' => $orderId, ':fid' => $freelancerId]);
$row = $chk->fetch();

// redirect if order not found or not owned by freelancer
if (!$row) {
  header("Location: my_orders.php");
  exit;
}

// allow accept only if order status is pending
if ((string)($row['status'] ?? '') !== 'Pending') {
  header("Location: order_details.php?id=" . urlencode($orderId));
  exit;
}

// update order status to in progress
$upd = $pdo->prepare("
  UPDATE orders
  SET status = 'In Progress'
  WHERE order_id = :oid AND freelancer_id = :fid
");
$upd->execute([':oid' => $orderId, ':fid' => $freelancerId]);

// redirect to order details page
header("Location: order_details.php?id=" . urlencode($orderId));
exit;

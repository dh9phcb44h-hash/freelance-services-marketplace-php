<?php

// deliver order request freelancer only

// initialize session and database connection
require_once "includes/init.php";
// Seller delivers order

/*
  Deliver Order
    freelancer only
    in Progress -> Completed
    saves deliverable_notes + completion_date
*/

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

// allow access only via post request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: my_orders.php");
    exit;
}

// get order id, delivery notes, and freelancer id
$orderId      = (string)($_POST['order_id'] ?? '');
$notes        = trim((string)($_POST['deliverable_notes'] ?? ''));
$freelancerId = (string)($_SESSION['user']['user_id'] ?? '');

// validate order id format
if ($orderId === '' || !preg_match('/^\d{10}$/', $orderId)) {
    header("Location: my_orders.php");
    exit;
}

// validate delivery notes content and length
if ($notes === '' || mb_strlen($notes) > 2000) {
    header("Location: order_details.php?id=" . urlencode($orderId));
    exit;
}

// ensure order belongs to freelancer and is in progress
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

// allow delivery only if order status is in progress
if ((string)($row['status'] ?? '') !== 'In Progress') {
    header("Location: order_details.php?id=" . urlencode($orderId));
    exit;
}

// update order as completed and save delivery notes
$upd = $pdo->prepare("
  UPDATE orders
  SET deliverable_notes = :notes,
      status = 'Completed',
      completion_date = NOW()
  WHERE order_id = :oid AND freelancer_id = :fid
");
$upd->execute([
    ':notes' => $notes,
    ':oid'   => $orderId,
    ':fid'   => $freelancerId
]);

// redirect back to order details page
header("Location: order_details.php?id=" . urlencode($orderId));
exit;

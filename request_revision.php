<?php

// handles revision request from client

// initialize session and database connection
require_once "includes/init.php";


/*
  Request Revision
    client only
    creates revision request
    moves order status to Revision Requested only if order is Completed
    prevents duplicate pending revision requests
*/

// ensure user is logged in and is a client
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit;
}

// allow clients only to request revisions
if (($_SESSION['user']['role'] ?? '') !== 'Client') {
  header("Location: index.php");
  exit;
}

// allow post requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: my_orders.php");
  exit;
}

// get revision request data from form
$orderId   = (string)($_POST['order_id'] ?? '');
$notes     = trim((string)($_POST['revision_notes'] ?? ''));
$clientId  = (string)($_SESSION['user']['user_id'] ?? '');

// validate order id format and notes length
if ($orderId === '' || !preg_match('/^\d{10}$/', $orderId)) {
  header("Location: my_orders.php");
  exit;
}
if ($notes === '' || mb_strlen($notes) > 1000) {
  header("Location: order_details.php?id=" . urlencode($orderId));
  exit;
}

// verify order belongs to client and is completed
$chk = $pdo->prepare("
  SELECT status
  FROM orders
  WHERE order_id = :oid AND client_id = :cid
  LIMIT 1
");

// execute check query
$chk->execute([':oid' => $orderId, ':cid' => $clientId]);
$row = $chk->fetch();

// order not found or does not belong to client
if (!$row) {
  header("Location: my_orders.php");
  exit;
}

// only allow revision requests for completed orders
if ((string)($row['status'] ?? '') !== 'Completed') {
  header("Location: order_details.php?id=" . urlencode($orderId));
  exit;
}

// prevent duplicate pending revision requests
$dup = $pdo->prepare("
  SELECT revision_id
  FROM revision_requests
  WHERE order_id = :oid AND request_status = 'Pending'
  LIMIT 1
");

// execute duplicate check query
$dup->execute([':oid' => $orderId]);
if ($dup->fetch()) {
  header("Location: order_details.php?id=" . urlencode($orderId));
  exit;
}

// insert new revision request
$ins = $pdo->prepare("
  INSERT INTO revision_requests
    (order_id, revision_notes, request_status, request_date)
  VALUES
    (:oid, :notes, 'Pending', NOW())
");

// execute insert query
$ins->execute([':oid' => $orderId, ':notes' => $notes]);

// update order status to revision requested
$upd = $pdo->prepare("
  UPDATE orders
  SET status = 'Revision Requested'
  WHERE order_id = :oid AND client_id = :cid
");

// execute update query
$upd->execute([':oid' => $orderId, ':cid' => $clientId]);

// redirect back to order details
header("Location: order_details.php?id=" . urlencode($orderId));
exit;

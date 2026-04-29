<?php

// complete order request freelancer only

// start session to access logged in user data
session_start();

// include database connection
require_once "config/db.php.inc";

/*
  Complete Order
    only freelancer can complete
    saves delivery notes
    changes status to Completed
*/

// ensure user is logged in and is a freelancer
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// get order id and delivery notes from form
$orderId = $_POST['order_id'] ?? null;
$notes   = trim($_POST['deliverable_notes'] ?? '');

// validate required fields
if (!$orderId || $notes === '') {
    header("Location: my_orders.php");
    exit;
}

// update order status and save delivery notes
$sql = "
UPDATE orders
SET status = 'Completed',
    completion_date = NOW(),
    deliverable_notes = :notes
WHERE order_id = :oid
  AND freelancer_id = :fid
";

// execute order update query
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':notes' => $notes,
    ':oid'   => $orderId,
    ':fid'   => $_SESSION['user']['user_id']
]);

// redirect back to order details page
header("Location: order_details.php?id=$orderId");
exit;

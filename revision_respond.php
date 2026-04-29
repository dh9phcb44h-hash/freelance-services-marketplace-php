<?php

// handles freelancer response to revision request

// initialize session and database connection
require_once "includes/init.php";

/*
  Respond to Revision
    freelancer only
    only responds to Pending revision
    accept -> revision Accepted + order back to In Progress
    reject -> revision Rejected + order back to completed
*/

// ensure user is logged in and is a Freelancer
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// allow freelancers only to respond to revisions
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// allow post requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: my_orders.php");
    exit;
}

// get revision response data from form
$revisionId    = (string)($_POST['revision_id'] ?? '');
$response      = trim((string)($_POST['response'] ?? ''));
$action        = (string)($_POST['action'] ?? '');
$freelancerId  = (string)($_SESSION['user']['user_id'] ?? '');

// validate revision id format
if ($revisionId === '' || !ctype_digit($revisionId)) {
    header("Location: my_orders.php");
    exit;
}

// validate revision action and response length
if ($action !== 'accept' && $action !== 'reject') {
    header("Location: my_orders.php");
    exit;
}
if (mb_strlen($response) > 1000) {
    header("Location: my_orders.php");
    exit;
}

// determine new revision request status
$newReqStatus = ($action === 'accept') ? 'Accepted' : 'Rejected';

// fetch revision and related order and verify ownership
$rev = $pdo->prepare("
  SELECT 
    rr.order_id,
    rr.request_status,
    o.freelancer_id,
    o.status AS order_status
  FROM revision_requests rr
  JOIN orders o ON rr.order_id = o.order_id
  WHERE rr.revision_id = :rid
  LIMIT 1
");

// execute and fetch
$rev->execute([':rid' => $revisionId]);
$row = $rev->fetch();

// verify revision exists and belongs to freelancer
if (
    !$row ||
    (string)$row['freelancer_id'] !== $freelancerId
) {
    header("Location: my_orders.php");
    exit;
}

// get order id
$orderId = (string)$row['order_id'];

// revision request must be pending
if ((string)($row['request_status'] ?? '') !== 'Pending') {
    header("Location: order_details.php?id=" . urlencode($orderId));
    exit;
}

// order status must be Revision Requested
if ((string)($row['order_status'] ?? '') !== 'Revision Requested') {
    header("Location: order_details.php?id=" . urlencode($orderId));
    exit;
}

// update revision request
$updRev = $pdo->prepare("
  UPDATE revision_requests
  SET request_status = :st,
      freelancer_response = :resp,
      response_date = NOW()
  WHERE revision_id = :rid
");

// execute update
$updRev->execute([
    ':st'   => $newReqStatus,
    ':resp' => $response,
    ':rid'  => $revisionId
]);

// update order status based on revision response
if ($newReqStatus === 'Accepted') {
    $pdo->prepare("
      UPDATE orders
      SET status = 'In Progress'
      WHERE order_id = :oid AND freelancer_id = :fid
    ")->execute([':oid' => $orderId, ':fid' => $freelancerId]);
    // if accepted, order goes back to In Progress
} else {
    $pdo->prepare("
      UPDATE orders
      SET status = 'Completed'
      WHERE order_id = :oid AND freelancer_id = :fid
    ")->execute([':oid' => $orderId, ':fid' => $freelancerId]);
}
// if rejected, order is marked as Completed
// redirect back to order details
header("Location: order_details.php?id=" . urlencode($orderId));
exit;

<?php

// handle order submission client only

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in and is a client
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// restrict access to clients only
if (($_SESSION['user']['role'] ?? '') !== 'Client') {
    header("Location: index.php");
    exit;
}

// allow access only via post request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: services.php");
    exit;
}

// get order data from form
$serviceId     = trim((string)($_POST['service_id'] ?? ''));
$requirements  = trim((string)($_POST['requirements'] ?? ''));
$paymentMethod = trim((string)($_POST['payment_method'] ?? 'Credit Card'));

// allowed payment methods
$allowedPayments = ['Credit Card', 'Cash'];

// validate service id format
if ($serviceId === '' || !preg_match('/^\d{10}$/', $serviceId)) {
    header("Location: services.php");
    exit;
}

// validate order requirements
if ($requirements === '' || mb_strlen($requirements) > 1000) {
    header("Location: order.php?service_id=" . urlencode($serviceId));
    exit;
}

// validate payment method
if (!in_array($paymentMethod, $allowedPayments, true)) {
    $paymentMethod = 'Credit Card';
}

// fetch service data at time of order

$stmt = $pdo->prepare("
    SELECT service_id, title, price, delivery_time, revisions_included, freelancer_id
    FROM services
    WHERE service_id = :sid AND status = 'Active'
    LIMIT 1
");

// execute service query
$stmt->execute([':sid' => $serviceId]);
$service = $stmt->fetch();

// redirect if service not found or inactive
if (!$service) {
    header("Location: services.php");
    exit;
}

// ensure minimum delivery time
$deliveryDays = max(1, (int)$service['delivery_time']);

// generate unique order id
do {
    $orderId = (string) random_int(1000000000, 9999999999);
    $chk = $pdo->prepare("SELECT order_id FROM orders WHERE order_id = :oid LIMIT 1");
    $chk->execute([':oid' => $orderId]);
} while ($chk->fetch());

// insert new order into database
$insert = $pdo->prepare("
    INSERT INTO orders (
        order_id,
        client_id,
        freelancer_id,
        service_id,
        service_title,
        price,
        delivery_time,
        revisions_included,
        requirements,
        status,
        payment_method,
        expected_delivery,
        order_date
    ) VALUES (
        :oid,
        :client,
        :freelancer,
        :sid,
        :title,
        :price,
        :delivery,
        :revisions,
        :requirements,
        'Pending',
        :pay,
        DATE_ADD(CURDATE(), INTERVAL :delivery DAY),
        NOW()
    )
");

// execute order insert
$insert->execute([
    ':oid'          => $orderId,
    ':client'       => (string)$_SESSION['user']['user_id'],
    ':freelancer'   => (string)$service['freelancer_id'],
    ':sid'          => (string)$service['service_id'],
    ':title'        => (string)$service['title'],
    ':price'        => (float)$service['price'],
    ':delivery'     => $deliveryDays,
    ':revisions'    => (int)$service['revisions_included'],
    ':requirements' => $requirements,
    ':pay'          => $paymentMethod,
]);

// redirect to order details page
header("Location: order_details.php?id=" . urlencode($orderId));
exit;

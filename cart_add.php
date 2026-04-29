<?php

// add service to cart (clients only)

require_once "includes/init.php";

// ensure user is logged in and is a client
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
if (($_SESSION['user']['role'] ?? '') !== 'Client') {
    header("Location: index.php");
    exit;
}

// allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: services.php");
    exit;
}

// validate service id
$serviceId = trim((string)($_POST['service_id'] ?? ''));
if ($serviceId === '' || !preg_match('/^\d{10}$/', $serviceId)) {
    header("Location: services.php");
    exit;
}

// fetch active service details
$stmt = $pdo->prepare("
  SELECT service_id, title, price
  FROM services
  WHERE service_id = :sid AND status = 'Active'
  LIMIT 1
");
$stmt->execute([':sid' => $serviceId]);
$service = $stmt->fetch();

// redirect if service not found or inactive
if (!$service) {
    header("Location: services.php");
    exit;
}

// initialize cart
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// prevent duplicates
$exists = false;
foreach ($_SESSION['cart'] as $item) {
    if ((string)($item['service_id'] ?? '') === (string)$service['service_id']) {
        $exists = true;
        break;
    }
}

if (!$exists) {
    $_SESSION['cart'][] = [
        'service_id' => $service['service_id'],
        'title' => $service['title'],
        'price' => $service['price']
    ];
}

// go to cart
header("Location: cart.php");
exit;


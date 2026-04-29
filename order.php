<?php

// create new order page client only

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

// page settings and active navigation state
$pageTitle = "Place Order | BaselHub";
$active = "orders";

// get service id from request and validate 
$serviceId = trim($_GET['service_id'] ?? '');

// validate service id format
if ($serviceId === '' || !preg_match('/^\d{10}$/', $serviceId)) {
    header("Location: services.php");
    exit;
}

// fetch active service details and freelancer info
$stmt = $pdo->prepare("
  SELECT s.service_id, s.title, s.price, s.delivery_time, s.revisions_included, s.freelancer_id,
         u.first_name, u.last_name
  FROM services s
  JOIN users u ON s.freelancer_id = u.user_id
  WHERE s.service_id = :sid AND s.status = 'Active'
  LIMIT 1
");
$stmt->execute([':sid' => $serviceId]);
$service = $stmt->fetch();

// redirect if service not found or inactive
if (!$service) {
    header("Location: services.php");
    exit;
}

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- confirm order page main content -->
<main class="main">
    <h2>Confirm Order</h2>

    <!-- display service and freelancer details -->
    <div class="card">
        <p><b>Service:</b> <?= htmlspecialchars($service['title']) ?></p>
        <p><b>Freelancer:</b> <?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?></p>
        <p><b>Price:</b> $<?= number_format((float)$service['price'], 2) ?></p>
        <p><b>Delivery:</b> <?= (int)$service['delivery_time'] ?> days</p>
        <p><b>Revisions:</b> <?= (int)$service['revisions_included'] ?></p>
    </div>
    <!-- order form -->
    <div class="card">
        <!-- order confirmation form -->
        <form method="POST" action="order_process.php">
            <!-- hidden service id -->
            <input type="hidden" name="service_id" value="<?= htmlspecialchars($service['service_id']) ?>">

            <!-- select payment method -->
            <div class="form-row">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method" required>
                    <option value="Credit Card">Credit Card</option>
                    <option value="Cash">Cash</option>
                </select>
            </div>

            <div class="form-row">
                <label for="requirements">Project Requirements</label>
                <!-- client project requirements -->
                <textarea id="requirements" name="requirements" maxlength="1000" required></textarea>
            </div>

            <!-- submit order -->
            <button class="btn btn-primary" type="submit">Confirm Order</button>
            <!-- back to service details -->
            <a class="btn btn-secondary" href="service.php?id=<?= htmlspecialchars($service['service_id']) ?>">Back</a>
        </form>
    </div>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
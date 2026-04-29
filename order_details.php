<?php

// display order details page

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// page settings and active navigation state
$pageTitle = "Order Details | BaselHub";
$active = "orders";

// get current user id and role
$userId = (string)($_SESSION['user']['user_id'] ?? '');
$role   = (string)($_SESSION['user']['role'] ?? '');

// get order id from request
$orderId = (string)($_GET['id'] ?? '');
// validate order id format
if ($orderId === '' || !preg_match('/^\d{10}$/', $orderId)) {
    header("Location: my_orders.php");
    exit;
}

// fetch order details with client and freelancer info
$sql = "
SELECT
    o.order_id,
    o.service_title,
    o.price,
    o.status,
    o.order_date,
    o.expected_delivery,
    o.completion_date,
    o.requirements,
    o.deliverable_notes,
    o.client_id,
    o.freelancer_id,

    c.first_name AS client_first,
    c.last_name  AS client_last,

    f.first_name AS freelancer_first,
    f.last_name  AS freelancer_last
FROM orders o
JOIN users c ON o.client_id = c.user_id
JOIN users f ON o.freelancer_id = f.user_id
WHERE o.order_id = :oid
LIMIT 1
";

// execute order query
$stmt = $pdo->prepare($sql);
$stmt->execute([':oid' => $orderId]);
$order = $stmt->fetch();

// redirect if order not found
if (!$order) {
    header("Location: my_orders.php");
    exit;
}

// ensure user is client or freelancer of this order
$isClientOwner     = ($role === 'Client'     && (string)$order['client_id'] === $userId);
$isFreelancerOwner = ($role === 'Freelancer' && (string)$order['freelancer_id'] === $userId);

// redirect if not owner
if (!$isClientOwner && !$isFreelancerOwner) {
    header("Location: my_orders.php");
    exit;
}

// ensure user is client or freelancer of this order
$revision = null;
try {
    $revStmt = $pdo->prepare("
        SELECT *
        FROM revision_requests
        WHERE order_id = :oid
        ORDER BY request_date DESC
        LIMIT 1
    ");
    $revStmt->execute([':oid' => $orderId]);
    $revision = $revStmt->fetch();
} catch (Throwable $e) {
    // If table doesn't exist, ignore.
    $revision = null;
}

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- order details main content -->
<main class="main">
    <h2>Order Details</h2>
    <!-- order information section -->
    <div class="card">

        <!-- order basic info -->
        <p><b>Order ID:</b> <?= htmlspecialchars($order['order_id']) ?></p>
        <p><b>Service:</b> <?= htmlspecialchars($order['service_title']) ?></p>
        <p><b>Status:</b> <?= htmlspecialchars($order['status']) ?></p>
        <p><b>Price:</b> $<?= number_format((float)$order['price'], 2) ?></p>
        <p><b>Order Date:</b> <?= htmlspecialchars(date('M d, Y', strtotime($order['order_date']))) ?></p>
        <!-- conditional dates -->
        <?php if (!empty($order['expected_delivery'])): ?>
            <p><b>Expected Delivery:</b> <?= htmlspecialchars(date('M d, Y', strtotime($order['expected_delivery']))) ?></p>
        <?php endif; ?>
        <!-- completion date -->
        <?php if (!empty($order['completion_date'])): ?>
            <p><b>Completed At:</b> <?= htmlspecialchars(date('M d, Y', strtotime($order['completion_date']))) ?></p>
        <?php endif; ?>
    </div>
    <!-- client requirements section -->
    <div class="card">
        <h3>Client Requirements</h3>
        <?php if (!empty($order['requirements'])): ?>
            <p><?= nl2br(htmlspecialchars($order['requirements'])) ?></p>
            <!-- no requirements provided -->
        <?php else: ?>
            <div class="msg error">No requirements provided.</div>
        <?php endif; ?>
    </div>
    <!-- deliverable notes section -->
    <?php if (!empty($order['deliverable_notes'])): ?>
        <div class="card">
            <h3>Delivery Notes</h3>
            <p><?= nl2br(htmlspecialchars($order['deliverable_notes'])) ?></p>
        </div>
    <?php endif; ?>
    <!-- participants section -->
    <div class="card">
        <h3>Participants</h3>
        <p><b>Client:</b> <?= htmlspecialchars($order['client_first'] . ' ' . $order['client_last']) ?></p>
        <p><b>Freelancer:</b> <?= htmlspecialchars($order['freelancer_first'] . ' ' . $order['freelancer_last']) ?></p>
    </div>

    <!-- client actions -->
    <?php if ($isClientOwner && $order['status'] === 'Completed'): ?>
        <div class="card">
            <h3>Request Revision</h3>
            <form method="POST" action="request_revision.php">
                <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
                <div class="form-row">
                    <label for="revision_notes">Revision Notes</label>
                    <textarea id="revision_notes" name="revision_notes" rows="4" maxlength="1000" required></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Submit Revision</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- freelancer actions -->
    <?php if ($isFreelancerOwner): ?>
        <!-- actions based on order status -->
        <?php if ($order['status'] === 'Pending'): ?>
            <div class="card">
                <h3>Freelancer Actions</h3>
                <form method="POST" action="order_accept.php">
                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
                    <button class="btn btn-primary" type="submit">Accept Order</button>
                </form>

                <!-- update status form -->
                <div style="margin-top:10px;">
                    <form method="POST" action="update_order_status.php" style="display:flex;gap:10px;align-items:center;">
                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
                        <select name="status" required>
                            <option value="Pending" selected>Pending</option>
                            <option value="In Progress">In Progress</option>
                        </select>
                        <button class="btn btn-secondary" type="submit">Update</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <!-- deliver work section -->
        <?php if ($order['status'] === 'In Progress'): ?>
            <!-- deliver work card -->
            <div class="card">
                <!-- deliver work form -->
                <h3>Deliver Work</h3>
                <form method="POST" action="order_deliver.php">
                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
                    <div class="form-row">
                        <label for="deliverable_notes">Deliverable Notes</label>
                        <textarea id="deliverable_notes" name="deliverable_notes" rows="5" maxlength="2000" required></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit">Submit Work & Mark as Completed</button>
                </form>
                <!-- update status form -->
                <div style="margin-top:10px;">
                    <form method="POST" action="update_order_status.php" style="display:flex;gap:10px;align-items:center;">
                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
                        <select name="status" required>
                            <option value="In Progress" selected>In Progress</option>
                            <option value="Completed">Completed</option>
                        </select>
                        <button class="btn btn-secondary" type="submit">Update</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- revision handling for freelancer -->
    <?php if ($isFreelancerOwner && $revision): ?>
        <div class="card">
            <h3>Revision Request</h3>
            <p><?= nl2br(htmlspecialchars($revision['revision_notes'] ?? '')) ?></p>
            <!-- respond to revision request if pending -->
            <?php if (($revision['request_status'] ?? '') === 'Pending'): ?>
                <form method="POST" action="revision_respond.php">
                    <input type="hidden" name="revision_id" value="<?= htmlspecialchars($revision['revision_id']) ?>">
                    <div class="form-row">
                        <label for="response">Response</label>
                        <textarea id="response" name="response" rows="4" maxlength="1000"></textarea>
                    </div>
                    <div style="display:flex;gap:10px;">
                        <button class="btn btn-primary" type="submit" name="action" value="accept">Accept</button>
                        <button class="btn btn-secondary" type="submit" name="action" value="reject">Reject</button>
                    </div>
                </form>
            <?php else: ?>
                <!-- show revision status and response -->
                <p><b>Status:</b> <?= htmlspecialchars($revision['request_status'] ?? '') ?></p>
                <p><?= nl2br(htmlspecialchars($revision['freelancer_response'] ?? '')) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <!-- back to orders link -->
    <div class="card">
        <a class="btn btn-secondary" href="my_orders.php">Back to My Orders</a>
    </div>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
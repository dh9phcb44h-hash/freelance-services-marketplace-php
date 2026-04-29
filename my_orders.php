<?php

// list user orders client and freelancer

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// page settings and active navigation state
$pageTitle = "My Orders | BaselHub";
$active = "orders";

// get current user id and role
$userId = (string)$_SESSION['user']['user_id'];
$role   = $_SESSION['user']['role'] ?? 'Client';

// query orders for client buyer view
if ($role === 'Client') {
    $sql = "
        SELECT 
            o.order_id,
            o.service_title,
            o.price,
            o.status,
            o.order_date,
            u.first_name,
            u.last_name
        FROM orders o
        JOIN users u ON o.freelancer_id = u.user_id
        WHERE o.client_id = :uid
        ORDER BY o.order_date DESC
    ";
    // query orders for freelancer seller view
} else {
    $sql = "
        SELECT 
            o.order_id,
            o.service_title,
            o.price,
            o.status,
            o.order_date,
            u.first_name,
            u.last_name
        FROM orders o
        JOIN users u ON o.client_id = u.user_id
        WHERE o.freelancer_id = :uid
        ORDER BY o.order_date DESC
    ";
}

// execute orders query
$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $userId]);
$orders = $stmt->fetchAll();

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- my orders page main content -->
<main class="main">
    <h2>My Orders</h2>
    <!-- display message when no orders exist -->
    <?php if (empty($orders)): ?>
        <div class="msg error">No orders found.</div>
    <?php else: ?>
        <div class="table-wrap">
            <!-- orders table -->
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Service</th>
                        <th>Other Party</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Date</th>
                        <?php if ($role === 'Freelancer'): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>
                                <!-- link to order details page -->
                                <a href="order_details.php?id=<?= htmlspecialchars($o['order_id']) ?>">
                                    <?= htmlspecialchars($o['order_id']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($o['service_title']) ?></td>
                            <td><?= htmlspecialchars($o['first_name'] . ' ' . $o['last_name']) ?></td>
                            <td>$<?= number_format((float)$o['price'], 2) ?></td>
                            <td><?= htmlspecialchars($o['status']) ?></td>
                            <td><?= htmlspecialchars(date('M d, Y', strtotime($o['order_date']))) ?></td>
                            <!-- order status actions for freelancer -->
                            <?php if ($role === 'Freelancer'): ?>
                                <td class="actions">
                                    <!-- update order status form -->
                                    <form method="POST" action="update_order_status.php" style="display:flex; gap:8px; align-items:center;">
                                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['order_id']) ?>">

                                        <?php if ($o['status'] === 'Revision Requested'): ?>
                                            <select name="status" required>
                                                <option value="In Progress">In Progress</option>
                                            </select>
                                        <?php else: ?>
                                            <select name="status" required>
                                                <option value="Pending" <?= ($o['status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                                <option value="In Progress" <?= ($o['status'] === 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                                                <option value="Completed" <?= ($o['status'] === 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                            </select>
                                        <?php endif; ?>

                                        <button class="btn btn-secondary" type="submit">Update</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
<?php

// shopping cart page clients only
// اandles cart display, remove items, and clear cart

require_once "includes/init.php";

// allow access for clients only
$role = $_SESSION['user']['role'] ?? 'Guest';
if ($role !== 'Client') {
    header("Location: index.php");
    exit;
}

// page settings
$pageTitle = "Shopping Cart | BaselHub";
$active = "cart";

/* handle actions */

// clear entire cart
if (isset($_GET['clear'])) {
    unset($_SESSION['cart']);
    header("Location: cart.php");
    exit;
}

// remove single item from cart
if (isset($_GET['remove'])) {
    $removeId = (string)$_GET['remove'];
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], function ($item) use ($removeId) {
            return (string)($item['service_id'] ?? '') !== $removeId;
        }));
        if (count($_SESSION['cart']) === 0) unset($_SESSION['cart']);
    }
    header("Location: cart.php");
    exit;
}

// لet cart items from session
$cart = $_SESSION['cart'] ?? [];

require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- page content !-->
<main class="main">
    <h2>Shopping Cart</h2>
    <!--if cart is empty show message else show cart items-->
    <?php if (empty($cart)): ?>
        <div class="msg error">Your cart is empty.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- display cart items -->
                    <?php foreach ($cart as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['title'] ?? 'Service') ?></td>
                            <td>$<?= number_format((float)($item['price'] ?? 0), 2) ?></td>
                            <td class="actions">
                                <a class="btn btn-secondary"
                                    href="cart.php?remove=<?= urlencode((string)($item['service_id'] ?? '')) ?>">
                                    Remove
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top:12px; display:flex; gap:10px;">
            <a class="btn btn-secondary" href="cart.php?clear=1">Clear Cart</a>
            <!-- proceed to order with the first item in cart -->
            <?php $first = $cart[0] ?? null; ?>
            <?php if ($first): ?>
                <a class="btn btn-primary"
                    href="order.php?service_id=<?= urlencode((string)$first['service_id']) ?>">
                    Proceed to Order
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once "includes/footer.php"; ?>
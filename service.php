<?php

// displays single service details page

// initialize session and database connection
require_once "includes/init.php";

// page title and active navigation state
$active = 'services';
$pageTitle = "Service Details | BaselHub";

// get service id from request

// validate service id
$serviceId = (int)($_GET['id'] ?? 0);
if ($serviceId <= 0) {
    header("Location: services.php");
    exit;
}

// fetch service details with freelancer info
$stmt = $pdo->prepare("
SELECT
    s.service_id,
    s.title,
    s.category,
    s.description,
    s.price,
    s.delivery_time,
    s.revisions_included,
    s.status,
    s.featured_status,
    s.created_date,
    s.image_1,
    s.image_2,
    s.image_3,
    s.freelancer_id,
    u.first_name,
    u.last_name
FROM services s
JOIN users u ON s.freelancer_id = u.user_id
WHERE s.service_id = :sid
LIMIT 1
");
$stmt->execute([':sid' => $serviceId]);
$service = $stmt->fetch();

// redirect if service not found
if (!$service) {
    header("Location: services.php");
    exit;
}

/* access rules:
    guests can view Active only
    clients can view Active only
    freelancer owner can view (Active/Inactive)
*/

// determine access permissions based on user role
$role   = $_SESSION['user']['role'] ?? 'Guest';
$userId = $_SESSION['user']['user_id'] ?? null;

// check if current user is service owner
$isOwner = ($role === 'Freelancer' && $userId && (string)$userId === (string)$service['freelancer_id']);
if (!$isOwner && ($service['status'] ?? '') !== 'Active') {
    header("Location: services.php");
    exit;
}

// collect available service images
$images = [];
foreach (['image_1', 'image_2', 'image_3'] as $k) {
    $p = trim((string)($service[$k] ?? ''));
    if ($p !== '') $images[] = $p;
}
// use default image if no images found
if (empty($images)) $images[] = 'uploads/default.png';


// include navigation bar and header
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- service details main content -->
<main class="main">
    <h2>
        <?= htmlspecialchars($service['title']) ?>

        <?php if (($service['featured_status'] ?? 'No') === 'Yes'): ?>
            <span class="badge badge-featured">Featured</span>
        <?php endif; ?>

        <?php if (!empty($service['created_date']) && strtotime($service['created_date']) >= strtotime('-7 days')): ?>
            <span class="badge badge-new">New</span>
        <?php endif; ?>
    </h2>
    <!-- service details cards -->
    <div class="card">
        <p><b>Service ID:</b> <?= htmlspecialchars($service['service_id']) ?></p>
        <p><b>Category:</b> <?= htmlspecialchars($service['category'] ?? '-') ?></p>
        <p><b>Freelancer:</b> <?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?></p>
        <p><b>Price:</b> $<?= number_format((float)$service['price'], 2) ?></p>
        <p><b>Delivery:</b> <?= (int)$service['delivery_time'] ?> days</p>
        <p><b>Revisions Included:</b> <?= (int)$service['revisions_included'] ?></p>
        <p><b>Status:</b> <?= htmlspecialchars($service['status'] ?? '-') ?></p>
        <p><b>Created:</b> <?= htmlspecialchars($service['created_date'] ?? '-') ?></p>
    </div>
    <!-- service description card -->
    <div class="card">
        <h3>Description</h3>
        <p><?= nl2br(htmlspecialchars($service['description'] ?? '')) ?></p>
    </div>
    <!-- service images card -->
    <div class="card">
        <h3>Images</h3>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
            <?php foreach ($images as $img): ?>
                <img class="service-thumb" src="<?= htmlspecialchars($img) ?>" alt="service image">
            <?php endforeach; ?>
        </div>
    </div>
    <!-- action buttons card -->
    <div class="card">
        <?php if ($role === 'Guest'): ?>
            <div class="msg error">Please login to place an order.</div>
            <a class="btn btn-primary" href="login.php">Login</a>
            <!-- action for clients -->
        <?php elseif ($role === 'Client'): ?>
            <?php if (($service['status'] ?? '') === 'Active'): ?>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <form method="POST" action="cart_add.php">
                        <input type="hidden" name="service_id" value="<?= (int)$service['service_id'] ?>">
                        <button class="btn btn-secondary" type="submit">Add to Cart</button>
                    </form>
                    <a class="btn btn-primary" href="order.php?service_id=<?= (int)$service['service_id'] ?>">Order Now</a>
                </div>
            <?php else: ?>
                <div class="msg error">This service is not available right now.</div>
            <?php endif; ?>
            <!-- action for freelancer owners -->
        <?php elseif ($isOwner): ?>
            <a class="btn btn-secondary" href="edit_service.php?id=<?= (int)$service['service_id'] ?>">Edit Service</a>
            <a class="btn btn-secondary" href="toggle_service.php?id=<?= (int)$service['service_id'] ?>"
                onclick="return confirm('Are you sure?')">
                <?= (($service['status'] ?? '') === 'Active') ? 'Deactivate' : 'Activate' ?>
            </a>
            <!-- action for other freelancers -->
        <?php else: ?>
            <div class="msg error">You don’t have permission to order this service.</div>
        <?php endif; ?>
        <!-- back to browse button -->
        <a class="btn btn-secondary" href="services.php">Back to Browse</a>
    </div>
</main>

<?php
// include footers
require_once "includes/footer.php"; ?>

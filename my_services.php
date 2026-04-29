<?php

// list services created by the freelancer

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in and is a freelancer
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
// restrict access to freelancers only
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// page settongs and active navigation state
$active = 'my_services';
$pageTitle = "My Services | BaselHub";

// get freelancer user id from session
$userId = (string)($_SESSION['user']['user_id'] ?? '');

// execute services query
$sql = "
SELECT 
  service_id,
  title,
  category,
  price,
  status,
  featured_status,
  created_date,
  image_1
FROM services
WHERE freelancer_id = :fid
ORDER BY created_date DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':fid' => $userId]);
$services = $stmt->fetchAll();

//counters
$total = count($services);
$activeCount = 0;
$inactiveCount = 0;
$featuredCount = 0;

// calculate counts
foreach ($services as $row) {
    if (($row['status'] ?? '') === 'Active') $activeCount++;
    else $inactiveCount++;

    if (($row['featured_status'] ?? 'No') === 'Yes') $featuredCount++;
}

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- my services page main content -->
<main class="main">

    <!-- page title and create service button -->
    <div class="page-title-row">
        <h2 style="margin:0;">My Services</h2>
        <a class="btn btn-primary" href="create_service.php">Create New Service</a>
    </div>
    <!-- message when no services are found -->
    <?php if (empty($services)): ?>
        <div class="msg error">You have not created any services yet.</div>
        <a class="btn btn-secondary" href="create_service.php">Create Your First Service</a>

    <?php else: ?>
        <!-- services statistics summary -->
        <div class="card stats-card">
            <p><b>Total:</b> <?= (int)$total ?></p>
            <p><b>Active:</b> <?= (int)$activeCount ?> | <b>Inactive:</b> <?= (int)$inactiveCount ?></p>
            <p><b>Featured:</b> <?= (int)$featuredCount ?></p>
        </div>

        <div class="table-wrap">
            <!-- services list table -->
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Service ID</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Featured</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    // prepare service row data
                    foreach ($services as $s): ?>
                        <?php
                        $sid = (string)($s['service_id'] ?? '');
                        $img = trim((string)($s['image_1'] ?? ''));
                        if ($img === '') $img = 'uploads/default.png';
                        $isFeatured = (($s['featured_status'] ?? 'No') === 'Yes');
                        ?>
                        <tr>
                            <td>
                                <!-- service thumbnail image -->
                                <img class="service-thumb"
                                    src="<?= htmlspecialchars($img) ?>"
                                    alt="service">
                            </td>

                            <td>
                                <a href="service.php?id=<?= urlencode($sid) ?>">
                                    <?= htmlspecialchars($sid) ?>
                                </a>
                            </td>

                            <td><?= htmlspecialchars((string)$s['title']) ?></td>
                            <td><?= htmlspecialchars((string)$s['category']) ?></td>
                            <td>$<?= number_format((float)$s['price'], 2) ?></td>
                            <td><?= htmlspecialchars((string)$s['status']) ?></td>
                            <td><?= $isFeatured ? '⭐' : '-' ?></td>
                            <td><?= htmlspecialchars((string)$s['created_date']) ?></td>
                            <!-- service management actions -->
                            <td class="actions">
                                <!-- activate or deactivate service -->
                                <a class="btn btn-secondary" href="service.php?id=<?= urlencode($sid) ?>">View</a>
                                <a class="btn btn-secondary" href="edit_service.php?id=<?= urlencode($sid) ?>">Edit</a>
                                <a class="btn btn-secondary"
                                    href="toggle_service.php?id=<?= urlencode($sid) ?>"
                                    onclick="return confirm('Are you sure?')">
                                    <?= ((string)$s['status'] === 'Active') ? 'Deactivate' : 'Activate' ?>
                                </a>
                                <!-- feature or unfeature service -->
                                <a class="btn btn-secondary btn-sm"
                                    href="toggle_featured.php?id=<?= (int)$s['service_id'] ?>"
                                    onclick="return confirm('Toggle featured for this service?')">
                                    <?= ($s['featured_status'] === 'Yes') ? 'Unfeature' : 'Feature' ?>
                                </a>
                                <!-- soft delete service -->
                                <a class="btn btn-danger"
                                    href="delete_service.php?id=<?= urlencode($sid) ?>"
                                    onclick="return confirm('Delete this service? (It will be hidden)')">
                                    Delete
                                </a>
                            </td>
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
<?php

// displays all available services page

// initialize session and database connection
require_once "includes/init.php";

// page title and active navigation state
$active    = 'services';
$pageTitle = "Browse Services | BaselHub";

// read filter parameters from request
$q        = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$sort     = (string)($_GET['sort'] ?? 'newest');

// fetch available categories for filter dropdown
$catStmt = $pdo->prepare("
  SELECT DISTINCT category
  FROM services
  WHERE status = :st AND category IS NOT NULL AND category <> ''
  ORDER BY category ASC
");
$catStmt->execute([':st' => 'Active']);
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// pagination
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9; // 3 columns * 3 rows
$offset  = ($page - 1) * $perPage;

// build base query for active services
$sql = "
SELECT
  s.service_id,
  s.title,
  s.category,
  s.description,
  s.price,
  s.delivery_time,
  s.created_date,
  s.featured_status,
  COALESCE(s.image_1,'') AS image_1,
  COALESCE(u.first_name, 'Unknown') AS first_name,
  COALESCE(u.last_name, '') AS last_name
FROM services s
LEFT JOIN users u ON s.freelancer_id = u.user_id
WHERE s.status = 'Active'
";

// parameters for prepared statement
$params = [];

// apply search filter if provided
if ($q !== '') {
    $sql .= " AND (s.title LIKE :q OR s.description LIKE :q) ";
    $params[':q'] = "%$q%";
}

// apply category filter if selected
if ($category !== '') {
    $sql .= " AND s.category = :cat ";
    $params[':cat'] = $category;
}

// fetch total rows for pagination
$countSql = "
SELECT COUNT(*)
FROM services s
WHERE s.status = 'Active'
";

// apply same filters to count query
if ($q !== '') {
    $countSql .= " AND (s.title LIKE :q OR s.description LIKE :q) ";
}

//  apply category filter if selected
if ($category !== '') {
    $countSql .= " AND s.category = :cat ";
}

// prepare and execute count query
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRows / $perPage);

// adjust page if out of bounds
if ($totalPages > 0) $page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// apply sorting based on selected option
$allowedSort = [
    'newest'       => "s.created_date DESC",
    'price_asc'    => "s.price ASC",
    'price_desc'   => "s.price DESC",
    'delivery_asc' => "s.delivery_time ASC",
];

// default to 'newest if invalid sort option
$orderBy = $allowedSort[$sort] ?? $allowedSort['newest'];

// finalize SQL with order and pagination
$sql .= " ORDER BY $orderBy LIMIT :limit OFFSET :offset ";

// prepare and execute final query
$stmt = $pdo->prepare($sql);

// bind filters
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}

// bind pagination
$stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);

// execute and fetch services
$stmt->execute();
$services = $stmt->fetchAll();

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- services listing main content -->
<main class="main">
    <h2>Available Services</h2>

    <!-- services page heading -->
    <div class="card filter-bar">
        <form class="filter-form" action="services.php" method="GET">
            <!-- Filter: Search, Category, Sort, Apply & Reset buttons -->
            <div class="filter-item">
                <label for="q">Search</label>
                <input id="q" type="text" name="q" placeholder="Title or description..."
                    value="<?= htmlspecialchars($q) ?>">
            </div>
            <!-- Filter: Category -->
            <div class="filter-item">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All Categories</option>
                    <!-- Dynamically populate categories -->
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars((string)$cat) ?>" <?= ($category === $cat) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Filter: Sort -->
            <div class="filter-item">
                <label for="sort">Sort</label>
                <select id="sort" name="sort">
                    <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest</option>
                    <option value="price_asc" <?= ($sort === 'price_asc') ? 'selected' : '' ?>>Price (Low → High)</option>
                    <option value="price_desc" <?= ($sort === 'price_desc') ? 'selected' : '' ?>>Price (High → Low)</option>
                    <option value="delivery_asc" <?= ($sort === 'delivery_asc') ? 'selected' : '' ?>>Delivery (Fastest)</option>
                </select>
            </div>
            <!-- Filter: Apply & Reset buttons -->
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Apply</button>
                <a class="btn btn-secondary" href="services.php">Reset</a>
            </div>

        </form>
    </div>
    <!-- services listing -->
    <?php if (empty($services)): ?>
        <div class="msg error">No services available with these filters.</div>
    <?php else: ?>
        <!-- services grid -->
        <div class="services-grid">
            <?php foreach ($services as $service): ?>
                <?php
                $sid = (string)($service['service_id'] ?? '');
                $img = trim((string)($service['image_1'] ?? ''));

                // fallback if empty OR file not found (path is relative to this script)
                if ($img === '' || !file_exists($img)) {
                    $img = 'uploads/default.png';
                }

                $classes = ['service-card'];

                // featured
                if (($service['featured_status'] ?? 'No') === 'Yes') {
                    $classes[] = 'service-card-featured';
                }

                // the last 7 days
                $created = strtotime((string)($service['created_date'] ?? ''));
                if ($created && $created >= strtotime('-7 days')) {
                    $classes[] = 'service-card-new';
                }

                // top rated  
                if ((float)($service['price'] ?? 0) >= 100) {
                    $classes[] = 'service-card-top-rated';
                }

                $cardClass = implode(' ', $classes);
                $sid = (int)$sid;
                ?>

                <a class="<?= htmlspecialchars($cardClass) ?>" href="service.php?id=<?= $sid ?>">

                    <?php if (($service['featured_status'] ?? 'No') === 'Yes'): ?>
                        <span class="badge badge-featured badge-on-card">Featured</span>
                    <?php endif; ?>

                    <?php if (!empty($service['created_date']) && strtotime($service['created_date']) >= strtotime('-7 days')): ?>
                        <span class="badge badge-new badge-on-card badge-on-card-2">New</span>
                    <?php endif; ?>

                    <?php if ((float)($service['price'] ?? 0) >= 100): ?>
                        <span class="badge badge-top-rated badge-on-card badge-on-card-3">Top Rated</span>
                    <?php endif; ?>

                    <div class="service-card-image">
                        <img src="<?= htmlspecialchars($img) ?>" alt="Service Image">
                    </div>

                    <!-- service card body -->
                    <div class="service-card-body">
                        <div class="service-card-title">
                            <?= htmlspecialchars((string)$service['title']) ?>
                        </div>
                        <!-- service card freelancer info -->
                        <div class="service-card-freelancer">
                            <span class="mini-avatar"></span>
                            <span><?= htmlspecialchars((string)$service['first_name'] . ' ' . (string)$service['last_name']) ?></span>
                        </div>
                        <!-- service card category -->
                        <div class="service-card-category">
                            <?= htmlspecialchars((string)$service['category']) ?>
                        </div>
                        <!-- service card price and delivery time -->
                        <div class="service-card-meta">
                            <div class="service-card-price">
                                Starting at $<?= number_format((float)$service['price'], 2) ?>
                            </div>
                            <!-- service card delivery time -->
                            <div class="service-card-delivery">
                                <?= (int)$service['delivery_time'] ?> days delivery
                            </div>
                        </div>
                        <!-- service card description -->
                        <div class="service-card-desc">
                            <?= htmlspecialchars(mb_strimwidth((string)$service['description'], 0, 120, '...')) ?>
                        </div>
                    </div>

                </a>
            <?php endforeach; ?>
        </div>
        <!-- pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <!-- build base link with current filters -->
                <?php
                $base = [
                    'q' => $q,
                    'category' => $category,
                    'sort' => $sort
                ];
                // generate page links
                for ($p = 1; $p <= $totalPages; $p++):
                    $base['page'] = $p;
                    $link = 'services.php?' . http_build_query($base);
                ?>
                    <!-- individual page link -->
                    <a class="<?= ($p === $page) ? 'active' : '' ?>" href="<?= htmlspecialchars($link) ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
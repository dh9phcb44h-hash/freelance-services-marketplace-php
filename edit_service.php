<?php

// edit existing service data Freelancer only

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// restrict access to freelancers only
if (($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// page metadata and active navigation state
$active = 'my_services';
$pageTitle = "Edit Service | BaselHub";

// get freelancer ID from session and service ID from request
$freelancerId = (string)($_SESSION['user']['user_id'] ?? '');
$serviceId = (string)($_GET['id'] ?? '');

// validate service ID format
if ($serviceId === '' || !preg_match('/^\d{10}$/', $serviceId)) {
    header("Location: my_services.php");
    exit;
}

// fetch service data and verify ownership
$stmt = $pdo->prepare("
  SELECT *
  FROM services
  WHERE service_id = :sid AND freelancer_id = :fid
  LIMIT 1
");
$stmt->execute([':sid' => $serviceId, ':fid' => $freelancerId]);
$service = $stmt->fetch();

// redirect if service not found or not owned by freelancer
if (!$service) {
    header("Location: my_services.php");
    exit;
}

// collect validation and upload errors
$errors = [];

// helper function to validate and upload a single image
function upload_image(string $field, array &$errors): ?string
// max 2MB
{
    // no file uploaded
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // no new image
    }
    // get uploaded file info
    $f = $_FILES[$field];
    // check for upload errors
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Image upload failed.";
        return null;
    }
    // validate file size
    // max 2MB
    if ($f['size'] > 2 * 1024 * 1024) {
        $errors[] = "Image too large (max 2MB).";
        return null;
    }
    // validate file type
    $tmp = $f['tmp_name'];

    // getimagesize returns false if not a valid image
    $info = @getimagesize($tmp);
    if ($info === false) {
        $errors[] = "File is not a valid image.";
        return null;
    }
    // validate mime type
    $mime = $info['mime'] ?? '';
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    // check if mime type is allowed
    if (!isset($allowed[$mime])) {
        $errors[] = "Only JPG/PNG/WEBP/GIF allowed.";
        return null;
    }
    // generate new unique file name
    $ext = $allowed[$mime];
    // ensure uploads directory exists
    if (!is_dir('uploads')) {
        @mkdir('uploads', 0777, true);
    }
    // create unique file name
    $newName = 'uploads/service_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    // move uploaded file to uploads directory
    if (!move_uploaded_file($tmp, $newName)) {
        $errors[] = "Could not save uploaded image.";
        return null;
    }
    // return new file name
    return $newName;
}

// handle form submission update service
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim((string)($_POST['title'] ?? ''));
    $category    = trim((string)($_POST['category'] ?? ''));
    $subcategory = trim((string)($_POST['subcategory'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $price       = (float)($_POST['price'] ?? 0);
    $delivery    = (int)($_POST['delivery_time'] ?? 0);
    $revisions   = (int)($_POST['revisions_included'] ?? 0);

    // server side validation for updated fields
    if ($title === '' || $category === '' || $subcategory === '' || $description === '') {
        $errors[] = "All fields are required.";
    }
    if ($price <= 0) $errors[] = "Price must be > 0.";
    if ($delivery < 1) $errors[] = "Delivery time must be >= 1.";
    if ($revisions < 0) $errors[] = "Revisions must be >= 0.";

    // new image upload
    $newImg = upload_image('image_1', $errors);

    if (empty($errors)) {
        // keep old if no new upload
        $finalImg = $newImg ?? (string)($service['image_1'] ?? '');

        // update service data in database
        $update = $pdo->prepare("
          UPDATE services
          SET title = :title,
              category = :category,
              subcategory = :subcategory,
              description = :description,
              price = :price,
              delivery_time = :delivery,
              revisions_included = :revisions,
              image_1 = :img
          WHERE service_id = :sid AND freelancer_id = :fid
        ");
        $update->execute([
            ':title' => $title,
            ':category' => $category,
            ':subcategory' => $subcategory,
            ':description' => $description,
            ':price' => $price,
            ':delivery' => $delivery,
            ':revisions' => $revisions,
            ':img' => $finalImg,
            ':sid' => $serviceId,
            ':fid' => $freelancerId
        ]);

        // redirect after successful update
        header("Location: my_services.php");
        exit;
    }
}

// include page layout components
require_once "includes/header.php";
require_once "includes/nav.php";

// determine current image to display
$currentImg = trim((string)($service['image_1'] ?? ''));
if ($currentImg === '') $currentImg = 'uploads/default.png';
?>

<!-- edit service form -->
<main class="main">
    <h2>Edit Service</h2>
    <!-- display validation and upload errors -->
    <?php if (!empty($errors)): ?>
        <div class="msg error">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width:700px;">
        <!-- form for editing service details -->
        <form method="POST" enctype="multipart/form-data">
            <!-- Show current service image -->
            <div class="form-row">
                <label>Current Image</label>
                <img src="<?= htmlspecialchars($currentImg) ?>" alt="current" style="width:220px; height:auto; border-radius:10px; border:1px solid #e6e6e6;">
            </div>
            <!-- file input for new image upload -->
            <div class="form-row">
                <label>Change Image (optional)</label>
                <input type="file" name="image_1" accept="image/*">
            </div>
            <!-- input fields for service details -->
            <div class="form-row">
                <label>Service Title</label>
                <input type="text" name="title" value="<?= htmlspecialchars((string)$service['title']) ?>" required>
            </div>
            <!-- input field for category -->
            <div class="form-row">
                <label>Category</label>
                <input type="text" name="category" value="<?= htmlspecialchars((string)$service['category']) ?>" required>
            </div>
            <!-- input field for subcategory -->
            <div class="form-row">
                <label>Subcategory</label>
                <input type="text" name="subcategory" value="<?= htmlspecialchars((string)$service['subcategory']) ?>" required>
            </div>
            <!-- textarea for service description -->
            <div class="form-row">
                <label>Description</label>
                <textarea name="description" rows="5" required><?= htmlspecialchars((string)$service['description']) ?></textarea>
            </div>
            <!-- input field for price -->
            <div class="form-row">
                <label>Price ($)</label>
                <input type="number" step="0.01" name="price" value="<?= (float)$service['price'] ?>" required>
            </div>
            <!-- input field for delivery time -->
            <div class="form-row">
                <label>Delivery Time (days)</label>
                <input type="number" name="delivery_time" value="<?= (int)$service['delivery_time'] ?>" required>
            </div>
            <!-- input field for revisions included -->
            <div class="form-row">
                <label>Revisions Included</label>
                <input type="number" name="revisions_included" value="<?= (int)$service['revisions_included'] ?>" required>
            </div>
            <!-- form action buttons -->
            <button class="btn btn-primary" type="submit">Save Changes</button>
            <a class="btn btn-secondary" href="my_services.php">Cancel</a>
        </form>
    </div>
</main>

<?php
// Include common footer
require_once "includes/footer.php"; ?>
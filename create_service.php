<?php

// create service page freelancer only
// handles service creation, validation, and image upload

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
$active = 'create_service';
$pageTitle = "Create Service | BaselHub";

// helper functions for safe output and old form values
function h($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
function old($key, $default = '')
{
    return h($_POST[$key] ?? $default);
}

$fieldErrors = [];
$topErrors   = [];

// available categories and subcategories
$categoryMap = [
    "Design" => ["Logo Design", "Editing", "UI/UX", "Social Media Design"],
    "Development" => ["Web Development", "Mobile Apps", "WordPress"],
    "Writing" => ["Content Writing", "Copywriting", "Translation"],
    "Marketing" => ["SEO", "Social Media Marketing", "Email Marketing"],
];

// handle image upload and validation
/** @return string|false */
function saveUploadedImage(array $file, string $targetDir)
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return false;

    $tmp  = $file['tmp_name'] ?? '';
    $name = $file['name'] ?? '';
    if ($tmp === '' || !is_uploaded_file($tmp)) return false;

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) return false;

    // basic size limit 2MB
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) return false;

    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0777, true);
    }

    $newName = uniqid("svc_", true) . "." . $ext;
    $destFs  = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($tmp, $destFs)) return false;

    // return path saved in DB 
    return "uploads/services/" . $newName;
}

// handle form submission POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action      = $_POST['action'] ?? 'publish'; // publish | draft
    $title       = trim($_POST['title'] ?? '');
    $category    = trim($_POST['category'] ?? '');
    $subcategory = trim($_POST['subcategory'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $delivery    = (int)($_POST['delivery_time'] ?? 0);
    $revisions   = (int)($_POST['revisions_included'] ?? 0);

    // server side validation for form fields
    if ($title === '')       $fieldErrors['title'] = "Title is required.";
    if ($category === '')    $fieldErrors['category'] = "Category is required.";
    if ($subcategory === '') $fieldErrors['subcategory'] = "Subcategory is required.";
    if ($description === '') $fieldErrors['description'] = "Description is required.";

    if ($price <= 0)      $fieldErrors['price'] = "Price must be > 0.";
    if ($delivery < 1)    $fieldErrors['delivery_time'] = "Delivery time must be >= 1.";
    if ($revisions < 0)   $fieldErrors['revisions_included'] = "Revisions must be >= 0.";

    if ($category !== '' && $subcategory !== '' && isset($categoryMap[$category])) {
        if (!in_array($subcategory, $categoryMap[$category], true)) {
            $fieldErrors['subcategory'] = "Subcategory doesn't match selected category.";
        }
    }

    // images schema: image_1 NULL NOT NULL, image_2 NULL, image_3 NULL
    $targetDir = __DIR__ . "/uploads/services";

    $image1 = null;
    $image2 = null;
    $image3 = null;

    // expecting input name="images[]" multiple
    $files = $_FILES['images'] ?? null;

    if (!$files || empty($files['name'][0])) {
        $fieldErrors['images'] = "At least one image is required (image_1).";
    } else {
        // normalize first 3 files only
        $count = min(count($files['name']), 3);
        $saved = [];
        // loop through uploaded files
        for ($i = 0; $i < $count; $i++) {
            // extract single file info    
            $one = [
                'name' => $files['name'][$i] ?? '',
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$i] ?? 0,
            ];
            // save uploaded image and get path
            $path = saveUploadedImage($one, $targetDir);
            if ($path === false) {
                $fieldErrors['images'] = "Images must be jpg/png/webp and <= 2MB.";
                break;
            }
            // collect saved image paths
            $saved[] = $path;
        }
        // ensure at least image_1 is present
        if (!isset($fieldErrors['images'])) {
            $image1 = $saved[0] ?? null;
            $image2 = $saved[1] ?? null;
            $image3 = $saved[2] ?? null;
            // double check image_1
            if (!$image1) {
                $fieldErrors['images'] = "At least one image is required (image_1).";
            }
        }
    }
    // if no validation errors insert new service record
    if (empty($fieldErrors)) {

        // generate unique 10 digit service_id (VARCHAR(10))
        do {
            // random 10 digit number
            $serviceId = (string)random_int(1000000000, 9999999999);
            // check uniqueness
            $chk = $pdo->prepare("SELECT service_id FROM services WHERE service_id = :sid LIMIT 1");
            // execute check
            $chk->execute([':sid' => $serviceId]);
        } while ($chk->fetch());
        // get freelancer id from session
        $freelancerId = (string)$_SESSION['user']['user_id'];
        // determine status based on action
        $status = ($action === 'draft') ? 'Inactive' : 'Active';

        // insert new service into database
        $ins = $pdo->prepare("
            INSERT INTO services
              (service_id, freelancer_id, title, category, subcategory, description,
               price, delivery_time, revisions_included,
               image_1, image_2, image_3,
               status, featured_status, created_date)
            VALUES
              (:sid, :fid, :title, :category, :subcategory, :description,
               :price, :delivery, :revisions,
               :img1, :img2, :img3,
               :status, 'No', NOW())
        ");
        // execute insert with parameters
        $ins->execute([
            ':sid' => $serviceId,
            ':fid' => $freelancerId,
            ':title' => $title,
            ':category' => $category,
            ':subcategory' => $subcategory,
            ':description' => $description,
            ':price' => $price,
            ':delivery' => $delivery,
            ':revisions' => $revisions,
            ':img1' => $image1,
            ':img2' => $image2,
            ':img3' => $image3,
            ':status' => $status
        ]);

        // redirect after successful creation
        header("Location: my_services.php");
        exit;
    } else {
        // general error message for top of form
        $topErrors[] = "Please fix the highlighted fields.";
    }
}

// include header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- create service form -->
<main class="main">
    <h2>Create New Service</h2>

    <?php
    // display top errors if any
    if (!empty($topErrors)): ?>
        <div class="msg error">
            <!-- list all top errors -->
            <?php foreach ($topErrors as $e): ?>
                <div><?= h($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="progress-steps">
        <a class="step completed" href="create_service_step1.php">
            <span class="circle"></span>
            <span class="label">Service Requirements</span>
        </a>

        <span class="line completed"></span>

        <div class="step current">
            <span class="circle">2</span>
            <span class="label">Payment Information</span>
        </div>

        <span class="line pending"></span>

        <div class="step pending">
            <span class="circle"></span>
            <span class="label">Review and Confirmation</span>
        </div>
    </div>
    <!-- service creation card/form -->
    <div class="card">
        <!-- form with POST method and multipart for file upload -->
        <form method="POST" enctype="multipart/form-data">
            <!-- service title input -->
            <div class="form-row">
                <label for="title">Service Title *</label>
                <input id="title" type="text" name="title" value="<?= old('title') ?>" required>
                <!-- display field specific error if exists -->
                <?php if (isset($fieldErrors['title'])): ?>
                    <div style="color:#DC3545;margin-top:6px;font-size:13px;"><?= h($fieldErrors['title']) ?></div>
                <?php endif; ?>
            </div>
            <!-- category and subcategory selection -->
            <div class="form-row">
                <label for="category">Category *</label>
                <select id="category" name="category" required>
                    <option value="">Select category...</option>
                    <!-- populate categories from categoryMap -->
                    <?php foreach (array_keys($categoryMap) as $cat): ?>
                        <option value="<?= h($cat) ?>" <?= (($_POST['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                            <?= h($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <!-- display field specific error if exists -->
                <?php if (isset($fieldErrors['category'])): ?>
                    <div style="color:#DC3545;margin-top:6px;font-size:13px;"><?= h($fieldErrors['category']) ?></div>
                <?php endif; ?>
            </div>
            <!-- subcategory selection with optgroups -->
            <div class="form-row">
                <label for="subcategory">Subcategory *</label>
                <select id="subcategory" name="subcategory" required>
                    <option value="">Select subcategory...</option>
                    <!-- populate subcategories grouped by category -->
                    <?php foreach ($categoryMap as $cat => $subs): ?>
                        <optgroup label="<?= h($cat) ?>">
                            <!-- populate subcategory options -->
                            <?php foreach ($subs as $sub): ?>
                                <option value="<?= h($sub) ?>" <?= (($_POST['subcategory'] ?? '') === $sub) ? 'selected' : '' ?>>
                                    <?= h($sub) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <!-- display field specific error if exists -->
                <?php if (isset($fieldErrors['subcategory'])): ?>
                    <div style="color:#DC3545;margin-top:6px;font-size:13px;"><?= h($fieldErrors['subcategory']) ?></div>
                <?php endif; ?>
            </div>
            <!-- service description textarea -->
            <div class="form-row">
                <label for="description">Description *</label>
                <textarea id="description" name="description" rows="5" required><?= old('description') ?></textarea>
                <!-- display field specific error if exists -->
                <?php if (isset($fieldErrors['description'])): ?>
                    <div style="color:#DC3545;margin-top:6px;font-size:13px;"><?= h($fieldErrors['description']) ?></div>
                <?php endif; ?>
            </div>
            <!-- price, delivery time, revisions inputs -->
            <div class="form-row">
                <label for="price">Price (USD) *</label>
                <input id="price" type="number" step="0.01" name="price" value="<?= old('price', '1') ?>" required>
                <!-- display field specific error if exists -->
                <?php if (isset($fieldErrors['price'])): ?>
                    <div style="color:#DC3545;margin-top:6px;font-size:13px;"><?= h($fieldErrors['price']) ?></div>
                <?php endif; ?>
            </div>
            <!-- delivery time input -->
            <div class="form-row">
                <label for="delivery_time">Delivery Time (days) *</label>
                <input id="delivery_time" type="number" name="delivery_time" value="<?= old('delivery_time', '1') ?>" required>
                <!-- display field specific error if exists -->
                <?php if (isset($fieldErrors['delivery_time'])): ?>
                    <div style="color:#DC3545;margin-top:6px;font-size:13px;"><?= h($fieldErrors['delivery_time']) ?></div>
                <?php endif; ?>
            </div>
            <!-- revisions included input -->
            <div class="form-row">
                <!-- revisions included input -->
                <label for="revisions_included">Revisions Included *</label>
                <input id="revisions_included" type="number" name="revisions_included" value="<?= old('revisions_included', '0') ?>" required>
                <!-- display field specific error if exists -->
                <?php if (isset($fieldErrors['revisions_included'])): ?>
                    <div style="color:#DC3545;margin-top:6px;font-size:13px;"><?= h($fieldErrors['revisions_included']) ?></div>
                <?php endif; ?>
            </div>
            <!-- image upload input -->
            <div class="form-row">
                <label>Service Images *</label>

                <div class="upload-area">
                    <input id="images" class="upload-input" type="file" name="images[]" accept="image/*" multiple required>

                    <label class="btn btn-primary upload-btn" for="images">Upload</label>

                    <div class="hint">Upload 1-3 images. First image becomes image_1 (required).</div>
                </div>

                <?php if (isset($fieldErrors['images'])): ?>
                    <div class="field-error"><?= h($fieldErrors['images']) ?></div>
                <?php endif; ?>
            </div>
            <!-- form action buttons -->
            <div class="form-row" style="display:flex;gap:10px;justify-content:flex-end;">
                <a class="btn btn-secondary" href="my_services.php">Cancel</a>
                <button class="btn btn-secondary" type="submit" name="action" value="draft">Save as Draft</button>
                <button class="btn btn-primary" type="submit" name="action" value="publish">Publish Service</button>
            </div>

        </form>
    </div>
</main>

<?php require_once "includes/footer.php"; ?>

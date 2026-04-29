<?php

// freelancer profile page

// initialize session and database connection
require_once "includes/init.php";

// ensure user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// page title and active navigation state
$pageTitle = "My Profile | BaselHub";
$active    = "profile";

// get current user id and role from session
$userId = (string)($_SESSION['user']['user_id'] ?? '');
$role   = (string)($_SESSION['user']['role'] ?? '');

// restrict access to freelancers only
if ($role !== 'Freelancer') {
    header("Location: index.php");
    exit;
}

// handle profile update request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // read and sanitize form input
    $bio    = trim((string)($_POST['bio'] ?? ''));
    $skills = trim((string)($_POST['skills'] ?? ''));

    // enforce maximum lengths
    if (mb_strlen($bio) > 1000) $bio = mb_substr($bio, 0, 1000);
    if (mb_strlen($skills) > 255) $skills = mb_substr($skills, 0, 255);

    // update freelancer profile in database
    $update = $pdo->prepare("
        UPDATE freelancer_profiles
        SET bio = :bio,
            skills = :skills
        WHERE freelancer_id = :id
    ");
    // fetch freelancer profile information
    $update->execute([
        ':bio'    => $bio,
        ':skills' => $skills,
        ':id'     => $userId
    ]);

    // include common header
    header("Location: profile.php?success=1");
    exit;
}

/* fetch profile */
$stmt = $pdo->prepare("
    SELECT 
        u.first_name,
        u.last_name,
        u.email,
        COALESCE(f.bio,'') AS bio,
        COALESCE(f.skills,'') AS skills,
        COALESCE(f.rating,0) AS rating
    FROM users u
    JOIN freelancer_profiles f
        ON u.user_id = f.freelancer_id
    WHERE u.user_id = :id
    LIMIT 1
");

// execute query and fetch profile data
$stmt->execute([':id' => $userId]);
$profile = $stmt->fetch();

// redirect if profile not found
if (!$profile) {
    header("Location: index.php");
    exit;
}

// include common header and navigation
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- profile page main content -->
<main class="main">
    <h2>My Profile</h2>

    <!-- success message after profile update -->
    <?php if (isset($_GET['success'])): ?>
        <div class="msg success">Profile updated successfully.</div>
    <?php endif; ?>

    <!-- freelancer basic information -->
    <div class="card" style="max-width: 700px;">
        <h3 style="margin-top:0;">Freelancer Info</h3>

        <p><b>Name:</b> <?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?></p>
        <p><b>Email:</b> <?= htmlspecialchars($profile['email']) ?></p>
        <p><b>Rating:</b> ⭐ <?= htmlspecialchars((string)$profile['rating']) ?></p>
    </div>

    <!-- edit freelancer profile form -->
    <div class="card" style="max-width: 700px;">
        <h3 style="margin-top:0;">Edit Profile</h3>

        <form method="POST">
            <div class="form-row">
                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" rows="5" maxlength="1000"><?= htmlspecialchars($profile['bio']) ?></textarea>
            </div>
            <!-- skills input field -->
            <div class="form-row">
                <label for="skills">Skills (comma separated)</label>
                <input id="skills" type="text" name="skills" maxlength="255"
                    value="<?= htmlspecialchars($profile['skills']) ?>">
            </div>

            <button class="btn btn-primary" type="submit">Save Changes</button>
        </form>
    </div>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
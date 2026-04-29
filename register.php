<?php

// user registration page ui

// initialize session and database connection
require_once "includes/init.php";

// redirect logged in users to home page
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

// page title and active navigation state
$active = 'register';
$pageTitle = "Register | BaselHub";

// retrieve old form values and validation errors from session
$old = $_SESSION['register_old'] ?? [];
$errors = $_SESSION['register_errors'] ?? [];

// clear temporary registration session data
unset($_SESSION['register_old'], $_SESSION['register_errors']);

// include navigation bar and header
require_once "includes/header.php";
require_once "includes/nav.php";
?>

<!-- registration page heading -->
<main class="main">
    <h2>Create Your Account</h2>

    <!-- display validation errors if any -->
    <?php if (!empty($errors)): ?>
        <!-- error message box -->
        <div class="msg error">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <!-- registration form card -->
    <div class="card">
        <form action="register_process.php" method="POST">
            <!-- personal information fields -->
            <div class="form-row">
                <label>First Name</label>
                <input type="text" name="first_name" value="<?= htmlspecialchars($old['first_name'] ?? '') ?>" required>
            </div>
            <!-- personal information fields -->
            <div class="form-row">
                <label>Last Name</label>
                <input type="text" name="last_name" value="<?= htmlspecialchars($old['last_name'] ?? '') ?>" required>
            </div>
            <!-- contact information fields -->
            <div class="form-row">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
            </div>
            <!-- contact information fields -->
            <div class="form-row">
                <label>Phone Number</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($old['phone'] ?? '') ?>" required>
            </div>
            <!-- location information fields -->
            <div class="form-row">
                <label>City</label>
                <select name="city" required>
                    <option value="">Select City</option>
                    <?php foreach (["Ramallah", "Nablus", "Hebron"] as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= (($old['city'] ?? '') === $c) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <hr>
            <!-- account security fields -->
            <div class="form-row">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <!-- account security fields -->
            <div class="form-row">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>

            <hr>
            <!-- user role selection -->
            <div class="form-row">
                <label>
                    <input type="radio" name="role" value="Client" required <?= (($old['role'] ?? '') === 'Client') ? 'checked' : '' ?>>
                    Client
                </label>
                <label>
                    <!-- user role selection -->
                    <input type="radio" name="role" value="Freelancer" <?= (($old['role'] ?? '') === 'Freelancer') ? 'checked' : '' ?>>
                    Freelancer
                </label>
            </div>
            <!-- additional information for freelancers -->
            <div class="form-row">
                <label>Bio/About (Freelancer only)</label>
                <textarea name="bio" maxlength="500"><?= htmlspecialchars($old['bio'] ?? '') ?></textarea>
            </div>
            <!-- age confirmation checkbox -->
            <div class="form-row">
                <label>
                    <input type="checkbox" name="age_confirm" value="1" required <?= !empty($old['age_confirm']) ? 'checked' : '' ?>>
                    I am 18+ years old
                </label>
            </div>
            <!-- form submission buttons -->
            <button class="btn btn-primary" type="submit">Register</button>
            <a class="btn btn-secondary" href="login.php">Back to Login</a>
        </form>
    </div>
</main>

<?php
// include common footer
require_once "includes/footer.php"; ?>
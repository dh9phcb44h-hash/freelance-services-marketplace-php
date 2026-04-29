<?php

// handles user registration logic

// initialize session and database connection
require_once "includes/init.php";

// allow post requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit;
}

// collect and sanitize form input
$firstName   = trim($_POST['first_name'] ?? '');
$lastName    = trim($_POST['last_name'] ?? '');
$email       = trim($_POST['email'] ?? '');
$phone       = trim($_POST['phone'] ?? '');
$city        = $_POST['city'] ?? '';
$country = "Palestine";
$role        = $_POST['role'] ?? '';
$bio         = trim($_POST['bio'] ?? '');
$ageConfirm  = isset($_POST['age_confirm']);

$password    = $_POST['password'] ?? '';
$confirm     = $_POST['confirm_password'] ?? '';

// store old input values to repopulate form on error
$_SESSION['register_old'] = [
    'first_name'   => $firstName,
    'last_name'    => $lastName,
    'email'        => $email,
    'phone'        => $phone,
    'city'         => $city,
    'role'         => $role,
    'bio'          => $bio,
    'age_confirm'  => $ageConfirm ? 1 : 0
];

// array to collect validation errors
$errors = [];

// validate first name format
if ($firstName === '' || !preg_match('/^[a-zA-Z ]{2,50}$/', $firstName)) {
    $errors[] = "First name must be 2–50 letters/spaces only.";
}

// validate last name format
if ($lastName === '' || !preg_match('/^[a-zA-Z ]{2,50}$/', $lastName)) {
    $errors[] = "Last name must be 2–50 letters/spaces only.";
}

// validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format.";
}

// validate phone number format exactly 10 digits
if (!preg_match('/^[0-9]{10}$/', $phone)) {
    $errors[] = "Phone number must be exactly 10 digits.";
}

// validate selected role
if ($role !== 'Client' && $role !== 'Freelancer') {
    $errors[] = "Account type is required.";
}

// validate bio based on user role
if ($role === 'Freelancer') {
    if ($bio === '' || mb_strlen($bio) > 500) {
        $errors[] = "Bio is required for freelancers (max 500 chars).";
    }
} else {
    if (mb_strlen($bio) > 500) {
        $errors[] = "Bio must be max 500 chars.";
    }
}

// ensure age confirmation checkbox is checked
if (!$ageConfirm) {
    $errors[] = "You must confirm you are 18+.";
}

// password rules: min 8, 1 upper, 1 lower, 1 number, 1 special validate password strength rules
$passOk = (bool) preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password);

// check password confirmation
if (!$passOk) {
    $errors[] = "Password must be 8+ chars and include upper, lower, number, special char.";
}

// check password match
if ($password !== $confirm) {
    $errors[] = "Passwords do not match.";
}

// check if email already exists
$check = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
$check->execute([':email' => $email]);
if ($check->fetch()) {
    $errors[] = "Email already exists.";
}

// redirect back if validation errors exist
if (!empty($errors)) {
    $_SESSION['register_errors'] = $errors;
    header("Location: register.php");
    exit;
}

// generate unique 10 digit user id
do {
    $userId = (string) random_int(1000000000, 9999999999);
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = :id LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $exists = $stmt->fetch();
} while ($exists);

// hash password securely
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// insert new user into users table
$sql = "INSERT INTO users
(user_id, first_name, last_name, email, password, phone, country, city, role, status, registration_date)
VALUES
(:user_id, :first_name, :last_name, :email, :password, :phone, :country, :city, :role, 'Active', NOW())";

// execute insertion
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':user_id'    => $userId,
    ':first_name' => $firstName,
    ':last_name'  => $lastName,
    ':email'      => $email,
    ':password'   => $hashedPassword,
    ':phone'      => $phone,
    ':city'       => $city,
    ':country' => $country,
    ':role'       => $role
]);

// create freelancer profile if role is freelancer
if ($role === 'Freelancer') {
    $sqlProfile = "INSERT INTO freelancer_profiles (freelancer_id, bio, rating)
                   VALUES (:id, :bio, 0.0)";
    $stmtProfile = $pdo->prepare($sqlProfile);
    $stmtProfile->execute([
        ':id'  => $userId,
        ':bio' => $bio
    ]);
}

// clear old registration data
unset($_SESSION['register_old']);

// redirect to login page after successful registration
$_SESSION['register_success'] = "Account created successfully! Please login.";
header("Location: login.php");
exit;

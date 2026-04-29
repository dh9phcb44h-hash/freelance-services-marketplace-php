<?php

// handle login form submission and authentication

// initialize session and database connection
require_once "includes/init.php";

// include User model for database access
require_once "classes/User.php";

// allow access only via POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

// read login credentials from form
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// validate required fields
if ($email === '' || $password === '') {
    header("Location: login.php?error=" . urlencode("Please fill all fields"));
    exit;
}
// rate limiting setup
$now = time();

// unique session key to track login attempts per email
$key = "login_" . md5(strtolower($email));

// initialize login attempts tracking
if (!isset($_SESSION[$key])) {
    $_SESSION[$key] = [
        'count'      => 0,
        'first_time' => $now,
        'lock_until' => 0
    ];
}

// check if account is temporarily locked
if ($now < (int)$_SESSION[$key]['lock_until']) {
    $mins = (int)ceil(((int)$_SESSION[$key]['lock_until'] - $now) / 60);
    header("Location: login.php?error=" . urlencode("Account temporarily locked. Try again in $mins minutes."));
    exit;
}

// reset attempts window after 15 minutes
if (($now - (int)$_SESSION[$key]['first_time']) > (15 * 60)) {
    $_SESSION[$key]['count'] = 0;
    $_SESSION[$key]['first_time'] = $now;
}

// handle failed login attempts and apply rate limiting
function fail_login(string $key)
{
    // increment failed attempts
    $now = time();
    $_SESSION[$key]['count']++;
    // check for lockout conditions
    if ($_SESSION[$key]['count'] >= 5) {
        $_SESSION[$key]['lock_until'] = $now + (30 * 60);
        header("Location: login.php?error=" . urlencode("Account temporarily locked. Please try again in 30 minutes."));
        exit;
    }
    // notify user of remaining attempts 
    if ($_SESSION[$key]['count'] >= 3) {
        $remaining = 5 - (int)$_SESSION[$key]['count'];
        header("Location: login.php?error=" . urlencode("Invalid email or password. Attempts left: $remaining"));
        exit;
    }

    header("Location: login.php?error=" . urlencode("Invalid email or password"));
    exit;
}

// fetch user data from database
$userModel = new User($pdo);
$user = $userModel->findByEmail($email);

// fail if email not found
if (!$user) {
    fail_login($key);
}

// allow login only for active accounts
if (($user['status'] ?? '') !== 'Active') {
    header("Location: login.php?error=" . urlencode("Your account is not active."));
    exit;
}

// verify password hash
if (!password_verify($password, $user['password'])) {
    fail_login($key);
}

// clear login attempts after successful login
unset($_SESSION[$key]);

// store authenticated user info in session
$_SESSION['user'] = [
    'user_id' => $user['user_id'],
    'name'    => $user['first_name'] . ' ' . $user['last_name'],
    'email'   => $user['email'],
    'role'    => $user['role']
];

// redirect to home page after successful login
header("Location: index.php");
exit;

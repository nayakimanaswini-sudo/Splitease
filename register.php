<?php
// ============================================================
// register.php - User Registration Page
// ============================================================
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: /splitease/dashboard.php');
    exit;
}

require_once 'includes/db.php';

$error   = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Server-side validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($name) < 2) {
        $error = 'Name must be at least 2 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            // Hash password and insert user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt->close();

            $insert = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $insert->bind_param("sss", $name, $email, $hashed);

            if ($insert->execute()) {
                $success = 'Account created! You can now log in.';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
            $insert->close();
        }
        if (isset($stmt) && !$stmt->closed ?? false) $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <!-- Left branding panel -->
    <div class="auth-left">
        <div class="auth-brand">
            <div class="auth-brand-icon">💸</div>
            <h1>SplitEase</h1>
            <p>The smartest way to split bills and track who owes what.</p>

            <div class="auth-features">
                <div class="auth-feature">
                    <div class="auth-feature-icon">🆓</div>
                    <span>Completely free to use</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">🔒</div>
                    <span>Secure with encrypted passwords</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">⚡</div>
                    <span>Instant split calculations</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">📱</div>
                    <span>Works on all devices</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right form panel -->
    <div class="auth-right">
        <div class="auth-box">
            <h2>Create account</h2>
            <p class="auth-sub">Join SplitEase — it's free!</p>

            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    ✅ <?= htmlspecialchars($success) ?>
                    <a href="/splitease/login.php" style="font-weight:700;color:inherit;"> Sign in →</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="" onsubmit="return validateRegisterForm()">
                <div class="form-group">
                    <label class="form-label" for="name">Full Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        placeholder="Alice Johnson"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                        autocomplete="name"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="you@example.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Minimum 6 characters"
                        autocomplete="new-password"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        class="form-control"
                        placeholder="Re-enter your password"
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
                    Create Account →
                </button>
            </form>

            <p class="auth-switch" style="margin-top:20px;">
                Already have an account? <a href="/splitease/login.php">Sign in</a>
            </p>
        </div>
    </div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

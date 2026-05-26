<?php
// ============================================================
// login.php - User Login Page
// ============================================================
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: /splitease/dashboard.php');
    exit;
}

require_once 'includes/db.php';

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // Fetch user by email using prepared statement
        $stmt = $conn->prepare("SELECT user_id, name, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verify hashed password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email']= $user['email'];

                header('Location: /splitease/dashboard.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <!-- Left branding panel -->
    <div class="auth-left">
        <div class="auth-brand">
            <div class="auth-brand-icon">💸</div>
            <h1>SplitEase</h1>
            <p>Split expenses effortlessly with friends, family, and colleagues.</p>

            <div class="auth-features">
                <div class="auth-feature">
                    <div class="auth-feature-icon">👥</div>
                    <span>Create groups and add members</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">🧾</div>
                    <span>Track shared expenses in real time</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">✅</div>
                    <span>Settle up with one click</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">📊</div>
                    <span>Visual dashboard & balance tracking</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right form panel -->
    <div class="auth-right">
        <div class="auth-box">
            <h2>Welcome back 👋</h2>
            <p class="auth-sub">Sign in to your SplitEase account</p>

            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" onsubmit="return validateLoginForm()">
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
                        required
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
                    Sign In →
                </button>
            </form>

            <div class="divider"><span>or</span></div>

            <p class="auth-switch">
                Don't have an account? <a href="/splitease/register.php">Create one free</a>
            </p>

            <!-- Demo hint -->
            <div style="margin-top:24px;padding:14px;background:var(--slate-100);border-radius:var(--radius-sm);font-size:0.8rem;color:var(--slate-500);">
                <strong>Demo credentials:</strong><br>
                Email: <code>alice@example.com</code><br>
                Password: <code>password</code>
            </div>
        </div>
    </div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

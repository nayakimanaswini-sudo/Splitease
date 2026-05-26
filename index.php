<?php
// ============================================================
// index.php - Entry point: redirect based on session
// ============================================================
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: /splitease/dashboard.php');
} else {
    header('Location: /splitease/login.php');
}
exit;
?>

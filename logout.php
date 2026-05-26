<?php
// ============================================================
// logout.php - Destroy session and redirect to login
// ============================================================
session_start();
session_unset();
session_destroy();
header('Location: /splitease/login.php?logout=1');
exit;
?>

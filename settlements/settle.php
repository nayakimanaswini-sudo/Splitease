<?php
// ============================================================
// settlements/settle.php - Mark a split as SETTLED
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id  = $_SESSION['user_id'];
$split_id = (int)($_GET['split_id'] ?? 0);

if (!$split_id) {
    header('Location: /splitease/settlements/list.php');
    exit;
}

// Fetch the split to verify authorization
$stmt = $conn->prepare("
    SELECT es.split_id, es.user_id, es.status, e.paid_by, e.expense_id
    FROM expense_splits es
    JOIN expenses e ON es.expense_id = e.expense_id
    WHERE es.split_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $split_id);
$stmt->execute();
$split = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$split) {
    header('Location: /splitease/settlements/list.php?error=not_found');
    exit;
}

// Authorization: only the ower or the payer can mark as settled
if ($split['user_id'] != $user_id && $split['paid_by'] != $user_id) {
    header('Location: /splitease/settlements/list.php?error=unauthorized');
    exit;
}

// Only settle if it's PENDING
if ($split['status'] !== 'PENDING') {
    header('Location: /splitease/expenses/detail.php?id=' . $split['expense_id'] . '&error=already_settled');
    exit;
}

// Update status to SETTLED with timestamp
$stmt = $conn->prepare("
    UPDATE expense_splits
    SET status = 'SETTLED', settled_at = NOW()
    WHERE split_id = ?
");
$stmt->bind_param("i", $split_id);
$stmt->execute();
$stmt->close();

// Redirect back to expense detail with success message
header('Location: /splitease/expenses/detail.php?id=' . $split['expense_id'] . '&success=settled');
exit;
?>

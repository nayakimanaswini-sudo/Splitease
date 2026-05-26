<?php
// ============================================================
// expenses/list.php - All expenses across all user groups
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id = $_SESSION['user_id'];

// Optional filter by group
$filter_group = (int)($_GET['group_id'] ?? 0);

// Fetch expenses in user's groups
if ($filter_group > 0) {
    $stmt = $conn->prepare("
        SELECT e.expense_id, e.description, e.total_amount, e.created_at,
               u.name AS paid_by_name, g.group_name, g.group_id,
               (SELECT es.status FROM expense_splits es WHERE es.expense_id = e.expense_id AND es.user_id = ? LIMIT 1) AS my_status,
               (SELECT es.amount_owed FROM expense_splits es WHERE es.expense_id = e.expense_id AND es.user_id = ? LIMIT 1) AS my_share
        FROM expenses e
        JOIN group_members gm ON e.group_id = gm.group_id
        JOIN users u ON e.paid_by = u.user_id
        JOIN groups_table g ON e.group_id = g.group_id
        WHERE gm.user_id = ? AND e.group_id = ?
        GROUP BY e.expense_id
        ORDER BY e.created_at DESC
    ");
    $stmt->bind_param("iiii", $user_id, $user_id, $user_id, $filter_group);
} else {
    $stmt = $conn->prepare("
        SELECT e.expense_id, e.description, e.total_amount, e.created_at,
               u.name AS paid_by_name, g.group_name, g.group_id,
               (SELECT es.status FROM expense_splits es WHERE es.expense_id = e.expense_id AND es.user_id = ? LIMIT 1) AS my_status,
               (SELECT es.amount_owed FROM expense_splits es WHERE es.expense_id = e.expense_id AND es.user_id = ? LIMIT 1) AS my_share
        FROM expenses e
        JOIN group_members gm ON e.group_id = gm.group_id
        JOIN users u ON e.paid_by = u.user_id
        JOIN groups_table g ON e.group_id = g.group_id
        WHERE gm.user_id = ?
        GROUP BY e.expense_id
        ORDER BY e.created_at DESC
    ");
    $stmt->bind_param("iii", $user_id, $user_id, $user_id);
}

$stmt->execute();
$expenses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch user's groups for filter dropdown
$stmt = $conn->prepare("
    SELECT g.group_id, g.group_name FROM group_members gm
    JOIN groups_table g ON gm.group_id = g.group_id
    WHERE gm.user_id = ? ORDER BY g.group_name
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">🧾 Expense History</h1>
            <p class="page-subtitle"><?= count($expenses) ?> expense<?= count($expenses) !== 1 ? 's' : '' ?> found</p>
        </div>
        <div class="d-flex gap-2 flex-wrap align-center">
            <!-- Group Filter -->
            <select class="form-control" style="width:auto;" onchange="if(this.value) window.location='?group_id='+this.value; else window.location='?'">
                <option value="">All Groups</option>
                <?php foreach ($user_groups as $g): ?>
                    <option value="<?= $g['group_id'] ?>" <?= $filter_group == $g['group_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['group_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="/splitease/expenses/add.php" class="btn btn-primary">+ Add Expense</a>
        </div>
    </div>

    <div class="card">
        <?php if (empty($expenses)): ?>
            <div class="empty-state">
                <div class="empty-icon">🧾</div>
                <h3>No expenses found</h3>
                <p>Start by adding an expense to one of your groups.</p>
                <a href="/splitease/expenses/add.php" class="btn btn-primary" style="margin-top:20px;">Add First Expense</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Group</th>
                        <th>Paid By</th>
                        <th>Date</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Your Share</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($expenses as $exp): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($exp['description']) ?></strong>
                        </td>
                        <td>
                            <a href="/splitease/groups/view.php?id=<?= $exp['group_id'] ?>" style="color:var(--primary-dark);font-weight:500;">
                                <?= htmlspecialchars($exp['group_name']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($exp['paid_by_name']) ?></td>
                        <td class="text-muted"><?= date('d M Y', strtotime($exp['created_at'])) ?></td>
                        <td class="text-right fw-bold">₹<?= number_format($exp['total_amount'], 2) ?></td>
                        <td class="text-right" style="color:var(--slate-600);">
                            <?= $exp['my_share'] ? '₹' . number_format($exp['my_share'], 2) : '—' ?>
                        </td>
                        <td>
                            <?php if ($exp['my_status'] === 'SETTLED'): ?>
                                <span class="badge badge-settled">✅ Settled</span>
                            <?php elseif ($exp['my_status'] === 'PENDING'): ?>
                                <span class="badge badge-pending">⏳ Pending</span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/splitease/expenses/detail.php?id=<?= $exp['expense_id'] ?>" class="btn btn-sm btn-secondary">Details</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- Summary footer -->
            <?php
                $pending_amt = array_sum(array_column(array_filter($expenses, fn($e) => $e['my_status'] === 'PENDING'), 'my_share'));
            ?>
            <div style="padding:16px 24px;border-top:1px solid var(--slate-200);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <span class="text-muted">
                    Total: <strong style="color:var(--slate-800);">₹<?= number_format(array_sum(array_column($expenses, 'total_amount')), 2) ?></strong>
                </span>
                <?php if ($pending_amt > 0): ?>
                    <span style="font-size:0.875rem;color:var(--accent);">
                        Pending: <strong>₹<?= number_format($pending_amt, 2) ?></strong>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

</div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

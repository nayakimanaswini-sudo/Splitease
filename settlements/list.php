<?php
// ============================================================
// settlements/list.php - All pending & settled splits
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id = $_SESSION['user_id'];

$tab = $_GET['tab'] ?? 'pending'; // 'pending' or 'settled'

if ($tab === 'settled') {
    // Settled splits
    $stmt = $conn->prepare("
        SELECT es.split_id,
       es.user_id AS ower_id,
       es.amount_owed,
       es.status,
       es.settled_at,
       e.expense_id,
       e.description,
       e.total_amount,
       e.paid_by,
       u_payer.name AS paid_by_name,
       u_ower.name AS ower_name,
       g.group_name,
       g.group_id
FROM expense_splits es
JOIN expenses e ON es.expense_id = e.expense_id
JOIN users u_payer ON e.paid_by = u_payer.user_id
JOIN users u_ower ON es.user_id = u_ower.user_id
JOIN groups_table g ON e.group_id = g.group_id
WHERE (es.user_id = ? OR e.paid_by = ?)
  AND es.status = 'SETTLED'
  AND es.user_id != e.paid_by
ORDER BY es.settled_at DESC
LIMIT 100
    ");
    $stmt->bind_param("ii", $user_id, $user_id);
} else {
    // Pending splits (amounts I owe or amounts owed to me)
    $stmt = $conn->prepare("
        SELECT es.split_id, es.amount_owed, es.status,
               e.expense_id, e.description, e.total_amount, e.paid_by,
               u_payer.name AS paid_by_name,
               u_ower.name AS ower_name,
               g.group_name, g.group_id,
               CASE WHEN e.paid_by = ? THEN 'receive' ELSE 'owe' END AS direction
        FROM expense_splits es
        JOIN expenses e ON es.expense_id = e.expense_id
        JOIN users u_payer ON e.paid_by = u_payer.user_id
        JOIN users u_ower ON es.user_id = u_ower.user_id
        JOIN groups_table g ON e.group_id = g.group_id
        WHERE (es.user_id = ? OR e.paid_by = ?)
          AND es.status = 'PENDING'
          AND es.user_id != e.paid_by
        ORDER BY e.created_at DESC
    ");
    $stmt->bind_param("iii", $user_id, $user_id, $user_id);
}

$stmt->execute();
$settlements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Totals for pending
if ($tab === 'pending') {
    $i_owe     = array_sum(array_column(array_filter($settlements, fn($s) => $s['direction'] === 'owe'), 'amount_owed'));
    $i_receive = array_sum(array_column(array_filter($settlements, fn($s) => $s['direction'] === 'receive'), 'amount_owed'));
}

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settlements – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">✅ Settlements</h1>
            <p class="page-subtitle">Track who owes whom and settle up</p>
        </div>
    </div>

    <?php if ($success === 'settled'): ?>
        <div class="alert alert-success">✅ Payment marked as settled!</div>
    <?php endif; ?>

    <!-- Summary Cards (Pending tab only) -->
    <?php if ($tab === 'pending'): ?>
    <div class="stats-grid" style="grid-template-columns:1fr 1fr;margin-bottom:28px;">
        <div class="stat-card red">
            <div class="stat-icon">💳</div>
            <div class="stat-label">You Owe</div>
            <div class="stat-value negative">₹<?= number_format($i_owe, 2) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon">💰</div>
            <div class="stat-label">You'll Receive</div>
            <div class="stat-value positive">₹<?= number_format($i_receive, 2) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div style="display:flex;gap:4px;margin-bottom:24px;">
        <a href="?tab=pending" class="btn <?= $tab === 'pending' ? 'btn-primary' : 'btn-secondary' ?>">⏳ Pending</a>
        <a href="?tab=settled" class="btn <?= $tab === 'settled' ? 'btn-primary' : 'btn-secondary' ?>">✅ Settled</a>
    </div>

    <div class="card">
        <?php if (empty($settlements)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= $tab === 'settled' ? '📋' : '🎉' ?></div>
                <h3><?= $tab === 'settled' ? 'No settled payments yet' : 'All clear! No pending balances.' ?></h3>
                <p><?= $tab === 'settled' ? 'Settled payments will appear here.' : 'You have no outstanding debts. 🎉' ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Expense</th>
                        <th>Group</th>
                        <?php if ($tab === 'pending'): ?>
                        <th>Direction</th>
                        <th>With</th>
                        <?php else: ?>
                        <th>Payer</th>
                        <th>Ower</th>
                        <th>Settled On</th>
                        <?php endif; ?>
                        <th class="text-right">Amount</th>
                        <?php if ($tab === 'pending'): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($settlements as $s): ?>
                    <tr>
                        <td>
                            <a href="/splitease/expenses/detail.php?id=<?= $s['expense_id'] ?>" style="font-weight:600;color:var(--slate-800);">
                                <?= htmlspecialchars($s['description']) ?>
                            </a>
                        </td>
                        <td>
                            <a href="/splitease/groups/view.php?id=<?= $s['group_id'] ?>" style="color:var(--primary-dark);font-size:0.85rem;">
                                <?= htmlspecialchars($s['group_name']) ?>
                            </a>
                        </td>

                        <?php if ($tab === 'pending'): ?>
                        <td>
                            <?php if ($s['direction'] === 'owe'): ?>
                                <span class="badge badge-danger">💳 You Owe</span>
                            <?php else: ?>
                                <span class="badge badge-settled">💰 You Receive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($s['direction'] === 'owe'): ?>
                                <?= htmlspecialchars($s['paid_by_name']) ?>
                            <?php else: ?>
                                <?= htmlspecialchars($s['ower_name']) ?>
                            <?php endif; ?>
                        </td>

                        <?php else: /* settled tab */ ?>
                        <td><?= htmlspecialchars($s['paid_by_name']) ?></td>
                        <td><?= htmlspecialchars($s['ower_name']) ?></td>
                        <td class="text-muted"><?= $s['settled_at'] ? date('d M Y', strtotime($s['settled_at'])) : '—' ?></td>
                        <?php endif; ?>

                        <td class="text-right fw-bold" style="color:<?= ($tab === 'pending' && $s['direction'] === 'owe') ? 'var(--accent)' : 'var(--primary-dark)' ?>;">
                            ₹<?= number_format($s['amount_owed'], 2) ?>
                        </td>

                        <?php if ($tab === 'pending'): ?>
                        <td>
                           <?php if ($tab === 'pending'): ?>
    <button class="btn btn-sm btn-primary" onclick="confirmSettle(<?= $s['split_id'] ?>)">
        Settle ✓
    </button>
<?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>

</div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

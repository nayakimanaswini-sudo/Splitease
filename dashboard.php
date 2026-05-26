<?php
// ============================================================
// dashboard.php - Main Dashboard
// ============================================================
session_start();

// Protect page — redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: /splitease/login.php');
    exit;
}

require_once 'includes/db.php';

$user_id = $_SESSION['user_id'];

// ── Total amount this user OWES (pending splits where others paid) ──
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(es.amount_owed), 0) AS total_owed
    FROM expense_splits es
    JOIN expenses e ON es.expense_id = e.expense_id
    WHERE es.user_id = ? AND e.paid_by != ? AND es.status = 'PENDING'
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$total_owed = $stmt->get_result()->fetch_assoc()['total_owed'];
$stmt->close();

// ── Total amount others OWE this user (pending splits of expenses this user paid) ──
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(es.amount_owed), 0) AS total_receive
    FROM expense_splits es
    JOIN expenses e ON es.expense_id = e.expense_id
    WHERE e.paid_by = ? AND es.user_id != ? AND es.status = 'PENDING'
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$total_receive = $stmt->get_result()->fetch_assoc()['total_receive'];
$stmt->close();

// ── Total groups user is a member of ──
$stmt = $conn->prepare("
    SELECT COUNT(*) AS group_count
    FROM group_members WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$group_count = $stmt->get_result()->fetch_assoc()['group_count'];
$stmt->close();

// ── Total expenses across all user's groups ──
$stmt = $conn->prepare("
    SELECT COUNT(*) AS expense_count
    FROM expenses e
    JOIN group_members gm ON e.group_id = gm.group_id
    WHERE gm.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$expense_count = $stmt->get_result()->fetch_assoc()['expense_count'];
$stmt->close();

// ── Recent expenses (last 5) in user's groups ──
$stmt = $conn->prepare("
    SELECT e.expense_id, e.description, e.total_amount, e.created_at,
           u.name AS paid_by_name, g.group_name
    FROM expenses e
    JOIN group_members gm ON e.group_id = gm.group_id
    JOIN users u ON e.paid_by = u.user_id
    JOIN groups_table g ON e.group_id = g.group_id
    WHERE gm.user_id = ?
    ORDER BY e.created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_expenses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── User's groups ──
$stmt = $conn->prepare("
    SELECT g.group_id, g.group_name, g.created_at,
           COUNT(DISTINCT gm2.user_id) AS member_count,
           COUNT(DISTINCT e.expense_id) AS expense_count
    FROM group_members gm
    JOIN groups_table g ON gm.group_id = g.group_id
    LEFT JOIN group_members gm2 ON g.group_id = gm2.group_id
    LEFT JOIN expenses e ON g.group_id = e.group_id
    WHERE gm.user_id = ?
    GROUP BY g.group_id
    ORDER BY g.created_at DESC
    LIMIT 6
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$my_groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Pending balances: who owes me or I owe ──
$stmt = $conn->prepare("
    SELECT
        CASE WHEN e.paid_by = ? THEN es.user_id ELSE e.paid_by END AS other_user_id,
        u.name AS other_name,
        CASE WHEN e.paid_by = ? THEN 'receive' ELSE 'owe' END AS direction,
        SUM(es.amount_owed) AS total_amount
    FROM expense_splits es
    JOIN expenses e ON es.expense_id = e.expense_id
    JOIN users u ON u.user_id = CASE WHEN e.paid_by = ? THEN es.user_id ELSE e.paid_by END
    WHERE (es.user_id = ? OR e.paid_by = ?)
      AND es.user_id != e.paid_by
      AND es.status = 'PENDING'
      AND NOT (es.user_id = ? AND e.paid_by = ?)
    GROUP BY other_user_id, direction
    ORDER BY total_amount DESC
    LIMIT 8
");
$stmt->bind_param("iiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$balances = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">👋 Hello, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?>!</h1>
            <p class="page-subtitle">Here's your expense overview for today</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="/splitease/groups/create.php" class="btn btn-secondary">+ New Group</a>
            <a href="/splitease/expenses/add.php" class="btn btn-primary">+ Add Expense</a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="stats-grid">
        <div class="stat-card red">
            <div class="stat-icon">💳</div>
            <div class="stat-label">You Owe</div>
            <div class="stat-value negative">₹<?= number_format($total_owed, 2) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon">💰</div>
            <div class="stat-label">You'll Receive</div>
            <div class="stat-value positive">₹<?= number_format($total_receive, 2) ?></div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon">👥</div>
            <div class="stat-label">Your Groups</div>
            <div class="stat-value"><?= $group_count ?></div>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon">🧾</div>
            <div class="stat-label">Total Expenses</div>
            <div class="stat-value"><?= $expense_count ?></div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid-2" style="gap:24px;">

        <!-- Recent Expenses -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">🧾 Recent Expenses</h2>
                <a href="/splitease/expenses/list.php" class="btn btn-sm btn-secondary">View All</a>
            </div>
            <?php if (empty($recent_expenses)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🧾</div>
                    <h3>No expenses yet</h3>
                    <p>Add your first shared expense to get started.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Group</th>
                            <th>Paid By</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recent_expenses as $exp): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($exp['description']) ?></strong><br>
                                <span class="text-muted"><?= date('d M Y', strtotime($exp['created_at'])) ?></span>
                            </td>
                            <td><?= htmlspecialchars($exp['group_name']) ?></td>
                            <td><?= htmlspecialchars($exp['paid_by_name']) ?></td>
                            <td class="text-right fw-bold">₹<?= number_format($exp['total_amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Balances -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">⚖️ Pending Balances</h2>
                <a href="/splitease/settlements/list.php" class="btn btn-sm btn-secondary">Settle Up</a>
            </div>
            <div class="card-body">
            <?php if (empty($balances)): ?>
                <div class="empty-state" style="padding:30px 0;">
                    <div class="empty-icon">🎉</div>
                    <h3>All settled!</h3>
                    <p>No pending balances. You're all clear.</p>
                </div>
            <?php else: ?>
                <div class="balance-list">
                <?php foreach ($balances as $bal): ?>
                    <div class="balance-item">
                        <div class="balance-info">
                            <div class="balance-who">
                                <?php if ($bal['direction'] === 'owe'): ?>
                                    You owe <strong><?= htmlspecialchars($bal['other_name']) ?></strong>
                                <?php else: ?>
                                    <strong><?= htmlspecialchars($bal['other_name']) ?></strong> owes you
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="balance-amount <?= $bal['direction'] === 'owe' ? 'owe' : 'receive' ?>">
                            ₹<?= number_format($bal['total_amount'], 2) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- My Groups -->
    <div style="margin-top:32px;">
        <div class="d-flex align-center gap-2 mb-2" style="margin-bottom:20px;">
            <h2 class="card-title" style="font-size:1.1rem;">👥 Your Groups</h2>
            <a href="/splitease/groups/list.php" class="btn btn-sm btn-secondary ms-auto">View All</a>
        </div>

        <?php if (empty($my_groups)): ?>
            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon">👥</div>
                    <h3>No groups yet</h3>
                    <p>Create a group to start splitting expenses.</p>
                    <a href="/splitease/groups/create.php" class="btn btn-primary mt-2" style="margin-top:16px;">Create Group</a>
                </div>
            </div>
        <?php else: ?>
            <div class="groups-grid">
            <?php
            $icons = ['🏖️','🍕','🏠','✈️','🎉','🚗','⚽','🎮'];
            foreach ($my_groups as $i => $group):
                $icon = $icons[$i % count($icons)];
            ?>
                <a href="/splitease/groups/view.php?id=<?= $group['group_id'] ?>" class="group-card">
                    <div class="group-icon"><?= $icon ?></div>
                    <h3><?= htmlspecialchars($group['group_name']) ?></h3>
                    <div class="group-meta">Created <?= date('d M Y', strtotime($group['created_at'])) ?></div>
                    <div class="group-stats">
                        <div class="group-stat">
                            <strong><?= $group['member_count'] ?></strong>
                            Members
                        </div>
                        <div class="group-stat">
                            <strong><?= $group['expense_count'] ?></strong>
                            Expenses
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div><!-- /container -->
</div><!-- /page-wrapper -->

<script src="/splitease/js/app.js"></script>
</body>
</html>

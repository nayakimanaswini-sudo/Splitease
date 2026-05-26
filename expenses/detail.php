<?php
// ============================================================
// expenses/detail.php - Expense Detail with Split Breakdown
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id    = $_SESSION['user_id'];
$expense_id = (int)($_GET['id'] ?? 0);

if (!$expense_id) { header('Location: /splitease/expenses/list.php'); exit; }

// Fetch expense (only if user is in the group)
$stmt = $conn->prepare("
    SELECT e.*, u.name AS paid_by_name, g.group_name, g.group_id
    FROM expenses e
    JOIN users u ON e.paid_by = u.user_id
    JOIN groups_table g ON e.group_id = g.group_id
    JOIN group_members gm ON e.group_id = gm.group_id
    WHERE e.expense_id = ? AND gm.user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $expense_id, $user_id);
$stmt->execute();
$expense = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$expense) { header('Location: /splitease/expenses/list.php'); exit; }

// Fetch all splits for this expense
$stmt = $conn->prepare("
    SELECT es.split_id, es.amount_owed, es.status, es.settled_at,
           u.user_id, u.name
    FROM expense_splits es
    JOIN users u ON es.user_id = u.user_id
    WHERE es.expense_id = ?
    ORDER BY u.name
");
$stmt->bind_param("i", $expense_id);
$stmt->execute();
$splits = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pending_count  = count(array_filter($splits, fn($s) => $s['status'] === 'PENDING'));
$settled_count  = count(array_filter($splits, fn($s) => $s['status'] === 'SETTLED'));
$success        = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($expense['description']) ?> – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">🧾 <?= htmlspecialchars($expense['description']) ?></h1>
            <p class="page-subtitle">
                In <a href="/splitease/groups/view.php?id=<?= $expense['group_id'] ?>" style="color:var(--primary-dark);font-weight:600;"><?= htmlspecialchars($expense['group_name']) ?></a>
                · Added <?= date('d M Y, g:i A', strtotime($expense['created_at'])) ?>
            </p>
        </div>
        <a href="/splitease/expenses/list.php" class="btn btn-secondary">← Expenses</a>
    </div>

    <?php if ($success === 'added'): ?>
        <div class="alert alert-success">✅ Expense added and split calculated successfully!</div>
    <?php elseif ($success === 'settled'): ?>
        <div class="alert alert-success">✅ Payment marked as settled!</div>
    <?php endif; ?>

    <!-- Expense Summary Cards -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:28px;">
        <div class="stat-card green">
            <div class="stat-icon">💸</div>
            <div class="stat-label">Total Amount</div>
            <div class="stat-value">₹<?= number_format($expense['total_amount'], 2) ?></div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon">👤</div>
            <div class="stat-label">Paid By</div>
            <div class="stat-value" style="font-size:1.1rem;"><?= htmlspecialchars($expense['paid_by_name']) ?></div>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon">🔢</div>
            <div class="stat-label">Split Among</div>
            <div class="stat-value"><?= count($splits) ?> people</div>
        </div>
        <div class="stat-card <?= $pending_count > 0 ? 'red' : 'green' ?>">
            <div class="stat-icon"><?= $pending_count > 0 ? '⏳' : '✅' ?></div>
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?= $pending_count ?> / <?= count($splits) ?></div>
        </div>
    </div>

    <!-- Split Details -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">💳 Split Breakdown</h2>
            <div style="display:flex;gap:8px;">
                <span class="badge badge-settled">✅ <?= $settled_count ?> settled</span>
                <?php if ($pending_count > 0): ?>
                    <span class="badge badge-pending">⏳ <?= $pending_count ?> pending</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th class="text-right">Amount Owed</th>
                    <th>Status</th>
                    <th>Settled On</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($splits as $split): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:32px;height:32px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.8rem;flex-shrink:0;">
                                <?= strtoupper(substr($split['name'], 0, 1)) ?>
                            </div>
                            <div>
                                <strong><?= htmlspecialchars($split['name']) ?></strong>
                                <?= $split['user_id'] == $user_id ? ' <span class="badge badge-info">You</span>' : '' ?>
                                <?= $split['user_id'] == $expense['paid_by'] ? ' <span class="badge badge-settled">Payer</span>' : '' ?>
                            </div>
                        </div>
                    </td>
                    <td class="text-right fw-bold">₹<?= number_format($split['amount_owed'], 2) ?></td>
                    <td>
                        <?php if ($split['status'] === 'SETTLED'): ?>
                            <span class="badge badge-settled">✅ Settled</span>
                        <?php else: ?>
                            <span class="badge badge-pending">⏳ Pending</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted">
                        <?= $split['settled_at'] ? date('d M Y', strtotime($split['settled_at'])) : '—' ?>
                    </td>
                    <td>
                        <?php if ($split['status'] === 'PENDING'): ?>
                            <?php
                            // Allow settling if: logged-in user is the one who owes, OR the payer
                            $can_settle = ($split['user_id'] == $user_id || $expense['paid_by'] == $user_id);
                            ?>
                            <?php if ($can_settle): ?>
                                <button
                                    class="btn btn-sm btn-primary"
                                    onclick="confirmSettle(<?= $split['split_id'] ?>)"
                                >Mark Settled</button>
                            <?php else: ?>
                                <span class="text-muted" style="font-size:0.8rem;">—</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <!-- Per person summary -->
        <?php if (!empty($splits)): ?>
        <div style="padding:16px 24px;border-top:1px solid var(--slate-200);background:var(--primary-light);">
            <p style="font-size:0.875rem;color:var(--primary-dark);font-weight:600;">
                💡 Equal split: ₹<?= number_format($expense['total_amount'] / count($splits), 2) ?> per person
                (₹<?= number_format($expense['total_amount'], 2) ?> ÷ <?= count($splits) ?> people)
            </p>
        </div>
        <?php endif; ?>
    </div>

</div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

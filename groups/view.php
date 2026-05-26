<?php
// ============================================================
// groups/view.php - View a single group's details
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id  = $_SESSION['user_id'];
$group_id = (int)($_GET['id'] ?? 0);

if (!$group_id) { header('Location: /splitease/groups/list.php'); exit; }

// Verify user is a member of this group
$stmt = $conn->prepare("SELECT gm.id FROM group_members gm WHERE gm.group_id = ? AND gm.user_id = ?");
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
$check = $stmt->get_result();
if ($check->num_rows === 0) { header('Location: /splitease/groups/list.php'); exit; }
$stmt->close();

// Fetch group info
$stmt = $conn->prepare("
    SELECT g.*, u.name AS creator_name
    FROM groups_table g
    JOIN users u ON g.created_by = u.user_id
    WHERE g.group_id = ?
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group) { header('Location: /splitease/groups/list.php'); exit; }

// Fetch group members
$stmt = $conn->prepare("
    SELECT u.user_id, u.name, u.email
    FROM group_members gm
    JOIN users u ON gm.user_id = u.user_id
    WHERE gm.group_id = ?
    ORDER BY u.name
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch all users NOT in the group (for adding members)
$member_ids_list = array_column($members, 'user_id');
$placeholders    = implode(',', array_fill(0, count($member_ids_list), '?'));
$types           = str_repeat('i', count($member_ids_list));
$stmt = $conn->prepare("SELECT user_id, name, email FROM users WHERE user_id NOT IN ($placeholders) ORDER BY name");
$stmt->bind_param($types, ...$member_ids_list);
$stmt->execute();
$available_users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch group expenses
$stmt = $conn->prepare("
    SELECT e.*, u.name AS paid_by_name
    FROM expenses e
    JOIN users u ON e.paid_by = u.user_id
    WHERE e.group_id = ?
    ORDER BY e.created_at DESC
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$expenses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle add member form
$add_error   = '';
$add_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {
    $new_user_id = (int)($_POST['new_user_id'] ?? 0);

    if ($new_user_id <= 0) {
        $add_error = 'Please select a user.';
    } else {
        $stmt = $conn->prepare("INSERT IGNORE INTO group_members (group_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $group_id, $new_user_id);

        if ($stmt->execute() && $conn->affected_rows > 0) {
            $add_success = 'Member added successfully!';
            header('Location: /splitease/groups/view.php?id=' . $group_id . '&success=member_added');
            exit;
        } else {
            $add_error = 'Could not add member (they may already be in this group).';
        }
        $stmt->close();
    }
}

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($group['group_name']) ?> – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">📁 <?= htmlspecialchars($group['group_name']) ?></h1>
            <p class="page-subtitle">
                Created by <?= htmlspecialchars($group['creator_name']) ?> · <?= date('d M Y', strtotime($group['created_at'])) ?>
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="/splitease/groups/list.php" class="btn btn-secondary">← Groups</a>
            <a href="/splitease/expenses/add.php?group_id=<?= $group_id ?>" class="btn btn-primary">+ Add Expense</a>
        </div>
    </div>

    <?php if ($success === 'created'): ?>
        <div class="alert alert-success">✅ Group created successfully! Now add some expenses.</div>
    <?php elseif ($success === 'member_added'): ?>
        <div class="alert alert-success">✅ Member added to the group!</div>
    <?php endif; ?>

    <?php if ($add_error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($add_error) ?></div>
    <?php endif; ?>

    <div class="grid-2">

        <!-- Members Panel -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">👥 Members (<?= count($members) ?>)</h2>
            </div>
            <div class="card-body">
                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:20px;">
                <?php foreach ($members as $m): ?>
                    <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:var(--slate-100);border-radius:var(--radius-sm);">
                        <div style="width:36px;height:36px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.85rem;font-family:var(--font-display);flex-shrink:0;">
                            <?= strtoupper(substr($m['name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($m['name']) ?></div>
                            <div style="font-size:0.75rem;color:var(--slate-400);"><?= htmlspecialchars($m['email']) ?></div>
                        </div>
                        <?php if ($m['user_id'] == $group['created_by']): ?>
                            <span class="badge badge-info ms-auto">Creator</span>
                        <?php endif; ?>
                        <?php if ($m['user_id'] == $user_id && $m['user_id'] != $group['created_by']): ?>
                            <span class="badge badge-settled ms-auto">You</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                </div>

                <!-- Add Member Form -->
                <?php if (!empty($available_users)): ?>
                    <div style="border-top:1px solid var(--slate-200);padding-top:16px;">
                        <div class="card-title" style="font-size:0.9rem;margin-bottom:12px;">+ Add Member</div>
                        <form method="POST">
                            <div style="display:flex;gap:8px;">
                                <select name="new_user_id" class="form-control" style="flex:1;">
                                    <option value="">Select user…</option>
                                    <?php foreach ($available_users as $u): ?>
                                        <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['email']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="add_member" class="btn btn-primary btn-sm">Add</button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <p class="text-muted" style="margin-top:12px;font-size:0.8rem;">All registered users are already in this group.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Expenses Panel -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">🧾 Expenses (<?= count($expenses) ?>)</h2>
                <a href="/splitease/expenses/add.php?group_id=<?= $group_id ?>" class="btn btn-sm btn-primary">+ Add</a>
            </div>
            <?php if (empty($expenses)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🧾</div>
                    <h3>No expenses yet</h3>
                    <p>Add your first expense to this group.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Paid By</th>
                            <th class="text-right">Amount</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($expenses as $exp): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($exp['description']) ?></strong><br>
                                <span class="text-muted"><?= date('d M Y', strtotime($exp['created_at'])) ?></span>
                            </td>
                            <td><?= htmlspecialchars($exp['paid_by_name']) ?></td>
                            <td class="text-right fw-bold" style="color:var(--primary-dark);">₹<?= number_format($exp['total_amount'], 2) ?></td>
                            <td>
                                <a href="/splitease/expenses/detail.php?id=<?= $exp['expense_id'] ?>" class="btn btn-sm btn-secondary">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <!-- Summary -->
                <div style="padding:16px 24px;border-top:1px solid var(--slate-200);display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:0.875rem;color:var(--slate-500);">Total group spend</span>
                    <span style="font-family:var(--font-display);font-weight:800;font-size:1.1rem;color:var(--slate-900);">
                        ₹<?= number_format(array_sum(array_column($expenses, 'total_amount')), 2) ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

    </div>

</div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

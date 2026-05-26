<?php
// ============================================================
// expenses/add.php - Add a new expense
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id = $_SESSION['user_id'];

$error      = '';
$preselect_group = (int)($_GET['group_id'] ?? 0);

// Fetch groups the user belongs to
$stmt = $conn->prepare("
    SELECT g.group_id, g.group_name
    FROM group_members gm
    JOIN groups_table g ON gm.group_id = g.group_id
    WHERE gm.user_id = ?
    ORDER BY g.group_name
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle group selection to load members dynamically (or via selected group_id)
$selected_group_id = (int)($_POST['group_id'] ?? $preselect_group);
$group_members     = [];

if ($selected_group_id > 0) {
    $stmt = $conn->prepare("
        SELECT u.user_id, u.name
        FROM group_members gm
        JOIN users u ON gm.user_id = u.user_id
        WHERE gm.group_id = ?
        ORDER BY u.name
    ");
    $stmt->bind_param("i", $selected_group_id);
    $stmt->execute();
    $group_members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_expense'])) {
    $group_id    = (int)($_POST['group_id'] ?? 0);
    $paid_by     = (int)($_POST['paid_by'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $amount      = (float)($_POST['total_amount'] ?? 0);
    $split_with  = array_map('intval', $_POST['members'] ?? []);

    // Validation
    if ($group_id <= 0 || $paid_by <= 0 || empty($description) || $amount <= 0 || count($split_with) < 2) {
        $error = 'Please fill all fields and select at least 2 members to split with.';
    } else {
        // Calculate equal split amount
        $split_amount = round($amount / count($split_with), 2);

        // Begin transaction for data integrity
        $conn->begin_transaction();

        try {
            // Insert expense
            $stmt = $conn->prepare("INSERT INTO expenses (group_id, paid_by, description, total_amount) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iisd", $group_id, $paid_by, $description, $amount);
            $stmt->execute();
            $expense_id = $conn->insert_id;
            $stmt->close();

            // Insert split records for each selected member
            $stmt2 = $conn->prepare("INSERT INTO expense_splits (expense_id, user_id, amount_owed, status) VALUES (?, ?, ?, ?)");

            foreach ($split_with as $member_id) {
                // Payer's own split is auto-settled
                $status = ($member_id === $paid_by) ? 'SETTLED' : 'PENDING';
                $stmt2->bind_param("iiis", $expense_id, $member_id, $split_amount, $status);
                $stmt2->execute();
            }
            $stmt2->close();

            $conn->commit();
            header('Location: /splitease/expenses/detail.php?id=' . $expense_id . '&success=added');
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to add expense. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Expense – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">🧾 Add Expense</h1>
            <p class="page-subtitle">Record a shared expense and split it equally</p>
        </div>
        <a href="/splitease/expenses/list.php" class="btn btn-secondary">← Back</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:680px;">
        <div class="card-header">
            <h2 class="card-title">💸 New Expense</h2>
        </div>
        <div class="card-body">
            <form method="POST" onsubmit="return validateExpenseForm()">

                <!-- Group Selection -->
                <div class="form-group">
                    <label class="form-label" for="group_id">Group <span style="color:var(--accent)">*</span></label>
                    <select
                        id="group_id"
                        name="group_id"
                        class="form-control"
                        onchange="this.form.submit()"
                        required
                    >
                        <option value="">— Select a group —</option>
                        <?php foreach ($user_groups as $g): ?>
                            <option value="<?= $g['group_id'] ?>" <?= $selected_group_id == $g['group_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['group_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($selected_group_id > 0 && !empty($group_members)): ?>

                <!-- Description -->
                <div class="form-group">
                    <label class="form-label" for="description">Description <span style="color:var(--accent)">*</span></label>
                    <input
                        type="text"
                        id="description"
                        name="description"
                        class="form-control"
                        placeholder="e.g. Dinner at restaurant, Hotel booking..."
                        value="<?= htmlspecialchars($_POST['description'] ?? '') ?>"
                        maxlength="255"
                        required
                    >
                </div>

                <!-- Amount -->
                <div class="form-group">
                    <label class="form-label" for="total_amount">Total Amount (₹) <span style="color:var(--accent)">*</span></label>
                    <input
                        type="number"
                        id="total_amount"
                        name="total_amount"
                        class="form-control"
                        placeholder="0.00"
                        step="0.01"
                        min="0.01"
                        value="<?= htmlspecialchars($_POST['total_amount'] ?? '') ?>"
                        required
                    >
                </div>

                <!-- Paid By -->
                <div class="form-group">
                    <label class="form-label" for="paid_by">Paid By <span style="color:var(--accent)">*</span></label>
                    <select id="paid_by" name="paid_by" class="form-control" required>
                        <option value="">— Who paid? —</option>
                        <?php foreach ($group_members as $m): ?>
                            <option value="<?= $m['user_id'] ?>"
                                <?= (($_POST['paid_by'] ?? $user_id) == $m['user_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['name']) ?>
                                <?= $m['user_id'] == $user_id ? '(You)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Split Among -->
                <div class="form-group">
                    <label class="form-label">Split Among <span style="color:var(--accent)">*</span></label>
                    <div class="form-hint" style="margin-bottom:10px;">Select members to split the expense with (equal split)</div>

                    <div style="margin-bottom:10px;">
                        <label style="font-size:0.82rem;cursor:pointer;">
                            <input type="checkbox" onchange="selectAllMembers(this.checked)" style="accent-color:var(--primary);">
                            Select All Members
                        </label>
                    </div>

                    <div class="checkbox-grid">
                    <?php foreach ($group_members as $m): ?>
                        <label class="checkbox-item">
                            <input
                                type="checkbox"
                                name="members[]"
                                value="<?= $m['user_id'] ?>"
                                <?= in_array($m['user_id'], $_POST['members'] ?? array_column($group_members, 'user_id')) ? 'checked' : '' ?>
                            >
                            <div>
                                <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($m['name']) ?></div>
                                <?= $m['user_id'] == $user_id ? '<div style="font-size:0.72rem;color:var(--primary-dark);">You</div>' : '' ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                    </div>

                    <!-- Error placeholder for member validation -->
                    <div id="members_error" class="form-error" style="display:none;"></div>
                </div>

                <!-- Live Split Preview -->
                <div id="splitPreview">
                    <p>💡 Split: <span id="previewText"></span></p>
                </div>

                <div style="display:flex;gap:12px;margin-top:28px;">
                    <button type="submit" name="submit_expense" class="btn btn-primary">Add Expense →</button>
                    <a href="/splitease/expenses/list.php" class="btn btn-secondary">Cancel</a>
                </div>

                <?php elseif ($selected_group_id > 0 && empty($group_members)): ?>
                    <div class="alert alert-danger">This group has no members. <a href="/splitease/groups/view.php?id=<?= $selected_group_id ?>">Add members first</a>.</div>
                <?php else: ?>
                    <div class="alert alert-danger" style="display:none;"></div>
                    <p class="text-muted">← Select a group to see members and add an expense.</p>
                <?php endif; ?>

            </form>
        </div>
    </div>

</div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

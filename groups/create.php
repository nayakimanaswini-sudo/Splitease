<?php
// ============================================================
// groups/create.php - Create a new group
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id = $_SESSION['user_id'];

$error = '';

// Fetch all users to select members (excluding current user)
$stmt = $conn->prepare("SELECT user_id, name, email FROM users WHERE user_id != ? ORDER BY name");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$all_users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_name    = trim($_POST['group_name'] ?? '');
    $member_ids    = $_POST['members'] ?? [];   // Array of user_ids to add

    if (strlen($group_name) < 2) {
        $error = 'Group name must be at least 2 characters.';
    } else {
        // Create group
        $stmt = $conn->prepare("INSERT INTO groups_table (group_name, created_by) VALUES (?, ?)");
        $stmt->bind_param("si", $group_name, $user_id);

        if ($stmt->execute()) {
            $new_group_id = $conn->insert_id;
            $stmt->close();

            // Add creator as a member
            $stmt2 = $conn->prepare("INSERT IGNORE INTO group_members (group_id, user_id) VALUES (?, ?)");
            $stmt2->bind_param("ii", $new_group_id, $user_id);
            $stmt2->execute();
            $stmt2->close();

            // Add selected members
            foreach ($member_ids as $mid) {
                $mid = (int) $mid;
                if ($mid > 0) {
                    $stmt3 = $conn->prepare("INSERT IGNORE INTO group_members (group_id, user_id) VALUES (?, ?)");
                    $stmt3->bind_param("ii", $new_group_id, $mid);
                    $stmt3->execute();
                    $stmt3->close();
                }
            }

            header('Location: /splitease/groups/view.php?id=' . $new_group_id . '&success=created');
            exit;
        } else {
            $error = 'Failed to create group. Please try again.';
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Group – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">Create Group</h1>
            <p class="page-subtitle">Set up a new group and add members</p>
        </div>
        <a href="/splitease/groups/list.php" class="btn btn-secondary">← Back</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:600px;">
        <div class="card-header">
            <h2 class="card-title">👥 New Group</h2>
        </div>
        <div class="card-body">
            <form method="POST" onsubmit="return validateGroupForm()">

                <div class="form-group">
                    <label class="form-label" for="group_name">Group Name <span style="color:var(--accent)">*</span></label>
                    <input
                        type="text"
                        id="group_name"
                        name="group_name"
                        class="form-control"
                        placeholder="e.g. Goa Trip, Office Lunch Club"
                        value="<?= htmlspecialchars($_POST['group_name'] ?? '') ?>"
                        maxlength="150"
                    >
                    <div class="form-hint">Give your group a memorable name</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Add Members</label>
                    <div class="form-hint" style="margin-bottom:10px;">You will be added automatically. Select others to include.</div>

                    <?php if (empty($all_users)): ?>
                        <div class="alert alert-danger">No other users found. <a href="/splitease/register.php">Register more accounts</a> first.</div>
                    <?php else: ?>
                        <!-- Select All toggle -->
                        <div style="margin-bottom:10px;">
                            <label style="font-size:0.82rem;cursor:pointer;">
                                <input type="checkbox" onchange="selectAllMembers(this.checked)" style="accent-color:var(--primary);">
                                Select All
                            </label>
                        </div>
                        <div class="checkbox-grid">
                        <?php foreach ($all_users as $u): ?>
                            <label class="checkbox-item">
                                <input
                                    type="checkbox"
                                    name="members[]"
                                    value="<?= $u['user_id'] ?>"
                                    <?= in_array($u['user_id'], $_POST['members'] ?? []) ? 'checked' : '' ?>
                                >
                                <div>
                                    <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($u['name']) ?></div>
                                    <div style="font-size:0.75rem;color:var(--slate-400);"><?= htmlspecialchars($u['email']) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="display:flex;gap:12px;margin-top:24px;">
                    <button type="submit" class="btn btn-primary">Create Group →</button>
                    <a href="/splitease/groups/list.php" class="btn btn-secondary">Cancel</a>
                </div>

            </form>
        </div>
    </div>

</div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

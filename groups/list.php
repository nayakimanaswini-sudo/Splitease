<?php
// ============================================================
// groups/list.php - List all groups the user belongs to
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /splitease/login.php'); exit; }

require_once '../includes/db.php';
$user_id = $_SESSION['user_id'];

// Fetch all groups where user is a member
$stmt = $conn->prepare("
    SELECT g.group_id, g.group_name, g.created_at,
           u.name AS creator_name,
           COUNT(DISTINCT gm2.user_id) AS member_count,
           COUNT(DISTINCT e.expense_id) AS expense_count,
           COALESCE(SUM(e.total_amount), 0) AS total_spent
    FROM group_members gm
    JOIN groups_table g ON gm.group_id = g.group_id
    JOIN users u ON g.created_by = u.user_id
    LEFT JOIN group_members gm2 ON g.group_id = gm2.group_id
    LEFT JOIN expenses e ON g.group_id = e.group_id
    WHERE gm.user_id = ?
    GROUP BY g.group_id
    ORDER BY g.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$success = $_GET['success'] ?? '';
$icons   = ['🏖️','🍕','🏠','✈️','🎉','🚗','⚽','🎮','🏔️','🎸'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Groups – SplitEase</title>
    <link rel="stylesheet" href="/splitease/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">👥 Your Groups</h1>
            <p class="page-subtitle"><?= count($groups) ?> group<?= count($groups) !== 1 ? 's' : '' ?> total</p>
        </div>
        <a href="/splitease/groups/create.php" class="btn btn-primary">+ Create Group</a>
    </div>

    <?php if ($success === 'created'): ?>
        <div class="alert alert-success">✅ Group created successfully!</div>
    <?php elseif ($success === 'member_added'): ?>
        <div class="alert alert-success">✅ Member added successfully!</div>
    <?php endif; ?>

    <?php if (empty($groups)): ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-icon">👥</div>
                <h3>No groups yet</h3>
                <p>Create your first group to start splitting expenses.</p>
                <a href="/splitease/groups/create.php" class="btn btn-primary" style="margin-top:20px;">Create Group</a>
            </div>
        </div>
    <?php else: ?>
        <div class="groups-grid">
        <?php foreach ($groups as $i => $group): $icon = $icons[$i % count($icons)]; ?>
            <div class="group-card" onclick="window.location='/splitease/groups/view.php?id=<?= $group['group_id'] ?>'">
                <div class="group-icon"><?= $icon ?></div>
                <h3><?= htmlspecialchars($group['group_name']) ?></h3>
                <div class="group-meta">By <?= htmlspecialchars($group['creator_name']) ?> · <?= date('d M Y', strtotime($group['created_at'])) ?></div>
                <div class="group-stats">
                    <div class="group-stat">
                        <strong><?= $group['member_count'] ?></strong>
                        Members
                    </div>
                    <div class="group-stat">
                        <strong><?= $group['expense_count'] ?></strong>
                        Expenses
                    </div>
                    <div class="group-stat">
                        <strong>₹<?= number_format($group['total_spent'], 0) ?></strong>
                        Total
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>
</div>
<script src="/splitease/js/app.js"></script>
</body>
</html>

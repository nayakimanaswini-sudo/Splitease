<?php
// ============================================================
// includes/navbar.php
// Top navigation bar shown on all authenticated pages
// ============================================================
?>
<nav class="navbar">
    <div class="nav-brand">
        <span class="brand-icon">💸</span>
        <span class="brand-name">SplitEase</span>
    </div>
    <div class="nav-links">
        <a href="/splitease/dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <span>🏠</span> Dashboard
        </a>
        <a href="/splitease/groups/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'groups') !== false ? 'active' : '' ?>">
            <span>👥</span> Groups
        </a>
        <a href="/splitease/expenses/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'expenses') !== false ? 'active' : '' ?>">
            <span>🧾</span> Expenses
        </a>
        <a href="/splitease/settlements/list.php" class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'settlements') !== false ? 'active' : '' ?>">
            <span>✅</span> Settlements
        </a>
    </div>
    <div class="nav-user">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
        <span class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <a href="/splitease/logout.php" class="btn-logout">Logout</a>
    </div>
    <button class="nav-toggle" onclick="toggleMobileNav()">☰</button>
</nav>
<div class="mobile-nav" id="mobileNav">
    <a href="/splitease/dashboard.php">🏠 Dashboard</a>
    <a href="/splitease/groups/list.php">👥 Groups</a>
    <a href="/splitease/expenses/list.php">🧾 Expenses</a>
    <a href="/splitease/settlements/list.php">✅ Settlements</a>
    <a href="/splitease/logout.php" style="color:#e53e3e;">🚪 Logout</a>
</div>

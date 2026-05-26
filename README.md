# SplitEase – Setup & Run Instructions
## Built for XAMPP (Apache + MySQL + PHP)

---

## 📁 Folder Structure

```
splitease/
├── index.php               → Entry point (auto-redirects)
├── login.php               → Login page
├── register.php            → Registration page
├── logout.php              → Logout (clears session)
├── dashboard.php           → Main dashboard
├── database.sql            → Full DB schema + sample data
│
├── groups/
│   ├── list.php            → All groups
│   ├── create.php          → Create new group
│   └── view.php            → Group detail + members + expenses
│
├── expenses/
│   ├── list.php            → All expenses with filter
│   ├── add.php             → Add new expense + auto-split
│   └── detail.php          → Expense detail + split breakdown
│
├── settlements/
│   ├── list.php            → Pending & settled balances
│   └── settle.php          → Mark split as settled (action)
│
├── includes/
│   ├── db.php              → MySQL connection (configure here)
│   └── navbar.php          → Navigation bar component
│
├── css/
│   └── style.css           → Full stylesheet
│
└── js/
    └── app.js              → Validation + interactivity
```

---

## ⚙️ Step-by-Step Setup

### Step 1: Install & Start XAMPP

1. Download XAMPP from https://www.apachefriends.org/
2. Install and open the **XAMPP Control Panel**
3. Click **Start** next to **Apache** and **MySQL**
4. Both should show green "Running" status

---

### Step 2: Place Files

1. Navigate to your XAMPP folder:
   - **Windows:** `C:\xampp\htdocs\`
   - **macOS:** `/Applications/XAMPP/htdocs/`
   - **Linux:** `/opt/lampp/htdocs/`

2. Create a folder called `splitease` inside `htdocs`
3. Copy ALL project files into `htdocs/splitease/`

Your structure should be:
```
htdocs/
└── splitease/
    ├── index.php
    ├── login.php
    ├── dashboard.php
    ├── database.sql
    └── ... (all other files)
```

---

### Step 3: Create the Database

**Option A – Using phpMyAdmin (Easiest)**

1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** in the left sidebar
3. Enter database name: `splitwise_clone`
4. Click **Create**
5. Click the `splitwise_clone` database
6. Click the **"Import"** tab at the top
7. Click **"Choose File"** and select `splitease/database.sql`
8. Scroll down and click **"Import"**
9. You should see a success message ✅

**Option B – MySQL Command Line**

```bash
mysql -u root -p < /path/to/splitease/database.sql
```

---

### Step 4: Configure Database Connection

Open `splitease/includes/db.php` in any text editor:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // ← Your MySQL username (default: root)
define('DB_PASS', '');           // ← Your MySQL password (default: empty in XAMPP)
define('DB_NAME', 'splitwise_clone');
```

> **Default XAMPP MySQL credentials:**
> - Username: `root`
> - Password: *(empty — leave blank)*

---

### Step 5: Run the Application

Open your browser and visit:

```
http://localhost/splitease/
```

This will redirect to the login page automatically.

---

## 🧪 Test with Demo Accounts

The `database.sql` file includes 4 sample users.
All passwords are: **`password`**

| Name | Email | Password |
|------|-------|----------|
| Alice Johnson | alice@example.com | password |
| Bob Smith | bob@example.com | password |
| Carol White | carol@example.com | password |
| David Lee | david@example.com | password |

> **Note:** The demo hint on the login page shows `password` as the password. The hash in the SQL is the bcrypt hash of the string `password` (not `password123`).

---

## 🔐 Security Notes

- Passwords are hashed using PHP's `password_hash()` with `PASSWORD_DEFAULT` (bcrypt)
- All SQL queries use **prepared statements** to prevent SQL injection
- Sessions are used for authentication — protected pages check `$_SESSION['user_id']`
- Input is sanitized with `htmlspecialchars()` on output

---

## 💡 Feature Summary

| Feature | Where |
|---------|-------|
| Register / Login | `register.php`, `login.php` |
| Dashboard overview | `dashboard.php` |
| Create & view groups | `groups/create.php`, `groups/view.php` |
| Add members to groups | `groups/view.php` (Add Member form) |
| Add shared expenses | `expenses/add.php` |
| Auto equal split | Calculated in `expenses/add.php` |
| View expense history | `expenses/list.php` |
| Expense split detail | `expenses/detail.php` |
| Pending balances | `settlements/list.php?tab=pending` |
| Settled history | `settlements/list.php?tab=settled` |
| Mark as settled | `settlements/settle.php` |
| Logout | `logout.php` |

---

## 🐛 Troubleshooting

**"Database Connection Failed"**
→ Make sure MySQL is running in XAMPP Control Panel
→ Check credentials in `includes/db.php`

**"Page not found" (404)**
→ Make sure the folder is named exactly `splitease` in `htdocs`
→ Visit `http://localhost/splitease/` (not `splitease.php`)

**"Table doesn't exist" error**
→ Re-import `database.sql` via phpMyAdmin

**Login doesn't work with demo accounts**
→ Make sure you imported the full `database.sql` (including INSERT statements)
→ Password is `password` (all lowercase, 8 characters)

---

## 📞 Quick Start Checklist

- [ ] XAMPP installed and Apache + MySQL running
- [ ] `splitease/` folder created in `htdocs/`
- [ ] All files copied into `htdocs/splitease/`
- [ ] `database.sql` imported via phpMyAdmin
- [ ] `includes/db.php` credentials verified
- [ ] Visit `http://localhost/splitease/`
- [ ] Login with `alice@example.com` / `password`

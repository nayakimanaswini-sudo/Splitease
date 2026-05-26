-- ============================================================
-- SplitEase Database Schema
-- Database: splitwise_clone
-- ============================================================

CREATE DATABASE IF NOT EXISTS splitwise_clone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE splitwise_clone;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: groups_table
-- ============================================================
CREATE TABLE IF NOT EXISTS groups_table (
    group_id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(150) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: group_members
-- ============================================================
CREATE TABLE IF NOT EXISTS group_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES groups_table(group_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_member (group_id, user_id)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: expenses
-- ============================================================
CREATE TABLE IF NOT EXISTS expenses (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    paid_by INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES groups_table(group_id) ON DELETE CASCADE,
    FOREIGN KEY (paid_by) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: expense_splits
-- ============================================================
CREATE TABLE IF NOT EXISTS expense_splits (
    split_id INT AUTO_INCREMENT PRIMARY KEY,
    expense_id INT NOT NULL,
    user_id INT NOT NULL,
    amount_owed DECIMAL(10, 2) NOT NULL,
    status ENUM('PENDING', 'SETTLED') DEFAULT 'PENDING',
    settled_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (expense_id) REFERENCES expenses(expense_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DUMMY DATA
-- Passwords are hashed versions of "password123"
-- ============================================================

INSERT INTO users (name, email, password) VALUES
('Alice Johnson', 'alice@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Bob Smith', 'bob@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Carol White', 'carol@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('David Lee', 'david@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO groups_table (group_name, created_by) VALUES
('Goa Trip 2025', 1),
('Office Lunch Club', 2),
('Apartment Mates', 1);

INSERT INTO group_members (group_id, user_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4),
(2, 1), (2, 2), (2, 3),
(3, 1), (3, 3), (3, 4);

INSERT INTO expenses (group_id, paid_by, description, total_amount) VALUES
(1, 1, 'Hotel Booking', 4800.00),
(1, 2, 'Cab from Airport', 1200.00),
(2, 2, 'Pizza Party', 960.00),
(3, 1, 'Electricity Bill', 1500.00);

-- Expense 1: ₹4800 / 4 members = ₹1200 each
INSERT INTO expense_splits (expense_id, user_id, amount_owed, status) VALUES
(1, 1, 1200.00, 'SETTLED'),
(1, 2, 1200.00, 'PENDING'),
(1, 3, 1200.00, 'PENDING'),
(1, 4, 1200.00, 'SETTLED');

-- Expense 2: ₹1200 / 4 members = ₹300 each
INSERT INTO expense_splits (expense_id, user_id, amount_owed, status) VALUES
(2, 1, 300.00, 'PENDING'),
(2, 2, 300.00, 'SETTLED'),
(2, 3, 300.00, 'PENDING'),
(2, 4, 300.00, 'PENDING');

-- Expense 3: ₹960 / 3 members = ₹320 each
INSERT INTO expense_splits (expense_id, user_id, amount_owed, status) VALUES
(3, 1, 320.00, 'PENDING'),
(3, 2, 320.00, 'SETTLED'),
(3, 3, 320.00, 'SETTLED');

-- Expense 4: ₹1500 / 3 members = ₹500 each
INSERT INTO expense_splits (expense_id, user_id, amount_owed, status) VALUES
(4, 1, 500.00, 'SETTLED'),
(4, 3, 500.00, 'PENDING'),
(4, 4, 500.00, 'PENDING');

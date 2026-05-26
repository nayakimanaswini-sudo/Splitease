// ============================================================
// SplitEase - Main JavaScript
// ============================================================

// ── Mobile Nav Toggle ──────────────────────────────────────
function toggleMobileNav() {
    const nav = document.getElementById('mobileNav');
    if (nav) nav.classList.toggle('open');
}

// ── Form Validation ────────────────────────────────────────

/**
 * Validates the registration form
 * Returns true if valid, false otherwise
 */
function validateRegisterForm() {
    const name     = document.getElementById('name');
    const email    = document.getElementById('email');
    const password = document.getElementById('password');
    const confirm  = document.getElementById('confirm_password');
    let valid = true;

    clearErrors();

    if (!name || name.value.trim().length < 2) {
        showError('name', 'Name must be at least 2 characters.');
        valid = false;
    }

    if (!email || !isValidEmail(email.value.trim())) {
        showError('email', 'Please enter a valid email address.');
        valid = false;
    }

    if (!password || password.value.length < 6) {
        showError('password', 'Password must be at least 6 characters.');
        valid = false;
    }

    if (confirm && password && confirm.value !== password.value) {
        showError('confirm_password', 'Passwords do not match.');
        valid = false;
    }

    return valid;
}

/**
 * Validates the login form
 */
function validateLoginForm() {
    const email    = document.getElementById('email');
    const password = document.getElementById('password');
    let valid = true;

    clearErrors();

    if (!email || !isValidEmail(email.value.trim())) {
        showError('email', 'Please enter a valid email address.');
        valid = false;
    }

    if (!password || password.value.length === 0) {
        showError('password', 'Please enter your password.');
        valid = false;
    }

    return valid;
}

/**
 * Validates the add expense form
 */
function validateExpenseForm() {
    const desc    = document.getElementById('description');
    const amount  = document.getElementById('total_amount');
    const paidBy  = document.getElementById('paid_by');
    const members = document.querySelectorAll('input[name="members[]"]:checked');
    let valid = true;

    clearErrors();

    if (!desc || desc.value.trim() === '') {
        showError('description', 'Please enter a description.');
        valid = false;
    }

    if (!amount || isNaN(parseFloat(amount.value)) || parseFloat(amount.value) <= 0) {
        showError('total_amount', 'Please enter a valid amount greater than 0.');
        valid = false;
    }

    if (!paidBy || paidBy.value === '') {
        showError('paid_by', 'Please select who paid.');
        valid = false;
    }

    if (members.length < 2) {
        showError('members_error', 'Please select at least 2 members to split with.');
        valid = false;
    }

    return valid;
}

/**
 * Validates create group form
 */
function validateGroupForm() {
    const name = document.getElementById('group_name');
    clearErrors();

    if (!name || name.value.trim().length < 2) {
        showError('group_name', 'Group name must be at least 2 characters.');
        return false;
    }
    return true;
}

// ── Expense Split Preview ──────────────────────────────────

/**
 * Updates the live split preview when amount or members change
 */
function updateSplitPreview() {
    const amountInput = document.getElementById('total_amount');
    const preview     = document.getElementById('splitPreview');
    const previewText = document.getElementById('previewText');

    if (!amountInput || !preview) return;

    const amount  = parseFloat(amountInput.value) || 0;
    const checked = document.querySelectorAll('input[name="members[]"]:checked');
    const count   = checked.length;

    if (amount > 0 && count > 0) {
        const perPerson = (amount / count).toFixed(2);
        previewText.textContent =
            `₹${amount.toLocaleString('en-IN', { minimumFractionDigits: 2 })} ÷ ${count} members = ₹${parseFloat(perPerson).toLocaleString('en-IN', { minimumFractionDigits: 2 })} per person`;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

// ── Checkbox Styling ────────────────────────────────────────

function initCheckboxItems() {
    document.querySelectorAll('.checkbox-item input[type="checkbox"]').forEach(cb => {
        // Set initial state
        toggleCheckboxStyle(cb);

        cb.addEventListener('change', function () {
            toggleCheckboxStyle(this);
            updateSplitPreview();
        });
    });
}

function toggleCheckboxStyle(checkbox) {
    const item = checkbox.closest('.checkbox-item');
    if (!item) return;
    if (checkbox.checked) {
        item.classList.add('checked');
    } else {
        item.classList.remove('checked');
    }
}

// ── Helpers ────────────────────────────────────────────────

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function showError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.style.borderColor = '#FF6B6B';
    }
    // Show error message below the field
    const errorEl = document.getElementById(fieldId + '_error');
    if (errorEl) {
        errorEl.textContent = message;
        errorEl.style.display = 'block';
    } else {
        // Create error element dynamically
        const div = document.createElement('div');
        div.id = fieldId + '_error';
        div.className = 'form-error';
        div.textContent = message;

        if (field) {
            field.parentNode.insertBefore(div, field.nextSibling);
        }
    }
}

function clearErrors() {
    document.querySelectorAll('.form-error').forEach(el => el.remove());
    document.querySelectorAll('.form-control').forEach(el => {
        el.style.borderColor = '';
    });
}

// ── Settle Confirmation ────────────────────────────────────

function confirmSettle(splitId) {
    if (confirm('Mark this split as SETTLED? This cannot be undone.')) {
        window.location.href = '/splitease/settlements/settle.php?split_id=' + splitId;
    }
}

// ── Auto-dismiss alerts ────────────────────────────────────

function initAlerts() {
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity    = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
}

// ── Select All Members Checkbox ────────────────────────────

function selectAllMembers(checked) {
    document.querySelectorAll('input[name="members[]"]').forEach(cb => {
        cb.checked = checked;
        toggleCheckboxStyle(cb);
    });
    updateSplitPreview();
}

// ── Init on DOM Ready ──────────────────────────────────────

document.addEventListener('DOMContentLoaded', function () {
    initCheckboxItems();
    initAlerts();

    // Bind amount input for live preview
    const amountInput = document.getElementById('total_amount');
    if (amountInput) {
        amountInput.addEventListener('input', updateSplitPreview);
    }

    // Highlight active nav link on mobile
    const current = window.location.pathname;
    document.querySelectorAll('.mobile-nav a').forEach(a => {
        if (a.getAttribute('href') === current) {
            a.style.background = 'var(--primary-light)';
            a.style.color = 'var(--primary-dark)';
        }
    });
});

# OrbiBot – AI Bot Earning & Wallet Management System (demo)

PHP 8.2+ · MySQL/MariaDB · Bootstrap 5 · Chart.js · AJAX · Font Awesome · XAMPP-ready.
Needs an internet connection in the browser (Bootstrap, Font Awesome and Chart.js load from CDNs).

## Install on XAMPP (Windows)
1. Install XAMPP with PHP 8.2 or newer. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the `orbibot` folder into `C:\xampp\htdocs\` so you have `C:\xampp\htdocs\orbibot\index.php`.
3. Open http://localhost/phpmyadmin → **Import** tab → choose `orbibot/database/orbibot.sql` → **Go**.
   This creates the `orbibot_db` database, all tables and the seed data.
4. Check `config/config.php` (defaults: host 127.0.0.1, user `root`, empty password, database `orbibot_db`,
   `BASE_URL` = `/orbibot`). If you rename the folder, change `BASE_URL` too.
5. Open http://localhost/orbibot/

## Accounts (change the admin password after first login)
| Role | Login | Password |
|------|-------|----------|
| User (demo, ₱1,000 wallet) | demo@orbibot.local | Demo@12345 |
| Administrator (superadmin) | admin@orbibot.local (at /orbibot/admin/login.php) | Admin@12345 |

New users can register at /register.php. Email is not configured on XAMPP, so in **demo mode** (System settings)
verification and password-reset links are shown on screen. Turn this off in production and add real email sending.

## Quick demo walkthrough
1. Log in as the demo user → Dashboard → **Bots** → activate the *Free Trial Bot*.
2. Admin → **System settings** → set *Simulated reward interval* to `1` minute to watch simulated rewards accrue quickly.
3. User → **Wallet** → submit a deposit request → Admin → **Deposit requests** → Approve → balance updates.
4. User → request a withdrawal (account must be verified) → Admin → Approve → Paid (or Reject to refund the hold).

## Folder layout
```
config/      config.php (database + app settings)
database/    orbibot.sql (schema + seed data)
includes/    functions.php (DB, auth, CSRF, ledger, accrual) + shared layouts
ajax/        earnings_data.php (chart data), notifications.php (unread badge)
admin/       administrator panel (separate login and session)
assets/      css/style.css, js/app.js
*.php        user pages: dashboard, bots, wallet, earnings, referrals, profile, activity, notifications, auth pages
```

## How money and "earnings" are kept honest
* **Real ledger** (`wallets.balance`, `transactions`): deposits, withdrawals, bot activation fees, admin adjustments.
  Every change runs inside a DB transaction with row locks; balances are never taken from the browser.
* **Simulated rewards** (`wallets.demo_balance`, `earnings.is_simulated=1`): produced by active bots for demonstration only.
  They are labelled "Simulated" everywhere, are never guaranteed, and **cannot be withdrawn**.
* **Referrals**: one flat, single-level bonus (admin-configurable) when an invited friend verifies their account.
  No multi-level commissions and nothing tied to friends' deposits or purchases.
* **Withdrawals**: funds are held when requested; fee (default 2%) and minimums are shown before submitting.
  Approve → Completed, or Reject → the held amount is returned. Activation fees are non-refundable (disclosed in the UI).

## Security features
Password hashing (bcrypt), prepared statements (PDO) only, CSRF token on every POST, one-time form nonces on
financial actions (blocks double submits/replays), unique payment references, session ID regeneration at login,
login lockout after 5 failures, role-based admin access (superadmin / finance / support), admin audit log,
user activity log, output escaping everywhere.

## Admin roles
superadmin: everything · finance: deposits, withdrawals, transactions, reports, wallet adjustments ·
support: users, bot activations, referrals, logs, notifications.

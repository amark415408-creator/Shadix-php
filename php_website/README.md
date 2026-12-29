# SHADIX ESPORTS — Pure PHP, MySQL, HTML5, CSS3 & Vanilla JS Website

100% standalone multi-page PHP website converted from the React UI design.  
**Zero React, Zero TypeScript, Zero TSX/JSX, Zero Node.js, Zero Composer required.**

Compatible with **both XAMPP (local)** and **InfinityFree (shared hosting)**.

---

## Pages Included
| File | Purpose |
|---|---|
| `index.php` | Hero banner, 4 neon KPI cards, live/upcoming/completed tournaments grid, Details & Join modals |
| `join_tournament.php` | Secure registration handler (Free / Atomic Wallet Debit / Manual UPI UTR) |
| `leaderboard.php` | Live standings, Overall & Match N tabs, tie-breakers, champion banner, Official Point System |
| `my_matches.php` | **15-minute pre-match Room ID & Password unlock gate** with live 1-second countdown timer |
| `teams.php` | Create squad (auto-promotes to Team Captain), shareable invite codes, join & manage roster |
| `wallet.php` | Available balance, winnings, Refer & Earn code, Add Money UPI, Atomic Withdrawals, transaction ledger |
| `notifications.php` | Inbox notifications + Mark All Read, Support Tickets, Fair Play & Privacy rules, Account Deactivation |
| `login.php` | Secure bcrypt login with session ID regeneration |
| `register.php` | Registration (Participant / Team Captain, Referral bonus, one-time initial Admin setup claim) |
| `forgot_password.php` | 2-step SHA-256 hashed 6-digit recovery code (15-min expiry) |
| `profile.php` | Edit Display Name, Free Fire IGN/UID, Phone, and Change Password |
| `logout.php` | CSRF-protected sign out |
| `admin.php` | Full Admin & Moderator sidebar console (Dashboard chart, Users, Tournaments, Payments & Wallet queues, Participants, Teams, Publish Room w/ early override, Results & Winner payout, Notifications, Support, Audit Logs, Settings) |

---

## Deploy on XAMPP (Windows / macOS / Linux)
1. Copy the entire `php_website/` folder into `C:\xampp\htdocs\shadix\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Create a database named **`shadix_esports`**.
5. Click **`shadix_esports`** → **Import** → select `php_website/database.sql` → click **Go**.
6. Open `config/database.php` and verify the default XAMPP values:
   - `DB_HOST = '127.0.0.1'`
   - `DB_NAME = 'shadix_esports'`
   - `DB_USER = 'root'`
   - `DB_PASS = ''`
7. Open `http://localhost/shadix/` in your browser.
8. Open **Register**, check **"First-time setup: Register this account as the initial Super Admin"**, and create your admin account (the checkbox locks automatically once the first admin exists).

---

## Deploy on InfinityFree Shared Hosting
1. In your InfinityFree Control Panel, open **MySQL Databases** and create a database (note the `MySQL Hostname` like `sqlXXX.infinityfree.com`, `Database Name`, `Username`, and `Password`).
2. Click **phpMyAdmin** next to that database → **Import** → upload `database.sql` → click **Go**.  
   *(There are no `CREATE DATABASE` or `USE` statements in `database.sql`, so InfinityFree imports it cleanly.)*
3. Edit `config/database.php` with your InfinityFree MySQL host, database name, username, and password.
4. Upload all files inside `php_website/` directly into your domain's **`htdocs/`** folder via File Manager or FileZilla FTP.
5. Visit your domain URL and register your first account with the initial Admin checkbox checked.

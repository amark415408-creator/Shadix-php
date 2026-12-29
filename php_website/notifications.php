<?php
/**
 * SHADIX ESPORTS — Notifications, Support Tickets, Fair Play Rules & Delete Account
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$me = current_user();
$cfg = get_app_config();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $me = require_auth();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'mark_all_read') {
        $stmt = db()->prepare(
            'SELECT n.id FROM notifications n
             LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
             WHERE nr.user_id IS NULL
               AND (n.user_id = ? OR (n.user_id IS NULL AND n.target_role IN (\'all\', ?)))'
        );
        $stmt->execute([(int)$me['id'], (int)$me['id'], $me['role']]);
        $ins = db()->prepare('INSERT IGNORE INTO notification_reads (notification_id, user_id) VALUES (?, ?)');
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $nid) {
            $ins->execute([(int)$nid, (int)$me['id']]);
        }
        flash_set('ok', 'All notifications marked as read.');
        redirect('notifications.php');
    }

    if ($action === 'create_ticket') {
        $category = trim((string)($_POST['category'] ?? 'Other'));
        $subject = trim((string)($_POST['subject'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($subject === '' || strlen($message) < 6) {
            flash_set('err', 'Please enter a subject and describe your issue (at least 6 characters).');
            redirect('notifications.php#support');
        }
        $ins = db()->prepare('INSERT INTO support_tickets (user_id, category, subject, message) VALUES (?, ?, ?, ?)');
        $ins->execute([(int)$me['id'], $category, $subject, $message]);
        log_audit((int)$me['id'], 'create_ticket', 'support', (int)db()->lastInsertId(), $subject);
        flash_set('ok', 'Support ticket submitted! An admin will reply here shortly.');
        redirect('notifications.php#support');
    }

    if ($action === 'delete_account') {
        $confirm = trim((string)($_POST['confirm_text'] ?? ''));
        if ($confirm !== 'DELETE') {
            flash_set('err', 'Type DELETE in uppercase to confirm account deactivation.');
            redirect('notifications.php#account');
        }
        if ($me['role'] === 'admin') {
            $admins = (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
            if ($admins <= 1) {
                flash_set('err', 'Cannot deactivate the last active Administrator account.');
                redirect('notifications.php#account');
            }
        }
        db()->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([(int)$me['id']]);
        log_audit((int)$me['id'], 'deactivate_account', 'user', (int)$me['id'], 'User self-deactivated account');
        session_destroy();
        redirect('index.php');
    }
}

$notifications = [];
$tickets = [];
if ($me) {
    $nStmt = db()->prepare(
        'SELECT n.*, (nr.user_id IS NOT NULL) AS is_read
         FROM notifications n
         LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
         WHERE n.user_id = ? OR (n.user_id IS NULL AND n.target_role IN (\'all\', ?))
         ORDER BY n.created_at DESC LIMIT 40'
    );
    $nStmt->execute([(int)$me['id'], (int)$me['id'], $me['role']]);
    $notifications = $nStmt->fetchAll();

    $tStmt = db()->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC LIMIT 25');
    $tStmt->execute([(int)$me['id']]);
    $tickets = $tStmt->fetchAll();
}

$pageTitle = 'Notifications & Support — SHADIX ESPORTS';
$activePage = 'notifications';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Alerts &amp; <span class="text-purple">Support</span></h1>
    <div class="text-sm text-dim">Tournament announcements, support tickets, fair play policy, and account preferences.</div>
  </div>
  <?php if ($me && !empty($notifications)): ?>
    <form method="post" action="notifications.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all_read">
      <button type="submit" class="btn btn-secondary btn-sm">Mark All Read</button>
    </form>
  <?php endif; ?>
</div>

<?php if ($me): ?>
  <!-- NOTIFICATIONS -->
  <div class="card card-pad mb-6">
    <h2 class="font-display mb-3" style="font-size:24px;">Inbox Notifications</h2>
    <?php if (empty($notifications)): ?>
      <div class="text-sm text-muted">You're all caught up! No notifications yet.</div>
    <?php else: ?>
      <div class="flex-col gap-3">
        <?php foreach ($notifications as $n): ?>
          <div style="padding:14px;border-radius:10px;border:1px solid <?= (int)$n['is_read'] ? 'var(--edge)' : 'rgba(168,85,247,0.55)' ?>;background:<?= (int)$n['is_read'] ? '#0c0818' : 'rgba(147,51,234,0.12)' ?>;">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2">
                <?php if (!(int)$n['is_read']): ?><span class="badge badge-live">New</span><?php endif; ?>
                <strong><?= e($n['title']) ?></strong>
              </div>
              <span class="text-xs font-mono text-muted"><?= e(format_short_date($n['created_at'])) ?></span>
            </div>
            <div class="text-sm text-dim mt-2"><?= e($n['message']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- SUPPORT TICKETS -->
  <div class="grid-2" id="support">
    <div class="card card-pad">
      <h2 class="font-display mb-3" style="font-size:24px;">Submit Support <span class="text-blue">Ticket</span></h2>
      <form method="post" action="notifications.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_ticket">
        <div class="field">
          <label>Category</label>
          <select name="category" class="select">
            <option value="Payment">Payment / UTR Issue</option>
            <option value="Withdrawal">Withdrawal Delay</option>
            <option value="Room ID">Room ID / Password</option>
            <option value="Report">Report Cheater / Emulator</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="field">
          <label>Subject</label>
          <input type="text" name="subject" class="input" required maxlength="120" placeholder="Deposit UTR pending">
        </div>
        <div class="field">
          <label>Message</label>
          <textarea name="message" class="textarea" required placeholder="Share your UTR, Tournament name, or UID details..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-full">Send Ticket</button>
      </form>
      <div class="text-xs text-muted mt-3">WhatsApp Support: <strong class="font-mono text-emerald"><?= e($cfg['support_whatsapp']) ?></strong></div>
    </div>

    <div class="card card-pad">
      <h2 class="font-display mb-3" style="font-size:24px;">My Tickets (<?= count($tickets) ?>)</h2>
      <?php if (empty($tickets)): ?>
        <div class="text-sm text-muted">No tickets submitted yet.</div>
      <?php else: ?>
        <div class="flex-col gap-3">
          <?php foreach ($tickets as $tk): ?>
            <div style="background:#0c0818;border:1px solid var(--edge);border-radius:10px;padding:12px;">
              <div class="flex items-center justify-between gap-2">
                <span class="badge badge-purple"><?= e($tk['category']) ?></span>
                <span class="badge <?= $tk['status'] === 'resolved' ? 'badge-live' : 'badge-pending' ?>"><?= e($tk['status']) ?></span>
              </div>
              <div class="font-bold mt-2"><?= e($tk['subject']) ?></div>
              <div class="text-sm text-dim mt-1"><?= e($tk['message']) ?></div>
              <?php if ($tk['admin_reply']): ?>
                <div class="alert alert-ok mt-2" style="margin-top:8px;">
                  <div><strong class="text-xs">ADMIN REPLY:</strong><br><?= e($tk['admin_reply']) ?></div>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="card card-pad text-center mb-6">
    <div class="font-bold">Sign in to view your notifications and submit support tickets.</div>
    <a href="login.php" class="btn btn-primary mt-3">Sign In</a>
  </div>
<?php endif; ?>

<!-- FAIR PLAY, PRIVACY & ABOUT -->
<div class="card card-pad mt-6" id="rules">
  <h2 class="font-display mb-3" style="font-size:24px;">Fair Play, Privacy &amp; <span class="text-gold">Rules</span></h2>
  <div class="grid-3">
    <div>
      <div class="font-bold text-purple mb-1">Mobile-Only Lobbies</div>
      <div class="text-sm text-dim">Emulators, panels, aimbots, and third-party scripts lead to permanent account bans and prize forfeiture.</div>
    </div>
    <div>
      <div class="font-bold text-gold mb-1">15-Minute Room Lock</div>
      <div class="text-sm text-dim">Room ID &amp; Password are revealed strictly 15 minutes before match start to confirmed participants and captains only.</div>
    </div>
    <div>
      <div class="font-bold text-emerald mb-1">Privacy &amp; Data</div>
      <div class="text-sm text-dim">We collect only your email, IGN, Free Fire UID, and UPI reference to run tournaments and verify payouts.</div>
    </div>
  </div>
</div>

<?php if ($me): ?>
  <div class="card card-pad mt-6" id="account" style="border-color:rgba(239,68,68,0.35);">
    <h3 class="font-display text-red" style="font-size:22px;">Danger Zone — Delete / Deactivate Account</h3>
    <p class="text-sm text-dim mt-1">Deactivating disables sign-in for this account. Type <strong class="font-mono">DELETE</strong> below to confirm.</p>
    <form method="post" action="notifications.php" class="flex flex-wrap gap-3 items-center mt-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete_account">
      <input type="text" name="confirm_text" class="input font-mono" style="max-width:200px;" placeholder="Type DELETE" required>
      <button type="submit" class="btn btn-danger">Deactivate Account</button>
    </form>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

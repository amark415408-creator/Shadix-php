<?php
/**
 * SHADIX ESPORTS — Player Profile, Free Fire UID & Password Update
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$me = require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $displayName = trim((string)($_POST['display_name'] ?? ''));
        $ign = trim((string)($_POST['ign'] ?? ''));
        $ffUid = trim((string)($_POST['ff_uid'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));

        if (strlen($displayName) < 2 || strlen($displayName) > 80) {
            flash_set('err', 'Display name must be 2–80 characters.');
            redirect('profile.php');
        }
        if ($ffUid !== '' && !is_valid_ff_uid($ffUid)) {
            flash_set('err', 'Free Fire UID must be 6–14 digits.');
            redirect('profile.php');
        }
        db()->prepare('UPDATE users SET display_name = ?, ign = ?, ff_uid = ?, phone = ? WHERE id = ?')
            ->execute([$displayName, $ign ?: null, $ffUid ?: null, $phone ?: null, (int)$me['id']]);
        log_audit((int)$me['id'], 'update_profile', 'user', (int)$me['id'], 'Updated profile details');
        flash_set('ok', 'Profile saved successfully.');
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $curr = (string)($_POST['current_password'] ?? '');
        $next = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        if (strlen($next) < 8 || $next !== $conf) {
            flash_set('err', 'New password must be at least 8 characters and match confirmation.');
            redirect('profile.php');
        }
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$me['id']]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($curr, $hash)) {
            flash_set('err', 'Current password is incorrect.');
            redirect('profile.php');
        }
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($next, PASSWORD_BCRYPT), (int)$me['id']]);
        log_audit((int)$me['id'], 'change_password', 'user', (int)$me['id'], 'Password changed');
        flash_set('ok', 'Password updated successfully.');
        redirect('profile.php');
    }
}

$pageTitle = 'Profile & Settings — SHADIX ESPORTS';
$activePage = 'profile';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">My <span class="text-purple">Profile</span></h1>
    <div class="text-sm text-dim">Keep your Free Fire India IGN and UID updated for fast slot verification.</div>
  </div>
  <span class="badge badge-gold"><?= e(role_label($me['role'])) ?></span>
</div>

<div class="grid-2">
  <div class="card card-pad">
    <h2 class="font-display mb-3" style="font-size:24px;">Account &amp; Game Details</h2>
    <form method="post" action="profile.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">
      <div class="field">
        <label>Email (Read-only)</label>
        <input type="email" class="input" value="<?= e($me['email']) ?>" disabled>
      </div>
      <div class="field">
        <label>Display Name</label>
        <input type="text" name="display_name" class="input" required maxlength="80" value="<?= e($me['display_name']) ?>">
      </div>
      <div class="form-grid-2">
        <div class="field">
          <label>Free Fire IGN</label>
          <input type="text" name="ign" class="input" maxlength="40" value="<?= e($me['ign'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Free Fire UID</label>
          <input type="text" name="ff_uid" class="input font-mono" pattern="\d{6,14}" value="<?= e($me['ff_uid'] ?? '') ?>" placeholder="1234567890">
        </div>
      </div>
      <div class="field">
        <label>Phone / WhatsApp</label>
        <input type="text" name="phone" class="input font-mono" maxlength="25" value="<?= e($me['phone'] ?? '') ?>" placeholder="+91 98765 43210">
      </div>
      <button type="submit" class="btn btn-primary w-full">Save Changes</button>
    </form>
  </div>

  <div class="card card-pad">
    <h2 class="font-display mb-3" style="font-size:24px;">Change Password</h2>
    <form method="post" action="profile.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="field">
        <label>Current Password</label>
        <input type="password" name="current_password" class="input" required autocomplete="current-password">
      </div>
      <div class="field">
        <label>New Password (min 8 chars)</label>
        <input type="password" name="new_password" class="input" required minlength="8" autocomplete="new-password">
      </div>
      <div class="field">
        <label>Confirm New Password</label>
        <input type="password" name="confirm_password" class="input" required minlength="8" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-secondary w-full">Update Password</button>
    </form>
    <div class="divider"></div>
    <div class="text-xs text-muted">Referral Code: <strong class="font-mono text-purple"><?= e($me['referral_code'] ?? '') ?></strong></div>
    <div class="text-xs text-muted mt-1">Joined: <?= e(format_short_date($me['created_at'])) ?></div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

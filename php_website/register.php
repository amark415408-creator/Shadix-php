<?php
/**
 * SHADIX ESPORTS — Registration (Participant / Team Captain + Referral Bonus + First-Run Admin Claim)
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

if (current_user()) {
    redirect('index.php');
}

$noAdminYet = !has_any_admin();
$cfg = get_app_config();
$refBonus = max(0, (int)$cfg['referral_bonus']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $displayName = trim((string)($_POST['display_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $ign = trim((string)($_POST['ign'] ?? ''));
    $ffUid = trim((string)($_POST['ff_uid'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $refInput = strtoupper(trim((string)($_POST['referral_code'] ?? '')));

    // Strictly restrict public signup roles to participant or captain.
    // First-run admin claim is permitted ONLY when zero admin accounts exist.
    $requestedRole = (string)($_POST['role'] ?? 'participant');
    if ($noAdminYet && !empty($_POST['claim_first_admin'])) {
        $role = 'admin';
    } else {
        $role = in_array($requestedRole, ['participant', 'captain'], true) ? $requestedRole : 'participant';
    }

    if (strlen($displayName) < 2 || strlen($displayName) > 80) {
        flash_set('err', 'Display name must be between 2 and 80 characters.');
        redirect('register.php');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('err', 'Please enter a valid email address.');
        redirect('register.php');
    }
    if (strlen($password) < 8) {
        flash_set('err', 'Password must be at least 8 characters long.');
        redirect('register.php');
    }
    if ($ffUid !== '' && !is_valid_ff_uid($ffUid)) {
        flash_set('err', 'Free Fire UID must be 6–14 digits.');
        redirect('register.php');
    }

    $dup = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $dup->execute([$email]);
    if ($dup->fetch()) {
        flash_set('err', 'An account with that email already exists. Please sign in.');
        redirect('login.php');
    }

    $referrerId = null;
    $appliedRef = null;
    if ($refInput !== '') {
        $rStmt = db()->prepare('SELECT id, referral_code FROM users WHERE UPPER(referral_code) = ? AND is_active = 1 LIMIT 1');
        $rStmt->execute([$refInput]);
        $refUser = $rStmt->fetch();
        if ($refUser) {
            $referrerId = (int)$refUser['id'];
            $appliedRef = $refUser['referral_code'];
        }
    }

    $myRefCode = generate_short_code('SDX');
    $hash = password_hash($password, PASSWORD_BCRYPT);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Re-check first-run admin claim inside transaction
        if ($role === 'admin') {
            $admCnt = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($admCnt > 0) {
                $role = 'participant';
            }
        }

        $ins = $pdo->prepare(
            'INSERT INTO users (email, password_hash, display_name, ign, ff_uid, phone, role, wallet_balance, referral_code, referred_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $initialBalance = ($referrerId && $refBonus > 0) ? $refBonus : 0;
        $ins->execute([
            $email, $hash, $displayName, $ign ?: null, $ffUid ?: null,
            $phone ?: null, $role, $initialBalance, $myRefCode, $appliedRef
        ]);
        $newUserId = (int)$pdo->lastInsertId();

        if ($referrerId && $refBonus > 0) {
            $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?')->execute([$refBonus, $referrerId]);
            $txIns = $pdo->prepare(
                "INSERT INTO wallet_transactions (user_id, type, amount, status, note) VALUES (?, 'referral_bonus', ?, 'completed', ?)"
            );
            $txIns->execute([$newUserId, $refBonus, "Welcome bonus using referral $appliedRef"]);
            $txIns->execute([$referrerId, $refBonus, "Referral bonus for inviting $displayName"]);
            create_notification([
                'user_id' => $referrerId,
                'target_role' => 'user',
                'title' => 'Referral Bonus Credited!',
                'message' => "₹$refBonus has been added to your wallet because $displayName joined with your code.",
                'type' => 'wallet',
            ]);
        }

        create_notification([
            'user_id' => $newUserId,
            'target_role' => 'user',
            'title' => 'Welcome to SHADIX ESPORTS!',
            'message' => 'Complete your Free Fire UID, join a squad, or enter open tournaments from the lobby.',
            'type' => 'info',
        ]);
        log_audit($newUserId, 'register', 'user', $newUserId, "Role: $role");
        $pdo->commit();

        login_session_for_user($newUserId);
        flash_set('ok', $role === 'admin'
            ? 'Administrator account created! Welcome to the SHADIX Admin Console.'
            : 'Account created! Welcome to SHADIX ESPORTS.');
        redirect($role === 'admin' ? 'admin.php' : 'index.php');
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('err', 'Registration failed. Please try again.');
        redirect('register.php');
    }
}

$pageTitle = 'Register — SHADIX ESPORTS';
$activePage = 'register';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-shell">
  <div class="card auth-card" style="max-width:520px;">
    <div class="text-center mb-4">
      <div class="brand-mark" style="margin:0 auto 10px;width:48px;height:48px;font-size:24px;">S</div>
      <h1 class="font-display" style="font-size:32px;">Create <span class="text-purple">Player Account</span></h1>
      <div class="text-sm text-dim mt-1">Join Free Fire India tournaments &amp; earn referral bonuses.</div>
    </div>

    <form method="post" action="register.php">
      <?= csrf_field() ?>
      <div class="form-grid-2">
        <div class="field">
          <label>Full Name / Display Name</label>
          <input type="text" name="display_name" class="input" required maxlength="80" placeholder="Rahul Kumar">
        </div>
        <div class="field">
          <label>Account Role</label>
          <select name="role" class="select">
            <option value="participant">Participant (Player)</option>
            <option value="captain">Team Captain</option>
          </select>
        </div>
      </div>

      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" class="input" required autocomplete="email" placeholder="player@example.com">
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label>Free Fire IGN</label>
          <input type="text" name="ign" class="input" maxlength="40" placeholder="SDX_Viper">
        </div>
        <div class="field">
          <label>Free Fire UID (Optional)</label>
          <input type="text" name="ff_uid" class="input font-mono" pattern="\d{6,14}" placeholder="1234567890">
        </div>
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label>Phone / WhatsApp (Optional)</label>
          <input type="text" name="phone" class="input font-mono" maxlength="25" placeholder="+91 98765 43210">
        </div>
        <div class="field">
          <label>Referral Code (₹<?= $refBonus ?> Bonus)</label>
          <input type="text" name="referral_code" class="input font-mono" maxlength="20" placeholder="SDXXXXXXX" style="text-transform:uppercase;">
        </div>
      </div>

      <div class="field">
        <label>Password (min 8 characters)</label>
        <input type="password" name="password" class="input" required minlength="8" autocomplete="new-password" placeholder="••••••••">
      </div>

      <?php if ($noAdminYet): ?>
        <label class="flex items-center gap-2 mb-4" style="background:var(--gold-soft);border:1px solid rgba(245,158,11,0.45);padding:10px 12px;border-radius:8px;cursor:pointer;">
          <input type="checkbox" name="claim_first_admin" value="1">
          <span class="text-xs font-bold text-gold">First-time setup: Register this account as the initial Super Admin (locks automatically once created).</span>
        </label>
      <?php endif; ?>

      <button type="submit" class="btn btn-primary w-full btn-lg">Create Free Account</button>
      <div class="text-center text-xs text-dim mt-4">
        Already have an account? <a href="login.php" class="text-purple font-bold">Sign In</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * SHADIX ESPORTS — 2-Step Password Recovery (Hashed 6-Digit Reset Code + Expiry)
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$step = 'request';
$emailVal = '';
$issuedCodeHint = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? 'request');

    if ($action === 'request') {
        $emailVal = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($emailVal, FILTER_VALIDATE_EMAIL)) {
            flash_set('err', 'Please enter a valid email address.');
            redirect('forgot_password.php');
        }
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$emailVal]);
        $user = $stmt->fetch();

        if ($user) {
            $code = (string)random_int(100000, 999999);
            $codeHash = hash('sha256', $code);
            $expires = date('Y-m-d H:i:s', time() + 15 * 60);
            db()->prepare('INSERT INTO password_resets (user_id, code_hash, expires_at) VALUES (?, ?, ?)')
                ->execute([(int)$user['id'], $codeHash, $expires]);
            $issuedCodeHint = $code;
            // Attempt PHP mail() silently on shared hosts that configure SMTP
            @mail($emailVal, 'SHADIX ESPORTS Password Reset Code', "Your 6-digit recovery code is: $code (valid for 15 minutes).");
        }
        $step = 'verify';
    }

    if ($action === 'reset') {
        $emailVal = strtolower(trim((string)($_POST['email'] ?? '')));
        $code = trim((string)($_POST['code'] ?? ''));
        $newPw = (string)($_POST['new_password'] ?? '');

        if (!filter_var($emailVal, FILTER_VALIDATE_EMAIL) || strlen($code) !== 6 || strlen($newPw) < 8) {
            flash_set('err', 'Enter your email, 6-digit code, and a new password (min 8 chars).');
            $step = 'verify';
        } else {
            $stmt = db()->prepare(
                'SELECT pr.id, pr.user_id FROM password_resets pr
                 JOIN users u ON u.id = pr.user_id
                 WHERE u.email = ? AND pr.code_hash = ? AND pr.used_at IS NULL AND pr.expires_at >= NOW()
                 ORDER BY pr.id DESC LIMIT 1'
            );
            $stmt->execute([$emailVal, hash('sha256', $code)]);
            $resetRow = $stmt->fetch();
            if (!$resetRow) {
                flash_set('err', 'Invalid or expired recovery code. Please request a new one.');
                $step = 'verify';
            } else {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($newPw, PASSWORD_BCRYPT), (int)$resetRow['user_id']]);
                db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')
                    ->execute([(int)$resetRow['id']]);
                log_audit((int)$resetRow['user_id'], 'password_reset', 'user', (int)$resetRow['user_id'], 'Completed recovery');
                flash_set('ok', 'Password reset successfully! Please sign in with your new password.');
                redirect('login.php');
            }
        }
    }
}

$pageTitle = 'Forgot Password — SHADIX ESPORTS';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-shell">
  <div class="card auth-card">
    <div class="text-center mb-4">
      <h1 class="font-display" style="font-size:32px;">Password <span class="text-purple">Recovery</span></h1>
      <div class="text-sm text-dim mt-1">Verify your 6-digit reset code to set a new password.</div>
    </div>

    <?php if ($step === 'request'): ?>
      <form method="post" action="forgot_password.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request">
        <div class="field">
          <label>Registered Email Address</label>
          <input type="email" name="email" class="input" required placeholder="player@example.com">
        </div>
        <button type="submit" class="btn btn-primary w-full btn-lg">Send Recovery Code</button>
      </form>
    <?php else: ?>
      <?php if ($issuedCodeHint): ?>
        <div class="alert alert-info mb-3" style="margin:0 0 14px;">
          <span>Recovery code generated (valid 15 min). If email delivery is disabled on localhost/XAMPP, use code: <strong class="font-mono text-gold"><?= e($issuedCodeHint) ?></strong></span>
        </div>
      <?php else: ?>
        <div class="alert alert-info mb-3" style="margin:0 0 14px;">
          <span>If that email is registered, a 6-digit recovery code has been sent.</span>
        </div>
      <?php endif; ?>

      <form method="post" action="forgot_password.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset">
        <div class="field">
          <label>Email Address</label>
          <input type="email" name="email" class="input" required value="<?= e($emailVal) ?>">
        </div>
        <div class="field">
          <label>6-Digit Recovery Code</label>
          <input type="text" name="code" class="input font-mono" required pattern="\d{6}" maxlength="6" placeholder="123456">
        </div>
        <div class="field">
          <label>New Password (min 8 chars)</label>
          <input type="password" name="new_password" class="input" required minlength="8" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-emerald w-full btn-lg">Reset Password</button>
      </form>
    <?php endif; ?>

    <div class="text-center text-xs text-dim mt-4">
      <a href="login.php" class="text-purple font-bold">Back to Sign In</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

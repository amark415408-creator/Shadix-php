<?php
/**
 * SHADIX ESPORTS — Secure User Login (PHP Sessions + Bcrypt + CSRF)
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

if (current_user()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        flash_set('err', 'Please enter both email and password.');
        redirect('login.php');
    }

    $stmt = db()->prepare('SELECT id, password_hash, role, display_name, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1 || !password_verify($password, (string)$user['password_hash'])) {
        flash_set('err', 'Invalid email or password.');
        redirect('login.php');
    }

    login_session_for_user((int)$user['id']);
    log_audit((int)$user['id'], 'login', 'user', (int)$user['id'], 'Signed in');
    flash_set('ok', 'Welcome back, ' . $user['display_name'] . '!');
    redirect(is_staff_role($user['role']) ? 'admin.php' : 'index.php');
}

$pageTitle = 'Sign In — SHADIX ESPORTS';
$activePage = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-shell">
  <div class="card auth-card">
    <div class="text-center mb-4">
      <div class="brand-mark" style="margin:0 auto 10px;width:48px;height:48px;font-size:24px;">S</div>
      <h1 class="font-display" style="font-size:32px;">Player <span class="text-purple">Sign In</span></h1>
      <div class="text-sm text-dim mt-1">Access your matches, custom room IDs, and wallet.</div>
    </div>

    <form method="post" action="login.php">
      <?= csrf_field() ?>
      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" class="input" required autocomplete="email" placeholder="player@example.com">
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" class="input" required autocomplete="current-password" placeholder="••••••••">
      </div>
      <div class="flex justify-between items-center mb-4">
        <a href="forgot_password.php" class="text-xs text-purple font-semibold">Forgot Password?</a>
        <a href="register.php" class="text-xs text-dim">New player? <span class="text-gold font-bold">Register</span></a>
      </div>
      <button type="submit" class="btn btn-primary w-full btn-lg">Sign In</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

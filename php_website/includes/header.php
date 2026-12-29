<?php
/**
 * Shared Header & Navbar for SHADIX ESPORTS (Pure PHP / HTML5 / CSS3)
 */
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SHADIX ESPORTS — Free Fire India Tournaments';
$activePage = $activePage ?? '';
$me = current_user();
$unreadCount = unread_notification_count($me);
$flash = flash_get();
$navItems = [
    ['href' => 'index.php',       'key' => 'tournaments', 'label' => 'Tournaments'],
    ['href' => 'leaderboard.php', 'key' => 'leaderboard', 'label' => 'Leaderboard'],
    ['href' => 'my_matches.php',  'key' => 'my_matches',  'label' => 'My Matches'],
    ['href' => 'teams.php',       'key' => 'teams',       'label' => 'Teams'],
    ['href' => 'wallet.php',      'key' => 'wallet',      'label' => 'Wallet'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#07050E">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="SHADIX ESPORTS — Free Fire India community tournaments with UPI wallet, live leaderboards, and 15-minute pre-match room ID & password unlock.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
  <header class="navbar">
    <div class="container navbar-inner">
      <a href="index.php" class="brand">
        <div class="brand-mark">S</div>
        <div>
          <div class="brand-title">SHADIX <span>ESPORTS</span></div>
          <div class="brand-sub">Free Fire India Arena</div>
        </div>
      </a>

      <nav class="nav-links" aria-label="Primary">
        <?php foreach ($navItems as $item): ?>
          <a href="<?= e($item['href']) ?>" class="nav-link <?= $activePage === $item['key'] ? 'active' : '' ?>">
            <?= e($item['label']) ?>
          </a>
        <?php endforeach; ?>
        <?php if ($me && is_staff_role($me['role'])): ?>
          <a href="admin.php" class="nav-link <?= $activePage === 'admin' ? 'active' : '' ?>">
            <?= $me['role'] === 'admin' ? 'Admin' : 'Moderator' ?>
          </a>
        <?php endif; ?>
      </nav>

      <div class="nav-actions">
        <?php if ($me): ?>
          <a href="wallet.php" class="wallet-chip" title="Wallet Balance">
            ₹<?= number_format((int)$me['wallet_balance']) ?>
          </a>
          <a href="notifications.php" class="icon-btn" title="Notifications & Support" aria-label="Notifications">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?php if ($unreadCount > 0): ?>
              <span class="notif-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
            <?php endif; ?>
          </a>

          <div class="account-wrap">
            <button type="button" class="account-btn" id="account-menu-btn" aria-label="Account menu">
              <span class="avatar"><?= e(strtoupper(substr($me['display_name'], 0, 1))) ?></span>
              <span class="text-sm font-semibold truncate" style="max-width:92px;display:none;" id="acc-name-label"><?= e($me['display_name']) ?></span>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="dropdown" id="account-dropdown">
              <div class="dropdown-head">
                <div class="font-bold text-sm truncate"><?= e($me['display_name']) ?></div>
                <div class="text-xs text-purple"><?= e(role_label($me['role'])) ?></div>
              </div>
              <a href="profile.php" class="dropdown-item">Profile &amp; UID</a>
              <a href="wallet.php" class="dropdown-item">
                <span>Wallet</span>
                <span class="font-mono text-emerald">₹<?= number_format((int)$me['wallet_balance']) ?></span>
              </a>
              <a href="my_matches.php" class="dropdown-item">My Matches &amp; Rooms</a>
              <a href="notifications.php" class="dropdown-item">
                <span>Notifications &amp; Support</span>
                <?php if ($unreadCount > 0): ?><span class="badge badge-pending"><?= $unreadCount ?></span><?php endif; ?>
              </a>
              <?php if (is_staff_role($me['role'])): ?>
                <a href="admin.php" class="dropdown-item text-gold">Admin Console</a>
              <?php endif; ?>
              <div class="divider" style="margin:6px 0;"></div>
              <form method="post" action="logout.php">
                <?= csrf_field() ?>
                <button type="submit" class="dropdown-item danger">Sign Out</button>
              </form>
            </div>
          </div>
        <?php else: ?>
          <a href="login.php" class="btn btn-secondary btn-sm">Sign In</a>
          <a href="register.php" class="btn btn-primary btn-sm">Register</a>
        <?php endif; ?>

        <button type="button" class="icon-btn mobile-menu-btn" id="mobile-menu-btn" aria-label="Toggle Menu">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      </div>
    </div>

    <div class="mobile-drawer" id="mobile-drawer">
      <?php foreach ($navItems as $item): ?>
        <a href="<?= e($item['href']) ?>" class="nav-link <?= $activePage === $item['key'] ? 'active' : '' ?>">
          <?= e($item['label']) ?>
        </a>
      <?php endforeach; ?>
      <a href="notifications.php" class="nav-link <?= $activePage === 'notifications' ? 'active' : '' ?>">
        Notifications &amp; Support <?= $unreadCount > 0 ? "($unreadCount)" : '' ?>
      </a>
      <?php if ($me && is_staff_role($me['role'])): ?>
        <a href="admin.php" class="nav-link <?= $activePage === 'admin' ? 'active' : '' ?>">Admin Console</a>
      <?php endif; ?>
    </div>
  </header>

  <main class="main-wrap">
    <div class="container">
      <?php if ($flash): ?>
        <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : ($flash['type'] === 'info' ? 'alert-info' : 'alert-err') ?>">
          <span><?= e($flash['msg']) ?></span>
          <button type="button" class="btn btn-ghost btn-sm" onclick="this.parentElement.remove()" aria-label="Dismiss">✕</button>
        </div>
      <?php endif; ?>

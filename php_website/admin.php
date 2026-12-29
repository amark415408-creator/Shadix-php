<?php
/**
 * SHADIX ESPORTS — Full Admin & Moderator Sidebar Console (Pure PHP + MySQL PDO)
 * Sections: Dashboard, Users, Tournaments, Payments & Wallet, Participants, Teams,
 *           Publish Room, Results & Winner, Notifications, Support, Audit Logs, Settings
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$me = require_staff();
$isAdmin = $me['role'] === 'admin';
$section = (string)($_GET['tab'] ?? 'dashboard');
$allowedTabs = [
    'dashboard', 'users', 'tournaments', 'payments', 'participants',
    'teams', 'rooms', 'results', 'notifications', 'support', 'audit', 'settings'
];
if (!in_array($section, $allowedTabs, true)) {
    $section = 'dashboard';
}

function make_slug(string $title): string
{
    $s = strtolower(trim($title));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?: 'tournament';
    return trim($s, '-') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
}

// ---------------------- POST ACTION HANDLERS ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $pdo = db();

    // 1. Add Tournament
    if ($action === 'create_tournament') {
        $title = trim((string)($_POST['title'] ?? ''));
        $mode = (string)($_POST['mode'] ?? 'Squad');
        $map = (string)($_POST['map_name'] ?? 'Bermuda');
        $fee = max(0, (int)($_POST['entry_fee'] ?? 0));
        $prize = max(0, (int)($_POST['prize_pool'] ?? 0));
        $slots = max(2, min(100, (int)($_POST['max_slots'] ?? 12)));
        $startsRaw = trim((string)($_POST['starts_at'] ?? ''));
        $status = (string)($_POST['status'] ?? 'upcoming');
        $upi = trim((string)($_POST['upi_id'] ?? get_app_config()['default_upi_id']));
        $rules = trim((string)($_POST['rules'] ?? ''));

        if ($title === '' || $startsRaw === '') {
            flash_set('err', 'Title and start date/time are required.');
            redirect('admin.php?tab=tournaments');
        }
        $startsSql = date('Y-m-d H:i:s', strtotime($startsRaw) ?: (time() + 86400));
        $img = map_image_for($map);
        $ins = $pdo->prepare(
            'INSERT INTO tournaments (title, slug, mode, map_name, image_url, entry_fee, prize_pool, max_slots, starts_at, status, upi_id, rules, created_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$title, make_slug($title), $mode, $map, $img, $fee, $prize, $slots, $startsSql, $status, $upi, $rules, (int)$me['id']]);
        log_audit((int)$me['id'], 'create_tournament', 'tournament', (int)$pdo->lastInsertId(), $title);
        flash_set('ok', "Tournament \"$title\" created!");
        redirect('admin.php?tab=tournaments');
    }

    // 2. Update Tournament Status / Details
    if ($action === 'update_tournament') {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $status = (string)($_POST['status'] ?? 'upcoming');
        $fee = max(0, (int)($_POST['entry_fee'] ?? 0));
        $prize = max(0, (int)($_POST['prize_pool'] ?? 0));
        $slots = max(2, min(100, (int)($_POST['max_slots'] ?? 12)));
        $startsRaw = trim((string)($_POST['starts_at'] ?? ''));
        $upi = trim((string)($_POST['upi_id'] ?? get_app_config()['default_upi_id']));
        $rules = trim((string)($_POST['rules'] ?? ''));
        $startsSql = $startsRaw ? date('Y-m-d H:i:s', strtotime($startsRaw) ?: time()) : null;

        if ($startsSql) {
            $pdo->prepare(
                'UPDATE tournaments SET title = ?, status = ?, entry_fee = ?, prize_pool = ?, max_slots = ?, starts_at = ?, upi_id = ?, rules = ? WHERE id = ?'
            )->execute([$title, $status, $fee, $prize, $slots, $startsSql, $upi, $rules, $tid]);
        } else {
            $pdo->prepare(
                'UPDATE tournaments SET title = ?, status = ?, entry_fee = ?, prize_pool = ?, max_slots = ?, upi_id = ?, rules = ? WHERE id = ?'
            )->execute([$title, $status, $fee, $prize, $slots, $upi, $rules, $tid]);
        }
        log_audit((int)$me['id'], 'update_tournament', 'tournament', $tid, "Status: $status");
        flash_set('ok', 'Tournament updated.');
        redirect('admin.php?tab=tournaments');
    }

    // 3. Delete Tournament (Admin only)
    if ($action === 'delete_tournament') {
        if (!$isAdmin) {
            flash_set('err', 'Only Administrators can delete tournaments.');
            redirect('admin.php?tab=tournaments');
        }
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $pdo->prepare('DELETE FROM tournaments WHERE id = ?')->execute([$tid]);
        log_audit((int)$me['id'], 'delete_tournament', 'tournament', $tid, 'Deleted tournament');
        flash_set('ok', 'Tournament deleted.');
        redirect('admin.php?tab=tournaments');
    }

    // 4. Publish / Update Room ID & Password
    if ($action === 'publish_room') {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $roomId = trim((string)($_POST['room_id'] ?? ''));
        $roomPass = trim((string)($_POST['room_password'] ?? ''));
        $published = !empty($_POST['room_published']) ? 1 : 0;
        $early = !empty($_POST['room_early_override']) ? 1 : 0;

        $pdo->prepare(
            'UPDATE tournaments SET room_id = ?, room_password = ?, room_published = ?, room_early_override = ? WHERE id = ?'
        )->execute([$roomId ?: null, $roomPass ?: null, $published, $early, $tid]);
        log_audit((int)$me['id'], 'publish_room', 'tournament', $tid, "Published=$published, Early=$early");
        flash_set('ok', 'Room credentials saved! Confirmed players see them 15 min prior (or immediately if early override is checked).');
        redirect('admin.php?tab=rooms');
    }

    // 5. Review Manual UPI Registration Payment
    if ($action === 'review_registration') {
        $regId = (int)($_POST['registration_id'] ?? 0);
        $decision = (string)($_POST['decision'] ?? '');
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            redirect('admin.php?tab=payments');
        }
        $stmt = $pdo->prepare('SELECT r.*, t.title FROM registrations r JOIN tournaments t ON t.id = r.tournament_id WHERE r.id = ? LIMIT 1');
        $stmt->execute([$regId]);
        $reg = $stmt->fetch();
        if ($reg) {
            $slot = $reg['slot_number'];
            if ($decision === 'approved' && !$slot) {
                $c = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE tournament_id = ? AND payment_status IN ('approved','free')");
                $c->execute([(int)$reg['tournament_id']]);
                $slot = (int)$c->fetchColumn() + 1;
            }
            $pdo->prepare(
                'UPDATE registrations SET payment_status = ?, slot_number = ?, rejection_reason = ?, reviewed_by_user_id = ?, reviewed_at = NOW() WHERE id = ?'
            )->execute([$decision, $slot, $decision === 'rejected' ? ($reason ?: 'UTR could not be verified') : null, (int)$me['id'], $regId]);
            create_notification([
                'user_id' => (int)$reg['user_id'],
                'target_role' => 'user',
                'title' => $decision === 'approved' ? 'Slot Approved!' : 'Payment Rejected',
                'message' => $decision === 'approved'
                    ? "Your registration for {$reg['title']} is confirmed (Slot #$slot)."
                    : "Your UPI entry for {$reg['title']} was rejected: " . ($reason ?: 'UTR mismatch'),
                'type' => 'payment',
                'created_by_user_id' => (int)$me['id'],
            ]);
            log_audit((int)$me['id'], 'review_registration', 'registration', $regId, $decision);
            flash_set('ok', "Registration #$regId marked as $decision.");
        }
        redirect('admin.php?tab=payments');
    }

    // 6. Review Wallet Deposit / Withdrawal (Auto-refund on rejected withdrawal!)
    if ($action === 'review_wallet') {
        $txId = (int)($_POST['tx_id'] ?? 0);
        $decision = (string)($_POST['decision'] ?? '');
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            redirect('admin.php?tab=payments');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM wallet_transactions WHERE id = ? AND status = 'pending' FOR UPDATE");
            $stmt->execute([$txId]);
            $tx = $stmt->fetch();
            if ($tx) {
                $amtAbs = abs((int)$tx['amount']);
                $pdo->prepare(
                    'UPDATE wallet_transactions SET status = ?, rejection_reason = ?, reviewed_by_user_id = ?, reviewed_at = NOW() WHERE id = ?'
                )->execute([$decision, $decision === 'rejected' ? ($reason ?: 'Rejected by admin') : null, (int)$me['id'], $txId]);

                if ($tx['type'] === 'deposit' && $decision === 'approved') {
                    $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?')
                        ->execute([$amtAbs, (int)$tx['user_id']]);
                } elseif ($tx['type'] === 'withdrawal' && $decision === 'rejected') {
                    // Refund reserved withdrawal amount back to wallet
                    $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?')
                        ->execute([$amtAbs, (int)$tx['user_id']]);
                    $pdo->prepare(
                        "INSERT INTO wallet_transactions (user_id, type, amount, status, note, reviewed_by_user_id, reviewed_at)
                         VALUES (?, 'refund', ?, 'completed', ?, ?, NOW())"
                    )->execute([(int)$tx['user_id'], $amtAbs, "Refund for rejected withdrawal #$txId", (int)$me['id']]);
                }

                create_notification([
                    'user_id' => (int)$tx['user_id'],
                    'target_role' => 'user',
                    'title' => ucfirst($tx['type']) . ' ' . ucfirst($decision),
                    'message' => "Your {$tx['type']} of ₹$amtAbs was $decision." . ($decision === 'rejected' && $tx['type'] === 'withdrawal' ? ' Amount refunded to wallet.' : ''),
                    'type' => 'wallet',
                    'created_by_user_id' => (int)$me['id'],
                ]);
                log_audit((int)$me['id'], 'review_wallet', 'wallet', $txId, "{$tx['type']} $decision ₹$amtAbs");
                flash_set('ok', "Wallet {$tx['type']} #$txId marked as $decision.");
            }
            $pdo->commit();
        } catch (Throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash_set('err', 'Failed to review wallet transaction.');
        }
        redirect('admin.php?tab=payments');
    }

    // 7. Manage User Role / Active / Wallet Adjust
    if ($action === 'update_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $walletDelta = (int)($_POST['wallet_delta'] ?? 0);
        $role = (string)($_POST['role'] ?? 'participant');

        if ($isAdmin && in_array($role, ['participant', 'captain', 'moderator', 'admin'], true)) {
            $pdo->prepare('UPDATE users SET role = ?, is_active = ? WHERE id = ?')->execute([$role, $isActive, $uid]);
        } else {
            $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ? AND role NOT IN (\'admin\',\'moderator\')')->execute([$isActive, $uid]);
        }
        if ($isAdmin && $walletDelta !== 0) {
            $pdo->prepare('UPDATE users SET wallet_balance = GREATEST(0, wallet_balance + ?) WHERE id = ?')->execute([$walletDelta, $uid]);
            $pdo->prepare(
                "INSERT INTO wallet_transactions (user_id, type, amount, status, note, reviewed_by_user_id, reviewed_at)
                 VALUES (?, ?, ?, 'completed', ?, ?, NOW())"
            )->execute([$uid, $walletDelta > 0 ? 'prize_payout' : 'entry_fee', $walletDelta, 'Admin manual adjustment', (int)$me['id']]);
        }
        log_audit((int)$me['id'], 'update_user', 'user', $uid, "Active=$isActive, Delta=$walletDelta");
        flash_set('ok', "User #$uid updated.");
        redirect('admin.php?tab=users');
    }

    // 8. Delete Team
    if ($action === 'admin_delete_team') {
        $tid = (int)($_POST['team_id'] ?? 0);
        $pdo->prepare('DELETE FROM teams WHERE id = ?')->execute([$tid]);
        log_audit((int)$me['id'], 'admin_delete_team', 'team', $tid, 'Removed squad');
        flash_set('ok', 'Squad deleted.');
        redirect('admin.php?tab=teams');
    }

    // 9. Add Match Result Row
    if ($action === 'add_result') {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $matchNo = max(1, (int)($_POST['match_number'] ?? 1));
        $teamName = trim((string)($_POST['team_name'] ?? ''));
        $tag = strtoupper(trim((string)($_POST['team_tag'] ?? 'SDX')));
        $placement = max(1, (int)($_POST['placement'] ?? 1));
        $kills = max(0, (int)($_POST['kills'] ?? 0));
        if ($tid > 0 && $teamName !== '') {
            $sc = calculate_match_score($placement, $kills);
            $pdo->prepare(
                'INSERT INTO match_results (tournament_id, match_number, team_name, team_tag, placement, kills, placement_points, kill_points, total_points, is_booyah, updated_by_user_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$tid, $matchNo, $teamName, substr($tag, 0, 8), $placement, $kills, $sc['placementPoints'], $sc['killPoints'], $sc['totalPoints'], $sc['isBooyah'] ? 1 : 0, (int)$me['id']]);
            log_audit((int)$me['id'], 'add_result', 'tournament', $tid, "M$matchNo $teamName: {$sc['totalPoints']} pts");
            flash_set('ok', "Score saved for $teamName ({$sc['totalPoints']} pts).");
        }
        redirect('admin.php?tab=results');
    }

    // 10. Declare Winner & Optional Prize Payout
    if ($action === 'declare_winner') {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $winnerTeam = trim((string)($_POST['winner_team_name'] ?? ''));
        $winnerEmail = strtolower(trim((string)($_POST['winner_email'] ?? '')));
        $prizeAmt = max(0, (int)($_POST['prize_amount'] ?? 0));

        $winnerUserId = null;
        if ($winnerEmail !== '') {
            $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $uStmt->execute([$winnerEmail]);
            $foundId = $uStmt->fetchColumn();
            if ($foundId) {
                $winnerUserId = (int)$foundId;
            }
        }
        $pdo->prepare("UPDATE tournaments SET winner_team_name = ?, winner_user_id = ?, status = 'completed' WHERE id = ?")
            ->execute([$winnerTeam, $winnerUserId, $tid]);
        if ($winnerUserId && $prizeAmt > 0) {
            $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ?, winning_total = winning_total + ? WHERE id = ?')
                ->execute([$prizeAmt, $prizeAmt, $winnerUserId]);
            $pdo->prepare(
                "INSERT INTO wallet_transactions (user_id, type, amount, status, note, reviewed_by_user_id, reviewed_at)
                 VALUES (?, 'prize_payout', ?, 'completed', ?, ?, NOW())"
            )->execute([$winnerUserId, $prizeAmt, "Winner prize payout for tournament #$tid ($winnerTeam)", (int)$me['id']]);
            create_notification([
                'user_id' => $winnerUserId,
                'target_role' => 'user',
                'title' => 'Congratulations Champion!',
                'message' => "₹$prizeAmt prize payout credited to your wallet for winning with $winnerTeam!",
                'type' => 'wallet',
                'created_by_user_id' => (int)$me['id'],
            ]);
        }
        log_audit((int)$me['id'], 'declare_winner', 'tournament', $tid, "Winner: $winnerTeam, Prize: ₹$prizeAmt");
        flash_set('ok', "Winner declared: $winnerTeam" . ($prizeAmt > 0 && $winnerUserId ? " (₹$prizeAmt credited)." : '.'));
        redirect('admin.php?tab=results');
    }

    // 11. Broadcast Notification
    if ($action === 'send_notification') {
        $title = trim((string)($_POST['title'] ?? ''));
        $msg = trim((string)($_POST['message'] ?? ''));
        $target = (string)($_POST['target_role'] ?? 'all');
        $email = strtolower(trim((string)($_POST['target_email'] ?? '')));
        $targetUserId = null;
        if ($email !== '') {
            $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $uStmt->execute([$email]);
            $uid = $uStmt->fetchColumn();
            if ($uid) {
                $targetUserId = (int)$uid;
                $target = 'user';
            }
        }
        if ($title !== '' && $msg !== '') {
            create_notification([
                'user_id' => $targetUserId,
                'target_role' => $target,
                'title' => $title,
                'message' => $msg,
                'type' => 'info',
                'created_by_user_id' => (int)$me['id'],
            ]);
            log_audit((int)$me['id'], 'send_notification', 'notification', $target, $title);
            flash_set('ok', 'Notification sent!');
        }
        redirect('admin.php?tab=notifications');
    }

    // 12. Reply to Support Ticket
    if ($action === 'reply_ticket') {
        $tkId = (int)($_POST['ticket_id'] ?? 0);
        $reply = trim((string)($_POST['admin_reply'] ?? ''));
        $status = (string)($_POST['status'] ?? 'resolved');
        $pdo->prepare('UPDATE support_tickets SET admin_reply = ?, status = ?, replied_by_user_id = ?, replied_at = NOW() WHERE id = ?')
            ->execute([$reply, $status, (int)$me['id'], $tkId]);
        log_audit((int)$me['id'], 'reply_ticket', 'support', $tkId, "Status: $status");
        flash_set('ok', "Ticket #$tkId updated.");
        redirect('admin.php?tab=support');
    }

    // 13. Save Global Settings (Admin Only)
    if ($action === 'save_settings' && $isAdmin) {
        $keys = ['default_upi_id', 'min_deposit', 'min_withdrawal', 'referral_bonus', 'room_release_minutes', 'support_whatsapp'];
        $up = $pdo->prepare('INSERT INTO app_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)');
        foreach ($keys as $k) {
            if (isset($_POST[$k])) {
                $up->execute([$k, trim((string)$_POST[$k])]);
            }
        }
        log_audit((int)$me['id'], 'update_settings', 'config', 'app_config', 'Updated global settings');
        flash_set('ok', 'Global settings saved.');
        redirect('admin.php?tab=settings');
    }
}

// ---------------------- LOAD CONSOLE DATA ----------------------
$pdo = db();
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalTourneys = (int)$pdo->query('SELECT COUNT(*) FROM tournaments')->fetchColumn();
$totalTeams = (int)$pdo->query('SELECT COUNT(*) FROM teams')->fetchColumn();
$totalMatches = (int)$pdo->query('SELECT COUNT(*) FROM match_results')->fetchColumn();
$pendingRegsCount = (int)$pdo->query("SELECT COUNT(*) FROM registrations WHERE payment_status = 'pending'")->fetchColumn();
$pendingWalletCount = (int)$pdo->query("SELECT COUNT(*) FROM wallet_transactions WHERE status = 'pending'")->fetchColumn();
$openTicketsCount = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status <> 'resolved'")->fetchColumn();

$tournaments = $pdo->query('SELECT * FROM tournaments ORDER BY created_at DESC')->fetchAll();
$recentAudits = $pdo->query(
    'SELECT a.*, u.display_name AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_user_id ORDER BY a.created_at DESC LIMIT 25'
)->fetchAll();

$chartPayload = json_encode([
    'labels' => ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Today'],
    'users' => [max(1, (int)round($totalUsers * 0.2)), max(1, (int)round($totalUsers * 0.42)), max(1, (int)round($totalUsers * 0.65)), max(1, (int)round($totalUsers * 0.85)), $totalUsers],
    'tournaments' => [max(1, (int)round($totalTourneys * 0.3)), max(1, (int)round($totalTourneys * 0.5)), max(1, (int)round($totalTourneys * 0.7)), max(1, (int)round($totalTourneys * 0.88)), $totalTourneys],
    'matches' => [max(0, (int)round($totalMatches * 0.15)), max(0, (int)round($totalMatches * 0.35)), max(0, (int)round($totalMatches * 0.58)), max(0, (int)round($totalMatches * 0.8)), $totalMatches],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$sidebarItems = [
    ['tab' => 'dashboard',     'label' => 'Dashboard'],
    ['tab' => 'users',         'label' => 'Manage Users'],
    ['tab' => 'tournaments',   'label' => 'Tournaments'],
    ['tab' => 'payments',      'label' => 'Payments & Wallet', 'badge' => $pendingRegsCount + $pendingWalletCount],
    ['tab' => 'participants',  'label' => 'Participants'],
    ['tab' => 'teams',         'label' => 'Manage Teams'],
    ['tab' => 'rooms',         'label' => 'Publish Room'],
    ['tab' => 'results',       'label' => 'Results & Winner'],
    ['tab' => 'notifications', 'label' => 'Send Notification'],
    ['tab' => 'support',       'label' => 'Support Tickets', 'badge' => $openTicketsCount],
    ['tab' => 'audit',         'label' => 'Audit Logs'],
];
if ($isAdmin) {
    $sidebarItems[] = ['tab' => 'settings', 'label' => 'Settings'];
}

$pageTitle = ($isAdmin ? 'Admin' : 'Moderator') . ' Console — SHADIX ESPORTS';
$activePage = 'admin';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-layout">
  <!-- LEFT NEON SIDEBAR -->
  <aside class="admin-sidebar">
    <div style="padding:8px 10px 12px;border-bottom:1px solid var(--edge);margin-bottom:8px;">
      <div class="font-display" style="font-size:20px;font-weight:800;">SHADIX <span class="text-purple">CONTROL</span></div>
      <div class="text-xs text-gold"><?= e(role_label($me['role'])) ?> Console</div>
    </div>
    <?php foreach ($sidebarItems as $si): ?>
      <a href="admin.php?tab=<?= e($si['tab']) ?>" class="admin-nav-item <?= $section === $si['tab'] ? 'active' : '' ?>">
        <span><?= e($si['label']) ?></span>
        <?php if (!empty($si['badge'])): ?>
          <span class="badge badge-pending" style="font-size:10px;padding:1px 6px;"><?= (int)$si['badge'] ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <!-- RIGHT CONTENT AREA -->
  <div class="flex-col gap-5">
    <?php if ($section === 'dashboard'): ?>
      <div class="card" style="padding:20px 24px;background:linear-gradient(120deg,rgba(147,51,234,0.28) 0%,var(--surface) 60%,rgba(245,158,11,0.12) 100%);border-color:var(--edge-bright);">
        <h1 class="font-display" style="font-size:32px;">Welcome Back, <span class="text-gold"><?= e($me['display_name']) ?>!</span></h1>
        <div class="text-sm text-dim">Manage tournaments, approve UPI payments, publish 15-minute gated custom rooms, and post live scores.</div>
      </div>

      <section class="kpi-grid" style="margin-top:0;">
        <div class="kpi-card kpi-blue"><div class="kpi-icon">👤</div><div><div class="kpi-label">Total Users</div><div class="kpi-val"><?= number_format($totalUsers) ?></div></div></div>
        <div class="kpi-card kpi-gold"><div class="kpi-icon">🏆</div><div><div class="kpi-label">Tournaments</div><div class="kpi-val"><?= number_format($totalTourneys) ?></div></div></div>
        <div class="kpi-card kpi-emerald"><div class="kpi-icon">🛡️</div><div><div class="kpi-label">Squads</div><div class="kpi-val"><?= number_format($totalTeams) ?></div></div></div>
        <div class="kpi-card kpi-purple"><div class="kpi-icon">🎮</div><div><div class="kpi-label">Match Rows</div><div class="kpi-val"><?= number_format($totalMatches) ?></div></div></div>
      </section>

      <div class="grid-2">
        <div class="card card-pad">
          <div class="flex items-center justify-between mb-2">
            <h2 class="font-display" style="font-size:20px;">Platform Overview</h2>
            <span class="text-xs text-muted">Blue: Users • Purple: Tourneys • Green: Rows</span>
          </div>
          <div class="chart-box">
            <canvas id="admin-overview-chart" data-chart="<?= e($chartPayload) ?>"></canvas>
          </div>
        </div>
        <div class="card card-pad">
          <div class="flex items-center justify-between mb-3">
            <h2 class="font-display" style="font-size:20px;">Recent Tournaments</h2>
            <a href="admin.php?tab=tournaments" class="text-xs text-purple font-bold">View All →</a>
          </div>
          <div class="flex-col gap-2">
            <?php foreach (array_slice($tournaments, 0, 4) as $t): ?>
              <div class="flex items-center justify-between gap-2" style="background:#0c0818;border:1px solid var(--edge);border-radius:8px;padding:10px 12px;">
                <div>
                  <div class="font-bold text-sm"><?= e($t['title']) ?></div>
                  <div class="text-xs text-muted"><?= e($t['mode']) ?> • <?= e(format_short_date($t['starts_at'])) ?></div>
                </div>
                <span class="badge badge-<?= e($t['status']) ?>"><?= e($t['status']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="grid-2">
        <div class="card card-pad">
          <h2 class="font-display mb-3" style="font-size:20px;">Recent Activities</h2>
          <div class="flex-col gap-2">
            <?php foreach (array_slice($recentAudits, 0, 6) as $al): ?>
              <div class="flex items-center justify-between gap-2 text-xs" style="border-bottom:1px solid rgba(46,27,84,0.5);padding-bottom:7px;">
                <span><strong class="text-purple"><?= e($al['actor_name'] ?: 'System') ?></strong> — <?= e(str_replace('_', ' ', $al['action'])) ?></span>
                <span class="font-mono text-muted"><?= e(format_short_date($al['created_at'])) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card card-pad">
          <h2 class="font-display mb-3" style="font-size:20px;">Quick Actions</h2>
          <div class="quick-actions-grid">
            <a href="admin.php?tab=tournaments" class="quick-tile text-purple">＋ Add Tournament</a>
            <a href="admin.php?tab=payments" class="quick-tile text-gold">₹ Approve Payments</a>
            <a href="admin.php?tab=rooms" class="quick-tile text-emerald">🔑 Publish Room</a>
            <a href="admin.php?tab=results" class="quick-tile text-blue">📊 Post Results</a>
            <a href="admin.php?tab=notifications" class="quick-tile">🔔 Notify Players</a>
            <a href="admin.php?tab=users" class="quick-tile">👥 Manage Users</a>
          </div>
        </div>
      </div>

    <?php elseif ($section === 'users'):
      $users = $pdo->query('SELECT id, email, display_name, ign, ff_uid, role, wallet_balance, winning_total, is_active, created_at FROM users ORDER BY created_at DESC LIMIT 200')->fetchAll();
    ?>
      <div class="card">
        <div class="card-pad" style="border-bottom:1px solid var(--edge);">
          <h1 class="font-display" style="font-size:26px;">Manage Users (<?= count($users) ?>)</h1>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr><th>Player</th><th>Role</th><th>Wallet</th><th>Status</th><th>Update</th></tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td>
                    <div class="font-bold"><?= e($u['display_name']) ?></div>
                    <div class="text-xs text-muted"><?= e($u['email']) ?> <?= $u['ff_uid'] ? '• UID ' . e($u['ff_uid']) : '' ?></div>
                  </td>
                  <td><span class="badge badge-purple"><?= e($u['role']) ?></span></td>
                  <td class="font-mono text-emerald font-bold">₹<?= number_format((int)$u['wallet_balance']) ?></td>
                  <td><span class="badge <?= (int)$u['is_active'] ? 'badge-live' : 'badge-rejected' ?>"><?= (int)$u['is_active'] ? 'Active' : 'Banned' ?></span></td>
                  <td>
                    <form method="post" action="admin.php?tab=users" class="flex flex-wrap gap-2 items-center">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_user">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <?php if ($isAdmin): ?>
                        <select name="role" class="select" style="width:auto;padding:4px 8px;font-size:12px;">
                          <?php foreach (['participant','captain','moderator','admin'] as $rl): ?>
                            <option value="<?= $rl ?>" <?= $u['role'] === $rl ? 'selected' : '' ?>><?= $rl ?></option>
                          <?php endforeach; ?>
                        </select>
                        <input type="number" name="wallet_delta" class="input font-mono" style="width:80px;padding:4px 8px;font-size:12px;" placeholder="+/- ₹" value="0">
                      <?php endif; ?>
                      <label class="text-xs flex items-center gap-1">
                        <input type="checkbox" name="is_active" value="1" <?= (int)$u['is_active'] ? 'checked' : '' ?>> Active
                      </label>
                      <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($section === 'tournaments'): ?>
      <div class="card card-pad">
        <h2 class="font-display mb-3" style="font-size:24px;">Add New <span class="text-purple">Tournament</span></h2>
        <form method="post" action="admin.php?tab=tournaments">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_tournament">
          <div class="form-grid-3">
            <div class="field"><label>Title</label><input type="text" name="title" class="input" required placeholder="Bermuda Night Cup"></div>
            <div class="field">
              <label>Mode</label>
              <select name="mode" class="select">
                <option>Squad</option><option>Duo</option><option>Solo</option><option>Clash Squad</option><option>Lone Wolf 1v1</option>
              </select>
            </div>
            <div class="field">
              <label>Map</label>
              <select name="map_name" class="select">
                <option>Bermuda</option><option>Purgatory</option><option>Kalahari</option><option>Alpine</option><option>NeXTerra</option>
              </select>
            </div>
          </div>
          <div class="form-grid-3">
            <div class="field"><label>Entry Fee (₹, 0 = Free)</label><input type="number" name="entry_fee" class="input font-mono" value="50" min="0"></div>
            <div class="field"><label>Prize Pool (₹)</label><input type="number" name="prize_pool" class="input font-mono" value="5000" min="0"></div>
            <div class="field"><label>Max Slots</label><input type="number" name="max_slots" class="input font-mono" value="12" min="2" max="100"></div>
          </div>
          <div class="form-grid-3">
            <div class="field"><label>Start Date &amp; Time</label><input type="datetime-local" name="starts_at" class="input" required></div>
            <div class="field">
              <label>Status</label>
              <select name="status" class="select"><option value="upcoming">upcoming</option><option value="live">live</option><option value="completed">completed</option></select>
            </div>
            <div class="field"><label>Official UPI ID</label><input type="text" name="upi_id" class="input font-mono" value="<?= e(get_app_config()['default_upi_id']) ?>"></div>
          </div>
          <div class="field"><label>Rules</label><textarea name="rules" class="textarea" placeholder="Mobile only. No emulators or panels."></textarea></div>
          <button type="submit" class="btn btn-primary">Create Tournament</button>
        </form>
      </div>

      <div class="card card-pad">
        <h2 class="font-display mb-3" style="font-size:22px;">Existing Tournaments (<?= count($tournaments) ?>)</h2>
        <div class="flex-col gap-3">
          <?php foreach ($tournaments as $t): ?>
            <form method="post" action="admin.php?tab=tournaments" style="background:#0c0818;border:1px solid var(--edge);border-radius:10px;padding:12px;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_tournament">
              <input type="hidden" name="tournament_id" value="<?= (int)$t['id'] ?>">
              <div class="form-grid-3">
                <div class="field" style="margin-bottom:8px;"><label>Title</label><input type="text" name="title" class="input" value="<?= e($t['title']) ?>"></div>
                <div class="field" style="margin-bottom:8px;">
                  <label>Status</label>
                  <select name="status" class="select">
                    <?php foreach (['upcoming','live','completed','cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="field" style="margin-bottom:8px;"><label>Start Time</label><input type="datetime-local" name="starts_at" class="input" value="<?= e(date('Y-m-d\TH:i', strtotime($t['starts_at']))) ?>"></div>
              </div>
              <div class="form-grid-3">
                <div class="field" style="margin-bottom:8px;"><label>Fee (₹)</label><input type="number" name="entry_fee" class="input font-mono" value="<?= (int)$t['entry_fee'] ?>"></div>
                <div class="field" style="margin-bottom:8px;"><label>Prize (₹)</label><input type="number" name="prize_pool" class="input font-mono" value="<?= (int)$t['prize_pool'] ?>"></div>
                <div class="field" style="margin-bottom:8px;"><label>Slots</label><input type="number" name="max_slots" class="input font-mono" value="<?= (int)$t['max_slots'] ?>"></div>
              </div>
              <input type="hidden" name="upi_id" value="<?= e($t['upi_id']) ?>">
              <input type="hidden" name="rules" value="<?= e($t['rules'] ?? '') ?>">
              <div class="flex gap-2 mt-2">
                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                <?php if ($isAdmin): ?>
                  <button type="submit" class="btn btn-danger btn-sm" formaction="admin.php?tab=tournaments" name="action" value="delete_tournament" onclick="return confirm('Delete this tournament permanently?');">Delete</button>
                <?php endif; ?>
              </div>
            </form>
          <?php endforeach; ?>
        </div>
      </div>

    <?php elseif ($section === 'payments'):
      $regs = $pdo->query("SELECT r.*, t.title AS tourney_title, u.email FROM registrations r JOIN tournaments t ON t.id = r.tournament_id JOIN users u ON u.id = r.user_id ORDER BY FIELD(r.payment_status,'pending','approved','free','rejected'), r.created_at DESC LIMIT 80")->fetchAll();
      $wtxs = $pdo->query("SELECT w.*, u.display_name, u.email FROM wallet_transactions w JOIN users u ON u.id = w.user_id WHERE w.type IN ('deposit','withdrawal') ORDER BY FIELD(w.status,'pending','approved','completed','rejected'), w.created_at DESC LIMIT 80")->fetchAll();
    ?>
      <div class="card">
        <div class="card-pad" style="border-bottom:1px solid var(--edge);">
          <h2 class="font-display" style="font-size:24px;">Tournament UPI Registrations (Pending: <?= $pendingRegsCount ?>)</h2>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Player / Squad</th><th>Tournament</th><th>UTR &amp; Proof</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($regs as $r): ?>
                <tr>
                  <td><strong><?= e($r['team_name_snapshot']) ?></strong><div class="text-xs text-muted"><?= e($r['email']) ?></div></td>
                  <td><?= e($r['tourney_title']) ?><div class="text-xs font-mono text-gold">₹<?= (int)$r['payment_amount'] ?> (<?= e($r['payment_method']) ?>)</div></td>
                  <td>
                    <div class="font-mono text-xs"><?= e($r['payment_utr'] ?: '—') ?></div>
                    <?php if ($r['payment_proof_url'] && is_safe_url($r['payment_proof_url'])): ?>
                      <a href="<?= e($r['payment_proof_url']) ?>" target="_blank" rel="noopener" class="text-xs text-blue">View Proof ↗</a>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge <?= in_array($r['payment_status'],['approved','free'],true)?'badge-live':($r['payment_status']==='rejected'?'badge-rejected':'badge-pending') ?>"><?= e($r['payment_status']) ?></span></td>
                  <td>
                    <?php if ($r['payment_status'] === 'pending'): ?>
                      <form method="post" action="admin.php?tab=payments" class="flex gap-2 items-center">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="review_registration">
                        <input type="hidden" name="registration_id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" name="decision" value="approved" class="btn btn-emerald btn-sm">Approve</button>
                        <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                      </form>
                    <?php else: ?><span class="text-xs text-muted">Done</span><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-pad" style="border-bottom:1px solid var(--edge);">
          <h2 class="font-display" style="font-size:24px;">Wallet Deposits &amp; Withdrawals (Pending: <?= $pendingWalletCount ?>)</h2>
          <div class="text-xs text-muted">Rejecting a pending withdrawal automatically refunds the reserved amount to the player's wallet.</div>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>User</th><th>Type / Amount</th><th>UPI / UTR</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($wtxs as $w): ?>
                <tr>
                  <td><strong><?= e($w['display_name']) ?></strong><div class="text-xs text-muted"><?= e($w['email']) ?></div></td>
                  <td><span class="badge badge-purple"><?= e($w['type']) ?></span> <span class="font-mono font-bold">₹<?= number_format(abs((int)$w['amount'])) ?></span></td>
                  <td class="font-mono text-xs"><?= e($w['upi_id'] ?: '') ?> <?= $w['utr'] ? '• UTR ' . e($w['utr']) : '' ?></td>
                  <td><span class="badge <?= in_array($w['status'],['approved','completed'],true)?'badge-live':($w['status']==='rejected'?'badge-rejected':'badge-pending') ?>"><?= e($w['status']) ?></span></td>
                  <td>
                    <?php if ($w['status'] === 'pending'): ?>
                      <form method="post" action="admin.php?tab=payments" class="flex gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="review_wallet">
                        <input type="hidden" name="tx_id" value="<?= (int)$w['id'] ?>">
                        <button type="submit" name="decision" value="approved" class="btn btn-emerald btn-sm">Approve</button>
                        <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                      </form>
                    <?php else: ?><span class="text-xs text-muted">Done</span><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($section === 'participants'):
      $parts = $pdo->query('SELECT r.*, t.title AS tourney_title FROM registrations r JOIN tournaments t ON t.id = r.tournament_id ORDER BY r.created_at DESC LIMIT 120')->fetchAll();
    ?>
      <div class="card">
        <div class="card-pad" style="border-bottom:1px solid var(--edge);"><h1 class="font-display" style="font-size:24px;">Participants Roster (<?= count($parts) ?>)</h1></div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Slot</th><th>Team / Player</th><th>IGN / UID</th><th>Tournament</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($parts as $p): ?>
                <tr>
                  <td class="font-mono">#<?= e($p['slot_number'] ?? '—') ?></td>
                  <td><strong><?= e($p['team_name_snapshot']) ?></strong></td>
                  <td class="font-mono text-xs"><?= e($p['captain_ign']) ?> • <?= e($p['captain_ff_uid']) ?></td>
                  <td><?= e($p['tourney_title']) ?></td>
                  <td><span class="badge <?= in_array($p['payment_status'],['approved','free'],true)?'badge-live':'badge-pending' ?>"><?= e($p['payment_status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($section === 'teams'):
      $teams = $pdo->query('SELECT t.*, u.display_name AS captain_name FROM teams t JOIN users u ON u.id = t.captain_user_id ORDER BY t.created_at DESC')->fetchAll();
    ?>
      <div class="card">
        <div class="card-pad" style="border-bottom:1px solid var(--edge);"><h1 class="font-display" style="font-size:24px;">Manage Teams (<?= count($teams) ?>)</h1></div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Squad</th><th>Captain</th><th>Invite Code</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($teams as $tm): ?>
                <tr>
                  <td><span class="badge badge-purple font-mono"><?= e($tm['tag']) ?></span> <strong><?= e($tm['name']) ?></strong></td>
                  <td><?= e($tm['captain_name']) ?></td>
                  <td class="font-mono text-xs"><?= e($tm['invite_code'] ?? '—') ?></td>
                  <td>
                    <form method="post" action="admin.php?tab=teams" onsubmit="return confirm('Delete squad?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="admin_delete_team">
                      <input type="hidden" name="team_id" value="<?= (int)$tm['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($section === 'rooms'): ?>
      <div class="card card-pad">
        <h1 class="font-display mb-2" style="font-size:26px;">Publish Custom <span class="text-emerald">Room ID &amp; Password</span></h1>
        <div class="text-sm text-dim mb-4">Credentials are shown to confirmed participants 15 minutes before match start unless you check "Unlock Early Override".</div>
        <div class="flex-col gap-3">
          <?php foreach ($tournaments as $t): ?>
            <form method="post" action="admin.php?tab=rooms" style="background:#0c0818;border:1px solid var(--edge);border-radius:10px;padding:14px;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="publish_room">
              <input type="hidden" name="tournament_id" value="<?= (int)$t['id'] ?>">
              <div class="flex items-center justify-between flex-wrap gap-2 mb-2">
                <strong><?= e($t['title']) ?></strong>
                <span class="text-xs font-mono text-gold">Starts: <?= e(format_short_date($t['starts_at'])) ?></span>
              </div>
              <div class="form-grid-2">
                <div class="field" style="margin-bottom:8px;"><label>Room ID</label><input type="text" name="room_id" class="input font-mono" value="<?= e($t['room_id'] ?? '') ?>" placeholder="88421059"></div>
                <div class="field" style="margin-bottom:8px;"><label>Room Password</label><input type="text" name="room_password" class="input font-mono" value="<?= e($t['room_password'] ?? '') ?>" placeholder="SDX4"></div>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-4">
                  <label class="text-xs flex items-center gap-1"><input type="checkbox" name="room_published" value="1" <?= (int)$t['room_published'] ? 'checked' : '' ?>> Published</label>
                  <label class="text-xs flex items-center gap-1 text-gold"><input type="checkbox" name="room_early_override" value="1" <?= (int)$t['room_early_override'] ? 'checked' : '' ?>> Unlock Early Override (skip 15-min wait)</label>
                </div>
                <button type="submit" class="btn btn-emerald btn-sm">Save Room</button>
              </div>
            </form>
          <?php endforeach; ?>
        </div>
      </div>

    <?php elseif ($section === 'results'): ?>
      <div class="grid-2">
        <div class="card card-pad">
          <h2 class="font-display mb-3" style="font-size:24px;">Post Match Score</h2>
          <form method="post" action="admin.php?tab=results">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_result">
            <div class="field">
              <label>Tournament</label>
              <select name="tournament_id" class="select">
                <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-grid-3">
              <div class="field"><label>Match #</label><input type="number" name="match_number" class="input font-mono" value="1" min="1"></div>
              <div class="field"><label>Placement</label><input type="number" name="placement" id="score-placement" class="input font-mono" value="1" min="1"></div>
              <div class="field"><label>Kills</label><input type="number" name="kills" id="score-kills" class="input font-mono" value="8" min="0"></div>
            </div>
            <div class="form-grid-2">
              <div class="field"><label>Team / Player Name</label><input type="text" name="team_name" class="input" required placeholder="Garuda Esports"></div>
              <div class="field"><label>Tag</label><input type="text" name="team_tag" class="input font-mono" maxlength="8" required placeholder="GRD"></div>
            </div>
            <div class="alert alert-info mb-3" style="margin:0 0 12px;" id="score-preview">Preview: 12 placement + 8 kill = 20 pts</div>
            <button type="submit" class="btn btn-primary w-full">Save Result Row</button>
          </form>
        </div>

        <div class="card card-pad">
          <h2 class="font-display mb-3" style="font-size:24px;">Declare Winner &amp; <span class="text-gold">Prize Payout</span></h2>
          <form method="post" action="admin.php?tab=results">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="declare_winner">
            <div class="field">
              <label>Tournament</label>
              <select name="tournament_id" class="select">
                <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>Champion Team / Player Name</label><input type="text" name="winner_team_name" class="input" required placeholder="Garuda Esports"></div>
            <div class="field"><label>Winner Account Email (Optional Wallet Credit)</label><input type="email" name="winner_email" class="input" placeholder="captain@example.com"></div>
            <div class="field"><label>Wallet Prize Credit (₹, Optional)</label><input type="number" name="prize_amount" class="input font-mono" value="0" min="0"></div>
            <button type="submit" class="btn btn-gold w-full">Crown Winner &amp; Complete</button>
          </form>
        </div>
      </div>

    <?php elseif ($section === 'notifications'): ?>
      <div class="card card-pad">
        <h1 class="font-display mb-3" style="font-size:24px;">Send Broadcast / Targeted Notification</h1>
        <form method="post" action="admin.php?tab=notifications">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="send_notification">
          <div class="form-grid-2">
            <div class="field">
              <label>Target Audience</label>
              <select name="target_role" class="select">
                <option value="all">All Users</option>
                <option value="captain">Team Captains Only</option>
                <option value="participant">Participants Only</option>
                <option value="moderator">Moderators Only</option>
              </select>
            </div>
            <div class="field"><label>Specific User Email (Overrides Audience)</label><input type="email" name="target_email" class="input" placeholder="Optional single user"></div>
          </div>
          <div class="field"><label>Title</label><input type="text" name="title" class="input" required maxlength="120" placeholder="Custom Room Starting Soon"></div>
          <div class="field"><label>Message</label><textarea name="message" class="textarea" required placeholder="Room ID unlocks in 15 minutes..."></textarea></div>
          <button type="submit" class="btn btn-primary">Send Notification</button>
        </form>
      </div>

    <?php elseif ($section === 'support'):
      $tickets = $pdo->query('SELECT s.*, u.display_name, u.email FROM support_tickets s JOIN users u ON u.id = s.user_id ORDER BY FIELD(s.status,\'open\',\'in_progress\',\'resolved\'), s.created_at DESC LIMIT 60')->fetchAll();
    ?>
      <div class="card card-pad">
        <h1 class="font-display mb-3" style="font-size:24px;">Support Tickets (<?= count($tickets) ?>)</h1>
        <div class="flex-col gap-3">
          <?php foreach ($tickets as $tk): ?>
            <form method="post" action="admin.php?tab=support" style="background:#0c0818;border:1px solid var(--edge);border-radius:10px;padding:14px;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="reply_ticket">
              <input type="hidden" name="ticket_id" value="<?= (int)$tk['id'] ?>">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <strong><?= e($tk['subject']) ?> <span class="text-xs text-muted">by <?= e($tk['display_name']) ?> (<?= e($tk['email']) ?>)</span></strong>
                <span class="badge <?= $tk['status'] === 'resolved' ? 'badge-live' : 'badge-pending' ?>"><?= e($tk['status']) ?></span>
              </div>
              <p class="text-sm text-dim mt-2" style="margin:6px 0;"><?= e($tk['message']) ?></p>
              <div class="form-grid-2 mt-2">
                <input type="text" name="admin_reply" class="input" placeholder="Write reply..." value="<?= e($tk['admin_reply'] ?? '') ?>">
                <div class="flex gap-2">
                  <select name="status" class="select">
                    <option value="in_progress" <?= $tk['status'] === 'in_progress' ? 'selected' : '' ?>>in_progress</option>
                    <option value="resolved" <?= $tk['status'] === 'resolved' ? 'selected' : '' ?>>resolved</option>
                  </select>
                  <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                </div>
              </div>
            </form>
          <?php endforeach; ?>
        </div>
      </div>

    <?php elseif ($section === 'audit'): ?>
      <div class="card">
        <div class="card-pad" style="border-bottom:1px solid var(--edge);"><h1 class="font-display" style="font-size:24px;">Audit Logs</h1></div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th><th>Details</th></tr></thead>
            <tbody>
              <?php foreach ($recentAudits as $al): ?>
                <tr>
                  <td class="font-mono text-xs text-muted"><?= e(format_short_date($al['created_at'])) ?></td>
                  <td><?= e($al['actor_name'] ?: 'System') ?></td>
                  <td><span class="badge badge-purple"><?= e($al['action']) ?></span></td>
                  <td class="font-mono text-xs"><?= e($al['target_type']) ?> #<?= e($al['target_id']) ?></td>
                  <td class="text-xs text-dim"><?= e($al['details'] ?? '') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($section === 'settings' && $isAdmin):
      $cfg = get_app_config();
    ?>
      <div class="card card-pad">
        <h1 class="font-display mb-3" style="font-size:24px;">Global Platform Settings</h1>
        <form method="post" action="admin.php?tab=settings">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_settings">
          <div class="form-grid-2">
            <div class="field"><label>Default Official UPI ID</label><input type="text" name="default_upi_id" class="input font-mono" value="<?= e($cfg['default_upi_id']) ?>"></div>
            <div class="field"><label>Support WhatsApp</label><input type="text" name="support_whatsapp" class="input font-mono" value="<?= e($cfg['support_whatsapp']) ?>"></div>
          </div>
          <div class="form-grid-3">
            <div class="field"><label>Min Deposit (₹)</label><input type="number" name="min_deposit" class="input font-mono" value="<?= e($cfg['min_deposit']) ?>"></div>
            <div class="field"><label>Min Withdrawal (₹)</label><input type="number" name="min_withdrawal" class="input font-mono" value="<?= e($cfg['min_withdrawal']) ?>"></div>
            <div class="field"><label>Referral Bonus (₹)</label><input type="number" name="referral_bonus" class="input font-mono" value="<?= e($cfg['referral_bonus']) ?>"></div>
          </div>
          <div class="field"><label>Room Release Lead Time (Minutes)</label><input type="number" name="room_release_minutes" class="input font-mono" value="<?= e($cfg['room_release_minutes']) ?>"></div>
          <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

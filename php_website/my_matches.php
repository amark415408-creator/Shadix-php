<?php
/**
 * SHADIX ESPORTS — My Matches & 15-Minute Gated Custom Room Credentials
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$me = require_auth();
$pageTitle = 'My Matches & Room ID — SHADIX ESPORTS';
$activePage = 'my_matches';

$stmt = db()->prepare(
    'SELECT r.*, t.title, t.mode, t.map_name, t.starts_at, t.status AS tourney_status,
            t.prize_pool, t.room_id, t.room_password, t.room_published, t.room_early_override, t.image_url
     FROM registrations r
     JOIN tournaments t ON t.id = r.tournament_id
     WHERE r.user_id = ?
     ORDER BY FIELD(t.status, \'live\', \'upcoming\', \'completed\', \'cancelled\'), t.starts_at ASC'
);
$stmt->execute([(int)$me['id']]);
$matches = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">My Matches &amp; <span class="text-purple">Rooms</span></h1>
    <div class="text-sm text-dim">Custom Room ID &amp; Password unlock automatically <strong class="text-gold">15 minutes before match start</strong> for confirmed entries.</div>
  </div>
  <a href="index.php#tournaments" class="btn btn-primary btn-sm">Join Another Match</a>
</div>

<?php if (empty($matches)): ?>
  <div class="card empty-state">
    <div class="empty-icon">🎮</div>
    <div class="font-bold">You haven't joined any tournaments yet</div>
    <div class="text-sm text-muted mt-1">Register for an open squad, duo, or solo lobby to access room credentials here.</div>
    <a href="index.php#tournaments" class="btn btn-primary mt-4">Browse Open Lobbies</a>
  </div>
<?php else: ?>
  <div class="grid-2">
    <?php foreach ($matches as $m):
      $access = evaluate_room_access([
          'user_role' => $me['role'],
          'payment_status' => $m['payment_status'],
          'room_published' => $m['room_published'],
          'room_early_override' => $m['room_early_override'],
          'starts_at' => $m['starts_at'],
      ]);
      $payBadge = match ($m['payment_status']) {
          'approved', 'free' => 'badge-live',
          'rejected'         => 'badge-rejected',
          default            => 'badge-pending',
      };
    ?>
      <div class="card card-pad">
        <div class="flex items-center justify-between flex-wrap gap-2">
          <div class="flex gap-2 items-center">
            <span class="badge badge-<?= e($m['tourney_status']) ?>"><?= e($m['tourney_status']) ?></span>
            <span class="badge badge-purple"><?= e($m['mode']) ?></span>
          </div>
          <span class="badge <?= $payBadge ?>"><?= e(payment_status_label($m['payment_status'])) ?></span>
        </div>

        <h2 class="font-display mt-3" style="font-size:24px;"><?= e($m['title']) ?></h2>
        <div class="text-xs text-dim mt-1">
          <?= e($m['map_name']) ?> • Starts: <strong class="text-gold font-mono"><?= e(format_short_date($m['starts_at'])) ?></strong>
          <?php if ($m['slot_number']): ?>
            • Slot <strong class="text-purple font-mono">#<?= (int)$m['slot_number'] ?></strong>
          <?php endif; ?>
        </div>

        <div class="tourney-meta mt-3">
          <div class="meta-box">
            <div class="meta-box-label">Entry Name</div>
            <div class="meta-box-val truncate" style="font-size:12px;"><?= e($m['team_name_snapshot']) ?></div>
          </div>
          <div class="meta-box">
            <div class="meta-box-label">Method</div>
            <div class="meta-box-val"><?= e($m['payment_method']) ?></div>
          </div>
          <div class="meta-box">
            <div class="meta-box-label">Prize Pool</div>
            <div class="meta-box-val text-gold"><?= e(format_inr_always((int)$m['prize_pool'])) ?></div>
          </div>
        </div>

        <?php if ($m['payment_status'] === 'rejected' && $m['rejection_reason']): ?>
          <div class="alert alert-err mt-3" style="margin-top:12px;">
            <span>Rejection Reason: <?= e($m['rejection_reason']) ?></span>
          </div>
        <?php endif; ?>

        <div class="mt-4">
          <?php if ($access['allowed'] && !empty($m['room_id'])): ?>
            <div class="room-box">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-emerald" style="text-transform:uppercase;">🔓 Custom Room Live</span>
                <span class="text-xs text-dim"><?= e($access['reason']) ?></span>
              </div>
              <div class="cred-row">
                <div>
                  <div class="text-xs text-muted">ROOM ID</div>
                  <div class="font-mono font-bold" style="font-size:16px;"><?= e($m['room_id']) ?></div>
                </div>
                <button type="button" class="btn btn-emerald btn-sm" data-copy="<?= e($m['room_id']) ?>">Copy ID</button>
              </div>
              <div class="cred-row">
                <div>
                  <div class="text-xs text-muted">PASSWORD</div>
                  <div class="font-mono font-bold" style="font-size:16px;"><?= e($m['room_password'] ?? '—') ?></div>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e($m['room_password'] ?? '') ?>">Copy Pass</button>
              </div>
            </div>
          <?php else: ?>
            <div class="room-locked">
              <div class="text-xs font-bold text-gold" style="text-transform:uppercase;">🔒 Room Credentials Locked</div>
              <div class="text-sm text-dim mt-1"><?= e($access['reason']) ?></div>
              <?php if (in_array($m['payment_status'], ['approved', 'free'], true) && $access['ms_remaining'] > 0 && $access['unlock_at_iso']): ?>
                <div class="flex items-center justify-between mt-3">
                  <div>
                    <div class="text-xs text-muted">Unlocks in</div>
                    <div class="countdown-box" data-unlock-at="<?= e($access['unlock_at_iso']) ?>">--:--</div>
                  </div>
                  <a href="my_matches.php" class="btn btn-gold btn-sm hidden refresh-room-btn">Refresh Room</a>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * SHADIX ESPORTS — Squads, Team Creation, Invite Codes & Captain Roster Management
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$me = require_auth();
$pageTitle = 'Teams & Squads — SHADIX ESPORTS';
$activePage = 'teams';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_team') {
        $name = trim((string)($_POST['name'] ?? ''));
        $tag = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['tag'] ?? '')));
        $region = trim((string)($_POST['region'] ?? 'India'));
        $logoColor = trim((string)($_POST['logo_color'] ?? '#9333EA'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $logoColor)) {
            $logoColor = '#9333EA';
        }
        $ign1 = trim((string)($_POST['captain_ign'] ?? ($me['ign'] ?: $me['display_name'])));
        $uid1 = trim((string)($_POST['captain_uid'] ?? ($me['ff_uid'] ?? '')));

        if (strlen($name) < 3 || strlen($name) > 60 || strlen($tag) < 2 || strlen($tag) > 6 || !is_valid_ff_uid($uid1)) {
            flash_set('err', 'Provide a team name (3–60 chars), tag (2–6 chars), and valid 6–14 digit Captain Free Fire UID.');
            redirect('teams.php');
        }

        $members = [[
            'ign' => $ign1,
            'ff_uid' => $uid1,
            'role' => 'Captain',
            'user_id' => (int)$me['id'],
        ]];
        for ($i = 2; $i <= 4; $i++) {
            $mIgn = trim((string)($_POST["member_{$i}_ign"] ?? ''));
            $mUid = trim((string)($_POST["member_{$i}_uid"] ?? ''));
            if ($mIgn !== '' && is_valid_ff_uid($mUid)) {
                $members[] = ['ign' => $mIgn, 'ff_uid' => $mUid, 'role' => 'Player'];
            }
        }

        try {
            $inviteCode = generate_short_code('SQD');
            $stmt = db()->prepare(
                'INSERT INTO teams (name, tag, captain_user_id, invite_code, region, logo_color, members_json)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $tag, (int)$me['id'], $inviteCode, $region ?: 'India', $logoColor, json_encode($members)]);

            // Promote participant to Team Captain automatically
            if ($me['role'] === 'participant') {
                db()->prepare("UPDATE users SET role = 'captain' WHERE id = ?")->execute([(int)$me['id']]);
            }
            log_audit((int)$me['id'], 'create_team', 'team', (int)db()->lastInsertId(), "Created squad $name [$tag]");
            flash_set('ok', "Squad \"$name\" created! Share invite code $inviteCode with your teammates.");
        } catch (PDOException) {
            flash_set('err', 'A squad with that name already exists. Please choose another name.');
        }
        redirect('teams.php');
    }

    if ($action === 'join_invite') {
        $code = strtoupper(trim((string)($_POST['invite_code'] ?? '')));
        $ign = trim((string)($_POST['ign'] ?? ($me['ign'] ?: $me['display_name'])));
        $ffUid = trim((string)($_POST['ff_uid'] ?? ($me['ff_uid'] ?? '')));
        if ($code === '' || $ign === '' || !is_valid_ff_uid($ffUid)) {
            flash_set('err', 'Enter a valid invite code, IGN, and 6–14 digit Free Fire UID.');
            redirect('teams.php');
        }
        $stmt = db()->prepare('SELECT * FROM teams WHERE UPPER(invite_code) = ? LIMIT 1');
        $stmt->execute([$code]);
        $team = $stmt->fetch();
        if (!$team) {
            flash_set('err', 'Invite code not found. Double-check with your Team Captain.');
            redirect('teams.php');
        }
        $members = json_decode((string)$team['members_json'], true);
        if (!is_array($members)) {
            $members = [];
        }
        if (count($members) >= 6) {
            flash_set('err', 'This squad roster is already full (6 players max).');
            redirect('teams.php');
        }
        foreach ($members as $mem) {
            if (($mem['ff_uid'] ?? '') === $ffUid || (isset($mem['user_id']) && (int)$mem['user_id'] === (int)$me['id'])) {
                flash_set('err', 'You or this Free Fire UID is already in this squad.');
                redirect('teams.php');
            }
        }
        $members[] = ['ign' => $ign, 'ff_uid' => $ffUid, 'role' => 'Player', 'user_id' => (int)$me['id']];
        db()->prepare('UPDATE teams SET members_json = ? WHERE id = ?')->execute([json_encode($members), (int)$team['id']]);
        log_audit((int)$me['id'], 'join_team', 'team', (int)$team['id'], "Joined via code $code");
        flash_set('ok', "You joined [{$team['tag']}] {$team['name']}!");
        redirect('teams.php');
    }

    if ($action === 'delete_team') {
        $teamId = (int)($_POST['team_id'] ?? 0);
        $del = db()->prepare('DELETE FROM teams WHERE id = ? AND captain_user_id = ?');
        $del->execute([$teamId, (int)$me['id']]);
        if ($del->rowCount() > 0) {
            log_audit((int)$me['id'], 'delete_team', 'team', $teamId, 'Captain deleted squad');
            flash_set('ok', 'Squad removed successfully.');
        } else {
            flash_set('err', 'Unable to delete squad.');
        }
        redirect('teams.php');
    }
}

$allTeams = db()->query(
    'SELECT t.*, u.display_name AS captain_name
     FROM teams t
     JOIN users u ON u.id = t.captain_user_id
     ORDER BY t.created_at DESC'
)->fetchAll();

$myTeams = array_filter($allTeams, static function (array $t) use ($me): bool {
    if ((int)$t['captain_user_id'] === (int)$me['id']) {
        return true;
    }
    $members = json_decode((string)$t['members_json'], true) ?: [];
    foreach ($members as $m) {
        if (isset($m['user_id']) && (int)$m['user_id'] === (int)$me['id']) {
            return true;
        }
    }
    return false;
});

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Teams &amp; <span class="text-purple">Squads</span></h1>
    <div class="text-sm text-dim">Create your Free Fire India squad to become a Team Captain or join a friend's squad with an invite code.</div>
  </div>
</div>

<div class="grid-2">
  <!-- CREATE SQUAD -->
  <div class="card card-pad">
    <h2 class="font-display mb-3" style="font-size:24px;">Create a <span class="text-purple">Squad</span></h2>
    <form method="post" action="teams.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_team">
      <div class="form-grid-2">
        <div class="field">
          <label>Squad Name</label>
          <input type="text" name="name" class="input" required maxlength="60" placeholder="Shadow Vipers">
        </div>
        <div class="field">
          <label>Tag (2–6 letters)</label>
          <input type="text" name="tag" class="input font-mono" required maxlength="6" placeholder="SDV">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="field">
          <label>Region</label>
          <input type="text" name="region" class="input" value="India" maxlength="40">
        </div>
        <div class="field">
          <label>Squad Banner Color</label>
          <input type="color" name="logo_color" class="input" value="#9333EA" style="height:42px;padding:4px;">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="field">
          <label>Captain IGN</label>
          <input type="text" name="captain_ign" class="input" required value="<?= e($me['ign'] ?: $me['display_name']) ?>">
        </div>
        <div class="field">
          <label>Captain FF UID</label>
          <input type="text" name="captain_uid" class="input font-mono" required pattern="\d{6,14}" value="<?= e($me['ff_uid'] ?? '') ?>" placeholder="1234567890">
        </div>
      </div>
      <div class="divider"></div>
      <div class="text-xs text-muted mb-2" style="text-transform:uppercase;font-weight:700;">Optional Roster Members (Players 2–4)</div>
      <?php for ($i = 2; $i <= 4; $i++): ?>
        <div class="form-grid-2">
          <div class="field">
            <input type="text" name="member_<?= $i ?>_ign" class="input" placeholder="Player <?= $i ?> IGN">
          </div>
          <div class="field">
            <input type="text" name="member_<?= $i ?>_uid" class="input font-mono" pattern="\d{6,14}" placeholder="Player <?= $i ?> FF UID">
          </div>
        </div>
      <?php endfor; ?>
      <button type="submit" class="btn btn-primary w-full">Create Squad &amp; Become Captain</button>
    </form>
  </div>

  <!-- JOIN VIA INVITE CODE -->
  <div class="flex-col gap-4">
    <div class="card card-pad">
      <h2 class="font-display mb-3" style="font-size:24px;">Join via <span class="text-emerald">Invite Code</span></h2>
      <form method="post" action="teams.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="join_invite">
        <div class="field">
          <label>Squad Invite Code</label>
          <input type="text" name="invite_code" class="input font-mono" required maxlength="20" placeholder="SQDXXXXXX" style="text-transform:uppercase;">
        </div>
        <div class="form-grid-2">
          <div class="field">
            <label>Your Free Fire IGN</label>
            <input type="text" name="ign" class="input" required value="<?= e($me['ign'] ?: $me['display_name']) ?>">
          </div>
          <div class="field">
            <label>Your Free Fire UID</label>
            <input type="text" name="ff_uid" class="input font-mono" required pattern="\d{6,14}" value="<?= e($me['ff_uid'] ?? '') ?>" placeholder="1234567890">
          </div>
        </div>
        <button type="submit" class="btn btn-emerald w-full">Join Squad</button>
      </form>
    </div>

    <div class="card card-pad">
      <h3 class="font-display mb-3" style="font-size:22px;">My Squads (<?= count($myTeams) ?>)</h3>
      <?php if (empty($myTeams)): ?>
        <div class="text-sm text-muted">You are not part of any squad yet. Create one or enter an invite code above.</div>
      <?php else: ?>
        <div class="flex-col gap-3">
          <?php foreach ($myTeams as $t):
            $members = json_decode((string)$t['members_json'], true) ?: [];
            $isCaptain = (int)$t['captain_user_id'] === (int)$me['id'];
          ?>
            <div style="background:#0c0818;border:1px solid var(--edge-bright);border-radius:10px;padding:14px;">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-2">
                  <span style="width:12px;height:12px;border-radius:50%;background:<?= e($t['logo_color']) ?>;display:inline-block;"></span>
                  <span class="badge badge-purple font-mono"><?= e($t['tag']) ?></span>
                  <strong><?= e($t['name']) ?></strong>
                </div>
                <?php if ($t['invite_code']): ?>
                  <button type="button" class="btn btn-secondary btn-sm font-mono" data-copy="<?= e($t['invite_code']) ?>">
                    Code: <?= e($t['invite_code']) ?>
                  </button>
                <?php endif; ?>
              </div>
              <div class="mt-2 flex flex-wrap gap-2">
                <?php foreach ($members as $m): ?>
                  <span class="badge" style="background:var(--panel);border-color:var(--edge);color:var(--text-dim);">
                    <?= e($m['ign'] ?? '') ?> • <span class="font-mono"><?= e($m['ff_uid'] ?? '') ?></span>
                  </span>
                <?php endforeach; ?>
              </div>
              <?php if ($isCaptain): ?>
                <form method="post" action="teams.php" class="mt-3" onsubmit="return confirm('Delete this squad?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_team">
                  <input type="hidden" name="team_id" value="<?= (int)$t['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Delete Squad</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * SHADIX ESPORTS — Home & Live Tournaments Lobby (Pure PHP + MySQL PDO)
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$pageTitle = 'SHADIX ESPORTS — Free Fire India Tournaments';
$activePage = 'tournaments';
$me = current_user();
$cfg = get_app_config();

// Platform KPIs from live MySQL tables
$kpiUsers = (int)db()->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();
$kpiTournaments = (int)db()->query('SELECT COUNT(*) FROM tournaments')->fetchColumn();
$kpiTeams = (int)db()->query('SELECT COUNT(*) FROM teams')->fetchColumn();
$kpiMatches = (int)db()->query('SELECT COUNT(*) FROM match_results')->fetchColumn();

// Fetch tournaments with registered slot counts
$tournaments = db()->query(
    'SELECT t.*,
            (SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = t.id AND r.payment_status <> \'rejected\') AS registered_count
     FROM tournaments t
     ORDER BY FIELD(t.status, \'live\', \'upcoming\', \'completed\', \'cancelled\'), t.starts_at ASC'
)->fetchAll();

// Map current user's registrations and teams for modal defaults
$myRegs = [];
$myTeams = [];
if ($me) {
    $stmt = db()->prepare('SELECT tournament_id, payment_status FROM registrations WHERE user_id = ?');
    $stmt->execute([(int)$me['id']]);
    foreach ($stmt->fetchAll() as $r) {
        $myRegs[(int)$r['tournament_id']] = $r['payment_status'];
    }
    $tStmt = db()->prepare('SELECT id, name, tag FROM teams WHERE captain_user_id = ? ORDER BY name ASC');
    $tStmt->execute([(int)$me['id']]);
    $myTeams = $tStmt->fetchAll();
}

require __DIR__ . '/includes/header.php';
?>

<!-- HERO BANNER -->
<section class="hero">
  <img src="assets/images/hero_esports_arena_1798522071006.jpg" alt="SHADIX Esports Arena" class="hero-bg">
  <div class="hero-overlay"></div>
  <div class="hero-content">
    <span class="badge badge-live"><span class="badge-dot"></span> Season 4 Live • Free Fire India</span>
    <h1 class="hero-title">Dominate The <span>Arena.</span><br>Win Real Rewards.</h1>
    <p class="hero-desc">
      Compete in verified Squad, Duo, Solo, Clash Squad, and Lone Wolf 1v1 lobbies. Instant wallet entry, manual UPI approval, live leaderboards, and automatic 15-minute pre-match Room ID &amp; Password unlock.
    </p>
    <div class="flex flex-wrap gap-3 mt-5">
      <a href="#tournaments" class="btn btn-primary btn-lg">Browse Tournaments</a>
      <a href="leaderboard.php" class="btn btn-secondary btn-lg">Live Leaderboard</a>
      <?php if (!$me): ?>
        <a href="register.php" class="btn btn-gold btn-lg">Create Free Account</a>
      <?php else: ?>
        <a href="my_matches.php" class="btn btn-emerald btn-lg">My Matches &amp; Rooms</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- 4 NEON KPI CARDS -->
<section class="kpi-grid">
  <div class="kpi-card kpi-blue">
    <div class="kpi-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </div>
    <div>
      <div class="kpi-label">Registered Players</div>
      <div class="kpi-val"><?= number_format($kpiUsers) ?></div>
    </div>
  </div>
  <div class="kpi-card kpi-gold">
    <div class="kpi-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
    </div>
    <div>
      <div class="kpi-label">Total Tournaments</div>
      <div class="kpi-val"><?= number_format($kpiTournaments) ?></div>
    </div>
  </div>
  <div class="kpi-card kpi-emerald">
    <div class="kpi-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    </div>
    <div>
      <div class="kpi-label">Verified Squads</div>
      <div class="kpi-val"><?= number_format($kpiTeams) ?></div>
    </div>
  </div>
  <div class="kpi-card kpi-purple">
    <div class="kpi-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
    </div>
    <div>
      <div class="kpi-label">Scored Match Rows</div>
      <div class="kpi-val"><?= number_format($kpiMatches) ?></div>
    </div>
  </div>
</section>

<!-- TOURNAMENTS SECTION -->
<section id="tournaments">
  <div class="section-head">
    <div>
      <h2 class="section-title">Featured <span class="text-purple">Tournaments</span></h2>
      <div class="text-sm text-dim">Room ID &amp; Password automatically unlock 15 minutes before match start.</div>
    </div>
    <div class="filter-tabs" role="tablist">
      <button type="button" class="tab-btn active" data-filter-status="all">All</button>
      <button type="button" class="tab-btn" data-filter-status="live">Live</button>
      <button type="button" class="tab-btn" data-filter-status="upcoming">Upcoming</button>
      <button type="button" class="tab-btn" data-filter-status="completed">Completed</button>
    </div>
  </div>

  <?php if (empty($tournaments)): ?>
    <div class="card empty-state">
      <div class="empty-icon">🏆</div>
      <div class="font-bold">No tournaments published yet</div>
      <div class="text-sm text-muted mt-1">Check back soon or create one from the Admin Console.</div>
    </div>
  <?php else: ?>
    <div class="grid-3">
      <?php foreach ($tournaments as $t):
        $tid = (int)$t['id'];
        $regCount = (int)$t['registered_count'];
        $maxSlots = max(1, (int)$t['max_slots']);
        $pct = min(100, (int)round(($regCount / $maxSlots) * 100));
        $img = is_safe_url($t['image_url']) && strpos($t['image_url'], 'http') === 0
            ? $t['image_url']
            : map_image_for($t['map_name']);
        $myStatus = $myRegs[$tid] ?? null;
        $isFull = $regCount >= $maxSlots;
        $canJoin = in_array($t['status'], ['live', 'upcoming'], true) && !$isFull && (!$myStatus || $myStatus === 'rejected');
        $jsonDetail = json_encode([
            'id' => $tid,
            'title' => $t['title'],
            'mode' => $t['mode'],
            'map_name' => $t['map_name'],
            'entry_fee' => (int)$t['entry_fee'],
            'prize_pool' => (int)$t['prize_pool'],
            'registered_count' => $regCount,
            'max_slots' => $maxSlots,
            'starts_label' => format_short_date($t['starts_at']),
            'rules' => $t['rules'] ?: 'Official Free Fire India mobile-only fair play rules apply.',
            'image_url' => $img,
            'upi_id' => $t['upi_id'] ?: $cfg['default_upi_id'],
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
      ?>
        <article class="card card-hover" data-tourney-status="<?= e($t['status']) ?>">
          <div class="tourney-img-wrap">
            <img src="<?= e($img) ?>" alt="<?= e($t['map_name']) ?>">
            <div class="tourney-img-overlay"></div>
            <div class="tourney-img-top">
              <span class="badge badge-<?= e($t['status']) ?>">
                <?php if ($t['status'] === 'live'): ?><span class="badge-dot"></span><?php endif; ?>
                <?= e($t['status']) ?>
              </span>
              <span class="badge badge-purple"><?= e($t['mode']) ?></span>
            </div>
            <div class="tourney-img-bottom">
              <span class="text-xs font-bold text-dim"><?= e($t['map_name']) ?></span>
              <span class="text-xs font-mono text-gold"><?= e(format_short_date($t['starts_at'])) ?></span>
            </div>
          </div>

          <div class="card-pad">
            <h3 class="font-display" style="font-size:22px;font-weight:800;"><?= e($t['title']) ?></h3>
            <?php if ($t['winner_team_name']): ?>
              <div class="text-xs text-gold font-bold mt-1">Champion: <?= e($t['winner_team_name']) ?></div>
            <?php endif; ?>

            <div class="tourney-meta">
              <div class="meta-box">
                <div class="meta-box-label">Prize Pool</div>
                <div class="meta-box-val text-gold"><?= e(format_inr_always((int)$t['prize_pool'])) ?></div>
              </div>
              <div class="meta-box">
                <div class="meta-box-label">Entry Fee</div>
                <div class="meta-box-val <?= (int)$t['entry_fee'] <= 0 ? 'text-emerald' : 'text-purple' ?>">
                  <?= e(format_inr((int)$t['entry_fee'])) ?>
                </div>
              </div>
              <div class="meta-box">
                <div class="meta-box-label">Slots</div>
                <div class="meta-box-val"><?= $regCount ?>/<?= $maxSlots ?></div>
              </div>
            </div>

            <div class="slot-bar">
              <div class="slot-bar-fill" style="width:<?= $pct ?>%;"></div>
            </div>

            <div class="flex gap-2 mt-4">
              <button type="button" class="btn btn-secondary btn-sm" data-detail-tournament="<?= e($jsonDetail) ?>">
                Details
              </button>
              <?php if ($myStatus && $myStatus !== 'rejected'): ?>
                <a href="my_matches.php" class="btn btn-emerald btn-sm" style="flex:1;">
                  <?= $myStatus === 'pending' ? 'Pending Approval' : 'Registered • View Room' ?>
                </a>
              <?php elseif ($t['status'] === 'completed'): ?>
                <a href="leaderboard.php?tournament_id=<?= $tid ?>" class="btn btn-secondary btn-sm" style="flex:1;">
                  View Standings
                </a>
              <?php elseif ($isFull): ?>
                <button type="button" class="btn btn-secondary btn-sm" style="flex:1;" disabled>Lobby Full</button>
              <?php elseif (!$me): ?>
                <a href="login.php" class="btn btn-primary btn-sm" style="flex:1;">Sign In to Join</a>
              <?php elseif ($canJoin): ?>
                <button type="button" class="btn btn-primary btn-sm" style="flex:1;" data-join-tournament="<?= e($jsonDetail) ?>">
                  Join Now
                </button>
              <?php else: ?>
                <button type="button" class="btn btn-secondary btn-sm" style="flex:1;" disabled>Closed</button>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div id="tourney-filter-empty" class="card empty-state hidden mt-4">
      <div class="empty-icon">🎮</div>
      <div class="font-bold">No tournaments in this category</div>
    </div>
  <?php endif; ?>
</section>

<!-- DETAILS MODAL -->
<div class="modal-backdrop" id="detail-modal">
  <div class="modal-box">
    <div class="modal-head">
      <h3 class="font-display" style="font-size:24px;" id="det-title">Tournament Details</h3>
      <button type="button" class="btn btn-ghost btn-sm" data-modal-close>✕</button>
    </div>
    <img id="det-img" src="assets/images/map_bermuda_tactical_1798522071126.jpg" alt="Map preview" style="width:100%;height:180px;object-fit:cover;">
    <div class="modal-body">
      <div class="flex items-center justify-between flex-wrap gap-2 mb-3">
        <span class="badge badge-purple" id="det-mode"></span>
        <span class="font-mono text-xs text-gold" id="det-start"></span>
      </div>
      <div class="tourney-meta">
        <div class="meta-box"><div class="meta-box-label">Prize Pool</div><div class="meta-box-val text-gold" id="det-prize"></div></div>
        <div class="meta-box"><div class="meta-box-label">Entry Fee</div><div class="meta-box-val text-purple" id="det-fee"></div></div>
        <div class="meta-box"><div class="meta-box-label">Slots</div><div class="meta-box-val" id="det-slots"></div></div>
      </div>
      <div class="divider"></div>
      <div class="text-xs font-bold text-dim mb-2" style="text-transform:uppercase;">Match Rules &amp; Room Unlock</div>
      <p class="text-sm text-dim" id="det-rules" style="margin:0;white-space:pre-line;"></p>
      <div class="alert alert-info mt-4" style="margin-top:14px;">
        <span>Room ID &amp; Password unlock automatically 15 minutes before match start inside <strong>My Matches</strong>.</span>
      </div>
    </div>
  </div>
</div>

<!-- JOIN TOURNAMENT MODAL -->
<?php if ($me): ?>
<div class="modal-backdrop" id="join-modal">
  <div class="modal-box">
    <div class="modal-head">
      <div>
        <h3 class="font-display" style="font-size:24px;" id="join-modal-title">Join Tournament</h3>
        <div class="text-xs font-mono text-gold" id="join-fee-label"></div>
      </div>
      <button type="button" class="btn btn-ghost btn-sm" data-modal-close>✕</button>
    </div>
    <form method="post" action="join_tournament.php" class="modal-body">
      <?= csrf_field() ?>
      <input type="hidden" name="tournament_id" id="join-tournament-id">
      <input type="hidden" name="payment_method" id="join-payment-method" value="UPI">

      <div class="field">
        <label>Select Squad (Optional)</label>
        <select name="team_id" class="select">
          <option value="">Solo / Custom Squad Name Below</option>
          <?php foreach ($myTeams as $tm): ?>
            <option value="<?= (int)$tm['id'] ?>">[<?= e($tm['tag']) ?>] <?= e($tm['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Team / Player Entry Name</label>
        <input type="text" name="team_name_snapshot" class="input" required maxlength="80" value="<?= e($me['ign'] ?: $me['display_name']) ?>">
      </div>
      <div class="form-grid-2">
        <div class="field">
          <label>Free Fire IGN</label>
          <input type="text" name="captain_ign" class="input" required maxlength="40" value="<?= e($me['ign'] ?: $me['display_name']) ?>">
        </div>
        <div class="field">
          <label>Free Fire UID</label>
          <input type="text" name="captain_ff_uid" class="input font-mono" required pattern="\d{6,14}" title="6 to 14 digit Free Fire UID" value="<?= e($me['ff_uid'] ?? '') ?>" placeholder="1234567890">
        </div>
      </div>

      <div id="join-free-note" class="alert alert-ok hidden" style="margin:6px 0 14px;">
        <span>Free community lobby — your slot is confirmed immediately!</span>
      </div>

      <div id="join-paid-block">
        <div class="text-xs font-bold text-dim mb-2" style="text-transform:uppercase;">Payment Method</div>
        <div class="pay-toggle">
          <button type="button" class="pay-opt active" id="join-upi-btn" onclick="setJoinPaymentMethod('UPI')">Manual UPI Transfer</button>
          <button type="button" class="pay-opt" id="join-wallet-btn" onclick="setJoinPaymentMethod('WALLET')">Pay via Wallet</button>
        </div>

        <div id="join-wallet-note" class="alert alert-info hidden" style="margin:0 0 14px;">
          <span>Available Wallet Balance: <strong class="font-mono">₹<?= number_format((int)$me['wallet_balance']) ?></strong>. Confirmed instantly! <a href="wallet.php" class="text-gold" style="text-decoration:underline;">Add Money</a></span>
        </div>

        <div id="join-upi-fields">
          <div class="card card-pad mb-3" style="padding:12px;background:#0c0818;">
            <div class="text-xs text-muted">Pay exact entry fee to Official UPI ID:</div>
            <div class="flex items-center justify-between gap-2 mt-1">
              <strong class="font-mono text-purple" id="join-upi-id"><?= e($cfg['default_upi_id']) ?></strong>
              <button type="button" class="btn btn-secondary btn-sm" id="join-upi-copy" data-copy="<?= e($cfg['default_upi_id']) ?>">Copy UPI</button>
            </div>
          </div>
          <div class="field">
            <label>UPI Reference / UTR Number (12 digits)</label>
            <input type="text" name="payment_utr" id="join-utr-input" class="input font-mono" maxlength="40" placeholder="412345678901">
          </div>
          <div class="field">
            <label>Payment Screenshot URL (Optional)</label>
            <input type="url" name="payment_proof_url" class="input" placeholder="https://...">
          </div>
        </div>
      </div>

      <div class="field">
        <label>Notes for Admin (Optional)</label>
        <input type="text" name="payment_note" class="input" maxlength="240" placeholder="Paid via PhonePe / GPay">
      </div>

      <button type="submit" class="btn btn-primary w-full btn-lg">Confirm Registration</button>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

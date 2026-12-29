<?php
/**
 * SHADIX ESPORTS — Live Standings & Official Free Fire India Leaderboard
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Live Leaderboard — SHADIX ESPORTS';
$activePage = 'leaderboard';

$tournaments = db()->query(
    "SELECT id, title, mode, map_name, status, winner_team_name, prize_pool
     FROM tournaments
     ORDER BY FIELD(status, 'live', 'completed', 'upcoming', 'cancelled'), starts_at DESC"
)->fetchAll();

$selectedId = isset($_GET['tournament_id']) ? (int)$_GET['tournament_id'] : (int)($tournaments[0]['id'] ?? 0);
$selectedTourney = null;
foreach ($tournaments as $t) {
    if ((int)$t['id'] === $selectedId) {
        $selectedTourney = $t;
        break;
    }
}
if (!$selectedTourney && !empty($tournaments)) {
    $selectedTourney = $tournaments[0];
    $selectedId = (int)$selectedTourney['id'];
}

$matchFilter = isset($_GET['match']) ? (int)$_GET['match'] : 0;
$rows = [];
$matchNumbers = [];
if ($selectedId > 0) {
    $mStmt = db()->prepare('SELECT DISTINCT match_number FROM match_results WHERE tournament_id = ? ORDER BY match_number ASC');
    $mStmt->execute([$selectedId]);
    $matchNumbers = array_map('intval', $mStmt->fetchAll(PDO::FETCH_COLUMN));

    if ($matchFilter > 0) {
        $rStmt = db()->prepare('SELECT * FROM match_results WHERE tournament_id = ? AND match_number = ? ORDER BY total_points DESC, is_booyah DESC, kills DESC, placement ASC');
        $rStmt->execute([$selectedId, $matchFilter]);
    } else {
        $rStmt = db()->prepare('SELECT * FROM match_results WHERE tournament_id = ? ORDER BY match_number ASC');
        $rStmt->execute([$selectedId]);
    }
    $rows = $rStmt->fetchAll();
}

$standings = $matchFilter > 0 ? $rows : aggregate_leaderboard($rows);
$placementPointsList = [1 => 12, 2 => 9, 3 => 8, 4 => 7, 5 => 6, 6 => 5, 7 => 4, 8 => 3, 9 => 2, 10 => 1];

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Live <span class="text-purple">Leaderboard</span></h1>
    <div class="text-sm text-dim">Official Free Fire India placement + kill scoring with tie-breakers (Booyahs → Kills → Best Rank).</div>
  </div>
  <?php if (!empty($tournaments)): ?>
    <form method="get" action="leaderboard.php" class="flex gap-2 items-center">
      <select name="tournament_id" class="select" style="min-width:240px;" onchange="this.form.submit()">
        <?php foreach ($tournaments as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= (int)$t['id'] === $selectedId ? 'selected' : '' ?>>
            <?= e($t['title']) ?> (<?= strtoupper(e($t['status'])) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  <?php endif; ?>
</div>

<?php if ($selectedTourney && $selectedTourney['winner_team_name']): ?>
  <div class="winner-banner">
    <div class="flex items-center gap-3">
      <span style="font-size:28px;">👑</span>
      <div>
        <div class="text-xs text-gold font-bold" style="text-transform:uppercase;letter-spacing:0.08em;">Tournament Champion</div>
        <div class="font-display" style="font-size:26px;font-weight:800;"><?= e($selectedTourney['winner_team_name']) ?></div>
      </div>
    </div>
    <span class="badge badge-gold">Prize Pool: <?= e(format_inr_always((int)$selectedTourney['prize_pool'])) ?></span>
  </div>
<?php endif; ?>

<div class="lb-grid">
  <div class="card">
    <div class="card-pad" style="border-bottom:1px solid var(--edge);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
      <div>
        <h2 class="font-display" style="font-size:22px;"><?= e($selectedTourney['title'] ?? 'No Tournament Selected') ?></h2>
        <div class="text-xs text-muted">
          <?= e($selectedTourney['mode'] ?? '') ?> • <?= e($selectedTourney['map_name'] ?? '') ?>
        </div>
      </div>
      <div class="filter-tabs">
        <a href="leaderboard.php?tournament_id=<?= $selectedId ?>" class="tab-btn <?= $matchFilter === 0 ? 'active' : '' ?>">Overall</a>
        <?php foreach ($matchNumbers as $mn): ?>
          <a href="leaderboard.php?tournament_id=<?= $selectedId ?>&match=<?= $mn ?>" class="tab-btn <?= $matchFilter === $mn ? 'active' : '' ?>">
            Match <?= $mn ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (empty($standings)): ?>
      <div class="empty-state">
        <div class="empty-icon">📊</div>
        <div class="font-bold">No match results posted yet</div>
        <div class="text-sm text-muted mt-1">Standings appear here once admins publish live scores.</div>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Rank</th>
              <th>Squad / Player</th>
              <?php if ($matchFilter === 0): ?>
                <th class="text-center">Matches</th>
                <th class="text-center">Booyahs</th>
              <?php else: ?>
                <th class="text-center">Place</th>
              <?php endif; ?>
              <th class="text-center">Kills</th>
              <th class="text-center">Place Pts</th>
              <th class="text-right">Total Pts</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($standings as $idx => $row):
              $rank = $matchFilter > 0 ? ($idx + 1) : (int)$row['rank'];
              $rankClass = $rank <= 3 ? "rank-$rank" : '';
            ?>
              <tr>
                <td><span class="rank-pill <?= $rankClass ?>">#<?= $rank ?></span></td>
                <td>
                  <div class="flex items-center gap-2">
                    <span class="badge badge-purple" style="font-family:var(--font-mono);"><?= e($row['team_tag']) ?></span>
                    <strong><?= e($row['team_name']) ?></strong>
                  </div>
                </td>
                <?php if ($matchFilter === 0): ?>
                  <td class="text-center font-mono"><?= (int)$row['matches_played'] ?></td>
                  <td class="text-center font-mono text-gold"><?= (int)$row['booyahs'] ?></td>
                <?php else: ?>
                  <td class="text-center font-mono">#<?= (int)$row['placement'] ?></td>
                <?php endif; ?>
                <td class="text-center font-mono text-blue"><?= (int)$row['kills'] ?></td>
                <td class="text-center font-mono text-dim"><?= (int)$row['placement_points'] ?></td>
                <td class="text-right font-mono font-bold text-emerald" style="font-size:15px;">
                  <?= (int)$row['total_points'] ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- RIGHT SIDEBAR: TROPHY + POINT SYSTEM -->
  <div class="flex-col gap-4">
    <div class="card">
      <img src="assets/images/shadix_trophy_cup_1798522071386.jpg" alt="SHADIX Trophy Cup" style="width:100%;height:190px;object-fit:cover;">
      <div class="card-pad">
        <div class="badge badge-gold mb-2">Season 4 Championship</div>
        <h3 class="font-display" style="font-size:22px;">Official Point System</h3>
        <div class="text-xs text-dim mt-1">1 Kill = <strong class="text-emerald">1 Point</strong> • Ties broken by Booyahs, then Kills, then Best Placement.</div>
        <div class="divider"></div>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:6px;">
          <?php foreach ($placementPointsList as $place => $pts): ?>
            <div class="flex justify-between items-center" style="background:#0c0818;border:1px solid var(--edge);border-radius:6px;padding:6px 10px;">
              <span class="text-xs text-dim">#<?= $place ?> Place</span>
              <span class="font-mono text-xs font-bold text-purple"><?= $pts ?> pts</span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

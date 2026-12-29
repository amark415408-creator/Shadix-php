<?php
/**
 * SHADIX ESPORTS — Wallet (Add Money UPI, Atomic Withdrawals, Refer & Earn & Ledger)
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$me = require_auth();
$cfg = get_app_config();
$minDeposit = max(1, (int)$cfg['min_deposit']);
$minWithdrawal = max(1, (int)$cfg['min_withdrawal']);
$referralBonus = max(0, (int)$cfg['referral_bonus']);
$officialUpi = (string)$cfg['default_upi_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'deposit') {
        $amount = (int)($_POST['amount'] ?? 0);
        $utr = trim((string)($_POST['utr'] ?? ''));
        $proofUrl = trim((string)($_POST['proof_url'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));

        if ($amount < $minDeposit || $amount > 100000) {
            flash_set('err', "Deposit amount must be between ₹$minDeposit and ₹100,000.");
            redirect('wallet.php');
        }
        if (strlen($utr) < 6 || strlen($utr) > 40) {
            flash_set('err', 'Enter a valid UPI Reference / UTR number.');
            redirect('wallet.php');
        }
        if ($proofUrl !== '' && !is_safe_url($proofUrl)) {
            flash_set('err', 'Screenshot URL must start with http:// or https://.');
            redirect('wallet.php');
        }

        $stmt = db()->prepare(
            "INSERT INTO wallet_transactions (user_id, type, amount, status, upi_id, utr, proof_url, note)
             VALUES (?, 'deposit', ?, 'pending', ?, ?, ?, ?)"
        );
        $stmt->execute([(int)$me['id'], $amount, $officialUpi, $utr, $proofUrl ?: null, $note ?: 'Add Money via UPI']);
        log_audit((int)$me['id'], 'wallet_deposit_request', 'wallet', (int)db()->lastInsertId(), "₹$amount UTR: $utr");
        flash_set('ok', "Add Money request for ₹$amount submitted! Admin will credit your wallet once UTR is verified.");
        redirect('wallet.php');
    }

    if ($action === 'withdraw') {
        $amount = (int)($_POST['amount'] ?? 0);
        $upiId = trim((string)($_POST['upi_id'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));

        if ($amount < $minWithdrawal || $amount > 100000) {
            flash_set('err', "Withdrawal amount must be between ₹$minWithdrawal and ₹100,000.");
            redirect('wallet.php');
        }
        if (!is_valid_upi($upiId)) {
            flash_set('err', 'Enter a valid UPI ID (example: player@oksbi).');
            redirect('wallet.php');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Conditional atomic debit prevents double-withdrawals
            $upd = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ? AND wallet_balance >= ?');
            $upd->execute([$amount, (int)$me['id'], $amount]);
            if ($upd->rowCount() !== 1) {
                $pdo->rollBack();
                flash_set('err', 'Insufficient wallet balance for this withdrawal.');
                redirect('wallet.php');
            }
            $ins = $pdo->prepare(
                "INSERT INTO wallet_transactions (user_id, type, amount, status, upi_id, note)
                 VALUES (?, 'withdrawal', ?, 'pending', ?, ?)"
            );
            $ins->execute([(int)$me['id'], -$amount, $upiId, $note ?: 'Withdrawal to UPI']);
            log_audit((int)$me['id'], 'wallet_withdraw_request', 'wallet', (int)$pdo->lastInsertId(), "₹$amount to $upiId");
            $pdo->commit();
            flash_set('ok', "Withdrawal request for ₹$amount submitted to $upiId. If rejected, the amount is automatically refunded.");
        } catch (Throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash_set('err', 'Could not process withdrawal request.');
        }
        redirect('wallet.php');
    }
}

$txStmt = db()->prepare('SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 60');
$txStmt->execute([(int)$me['id']]);
$transactions = $txStmt->fetchAll();

$refCount = 0;
if (!empty($me['referral_code'])) {
    $rStmt = db()->prepare('SELECT COUNT(*) FROM users WHERE referred_by = ?');
    $rStmt->execute([$me['referral_code']]);
    $refCount = (int)$rStmt->fetchColumn();
}

$pageTitle = 'Wallet & Referrals — SHADIX ESPORTS';
$activePage = 'wallet';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Gaming <span class="text-emerald">Wallet</span></h1>
    <div class="text-sm text-dim">Add money via UPI for instant tournament entry, withdraw winnings securely, and earn referral bonuses.</div>
  </div>
</div>

<!-- BALANCE KPI ROW -->
<section class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr));margin-top:0;">
  <div class="kpi-card kpi-emerald">
    <div class="kpi-icon">₹</div>
    <div>
      <div class="kpi-label">Available Balance</div>
      <div class="kpi-val text-emerald"><?= e(format_inr_always((int)$me['wallet_balance'])) ?></div>
    </div>
  </div>
  <div class="kpi-card kpi-gold">
    <div class="kpi-icon">🏆</div>
    <div>
      <div class="kpi-label">Total Winnings</div>
      <div class="kpi-val text-gold"><?= e(format_inr_always((int)$me['winning_total'])) ?></div>
    </div>
  </div>
  <div class="kpi-card kpi-purple">
    <div class="kpi-icon">🎁</div>
    <div>
      <div class="kpi-label">Refer &amp; Earn (₹<?= $referralBonus ?>/friend)</div>
      <div class="flex items-center gap-2 mt-1">
        <span class="font-mono font-bold" style="font-size:16px;"><?= e($me['referral_code'] ?: 'SDX') ?></span>
        <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e($me['referral_code'] ?: '') ?>">Copy</button>
      </div>
      <div class="text-xs text-muted mt-1"><?= $refCount ?> friend(s) joined with your code</div>
    </div>
  </div>
</section>

<!-- ADD MONEY & WITHDRAW FORMS -->
<div class="grid-2 mt-6">
  <div class="card card-pad">
    <h2 class="font-display mb-2" style="font-size:24px;">Add Money <span class="text-emerald">(UPI)</span></h2>
    <div class="card card-pad mb-3" style="padding:12px;background:#0c0818;">
      <div class="text-xs text-muted">Transfer funds to Official SHADIX UPI ID:</div>
      <div class="flex items-center justify-between gap-2 mt-1">
        <strong class="font-mono text-purple"><?= e($officialUpi) ?></strong>
        <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e($officialUpi) ?>">Copy UPI</button>
      </div>
    </div>
    <form method="post" action="wallet.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="deposit">
      <div class="form-grid-2">
        <div class="field">
          <label>Amount (Min ₹<?= $minDeposit ?>)</label>
          <input type="number" name="amount" class="input font-mono" required min="<?= $minDeposit ?>" max="100000" placeholder="200">
        </div>
        <div class="field">
          <label>UPI UTR / Ref Number</label>
          <input type="text" name="utr" class="input font-mono" required minlength="6" maxlength="40" placeholder="412345678901">
        </div>
      </div>
      <div class="field">
        <label>Screenshot Proof URL (Optional)</label>
        <input type="url" name="proof_url" class="input" placeholder="https://...">
      </div>
      <div class="field">
        <label>Note (Optional)</label>
        <input type="text" name="note" class="input" maxlength="200" placeholder="Paid via PhonePe">
      </div>
      <button type="submit" class="btn btn-emerald w-full">Submit Deposit Request</button>
    </form>
  </div>

  <div class="card card-pad">
    <h2 class="font-display mb-2" style="font-size:24px;">Withdraw <span class="text-gold">Funds</span></h2>
    <div class="alert alert-info mb-3" style="margin:0 0 12px;">
      <span>Amount is reserved immediately when you submit. Rejected requests are automatically refunded to your wallet.</span>
    </div>
    <form method="post" action="wallet.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="withdraw">
      <div class="form-grid-2">
        <div class="field">
          <label>Amount (Min ₹<?= $minWithdrawal ?>)</label>
          <input type="number" name="amount" class="input font-mono" required min="<?= $minWithdrawal ?>" max="100000" placeholder="100">
        </div>
        <div class="field">
          <label>Your UPI ID</label>
          <input type="text" name="upi_id" class="input font-mono" required placeholder="player@oksbi">
        </div>
      </div>
      <div class="field">
        <label>Account Holder Name / Note (Optional)</label>
        <input type="text" name="note" class="input" maxlength="200" placeholder="Rahul Kumar">
      </div>
      <button type="submit" class="btn btn-gold w-full">Request Withdrawal</button>
    </form>
  </div>
</div>

<!-- TRANSACTION HISTORY -->
<div class="card mt-6">
  <div class="card-pad" style="border-bottom:1px solid var(--edge);">
    <h2 class="font-display" style="font-size:22px;">Transaction History</h2>
  </div>
  <?php if (empty($transactions)): ?>
    <div class="empty-state">
      <div class="empty-icon">💳</div>
      <div class="font-bold">No wallet transactions yet</div>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Type</th>
            <th>Details</th>
            <th>Status</th>
            <th>Date</th>
            <th class="text-right">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $tx):
            $amt = (int)$tx['amount'];
            $stClass = match ($tx['status']) {
                'approved', 'completed' => 'badge-live',
                'rejected'              => 'badge-rejected',
                default                 => 'badge-pending',
            };
          ?>
            <tr>
              <td><span class="badge badge-purple"><?= e(str_replace('_', ' ', $tx['type'])) ?></span></td>
              <td>
                <div><?= e($tx['note'] ?: 'Wallet transaction') ?></div>
                <?php if ($tx['utr']): ?><div class="text-xs font-mono text-muted">UTR: <?= e($tx['utr']) ?></div><?php endif; ?>
                <?php if ($tx['upi_id']): ?><div class="text-xs font-mono text-muted">UPI: <?= e($tx['upi_id']) ?></div><?php endif; ?>
                <?php if ($tx['rejection_reason']): ?><div class="text-xs text-red">Reason: <?= e($tx['rejection_reason']) ?></div><?php endif; ?>
              </td>
              <td><span class="badge <?= $stClass ?>"><?= e($tx['status']) ?></span></td>
              <td class="text-xs text-muted font-mono"><?= e(format_short_date($tx['created_at'])) ?></td>
              <td class="text-right font-mono font-bold <?= $amt >= 0 ? 'text-emerald' : 'text-red' ?>">
                <?= $amt >= 0 ? '+' : '' ?>₹<?= number_format(abs($amt)) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

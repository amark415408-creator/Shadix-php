<?php
/**
 * POST Handler: Tournament Registration (Free / Atomic Wallet Debit / Manual UPI)
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();
$me = require_auth();

$tournamentId = (int)($_POST['tournament_id'] ?? 0);
$teamId = !empty($_POST['team_id']) ? (int)$_POST['team_id'] : null;
$teamName = trim((string)($_POST['team_name_snapshot'] ?? ''));
$ign = trim((string)($_POST['captain_ign'] ?? ''));
$ffUid = trim((string)($_POST['captain_ff_uid'] ?? ''));
$method = strtoupper(trim((string)($_POST['payment_method'] ?? 'UPI')));
$utr = trim((string)($_POST['payment_utr'] ?? ''));
$proofUrl = trim((string)($_POST['payment_proof_url'] ?? ''));
$note = trim((string)($_POST['payment_note'] ?? ''));

if ($tournamentId <= 0 || $teamName === '' || $ign === '' || !is_valid_ff_uid($ffUid)) {
    flash_set('err', 'Please provide a valid entry name, IGN, and 6–14 digit Free Fire UID.');
    redirect('index.php');
}
if ($proofUrl !== '' && !is_safe_url($proofUrl)) {
    flash_set('err', 'Payment screenshot URL must start with http:// or https://.');
    redirect('index.php');
}

// Verify owned team if supplied
if ($teamId !== null) {
    $tmStmt = db()->prepare('SELECT id, name FROM teams WHERE id = ? AND captain_user_id = ? LIMIT 1');
    $tmStmt->execute([$teamId, (int)$me['id']]);
    $tmRow = $tmStmt->fetch();
    if (!$tmRow) {
        $teamId = null;
    }
}

$tStmt = db()->prepare('SELECT * FROM tournaments WHERE id = ? LIMIT 1');
$tStmt->execute([$tournamentId]);
$tourney = $tStmt->fetch();

if (!$tourney || !in_array($tourney['status'], ['upcoming', 'live'], true)) {
    flash_set('err', 'This tournament is not open for registration.');
    redirect('index.php');
}

$dupStmt = db()->prepare('SELECT id, payment_status FROM registrations WHERE tournament_id = ? AND user_id = ? LIMIT 1');
$dupStmt->execute([$tournamentId, (int)$me['id']]);
$existing = $dupStmt->fetch();
if ($existing && $existing['payment_status'] !== 'rejected') {
    flash_set('err', 'You are already registered for this tournament.');
    redirect('my_matches.php');
}

$cntStmt = db()->prepare("SELECT COUNT(*) FROM registrations WHERE tournament_id = ? AND payment_status <> 'rejected'");
$cntStmt->execute([$tournamentId]);
$currentCount = (int)$cntStmt->fetchColumn();
if ($currentCount >= (int)$tourney['max_slots']) {
    flash_set('err', 'Sorry, all lobby slots are full.');
    redirect('index.php');
}

$fee = (int)$tourney['entry_fee'];
if ($fee <= 0) {
    $method = 'FREE';
    $paymentStatus = 'free';
} elseif ($method === 'WALLET') {
    $paymentStatus = 'approved';
} else {
    $method = 'UPI';
    $paymentStatus = 'pending';
    if (strlen($utr) < 6) {
        flash_set('err', 'Please enter a valid UPI Reference / UTR number.');
        redirect('index.php');
    }
}

$slotNumber = in_array($paymentStatus, ['free', 'approved'], true) ? ($currentCount + 1) : null;

$pdo = db();
$pdo->beginTransaction();
try {
    if ($method === 'WALLET' && $fee > 0) {
        // Atomic debit prevents race-condition double spending
        $debit = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ? AND wallet_balance >= ?');
        $debit->execute([$fee, (int)$me['id'], $fee]);
        if ($debit->rowCount() !== 1) {
            $pdo->rollBack();
            flash_set('err', 'Insufficient wallet balance. Please add money to your wallet first.');
            redirect('wallet.php');
        }
        $tx = $pdo->prepare(
            "INSERT INTO wallet_transactions (user_id, type, amount, status, note)
             VALUES (?, 'entry_fee', ?, 'completed', ?)"
        );
        $tx->execute([(int)$me['id'], -$fee, 'Entry fee for ' . $tourney['title']]);
    }

    if ($existing && $existing['payment_status'] === 'rejected') {
        $upd = $pdo->prepare(
            'UPDATE registrations
             SET team_id = ?, team_name_snapshot = ?, captain_ign = ?, captain_ff_uid = ?,
                 slot_number = ?, payment_amount = ?, payment_method = ?, payment_utr = ?,
                 payment_note = ?, payment_proof_url = ?, payment_status = ?, rejection_reason = NULL
             WHERE id = ?'
        );
        $upd->execute([
            $teamId, $teamName, $ign, $ffUid, $slotNumber, $fee, $method,
            $utr ?: null, $note ?: null, $proofUrl ?: null, $paymentStatus, (int)$existing['id']
        ]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO registrations
             (tournament_id, user_id, team_id, team_name_snapshot, captain_ign, captain_ff_uid,
              slot_number, payment_amount, payment_method, payment_utr, payment_note, payment_proof_url, payment_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $tournamentId, (int)$me['id'], $teamId, $teamName, $ign, $ffUid,
            $slotNumber, $fee, $method, $utr ?: null, $note ?: null, $proofUrl ?: null, $paymentStatus
        ]);
    }

    create_notification([
        'user_id' => (int)$me['id'],
        'target_role' => 'user',
        'title' => $paymentStatus === 'pending' ? 'UPI Registration Submitted' : 'Tournament Slot Confirmed',
        'message' => $paymentStatus === 'pending'
            ? "Your UPI UTR for {$tourney['title']} is awaiting admin approval."
            : "You are confirmed in {$tourney['title']}" . ($slotNumber ? " (Slot #$slotNumber)." : '.'),
        'type' => 'tournament',
    ]);

    log_audit((int)$me['id'], 'register_tournament', 'tournament', $tournamentId, "Method: $method, Fee: $fee");
    $pdo->commit();

    if ($paymentStatus === 'pending') {
        flash_set('ok', 'Registration submitted! An admin will verify your UPI UTR shortly.');
    } else {
        flash_set('ok', "Slot confirmed for {$tourney['title']}! Room credentials unlock 15 min before match start.");
    }
    redirect('my_matches.php');
} catch (Throwable) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('err', 'Could not complete registration. Please try again.');
    redirect('index.php');
}

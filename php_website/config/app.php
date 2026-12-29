<?php
/**
 * SHADIX ESPORTS — Core Application Bootstrap, Auth, CSRF, Validation & Scoring
 * 100% Pure PHP 8+ (Zero React / Node / Composer dependencies)
 */
declare(strict_types=1);

require_once __DIR__ . '/database.php';

// Secure session settings compatible with XAMPP (HTTP) & InfinityFree (HTTPS)
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 7,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const ROOM_UNLOCK_WINDOW_SECONDS = 15 * 60; // 15 minutes before match start

// ---------------------- ESCAPING & FLASH ----------------------
function e(mixed $val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash_set(string $type, string $msg): void
{
    $_SESSION['_flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $f = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $f;
}

// ---------------------- CSRF PROTECTION ----------------------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['_csrf_token'] ?? '';
    if (!$expected || !is_string($submitted) || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        flash_set('err', 'Security token expired. Please refresh and try again.');
        $ref = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        // Keep redirect strictly relative/same-host
        $parsed = parse_url($ref);
        $target = 'index.php';
        if (!empty($parsed['path']) && (empty($parsed['host']) || $parsed['host'] === ($_SERVER['HTTP_HOST'] ?? ''))) {
            $target = $parsed['path'] . (!empty($parsed['query']) ? '?' . $parsed['query'] : '');
        }
        redirect($target);
    }
}

// ---------------------- FORMATTERS & VALIDATORS ----------------------
function format_inr(int|float $amount): string
{
    $num = (int)round($amount);
    if ($num <= 0) {
        return 'Free';
    }
    return '₹' . number_format($num);
}

function format_inr_always(int|float $amount): string
{
    return '₹' . number_format((int)round($amount));
}

function format_short_date(?string $dateStr): string
{
    if (!$dateStr) {
        return 'TBD';
    }
    $ts = strtotime($dateStr);
    return $ts ? date('d M, g:i a', $ts) : 'TBD';
}

function is_safe_url(?string $url): bool
{
    if ($url === null || trim($url) === '') {
        return true;
    }
    $parts = parse_url(trim($url));
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    return in_array(strtolower($parts['scheme']), ['http', 'https'], true);
}

function is_valid_upi(string $upi): bool
{
    return (bool)preg_match('/^[A-Za-z0-9.\-_]{2,64}@[A-Za-z]{2,32}$/', trim($upi));
}

function is_valid_ff_uid(string $uid): bool
{
    return (bool)preg_match('/^\d{6,14}$/', trim($uid));
}

function generate_short_code(string $prefix = 'SDX'): string
{
    return strtoupper($prefix . substr(bin2hex(random_bytes(4)), 0, 6));
}

function role_label(string $role): string
{
    return match ($role) {
        'admin'       => 'Admin',
        'moderator'   => 'Moderator',
        'captain'     => 'Team Captain',
        default       => 'Participant',
    };
}

function payment_status_label(string $status): string
{
    return match ($status) {
        'approved'  => 'Confirmed',
        'free'      => 'Confirmed (Free)',
        'rejected'  => 'Rejected',
        'completed' => 'Completed',
        default     => 'Pending Approval',
    };
}

function is_staff_role(?string $role): bool
{
    return in_array($role, ['admin', 'moderator'], true);
}

// ---------------------- OFFICIAL FREE FIRE INDIA SCORING ----------------------
function placement_points(int $placement): int
{
    return match ($placement) {
        1  => 12,
        2  => 9,
        3  => 8,
        4  => 7,
        5  => 6,
        6  => 5,
        7  => 4,
        8  => 3,
        9  => 2,
        10 => 1,
        default => 0,
    };
}

function calculate_match_score(int $placement, int $kills): array
{
    $p = max(1, $placement);
    $k = max(0, $kills);
    $pp = placement_points($p);
    return [
        'placementPoints' => $pp,
        'killPoints'      => $k,
        'totalPoints'     => $pp + $k,
        'isBooyah'        => $p === 1,
    ];
}

function aggregate_leaderboard(array $rows): array
{
    $map = [];
    foreach ($rows as $r) {
        $key = strtolower(trim((string)$r['team_name']));
        if (!isset($map[$key])) {
            $map[$key] = [
                'team_name'        => $r['team_name'],
                'team_tag'         => $r['team_tag'],
                'matches_played'   => 0,
                'booyahs'          => 0,
                'kills'            => 0,
                'placement_points' => 0,
                'total_points'     => 0,
                'best_placement'   => 999,
            ];
        }
        $map[$key]['matches_played']++;
        if ((int)$r['is_booyah'] === 1 || (int)$r['placement'] === 1) {
            $map[$key]['booyahs']++;
        }
        $map[$key]['kills'] += (int)$r['kills'];
        $map[$key]['placement_points'] += (int)$r['placement_points'];
        $map[$key]['total_points'] += (int)$r['total_points'];
        $map[$key]['best_placement'] = min($map[$key]['best_placement'], (int)$r['placement']);
    }

    $list = array_values($map);
    usort($list, static function (array $a, array $b): int {
        return ($b['total_points'] <=> $a['total_points'])
            ?: ($b['booyahs'] <=> $a['booyahs'])
            ?: ($b['kills'] <=> $a['kills'])
            ?: ($a['best_placement'] <=> $b['best_placement']);
    });

    foreach ($list as $idx => &$entry) {
        $entry['rank'] = $idx + 1;
    }
    return $list;
}

// ---------------------- 15-MINUTE PRE-MATCH ROOM GATE ----------------------
function evaluate_room_access(array $params): array
{
    $role = $params['user_role'] ?? 'participant';
    $paymentStatus = $params['payment_status'] ?? 'pending';
    $roomPublished = (int)($params['room_published'] ?? 0) === 1;
    $earlyOverride = (int)($params['room_early_override'] ?? 0) === 1;
    $startsTs = strtotime((string)($params['starts_at'] ?? '')) ?: 0;
    $nowTs = time();
    $unlockTs = $startsTs - ROOM_UNLOCK_WINDOW_SECONDS;
    $msRemaining = max(0, ($unlockTs - $nowTs) * 1000);

    if (is_staff_role($role)) {
        return [
            'allowed'       => true,
            'reason'        => 'Staff preview enabled.',
            'unlock_at_iso' => $startsTs ? date('c', $unlockTs) : null,
            'ms_remaining'  => 0,
        ];
    }

    if (!in_array($paymentStatus, ['approved', 'free'], true)) {
        return [
            'allowed'       => false,
            'reason'        => $paymentStatus === 'rejected'
                ? 'Payment rejected. Room access unavailable.'
                : 'Awaiting manual UPI payment approval.',
            'unlock_at_iso' => $startsTs ? date('c', $unlockTs) : null,
            'ms_remaining'  => $msRemaining,
        ];
    }

    if (!$roomPublished) {
        return [
            'allowed'       => false,
            'reason'        => 'Admin has not published the Room ID & Password yet.',
            'unlock_at_iso' => $startsTs ? date('c', $unlockTs) : null,
            'ms_remaining'  => $msRemaining,
        ];
    }

    if ($earlyOverride || $nowTs >= $unlockTs) {
        return [
            'allowed'       => true,
            'reason'        => $earlyOverride ? 'Unlocked early by Admin.' : 'Room credentials live!',
            'unlock_at_iso' => $startsTs ? date('c', $unlockTs) : null,
            'ms_remaining'  => 0,
        ];
    }

    return [
        'allowed'       => false,
        'reason'        => 'Room ID & Password unlock 15 minutes before match start.',
        'unlock_at_iso' => $startsTs ? date('c', $unlockTs) : null,
        'ms_remaining'  => $msRemaining,
    ];
}

// ---------------------- APP CONFIG, AUDIT & NOTIFICATIONS ----------------------
function get_app_config(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $defaults = [
        'default_upi_id'       => 'shadixesports@upi',
        'min_deposit'          => '20',
        'min_withdrawal'       => '50',
        'referral_bonus'       => '15',
        'room_release_minutes' => '15',
        'support_whatsapp'     => '+91 98765 43210',
    ];
    try {
        $rows = db()->query('SELECT config_key, config_value FROM app_config')->fetchAll();
        foreach ($rows as $r) {
            $defaults[$r['config_key']] = $r['config_value'];
        }
    } catch (Throwable) {
        // Fallback to defaults if config table is not yet seeded
    }
    $cache = $defaults;
    return $cache;
}

function log_audit(?int $actorUserId, string $action, string $targetType, string|int $targetId, ?string $details = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, target_type, target_id, details) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$actorUserId, $action, $targetType, (string)$targetId, $details]);
    } catch (Throwable) {
        // Do not block primary operation if audit log insert fails
    }
}

function create_notification(array $opts): void
{
    $stmt = db()->prepare(
        'INSERT INTO notifications (user_id, target_role, title, message, type, created_by_user_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $opts['user_id'] ?? null,
        $opts['target_role'] ?? 'all',
        trim((string)$opts['title']),
        trim((string)$opts['message']),
        $opts['type'] ?? 'info',
        $opts['created_by_user_id'] ?? null,
    ]);
}

// ---------------------- AUTH & RBAC HELPERS ----------------------
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $uid = $_SESSION['user_id'] ?? null;
    if (!$uid || !is_numeric($uid)) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT id, email, display_name, ign, ff_uid, phone, role, wallet_balance, winning_total,
                referral_code, referred_by, is_active, created_at
         FROM users WHERE id = ? AND is_active = 1 LIMIT 1'
    );
    $stmt->execute([(int)$uid]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }
    $user = $row;
    return $user;
}

function require_auth(): array
{
    $u = current_user();
    if (!$u) {
        flash_set('err', 'Please sign in to continue.');
        redirect('login.php');
    }
    return $u;
}

function require_staff(): array
{
    $u = require_auth();
    if (!is_staff_role($u['role'])) {
        http_response_code(403);
        flash_set('err', 'Moderator or Administrator access required.');
        redirect('index.php');
    }
    return $u;
}

function unread_notification_count(?array $user): int
{
    if (!$user) {
        return 0;
    }
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM notifications n
         LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
         WHERE nr.user_id IS NULL
           AND (n.user_id = ? OR (n.user_id IS NULL AND n.target_role IN (\'all\', ?)))'
    );
    $stmt->execute([(int)$user['id'], (int)$user['id'], $user['role']]);
    return (int)$stmt->fetchColumn();
}

function has_any_admin(): bool
{
    $count = (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    return $count > 0;
}

function login_session_for_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function map_image_for(string $mapName): string
{
    return match ($mapName) {
        'Purgatory', 'Alpine' => 'assets/images/map_purgatory_tactical_1798522069571.jpg',
        'Kalahari'            => 'assets/images/map_kalahari_tactical_1798522070809.jpg',
        'NeXTerra'            => 'assets/images/hero_esports_arena_1798522071006.jpg',
        default               => 'assets/images/map_bermuda_tactical_1798522071126.jpg',
    };
}

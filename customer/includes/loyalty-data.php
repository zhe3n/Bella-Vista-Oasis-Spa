<?php
declare(strict_types=1);
/*
 * Customer-side loyalty data and redemption. Uses the same tables and rules as the
 * Admin membership module (memberships, membership_tiers, rewards, reward_tiers,
 * reward_redemptions, loyalty_transactions) so both portals always agree.
 */

const CL_TYPE_LABELS = [
    'earned' => 'Points Earned', 'redeemed' => 'Reward Redemption', 'bonus' => 'Bonus Points',
    'adjustment' => 'Points Adjustment', 'expired' => 'Points Expired',
];

function cl_lines($raw): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$raw) as $l) {
        $l = trim($l);
        if ($l !== '') $out[] = $l;
    }
    return $out;
}

function cl_balance(PDO $pdo, int $cid): int
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(points), 0) FROM loyalty_transactions WHERE customer_id = ? AND status = 'completed'");
    $st->execute([$cid]);
    return (int)$st->fetchColumn();
}

function cl_totals(PDO $pdo, int $cid): array
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN points > 0 THEN points ELSE 0 END), 0) AS earned,
                                COALESCE(SUM(CASE WHEN transaction_type = 'redeemed' THEN -points ELSE 0 END), 0) AS redeemed,
                                COALESCE(SUM(points), 0) AS balance
                         FROM loyalty_transactions WHERE customer_id = ? AND status = 'completed'");
    $st->execute([$cid]);
    $r = $st->fetch();
    return ['earned' => (int)$r['earned'], 'redeemed' => (int)$r['redeemed'], 'balance' => (int)$r['balance']];
}

function cl_tiers(PDO $pdo): array
{
    $out = [];
    foreach ($pdo->query("SELECT id, tier_name, sort_order, minimum_points, minimum_spending, discount_percentage, points_multiplier, tier_color, benefits, privileges FROM membership_tiers WHERE status = 'active' ORDER BY sort_order, id") as $t) {
        $out[(int)$t['id']] = $t;
    }
    return $out;
}

function cl_member(PDO $pdo, int $cid): ?array
{
    $st = $pdo->prepare('SELECT m.id, m.membership_type, m.tier_id, m.start_date, m.expiry_date, m.membership_status FROM memberships m WHERE m.customer_id = ? ORDER BY m.id DESC LIMIT 1');
    $st->execute([$cid]);
    $m = $st->fetch();
    if (!$m) return null;
    $status = strtolower((string)($m['membership_status'] ?: 'active'));
    if ($status === 'active' && $m['expiry_date'] && $m['expiry_date'] < date('Y-m-d')) $status = 'expired';
    $m['status'] = $status;
    $m['tier_id'] = $m['tier_id'] !== null ? (int)$m['tier_id'] : null;
    return $m;
}

function cl_reward_map(array $r, array $tierIds): array
{
    return [
        'id' => (int)$r['id'], 'name' => (string)$r['reward_name'], 'description' => (string)($r['description'] ?? ''),
        'image' => $r['reward_image'] ?: null, 'category' => (string)$r['reward_category'], 'points' => (int)$r['required_points'],
        'quantity' => $r['available_quantity'] === null ? null : (int)$r['available_quantity'],
        'max_member' => $r['maximum_per_member'] === null ? null : (int)$r['maximum_per_member'],
        'from' => $r['valid_from'] ?: null, 'until' => $r['valid_until'] ?: null,
        'min_tier' => $r['minimum_tier_id'] === null ? null : (int)$r['minimum_tier_id'],
        'tiers' => $tierIds, 'status' => (string)$r['status'],
        'disc_ok' => !array_key_exists('discount_value', $r) || strtolower((string)$r['reward_category']) !== 'discount'
            || (in_array(strtolower((string)($r['discount_type'] ?? '')), ['fixed', 'percent'], true) && is_numeric($r['discount_value'] ?? null) && (float)$r['discount_value'] > 0),
    ];
}

function cl_rewards(PDO $pdo): array
{
    $tierSet = [];
    foreach ($pdo->query('SELECT reward_id, tier_id FROM reward_tiers') as $x) $tierSet[(int)$x['reward_id']][] = (int)$x['tier_id'];
    $out = [];
    foreach ($pdo->query("SELECT * FROM rewards WHERE status = 'active' ORDER BY required_points, id") as $r) {
        $out[] = cl_reward_map($r, $tierSet[(int)$r['id']] ?? []);
    }
    return $out;
}

function cl_used_counts(PDO $pdo, int $cid): array
{
    $st = $pdo->prepare("SELECT reward_id, COUNT(*) AS n FROM reward_redemptions WHERE customer_id = ? AND redemption_status = 'completed' GROUP BY reward_id");
    $st->execute([$cid]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[(int)$r['reward_id']] = (int)$r['n'];
    return $out;
}

function cl_block(array $rw, ?array $member, int $balance, array $tiers, int $used): ?string
{
    $today = date('Y-m-d');
    if ($rw['status'] !== 'active') return 'Reward is unavailable';
    if (isset($rw['disc_ok']) && !$rw['disc_ok']) return 'Reward is unavailable';
    if ($rw['from'] && $rw['from'] > $today) return 'Not yet available';
    if ($rw['until'] && $rw['until'] < $today) return 'Reward has expired';
    if ($rw['quantity'] !== null && $rw['quantity'] <= 0) return 'Out of stock';
    if (!$member) return 'Membership required';
    if ($member['status'] !== 'active') return 'Membership ' . $member['status'];
    $tid = (int)($member['tier_id'] ?? 0);
    $short = max(0, $rw['points'] - $balance);
    $more = $short > 0 ? ' · needs ' . number_format($short) . ' more points' : '';
    if ($rw['tiers'] && !in_array($tid, $rw['tiers'], true)) {
        $names = [];
        foreach ($rw['tiers'] as $x) if (isset($tiers[$x])) $names[] = $tiers[$x]['tier_name'];
        return ($names ? 'Exclusive to ' . implode(' / ', $names) . ' members' : 'Not available for your tier') . $more;
    }
    if ($rw['min_tier'] !== null) {
        $need = (int)($tiers[$rw['min_tier']]['sort_order'] ?? 0);
        $have = isset($tiers[$tid]) ? (int)$tiers[$tid]['sort_order'] : -1;
        if ($have < $need) return 'Requires ' . ($tiers[$rw['min_tier']]['tier_name'] ?? 'a higher') . ' tier or above' . $more;
    }
    if ($rw['max_member'] !== null && $used >= $rw['max_member']) return 'Redemption limit reached (' . $used . ' of ' . $rw['max_member'] . ' used)';
    if ($short > 0) return 'Needs ' . number_format($short) . ' more points';
    return null;
}

function cl_reward_image(?string $file, string $category): array
{
    $imgDir = __DIR__ . '/../assets/images/';
    $upload = __DIR__ . '/../../admin/assets/uploads/rewards/';
    $map = ['Discount' => 'wellness-collage-1.png', 'Upgrade' => 'wellness-collage-2.png', 'Experience' => 'hero-spa.jpg', 'Add-on' => 'help-support.jpg', 'Product' => 'wellness-collage-2.png'];
    $fallback = 'hero-spa.jpg';
    $cat = $map[$category] ?? $fallback;
    if (!is_file($imgDir . $cat)) $cat = $fallback;
    $main = null;
    if ($file && preg_match('/^[A-Za-z0-9._-]+$/', $file) && is_file($upload . $file)) {
        $main = ADMIN_URL . '/assets/uploads/rewards/' . rawurlencode($file);
    }
    return ['src' => $main ?? cu_url('/assets/images/' . $cat), 'fallback' => cu_url('/assets/images/' . $cat)];
}

function cl_tier_progress(PDO $pdo, int $cid, ?array $member, array $tiers, int $earned): ?array
{
    if (!$member || !$member['tier_id'] || !isset($tiers[$member['tier_id']])) return null;
    $cur = (int)$tiers[$member['tier_id']]['sort_order'];
    $next = null;
    foreach ($tiers as $t) if ((int)$t['sort_order'] > $cur) { $next = $t; break; }
    if (!$next) return null;
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE customer_id = ? AND payment_status = 'paid'");
    $st->execute([$cid]);
    $spent = (float)$st->fetchColumn();
    $needSpend = (float)$next['minimum_spending'];
    $needPts = (int)$next['minimum_points'];
    $parts = [];
    if ($needSpend > 0) $parts[] = min(1, $spent / $needSpend);
    if ($needPts > 0) $parts[] = min(1, $earned / $needPts);
    $pct = $parts ? (int)floor(min($parts) * 100) : 100;
    return ['name' => (string)$next['tier_name'], 'pct' => $pct, 'spend_gap' => max(0, $needSpend - $spent), 'points_gap' => max(0, $needPts - $earned)];
}

/** Newest-first ledger rows with the running balance after each one. */
function cl_history(PDO $pdo, int $cid): array
{
    $st = $pdo->prepare("SELECT transaction_type, points, reference_type, description, created_at FROM loyalty_transactions WHERE customer_id = ? AND status = 'completed' ORDER BY created_at ASC, id ASC");
    $st->execute([$cid]);
    $run = 0;
    $rows = [];
    foreach ($st->fetchAll() as $r) {
        $run += (int)$r['points'];
        $r['balance'] = $run;
        $rows[] = $r;
    }
    return array_reverse($rows);
}

function cl_tx_label(array $r): string
{
    if ($r['transaction_type'] === 'earned' && in_array($r['reference_type'], ['payment', 'appointment'], true)) return 'Appointment Completed';
    return CL_TYPE_LABELS[$r['transaction_type']] ?? ucfirst((string)$r['transaction_type']);
}

function cl_redeem(PDO $pdo, int $cid, int $rewardId, string $token): array
{
    if ($rewardId < 1) return ['ok' => false, 'error' => 'Please choose a reward.'];
    if (!preg_match('/^[A-Za-z0-9]{16,64}$/', $token)) return ['ok' => false, 'error' => 'This request is no longer valid. Please reload the page and try again.'];
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare("SELECT id FROM customers WHERE id = ? AND customer_status = 'active' FOR UPDATE");
        $lock->execute([$cid]);
        if (!$lock->fetchColumn()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Your account could not be verified.'];
        }
        $dupe = $pdo->prepare('SELECT redemption_reference FROM reward_redemptions WHERE request_token = ?');
        $dupe->execute([$token]);
        if ($ref = $dupe->fetchColumn()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'This redemption was already processed (' . $ref . ').'];
        }
        $member = cl_member($pdo, $cid);
        $tiers = cl_tiers($pdo);
        $rs = $pdo->prepare('SELECT * FROM rewards WHERE id = ? FOR UPDATE');
        $rs->execute([$rewardId]);
        $row = $rs->fetch();
        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That reward could not be found.'];
        }
        $ts = $pdo->prepare('SELECT tier_id FROM reward_tiers WHERE reward_id = ?');
        $ts->execute([$rewardId]);
        $rw = cl_reward_map($row, array_map('intval', $ts->fetchAll(PDO::FETCH_COLUMN)));
        $used = cl_used_counts($pdo, $cid)[$rewardId] ?? 0;
        $balance = cl_balance($pdo, $cid);
        $block = cl_block($rw, $member, $balance, $tiers, $used);
        if ($block !== null) {
            $pdo->rollBack();
            if (str_starts_with($block, 'Needs ')) {
                return ['ok' => false, 'error' => 'Not enough tranquility points. Continue enjoying your sanctuary experiences to earn more rewards.'];
            }
            return ['ok' => false, 'error' => $block . '.'];
        }
        if ($rw['points'] < 1) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That reward is not available for redemption.'];
        }
        $ref = 'RDM-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $stock = $pdo->prepare('UPDATE rewards SET redeemed_count = redeemed_count + 1' . ($rw['quantity'] !== null ? ', available_quantity = available_quantity - 1' : '') . ' WHERE id = ?' . ($rw['quantity'] !== null ? ' AND available_quantity > 0' : ''));
        $stock->execute([$rewardId]);
        if ($stock->rowCount() !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Out of stock.'];
        }
        $pdo->prepare("INSERT INTO reward_redemptions (customer_id, reward_id, points_used, redemption_reference, request_token, redemption_status, processed_by) VALUES (?, ?, ?, ?, ?, 'completed', NULL)")
            ->execute([$cid, $rewardId, $rw['points'], $ref, $token]);
        $redId = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO loyalty_transactions (transaction_code, customer_id, transaction_type, points, reference_type, reference_id, description, notes, status, processed_by) VALUES (?, ?, 'redeemed', ?, 'redemption', ?, ?, NULL, 'completed', NULL)")
            ->execute(['LT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))), $cid, -$rw['points'], $redId, mb_substr('Redeemed · ' . $rw['name'], 0, 250)]);
        $txId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE reward_redemptions SET transaction_id = ? WHERE id = ?')->execute([$txId, $redId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['ok' => false, 'error' => 'We could not complete the redemption. Please try again.'];
    }
    return ['ok' => true, 'reference' => $ref, 'message' => $rw['name'] . ' redeemed. Voucher ' . $ref . '. Your remaining balance is ' . number_format($balance - $rw['points']) . ' points.'];
}

/* Read-only schema check. The columns come from database/voucher-billing-migration.sql; nothing is altered here. */
function cl_claim_cols(PDO $pdo): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    $ok = false;
    try {
        $have = [];
        foreach ($pdo->query('SHOW COLUMNS FROM reward_redemptions')->fetchAll() as $c) {
            $have[(string)$c['Field']] = true;
        }
        $ok = !empty($have['claimed_at']) && !empty($have['applied_appointment_id']) && !empty($have['applied_amount']);
    } catch (Throwable $e) {
        error_log('[BVO voucher schema] ' . $e->getMessage());
    }
    return $ok;
}

function cl_vouchers(PDO $pdo, int $cid): array
{
    $claimCols = cl_claim_cols($pdo) ? 'd.claimed_at, d.applied_appointment_id, d.applied_amount' : 'NULL AS claimed_at, NULL AS applied_appointment_id, NULL AS applied_amount';
    $st = $pdo->prepare('SELECT d.id, d.redemption_reference, d.points_used, d.redemption_status, d.redeemed_at, ' . $claimCols . ', w.reward_name, w.reward_category, w.valid_until FROM reward_redemptions d JOIN rewards w ON w.id = d.reward_id WHERE d.customer_id = ? ORDER BY d.id DESC');
    $st->execute([$cid]);
    $today = date('Y-m-d');
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $state = strtolower((string)$r['redemption_status']);
        if (!empty($r['claimed_at'])) $state = 'claimed';
        elseif ($state === 'completed') $state = ($r['valid_until'] && $r['valid_until'] < $today) ? 'expired' : 'ready';
        $r['state'] = $state;
        $r['state_label'] = ['ready' => 'Ready to claim', 'claimed' => 'Claimed', 'expired' => 'Expired', 'cancelled' => 'Cancelled'][$state] ?? ucfirst($state);
        $out[] = $r;
    }
    return $out;
}

function cl_enroll_entry(PDO $pdo, int $cid): void
{
    $has = $pdo->prepare('SELECT COUNT(*) FROM memberships WHERE customer_id = ?');
    $has->execute([$cid]);
    if ((int)$has->fetchColumn() > 0) return;
    $tier = $pdo->query("SELECT id, tier_name FROM membership_tiers WHERE status = 'active' ORDER BY sort_order, id LIMIT 1")->fetch();
    if (!$tier) return;
    $months = 12;
    $m = $pdo->query("SELECT setting_value FROM loyalty_settings WHERE setting_key = 'membership_term_months'")->fetchColumn();
    if ($m !== false && (int)$m > 0) $months = (int)$m;
    $today = date('Y-m-d');
    $pdo->prepare("INSERT INTO memberships (customer_id, membership_type, start_date, expiry_date, membership_status, tier_id) VALUES (?, ?, ?, ?, 'active', ?)")
        ->execute([$cid, $tier['tier_name'], $today, date('Y-m-d', strtotime('+' . $months . ' months', strtotime($today))), (int)$tier['id']]);
    $pdo->prepare("INSERT INTO membership_history (customer_id, previous_tier_id, new_tier_id, change_type, changed_by, change_reason) VALUES (?, NULL, ?, 'enroll', NULL, 'Automatic enrollment at registration')")
        ->execute([$cid, (int)$tier['id']]);
}
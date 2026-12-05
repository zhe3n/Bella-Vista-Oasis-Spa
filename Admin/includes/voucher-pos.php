<?php
declare(strict_types=1);

/*
 * Reward Voucher support for the Payment Management "Quick Settle Folio" POS terminal.
 *
 * This file adds NO new voucher rules. Lookup, state, expiry, discount rule and quote logic all live in
 * membership-data.php (ml_voucher_find / ml_voucher_view / ml_voucher_block / ml_discount_rule /
 * ml_voucher_eligibility / ml_voucher_quote). This layer only:
 *   1. previews a voucher against a folio (read-only, nothing is written), and
 *   2. applies + claims it INSIDE the settlement transaction owned by bill_settle().
 *
 * Tranquility Points are never touched: they were deducted when the customer redeemed the reward.
 */

require_once __DIR__ . '/billing-data.php';
require_once __DIR__ . '/membership-data.php';

const VPOS_NOT_FOUND = 'Voucher code not found. Check the code and try again.';

/** Accepts a typed code or a scanner payload (trailing newline, lowercase, or a URL / text that contains the code). */
function vpos_code(string $raw): string
{
    $raw = strtoupper(trim($raw));
    if ($raw === '') {
        return '';
    }
    if (preg_match('/RDM-\d{6}-[A-Z0-9]{6}/', $raw, $m)) {
        return $m[0];
    }
    return preg_replace('/\s+/', '', $raw) ?? '';
}

/** Light brute-force guard for the lookup endpoint: 25 misses per 10 minutes per admin session. */
function vpos_throttle_blocked(): bool
{
    $now  = time();
    $hits = array_values(array_filter((array)($_SESSION['vpos_miss'] ?? []), static fn($t): bool => (int)$t > $now - 600));
    $_SESSION['vpos_miss'] = $hits;
    return count($hits) >= 25;
}

function vpos_throttle_miss(): void
{
    $_SESSION['vpos_miss'][] = time();
}

/**
 * Every reason a voucher cannot be applied to this bill, or null when it can.
 * $r comes from ml_voucher_find(), $v from ml_voucher_view(), $f from bill_figures().
 */
function vpos_blocker(array $r, array $v, array $f): ?string
{
    if ((int)$r['customer_id'] !== (int)$f['customer_id']) {
        return 'This voucher belongs to a different guest and cannot be used on this folio.';
    }
    $block = ml_voucher_block($v);
    if ($block !== null) {
        return $block;
    }
    if (!$v['is_discount']) {
        return 'This is a ' . $v['category'] . ' reward, not a discount voucher. Claim it from the Membership page instead.';
    }
    if ($v['discount_rule'] === null) {
        return 'This reward has no configured discount value, so the voucher cannot be applied.';
    }
    $why = ml_voucher_eligibility($f);
    if ($why !== null) {
        return $why;
    }
    return null;
}

/**
 * Read-only preview for the POS. $pendingAddons and $pendingDisc are the not-yet-saved add-ons and manual
 * discount on screen, so the quote matches what the settlement transaction will really compute.
 * The discount is taken only from the reward's configured rule; the client never sends an amount.
 */
function vpos_preview(PDO $pdo, string $rawCode, int $apptId, float $pendingAddons = 0.0, float $pendingDisc = 0.0): array
{
    if (!ml_claim_cols($pdo)) {
        return ml_fail(ML_MIGRATION_MSG);
    }
    if (vpos_throttle_blocked()) {
        return ml_fail('Too many unrecognised voucher codes. Wait a few minutes and try again.');
    }
    $code = vpos_code($rawCode);
    if (!preg_match('/^[A-Z0-9-]{6,30}$/', $code)) {
        vpos_throttle_miss();
        return ml_fail(VPOS_NOT_FOUND);
    }
    $r = ml_voucher_find($pdo, $code);
    if (!$r) {
        vpos_throttle_miss();
        return ml_fail(VPOS_NOT_FOUND);
    }
    $f = $apptId > 0 ? bill_figures($pdo, $apptId) : null;
    if (!$f) {
        return ml_fail('Select a guest folio before applying a voucher.');
    }
    $v   = ml_voucher_view($r);
    $err = vpos_blocker($r, $v, $f);
    if ($err !== null) {
        return ml_fail($err, ['voucher' => ['code' => $v['code'], 'reward' => $v['reward'], 'state' => $v['state']]]);
    }

    /* Same figures the settlement will see after the pending add-ons and manual discount are saved. */
    $pendingAddons = max(0.0, round($pendingAddons, 2));
    $pendingDisc   = max(0.0, round($pendingDisc, 2));
    $g = $f;
    $g['gross']   = round((float)$f['gross'] + $pendingAddons, 2);
    $g['disc']    = round((float)$f['disc'] + $pendingDisc, 2);
    $g['net']     = round($g['gross'] - $g['disc'], 2);
    $g['balance'] = round(max(0.0, $g['net'] - (float)$f['received']), 2);
    if ($g['balance'] <= 0.004) {
        return ml_fail('There is no remaining balance for a voucher to discount.');
    }
    $q = ml_voucher_quote($v['discount_rule'], $g);

    return [
        'ok'      => true,
        'voucher' => [
            'id'            => $v['id'],
            'code'          => $v['code'],
            'reward'        => $v['reward'],
            'category'      => $v['category'],
            'valid_until'   => $v['valid_until'],
            'discount_label' => $v['discount_label'],
            'rule_amount'   => $q['rule_amount'],
            'apply'         => $q['apply'],
            'capped'        => $q['capped'],
            'new_balance'   => $q['new_balance'],
        ],
    ];
}

/**
 * Step 1 of 2, INSIDE bill_settle()'s transaction: lock the voucher row, re-validate everything against the
 * locked data, and write the voucher discount charge. The balance is recalculated by the caller afterwards.
 * Returns ['ok' => true, 'voucher' => [...]] or ['ok' => false, 'error' => ...] (caller rolls back).
 */
function vpos_apply(PDO $pdo, string $rawCode, int $adminId, int $apptId): array
{
    if (!ml_claim_cols($pdo)) {
        return ml_fail(ML_MIGRATION_MSG);
    }
    $code = vpos_code($rawCode);
    if (!preg_match('/^[A-Z0-9-]{6,30}$/', $code)) {
        return ml_fail(VPOS_NOT_FOUND);
    }
    $lk = $pdo->prepare('SELECT id FROM reward_redemptions WHERE redemption_reference = ? FOR UPDATE');
    $lk->execute([$code]);
    if (!$lk->fetchColumn()) {
        return ml_fail(VPOS_NOT_FOUND);
    }
    $r = ml_voucher_find($pdo, $code);          /* read after the lock, so a concurrent claim is already visible */
    if (!$r) {
        return ml_fail(VPOS_NOT_FOUND);
    }
    $f = bill_figures($pdo, $apptId, true);
    if (!$f) {
        return ml_fail('That appointment no longer exists.');
    }
    $v   = ml_voucher_view($r);
    $err = vpos_blocker($r, $v, $f);
    if ($err !== null) {
        return ml_fail($err);
    }
    $dup = $pdo->prepare("SELECT COUNT(*) FROM appointment_charges WHERE redemption_id = ? AND charge_type = 'discount'");
    $dup->execute([(int)$r['id']]);
    if ((int)$dup->fetchColumn() > 0) {
        return ml_fail('This voucher already has a discount charge on a bill.');
    }
    $q = ml_voucher_quote($v['discount_rule'], $f);   /* capped at the configured value AND the remaining balance */
    if ($q['apply'] <= 0.004) {
        return ml_fail('There is no remaining balance for a voucher to discount.');
    }
    $pdo->prepare("INSERT INTO appointment_charges (appointment_id, charge_type, label, amount, added_by, redemption_id) VALUES (?, 'discount', ?, ?, ?, ?)")
        ->execute([$apptId, mb_substr('Voucher · ' . $v['code'] . ' · ' . $v['reward'], 0, 120), $q['apply'], $adminId, (int)$r['id']]);
    return ['ok' => true, 'voucher' => ['id' => (int)$r['id'], 'code' => $v['code'], 'reward' => $v['reward'], 'amount' => $q['apply'], 'capped' => $q['capped'], 'rule_amount' => $q['rule_amount']]];
}

/**
 * Step 2 of 2, INSIDE the same transaction and only AFTER the payment / suite charge row was written:
 * mark the redemption Claimed. The guarded UPDATE (claimed_at IS NULL, status completed) is the final
 * concurrency check; zero affected rows means someone else claimed it, so the whole settlement rolls back.
 */
function vpos_claim(PDO $pdo, int $redemptionId, int $adminId, int $apptId, float $amount, string $note): bool
{
    $up = $pdo->prepare("UPDATE reward_redemptions SET claimed_at = ?, claimed_by = ?, applied_appointment_id = ?, applied_amount = ?, fulfillment_note = ? WHERE id = ? AND claimed_at IS NULL AND redemption_status = 'completed'");
    $up->execute([date('Y-m-d H:i:s'), $adminId, $apptId, $amount, mb_substr($note, 0, 255), $redemptionId]);
    return $up->rowCount() === 1;
}

/** Every reward-voucher discount on a bill (for the receipt and folio), oldest first. */
function vpos_bill_vouchers(PDO $pdo, int $apptId): array
{
    try {
        $st = $pdo->prepare(
            "SELECT ch.amount, ch.label, d.redemption_reference AS code, w.reward_name
               FROM appointment_charges ch
               JOIN reward_redemptions d ON d.id = ch.redemption_id
               JOIN rewards w ON w.id = d.reward_id
              WHERE ch.appointment_id = ? AND ch.charge_type = 'discount' AND ch.redemption_id IS NOT NULL
              ORDER BY ch.id ASC"
        );
        $st->execute([$apptId]);
        return array_map(static fn(array $x): array => ['code' => (string)$x['code'], 'reward' => (string)$x['reward_name'], 'amount' => round((float)$x['amount'], 2)], $st->fetchAll());
    } catch (Throwable $e) {
        return [];
    }
}
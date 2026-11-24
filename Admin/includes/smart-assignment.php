<?php
declare(strict_types=1);

/*
 * Smart therapist matching (hybrid: the system recommends, the admin approves).
 *
 * It reuses the existing eligibility engine (ta_eligibility: active status, shift, leave, overlapping
 * appointments) and adds a fairness ranking. It stores nothing of its own: recommendations are recomputed from the
 * live data every time, and only the admin's confirmed assignments are written (appointment_therapists + log).
 *
 * Ranking of eligible therapists, best first:
 *   1. specialization matches the service (when the roster records one that applies)
 *   2. fewer booked minutes on the appointment day
 *   3. fewer booked minutes in that Monday-Sunday week
 *   4. fewer sessions that day, then that week
 *   5. lowest therapist id (stable tie-break, so the result never flickers)
 * Guests take the best therapists in that order, one therapist per guest. Guests that already have a valid saved
 * therapist keep them (unless the admin regenerates everything).
 */

/** Admin accounts that may approve assignments: must exist and be active. */
function sa_authorize(PDO $pdo, int $adminId): bool
{
    if ($adminId < 1) {
        return false;
    }
    $st = $pdo->prepare("SELECT 1 FROM administrators WHERE id = ? AND status = 'active'");
    $st->execute([$adminId]);
    return (bool)$st->fetchColumn();
}

/** tid => day/week booked minutes and session counts around $date (excluding one appointment). */
function sa_workload(PDO $pdo, string $date, int $excludeApptId): array
{
    $ts    = strtotime($date);
    $from  = date('Y-m-d', strtotime('monday this week', $ts));
    $to    = date('Y-m-d', strtotime('sunday this week', $ts));
    $pairs = tg_pairs_sql($pdo);
    $st = $pdo->prepare(
        "SELECT p.therapist_id, a.appointment_date,
                GREATEST(TIME_TO_SEC(TIMEDIFF(a.end_time, a.start_time)) / 60, 0) AS mins
         FROM $pairs p
         JOIN appointments a ON a.id = p.appointment_id
         WHERE a.appointment_status IN ('pending', 'confirmed', 'completed')
           AND a.appointment_date BETWEEN ? AND ? AND a.id <> ?"
    );
    $st->execute([$from, $to, $excludeApptId]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $t = (int)$r['therapist_id'];
        $out[$t] ??= ['day_min' => 0, 'day_n' => 0, 'week_min' => 0, 'week_n' => 0];
        $out[$t]['week_min'] += (int)round((float)$r['mins']);
        $out[$t]['week_n']++;
        if ((string)$r['appointment_date'] === $date) {
            $out[$t]['day_min'] += (int)round((float)$r['mins']);
            $out[$t]['day_n']++;
        }
    }
    return $out;
}

function sa_load_label(array $w): string
{
    return $w['day_n'] . ' session' . ($w['day_n'] === 1 ? '' : 's') . ' (' . $w['day_min'] . ' min) that day · '
        . $w['week_n'] . ' (' . $w['week_min'] . ' min) that week';
}

/**
 * Every therapist for this appointment with eligibility, workload and a rank among the eligible ones.
 * @return array<int,array>
 */
function sa_candidates(PDO $pdo, array $a, array $base): array
{
    $apptId = (int)$a['id'];
    $date   = (string)$a['appointment_date'];
    $s      = appt_minutes((string)$a['start_time']);
    $e      = appt_minutes((string)$a['end_time']);
    $work   = sa_workload($pdo, $date, $apptId);
    $list   = [];
    foreach ($base['th'] as $id => $t) {
        $el = ta_eligibility($pdo, $base, (int)$id, $date, $s, $e, $apptId, (string)$a['service_name']);
        $w  = $work[(int)$id] ?? ['day_min' => 0, 'day_n' => 0, 'week_min' => 0, 'week_n' => 0];
        $list[(int)$id] = [
            'id'             => (int)$id,
            'name'           => (string)$t['full_name'],
            'photo'          => (string)($t['profile_photo'] ?? ''),
            'specialization' => (string)$t['specialization'],
            'eligible'       => $el['eligible'],
            'compatible'     => $el['compatible'],
            'reason'         => $el['reason'],
            'workload'       => $w,
            'workload_label' => sa_load_label($w),
            'rank'           => 0,
        ];
    }
    $elig = array_filter($list, static fn(array $c): bool => $c['eligible']);
    uasort($elig, static function (array $x, array $y): int {
        return [$x['compatible'] ? 0 : 1, $x['workload']['day_min'], $x['workload']['week_min'], $x['workload']['day_n'], $x['workload']['week_n'], $x['id']]
           <=> [$y['compatible'] ? 0 : 1, $y['workload']['day_min'], $y['workload']['week_min'], $y['workload']['day_n'], $y['workload']['week_n'], $y['id']];
    });
    $rank = 1;
    foreach ($elig as $id => $_) {
        $list[$id]['rank'] = $rank++;
    }
    return $list;
}

/** Why a therapist is recommended, in plain words. */
function sa_reasons(array $c, int $eligibleCount, string $service): array
{
    $r = ['Available for the whole session: active, on shift, not on leave, no overlapping booking'];
    $r[] = $c['compatible'] ? 'Specialization fits ' . $service . ' (' . $c['specialization'] . ')' : 'Specialization does not list ' . $service . ' (' . $c['specialization'] . ')';
    $w = $c['workload'];
    $r[] = 'Workload: ' . sa_load_label($w);
    if ($eligibleCount > 1) {
        $r[] = $c['rank'] === 1 ? 'Lightest workload among ' . $eligibleCount . ' eligible therapists' : 'Ranked #' . $c['rank'] . ' of ' . $eligibleCount . ' eligible by workload';
    }
    return $r;
}

/** How many therapists are eligible right now (cheap check used by the status label). */
function sa_eligible_count(PDO $pdo, array $a, ?array $base = null): int
{
    $base ??= ta_base($pdo);
    $n = 0;
    $s = appt_minutes((string)$a['start_time']);
    $e = appt_minutes((string)$a['end_time']);
    foreach ($base['th'] as $id => $_) {
        if (ta_eligibility($pdo, $base, (int)$id, (string)$a['appointment_date'], $s, $e, (int)$a['id'], (string)($a['service_name'] ?? ''))['eligible']) {
            $n++;
        }
    }
    return $n;
}

/**
 * The recommendation for one confirmed appointment.
 * $replan = true ignores saved assignments and recommends a therapist for every guest from scratch.
 */
function sa_plan(PDO $pdo, int $apptId, bool $replan = false): array
{
    $a = ta_appt_row($pdo, $apptId);
    if (!$a) {
        return ['ok' => false, 'error' => 'That appointment no longer exists.'];
    }
    if ((string)$a['appointment_status'] !== 'confirmed') {
        return ['ok' => false, 'error' => (string)$a['appointment_status'] === 'pending'
            ? 'Confirm this booking in Appointment Management first. Therapists are recommended after confirmation.'
            : 'Only confirmed appointments can be assigned.'];
    }
    $base     = ta_base($pdo);
    $required = max(1, (int)$a['guest_count']);
    $cands    = sa_candidates($pdo, $a, $base);
    $eligible = array_values(array_filter($cands, static fn(array $c): bool => $c['eligible']));
    usort($eligible, static fn(array $x, array $y): int => $x['rank'] <=> $y['rank']);
    $saved    = tg_assigned($pdo, $apptId);

    $keep = [];
    if (!$replan) {
        foreach ($saved as $g => $tid) {
            if ($g >= 1 && $g <= $required && isset($cands[$tid]) && $cands[$tid]['eligible']) {
                $keep[$g] = $tid;
            }
        }
    }
    $used  = array_values($keep);
    $pool  = array_values(array_filter($eligible, static fn(array $c): bool => !in_array($c['id'], $used, true)));
    $guests = [];
    $recommended = 0;
    $short = 0;
    for ($g = 1; $g <= $required; $g++) {
        $sv  = $saved[$g] ?? 0;
        $svc = $sv && isset($cands[$sv]) ? $cands[$sv] : null;
        $row = [
            'guest_no'    => $g,
            'saved'       => $svc ? ['id' => $sv, 'name' => $svc['name'], 'valid' => $svc['eligible'], 'problem' => $svc['eligible'] ? '' : $svc['reason']] : null,
            'recommended' => null,
            'selected'    => 0,
            'source'      => 'none',
        ];
        if (isset($keep[$g])) {
            $row['selected'] = $keep[$g];
            $row['source']   = 'saved';
        } else {
            $next = array_shift($pool);
            if ($next) {
                $row['recommended'] = ['id' => $next['id'], 'name' => $next['name'], 'reasons' => sa_reasons($next, count($eligible), (string)$a['service_name']), 'rank' => $next['rank']];
                $row['selected']    = $next['id'];
                $row['source']      = 'recommended';
                $recommended++;
            } else {
                $short++;
            }
        }
        $guests[] = $row;
    }
    $assigned = count($keep);
    $therapists = array_values($cands);
    usort($therapists, static function (array $x, array $y): int {
        return [$x['eligible'] ? 0 : 1, $x['rank'] ?: 999, $x['id']] <=> [$y['eligible'] ? 0 : 1, $y['rank'] ?: 999, $y['id']];
    });
    return [
        'ok'          => true,
        'appointment' => ta_appt_card($a, tg_assigned_many($pdo, [$apptId])[$apptId] ?? []),
        'replan'      => $replan,
        'guests'      => $guests,
        'therapists'  => $therapists,
        'summary'     => [
            'required'    => $required,
            'recommended' => $recommended,
            'assigned'    => $assigned,
            'remaining'   => $required - $assigned,
            'shortfall'   => $short,
            'eligible'    => count($eligible),
            'complete'    => $short === 0,
            'message'     => $short > 0
                ? 'Only ' . count($eligible) . ' eligible therapist' . (count($eligible) === 1 ? '' : 's') . ' for ' . $required . ' guest' . ($required === 1 ? '' : 's') . ' (1 therapist per guest). ' . $short . ' guest' . ($short === 1 ? '' : 's') . ' cannot be staffed yet.'
                : '',
        ],
    ];
}

/**
 * Admin clicked "Confirm Assignment". The final choice is re-validated by ta_assign_group (availability, overlap,
 * duplicates, transaction + lock). The log records whether each guest got the recommendation or a manual choice.
 */
function sa_confirm(PDO $pdo, int $apptId, array $map, int $adminId, bool $override, string $notes): array
{
    if (!sa_authorize($pdo, $adminId)) {
        return ta_fail('Only an active administrator account can approve therapist assignments.');
    }
    $plan = sa_plan($pdo, $apptId, true);
    $guestNotes = [];
    if (!empty($plan['ok'])) {
        $names = [];
        foreach ($plan['therapists'] as $t) {
            $names[$t['id']] = $t['name'];
        }
        foreach ($plan['guests'] as $g) {
            $chosen = (int)($map[$g['guest_no']] ?? 0);
            $rec    = $g['recommended']['id'] ?? 0;
            if ($chosen > 0 && $rec > 0) {
                $guestNotes[$g['guest_no']] = $chosen === $rec
                    ? 'accepted recommendation'
                    : 'admin changed recommendation (' . ($names[$rec] ?? '#' . $rec) . ' → ' . ($names[$chosen] ?? '#' . $chosen) . ')';
            } elseif ($chosen > 0) {
                $guestNotes[$g['guest_no']] = 'manual choice, no recommendation was available';
            }
        }
    }
    return ta_assign_group($pdo, $apptId, $map, $adminId, $override, $notes, $guestNotes);
}

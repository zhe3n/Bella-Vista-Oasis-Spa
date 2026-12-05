<?php
declare(strict_types=1);

require_once __DIR__ . '/customer-name.php';
if (!function_exists('spa_cleaning_gap')) {
    require_once __DIR__ . '/settings-data.php';
}

const SCHEDULE_PER_PAGE = 5;

function dash_status_map(): array
{
    return [
        'completed' => 'Completed',
        'confirmed' => 'Confirmed',
        'pending'   => 'Pending',
        'cancelled' => 'Cancelled',
        'no_show'   => 'No Show',
    ];
}

function dash_payment_map(): array
{
    return [
        'paid'     => 'Paid',
        'deposit'  => 'Deposit',
        'pending'  => 'Pending',
        'refunded' => 'Refunded',
        'voided'   => 'Voided',
    ];
}

function dash_today(): string
{
    return date('Y-m-d');
}

function dash_clock_minutes(): int
{
    return (int)date('G') * 60 + (int)date('i');
}

function dash_min(string $t): int
{
    return preg_match('/^(\d{1,2}):(\d{2})/', $t, $m) ? ((int)$m[1] * 60 + (int)$m[2]) : 0;
}

function dash_clock_label(int $minutes): string
{
    $minutes = max(0, min(1439, $minutes));
    return date('g:i A', strtotime(sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60)));
}

function dash_greeting(?int $hour = null): string
{
    $h = $hour ?? (int)date('G');
    return $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
}

function dash_has_col(PDO $pdo, string $table, string $col): bool
{
    static $cache = [];
    $key = $table . '.' . $col;
    if (!isset($cache[$key])) {
        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
            $st->execute([$table, $col]);
            $cache[$key] = (int)$st->fetchColumn() > 0;
        } catch (Throwable $e) {
            $cache[$key] = false;
        }
    }
    return $cache[$key];
}

function dash_has_table(PDO $pdo, string $table): bool
{
    static $cache = [];
    if (!isset($cache[$table])) {
        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
            $st->execute([$table]);
            $cache[$table] = (int)$st->fetchColumn() > 0;
        } catch (Throwable $e) {
            $cache[$table] = false;
        }
    }
    return $cache[$table];
}

function dash_collected_sql(PDO $pdo, string $alias = ''): string
{
    $p   = $alias !== '' ? $alias . '.' : '';
    $sql = $p . "payment_status IN ('paid', 'deposit')";
    if (dash_has_col($pdo, 'payments', 'verification_status')) {
        $sql .= ' AND (' . $p . "verification_status IS NULL OR " . $p . "verification_status = 'approved')";
    }
    return $sql;
}

function dash_gap(PDO $pdo): int
{
    return function_exists('spa_cleaning_gap') ? spa_cleaning_gap($pdo) : 30;
}

function dash_periods(): array
{
    return ['today' => 'Today', '7d' => 'Last 7 Days', 'month' => 'This Month', 'all' => 'All Time'];
}

function dash_period_range(string $period, string $today): ?array
{
    switch ($period) {
        case 'today':
            return [$today, $today];
        case '7d':
            return [date('Y-m-d', strtotime($today . ' -6 days')), $today];
        case 'month':
            return [date('Y-m-01', strtotime($today)), date('Y-m-t', strtotime($today))];
        default:
            return null;
    }
}

function dash_period_label(string $period, string $today): string
{
    $r = dash_period_range($period, $today);
    if ($r === null) {
        return 'All appointments on record';
    }
    if ($r[0] === $r[1]) {
        return date('M j, Y', strtotime($r[0]));
    }
    return date('M j', strtotime($r[0])) . ' – ' . date('M j, Y', strtotime($r[1]));
}

function peso($value, ?int $decimals = null): string
{
    $n = (float)$value;
    if ($decimals === null) {
        $decimals = abs($n - round($n)) < 0.005 ? 0 : 2;
    }
    return '₱' . number_format($n, $decimals);
}

function name_initials(string $name): string
{
    preg_match_all('/\p{L}[\p{L}\'’-]*/u', $name, $m);
    $words = $m[0];
    if (!$words) {
        return '?';
    }
    $first = mb_strtoupper(mb_substr($words[0], 0, 1));
    $last  = count($words) > 1 ? mb_strtoupper(mb_substr($words[count($words) - 1], 0, 1)) : '';
    return $first . $last;
}

function dash_delta(int $now, int $prev, string $label): array
{
    $diff = $now - $prev;
    if ($diff > 0) {
        return ['up', '▲ ' . $diff . ' ' . $label];
    }
    if ($diff < 0) {
        return ['down', '▼ ' . abs($diff) . ' ' . $label];
    }
    return ['flat', 'No change ' . $label];
}

function dash_time_ago(?string $ts): string
{
    $t = $ts ? strtotime($ts) : false;
    if ($t === false) {
        return '';
    }
    $diff = time() - $t;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return (int)floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return (int)floor($diff / 3600) . ' hr ago';
    }
    return date('M j, g:i A', $t);
}

function api_guard(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $ok = restore_from_cookie();
    if ($ok) {
        $stmt = db()->prepare("SELECT id FROM administrators WHERE id = ? AND status = 'active'");
        $stmt->execute([(int)$_SESSION['admin_id']]);
        $ok = (bool)$stmt->fetch();
    }
    if (!$ok) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Session expired. Please sign in again.']);
        exit;
    }
    auto_mark_no_shows();
}

function dash_suites(PDO $pdo, string $date, int $minutes): array
{
    $gap   = dash_gap($pdo);
    $rooms = $pdo->query('SELECT id, room_name, room_type, room_status FROM rooms ORDER BY id ASC')->fetchAll();

    $stmt = $pdo->prepare(
        "SELECT a.room_id, a.start_time, a.end_time, a.appointment_status, " . CNAME_SQL_C . " AS guest, s.service_name
           FROM appointments a
           LEFT JOIN customers c ON c.id = a.customer_id
           LEFT JOIN services s ON s.id = a.service_id
          WHERE a.appointment_date = ? AND a.room_id IS NOT NULL AND a.appointment_status IN ('pending', 'confirmed', 'completed')
          ORDER BY a.start_time ASC, a.id ASC"
    );
    $stmt->execute([$date]);
    $byRoom = [];
    foreach ($stmt->fetchAll() as $a) {
        $byRoom[(int)$a['room_id']][] = $a;
    }

    $out   = [];
    $avail = 0;
    foreach ($rooms as $r) {
        $id     = (int)$r['id'];
        $flag   = strtolower((string)$r['room_status']);
        $state  = 'available';
        $detail = 'Free for the rest of the day';
        $guest  = '';
        $cur    = null;
        $turn   = null;
        $next   = null;
        foreach ($byRoom[$id] ?? [] as $a) {
            $s = dash_min((string)$a['start_time']);
            $e = dash_min((string)$a['end_time']);
            if ($s <= $minutes && $minutes < $e) {
                $cur = ['a' => $a, 's' => $s, 'e' => $e];
                break;
            }
            if ($e <= $minutes && $minutes < $e + $gap) {
                $turn = ['a' => $a, 's' => $s, 'e' => $e];
            }
            if ($s > $minutes && $next === null) {
                $next = ['a' => $a, 's' => $s, 'e' => $e];
            }
        }

        if ($flag === 'maintenance') {
            $state  = 'maintenance';
            $detail = 'Under maintenance';
        } elseif ($flag === 'cleaning') {
            $state  = 'cleaning';
            $detail = 'Cleaning in progress';
        } elseif ($cur) {
            $state  = 'session';
            $guest  = trim((string)($cur['a']['guest'] ?? ''));
            $detail = 'In session until ' . dash_clock_label($cur['e']) . ' · free from ' . dash_clock_label($cur['e'] + $gap);
        } elseif ($turn) {
            $state  = 'turnover';
            $detail = 'Cleaning and preparation · free from ' . dash_clock_label($turn['e'] + $gap);
        } elseif ($next) {
            if ($minutes >= $next['s'] - $gap) {
                $state  = 'reserved';
                $detail = 'Preparing for ' . dash_clock_label($next['s']) . ' booking';
            } else {
                $detail = 'Free until ' . dash_clock_label($next['s'] - $gap) . ' · next booking ' . dash_clock_label($next['s']);
            }
        }

        if ($state === 'available') {
            $avail++;
        }
        $out[] = [
            'id'     => $id,
            'code'   => (string)$r['room_name'],
            'type'   => (string)($r['room_type'] ?? ''),
            'state'  => $state,
            'detail' => $detail,
            'guest'  => $guest,
        ];
    }

    return ['rooms' => $out, 'available' => $avail, 'total' => count($out), 'date' => $date, 'minutes' => $minutes, 'gap' => $gap];
}

function dash_suite_labels(): array
{
    return [
        'available'   => 'Available',
        'session'     => 'In Session',
        'turnover'    => 'Turnover',
        'reserved'    => 'Reserved',
        'cleaning'    => 'Cleaning',
        'maintenance' => 'Maintenance',
    ];
}

function render_suites(array $suites): string
{
    if (!$suites['rooms']) {
        return '<p class="empty">No suites have been configured.</p>';
    }
    $labels = dash_suite_labels();
    ob_start();
    ?>
    <ul class="suite-list">
        <?php foreach ($suites['rooms'] as $r):
            $cls = 'rs-' . $r['state'];
            $lbl = $labels[$r['state']] ?? ucfirst($r['state']);
            ?>
            <li class="suite <?= e($cls) ?>">
                <span class="suite-bar"></span>
                <span class="suite-code"><?= e($r['code']) ?></span>
                <div class="suite-info">
                    <p class="suite-name"><?= e($r['type'] !== '' ? $r['type'] : $r['code']) ?><?= $r['guest'] !== '' ? ' · ' . e($r['guest']) : '' ?></p>
                    <p class="suite-type"><?= e($r['detail']) ?></p>
                </div>
                <span class="badge <?= e($cls) ?>"><span class="dot"></span><?= e($lbl) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
    return (string)ob_get_clean();
}

function get_dashboard_stats(PDO $pdo, string $today, string $yesterday): array
{
    if (function_exists('appt_expire_pending')) {
        appt_expire_pending($pdo);
    }
    $stmt = $pdo->prepare(
        'SELECT appointment_date AS d, appointment_status AS s, COUNT(*) AS n
         FROM appointments
         WHERE appointment_date IN (?, ?)
         GROUP BY appointment_date, appointment_status'
    );
    $stmt->execute([$today, $yesterday]);

    $counts = [
        $today     => ['all' => 0],
        $yesterday => ['all' => 0],
    ];
    foreach ($stmt->fetchAll() as $r) {
        $d = (string)$r['d'];
        $s = (string)$r['s'];
        $n = (int)$r['n'];
        $counts[$d]['all'] += $n;
        $counts[$d][$s] = ($counts[$d][$s] ?? 0) + $n;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_status = 'pending' AND appointment_date >= ?");
    $stmt->execute([$today]);
    $pendingUpcoming = (int)$stmt->fetchColumn();

    $lifetime = (int)$pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();

    $suites = dash_suites($pdo, $today, dash_clock_minutes());

    $coll = dash_collected_sql($pdo);
    $when = 'DATE(COALESCE(payment_date, created_at))';
    $revenueTotal = (float)$pdo->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE ' . $coll)->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE ' . $coll . ' AND ' . $when . ' = ?');
    $stmt->execute([$today]);
    $revenueToday = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE ' . $coll . ' AND ' . $when . ' BETWEEN ? AND ?');
    $stmt->execute([date('Y-m-01', strtotime($today)), date('Y-m-t', strtotime($today))]);
    $revenueMonth = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM memberships WHERE membership_status = 'active' AND (expiry_date IS NULL OR expiry_date >= ?)");
    $stmt->execute([$today]);
    $members = (int)$stmt->fetchColumn();

    $t = $counts[$today];
    $y = $counts[$yesterday];
    foreach (['confirmed', 'completed', 'pending', 'cancelled', 'no_show'] as $k) {
        $t[$k] = $t[$k] ?? 0;
        $y[$k] = $y[$k] ?? 0;
    }

    return [
        'today'            => $t,
        'yesterday'        => $y,
        'lifetime'         => $lifetime,
        'pending_upcoming' => $pendingUpcoming,
        'rooms_total'      => $suites['total'],
        'rooms_available'  => $suites['available'],
        'suites'           => $suites,
        'revenue_total'    => $revenueTotal,
        'revenue_today'    => $revenueToday,
        'revenue_month'    => $revenueMonth,
        'members'          => $members,
    ];
}

function dash_stat_view(array $stats, string $today): array
{
    $t = $stats['today'];
    $y = $stats['yesterday'];
    $all = (int)$t['all'];
    $confirmedPct = $all > 0 ? (int)round($t['confirmed'] / $all * 100) : 0;
    $completedPct = $all > 0 ? (int)round($t['completed'] / $all * 100) : 0;
    [$dAllCls, $dAllTxt]   = dash_delta($all, (int)$y['all'], 'vs yesterday');
    [$dConfCls, $dConfTxt] = dash_delta((int)$t['confirmed'], (int)$y['confirmed'], 'vs yesterday');
    [$dCompCls, $dCompTxt] = dash_delta((int)$t['completed'], (int)$y['completed'], 'vs yesterday');
    $clock = dash_clock_label(dash_clock_minutes());

    return [
        'all'            => ['value' => $all, 'note' => $dAllTxt, 'cls' => 'delta-' . $dAllCls],
        'confirmed'      => ['value' => (int)$t['confirmed'], 'note' => $dConfTxt . ' · ' . $confirmedPct . '% of today', 'cls' => 'delta-' . $dConfCls],
        'completed'      => ['value' => (int)$t['completed'], 'note' => $dCompTxt . ' · ' . $completedPct . '% of today', 'cls' => 'delta-' . $dCompCls],
        'pending'        => ['value' => (int)$stats['pending_upcoming'], 'note' => (int)$t['pending'] . ' of them are for today', 'cls' => ''],
        'suites'         => ['value' => (int)$stats['rooms_available'], 'note' => 'of ' . (int)$stats['rooms_total'] . ' free as of ' . $clock, 'cls' => ''],
        'revenue'        => ['value' => peso($stats['revenue_total']), 'note' => peso($stats['revenue_today']) . ' collected today · ' . peso($stats['revenue_month']) . ' this month', 'cls' => ''],
        'summary'        => $all . ' appointment' . ($all === 1 ? '' : 's') . ' on today\'s schedule · ' . (int)$stats['pending_upcoming'] . ' awaiting confirmation · ' . (int)$stats['rooms_available'] . ' of ' . (int)$stats['rooms_total'] . ' suites available now',
        'manifest_sub'   => $all . ' appointment' . ($all === 1 ? '' : 's') . ' today · ' . (int)$t['confirmed'] . ' confirmed · ' . (int)$t['completed'] . ' completed · ' . (int)$t['pending'] . ' pending · ' . (int)$t['cancelled'] . ' cancelled · ' . (int)$t['no_show'] . ' no show',
        'filter_counts'  => ['all' => $all, 'completed' => (int)$t['completed'], 'confirmed' => (int)$t['confirmed'], 'pending' => (int)$t['pending'], 'cancelled' => (int)$t['cancelled'], 'no_show' => (int)$t['no_show']],
    ];
}

function get_week_trend(PDO $pdo, string $today): array
{
    $start = date('Y-m-d', strtotime($today . ' -6 days'));
    $stmt = $pdo->prepare('SELECT appointment_date AS d, COUNT(*) AS n FROM appointments WHERE appointment_date BETWEEN ? AND ? GROUP BY appointment_date');
    $stmt->execute([$start, $today]);
    $byDay = [];
    foreach ($stmt->fetchAll() as $r) {
        $byDay[(string)$r['d']] = (int)$r['n'];
    }

    $labels = [];
    $full   = [];
    $values = [];
    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime($today . ' -' . $i . ' days');
        $key = date('Y-m-d', $ts);
        $labels[] = date('M j', $ts);
        $full[]   = date('l, M j', $ts);
        $values[] = $byDay[$key] ?? 0;
    }

    $total = array_sum($values);
    $max   = max($values);
    $peak  = $max > 0 ? $full[array_search($max, $values, true)] : '—';

    return [
        'labels'  => $labels,
        'full'    => $full,
        'values'  => $values,
        'total'   => $total,
        'average' => round($total / 7, 1),
        'peak'    => $peak,
        'peak_n'  => $max,
        'range'   => date('M j', strtotime($start)) . ' – ' . date('M j, Y', strtotime($today)),
    ];
}

function get_distribution(PDO $pdo, string $period = 'all', ?string $today = null): array
{
    $today = $today ?? dash_today();
    if (!isset(dash_periods()[$period])) {
        $period = 'all';
    }
    $range = dash_period_range($period, $today);
    if ($range === null) {
        $rows = $pdo->query('SELECT appointment_status AS s, COUNT(*) AS n FROM appointments GROUP BY appointment_status')->fetchAll();
    } else {
        $st = $pdo->prepare('SELECT appointment_status AS s, COUNT(*) AS n FROM appointments WHERE appointment_date BETWEEN ? AND ? GROUP BY appointment_status');
        $st->execute($range);
        $rows = $st->fetchAll();
    }
    $counts = [];
    $total = 0;
    foreach ($rows as $r) {
        $counts[(string)$r['s']] = (int)$r['n'];
        $total += (int)$r['n'];
    }

    $segments = [];
    $known = 0;
    foreach (dash_status_map() as $key => $label) {
        $n = $counts[$key] ?? 0;
        $known += $n;
        $segments[] = [
            'key'   => $key,
            'label' => $label,
            'count' => $n,
            'pct'   => $total > 0 ? round($n / $total * 100, 1) : 0.0,
        ];
    }
    $other = $total - $known;
    if ($other > 0) {
        $segments[] = ['key' => 'other', 'label' => 'Other', 'count' => $other, 'pct' => round($other / $total * 100, 1)];
    }

    return ['total' => $total, 'segments' => $segments, 'period' => $period, 'label' => dash_period_label($period, $today)];
}

function render_distribution(array $dist): string
{
    ob_start();
    if ($dist['total'] === 0) {
        ?><p class="empty">No appointments in this period.</p><?php
    } else {
        ?>
        <div class="seg-bar" role="img" aria-label="Appointment status distribution">
            <?php foreach ($dist['segments'] as $s): if ($s['count'] < 1) continue; ?>
                <span class="seg seg-<?= e($s['key']) ?>" style="width: <?= e((string)$s['pct']) ?>%" title="<?= e($s['label'] . ': ' . $s['count'] . ' (' . $s['pct'] . '%)') ?>"></span>
            <?php endforeach; ?>
        </div>
        <ul class="seg-legend">
            <?php foreach ($dist['segments'] as $s): ?>
                <li>
                    <span class="swatch seg-<?= e($s['key']) ?>"></span>
                    <span class="seg-label"><?= e($s['label']) ?></span>
                    <span class="seg-count"><?= (int)$s['count'] ?></span>
                    <span class="seg-pct"><?= e(number_format((float)$s['pct'], 1)) ?>%</span>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php
    }
    return (string)ob_get_clean();
}

function get_rooms(PDO $pdo): array
{
    return $pdo->query('SELECT id, room_name, room_type, room_status FROM rooms ORDER BY id ASC')->fetchAll();
}

function get_announcements(PDO $pdo): array
{
    return $pdo->query(
        "SELECT id, title, description, priority
         FROM operational_announcements
         ORDER BY CASE priority WHEN 'high' THEN 1 WHEN 'normal' THEN 2 WHEN 'low' THEN 3 ELSE 4 END, id ASC
         LIMIT 6"
    )->fetchAll();
}

function get_notifications(PDO $pdo, int $adminId): array
{
    $stmt = $pdo->prepare('SELECT id, title, message, created_at FROM notifications WHERE admin_id IS NULL OR admin_id = ? ORDER BY id DESC LIMIT 8');
    $stmt->execute([$adminId]);
    return $stmt->fetchAll();
}

function get_booking_options(PDO $pdo): array
{
    return [
        'customers'  => $pdo->query('SELECT c.id, ' . CNAME_SQL_C . ' AS full_name FROM customers c ORDER BY ' . CNAME_SQL_C . ' ASC')->fetchAll(),
        'services'   => $pdo->query('SELECT id, service_name, duration, price FROM services ORDER BY service_name ASC')->fetchAll(),
        'therapists' => $pdo->query("SELECT id, full_name FROM therapists WHERE availability_status <> 'on_leave' ORDER BY full_name ASC")->fetchAll(),
        'rooms'      => $pdo->query("SELECT id, room_name, room_type FROM rooms WHERE room_status <> 'maintenance' ORDER BY room_name ASC")->fetchAll(),
    ];
}

function fetch_schedule(PDO $pdo, string $date, string $status, string $q, int $page, int $perPage = SCHEDULE_PER_PAGE): array
{
    if (function_exists('appt_expire_pending')) {
        appt_expire_pending($pdo);
    }
    $where  = 'a.appointment_date = ?';
    $params = [$date];
    if ($status !== 'all') {
        $where   .= ' AND a.appointment_status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        $like     = '%' . addcslashes($q, '\\%_') . '%';
        $where   .= ' AND (' . CNAME_SEARCH_C . ' LIKE ? OR s.service_name LIKE ? OR t.full_name LIKE ? OR r.room_name LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }

    $coll    = dash_collected_sql($pdo, 'py');
    $charges = dash_has_table($pdo, 'appointment_charges');
    $chJoin  = $charges
        ? "LEFT JOIN (SELECT appointment_id,
                             SUM(CASE WHEN charge_type = 'addon' THEN amount ELSE 0 END) AS addons,
                             SUM(CASE WHEN charge_type = 'discount' THEN amount ELSE 0 END) AS disc
                        FROM appointment_charges GROUP BY appointment_id) ch ON ch.appointment_id = a.id"
        : '';
    $chCols  = $charges ? ', COALESCE(ch.addons, 0) AS addons_amount, COALESCE(ch.disc, 0) AS discount_amount' : ', 0 AS addons_amount, 0 AS discount_amount';

    $from = ' FROM appointments a
        LEFT JOIN customers c  ON c.id = a.customer_id
        LEFT JOIN services s   ON s.id = a.service_id
        LEFT JOIN therapists t ON t.id = a.therapist_id
        LEFT JOIN rooms r      ON r.id = a.room_id
        LEFT JOIN (
            SELECT py.appointment_id, SUM(py.amount) AS paid_amount
            FROM payments py
            WHERE ' . $coll . '
            GROUP BY py.appointment_id
        ) p ON p.appointment_id = a.id
        ' . $chJoin . '
        WHERE ' . $where;

    $stmt = $pdo->prepare('SELECT COUNT(*)' . $from);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    $limit  = (int)$perPage;
    $offset = (int)(($page - 1) * $perPage);

    $stmt = $pdo->prepare(
        'SELECT a.id, a.start_time, a.end_time, a.appointment_status, a.payment_status, a.total_amount,
                COALESCE(' . CNAME_SQL_C . ", 'Guest unavailable') AS guest_name,
                COALESCE(s.service_name, 'Service unavailable') AS service_name, COALESCE(s.duration, 0) AS duration,
                COALESCE(t.full_name, 'Unassigned') AS therapist_name, COALESCE(r.room_name, 'Unassigned') AS room_name,
                COALESCE(p.paid_amount, 0) AS paid_amount" . $chCols
        . $from .
        ' ORDER BY a.start_time ASC, a.id ASC LIMIT ' . $limit . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

function schedule_summary(int $total, int $page, int $perPage, int $shown): string
{
    if ($total === 0 || $shown === 0) {
        return 'No scheduled treatments to show';
    }
    $from = ($page - 1) * $perPage + 1;
    $to   = $from + $shown - 1;
    return 'Showing ' . $from . '–' . $to . ' of ' . $total . ' scheduled treatment' . ($total === 1 ? '' : 's');
}

function render_schedule_rows(array $rows, bool $filtered): string
{
    if (!$rows) {
        $msg = $filtered ? 'No appointments match your filters.' : 'No appointments scheduled for today.';
        return '<tr class="empty-row"><td colspan="7">' . e($msg) . '</td></tr>';
    }

    $smap = dash_status_map();
    $pmap = dash_payment_map();

    ob_start();
    foreach ($rows as $r) {
        $st      = (string)$r['appointment_status'];
        $stLabel = $smap[$st] ?? ucwords(str_replace('_', ' ', $st));
        $stClass = isset($smap[$st]) ? 'st-' . $st : 'st-other';

        $ps      = (string)$r['payment_status'];
        $psLabel = $pmap[$ps] ?? ucwords(str_replace('_', ' ', $ps));
        $psClass = isset($pmap[$ps]) ? 'pay-' . $ps : 'pay-other';

        $paid   = (float)$r['paid_amount'];
        $net    = max(0.0, round((float)$r['total_amount'] + (float)($r['addons_amount'] ?? 0) - (float)($r['discount_amount'] ?? 0), 2));
        if ($ps === 'paid') {
            $amount = peso($paid > 0 ? $paid : $net) . ' received';
        } elseif ($ps === 'deposit') {
            $amount = peso($paid) . ' of ' . peso($net);
        } elseif ($ps === 'refunded') {
            $amount = 'Refunded';
        } else {
            $amount = 'Due ' . peso($net);
        }

        $start = date('g:i A', strtotime((string)$r['start_time']));
        $end   = date('g:i A', strtotime((string)$r['end_time']));
        $dur   = (int)$r['duration'];
        ?>
        <tr>
            <td data-label="Guest">
                <div class="guest-cell">
                    <span class="avatar"><?= e(name_initials((string)$r['guest_name'])) ?></span>
                    <span class="guest-name"><?= e((string)$r['guest_name']) ?></span>
                </div>
            </td>
            <td data-label="Treatment">
                <span class="cell-main"><?= e((string)$r['service_name']) ?></span>
                <?php if ($dur > 0): ?><span class="cell-sub"><?= e((string)$dur) ?> min</span><?php endif; ?>
            </td>
            <td data-label="Therapist"><?= e((string)$r['therapist_name']) ?></td>
            <td data-label="Time">
                <span class="cell-main"><?= e($start) ?></span>
                <span class="cell-sub">to <?= e($end) ?></span>
            </td>
            <td data-label="Suite"><?= e((string)$r['room_name']) ?></td>
            <td data-label="Status"><span class="badge <?= e($stClass) ?>"><?= e($stLabel) ?></span></td>
            <td data-label="Payment">
                <span class="badge <?= e($psClass) ?>"><?= e($psLabel) ?></span>
                <span class="cell-sub"><?= e($amount) ?></span>
            </td>
        </tr>
        <?php
    }
    return (string)ob_get_clean();
}
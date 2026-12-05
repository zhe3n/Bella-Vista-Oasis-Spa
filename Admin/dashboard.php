<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';
require_once __DIR__ . '/includes/dashboard-data.php';
require_once __DIR__ . '/assets/icons/icons.php';

$pdo       = db();
$today     = dash_today();
$yesterday = date('Y-m-d', strtotime($today . ' -1 day'));
$adminId   = (int)$_SESSION['admin_id'];
$loadError = null;

try {
    $stats         = get_dashboard_stats($pdo, $today, $yesterday);
    $trend         = get_week_trend($pdo, $today);
    $dist          = get_distribution($pdo, 'all', $today);
    $suites        = $stats['suites'];
    $announcements = get_announcements($pdo);
    $notifications = get_notifications($pdo, $adminId);
    $schedule      = fetch_schedule($pdo, $today, 'all', '', 1);
    $options       = get_booking_options($pdo);
} catch (Throwable $e) {
    error_log('[BVO dashboard] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    exit('Unable to load dashboard data: ' . e(get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'));
}

$greeting = dash_greeting();
$fullName = (string)($_SESSION['admin_name'] ?? 'Administrator');
$parts    = preg_split('/\s+/', trim($fullName));
$first    = $parts[0] !== '' ? $parts[0] : 'Administrator';

$t    = $stats['today'];
$view = dash_stat_view($stats, $today);

$statusLabels = dash_status_map();
$chartPayload = [
    'labels' => $trend['labels'],
    'full'   => $trend['full'],
    'values' => $trend['values'],
];

$extraStyles = [url('/assets/css/dashboard-refine.css') . '?v=' . (string)@filemtime(__DIR__ . '/assets/css/dashboard-refine.css')];
$pageTitle = 'Dashboard Overview';
$crumb     = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="welcome">
    <div class="welcome-text">
        <p class="status-pill"><span class="dot"></span> All Systems Operational</p>
        <h1><span id="liveGreeting"><?= e($greeting) ?></span>, <?= e($first) ?>.<br>Sanctuary is <em>operating smoothly.</em></h1>
        <p class="welcome-date" id="liveDate"><?= e(date('l, F j, Y')) ?></p>
        <p class="welcome-sum" id="liveSummary"><?= e($view['summary']) ?></p>
    </div>
    <div class="welcome-actions">
        <?php $hasQr = is_file(__DIR__ . '/qr-checkin.php'); ?>
        <a class="btn btn-soft" href="<?= e(url('/api/export-manifest.php')) ?>" download>
            <?= icon('download') ?><span>Download Manifest</span>
        </a>
        <a class="btn btn-soft <?= $hasQr ? '' : 'is-soon' ?>" href="<?= $hasQr ? e(url('/qr-checkin.php')) : '#' ?>" <?= $hasQr ? '' : 'data-soon="QR Check-in"' ?>>
            <?= icon('qr') ?><span>Scan Guest QR</span>
        </a>
        <button type="button" class="btn btn-primary" id="openBooking" aria-haspopup="dialog">
            <?= icon('plus') ?><span>Quick Booking</span>
        </button>
    </div>
</section>

<p class="live-error" id="liveError" role="status" hidden>Live refresh is paused. Retrying automatically.</p>

<section class="stats stats-6" aria-label="Key statistics">
    <article class="stat">
        <div class="stat-top"><span class="label-small">Total Appointments</span><span class="stat-ico"><?= icon('calendar') ?></span></div>
        <p class="stat-scope">Today · all statuses</p>
        <p class="stat-value" data-stat="all"><?= (int)$view['all']['value'] ?></p>
        <p class="stat-note <?= e($view['all']['cls']) ?>" data-stat-note="all"><?= e($view['all']['note']) ?></p>
    </article>
    <article class="stat">
        <div class="stat-top"><span class="label-small">Confirmed Bookings</span><span class="stat-ico"><?= icon('check') ?></span></div>
        <p class="stat-scope">Today</p>
        <p class="stat-value" data-stat="confirmed"><?= (int)$view['confirmed']['value'] ?></p>
        <p class="stat-note <?= e($view['confirmed']['cls']) ?>" data-stat-note="confirmed"><?= e($view['confirmed']['note']) ?></p>
    </article>
    <article class="stat">
        <div class="stat-top"><span class="label-small">Completed Sessions</span><span class="stat-ico"><?= icon('check-ring') ?></span></div>
        <p class="stat-scope">Today</p>
        <p class="stat-value" data-stat="completed"><?= (int)$view['completed']['value'] ?></p>
        <p class="stat-note <?= e($view['completed']['cls']) ?>" data-stat-note="completed"><?= e($view['completed']['note']) ?></p>
    </article>
    <article class="stat">
        <div class="stat-top"><span class="label-small">Pending Requests</span><span class="stat-ico"><?= icon('clock') ?></span></div>
        <p class="stat-scope">Today and upcoming</p>
        <p class="stat-value" data-stat="pending"><?= (int)$view['pending']['value'] ?></p>
        <p class="stat-note" data-stat-note="pending"><?= e($view['pending']['note']) ?></p>
    </article>
    <article class="stat">
        <div class="stat-top"><span class="label-small">Available Suites</span><span class="stat-ico"><?= icon('door') ?></span></div>
        <p class="stat-scope">Right now</p>
        <p class="stat-value" data-stat="suites"><?= (int)$view['suites']['value'] ?></p>
        <p class="stat-note" data-stat-note="suites"><?= e($view['suites']['note']) ?></p>
    </article>
    <article class="stat stat-revenue">
        <div class="stat-top"><span class="label-small">Total Revenue</span><span class="stat-ico"><?= icon('wallet') ?></span></div>
        <p class="stat-scope">All-time collected</p>
        <p class="stat-value stat-money" data-stat="revenue"><?= e($view['revenue']['value']) ?></p>
        <p class="stat-note" data-stat-note="revenue"><?= e($view['revenue']['note']) ?></p>
    </article>
</section>

<div class="grid-2">
    <div class="col">
        <section class="card" aria-labelledby="flowTitle">
            <header class="card-head">
                <div>
                    <p class="label-small">Last 7 Days</p>
                    <h2 id="flowTitle" class="card-title">Intake Telemetry &amp; Flow Rhythm</h2>
                    <p class="card-sub" id="flowRange">Daily appointment totals, <?= e($trend['range']) ?>.</p>
                </div>
                <div class="chip-total"><span id="flowTotal"><?= (int)$trend['total'] ?></span> total</div>
            </header>
            <div class="chart-box">
                <canvas id="flowChart" role="img" aria-label="Line chart of daily appointments for the last seven days" data-chart="<?= e((string)json_encode($chartPayload)) ?>"></canvas>
            </div>
            <dl class="mini-stats">
                <div><dt>Daily Average</dt><dd id="flowAvg"><?= e(number_format((float)$trend['average'], 1)) ?></dd></div>
                <div><dt>Peak Day</dt><dd id="flowPeak"><?= e($trend['peak']) ?><?= $trend['peak_n'] > 0 ? ' · ' . (int)$trend['peak_n'] : '' ?></dd></div>
                <div><dt>Total Members</dt><dd id="flowMembers"><?= (int)$stats['members'] ?> active</dd></div>
            </dl>
        </section>

        <section class="card" aria-labelledby="distTitle" id="distCard">
            <header class="card-head">
                <div>
                    <p class="label-small" id="distLabel"><?= e($dist['label']) ?></p>
                    <h2 id="distTitle" class="card-title">Sanctuary Appointment Distribution</h2>
                </div>
                <div class="chip-total"><span id="distTotal"><?= (int)$dist['total'] ?></span> total</div>
            </header>
            <div class="seg-switch period-switch" id="distPeriods" role="group" aria-label="Reporting period">
                <?php foreach (dash_periods() as $pk => $pl): ?>
                    <button type="button" class="seg-btn <?= $pk === 'all' ? 'is-active' : '' ?>" data-period="<?= e($pk) ?>"><?= e($pl) ?></button>
                <?php endforeach; ?>
            </div>
            <div id="distBody" aria-live="polite"><?= render_distribution($dist) ?></div>
        </section>
    </div>

    <div class="col">
        <section class="card" aria-labelledby="suiteTitle">
            <header class="card-head">
                <div>
                    <p class="label-small">Live Availability</p>
                    <h2 id="suiteTitle" class="card-title">Sanctuary Suite Status</h2>
                </div>
                <div class="chip-total"><span id="suiteAvail"><?= (int)$suites['available'] ?></span> / <span id="suiteTotal"><?= (int)$suites['total'] ?></span> available</div>
            </header>
            <div class="suite-tools">
                <label class="suite-field"><span>Date</span><input type="date" id="suiteDate" value="<?= e($today) ?>"></label>
                <label class="suite-field"><span>Time</span><input type="time" id="suiteTime" value="<?= e(date('H:i')) ?>"></label>
                <button type="button" class="btn btn-outline btn-sm" id="suiteNow">Now</button>
            </div>
            <p class="suite-at" id="suiteAt">Status at <?= e(dash_clock_label($suites['minutes'])) ?> · <?= e(date('M j, Y', strtotime($suites['date']))) ?> · <?= (int)$suites['gap'] ?>-minute cleaning gap included</p>
            <div id="suiteBody" aria-live="polite"><?= render_suites($suites) ?></div>
            <div class="banner" role="img" aria-label="Bella Vista Oasis spa banner">
                <span class="banner-text">Bella Vista Oasis</span>
            </div>
        </section>
    </div>
</div>

    <section class="card card-soft std-wide" aria-labelledby="stdTitle">
        <header class="card-head card-head-icon">
            <span class="stat-ico"><?= icon('leaf') ?></span>
            <div>
                <p class="label-small">Operational Standards</p>
                <h2 id="stdTitle" class="card-title">Sanctuary Operational Standard</h2>
            </div>
        </header>
        <?php if (!$announcements): ?>
            <p class="empty">No announcements have been posted.</p>
        <?php else: ?>
            <ul class="std-list">
                <?php foreach ($announcements as $a):
                    $pr = strtolower((string)$a['priority']);
                    $prKnown = ['high' => 'High', 'normal' => 'Normal', 'low' => 'Low'];
                    $prCls = isset($prKnown[$pr]) ? 'pr-' . $pr : 'pr-normal';
                    $prLbl = $prKnown[$pr] ?? ucfirst($pr);
                    ?>
                    <li>
                        <div class="std-head">
                            <p class="std-title"><?= e((string)$a['title']) ?></p>
                            <span class="badge <?= e($prCls) ?>"><?= e($prLbl) ?></span>
                        </div>
                        <p class="std-desc"><?= e((string)$a['description']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

<section class="card card-wide" id="manifest" aria-labelledby="manifestTitle"
         data-page="<?= (int)$schedule['page'] ?>" data-pages="<?= (int)$schedule['pages'] ?>" data-total="<?= (int)$schedule['total'] ?>">
    <header class="card-head manifest-head">
        <div>
            <p class="label-small" id="manifestDate"><?= e(date('l, F j, Y')) ?></p>
            <h2 id="manifestTitle" class="card-title">Today's Schedule &amp; Guest Manifest</h2>
            <p class="card-sub" id="manifestSub"><?= e($view['manifest_sub']) ?></p>
        </div>
        <div class="manifest-tools">
            <label class="search search-inline">
                <?= icon('search') ?>
                <input type="search" id="scheduleSearch" placeholder="Search guest, treatment or suite" maxlength="100" autocomplete="off" aria-label="Search the schedule">
            </label>
            <?php $hasAppts = is_file(__DIR__ . '/appointments.php'); ?>
            <a class="btn btn-outline btn-sm <?= $hasAppts ? '' : 'is-soon' ?>" href="<?= $hasAppts ? e(url('/appointments.php')) : '#' ?>" <?= $hasAppts ? '' : 'data-soon="Appointment Management"' ?>>
                <span>View All</span><?= icon('arrow') ?>
            </a>
        </div>
    </header>

    <div class="filters" id="statusFilters" role="group" aria-label="Filter by status">
        <button type="button" class="filter is-active" data-status="all">All <span data-count="all"><?= (int)$t['all'] ?></span></button>
        <?php foreach ($statusLabels as $key => $label): ?>
            <button type="button" class="filter" data-status="<?= e($key) ?>"><?= e($label) ?> <span data-count="<?= e($key) ?>"><?= (int)($t[$key] ?? 0) ?></span></button>
        <?php endforeach; ?>
    </div>

    <div class="table-wrap" id="tableWrap">
        <table class="manifest">
            <thead>
                <tr>
                    <th scope="col">Guest Name</th>
                    <th scope="col">Treatment / Service</th>
                    <th scope="col">Assigned Therapist</th>
                    <th scope="col">Time</th>
                    <th scope="col">Suite / Room</th>
                    <th scope="col">Status</th>
                    <th scope="col">Payment</th>
                </tr>
            </thead>
            <tbody id="scheduleBody"><?= render_schedule_rows($schedule['rows'], false) ?></tbody>
        </table>
        <div class="loading" id="scheduleLoading" hidden><span class="spinner"></span></div>
    </div>

    <footer class="table-foot">
        <p id="scheduleSummary"><?= e(schedule_summary($schedule['total'], $schedule['page'], $schedule['per_page'], count($schedule['rows']))) ?></p>
        <nav class="pager" id="schedulePager" aria-label="Schedule pagination"></nav>
    </footer>
</section>

<div class="modal" id="bookingModal" role="dialog" aria-modal="true" aria-labelledby="bookingTitle" hidden>
    <div class="modal-card">
        <header class="modal-head">
            <div>
                <p class="label-small">Reservation Desk</p>
                <h2 id="bookingTitle" class="card-title">Quick Booking</h2>
            </div>
            <button type="button" class="icon-btn" id="closeBooking" aria-label="Close"><?= icon('close') ?></button>
        </header>
        <form id="bookingForm" novalidate>
            <?= csrf_field() ?>
            <div class="form-error" id="bookingError" role="alert" hidden></div>
            <div class="form-grid">
                <div class="field field-full">
                    <label for="bk_customer">Guest</label>
                    <select id="bk_customer" name="customer_id" required>
                        <option value="">Select a guest</option>
                        <?php foreach ($options['customers'] as $o): ?>
                            <option value="<?= (int)$o['id'] ?>"><?= e((string)$o['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field field-full">
                    <label for="bk_health">Medical conditions</label>
                    <textarea id="bk_health" name="health_conditions" rows="2" maxlength="500" required placeholder="Type None if the guest has no medical conditions"></textarea>
                </div>
                <div class="field">
                    <label for="bk_injuries">Injuries</label>
                    <textarea id="bk_injuries" name="health_injuries" rows="2" maxlength="500" required placeholder="Type None if no injuries"></textarea>
                </div>
                <div class="field">
                    <label for="bk_preg">Pregnant?</label>
                    <select id="bk_preg" name="is_pregnant" required>
                        <option value="">Select</option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
                <div class="field field-full">
                    <label for="bk_service">Treatment / Service</label>
                    <select id="bk_service" name="service_id" required>
                        <option value="">Select a treatment</option>
                        <?php foreach ($options['services'] as $o): ?>
                            <option value="<?= (int)$o['id'] ?>"><?= e($o['service_name'] . ' · ' . (int)$o['duration'] . ' min · ' . peso($o['price'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="bk_therapist">Therapist</label>
                    <select id="bk_therapist" name="therapist_id">
                        <option value="0">Assign later</option>
                        <?php foreach ($options['therapists'] as $o): ?>
                            <option value="<?= (int)$o['id'] ?>"><?= e((string)$o['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="bk_room">Suite / Room</label>
                    <select id="bk_room" name="room_id" required>
                        <option value="">Select a suite</option>
                        <?php foreach ($options['rooms'] as $o): ?>
                            <option value="<?= (int)$o['id'] ?>"><?= e($o['room_name'] . ' · ' . $o['room_type']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="bk_guests">Guests</label>
                    <select id="bk_guests" name="guest_count">
                        <option value="">Service default</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                        <option value="6">6</option>
                    </select>
                </div>
                <div class="field">
                    <label for="bk_date">Date</label>
                    <input type="date" id="bk_date" name="appointment_date" min="<?= e($today) ?>" value="<?= e($today) ?>" required>
                </div>
                <div class="field">
                    <label for="bk_time">Start Time</label>
                    <select id="bk_time" name="start_time" required><option value="">Select a service and date first</option></select>
                </div>
            </div>
            <footer class="modal-foot">
                <button type="button" class="btn btn-outline" id="cancelBooking">Cancel</button>
                <button type="submit" class="btn btn-primary" id="bookingSubmit"><span>Create Booking</span></button>
            </footer>
        </form>
    </div>
</div>
<?php
$footerScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js'];
require __DIR__ . '/includes/footer.php';
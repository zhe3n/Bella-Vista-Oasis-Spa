<?php
require_once __DIR__ . '/includes/customer-session.php';

$pdo = db();
$loggedIn = cu_logged_in();
$firstName = $loggedIn
    ? explode(' ', trim((string)($_SESSION['customer_name'] ?? '')))[0]
    : '';

$services = [];
$facilities = [];
$tiers = [];

/*
|--------------------------------------------------------------------------
| SERVICES & RATES
|--------------------------------------------------------------------------
| Reads every treatment from the database; ranked by bookings.
| Cancelled and no-show appointments are excluded.
*/
try {
    $serviceStmt = $pdo->query("
        SELECT
            s.id,
            s.service_name,
            s.room_code,
            s.description,
            s.duration,
            s.price,
            s.base_capacity,
            s.max_capacity,
            COUNT(a.id) AS bookings
        FROM services s
        LEFT JOIN appointments a
            ON a.service_id = s.id
            AND a.appointment_status NOT IN ('cancelled', 'no_show')
        GROUP BY
            s.id,
            s.service_name,
            s.room_code,
            s.description,
            s.duration,
            s.price,
            s.base_capacity,
            s.max_capacity
        ORDER BY bookings DESC, s.id ASC
        LIMIT 6
    ");

    $services = $serviceStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $ex) {
    error_log('Landing-page services query failed: ' . $ex->getMessage());
    $services = [];
}

$hasServices = !empty($services);

/*
|--------------------------------------------------------------------------
| SPA FACILITIES
|--------------------------------------------------------------------------
*/
// "Our Spaces" shows at most this many space types (the gallery grid is built for 6: 2 large + 4 small).
const LANDING_SPACES_LIMIT = 6;

try {
    $facilityStmt = $pdo->query("
        SELECT
            room_type,
            COUNT(*) AS total,
            MIN(description) AS description
        FROM rooms
        WHERE room_type IS NOT NULL
        GROUP BY room_type
        ORDER BY MIN(id)
        LIMIT " . LANDING_SPACES_LIMIT . "
    ");

    $facilities = array_slice($facilityStmt->fetchAll(PDO::FETCH_ASSOC), 0, LANDING_SPACES_LIMIT);

} catch (Throwable $ex) {
    error_log('Landing-page facilities query failed: ' . $ex->getMessage());
    $facilities = [];
}

/*
|--------------------------------------------------------------------------
| MEMBERSHIP TIERS
|--------------------------------------------------------------------------
*/
try {
    $tierStmt = $pdo->query("
        SELECT
            tier_name,
            discount_percentage,
            points_multiplier
        FROM membership_tiers
        WHERE status = 'active'
        ORDER BY sort_order, id
    ");

    $tiers = $tierStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $ex) {
    error_log('Landing-page membership query failed: ' . $ex->getMessage());
    $tiers = [];
}

/*
|--------------------------------------------------------------------------
| GENERAL SETTINGS
|--------------------------------------------------------------------------
*/
$phone = cu_setting('contact_phone');
$hoursText = cu_hours_text();
$hoursRows = cu_hours_rows();
$hoursToday = cu_hours_today();
$gap = (int)cu_setting('cleaning_gap_minutes', '30');

$extraFee = (float)cu_setting('extra_person_fee', '0');
$address = array_filter([cu_setting('address_line1'), cu_setting('address_line2'), cu_setting('address_line3')]);
$mail = cu_setting('contact_email');

/** Resolve an image that really exists: customer assets first, then the shared admin images, else the hero photo. */
function lp_img(string ...$files): string
{
    foreach ($files as $f) {
        if (is_file(__DIR__ . '/assets/images/' . $f)) return cu_url('/assets/images/' . $f);
        if (is_file(__DIR__ . '/../admin/assets/images/' . $f)) return BASE_URL . '/admin/assets/images/' . $f;
    }
    return cu_url('/assets/images/hero-spa.jpg');
}

/** Fallback photo for a service when no room image was uploaded in Admin. */
function lp_service_fallback(string $code, string $name): string
{
    $n = strtolower($name . ' ' . $code);
    if (preg_match('/couple|\bcs\b|\bcr\b/', $n)) return lp_img('treatment-couples-suite.jpg', 'private-couples-suites.jpg');
    if (preg_match('/family|barkada|group|\bfl\b|\bfr\b/', $n)) return lp_img('treatment-family-lounge.jpg', 'spa-background.jpg');
    if (preg_match('/aroma|oil|stone|scrub/', $n)) return lp_img('organic-ritual-oils.jpg', 'single-dual-chambers.jpg');
    return lp_img('treatment-single-room.jpg', 'single-dual-chambers.jpg');
}


$roomImages = room_images_by_code($pdo);

$typeImages = [];

try {
    $imageStmt = $pdo->query("
        SELECT
            r.room_type,
            d.image_path
        FROM rooms r
        JOIN room_details d ON d.room_id = r.id
        WHERE d.image_path IS NOT NULL
          AND d.image_path <> ''
          AND r.room_type IS NOT NULL
        ORDER BY r.id
    ");

    foreach ($imageStmt->fetchAll(PDO::FETCH_ASSOC) as $ti) {
        if (
            !isset($typeImages[$ti['room_type']]) &&
            is_file(ROOM_UPLOAD_DIR . '/' . basename((string)$ti['image_path']))
        ) {
            $typeImages[$ti['room_type']] = (string)$ti['image_path'];
        }
    }

} catch (Throwable $ex) {
    error_log('Landing-page room images failed: ' . $ex->getMessage());
}

function facility_image(string $type): string
{
    $t = strtolower($type);
    if (str_contains($t, 'couple')) return lp_img('facility-couples-suites.jpg', 'private-couples-suites.jpg');
    if (str_contains($t, 'barkada') || str_contains($t, 'family') || str_contains($t, 'lounge')) return lp_img('facility-family-lounge.jpg', 'spa-background.jpg');
    return lp_img('facility-single-rooms.jpg', 'single-dual-chambers.jpg');
}

function lp_icon(string $name): string
{
    $paths = [
        'leaf' => '<path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14Z"/><path d="M5 19 13 11"/>',
        'door' => '<rect x="5" y="3" width="14" height="18" rx="2"/><circle cx="15" cy="12" r="1"/>',
        'hand' => '<path d="M8 13V6a1.5 1.5 0 0 1 3 0v5m0-6a1.5 1.5 0 0 1 3 0v6m0-4a1.5 1.5 0 0 1 3 0v7a6 6 0 0 1-6 6h-1a6 6 0 0 1-5-3l-2-3a1.500 1.500 0 0 1 2.500-1.500L8 14"/>',
        'shield' => '<path d="M12 3 5 6v6c0 4.500 3 7.500 7 9 4-1.500 7-4.500 7-9V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'star' => '<path d="m12 3 2.700 5.500 6 .9-4.400 4.200 1 6-5.300-2.800L6.700 19.600l1-6L3.300 9.400l6-.9L12 3Z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'lotus' => '<path d="M12 20c-4 0-7-3-7-7 3 0 5.500 1 7 3 1.500-2 4-3 7-3 0 4-3 7-7 7Z"/><path d="M12 16c-2-2-2.500-6 0-10 2.500 4 2 8 0 10Z"/>',
        'pin' => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.500"/>',
        'quote' => '<path d="M7 17c-2 0-3-1.500-3-4 0-3 2-5.500 5-6v2c-1.500.5-2.500 1.500-2.500 3H9v5H7Zm9 0c-2 0-3-1.500-3-4 0-3 2-5.500 5-6v2c-1.500.5-2.500 1.500-2.500 3H18v5h-2Z"/>',
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    ];

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
        ($paths[$name] ?? '') .
        '</svg>';
}

$pageTitle = 'Discover Your Moment of Serenity';
$activeNav = 'home';
$landingNav = true;
$pageStyles = ['landing-home.css'];
$pageScripts = ['landing-home.js'];

require __DIR__ . '/includes/header.php';
?>

<main class="lh">

    <?php if ($flash): ?>
        <div class="lh-wrap lh-flash">
            <div class="cu-alert cu-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        </div>
    <?php endif; ?>

    <!-- HERO -->
    <section class="lh-hero" id="home" style="--hero-img: url('<?= e(cu_url('/assets/images/hero-spa.jpg')) ?>')">
        <div class="lh-wrap lh-hero-in">
            <div class="lh-hero-copy" data-reveal>
                <?php if ($loggedIn && $firstName !== ''): ?>
                    <p class="lh-welcome">Welcome back, <?= e($firstName) ?> &middot;
                        <a href="<?= e(cu_url('/dashboard.php')) ?>">Open My Sanctuary</a></p>
                <?php endif; ?>

                <p class="lh-eyebrow">Bella Vista Oasis Spa &amp; Sanctuary</p>
                <h1 class="serif">Discover Your Moment of <span class="grad-text">Serenity</span></h1>
                <p class="lh-lead">A private wellness sanctuary where restorative massage, quiet suites and attentive care come together, so you can slow down and feel renewed.</p>

                <div class="lh-actions">
                    <a class="lh-btn lh-btn-pink lh-btn-lg" href="<?= e(cu_url('/book-appointment.php')) ?>">Book Appointment</a>
                    <a class="lh-btn lh-btn-glass lh-btn-lg" href="#services" data-scroll>Explore Services &amp; Rates</a>
                </div>

                <ul class="lh-trust">
                    <li><?= lp_icon('leaf') ?>Premium treatments</li>
                    <li><?= lp_icon('hand') ?>Expert therapists</li>
                    <li><?= lp_icon('door') ?>Private suites</li>
                    <?php if ($hoursToday !== ''): ?>
                        <li><?= lp_icon('clock') ?><?= $hoursToday === 'Closed today' ? 'Closed today' : 'Open today &middot; ' . e($hoursToday) ?></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <a class="lh-scrollcue" href="#about" data-scroll aria-label="Scroll to About Us"><span></span></a>
    </section>

    <!-- ABOUT -->
    <section class="lh-section lh-about" id="about">
        <div class="lh-wrap lh-split">
            <div class="lh-collage" data-reveal>
                <img class="c1" src="<?= e(cu_url('/assets/images/wellness-collage-1.png')) ?>" alt="Guest relaxing during a facial massage" loading="lazy">
                <img class="c2" src="<?= e(cu_url('/assets/images/wellness-collage-2.png')) ?>" alt="Candles, frangipani and herbal compress" loading="lazy">
                <div class="c3"><span class="i purple"><?= lp_icon('lotus') ?></span><p>Slow down. Breathe in. Let the sanctuary do the rest.</p></div>
            </div>

            <div class="lh-about-copy" data-reveal>
                <p class="lh-eyebrow pink">About Us</p>
                <h2 class="serif">A Sanctuary Made for Rest and Renewal</h2>
                <p class="lh-lead">Bella Vista Oasis Wellness Spa is a private retreat dedicated to relaxation, comfort and well-being. Every visit is paced around you: a private room, an unhurried session and a team that pays attention to how you feel.</p>

                <ul class="lh-benefits">
                    <li><span class="i purple"><?= lp_icon('lotus') ?></span><div><strong>Relaxation</strong><span>Restorative treatments that melt away tension.</span></div></li>
                    <li><span class="i pink"><?= lp_icon('star') ?></span><div><strong>Comfort</strong><span>Calm, beautifully prepared rooms for every session.</span></div></li>
                    <li><span class="i purple"><?= lp_icon('door') ?></span><div><strong>Privacy</strong><span>Your own treatment room, from single to group suites.</span></div></li>
                    <li><span class="i pink"><?= lp_icon('shield') ?></span><div><strong>Wellness</strong><span><?= $gap > 0 ? e((string)$gap) . '-minute cleaning gap between sessions.' : 'Rooms prepared between every session.' ?></span></div></li>
                </ul>
            </div>
        </div>
    </section>

    <!-- SERVICES & RATES -->
    <section class="lh-section lh-services" id="services">
        <div class="lh-wrap">
            <header class="lh-head" data-reveal>
                <p class="lh-eyebrow pink">Services &amp; Rates</p>
                <h2 class="serif">Treatments Crafted for You</h2>
                <p>Choose a private room and a treatment that fits how you want to feel. Rates are shown per session.</p>
            </header>

            <?php if ($hasServices): ?>
                <div class="lh-cards">
                    <?php foreach ($services as $i => $s):
                        $imgUrl = isset($roomImages[$s['room_code']])
                            ? (string)room_image_url($roomImages[$s['room_code']])
                            : lp_service_fallback((string)$s['room_code'], (string)$s['service_name']);
                        $multi = (int)$s['max_capacity'] > (int)$s['base_capacity'];
                    ?>
                        <article class="lh-card" data-reveal>
                            <div class="lh-card-img">
                                <img src="<?= e($imgUrl) ?>" alt="<?= e($s['service_name']) ?>" loading="lazy">
                                <?php if ($i === 0 && (int)$s['bookings'] > 0): ?><span class="lh-rank">Most Booked</span><?php endif; ?>
                                <span class="lh-price-tag"><?= cu_peso((float)$s['price']) ?></span>
                            </div>
                            <div class="lh-card-body">
                                <h3 class="serif"><?= e($s['service_name']) ?></h3>
                                <p class="lh-card-desc"><?= e(cu_clean_desc($s['description'] ?? '')) ?></p>
                                <div class="lh-meta">
                                    <span><?= lp_icon('clock') ?><?= e(cu_duration_label((int)$s['duration'])) ?></span>
                                    <span><?= lp_icon('door') ?><?= (int)$s['base_capacity'] === (int)$s['max_capacity']
                                        ? (int)$s['base_capacity'] . ' guest' . ((int)$s['base_capacity'] > 1 ? 's' : '')
                                        : (int)$s['base_capacity'] . '&ndash;' . (int)$s['max_capacity'] . ' guests' ?></span>
                                </div>
                                <?php if ($multi && (int)$s['base_capacity'] >= 3 && $extraFee > 0): ?>
                                    <p class="lh-note">Additional guest fee: <?= cu_peso($extraFee) ?> per guest beyond <?= (int)$s['base_capacity'] ?>.</p>
                                <?php endif; ?>
                                <a class="lh-btn lh-btn-purple lh-btn-block" href="<?= e(cu_url('/book-appointment.php?service_id=' . (int)$s['id'])) ?>">Book Now</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p class="lh-more"><a href="<?= e(cu_url('/services.php')) ?>">View the full treatment menu <?= lp_icon('arrow') ?></a></p>
            <?php else: ?>
                <p class="lh-empty">Our treatment menu is being updated. Please check back soon.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- WHY CHOOSE US -->
    <section class="lh-section lh-why" id="why">
        <div class="lh-wrap">
            <header class="lh-head" data-reveal>
                <p class="lh-eyebrow">Why Choose Us</p>
                <h2 class="serif">The Bella Vista Difference</h2>
            </header>
            <div class="lh-why-grid">
                <div data-reveal><span class="i purple"><?= lp_icon('lotus') ?></span><h3>Comfortable Spa Environment</h3><p>Calm, quiet spaces away from the everyday.</p></div>
                <div data-reveal><span class="i pink"><?= lp_icon('door') ?></span><h3>Private Treatment Rooms</h3><p>Rooms for singles, couples and groups.</p></div>
                <div data-reveal><span class="i purple"><?= lp_icon('hand') ?></span><h3>Professional Service</h3><p>Attentive, dedicated care in every session.</p></div>
                <div data-reveal><span class="i pink"><?= lp_icon('clock') ?></span><h3>Convenient Online Booking</h3><p>Reserve your room and time in a few steps.</p></div>
            </div>
        </div>
    </section>

    <!-- GALLERY -->
    <section class="lh-section" id="gallery">
        <div class="lh-wrap">
            <header class="lh-head" data-reveal>
                <p class="lh-eyebrow pink">Gallery</p>
                <h2 class="serif">Spa Facilities &amp; Sanctuary Spaces</h2>
                <p>Explore our carefully designed spaces for relaxation, comfort and complete rejuvenation.</p>
            </header>

            <?php
            $tiles = [];
            foreach ($facilities as $f) {
                $tiles[] = [
                    'img'  => isset($typeImages[$f['room_type']]) ? (string)room_image_url($typeImages[$f['room_type']]) : facility_image((string)$f['room_type']),
                    'tag'  => (int)$f['total'] . ((int)$f['total'] === 1 ? ' room' : ' rooms'),
                    'name' => (string)$f['room_type'],
                    'text' => (string)$f['description'],
                ];
            }
            $extras = [
                ['wellness-collage-1.png', 'Restorative Rituals', 'Unhurried sessions paced around you.'],
                ['wellness-collage-2.png', 'Aromas &amp; Botanicals', 'Candles, frangipani and herbal compress.'],
                ['organic-ritual-oils.jpg', 'Organic Ritual Oils', 'Soothing oils to deepen relaxation.'],
            ];
            foreach ($extras as $x) {
                if (count($tiles) >= LANDING_SPACES_LIMIT) break;
                $tiles[] = ['img' => lp_img($x[0]), 'tag' => '', 'name' => html_entity_decode($x[1]), 'text' => $x[2]];
            }
            ?>
            <?php if ($tiles): ?>
                <div class="lh-gallery">
                    <?php
                    // Keep every row full: 3 columns, widen tiles only when the count needs it.
                    $nt = count($tiles);
                    $wide = $nt % 3 === 2 ? [0] : ($nt % 3 === 1 && $nt > 1 ? [0, $nt - 1] : []);
                    foreach ($tiles as $i => $t): ?>
                        <figure class="lh-g<?= in_array($i, $wide, true) ? ' wide' : '' ?>" data-reveal>
                            <img src="<?= e($t['img']) ?>" alt="<?= e($t['name']) ?>" loading="lazy">
                            <figcaption>
                                <?php if ($t['tag'] !== ''): ?><span class="tag"><?= e($t['tag']) ?></span><?php endif; ?>
                                <h3 class="serif"><?= e($t['name']) ?></h3>
                                <p><?= e($t['text']) ?></p>
                            </figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- TESTIMONIALS -->
    <section class="lh-section lh-testimonials" id="reviews">
        <div class="lh-wrap">
            <header class="lh-head" data-reveal>
                <p class="lh-eyebrow pink">Guest Voices</p>
                <h2 class="serif">Praised for Our Sanctuary Experience</h2>
                <p class="lh-demo-note">Sample content for layout purposes. Approved guest reviews will appear here once a reviews feature is added.</p>
            </header>
            <div class="lh-quotes">
                <?php
                $demo = [
                    ['The room was quiet and beautifully prepared. I left feeling completely refreshed.', 'Sample Guest A'],
                    ['Warm, attentive service from the moment I arrived. A truly calming visit.', 'Sample Guest B'],
                    ['A perfect way to slow down after a long week. I would happily return.', 'Sample Guest C'],
                ];
                foreach ($demo as $i => [$text, $who]): ?>
                    <blockquote class="lh-quote" data-reveal>
                        <span class="i <?= $i % 2 ? 'pink' : 'purple' ?>"><?= lp_icon('quote') ?></span>
                        <div class="stars" aria-label="5 out of 5 stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                        <p><?= e($text) ?></p>
                        <footer><strong><?= e($who) ?></strong><em>Demo content</em></footer>
                    </blockquote>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- MEMBERSHIP & RESERVATION -->
    <section class="lh-section lh-promos">
        <div class="lh-wrap lh-promo-grid">
            <article class="lh-promo lh-promo-purple" id="membership" data-reveal>
                <p class="lh-eyebrow gold">Membership &amp; Rewards</p>
                <h2 class="serif">Experience More with Sanctuary Membership</h2>
                <p>Enjoy exclusive wellness privileges, loyalty points and personalized experiences with every visit.</p>
                <?php if ($tiers): ?>
                    <ul class="lh-tiers">
                        <?php foreach ($tiers as $t): ?>
                            <li>
                                <strong><?= e($t['tier_name']) ?></strong>
                                <span><?= rtrim(rtrim(number_format((float)$t['discount_percentage'], 2), '0'), '.') ?>% off &middot; <?= rtrim(rtrim(number_format((float)$t['points_multiplier'], 2), '0'), '.') ?>x points</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a class="lh-btn lh-btn-white" href="<?= e($loggedIn ? cu_url('/loyalty-rewards.php') : cu_url('/register.php')) ?>"><?= $loggedIn ? 'View My Rewards' : 'Join Now' ?></a>
            </article>

            <article class="lh-promo lh-promo-blush" id="reserve" data-reveal>
                <p class="lh-eyebrow pink">Reservations</p>
                <h2 class="serif">Reserve Your Visit</h2>
                <p>Reserve your preferred treatment and discover your next moment of relaxation.</p>
                <?php if ($hoursRows): ?>
                    <div class="lh-hours" aria-label="Opening hours">
                        <p class="lh-hours-title"><span class="i pink"><?= lp_icon('clock') ?></span> Opening hours</p>
                        <dl><?php foreach ($hoursRows as $hr): ?><div><dt><?= e($hr['days']) ?></dt><dd><?= e($hr['hours']) ?></dd></div><?php endforeach; ?></dl>
                    </div>
                <?php endif; ?>
                <a class="lh-btn lh-btn-pink" href="<?= e(cu_url('/book-appointment.php')) ?>">Book an Appointment</a>
            </article>
        </div>
    </section>

    <!-- FINAL CTA -->
    <section class="lh-final">
        <div class="lh-wrap" data-reveal>
            <span class="i pink big"><?= lp_icon('lotus') ?></span>
            <h2 class="serif">Your Sanctuary Awaits</h2>
            <p>Take a moment for yourself. Discover the restorative experience waiting at Bella Vista Oasis.</p>
            <div class="lh-actions center">
                <a class="lh-btn lh-btn-pink lh-btn-lg" href="<?= e(cu_url('/book-appointment.php')) ?>">Book Appointment</a>
                <a class="lh-btn lh-btn-glass lh-btn-lg" href="<?= e(cu_url('/services.php')) ?>">Explore Our Treatments</a>
            </div>
            <?php if ($phone !== ''): ?><p class="lh-final-contact">Questions? Call <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
        </div>
    </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>  
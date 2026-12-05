<?php
declare(strict_types=1);

require_once __DIR__ . '/customer-name.php';

/*
 * Online payment with admin verification: shared library.
 *
 * Extends the EXISTING `payments` table (see database/payment_verification_migration.sql).
 * A customer submits proof (amount, reference, method, screenshot); the row stays
 * 'pending_verification' and counts as NOTHING until an admin approves it
 * (payment-verification-admin.php). Every amount is computed on the server.
 */

const PV_METHODS     = ['GCash', 'Maya', 'Bank Transfer'];
const PV_TYPES       = ['downpayment' => 'Downpayment', 'full_payment' => 'Full Payment', 'balance' => 'Remaining Balance'];
const PV_STATUS      = ['pending_verification' => 'Pending Verification', 'approved' => 'Approved', 'rejected' => 'Rejected'];
const PV_QR_SLUGS    = ['GCash' => 'gcash', 'Maya' => 'maya', 'Bank Transfer' => 'bank'];
const PV_MAX_BYTES   = 5 * 1024 * 1024;
const PV_MAX_PIXELS  = 16000000;
const PV_MIMES       = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
const PV_QR_DIR      = __DIR__ . '/../assets/uploads/payment-qr';

function pv_ready(PDO $pdo): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        $ok = (bool)$pdo->query("SHOW COLUMNS FROM payments LIKE 'verification_status'")->fetch();
    } catch (Throwable $e) {
        $ok = false;
    }
    return $ok;
}

function pv_money(float $n): string
{
    return '₱' . number_format($n, 2);
}

function pv_code(int $id): string
{
    return 'BVO-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

function pv_config(PDO $pdo, string $key): string
{
    try {
        $st = $pdo->prepare('SELECT setting_value FROM spa_configuration WHERE setting_key = ?');
        $st->execute([$key]);
        return trim((string)$st->fetchColumn());
    } catch (Throwable $e) {
        return '';
    }
}

/** Downpayment percentage set by the admin in Settings. null = not configured, so the option is hidden. */
function pv_deposit_percent(PDO $pdo): ?float
{
    $v = pv_config($pdo, 'advance_deposit_percent');
    if ($v === '' || !is_numeric($v)) {
        return null;
    }
    $n = (float)$v;
    return ($n >= 1 && $n <= 99) ? round($n, 2) : null;
}

/**
 * The only place amounts are decided. total comes from the appointment row, the
 * percentage from system settings. Nothing from the browser is used.
 */
function pv_amounts(float $total, string $type, ?float $pct, ?float $balance = null): ?array
{
    $total = round($total, 2);
    if ($total <= 0) {
        return null;
    }
    if ($type === 'full_payment') {
        return ['total' => $total, 'required' => $total, 'remaining' => 0.0, 'percent' => 100.0];
    }
    if ($type === 'balance') {
        $b = $balance === null ? 0.0 : round($balance, 2);
        return ($b > 0 && $b <= $total) ? ['total' => $total, 'required' => $b, 'remaining' => 0.0, 'percent' => null] : null;
    }
    if ($type === 'downpayment' && $pct !== null) {
        $req = round($total * $pct / 100, 2);
        if ($req <= 0 || $req >= $total) {
            return null;
        }
        return ['total' => $total, 'required' => $req, 'remaining' => round($total - $req, 2), 'percent' => $pct];
    }
    return null;
}

function pv_parse_amount(string $raw): ?float
{
    $s = str_replace([',', ' ', '₱'], '', trim($raw));
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $s)) {
        return null;
    }
    $n = round((float)$s, 2);
    return $n > 0 ? $n : null;
}

function pv_clean_ref(string $raw): ?string
{
    $s = trim((string)preg_replace('/\s+/', ' ', $raw));
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 \-_\/.]{4,39}$/', $s)) {
        return null;
    }
    return strlen((string)preg_replace('/[^A-Za-z0-9]/', '', $s)) >= 5 ? $s : null;
}

function pv_ref_key(string $ref): string
{
    return strtoupper((string)preg_replace('/[\s\-_\/.]+/', '', $ref));
}

function pv_new_ref(): string
{
    return 'TXN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

/* ---------------- payment channels shown to the customer ---------------- */

function pv_qr_url(string $method): ?string
{
    $slug = PV_QR_SLUGS[$method] ?? null;
    if ($slug === null) {
        return null;
    }
    foreach (['png' => 'png', 'jpg' => 'jpg', 'webp' => 'webp'] as $ext) {
        $path = PV_QR_DIR . '/' . $slug . '.' . $ext;
        if (is_file($path)) {
            return ADMIN_URL . '/assets/uploads/payment-qr/' . $slug . '.' . $ext . '?v=' . (string)filemtime($path);
        }
    }
    return null;
}

function pv_channels(PDO $pdo): array
{
    $c = static fn(string $k): string => pv_config($pdo, $k);
    return [
        'GCash' => [
            'label'   => 'GCash',
            'qr'      => pv_qr_url('GCash'),
            'details' => array_filter(['Account name' => $c('payment_gcash_name'), 'GCash number' => $c('payment_gcash_number')], 'strlen'),
        ],
        'Maya' => [
            'label'   => 'Maya',
            'qr'      => pv_qr_url('Maya'),
            'details' => array_filter(['Account name' => $c('payment_maya_name'), 'Maya number' => $c('payment_maya_number')], 'strlen'),
        ],
        'Bank Transfer' => [
            'label'   => 'Bank Transfer',
            'qr'      => pv_qr_url('Bank Transfer'),
            'details' => array_filter(['Bank' => $c('payment_bank_name'), 'Account name' => $c('payment_bank_account_name'), 'Account number' => $c('payment_bank_account_number')], 'strlen'),
        ],
    ];
}

/* ---------------- appointment payment state ---------------- */

function pv_appointment(PDO $pdo, int $apptId, int $customerId, bool $lock = false): ?array
{
    $st = $pdo->prepare(
        'SELECT a.id, a.customer_id, a.appointment_date, a.start_time, a.end_time, a.appointment_status, a.payment_status,
                a.total_amount, a.downpayment_amount, a.extra_person_fee, a.payment_choice, s.service_name, ' . CNAME_SQL_C . ' AS customer_name
           FROM appointments a
           JOIN services s ON s.id = a.service_id
           JOIN customers c ON c.id = a.customer_id
          WHERE a.id = ? AND a.customer_id = ?' . ($lock ? ' FOR UPDATE' : '')
    );
    $st->execute([$apptId, $customerId]);
    return $st->fetch() ?: null;
}

function pv_online_rows(PDO $pdo, int $apptId, bool $lock = false): array
{
    $st = $pdo->prepare('SELECT * FROM payments WHERE appointment_id = ? AND verification_status IS NOT NULL ORDER BY id ASC' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([$apptId]);
    return $st->fetchAll();
}

/** Voucher / manual discount charges on an appointment bill (appointment_charges, charge_type = 'discount'). */
function pv_discount_total(PDO $pdo, int $apptId): float
{
    try {
        $st = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM appointment_charges WHERE appointment_id = ? AND charge_type = 'discount'");
        $st->execute([$apptId]);
        return round((float)$st->fetchColumn(), 2);
    } catch (Throwable $e) {
        return 0.0;
    }
}

function pv_received(PDO $pdo, int $apptId): float
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE appointment_id = ? AND payment_status IN ('paid', 'deposit')");
    $st->execute([$apptId]);
    return round((float)$st->fetchColumn(), 2);
}

/**
 * state: open | spa | pending | rejected | partial | settled | closed
 *  open     can choose an option
 *  spa      customer chose to pay cash at the spa (still free to pay online instead)
 *  pending  proof submitted, waiting for the admin (nothing else can be submitted)
 *  rejected last proof was rejected, a NEW proof can be submitted (the old one is kept as history)
 *  partial  money is on file (approved downpayment / staff-recorded deposit); balance can be paid online or at the spa
 *  settled  fully paid
 *  closed   cancelled / started / refunded, no online payment possible
 * 'last_rejected' is true whenever the most recent submission was rejected.
 */
function pv_state(PDO $pdo, array $a): array
{
    $discount = pv_discount_total($pdo, (int)$a['id']);
    $total    = max(0.0, round((float)$a['total_amount'] - $discount, 2));
    $received = pv_received($pdo, (int)$a['id']);
    $rows     = pv_online_rows($pdo, (int)$a['id']);
    $last     = $rows ? end($rows) : null;
    $base     = [
        'received'      => $received,
        'discount'      => $discount,
        'net'           => $total,
        'balance'       => max(0.0, round($total - $received, 2)),
        'row'           => $last,
        'rows'          => $rows,
        'reason'        => '',
        'choice'        => (string)($a['payment_choice'] ?? ''),
        'last_rejected' => $last !== null && $last['verification_status'] === 'rejected',
    ];

    $apptSt = (string)$a['appointment_status'];
    $ps     = (string)$a['payment_status'];
    $starts = strtotime($a['appointment_date'] . ' ' . $a['start_time']);

    if ($ps === 'refunded' || in_array($apptSt, ['cancelled', 'no_show'], true)) {
        return ['state' => 'closed', 'reason' => 'This reservation is ' . str_replace('_', ' ', $apptSt) . ', so it can no longer accept a payment.', 'balance' => 0.0] + $base;
    }
    foreach ($rows as $r) {
        if ($r['verification_status'] === 'pending_verification') {
            return ['state' => 'pending', 'row' => $r] + $base;
        }
    }
    if ($ps === 'paid') {
        return ['state' => 'settled', 'balance' => 0.0] + $base;
    }
    if ($apptSt === 'completed' || ($starts !== false && $starts <= time())) {
        return ['state' => 'closed', 'reason' => 'This reservation has already started, so online payment is closed. Please settle at the front desk.'] + $base;
    }
    if ($ps === 'deposit' || $received > 0) {
        return ['state' => 'partial'] + $base;
    }
    if ($base['choice'] === 'pay_at_spa') {
        return ['state' => 'spa'] + $base;
    }
    if ($base['last_rejected']) {
        return ['state' => 'rejected'] + $base;
    }
    return ['state' => 'open'] + $base;
}

/* ---------------- screenshot storage ---------------- */

/*
 * Screenshots are NOT public. Preferred location: a private folder OUTSIDE the web root
 * (one level above htdocs, e.g. C:/xampp/bvo-private/payment-proofs). If that is not writable
 * the folder inside the project is used instead (Admin/storage/payment-proofs, deny-all .htaccess).
 * Set PAYMENT_PROOF_DIR in Admin/config/database.php to choose another location.
 * Either way files are random names, never linked directly, and only served through
 * pv_serve_proof() after an owner/admin check.
 */
function pv_proof_dirs(): array
{
    if (defined('PAYMENT_PROOF_DIR') && (string)PAYMENT_PROOF_DIR !== '') {
        return [rtrim((string)PAYMENT_PROOF_DIR, '/\\')];
    }
    return [dirname(__DIR__, 4) . '/bvo-private/payment-proofs', __DIR__ . '/../storage/payment-proofs'];
}

function pv_guard_dir(string $dir): void
{
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create payment proof folder.');
    }
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\nOptions -Indexes -ExecCGI\n");
    }
    $ix = $dir . '/index.html';
    if (!is_file($ix)) {
        @file_put_contents($ix, '');
    }
}

/** First writable proof folder (created on demand). */
function pv_store_dir(): string
{
    foreach (pv_proof_dirs() as $dir) {
        try {
            pv_guard_dir($dir);
            if (is_writable($dir)) {
                return $dir;
            }
        } catch (Throwable $e) {
            continue;
        }
    }
    throw new RuntimeException('No writable payment proof folder.');
}

/** Validates a $_FILES entry without trusting the client's name or MIME. Returns [mime, error]. */
function pv_check_upload(?array $file): array
{
    if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, 'Attach a screenshot of your successful transaction.'];
    }
    $err = (int)$file['error'];
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'The screenshot must be 5 MB or smaller.'];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return [null, 'The screenshot could not be uploaded. Please try again.'];
    }
    $tmp  = (string)$file['tmp_name'];
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || !is_file($tmp)) {
        return [null, 'The screenshot is empty. Please choose another file.'];
    }
    if ($size > PV_MAX_BYTES || filesize($tmp) > PV_MAX_BYTES) {
        return [null, 'The screenshot must be 5 MB or smaller.'];
    }
    $ext = strtolower((string)pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        return [null, 'Only JPG, JPEG or PNG screenshots are accepted.'];
    }
    $mime = '';
    if (function_exists('finfo_open')) {
        $fi   = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string)finfo_file($fi, $tmp);
        finfo_close($fi);
    }
    $info = @getimagesize($tmp);
    if (!is_array($info)) {
        return [null, 'That file is not a valid image.'];
    }
    $real = (string)($info['mime'] ?? '');
    if (!isset(PV_MIMES[$real]) || ($mime !== '' && $mime !== $real)) {
        return [null, 'Only JPG, JPEG or PNG screenshots are accepted.'];
    }
    if ((int)$info[0] < 1 || (int)$info[1] < 1 || (int)$info[0] * (int)$info[1] > PV_MAX_PIXELS) {
        return [null, 'That image is too large. Please upload a normal phone screenshot.'];
    }
    return [$real, null];
}

/** Saves a validated image under a random name. Re-encoding drops EXIF and any appended payload. */
function pv_store_file(string $tmp, string $mime): string
{
    $base = pv_store_dir();
    $sub  = date('Y') . '/' . date('m');
    $dir  = $base . '/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create payment proof folder.');
    }
    $ext  = PV_MIMES[$mime];
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    $saved = false;
    if (function_exists('imagecreatefromjpeg') && function_exists('imagecreatefrompng')) {
        $img = $mime === 'image/png' ? @imagecreatefrompng($tmp) : @imagecreatefromjpeg($tmp);
        if ($img !== false) {
            if ($mime === 'image/png') {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                $saved = imagepng($img, $dest, 6);
            } else {
                $saved = imagejpeg($img, $dest, 90);
            }
            imagedestroy($img);
        }
    }
    if (!$saved && !copy($tmp, $dest)) {
        throw new RuntimeException('Cannot store payment proof.');
    }
    @chmod($dest, 0644);
    return $sub . '/' . $name;
}

/** Resolves a stored relative path to a real file inside a proof folder (no traversal, no symlink escape). */
function pv_proof_file(?string $rel): ?string
{
    if ($rel === null || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{32}\.(jpg|png)$#', $rel)) {
        return null;
    }
    foreach (pv_proof_dirs() as $dir) {
        $base = realpath($dir);
        $real = realpath($dir . '/' . $rel);
        if ($base !== false && $real !== false && str_starts_with($real, $base . DIRECTORY_SEPARATOR) && is_file($real)) {
            return $real;
        }
    }
    return null;
}

function pv_serve_proof(?string $rel): never
{
    $file = pv_proof_file($rel);
    if ($file === null) {
        http_response_code(404);
        exit('Not found');
    }
    $mime = str_ends_with($file, '.png') ? 'image/png' : 'image/jpeg';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($file));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; sandbox");
    header('Cache-Control: private, no-store, max-age=0');
    header('Content-Disposition: inline; filename="payment-proof.' . ($mime === 'image/png' ? 'png' : 'jpg') . '"');
    readfile($file);
    exit;
}

/* ---------------- audit ---------------- */

function pv_audit(PDO $pdo, ?int $paymentId, ?int $apptId, string $action, float $amount, string $reason, ?int $adminId): void
{
    $pdo->prepare('INSERT INTO payment_audit (payment_id, appointment_id, action, amount, reason, admin_id) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$paymentId, $apptId, $action, $amount, mb_substr($reason, 0, 255), $adminId]);
}

/* ---------------- customer submission ---------------- */

const PV_MAX_REJECTED = 8;

/**
 * Every online submission is its own payments row, so nothing is ever overwritten:
 * a rejected proof stays as history and a resubmission is a NEW row (resubmission_of -> old row).
 * Returns ['ok' => bool, 'error' => string, 'id' => int, 'resubmitted' => bool, ...].
 */
function pv_submit(PDO $pdo, int $customerId, int $apptId, array $in, ?array $file): array
{
    $fail = static fn(string $m, array $extra = []): array => ['ok' => false, 'error' => $m] + $extra;

    if (!pv_ready($pdo)) {
        return $fail('Online payments are not available yet. Please contact the concierge.');
    }

    $type   = (string)($in['payment_type'] ?? '');
    $method = (string)($in['payment_method'] ?? '');
    if (!isset(PV_TYPES[$type])) {
        return $fail('Choose Downpayment, Full Payment or Pay at Spa.');
    }
    if (!in_array($method, PV_METHODS, true)) {
        return $fail('Choose GCash, Maya or Bank Transfer.');
    }
    $submitted = pv_parse_amount((string)($in['amount'] ?? ''));
    if ($submitted === null) {
        return $fail('Enter the amount you paid, for example 400.00.');
    }
    $ref = pv_clean_ref((string)($in['reference'] ?? ''));
    if ($ref === null) {
        return $fail('Enter the transaction reference number exactly as shown in your receipt (letters and numbers, 5 to 40 characters).');
    }
    [$mime, $upErr] = pv_check_upload($file);
    if ($upErr !== null) {
        return $fail($upErr);
    }
    $key = pv_ref_key($ref);

    $newPath = null;
    try {
        $pdo->beginTransaction();

        $a = pv_appointment($pdo, $apptId, $customerId, true);
        if (!$a) {
            $pdo->rollBack();
            return $fail('That reservation could not be found on your account.');
        }
        $s = pv_state($pdo, $a);
        if ($s['state'] === 'pending') {
            $pdo->rollBack();
            return $fail('You already submitted a payment proof for this reservation. It is waiting for verification.');
        }
        if (!in_array($s['state'], ['open', 'spa', 'rejected', 'partial'], true)) {
            $pdo->rollBack();
            return $fail(match ($s['state']) {
                'settled' => 'This reservation is already fully paid.',
                default   => ($s['reason'] !== '' ? $s['reason'] : 'This reservation cannot accept a payment.'),
            });
        }
        /* first payment: downpayment or full. Once money is on file only the remaining balance can be paid. */
        $allowed = $s['state'] === 'partial' ? ['balance'] : ['downpayment', 'full_payment'];
        if (!in_array($type, $allowed, true)) {
            $pdo->rollBack();
            return $fail($s['state'] === 'partial' ? 'A payment is already on file. Only the remaining balance can be paid now.' : 'Choose Downpayment or Full Payment.');
        }

        $rejectedCount = 0;
        foreach ($s['rows'] as $r) {
            if ($r['verification_status'] === 'rejected') {
                $rejectedCount++;
            }
        }
        if ($rejectedCount >= PV_MAX_REJECTED) {
            $pdo->rollBack();
            return $fail('Too many rejected submissions for this reservation. Please contact the concierge.');
        }

        $pct = pv_deposit_percent($pdo);
        if ($type === 'downpayment' && $pct === null) {
            $pdo->rollBack();
            return $fail('Downpayments are not available right now. Please choose Full Payment or contact the concierge.');
        }
        $amt = pv_amounts((float)$s['net'], $type, $pct, $s['balance']);
        if ($amt === null) {
            $pdo->rollBack();
            return $fail('That payment option is not available for this reservation.');
        }
        if (abs($submitted - $amt['required']) > 0.004) {
            $pdo->rollBack();
            return $fail('The amount must be exactly ' . pv_money($amt['required']) . ' for ' . (PV_TYPES[$type] === 'Remaining Balance' ? 'the remaining balance' : 'a ' . PV_TYPES[$type]) . '. If you sent a different amount, please contact the concierge.');
        }

        /* A rejected submission releases its reference (the old row keeps the text as history). */
        $dup = $pdo->prepare(
            "SELECT id FROM payments WHERE COALESCE(verification_status, '') <> 'rejected' AND (reference_key = ?
                OR UPPER(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(external_reference, ''), ' ', ''), '-', ''), '_', ''), '/', '')) = ?) LIMIT 1"
        );
        $dup->execute([$key, $key]);
        if ($dup->fetchColumn()) {
            $pdo->rollBack();
            return $fail('This transaction reference number has already been submitted. Check the number, or contact the concierge if you believe this is a mistake.');
        }

        $prevRejected = $s['last_rejected'] ? (int)$s['row']['id'] : null;
        $newPath = pv_store_file((string)$file['tmp_name'], (string)$mime);
        $now     = date('Y-m-d H:i:s');

        $pdo->prepare(
            "INSERT INTO payments (appointment_id, customer_id, amount, payment_method, payment_status, payment_date, transaction_reference, external_reference,
                    reference_key, transaction_type, payment_type, total_amount, expected_amount, screenshot_path, verification_status, submitted_at, resubmit_count, resubmission_of)
             VALUES (?, ?, ?, ?, 'pending_verification', NULL, ?, ?, ?, 'online_proof', ?, ?, ?, ?, 'pending_verification', ?, ?, ?)"
        )->execute([$apptId, $customerId, $submitted, $method, pv_new_ref(), $ref, $key, $type, $amt['total'], $amt['required'], $newPath, $now, $rejectedCount, $prevRejected]);
        $paymentId = (int)$pdo->lastInsertId();

        pv_audit($pdo, $paymentId, $apptId, $prevRejected ? 'resubmit' : 'submit', $submitted,
            ($prevRejected ? 'Customer resubmitted proof (replaces rejected payment #' . $prevRejected . ')' : 'Customer submitted payment proof') . ' · ' . PV_TYPES[$type] . ' via ' . $method . ' · ref ' . $ref, null);
        if ($type !== 'balance') {
            $pdo->prepare('UPDATE appointments SET payment_choice = ?, payment_choice_at = ? WHERE id = ?')->execute([$type, $now, $apptId]);
        }

        $pdo->prepare('INSERT INTO notifications (admin_id, title, message, created_at) VALUES (NULL, ?, ?, ?)')->execute([
            'Payment proof awaiting verification',
            $a['customer_name'] . ' submitted ' . strtolower(PV_TYPES[$type]) . ' of ' . pv_money($submitted) . ' via ' . $method . ' for ' . pv_code($apptId) . ' (ref ' . $ref . ').',
            $now,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($newPath !== null && ($f = pv_proof_file($newPath)) !== null) {
            @unlink($f);
        }
        if ($e instanceof PDOException && (string)$e->getCode() === '23000') {
            return $fail('This transaction reference number has already been submitted. Check the number, or contact the concierge if you believe this is a mistake.');
        }
        error_log('[BVO payment submit] ' . get_class($e) . ': ' . $e->getMessage());
        return $fail('We could not save your payment proof right now. Please try again.');
    }

    return [
        'ok'          => true,
        'id'          => $paymentId,
        'resubmitted' => $prevRejected !== null,
        'reference'   => $ref,
        'amount'      => $submitted,
        'method'      => $method,
        'type'        => $type,
    ];
}

/**
 * "Pay at Spa (Cash)": no screenshot, no reference, nothing is marked paid.
 * The choice is stored on the appointment (and logged); cash is recorded later by staff.
 */
function pv_choose_cash(PDO $pdo, int $customerId, int $apptId): array
{
    $fail = static fn(string $m): array => ['ok' => false, 'error' => $m];
    if (!pv_ready($pdo)) {
        return $fail('Online payments are not available yet. Please contact the concierge.');
    }
    try {
        $pdo->beginTransaction();
        $a = pv_appointment($pdo, $apptId, $customerId, true);
        if (!$a) {
            $pdo->rollBack();
            return $fail('That reservation could not be found on your account.');
        }
        $s = pv_state($pdo, $a);
        if ($s['state'] === 'spa') {
            $pdo->rollBack();
            return ['ok' => true, 'already' => true];
        }
        if (!in_array($s['state'], ['open', 'rejected'], true)) {
            $pdo->rollBack();
            return $fail(match ($s['state']) {
                'pending' => 'You already submitted a payment proof for this reservation. Wait for it to be verified first.',
                'partial' => 'A payment is already on file. Your remaining balance is settled at the spa.',
                'settled' => 'This reservation is already fully paid.',
                default   => ($s['reason'] !== '' ? $s['reason'] : 'This reservation cannot accept a payment option.'),
            });
        }
        $now = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE appointments SET payment_choice = 'pay_at_spa', payment_choice_at = ? WHERE id = ?")->execute([$now, $apptId]);
        pv_audit($pdo, null, $apptId, 'cash_pick', 0.0, 'Customer chose Pay at Spa (cash). Nothing paid yet; total due ' . pv_money((float)$s['net']), null);
        $pdo->prepare('INSERT INTO notifications (admin_id, title, message, created_at) VALUES (NULL, ?, ?, ?)')->execute([
            'Pay at Spa selected',
            $a['customer_name'] . ' will pay ' . pv_money((float)$s['net']) . ' in cash at the spa for ' . pv_code($apptId) . '.',
            $now,
        ]);
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BVO pay at spa] ' . get_class($e) . ': ' . $e->getMessage());
        return $fail('We could not save your choice right now. Please try again.');
    }
}

/* ---------------- customer views ---------------- */

function pv_customer_overview(PDO $pdo, int $customerId): array
{
    $st = $pdo->prepare(
        "SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.appointment_status, a.payment_status, a.total_amount, a.downpayment_amount,
                a.extra_person_fee, a.payment_choice, s.service_name, " . CNAME_SQL_C . " AS customer_name, a.customer_id
           FROM appointments a
           JOIN services s ON s.id = a.service_id
           JOIN customers c ON c.id = a.customer_id
          WHERE a.customer_id = ?
            AND (a.appointment_status IN ('pending', 'confirmed')
                 OR EXISTS (SELECT 1 FROM payments p WHERE p.appointment_id = a.id AND p.verification_status IS NOT NULL))
          ORDER BY a.appointment_date DESC, a.start_time DESC"
    );
    $st->execute([$customerId]);
    $out = [];
    foreach ($st->fetchAll() as $a) {
        $s    = pv_state($pdo, $a);
        $row  = $s['row'];
        $out[] = [
            'id'         => (int)$a['id'],
            'code'       => pv_code((int)$a['id']),
            'service'    => (string)$a['service_name'],
            'date'       => date('D, M j, Y', strtotime((string)$a['appointment_date'])),
            'time'       => date('g:i A', strtotime((string)$a['start_time'])),
            'appt_status' => (string)$a['appointment_status'],
            'total'      => round((float)$a['total_amount'], 2),
            'discount'   => $s['discount'],
            'net'        => $s['net'],
            'extra_fee'  => round((float)$a['extra_person_fee'], 2),
            'received'   => $s['received'],
            'balance'    => $s['balance'],
            'state'      => $s['state'],
            'reason'     => (string)($s['reason'] ?? ''),
            'choice'     => $s['choice'],
            'can_pay'    => in_array($s['state'], ['open', 'spa', 'rejected', 'partial'], true) && $s['balance'] > 0.004,
            'type'       => $row ? (PV_TYPES[(string)$row['payment_type']] ?? '') : '',
            'method'     => $row ? (string)$row['payment_method'] : '',
            'submitted'  => $row ? round((float)$row['amount'], 2) : null,
            'reference'  => $row ? (string)$row['external_reference'] : '',
            'submitted_at' => $row && $row['submitted_at'] ? date('M j, Y g:i A', strtotime((string)$row['submitted_at'])) : '',
            'verification' => $row ? (string)$row['verification_status'] : '',
            'last_rejected' => $s['last_rejected'],
            'rejection_reason' => $s['last_rejected'] ? (string)$row['rejection_reason'] : '',
            'payment_id' => $row ? (int)$row['id'] : 0,
            'has_proof'  => $row && (string)$row['screenshot_path'] !== '',
        ];
    }
    return $out;
}

const PV_LEGACY_LABEL = ['paid' => 'Paid', 'deposit' => 'Deposit Paid', 'refunded' => 'Refunded', 'voided' => 'Voided', 'settled' => 'Paid', 'pending' => 'Pending'];

function pv_customer_history(PDO $pdo, int $customerId): array
{
    $st = $pdo->prepare(
        'SELECT p.id, p.appointment_id, p.amount, p.payment_method, p.payment_status, p.payment_date, p.submitted_at, p.created_at, p.invoice_number,
                p.external_reference, p.payment_type, p.verification_status, p.rejection_reason, p.screenshot_path, s.service_name
           FROM payments p
           LEFT JOIN appointments a ON a.id = p.appointment_id
           LEFT JOIN services s ON s.id = a.service_id
          WHERE p.customer_id = ?
          ORDER BY COALESCE(p.submitted_at, p.payment_date, p.created_at) DESC, p.id DESC
          LIMIT 100'
    );
    $st->execute([$customerId]);
    $out = [];
    foreach ($st->fetchAll() as $p) {
        $online = $p['verification_status'] !== null;
        $when   = $p['submitted_at'] ?: ($p['payment_date'] ?: $p['created_at']);
        $out[] = [
            'id'        => (int)$p['id'],
            'appt'      => pv_code((int)$p['appointment_id']),
            'service'   => (string)($p['service_name'] ?? '—'),
            'amount'    => round((float)$p['amount'], 2),
            'method'    => (string)($p['payment_method'] ?: 'Front desk'),
            'type'      => $online ? (PV_TYPES[(string)$p['payment_type']] ?? '') : ($p['payment_status'] === 'deposit' ? 'Downpayment' : ''),
            'reference' => (string)($p['external_reference'] ?? ''),
            'date'      => $when ? date('M j, Y g:i A', strtotime((string)$when)) : '—',
            'status'    => $online ? PV_STATUS[(string)$p['verification_status']] : (PV_LEGACY_LABEL[(string)$p['payment_status']] ?? ucfirst((string)$p['payment_status'])),
            'status_key' => $online ? (string)$p['verification_status'] : (string)$p['payment_status'],
            'reason'    => (string)($p['rejection_reason'] ?? ''),
            'has_proof' => $online && (string)$p['screenshot_path'] !== '',
        ];
    }
    return $out;
}

function pv_customer_counts(PDO $pdo, int $customerId): array
{
    $out = ['pending' => 0, 'rejected' => 0, 'rejected_code' => '', 'rejected_id' => 0];
    if (!pv_ready($pdo)) {
        return $out;
    }
    /* only the LATEST submission of each reservation counts: an older rejected proof that was resubmitted is history */
    $st = $pdo->prepare(
        "SELECT p.appointment_id, p.verification_status
           FROM payments p
           JOIN (SELECT appointment_id, MAX(id) AS mid FROM payments WHERE verification_status IS NOT NULL GROUP BY appointment_id) m ON m.mid = p.id
           JOIN appointments a ON a.id = p.appointment_id
          WHERE p.customer_id = ? AND p.verification_status IN ('pending_verification', 'rejected')
            AND a.appointment_status IN ('pending', 'confirmed')
          ORDER BY p.id DESC"
    );
    $st->execute([$customerId]);
    foreach ($st->fetchAll() as $r) {
        // Check if the appointment is still eligible for online payment (not closed)
        $apptSt = $pdo->prepare("SELECT appointment_status, appointment_date, start_time, payment_status FROM appointments WHERE id = ?");
        $apptSt->execute([$r['appointment_id']]);
        $appt = $apptSt->fetch();
        if (!$appt) continue;

        // Check if appointment is closed (started, completed, cancelled, no_show, or already paid)
        $apptStatus = (string)$appt['appointment_status'];
        $paymentStatus = (string)$appt['payment_status'];
        $starts = strtotime($appt['appointment_date'] . ' ' . $appt['start_time']);

        $isClosed = false;
        $closedReason = '';
        if ($paymentStatus === 'refunded' || in_array($apptStatus, ['cancelled', 'no_show'], true)) {
            $isClosed = true;
            $closedReason = 'This reservation is ' . str_replace('_', ' ', $apptStatus) . ', so it can no longer accept a payment.';
        } elseif ($apptStatus === 'completed' || ($starts !== false && $starts <= time())) {
            $isClosed = true;
            $closedReason = 'This reservation has already started, so online payment is closed. Please settle at the front desk.';
        } elseif ($paymentStatus === 'paid') {
            $isClosed = true;
            $closedReason = 'This reservation is already fully paid.';
        }

        // Only count if not closed
        if ($isClosed) {
            continue;
        }

        if ($r['verification_status'] === 'pending_verification') {
            $out['pending']++;
        } else {
            $out['rejected']++;
            if ($out['rejected_id'] === 0) {
                $out['rejected_id']   = (int)$r['appointment_id'];
                $out['rejected_code'] = pv_code((int)$r['appointment_id']);
            }
        }
    }
    return $out;
}
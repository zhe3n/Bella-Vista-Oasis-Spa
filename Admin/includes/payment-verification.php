<?php
declare(strict_types=1);

/*
 * Online payment with admin verification: shared library.
 *
 * Extends the EXISTING `payments` table (see database/payment_verification_migration.sql).
 * A customer submits proof (amount, reference, method, screenshot); the row stays
 * 'pending_verification' and counts as NOTHING until an admin approves it
 * (payment-verification-admin.php). Every amount is computed on the server.
 */

const PV_METHODS     = ['GCash', 'Maya', 'Bank Transfer'];
const PV_TYPES       = ['downpayment' => 'Downpayment', 'full_payment' => 'Full Payment'];
const PV_STATUS      = ['pending_verification' => 'Pending Verification', 'approved' => 'Approved', 'rejected' => 'Rejected'];
const PV_QR_SLUGS    = ['GCash' => 'gcash', 'Maya' => 'maya', 'Bank Transfer' => 'bank'];
const PV_MAX_BYTES   = 5 * 1024 * 1024;
const PV_MAX_PIXELS  = 16000000;
const PV_MIMES       = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
/*
 * Screenshots live in Admin/storage/payment-proofs (deny-all .htaccess, random file names, served only through PHP).
 * For stronger isolation, define('PAYMENT_PROOF_DIR', 'C:/xampp/bvo-payment-proofs') in config/database.php
 * to keep them OUTSIDE the web root (the folder must be writable by Apache).
 */
define('PV_DIR', defined('PAYMENT_PROOF_DIR') ? rtrim((string)PAYMENT_PROOF_DIR, '/\\') : __DIR__ . '/../storage/payment-proofs');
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
function pv_amounts(float $total, string $type, ?float $pct): ?array
{
    $total = round($total, 2);
    if ($total <= 0) {
        return null;
    }
    if ($type === 'full_payment') {
        return ['total' => $total, 'required' => $total, 'remaining' => 0.0, 'percent' => 100.0];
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
                a.total_amount, a.downpayment_amount, s.service_name, c.full_name AS customer_name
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

function pv_received(PDO $pdo, int $apptId): float
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE appointment_id = ? AND payment_status IN ('paid', 'deposit')");
    $st->execute([$apptId]);
    return round((float)$st->fetchColumn(), 2);
}

/**
 * state: open | pending | rejected | partial | settled | closed
 *  open     can choose an option and submit proof
 *  pending  proof submitted, waiting for the admin
 *  rejected last proof was rejected, can resubmit
 *  partial  an approved downpayment (or staff-recorded deposit) is on file; balance is settled at the spa
 *  settled  fully paid
 *  closed   cancelled / finished / refunded, no online payment possible
 */
function pv_state(PDO $pdo, array $a): array
{
    $total    = round((float)$a['total_amount'], 2);
    $received = pv_received($pdo, (int)$a['id']);
    $rows     = pv_online_rows($pdo, (int)$a['id']);
    $last     = $rows ? end($rows) : null;
    $base     = ['received' => $received, 'balance' => max(0.0, round($total - $received, 2)), 'row' => $last, 'reason' => ''];

    $apptSt = (string)$a['appointment_status'];
    $ps     = (string)$a['payment_status'];
    $starts = strtotime($a['appointment_date'] . ' ' . $a['start_time']);

    if ($ps === 'refunded' || in_array($apptSt, ['cancelled', 'no_show'], true)) {
        return ['state' => 'closed', 'reason' => 'This reservation is ' . str_replace('_', ' ', $apptSt) . ', so it can no longer accept a payment.', 'balance' => 0.0] + $base;
    }
    if ($last && $last['verification_status'] === 'pending_verification') {
        return ['state' => 'pending'] + $base;
    }
    if ($ps === 'paid') {
        return ['state' => 'settled', 'balance' => 0.0] + $base;
    }
    if ($ps === 'deposit' || $received > 0) {
        return ['state' => 'partial'] + $base;
    }
    if ($apptSt === 'completed' || ($starts !== false && $starts <= time())) {
        return ['state' => 'closed', 'reason' => 'This reservation has already started, so online payment is closed. Please settle at the front desk.'] + $base;
    }
    if ($last && $last['verification_status'] === 'rejected') {
        return ['state' => 'rejected'] + $base;
    }
    return ['state' => 'open'] + $base;
}

/* ---------------- screenshot storage ---------------- */

function pv_guard_dir(string $dir): void
{
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create payment proof folder.');
    }
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        file_put_contents($ht, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\nOptions -Indexes -ExecCGI\n");
    }
    $ix = $dir . '/index.html';
    if (!is_file($ix)) {
        file_put_contents($ix, '');
    }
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
    $sub = date('Y') . '/' . date('m');
    $dir = PV_DIR . '/' . $sub;
    pv_guard_dir(PV_DIR);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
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

function pv_proof_file(?string $rel): ?string
{
    if ($rel === null || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{32}\.(jpg|png)$#', $rel)) {
        return null;
    }
    $path = PV_DIR . '/' . $rel;
    $real = realpath($path);
    $base = realpath(PV_DIR);
    if ($real === false || $base === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
        return null;
    }
    return $real;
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

function pv_audit(PDO $pdo, int $paymentId, ?int $apptId, string $action, float $amount, string $reason, ?int $adminId): void
{
    $pdo->prepare('INSERT INTO payment_audit (payment_id, appointment_id, action, amount, reason, admin_id) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$paymentId, $apptId, $action, $amount, mb_substr($reason, 0, 255), $adminId]);
}

/* ---------------- customer submission ---------------- */

/**
 * Creates (or, after a rejection, updates) the single online payment row of an appointment.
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
        return $fail('Choose Downpayment or Full Payment.');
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
    $oldPath = null;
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
        if (!in_array($s['state'], ['open', 'rejected'], true)) {
            $pdo->rollBack();
            return $fail(match ($s['state']) {
                'settled' => 'This reservation is already fully paid.',
                'partial' => 'A payment is already on file for this reservation. The remaining balance is settled at the spa.',
                default   => ($s['reason'] !== '' ? $s['reason'] : 'This reservation cannot accept a payment.'),
            });
        }

        $pct = pv_deposit_percent($pdo);
        if ($type === 'downpayment' && $pct === null) {
            $pdo->rollBack();
            return $fail('Downpayments are not available right now. Please choose Full Payment or contact the concierge.');
        }
        $amt = pv_amounts((float)$a['total_amount'], $type, $pct);
        if ($amt === null) {
            $pdo->rollBack();
            return $fail('That payment option is not available for this reservation.');
        }
        if (abs($submitted - $amt['required']) > 0.004) {
            $pdo->rollBack();
            return $fail('The amount must be exactly ' . pv_money($amt['required']) . ' for a ' . PV_TYPES[$type] . '. If you sent a different amount, please contact the concierge.');
        }

        $existing = ($s['state'] === 'rejected') ? $s['row'] : null;
        $selfId   = $existing ? (int)$existing['id'] : 0;

        $dup = $pdo->prepare(
            "SELECT id FROM payments WHERE id <> ? AND (reference_key = ?
                OR UPPER(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(external_reference, ''), ' ', ''), '-', ''), '_', ''), '/', '')) = ?) LIMIT 1"
        );
        $dup->execute([$selfId, $key, str_replace('.', '', $key)]);
        if ($dup->fetchColumn()) {
            $pdo->rollBack();
            return $fail('This transaction reference number has already been submitted. Check the number, or contact the concierge if you believe this is a mistake.');
        }

        $newPath = pv_store_file((string)$file['tmp_name'], (string)$mime);
        $now     = date('Y-m-d H:i:s');
        $ttype   = 'online_proof';

        if ($existing) {
            $oldPath = (string)$existing['screenshot_path'];
            $pdo->prepare(
                "UPDATE payments SET amount = ?, payment_method = ?, payment_status = 'pending_verification', transaction_type = ?, payment_type = ?,
                        total_amount = ?, expected_amount = ?, remaining_balance = NULL, external_reference = ?, reference_key = ?, screenshot_path = ?,
                        verification_status = 'pending_verification', rejection_reason = NULL, verified_by = NULL, verified_at = NULL, payment_date = NULL,
                        processed_by = NULL, submitted_at = ?, resubmit_count = resubmit_count + 1
                  WHERE id = ? AND verification_status = 'rejected'"
            )->execute([$submitted, $method, $ttype, $type, $amt['total'], $amt['required'], $ref, $key, $newPath, $now, $selfId]);
            $paymentId = $selfId;
            pv_audit($pdo, $paymentId, $apptId, 'resubmit', $submitted, 'Customer resubmitted payment proof', null);
        } else {
            $pdo->prepare(
                "INSERT INTO payments (appointment_id, customer_id, amount, payment_method, payment_status, payment_date, transaction_reference, external_reference,
                        reference_key, transaction_type, payment_type, total_amount, expected_amount, screenshot_path, verification_status, submitted_at)
                 VALUES (?, ?, ?, ?, 'pending_verification', NULL, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_verification', ?)"
            )->execute([$apptId, $customerId, $submitted, $method, pv_new_ref(), $ref, $key, $ttype, $type, $amt['total'], $amt['required'], $newPath, $now]);
            $paymentId = (int)$pdo->lastInsertId();
            pv_audit($pdo, $paymentId, $apptId, 'submit', $submitted, 'Customer submitted payment proof', null);
        }

        $pdo->prepare('INSERT INTO notifications (admin_id, title, message, created_at) VALUES (NULL, ?, ?, ?)')->execute([
            'Payment proof awaiting verification',
            $a['customer_name'] . ' submitted a ' . strtolower(PV_TYPES[$type]) . ' of ' . pv_money($submitted) . ' via ' . $method . ' for ' . pv_code($apptId) . ' (ref ' . $ref . ').',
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

    if ($oldPath !== null && $oldPath !== '' && ($f = pv_proof_file($oldPath)) !== null) {
        @unlink($f);
    }
    return [
        'ok'          => true,
        'id'          => $paymentId,
        'resubmitted' => $existing !== null,
        'reference'   => $ref,
        'amount'      => $submitted,
        'method'      => $method,
        'type'        => $type,
    ];
}

/* ---------------- customer views ---------------- */

function pv_customer_overview(PDO $pdo, int $customerId): array
{
    $st = $pdo->prepare(
        "SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.appointment_status, a.payment_status, a.total_amount, a.downpayment_amount,
                s.service_name, c.full_name AS customer_name, a.customer_id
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
        $s   = pv_state($pdo, $a);
        $row = $s['row'];
        $out[] = [
            'id'         => (int)$a['id'],
            'code'       => pv_code((int)$a['id']),
            'service'    => (string)$a['service_name'],
            'date'       => date('D, M j, Y', strtotime((string)$a['appointment_date'])),
            'time'       => date('g:i A', strtotime((string)$a['start_time'])),
            'appt_status' => (string)$a['appointment_status'],
            'total'      => round((float)$a['total_amount'], 2),
            'received'   => $s['received'],
            'balance'    => $s['balance'],
            'state'      => $s['state'],
            'reason'     => (string)($s['reason'] ?? ''),
            'can_pay'    => in_array($s['state'], ['open', 'rejected'], true),
            'type'       => $row ? (PV_TYPES[(string)$row['payment_type']] ?? '') : '',
            'method'     => $row ? (string)$row['payment_method'] : '',
            'submitted'  => $row ? round((float)$row['amount'], 2) : null,
            'reference'  => $row ? (string)$row['external_reference'] : '',
            'submitted_at' => $row && $row['submitted_at'] ? date('M j, Y g:i A', strtotime((string)$row['submitted_at'])) : '',
            'verification' => $row ? (string)$row['verification_status'] : '',
            'rejection_reason' => $row ? (string)$row['rejection_reason'] : '',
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
    $st = $pdo->prepare(
        "SELECT p.appointment_id, p.verification_status FROM payments p
           JOIN appointments a ON a.id = p.appointment_id
          WHERE p.customer_id = ? AND p.verification_status IN ('pending_verification', 'rejected')
            AND a.appointment_status IN ('pending', 'confirmed')
          ORDER BY p.id DESC"
    );
    $st->execute([$customerId]);
    foreach ($st->fetchAll() as $r) {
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
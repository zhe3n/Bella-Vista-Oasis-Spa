<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/customer-session.php';
require_once __DIR__ . '/../includes/loyalty-data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') cu_redirect('/register.php');

$first = trim((string)preg_replace('/\s+/u', ' ', (string)($_POST['first_name'] ?? '')));
$last  = trim((string)preg_replace('/\s+/u', ' ', (string)($_POST['last_name'] ?? '')));
$name  = $first . ' ' . $last;
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$phone = cu_normalize_phone((string)($_POST['phone'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');
cu_set_old(['first_name' => $first, 'last_name' => $last, 'email' => $email, 'phone' => $phone]);

function reg_fail(string $message, array $errors = []): never
{
    cu_set_errors($errors);
    cu_flash('error', $message);
    cu_redirect('/register.php');
}

if (!csrf_verify()) reg_fail('Your session expired. Please try again.');

$errors = [];
if (mb_strlen($first) < 1 || mb_strlen($first) > 80) $errors['first_name'] = 'Enter your first name (up to 80 characters).';
if (mb_strlen($last) < 1 || mb_strlen($last) > 80) $errors['last_name'] = 'Enter your last name (up to 80 characters).';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors['email'] = 'Enter a valid email address.';
if (!preg_match('/^[0-9+()\-\s]{7,30}$/', $phone)) $errors['phone'] = 'Enter a valid phone number.';
if (!password_is_strong($password)) $errors['password'] = 'Use at least 8 characters with upper case, lower case and a number.';
if ($password !== $confirm) $errors['confirm_password'] = 'Passcodes do not match.';
if ($errors) reg_fail('Please correct the highlighted fields.', $errors);

if (cu_rate_count('register', $email, 60) >= 5 || cu_rate_count('register', '*', 60) >= 20) {
    reg_fail('Too many registration attempts. Please try again later.');
}
cu_rate_hit('register', $email);
cu_rate_hit('register', '*');

$pdo = db();
$st = $pdo->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
$st->execute([$email]);
if ($st->fetch()) {
    reg_fail('An account with this email already exists. Sign in, or use "Forgot Sanctuary Password" if you have not set a passcode yet.', ['email' => 'This email is already registered.']);
}

try {
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO customers (full_name, first_name, last_name, email, phone, customer_status, registered_at, updated_at, password_hash) VALUES (?, ?, ?, ?, ?, 'active', ?, ?, ?)")
        ->execute([$name, $first, $last, $email, $phone, now(), now(), password_hash($password, PASSWORD_DEFAULT)]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE customers SET membership_code = ? WHERE id = ?')->execute([sprintf('BV-%06d', $id), $id]);
    $pdo->prepare("INSERT INTO loyalty_transactions (transaction_code, customer_id, transaction_type, points, reference_type, reference_id, description, status) VALUES (?, ?, 'bonus', ?, 'welcome', ?, 'Welcome bonus for new guest profile', 'completed')")
        ->execute(['LT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))), $id, CUSTOMER_WELCOME_POINTS, $id]);
    cl_enroll_entry($pdo, $id);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    reg_fail('We could not create your profile right now. Please try again.');
}

$st = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
$st->execute([$id]);
cu_clear_old();
cu_start_session($st->fetch());
cu_flash('success', 'Welcome to Bella Vista Oasis. ' . CUSTOMER_WELCOME_POINTS . ' welcome points have been added to your ledger.');
cu_login_redirect();
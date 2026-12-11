<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: donate.php');
    exit;
}

// Helper to bounce back with error and preserve user input
function redirect_with_error(string $message, array $old): never {
    $_SESSION['donation_error'] = $message;
    $_SESSION['donation_old']   = $old;
    header('Location: donate.php');
    exit;
}

// 1. CSRF Check
$csrfToken = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    redirect_with_error('Invalid session token. Please refresh the page and try again.', []);
}

// 2. Collect & Sanitize Input
$amountRaw   = trim($_POST['amount'] ?? '');
$donorName   = trim($_POST['donor_name'] ?? '');
$donorEmail  = trim($_POST['donor_email'] ?? '');
$donorPhone  = preg_replace('/\D+/', '', trim($_POST['donor_phone'] ?? ''));
$paymentMode = trim($_POST['payment_mode'] ?? 'offline_upi');
$utrRef      = strtoupper(trim($_POST['gateway_payment_id'] ?? ''));
$message     = trim($_POST['message'] ?? '');
$isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;
$campaignId  = !empty($_POST['campaign_id']) && ctype_digit((string)$_POST['campaign_id']) ? (int)$_POST['campaign_id'] : null;
$projectId   = !empty($_POST['project_id']) && ctype_digit((string)$_POST['project_id']) ? (int)$_POST['project_id'] : null;

$oldInput = [
    'amount'             => $amountRaw,
    'donor_name'         => $donorName,
    'donor_email'        => $donorEmail,
    'donor_phone'        => $donorPhone,
    'payment_mode'       => $paymentMode,
    'gateway_payment_id' => $utrRef,
    'message'            => $message,
    'is_anonymous'       => $isAnonymous,
];

// 3. Strict Validation
if (!is_numeric($amountRaw) || (float)$amountRaw < 1 || (float)$amountRaw > 10000000) {
    redirect_with_error('Please enter a valid donation amount (minimum ₹1).', $oldInput);
}
$amount = number_format((float)$amountRaw, 2, '.', '');

if ($donorName === '' || mb_strlen($donorName) < 2) {
    redirect_with_error('Please enter your full name.', $oldInput);
}

if (!filter_var($donorEmail, FILTER_VALIDATE_EMAIL)) {
    redirect_with_error('Please enter a valid email address.', $oldInput);
}

if (strlen($donorPhone) < 10 || strlen($donorPhone) > 15) {
    redirect_with_error('Please enter a valid 10-digit phone number.', $oldInput);
}

$allowedModes = ['offline_upi', 'bank_transfer'];
if (!in_array($paymentMode, $allowedModes, true)) {
    redirect_with_error('Invalid payment mode selected.', $oldInput);
}

if ($utrRef === '' || strlen($utrRef) < 6 || strlen($utrRef) > 100) {
    redirect_with_error('Please enter a valid UTR / Bank Transaction Reference Number.', $oldInput);
}

// 4. Prevent Duplicate UTR Submission
$dupCheck = $pdo->prepare("SELECT id FROM donations WHERE gateway_payment_id = :utr LIMIT 1");
$dupCheck->execute([':utr' => $utrRef]);
if ($dupCheck->fetch()) {
    redirect_with_error('This UTR / Transaction Reference Number has already been submitted.', $oldInput);
}

// 5. Validate Foreign Keys (prevent crash on invalid URL params)
if ($campaignId !== null) {
    $chk = $pdo->prepare("SELECT id FROM campaigns WHERE id = :id LIMIT 1");
    $chk->execute([':id' => $campaignId]);
    if (!$chk->fetch()) {
        $campaignId = null;
    }
}

if ($projectId !== null) {
    $chk = $pdo->prepare("SELECT id FROM projects WHERE id = :id LIMIT 1");
    $chk->execute([':id' => $projectId]);
    if (!$chk->fetch()) {
        $projectId = null;
    }
}

// 6. Generate Unique Internal Transaction Reference
$transactionRef = 'PHHF-TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$donorUserId    = $_SESSION['user_id'] ?? null;

try {
    $stmt = $pdo->prepare("
        INSERT INTO donations (
            transaction_ref, gateway_payment_id, campaign_id, project_id, donor_user_id,
            donor_name, donor_email, donor_phone, amount, payment_mode,
            message, is_anonymous, payment_status
        ) VALUES (
            :transaction_ref, :gateway_payment_id, :campaign_id, :project_id, :donor_user_id,
            :donor_name, :donor_email, :donor_phone, :amount, :payment_mode,
            :message, :is_anonymous, 'pending'
        )
    ");

    $stmt->execute([
        ':transaction_ref'    => $transactionRef,
        ':gateway_payment_id' => $utrRef,
        ':campaign_id'        => $campaignId,
        ':project_id'         => $projectId,
        ':donor_user_id'      => $donorUserId,
        ':donor_name'         => $donorName,
        ':donor_email'        => $donorEmail,
        ':donor_phone'        => $donorPhone,
        ':amount'             => $amount,
        ':payment_mode'       => $paymentMode,
        ':message'            => $message !== '' ? $message : null,
        ':is_anonymous'       => $isAnonymous,
    ]);

    // Rotate CSRF token after successful POST
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // PRG Redirect
    header('Location: donate.php?submitted=1&ref=' . urlencode($transactionRef));
    exit;
} catch (Throwable $e) {
    redirect_with_error('Could not record your donation right now. Please try again.', $oldInput);
}
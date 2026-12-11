<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

$pageTitle = 'Donate - PHHF';

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Optional campaign_id / project_id passed via URL (e.g., donate.php?campaign_id=3)
$campaignId = isset($_GET['campaign_id']) && ctype_digit($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
$projectId  = isset($_GET['project_id']) && ctype_digit($_GET['project_id']) ? (int)$_GET['project_id'] : null;

// Flash messages from process_donation.php
$error      = $_SESSION['donation_error'] ?? '';
$oldInput   = $_SESSION['donation_old'] ?? [];
unset($_SESSION['donation_error'], $_SESSION['donation_old']);

$submittedRef = isset($_GET['submitted'], $_GET['ref']) ? trim($_GET['ref']) : '';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-5" style="max-width: 760px;">
    <h2 class="mb-2 text-center">Support PHHF</h2>
    <p class="text-muted text-center mb-4">Your contribution directly funds food, education, and medical relief.</p>

    <?php if ($submittedRef !== ''): ?>
        <div class="alert alert-success shadow-sm">
            <h5 class="alert-heading mb-2">Thank You! Donation Submitted for Verification</h5>
            <p class="mb-1">Your tracking reference is: <strong><?= e($submittedRef) ?></strong></p>
            <p class="mb-0 small">Our team will verify your payment against our bank statement shortly. Once verified, your official receipt will be issued.</p>
            <a href="track_receipt.php" class="btn btn-sm btn-outline-success mt-2">Track Status / Download Receipt</a>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form action="process_donation.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <?php if ($campaignId !== null): ?>
                    <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                <?php endif; ?>
                <?php if ($projectId !== null): ?>
                    <input type="hidden" name="project_id" value="<?= $projectId ?>">
                <?php endif; ?>

                <!-- 1. Amount Selection -->
                <h5 class="mb-3">1. Choose Donation Amount (INR)</h5>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php foreach ([500, 1000, 2500, 5000] as $preset): ?>
                        <button type="button" class="btn btn-outline-primary btn-sm amount-preset" data-amount="<?= $preset ?>">
                            ₹<?= number_format($preset) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="mb-4">
                    <label for="amount" class="form-label">Amount (₹) *</label>
                    <input type="number" name="amount" id="amount" class="form-control" min="1" step="0.01"
                           value="<?= e((string)($oldInput['amount'] ?? '')) ?>" placeholder="Enter amount in INR" required>
                </div>

                <!-- 2. Donor Details -->
                <h5 class="mb-3">2. Donor Details</h5>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="donor_name" class="form-label">Full Name *</label>
                        <input type="text" name="donor_name" id="donor_name" class="form-control" maxlength="150"
                               value="<?= e((string)($oldInput['donor_name'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="donor_phone" class="form-label">Phone Number *</label>
                        <input type="tel" name="donor_phone" id="donor_phone" class="form-control" maxlength="20"
                               value="<?= e((string)($oldInput['donor_phone'] ?? '')) ?>" placeholder="10-digit mobile number" required>
                    </div>
                    <div class="col-12">
                        <label for="donor_email" class="form-label">Email Address (for receipt) *</label>
                        <input type="email" name="donor_email" id="donor_email" class="form-control" maxlength="150"
                               value="<?= e((string)($oldInput['donor_email'] ?? '')) ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="message" class="form-label">Message / Dedication (Optional)</label>
                        <textarea name="message" id="message" rows="2" class="form-control" maxlength="500"><?= e((string)($oldInput['message'] ?? '')) ?></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_anonymous" id="is_anonymous" value="1"
                                   <?= !empty($oldInput['is_anonymous']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_anonymous">
                                Make my donation anonymous on public donor lists
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 3. Payment Method -->
                <h5 class="mb-3 mt-4">3. Payment Details</h5>
                <div class="mb-3">
                    <label for="payment_mode" class="form-label">Payment Mode *</label>
                    <select name="payment_mode" id="payment_mode" class="form-select" required>
                        <option value="offline_upi" <?= ($oldInput['payment_mode'] ?? 'offline_upi') === 'offline_upi' ? 'selected' : '' ?>>
                            UPI (GPay / PhonePe / Paytm QR)
                        </option>
                        <option value="bank_transfer" <?= ($oldInput['payment_mode'] ?? '') === 'bank_transfer' ? 'selected' : '' ?>>
                            Bank Transfer (NEFT / IMPS / RTGS)
                        </option>
                    </select>
                </div>

                <!-- NGO Payment Instructions Box (Replace with real NGO details) -->
                <div class="alert alert-light border mb-3">
                    <div id="upi_box">
                        <strong>Pay via UPI:</strong> Scan the NGO QR code or pay to UPI ID: <code>phhf@upi</code>
                        Replace src when NGO provides QR image: <img src="/phhf-website/assets/uploads/qr.jpeg" alt="PHHF UPI QR" class="img-fluid mt-2" style="max-width:180px;">
                    </div>
                    <div id="bank_box" class="d-none">
                        <strong>Bank Transfer Details:</strong><br>
                        Account Name: PHHF Foundation | A/C No: <code>XXXXXXXXXXXX</code> | IFSC: <code>XXXX0000000</code>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="gateway_payment_id" class="form-label">UTR / Transaction Reference Number *</label>
                    <input type="text" name="gateway_payment_id" id="gateway_payment_id" class="form-control" maxlength="100"
                           value="<?= e((string)($oldInput['gateway_payment_id'] ?? '')) ?>"
                           placeholder="Enter 12-digit UPI UTR or Bank Reference ID" required>
                    <div class="form-text">Required so our accounts team can verify your transfer and issue your receipt.</div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">Submit Donation for Verification</button>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.amount-preset').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('amount').value = btn.dataset.amount;
    });
});

const modeSelect = document.getElementById('payment_mode');
const upiBox = document.getElementById('upi_box');
const bankBox = document.getElementById('bank_box');

function togglePaymentInfo() {
    if (modeSelect.value === 'bank_transfer') {
        upiBox.classList.add('d-none');
        bankBox.classList.remove('d-none');
    } else {
        bankBox.classList.add('d-none');
        upiBox.classList.remove('d-none');
    }
}
modeSelect.addEventListener('change', togglePaymentInfo);
togglePaymentInfo();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>